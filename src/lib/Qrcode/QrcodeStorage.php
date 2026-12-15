<?php

trait QrcodeStorage {
    public function getQrcode($id) {
        $id = positiveId($id);
        $row = $id === null ? null : findQr($this->table, $id, true);
        if ($row === null) {
            $this->failure('QR code not found or not editable.');
        }
        return $row;
    }

    private function validateCreation(array $input, array $data, bool $allowSvgBw): void {
        $format = $data['format'];
        if (!is_string($format) || (!isset(qrImageTypes()[$format]) && !($allowSvgBw && $format === 'svgbw'))) {
            $this->failure('Unsupported QR image format.');
        }
        foreach (['foreground', 'background'] as $color) {
            if (!is_string($input[$color] ?? null) || !preg_match('/\A#[0-9a-f]{6}\z/i', $input[$color])) {
                $this->failure('Use a six-digit hexadecimal QR color.');
            }
        }
    }

    private function saveImage(array $data, string $content): void {
        $data['qrcode'] = bin2hex(random_bytes(16)) . '.' . $data['format'];
        $path = qrFilePath($data['qrcode']);
        $file = $path === null ? false : fopen($path, 'xb');
        if ($file === false) {
            $this->failure('Unable to create the QR image file.');
        }
        $written = fwrite($file, $content);
        $closed = fclose($file);
        if ($content === '' || $written !== strlen($content) || !$closed) {
            unlink($path);
            $this->failure('Unable to write the QR image.');
        }

        if (!getDbInstance()->insert($this->table, $data)) {
            unlink($path);
            $this->failure('Unable to save the QR code.');
        }
        $this->success('Qr code added successfully!');
    }

    public function editQrcode($input_data, $data_to_db) {
        $old = $this->getQrcode($input_data['id'] ?? null);
        $db = getDbInstance();
        scopeQrQuery($db, true);
        if (!$db->where('id', $old['id'])->update($this->table, $data_to_db)) {
            $this->failure('Unable to update the QR code.');
        }
        $this->success('Qr code updated successfully!');
    }

    public function deleteQrcode($id, $async = false): bool {
        $id = positiveId($id);
        $row = $id === null ? null : findQr($this->table, $id, true);
        $path = $row === null ? null : qrFilePath($row['qrcode']);
        if ($path !== null) {
            $db = getDbInstance();
            scopeQrQuery($db, true);
            if ($db->where('id', $id)->delete($this->table) && $db->count === 1
                && (!is_file($path) || unlink($path))) {
                if (!$async) {
                    $this->info('Qr code deleted successfully!');
                }
                return true;
            }
        }

        if (!$async) {
            $this->failure('Unable to delete QR code.');
        }
        return false;
    }
}
