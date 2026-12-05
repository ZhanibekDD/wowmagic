<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail_request(405, 'method_not_allowed');
$data = json_decode(file_get_contents('php://input', false, null, 0, 1200), true);
$origin = $data['origin'] ?? null;
$time = $data['time'] ?? null;
$signature = base64_decode((string) ($data['signature'] ?? ''), true);
if (!is_string($origin) || !valid_origin($origin) || !is_int($time) || abs(time() - $time) > 180 ||
    !$signature || strlen($signature) !== 64) fail_request(400, 'invalid_registration');
$publicKey = base64_decode('/VQiKV4BXBXMN45h0ZJHUyJKf7OVlA2rEnlPHe1+fDs=', true);
if (!sodium_crypto_sign_verify_detached($signature, $time . "\n" . $origin, $publicKey)) fail_request(403, 'invalid_signature');
$file = fopen(origin_file(), 'c+');
if (!$file || !flock($file, LOCK_EX)) fail_request(503, 'storage_unavailable');
$last = json_decode(stream_get_contents($file), true);
if (($last['time'] ?? 0) < $time) {
    rewind($file);
    ftruncate($file, 0);
    fwrite($file, json_encode(['origin' => $origin, 'time' => $time]));
    fflush($file);
}
fclose($file);
http_response_code(204);
