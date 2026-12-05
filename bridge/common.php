<?php
declare(strict_types=1);

function fail_request(int $status, string $detail): void {
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['detail' => $detail]);
    exit;
}

function origin_file(): string {
    return dirname(__DIR__, 2) . '/.wowmagic-origin.json';
}

function valid_origin(string $origin): bool {
    return preg_match('~\Ahttps://[a-z0-9-]{1,63}\.trycloudflare\.com\z~D', $origin) === 1;
}
