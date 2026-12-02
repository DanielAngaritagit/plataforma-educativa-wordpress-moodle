<?php
defined('ABSPATH') || exit;

/**
 * Pasarela Wompi (Bancolombia): Web Checkout + webhook de eventos.
 *
 *  Checkout:  https://checkout.wompi.co/p/?public-key=..&currency=COP&amount-in-cents=..&reference=..
 *             &signature:integrity=SHA256(referencia + monto_en_centavos + COP + secreto_integridad)
 *  Webhook:   POST /wp-json/edu/v1/wompi   (configúrelo en el panel de Wompi → Desarrolladores → URL de eventos)
 *             checksum = SHA256( valores de signature.properties tomados de data + timestamp + secreto_eventos )
 *
 * La matrícula SÓLO se activa por el webhook verificado (nunca por la URL de retorno, que el usuario puede manipular).
 */
final class EMS_Wompi
{
    public static function init(): void
    {
        add_action('rest_api_init', static function () {
            register_rest_route('edu/v1', '/wompi', [
                'methods'             => 'POST',
                'callback'            => [self::class, 'webhook'],
                'permission_callback' => '__return_true', // autenticado por checksum
            ]);
        });
        add_filter('allowed_redirect_hosts', static fn($h) => array_merge($h, ['checkout.wompi.co']));
    }

    public static function urlCheckout(array $m, string $retorno): string
    {
        $centavos = (int) $m['valor_cop'] * 100;
        $firma = hash('sha256', $m['referencia'] . $centavos . 'COP' . EMS_Ajustes::get('wompi_integrity'));
        $params = [
            'public-key'                  => EMS_Ajustes::get('wompi_public_key'),
            'currency'                    => 'COP',
            'amount-in-cents'             => $centavos,
            'reference'                   => $m['referencia'],
            'signature:integrity'         => $firma,
            'redirect-url'                => $retorno,
            'customer-data:email'         => $m['email'],
            'customer-data:full-name'     => trim($m['nombres'] . ' ' . $m['apellidos']),
            'customer-data:phone-number'  => $m['telefono'],
            'customer-data:phone-number-prefix' => '+57',
            'customer-data:legal-id'      => $m['es_menor'] ? $m['acudiente_num_doc'] : $m['num_doc'],
            'customer-data:legal-id-type' => $m['es_menor'] ? $m['acudiente_tipo_doc'] : $m['tipo_doc'],
        ];
        return 'https://checkout.wompi.co/p/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public static function webhook(WP_REST_Request $req): WP_REST_Response
    {
        $ev = json_decode($req->get_body(), true);
        if (!is_array($ev) || !self::firmaValida($ev)) {
            return new WP_REST_Response(['ok' => false, 'error' => 'firma inválida'], 401);
        }
        if (($ev['event'] ?? '') !== 'transaction.updated') {
            return new WP_REST_Response(['ok' => true, 'ignorado' => true], 200);
        }
        $tx = $ev['data']['transaction'] ?? [];
        $m = EMS_Matriculas::porReferencia((string) ($tx['reference'] ?? ''));
        if (!$m) {
            return new WP_REST_Response(['ok' => true, 'ignorado' => 'referencia desconocida'], 200);
        }

        // Defensa adicional: el monto y la moneda deben coincidir con lo cobrado
        $montoOk = (int) ($tx['amount_in_cents'] ?? -1) === (int) $m['valor_cop'] * 100 && ($tx['currency'] ?? '') === 'COP';

        switch ($tx['status'] ?? '') {
            case 'APPROVED':
                if (!$montoOk) {
                    error_log("[EMS] Monto no coincide para {$m['referencia']}");
                    return new WP_REST_Response(['ok' => false, 'error' => 'monto'], 200);
                }
                EMS_Matriculas::confirmarPago($m, (string) $tx['id']);
                break;
            case 'DECLINED':
            case 'VOIDED':
            case 'ERROR':
                EMS_Matriculas::transicion((int) $m['id'], ['pendiente_pago'], 'rechazado', ['pago_id' => (string) ($tx['id'] ?? '')]);
                break;
        }
        // Wompi reintenta si no recibe 200: responder rápido
        return new WP_REST_Response(['ok' => true], 200);
    }

    private static function firmaValida(array $ev): bool
    {
        $secreto = (string) EMS_Ajustes::get('wompi_events_secret');
        $props = $ev['signature']['properties'] ?? null;
        $checksum = $ev['signature']['checksum'] ?? '';
        if ($secreto === '' || !is_array($props) || !isset($ev['timestamp']) || !is_string($checksum)) {
            return false;
        }
        $cadena = '';
        foreach ($props as $ruta) {
            $v = $ev['data'];
            foreach (explode('.', (string) $ruta) as $p) {
                if (!is_array($v) || !array_key_exists($p, $v)) {
                    return false;
                }
                $v = $v[$p];
            }
            $cadena .= is_scalar($v) ? (string) $v : '';
        }
        $cadena .= $ev['timestamp'] . $secreto;
        return hash_equals(strtolower($checksum), hash('sha256', $cadena));
    }
}
