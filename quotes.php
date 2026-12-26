<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(json_encode(['error' => 'Method not allowed'])); }
$input = json_decode(file_get_contents('php://input'), true);
$side = $input['side'] ?? null;
if (!in_array($side, ['0', '1'], true)) { http_response_code(400); exit(json_encode(['error' => 'Invalid side'])); }
$cache = sys_get_temp_dir() . '/ratewise-' . hash('sha256', __DIR__) . '-' . $side . '.json';
$lock = fopen($cache . '.lock', 'c');
if ($lock) { flock($lock, LOCK_EX); }
if (is_file($cache) && time() - filemtime($cache) < 30) { echo file_get_contents($cache); exit; }
$ch = curl_init('https://api2.bybit.com/fiat/otc/item/online');
curl_setopt_array($ch, [
CURLOPT_POST => true,
CURLOPT_RETURNTRANSFER => true,
CURLOPT_CONNECTTIMEOUT => 4,
CURLOPT_TIMEOUT => 6,
CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
CURLOPT_POSTFIELDS => json_encode(['tokenId' => 'USDT', 'currencyId' => 'MMK', 'side' => $side, 'size' => '1', 'page' => '1']),
]);
$result = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$data = is_string($result) ? json_decode($result, true) : null;
if ($status !== 200 || !is_array($data) || ($data['ret_code'] ?? null) !== 0) { http_response_code(502); exit(json_encode(['error' => 'Quote service unavailable'])); }
file_put_contents($cache, $result, LOCK_EX);
echo $result;