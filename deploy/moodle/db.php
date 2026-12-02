<?php
/**
 * Lee MOODLE_DATABASE_URL tal como la copia el panel de Neon
 * (postgresql://usuario:clave@host/neondb?sslmode=require) y devuelve sus partes.
 */
function edu_moodle_db(): array
{
    $url = (string) getenv('MOODLE_DATABASE_URL');
    if ($url === '') {
        throw new RuntimeException('Falta la variable de entorno MOODLE_DATABASE_URL.');
    }
    $p = parse_url($url);
    if (!$p || empty($p['host'])) {
        throw new RuntimeException('MOODLE_DATABASE_URL no es una URL postgresql:// válida.');
    }
    return [
        // Moodle usa bloqueos consultivos de sesión (pg_advisory_lock): requiere la conexión DIRECTA
        // de Neon, no el pooler en modo transacción. Se quita "-pooler" si viene en la URL.
        'host' => str_replace('-pooler.', '.', $p['host']),
        'port' => (int) ($p['port'] ?? 5432),
        'user' => urldecode($p['user'] ?? ''),
        'pass' => urldecode($p['pass'] ?? ''),
        'name' => ltrim($p['path'] ?? '', '/') ?: 'neondb',
    ];
}
