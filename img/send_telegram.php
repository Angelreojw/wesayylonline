<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);

$imageId = filter_var($data['image_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 12],
]);

if ($imageId === false) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'image_id inválido (1-12)']);
    exit;
}

$imageType = trim((string)($data['image_type'] ?? ''));
$imageType = mb_substr(preg_replace('/[\r\n]+/', ' ', $imageType), 0, 80);

$botToken = getenv('TELEGRAM_BOT_TOKEN') ?: '9084635267:AAFEaJMudVjSfl3zhbyxzigFeVt4TmmduzQ';
$chatId   = getenv('TELEGRAM_CHAT_ID') ?: '8847199833';

if ($botToken === '' || $chatId === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Bot no configurado']);
    exit;
}

$text = "AuthenPIC — Imagen de seguridad\nNúmero: {$imageId}"
      . ($imageType !== '' ? "\nTipo: {$imageType}" : '');

$url = "https://api.telegram.org/bot{$botToken}/sendMessage";
$payload = json_encode([
    'chat_id' => $chatId,
    'text'    => $text,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);
$response = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false || $httpCode < 200 || $httpCode >= 300) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => $curlErr ?: 'Error Telegram']);
    exit;
}

echo json_encode(['ok' => true, 'image_id' => $imageId]);