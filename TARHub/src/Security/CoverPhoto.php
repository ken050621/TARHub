<?php

declare(strict_types=1);

namespace App\Security;

use App\Exception\WebException;

final class CoverPhoto
{
    public static function store(?array $upload): ?string
    {
        if ($upload === null || $upload['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            throw WebException::unprocessable('The photo could not be uploaded. Choose a JPEG or PNG up to 2 MB.');
        }
        $tmp = $upload['tmp_name'];
        $info = @getimagesize($tmp);
        if (filesize($tmp) > 2097152 || !$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
            || $info[0] * $info[1] > 12000000) {
            throw WebException::unprocessable('Choose a JPEG or PNG up to 2 MB and 12 megapixels.');
        }
        $source = @imagecreatefromstring(file_get_contents($tmp));
        if (!$source) {
            throw WebException::unprocessable('This photo could not be opened.');
        }
        $ratio = min(1, 1600 / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $ratio));
        $height = max(1, (int) round($info[1] * $ratio));
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        ob_start();
        $encoded = imagejpeg($image, null, 85);
        $bytes = ob_get_clean();
        if (!$encoded || !$bytes) {
            throw WebException::unprocessable('Unable to prepare this cover photo.');
        }
        $url = '/uploads/covers/' . hash('sha256', $bytes) . '.jpg';
        $path = dirname(__DIR__, 2) . '/public' . $url;
        if (!is_dir(dirname($path)) && !@mkdir(dirname($path), 0755, true) && !is_dir(dirname($path))) {
            throw WebException::badRequest('Cover photo storage is unavailable.');
        }
        if (file_put_contents($path, $bytes, LOCK_EX) !== strlen($bytes)) {
            throw WebException::badRequest('Unable to save the cover photo.');
        }
        return $url;
    }
}
