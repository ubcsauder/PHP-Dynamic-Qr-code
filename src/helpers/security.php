<?php

function positiveId($value): ?int {
    if (!is_int($value) && (!is_string($value) || !ctype_digit($value))) {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function isAuthenticated(): bool {
    return ($_SESSION['user_logged_in'] ?? false) === true
        && in_array($_SESSION['type'] ?? null, ['super', 'admin'], true)
        && positiveId($_SESSION['user_id'] ?? null) !== null;
}

function csrfToken(): string {
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function validCsrfToken($token): bool {
    return is_string($token) && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function qrTable($type): ?string {
    return match ($type) {
        'static' => 'static_qrcodes',
        'dynamic' => 'dynamic_qrcodes',
        default => null,
    };
}

function canEditQr(array $row): bool {
    return isAuthenticated() && ($_SESSION['type'] === 'super'
        || positiveId($row['id_owner']) === positiveId($_SESSION['user_id']));
}

function qrOwner($requestedOwner): ?int {
    if ($_SESSION['type'] !== 'super') {
        return positiveId($_SESSION['user_id']);
    }
    if ($requestedOwner === '' || $requestedOwner === null) {
        return null;
    }

    $id = positiveId($requestedOwner);
    if ($id === null || !getDbInstance()->where('id', $id)->getOne('users', 'id')) {
        throw new InvalidArgumentException('Invalid QR code owner.');
    }
    return $id;
}

function scopeQrQuery(MysqliDb $db, bool $write): void {
    if ($_SESSION['type'] !== 'super') {
        $id = positiveId($_SESSION['user_id']);
        if ($write) {
            $db->where('id_owner', $id);
        } else {
            $db->where('(id_owner = ? OR id_owner IS NULL)', [$id]);
        }
    }
}

function findQr(string $table, int $id, bool $write = false): ?array {
    if (!isAuthenticated()) {
        return null;
    }

    $db = getDbInstance();
    scopeQrQuery($db, $write);
    return $db->where('id', $id)->getOne($table);
}

function qrImageTypes(): array {
    return [
        'png' => 'image/png',
        'gif' => 'image/gif',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
        'eps' => 'application/postscript',
    ];
}

function validQrFilename($name): bool {
    return is_string($name) && trim($name) !== '' && $name[0] !== '.'
        && strpbrk($name, '/\\') === false && !preg_match('/[\x00-\x1f\x7f]/', $name);
}

function qrFilePath($name): ?string {
    if (!validQrFilename($name) || !isset(qrImageTypes()[pathinfo($name, PATHINFO_EXTENSION)])) {
        return null;
    }

    $directory = realpath(SAVED_QRCODE_DIRECTORY);
    $webRoot = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: BASE_PATH);
    if ($directory === false || $webRoot === false || $directory === $webRoot
        || str_starts_with($directory, $webRoot . DIRECTORY_SEPARATOR)) {
        error_log('QR storage must be an existing directory outside the web root.');
        return null;
    }

    $path = $directory . DIRECTORY_SEPARATOR . $name;
    return is_link($path) ? null : $path;
}

function qrAttachmentName(array $row): string {
    $name = htmlspecialchars_decode($row['filename'], ENT_QUOTES);
    $format = pathinfo($row['qrcode'], PATHINFO_EXTENSION);
    $portable = validQrFilename($name) && strpbrk($name, ':*?"<>|') === false;
    return ($portable ? $name : 'qrcode-' . $row['id']) . '.' . $format;
}

function validQrLink($link): bool {
    return is_string($link) && filter_var($link, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower(parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function staticQrContent(string $content): string {
    $safe = htmlspecialchars(htmlspecialchars_decode($content, ENT_QUOTES), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    // Older rows contain presentation markup; restore only exact, inert tags.
    return strtr($safe, [
        '&lt;strong&gt;' => '<strong>',
        '&lt;/strong&gt;' => '</strong>',
        '&lt;br&gt;' => '<br>',
        '&lt;div class=&quot;row&quot;&gt;' => '<div class="row">',
        '&lt;div class=&quot;col-sm-4&quot;&gt;' => '<div class="col-sm-4">',
        '&lt;/div&gt;' => '</div>',
        '&amp;nbsp;' => '&nbsp;',
    ]);
}
