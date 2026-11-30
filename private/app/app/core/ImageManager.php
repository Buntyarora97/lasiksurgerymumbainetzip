<?php
declare(strict_types=1);

final class ImageManager
{
    public static function upload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Choose a valid image to upload.');
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Image must be 5 MB or smaller.');
        $tmp = $file['tmp_name']; $info = @getimagesize($tmp);
        if (!$info || empty($info['mime'])) throw new RuntimeException('The file is not a valid raster image.');
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $info['mime']; if (!isset($map[$mime])) throw new RuntimeException('Only JPG, PNG and WebP images are accepted.');
        if (!function_exists('finfo_open')) throw new RuntimeException('PHP Fileinfo is required for safe uploads.');
        $finfo = new finfo(FILEINFO_MIME_TYPE); if ($finfo->file($tmp) !== $mime) throw new RuntimeException('Image content does not match its format.');
        $name = bin2hex(random_bytes(20)) . '.' . $map[$mime];
        $dir = PUBLIC_PATH . '/uploads'; if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (!move_uploaded_file($tmp, $dir . '/' . $name)) throw new RuntimeException('The upload could not be saved.');
        return ['filename' => $name, 'mime' => $mime, 'width' => (int)$info[0], 'height' => (int)$info[1], 'size' => (int)$file['size']];
    }
}
