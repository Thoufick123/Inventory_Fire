<?php

require_once __DIR__ . '/../Models/MediaImage.php';
/**
 * Cloudinary Service
 * Handles uploading, deleting, and managing images and documents via Cloudinary REST API.
 * Automatically falls back to local disk storage if Cloudinary is unavailable.
 */

class CloudinaryService {
    public static function inventoryImages(?string $cursor): ?array {
        if (!self::isConfigured() || !function_exists('curl_init')) {
            return null;
        }
        $cloud = rawurlencode((string)env('CLOUDINARY_CLOUD_NAME'));
        $params = ['max_results' => 100];
        if ($cursor !== null) {
            $params['next_cursor'] = $cursor;
        }
        return self::cloudinaryJson("https://api.cloudinary.com/v1_1/{$cloud}/resources/image/upload?" . http_build_query($params), [
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERNAME => env('CLOUDINARY_API_KEY'),
            CURLOPT_PASSWORD => env('CLOUDINARY_API_SECRET'),
        ]);
    }

    public static function imageChecksum(string $url): ?string {
        $publicId = self::libraryPublicId($url);
        if ($publicId === null || !self::isConfigured() || !function_exists('curl_init')) {
            return null;
        }
        $cloud = rawurlencode((string)env('CLOUDINARY_CLOUD_NAME'));
        $result = self::cloudinaryJson("https://api.cloudinary.com/v1_1/{$cloud}/resources/image/upload/" . rawurlencode($publicId), [
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERNAME => env('CLOUDINARY_API_KEY'),
            CURLOPT_PASSWORD => env('CLOUDINARY_API_SECRET'),
            CURLOPT_TIMEOUT => 3,
        ]);
        $checksum = strtolower(trim((string)($result['etag'] ?? ''), '"'));
        return preg_match('/^[a-f0-9]{32}$/D', $checksum) ? $checksum : null;
    }

    public static function storageUsage(): ?array {
        if (!self::isConfigured() || !function_exists('curl_init')) {
            return null;
        }
        $cloud = rawurlencode((string)env('CLOUDINARY_CLOUD_NAME'));
        $result = self::cloudinaryJson("https://api.cloudinary.com/v1_1/{$cloud}/usage", [
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERNAME => env('CLOUDINARY_API_KEY'),
            CURLOPT_PASSWORD => env('CLOUDINARY_API_SECRET'),
        ]);
        if (!isset($result['storage']['usage']) || !is_numeric($result['storage']['usage'])) {
            return null;
        }
        $storageLimit = $result['storage']['limit'] ?? null;
        $creditsUsed = $result['credits']['usage'] ?? null;
        $creditsLimit = $result['credits']['limit'] ?? null;
        return [
            'storage_bytes' => (float)$result['storage']['usage'],
            'storage_limit_bytes' => is_numeric($storageLimit) && $storageLimit > 0 ? (float)$storageLimit : null,
            'credits_used' => is_numeric($creditsUsed) ? (float)$creditsUsed : null,
            'credits_limit' => is_numeric($creditsLimit) && $creditsLimit > 0 ? (float)$creditsLimit : null,
            'last_updated' => is_string($result['last_updated'] ?? null) ? $result['last_updated'] : null,
            'checked_at' => gmdate(DATE_ATOM),
        ];
    }

    public static function libraryPublicId(string $url): ?string {
        $parts = parse_url($url);
        $cloud = (string)env('CLOUDINARY_CLOUD_NAME', '');
        if (($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'res.cloudinary.com' || $cloud === '') {
            return null;
        }
        $prefix = '/' . $cloud . '/image/upload/';
        $path = rawurldecode($parts['path'] ?? '');
        if (!str_starts_with($path, $prefix)) {
            return null;
        }
        $path = preg_replace('#^v[0-9]+/#', '', substr($path, strlen($prefix)));
        if (!preg_match('#^([a-zA-Z0-9_./ -]+)\.(?:avif|bmp|gif|jpe?g|png|webp)$#iD', $path, $matches)
            || preg_match('#(?:^|/)\.{1,2}(?:/|$)#', $matches[1])) {
            return null;
        }
        return $matches[1];
    }

    public static function destroyLibraryImage(string $url): bool {
        $publicId = self::libraryPublicId($url);
        if ($publicId === null || !self::isConfigured() || !function_exists('curl_init')) {
            return false;
        }
        $timestamp = time();
        $signature = sha1("invalidate=true&public_id={$publicId}&timestamp={$timestamp}" . env('CLOUDINARY_API_SECRET'));
        $cloud = rawurlencode((string)env('CLOUDINARY_CLOUD_NAME'));
        $result = self::cloudinaryJson("https://api.cloudinary.com/v1_1/{$cloud}/image/destroy", [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'api_key' => env('CLOUDINARY_API_KEY'),
                'invalidate' => 'true',
                'public_id' => $publicId,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ],
        ]);
        return in_array($result['result'] ?? null, ['ok', 'not found'], true);
    }

    private static function cloudinaryJson(string $url, array $options): ?array {
        $handle = curl_init($url);
        if ($handle === false) {
            return null;
        }
        curl_setopt_array($handle, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 12,
        ]);
        $body = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        $data = $status === 200 && is_string($body) ? json_decode($body, true) : null;
        return is_array($data) ? $data : null;
    }

    /**
     * Check if Cloudinary credentials are fully configured.
     */
    public static function isConfigured(): bool {
        $cloudName = env('CLOUDINARY_CLOUD_NAME', '');
        $apiKey    = env('CLOUDINARY_API_KEY', '');
        $apiSecret = env('CLOUDINARY_API_SECRET', '');

        return !empty($cloudName) && !empty($apiKey) && !empty($apiSecret)
            && $cloudName !== 'your_cloud_name'
            && $apiKey !== 'your_api_key'
            && $apiSecret !== 'your_api_secret';
    }

    /**
     * Fast image optimization before upload:
     * 1. If file is small (<= 800KB) and dimensions <= 1600px, passes directly with ZERO CPU overhead.
     * 2. If oversized (> 1600px or > 1MB), resamples to max 1600px and saves as WebP/JPEG (taking ~20ms vs 15,000ms for AVIF).
     * 3. Documents (PDFs, text) are returned untouched.
     *
     * @param string $sourcePath Path to image on disk
     * @param string $originalName Original filename
     * @param string|null $mimeType Known MIME type
     * @return array [path => string, name => string, mime => string, converted => bool]
     */
    public static function optimizeImageForUpload(string $sourcePath, string $originalName, ?string $mimeType = null): array {
        if (!file_exists($sourcePath)) {
            $detected = $mimeType ?: 'application/octet-stream';
            return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detected, 'converted' => false];
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $detectedMime = $mimeType ?: (@mime_content_type($sourcePath) ?: '');

        // Only process raster images (exclude PDFs, documents, text files, zip, etc.)
        $isImage = str_starts_with($detectedMime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif', 'avif'], true);
        if (!$isImage) {
            return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detectedMime ?: 'application/octet-stream', 'converted' => false];
        }

        $fileSize = @filesize($sourcePath);
        $imageInfo = @getimagesize($sourcePath);

        // Leave unusually large source images to the storage provider instead of decoding them in PHP.
        if ($imageInfo && $imageInfo[0] * $imageInfo[1] > 24000000) {
            return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detectedMime, 'converted' => false];
        }

        // Fast-path: If file is already small (<= 800KB) and reasonably sized (<= 1600x1600), skip re-encoding completely!
        if ($imageInfo && $fileSize && $fileSize <= 819200 && $imageInfo[0] <= 1600 && $imageInfo[1] <= 1600) {
            return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detectedMime, 'converted' => false];
        }

        if (!function_exists('imagecreatetruecolor')) {
            return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detectedMime, 'converted' => false];
        }

        try {
            $img = null;
            $imgType = $imageInfo[2] ?? 0;
            switch ($imgType) {
                case IMAGETYPE_JPEG:
                    if (function_exists('imagecreatefromjpeg')) $img = @imagecreatefromjpeg($sourcePath);
                    break;
                case IMAGETYPE_PNG:
                    if (function_exists('imagecreatefrompng')) $img = @imagecreatefrompng($sourcePath);
                    break;
                case IMAGETYPE_WEBP:
                    if (function_exists('imagecreatefromwebp')) $img = @imagecreatefromwebp($sourcePath);
                    break;
                default:
                    $data = @file_get_contents($sourcePath);
                    if ($data !== false) {
                        $img = @imagecreatefromstring($data);
                    }
                    break;
            }

            if (!$img) {
                return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detectedMime, 'converted' => false];
            }

            $origWidth = imagesx($img);
            $origHeight = imagesy($img);
            $maxDim = 1600;

            if ($origWidth > $maxDim || $origHeight > $maxDim) {
                $ratio = min($maxDim / $origWidth, $maxDim / $origHeight);
                $newWidth = max(1, (int)round($origWidth * $ratio));
                $newHeight = max(1, (int)round($origHeight * $ratio));

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
                imagedestroy($img);
                $img = $resized;
            }

            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $tempDir = sys_get_temp_dir();

            // Prefer WebP (ultra-fast, lightweight, universal browser support)
            if (function_exists('imagewebp')) {
                $targetPath = $tempDir . DIRECTORY_SEPARATOR . 'opt_' . bin2hex(random_bytes(6)) . '.webp';
                if (@imagewebp($img, $targetPath, 82) && file_exists($targetPath) && filesize($targetPath) > 0) {
                    imagedestroy($img);
                    return [
                        'path'      => $targetPath,
                        'name'      => $baseName . '.webp',
                        'mime'      => 'image/webp',
                        'converted' => true,
                    ];
                }
            }

            // Fallback to high-speed JPEG (takes ~15ms)
            if (function_exists('imagejpeg')) {
                $targetPath = $tempDir . DIRECTORY_SEPARATOR . 'opt_' . bin2hex(random_bytes(6)) . '.jpg';
                if (@imagejpeg($img, $targetPath, 82) && file_exists($targetPath) && filesize($targetPath) > 0) {
                    imagedestroy($img);
                    return [
                        'path'      => $targetPath,
                        'name'      => $baseName . '.jpg',
                        'mime'      => 'image/jpeg',
                        'converted' => true,
                    ];
                }
            }

            imagedestroy($img);
        } catch (\Throwable $e) {
            error_log("[CloudinaryService] Optimization error: " . $e->getMessage());
        }

        return ['path' => $sourcePath, 'name' => $originalName, 'mime' => $detectedMime ?: 'image/jpeg', 'converted' => false];
    }

    /**
     * Backward-compatibility alias for convertImageToAvif.
     */
    public static function convertImageToAvif(string $sourcePath, string $originalName, ?string $mimeType = null): array {
        return self::optimizeImageForUpload($sourcePath, $originalName, $mimeType);
    }

    /**
     * Upload an image or file to Cloudinary.
     * Automatically optimizes large images in ~20ms before uploading.
     * If Cloudinary is not configured or network fails, falls back gracefully.
     *
     * @param array|string $file Either $_FILES array item or absolute local filepath
     * @param string $folder Cloudinary folder path (e.g. 'grm_inventory/sellers/rolls')
     * @param string $resourceType 'image', 'raw', or 'auto'
     * @return string|null The uploaded secure URL or local relative path, or null on complete failure
     */
    public static function upload($file, string $folder = 'grm_inventory', string $resourceType = 'auto', ?int $concernId = null): ?string {
        $tmpPath = null;
        $originalName = 'upload';
        $mimeType = null;

        if (is_array($file)) {
            if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                return null;
            }
            $tmpPath = $file['tmp_name'];
            $originalName = $file['name'] ?? 'upload';
            $mimeType = $file['type'] ?? mime_content_type($tmpPath);
        } elseif (is_string($file)) {
            if (!file_exists($file)) {
                return null;
            }
            $tmpPath = $file;
            $originalName = basename($file);
            $mimeType = mime_content_type($file);
        } else {
            return null;
        }

        $detectedImageMime = $resourceType !== 'raw' ? MediaImage::mimeType($tmpPath) : null;
        $hash = $detectedImageMime !== null ? hash_file('sha256', $tmpPath) : false;
        $scope = $hash !== false ? ($concernId ?? MediaImage::scope()) : 0;
        $assetKey = null;
        if ($hash !== false) {
            try {
                $existing = MediaImage::findByHash($scope, $hash)
                    ?? MediaImage::findByCloudChecksum($scope, $tmpPath);
                $existingUrl = $existing['storage_url'] ?? null;
                if (!empty($existing['archived_at']) && !MediaImage::reactivate((int)$existing['id'])) {
                    $existingUrl = null;
                }
                if ($existingUrl !== null && (!str_starts_with($existingUrl, 'uploads/')
                    || is_file(BASE_PATH . '/public/' . $existingUrl))) {
                    if (empty($existing['catalog_reusable']) && MediaImage::catalogSource($folder)) {
                        MediaImage::allowCatalogReuse((int)$existing['id'], $scope);
                    }
                    if ($existing['sha256'] !== $hash) {
                        MediaImage::rememberHash((int)$existing['id'], $scope, $hash);
                    }
                    return $existingUrl;
                }
            } catch (PDOException $e) {
                error_log('[Media Manager] Could not look up the image: ' . $e->getCode());
            }
            $assetKey = $hash;
        }

        // Fast optimization
        $conversion = self::optimizeImageForUpload($tmpPath, $originalName, $detectedImageMime ?? $mimeType);
        $uploadPath = $conversion['path'];
        $uploadName = $conversion['name'];
        $uploadMime = $conversion['mime'];
        $isConverted = $conversion['converted'];

        $effectiveResourceType = ($uploadMime === 'image/webp' || $uploadMime === 'image/avif' || str_starts_with($uploadMime, 'image/')) ? 'image' : $resourceType;
        $storageFolder = $assetKey !== null ? MediaImage::FOLDER . '/' . $scope : $folder;
        if ($assetKey !== null) {
            $extension = $uploadMime === 'image/jpeg' ? 'jpg' : substr($uploadMime, strlen('image/'));
            $uploadName = $assetKey . '.' . $extension;
        }

        try {
            if ($hash !== false && $isConverted) {
                try {
                    $matched = MediaImage::findByCloudChecksum($scope, $uploadPath);
                    if ($matched && (empty($matched['archived_at']) || MediaImage::reactivate((int)$matched['id']))) {
                        MediaImage::rememberHash((int)$matched['id'], $scope, $hash);
                        if (MediaImage::catalogSource($folder)) {
                            MediaImage::allowCatalogReuse((int)$matched['id'], $scope);
                        }
                        return $matched['storage_url'];
                    }
                } catch (PDOException $e) {
                    error_log('[Media Manager] Could not match optimized image: ' . $e->getCode());
                }
            }
            $url = self::isConfigured() && function_exists('curl_init')
                ? self::uploadToCloudinaryApi($uploadPath, $storageFolder, $uploadName, $uploadMime, $effectiveResourceType, $assetKey)
                : null;
            $url ??= self::saveToLocal($uploadPath, $storageFolder, $uploadName, $assetKey !== null);
            if ($url !== null && $hash !== false) {
                try {
                    MediaImage::register($scope, $hash, basename($originalName), $detectedImageMime, (int)filesize($tmpPath), $url, $folder);
                } catch (PDOException $e) {
                    error_log('[Media Manager] Could not register the uploaded image: ' . $e->getCode());
                }
            }
            if ($url === null) {
                error_log('[CloudinaryService] Upload failed and file could not be saved locally.');
            }
            return $url;
        } finally {
            if ($isConverted && file_exists($uploadPath)) {
                @unlink($uploadPath);
            }
        }
    }

    /**
     * Save a file to local public/uploads storage as a fallback.
     */
    private static function saveToLocal(string $sourcePath, string $folder, string $uploadName, bool $shared = false): ?string {
        $cleanFolder = trim(str_replace('..', '', $folder), '/');
        $uploadDir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/public/uploads/' . $cleanFolder;
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $uploadName);
        $uniqueName = $shared ? $safeName : time() . '_' . bin2hex(random_bytes(4)) . '_' . $safeName;
        $destination = $uploadDir . '/' . $uniqueName;
        if ($shared) {
            if (!is_file($destination)) {
                $staging = tempnam($uploadDir, '.media-');
                if ($staging === false) {
                    return null;
                }
                try {
                    if (!@copy($sourcePath, $staging) || (!@rename($staging, $destination) && !is_file($destination))) {
                        return null;
                    }
                } finally {
                    if (is_file($staging)) {
                        @unlink($staging);
                    }
                }
            }
            return 'uploads/' . $cleanFolder . '/' . $uniqueName;
        }
        if (@copy($sourcePath, $destination)) {
            return 'uploads/' . $cleanFolder . '/' . $uniqueName;
        }
        return null;
    }

    /**
     * Upload several files concurrently and return URLs keyed by the input keys.
     */
    public static function uploadMany(array $files, string $folder = 'grm_inventory', string $resourceType = 'auto'): array {
        $results = array_fill_keys(array_keys($files), null);
        if (!$files) {
            return $results;
        }

        if (!self::isConfigured() || !function_exists('curl_multi_init')) {
            foreach ($files as $key => $file) {
                $results[$key] = self::upload($file, $folder, $resourceType);
            }
            return $results;
        }

        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $apiKey = env('CLOUDINARY_API_KEY');
        $apiSecret = env('CLOUDINARY_API_SECRET');
        $cleanFolder = trim($folder, '/');
        $multiHandle = curl_multi_init();
        $handles = [];
        $tempFilesToClean = [];

        try {
            foreach ($files as $key => $file) {
                if (!is_array($file) || empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    continue;
                }

                $sourcePath = $file['tmp_name'];
                if ($resourceType !== 'raw' && MediaImage::mimeType($sourcePath) !== null) {
                    $results[$key] = self::upload($file, $folder, $resourceType);
                    continue;
                }
                $sourceName = $file['name'] ?? 'upload';
                $sourceMime = $file['type'] ?? mime_content_type($sourcePath);

                // Convert image to AVIF format
                $conversion = self::convertImageToAvif($sourcePath, $sourceName, $sourceMime);
                $uploadPath = $conversion['path'];
                $uploadName = $conversion['name'];
                $uploadMime = $conversion['mime'];
                if ($conversion['converted']) {
                    $tempFilesToClean[] = $uploadPath;
                }

                $effectiveResourceType = ($uploadMime === 'image/avif' || str_starts_with($uploadMime, 'image/')) ? 'image' : $resourceType;

                $timestamp = time();
                $params = ['folder' => $cleanFolder, 'timestamp' => $timestamp];
                ksort($params);
                $paramString = '';
                foreach ($params as $paramName => $paramValue) {
                    $paramString .= ($paramString !== '' ? '&' : '') . $paramName . '=' . $paramValue;
                }
                $signature = sha1($paramString . $apiSecret);
                $curlFile = new CURLFile(
                    $uploadPath,
                    $uploadMime ?: 'application/octet-stream',
                    $uploadName
                );
                $handle = curl_init();
                curl_setopt_array($handle, [
                    CURLOPT_URL            => "https://api.cloudinary.com/v1_1/{$cloudName}/{$effectiveResourceType}/upload",
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => [
                        'file'      => $curlFile,
                        'api_key'   => $apiKey,
                        'timestamp' => $timestamp,
                        'folder'    => $cleanFolder,
                        'signature' => $signature,
                    ],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_TCP_NODELAY    => 1,
                    CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT        => 30,
                ]);
                curl_multi_add_handle($multiHandle, $handle);
                $handleId = is_object($handle) ? spl_object_id($handle) : (int)$handle;
                $handles[$handleId] = [
                    'key' => $key,
                    'handle' => $handle,
                    'uploadPath' => $uploadPath,
                    'uploadName' => $uploadName,
                ];
            }

            $running = null;
            do {
                $multiStatus = curl_multi_exec($multiHandle, $running);
                if ($running && $multiStatus === CURLM_OK && curl_multi_select($multiHandle, 1.0) === -1) {
                    usleep(100000);
                }
            } while ($running && $multiStatus === CURLM_OK);

            foreach ($handles as $entry) {
                $handle = $entry['handle'];
                $response = curl_multi_getcontent($handle);
                $httpCode = curl_getinfo($handle, CURLINFO_HTTP_CODE);
                $curlErr = curl_error($handle);
                if ($httpCode === 200 && $response) {
                    $result = json_decode($response, true);
                    $results[$entry['key']] = $result['secure_url'] ?? $result['url'] ?? null;
                }
                if ($results[$entry['key']] === null) {
                    error_log("[CloudinaryService] Batch upload failed (HTTP {$httpCode}): " . ($curlErr ?: (string)$response));
                    $results[$entry['key']] = self::saveToLocal($entry['uploadPath'], $folder, $entry['uploadName']);
                }
                curl_multi_remove_handle($multiHandle, $handle);
                curl_close($handle);
            }
            curl_multi_close($multiHandle);
        } finally {
            foreach ($tempFilesToClean as $tempFile) {
                if (file_exists($tempFile)) {
                    @unlink($tempFile);
                }
            }
        }

        return $results;
    }

    /**
     * Perform direct signed upload to Cloudinary REST API via cURL.
     */
    private static function uploadToCloudinaryApi(string $filePath, string $folder, string $originalName, ?string $mimeType, string $resourceType, ?string $publicId = null): ?string {
        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $apiKey    = env('CLOUDINARY_API_KEY');
        $apiSecret = env('CLOUDINARY_API_SECRET');

        $timestamp = time();
        $cleanFolder = trim($folder, '/');

        // Parameters to sign (sorted alphabetically)
        $params = [
            'folder'    => $cleanFolder,
            'timestamp' => $timestamp,
        ];
        if ($publicId !== null) {
            $params['public_id'] = $publicId;
            $params['overwrite'] = 'false';
        }

        ksort($params);
        $paramStr = '';
        foreach ($params as $k => $v) {
            $paramStr .= ($paramStr !== '' ? '&' : '') . $k . '=' . $v;
        }
        $signature = sha1($paramStr . $apiSecret);

        $cFile = new CURLFile($filePath, $mimeType ?: 'application/octet-stream', $originalName);

        $postFields = $params + [
            'file'      => $cFile,
            'api_key'   => $apiKey,
            'signature' => $signature,
        ];

        $apiUrl = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/upload";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $apiUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TCP_NODELAY    => 1,
            CURLOPT_IPRESOLVE      => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $result = json_decode($response, true);
            if (!empty($result['secure_url'])) {
                return $result['secure_url'];
            }
            if (!empty($result['url'])) {
                return $result['url'];
            }
        }

        // Log error so failures are visible in PHP error log
        error_log("[CloudinaryService] Upload failed (HTTP $httpCode): " . ($curlError ?: (string)$response));

        return null;
    }

    /**
     * Extract public ID from a Cloudinary URL or return the public ID directly.
     *
     * @param string|null $publicIdOrUrl
     * @return string|null
     */
    public static function extractPublicId(?string $publicIdOrUrl): ?string {
        if (empty($publicIdOrUrl)) {
            return null;
        }

        if (str_starts_with($publicIdOrUrl, 'http://') || str_starts_with($publicIdOrUrl, 'https://')) {
            // Match Cloudinary URL pattern: /v1234567890/folder/subfolder/file.ext or /upload/folder/subfolder/file.ext
            if (preg_match('#/(?:v\d+/)?(grm_inventory/[^.\s]+)#', $publicIdOrUrl, $matches)) {
                return $matches[1];
            }
            if (preg_match('#/(?:v\d+/|upload/)?([^/]+/[^.\s]+)\.[a-zA-Z0-9]+$#', $publicIdOrUrl, $matches)) {
                return $matches[1];
            }
            if (preg_match('#/v\d+/(.+?)\.[a-zA-Z0-9]+$#', $publicIdOrUrl, $matches)) {
                return $matches[1];
            }
            return pathinfo(parse_url($publicIdOrUrl, PHP_URL_PATH) ?? $publicIdOrUrl, PATHINFO_FILENAME);
        }

        return $publicIdOrUrl;
    }

    /**
     * Delete an asset from Cloudinary by public ID or URL.
     */
    public static function delete(string $publicIdOrUrl, string $resourceType = 'image'): bool {
        // Several business records may share this image. Only archive its library entry.
        if (str_contains('/' . $publicIdOrUrl, '/' . MediaImage::FOLDER . '/')) {
            return false;
        }
        if (!self::isConfigured() || empty($publicIdOrUrl)) {
            return false;
        }
        if (str_starts_with($publicIdOrUrl, 'https://')) {
            try {
                if (MediaImage::hasLegacyUrl($publicIdOrUrl)) {
                    return false;
                }
            } catch (PDOException $e) {
                if ($e->getCode() !== '42S02') {
                    return false;
                }
            }
        }

        $publicId = self::extractPublicId($publicIdOrUrl) ?? $publicIdOrUrl;

        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $apiKey    = env('CLOUDINARY_API_KEY');
        $apiSecret = env('CLOUDINARY_API_SECRET');

        $timestamp = time();
        $params = [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        ksort($params);
        $paramStr = "public_id={$publicId}&timestamp={$timestamp}";
        $signature = sha1($paramStr . $apiSecret);

        $postFields = [
            'public_id' => $publicId,
            'api_key'   => $apiKey,
            'timestamp' => $timestamp,
            'signature' => $signature,
        ];

        $apiUrl = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/destroy";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $apiUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 20,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $result = json_decode($response, true);
            return ($result['result'] ?? '') === 'ok';
        }

        return false;
    }
}

if (!class_exists('App\Services\CloudinaryService', false)) {
    class_alias('CloudinaryService', 'App\Services\CloudinaryService');
}
