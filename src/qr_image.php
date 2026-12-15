<?php
session_start();
require_once 'config/config.php';
require_once BASE_PATH . '/includes/auth_validate.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Use GET or HEAD to request a QR image.');
}
$table = qrTable($_GET['type'] ?? null);
$id = positiveId($_GET['id'] ?? null);
$row = $table === null || $id === null ? null : findQr($table, $id);
$path = $row === null ? null : qrFilePath($row['qrcode']);
if ($path === null || !is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('QR image not found.');
}

$format = pathinfo($path, PATHINFO_EXTENSION);
header('Content-Type: ' . qrImageTypes()[$format]);
header('Content-Security-Policy: sandbox; default-src \'none\'');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if (isset($_GET['download']) || $format === 'eps') {
    header("Content-Disposition: attachment; filename=\"qrcode.$format\"; filename*=UTF-8''"
        . rawurlencode(qrAttachmentName($row)));
}
session_write_close();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    readfile($path);
}
