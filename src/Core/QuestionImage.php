<?php
declare(strict_types=1);

namespace App\Core;

use DomainException;

final class QuestionImage
{
    public const MAX_BYTES = 6 * 1024 * 1024;
    private const TYPES = ['image/jpeg'=>IMAGETYPE_JPEG,'image/png'=>IMAGETYPE_PNG,'image/webp'=>IMAGETYPE_WEBP];

    /** Decode untrusted input, keep only pixels, flatten transparency and discard metadata. */
    public static function read(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
        $path = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || filesize($path) > self::MAX_BYTES) {
            throw new DomainException('Görsel yüklenemedi. En fazla 6 MB boyutunda bir dosya seç.');
        }
        if (!extension_loaded('gd') || !extension_loaded('fileinfo')) {
            throw new DomainException('Görsel yükleme şu anda kullanılamıyor. Fotoğrafsız kaydedebilirsin.');
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $size = @getimagesize($path);
        if (!isset(self::TYPES[$type]) || !$size || $size[2] !== self::TYPES[$type]) {
            throw new DomainException('JPG, PNG veya WebP biçiminde bir fotoğraf seç.');
        }
        [$w,$h] = $size;
        if (min($w,$h) < 1 || max($w,$h) > 6000 || $w*$h > 16000000) {
            throw new DomainException('Görsel en fazla 16 megapiksel ve her kenarı en fazla 6000 piksel olmalı.');
        }
        $image = @imagecreatefromstring(file_get_contents($path));
        if (!$image || imagesx($image)!==$w || imagesy($image)!==$h) {
            throw new DomainException('Görsel okunamadı. Başka bir fotoğraf seç.');
        }
        $scale = min(1,2000/max($w,$h));
        $width = max(1,(int)round($w*$scale));
        $height = max(1,(int)round($h*$scale));
        $canvas = imagecreatetruecolor($width,$height);
        imagefill($canvas,0,0,0xffffff);
        imagecopyresampled($canvas,$image,0,0,0,0,$width,$height,$w,$h);
        unset($image);
        if ($type === 'image/jpeg' && function_exists('exif_read_data')) {
            $rotation = (int)(@exif_read_data($path,'IFD0')['Orientation'] ?? 1);
            if (in_array($rotation,[2,4,5,7],true)) imageflip($canvas,IMG_FLIP_HORIZONTAL);
            $angle = match ($rotation) {3,4=>180, 5,8=>90, 6,7=>-90, default=>0};
            if ($angle) $canvas = imagerotate($canvas,$angle,0xffffff);
        }
        ob_start();
        try {
            $ok = imagejpeg($canvas,null,86);
        } finally {
            $bytes = ob_get_clean();
        }
        if (!$ok || !$bytes || strlen($bytes) > self::MAX_BYTES) {
            throw new DomainException('Fotoğraf işlenemedi. Daha küçük bir görsel seç.');
        }
        return $bytes;
    }
}
