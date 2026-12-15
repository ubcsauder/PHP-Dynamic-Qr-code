<?php

require_once __DIR__ . '/../src/helpers/security.php';

function expect(bool $condition, string $test): void {
    if (!$condition) {
        throw new RuntimeException($test);
    }
}

$_SESSION = ['user_logged_in' => true, 'type' => 'admin', 'user_id' => '7'];
expect(isAuthenticated() && canEditQr(['id_owner' => 7]), 'An admin can edit their own QR code.');
expect(!canEditQr(['id_owner' => 8]) && !canEditQr(['id_owner' => null]), 'Other and shared QR codes are not editable by an admin.');
$_SESSION['user_logged_in'] = false;
expect(!isAuthenticated() && !canEditQr(['id_owner' => 7]), 'A false login flag does not grant access.');

$_SESSION = [];
$token = csrfToken();
expect(validCsrfToken($token) && !validCsrfToken([$token]), 'Only the session token string is accepted.');
$_SESSION = [];
expect(!validCsrfToken($token), 'A token from another session is not accepted.');

expect(qrTable('dynamic') === 'dynamic_qrcodes' && qrTable('other') === null, 'Bulk types map only to supported tables.');
expect(positiveId('7') === 7 && positiveId([]) === null && positiveId('0') === null, 'Only positive scalar IDs are accepted.');
expect(!validQrFilename('folder/image.png') && !validQrFilename('folder\\image.png'), 'Filenames must not be paths.');
expect(qrAttachmentName(['id' => 7, 'filename' => 'C:report', 'qrcode' => 'stored.png']) === 'qrcode-7.png',
    'Archive entries cannot use drive-prefixed names.');

$legacy = htmlspecialchars('<strong>Text:</strong> <em>literal markup</em><br>next line', ENT_QUOTES, 'UTF-8');
expect(staticQrContent($legacy) === '<strong>Text:</strong> &lt;em&gt;literal markup&lt;/em&gt;<br>next line',
    'Legacy content escapes submitted markup and preserves known formatting.');

echo "Security regression checks passed.\n";
