<?php
defined('ABSPATH') || exit;

/**
 * Alternativa a Wompi directo: vender los cursos como productos de WooCommerce
 * (con cualquier pasarela colombiana: Wompi, ePayco, PayU, Mercado Pago…).
 *
 * En el producto: campo personalizado "_ems_curso_post_id" = ID del Curso (CPT edu_curso).
 * Al pasar el pedido a "Completado" (o "Procesando" si así se configura) se crea la matrícula y se sincroniza.
 * Los campos de checkout "billing_tipo_doc" y "billing_num_doc" deben existir (p. ej. con un plugin de
 * campos de facturación colombianos); la autorización de datos se toma de la casilla de términos de WooCommerce.
 */
final class EMS_WooCommerce
{
    public static function init(): void
    {
        if (!class_exists('WooCommerce')) {
            return;
        }
        $estado = apply_filters('ems_wc_estado_matricula', 'completed');
        add_action("woocommerce_order_status_{$estado}", [self::class, 'alCompletar'], 10, 1);
    }

    public static function alCompletar(int $orderId): void
    {
        $order = wc_get_order($orderId);
        if (!$order) {
            return;
        }
        foreach ($order->get_items() as $itemId => $item) {
            $cursoId = (int) get_post_meta($item->get_product_id(), '_ems_curso_post_id', true);
            $curso = $cursoId ? EMS_Cursos::datos($cursoId) : null;
            if (!$curso || !$curso['moodle_id']) {
                continue;
            }
            $ref = 'WC-' . $orderId . '-' . $itemId;
            $m = EMS_Matriculas::porReferencia($ref) ?? EMS_Matriculas::crear([
                'referencia'       => $ref,
                'origen'           => 'woocommerce',
                'curso_post_id'    => $curso['id'],
                'moodle_course_id' => $curso['moodle_id'],
                'valor_cop'        => (int) round((float) $item->get_total() + (float) $item->get_total_tax()),
                'nombres'          => $order->get_billing_first_name(),
                'apellidos'        => $order->get_billing_last_name(),
                'tipo_doc'         => (string) ($order->get_meta('_billing_tipo_doc') ?: 'CC'),
                'num_doc'          => preg_replace('/[^A-Za-z0-9]/', '', (string) $order->get_meta('_billing_num_doc')) ?: 'WC' . $order->get_customer_id(),
                'email'            => strtolower($order->get_billing_email()),
                'telefono'         => preg_replace('/\D/', '', $order->get_billing_phone()),
                'ciudad'           => $order->get_billing_city(),
                'consentimiento_version' => EMS_VERSION_POLITICA . '+wc',
                'consentimiento_fecha'   => EMS_Matriculas::ahora(),
                'consentimiento_ip'      => (string) $order->get_customer_ip_address(),
            ]);
            EMS_Matriculas::confirmarPago($m, 'WC-' . $orderId);
            $order->add_order_note(sprintf('Matrícula Moodle %s: %s', $ref, EMS_Matriculas::porReferencia($ref)['estado'] ?? '?'));
        }
    }
}
