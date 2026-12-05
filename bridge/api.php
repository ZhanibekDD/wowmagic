<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = '~\A/api/(?:health|session|catalog(?:/[a-z0-9-]+/(?:share|view))?|orders(?:/[a-f0-9-]{36}/(?:invoice|last-frame|result|video))?|language|invite|wallet/refill|creative|video-tools|montage(?:/sources)?|story)\z~D';
if (!is_string($path) || !preg_match($routes, $path)) fail_request(404, 'not_found');
if (!in_array($method, ['GET','HEAD','POST','PUT'], true)) fail_request(405, 'method_not_allowed');
if (in_array($method, ['POST','PUT'], true) && ($_SERVER['HTTP_X_WOW_REQUEST'] ?? '') !== '1') fail_request(403, 'missing_request_header');
if (($_SERVER['HTTPS'] ?? '') !== 'on') fail_request(403, 'https_required');
$file = @fopen(origin_file(), 'r');
if (!$file || !flock($file, LOCK_SH)) fail_request(503, 'studio_offline');
$registered = json_decode(stream_get_contents($file), true);
fclose($file);
$origin = $registered['origin'] ?? '';
if (!valid_origin($origin) || ($registered['time'] ?? 0) < time()-1200) fail_request(503, 'studio_offline');
$length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($length > 35 * 1024 * 1024) fail_request(413, 'upload_too_large');
$query = isset($_GET['download']) && $_GET['download'] === 'true' ? '?download=true' : '';
$curl = curl_init($origin . $path . $query);
$upstreamMethod = $method;
// Keep the browser's multipart stream intact, including repeated photo fields.
if ($method === 'PUT' && in_array($path, ['/api/orders','/api/creative','/api/montage','/api/story','/api/video-tools'], true)
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data;') === 0) {
    $upstreamMethod = 'POST';
}
$headers = ['Accept-Encoding: identity', 'Expect:'];
if (isset($_SERVER['HTTP_X_WOW_REQUEST'])) $headers[] = 'X-Wow-Request: 1';
if (isset($_SERVER['CONTENT_TYPE'])) $headers[] = 'Content-Type: ' . $_SERVER['CONTENT_TYPE'];
if (isset($_SERVER['HTTP_RANGE'])) $headers[] = 'Range: ' . $_SERVER['HTTP_RANGE'];
if (isset($_COOKIE['wow_session']) && preg_match('/^[0-9a-f.\-]{1,300}$/D', $_COOKIE['wow_session'])) {
    $headers[] = 'Cookie: wow_session=' . $_COOKIE['wow_session'];
}
$handle = null;
if (in_array($method, ['PUT','POST'], true) && $length > 0) {
    $handle = fopen('php://input','rb');
    curl_setopt_array($curl, [CURLOPT_UPLOAD => true, CURLOPT_INFILE => $handle, CURLOPT_INFILESIZE => $length]);
}
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
curl_setopt_array($curl, [
    CURLOPT_CUSTOMREQUEST => $upstreamMethod, CURLOPT_NOBODY => $method === 'HEAD',
    CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 150,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    CURLOPT_HEADERFUNCTION => function ($curl, string $line): int {
        if (preg_match('~^HTTP/\S+\s+(\d{3})~i', $line, $m)) {
            if ((int) $m[1] >= 200) http_response_code((int) $m[1]);
        } elseif (preg_match('/^(Content-Type|Content-Disposition|Accept-Ranges|Content-Range):/i', $line)
            || preg_match('/^Set-Cookie:\s*wow_session=/i', $line)) {
            header(trim($line), true);
        }
        return strlen($line);
    }
]);
if (!curl_exec($curl) && !headers_sent()) fail_request(502, 'studio_offline');
if ($handle) fclose($handle);
