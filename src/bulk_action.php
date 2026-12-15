<?php
session_start();
require_once 'config/config.php';

function bulkError(int $status, string $message): never {
    http_response_code($status);
    header('Content-Type: application/json');
    exit(json_encode(['data' => $message]));
}

if (!isAuthenticated()) {
    bulkError(401, 'Sign in to manage QR codes.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    bulkError(405, 'Use POST for bulk actions.');
}
if (!validCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    bulkError(403, 'Invalid CSRF token. Reload the page and try again.');
}

$json = json_decode(file_get_contents('php://input'), true);
$type = $json['type'] ?? null;
$table = qrTable($type);
$action = $json['action'] ?? null;
$params = $json['params'] ?? null;
if ($table === null || !in_array($action, ['download', 'delete'], true)
    || !is_array($params) || !array_is_list($params) || !$params || count($params) > 100) {
    bulkError(400, 'Choose a supported action and select between 1 and 100 QR codes.');
}
$ids = array_map('positiveId', $params);
if (in_array(null, $ids, true)) {
    bulkError(400, 'Invalid QR code ID.');
}

$write = $action === 'delete';
$files = [];
foreach (array_unique($ids) as $id) {
    $row = findQr($table, $id, $write);
    if ($row === null) {
        bulkError(404, 'One or more selected QR codes are unavailable for this action.');
    }

    $path = qrFilePath($row['qrcode']);
    if ($path === null || (!$write && !is_file($path))) {
        bulkError(404, 'A selected QR image is unavailable.');
    }
    $files[$id] = [$path, qrAttachmentName($row)];
}

if ($write) {
    if ($type === 'dynamic') {
        require_once BASE_PATH . '/lib/DynamicQrcode/DynamicQrcode.php';
        $instance = new DynamicQrcode();
    } else {
        require_once BASE_PATH . '/lib/StaticQrcode/StaticQrcode.php';
        $instance = new StaticQrcode();
    }
    foreach (array_keys($files) as $id) {
        if (!$instance->deleteQrcode($id, true)) {
            bulkError(409, 'Bulk deletion stopped. Reload the list to see which QR codes remain.');
        }
    }
    http_response_code(204);
    exit;
}

$archivePath = tempnam(sys_get_temp_dir(), 'qrcodes_');
if ($archivePath === false) {
    bulkError(500, 'Unable to create the QR archive.');
}

try {
    $archive = new ZipArchive();
    if ($archive->open($archivePath, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to open the QR archive.');
    }
    foreach ($files as $id => [$path, $name]) {
        if ($archive->locateName($name) !== false) {
            $name = $id . '-' . $name;
            while ($archive->locateName($name) !== false) {
                $name = $id . '-' . $name;
            }
        }
        if (!$archive->addFile($path, $name)) {
            throw new RuntimeException('Unable to add a selected QR image to the archive.');
        }
    }
    if (!$archive->close()) {
        throw new RuntimeException('Unable to finish the QR archive.');
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="qrcodes.zip"');
    header('Cache-Control: no-store');
    readfile($archivePath);
} catch (RuntimeException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['data' => 'Unable to create the QR archive.']);
} finally {
    unlink($archivePath);
}
