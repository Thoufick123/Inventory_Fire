<?php

class MediaImage {
    public const FOLDER = 'grm_inventory/media_library';
    public const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;

    public static function ensureSchema(): void {
        try {
            Database::fetchOne('SELECT 1 FROM media_images LIMIT 1');
            return;
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02' || Database::inTransaction()) {
                throw $e;
            }
        }

        $migration = BASE_PATH . '/database/migrations/2026_12_26_add_media_manager.sql';
        $sql = is_readable($migration) ? file_get_contents($migration) : false;
        $definition = $sql === false ? '' : trim(explode(';', $sql, 2)[0]);
        if (!str_starts_with($definition, 'CREATE TABLE IF NOT EXISTS `media_images` (')) {
            throw new LogicException('Media Manager table definition is unavailable.');
        }
        // Keep legacy backfill and permission migration separate from web requests.
        Database::execute($definition);
    }

    public static function mimeType(string $path): ?string {
        $mime = is_file($path) ? (@getimagesize($path)['mime'] ?? null) : null;
        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif', 'image/bmp'], true)
            ? $mime : null;
    }

    public static function scope(): int {
        return currentConcernId() ?? 0;
    }

    public static function findByHash(int $scope, string $hash): ?array {
        return Database::fetchOne(
            'SELECT id, sha256, storage_url, catalog_reusable, archived_at FROM media_images WHERE concern_id = ? AND sha256 = ?',
            [$scope, $hash]
        );
    }

    public static function hasLegacyUrl(string $url): bool {
        return Database::fetchOne(
            'SELECT id FROM media_images WHERE storage_url = ? LIMIT 1',
            [$url]
        ) !== null;
    }

    public static function findByCloudChecksum(int $scope, string $path): ?array {
        $checksum = md5_file($path);
        $bytes = filesize($path);
        if ($checksum === false || !$bytes) {
            return null;
        }
        try {
            $existing = Database::fetchOne(
                'SELECT id, sha256, storage_url, catalog_reusable, archived_at FROM media_images
                 WHERE concern_id = ? AND content_md5 = ? AND size_bytes = ?
                 ORDER BY archived_at IS NULL DESC, id ASC LIMIT 1',
                [$scope, $checksum, $bytes]
            );
            if ($existing || !CloudinaryService::isConfigured()) {
                return $existing;
            }
            // Some older Cloudinary list responses omit ETags. Look up only same-size candidates.
            $candidates = Database::fetchAll(
                "SELECT id, sha256, storage_url, catalog_reusable, archived_at FROM media_images
                 WHERE concern_id = ? AND size_bytes = ? AND content_md5 IS NULL
                   AND storage_url LIKE 'https://res.cloudinary.com/%'
                 ORDER BY archived_at IS NULL DESC, id ASC LIMIT 3",
                [$scope, $bytes]
            );
            foreach ($candidates as $candidate) {
                $storedChecksum = CloudinaryService::imageChecksum($candidate['storage_url']);
                if ($storedChecksum === null) {
                    continue;
                }
                Database::execute('UPDATE media_images SET content_md5 = ? WHERE id = ?', [$storedChecksum, $candidate['id']]);
                if (hash_equals($storedChecksum, $checksum)) {
                    return $candidate;
                }
            }
            return null;
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S22') {
                throw $e;
            }
            return null;
        }
    }

    public static function rememberHash(int $id, int $scope, string $hash): void {
        Database::execute('UPDATE IGNORE media_images SET sha256 = ? WHERE id = ? AND concern_id = ?', [$hash, $id, $scope]);
    }

    public static function importExistingReferences(): void {
        $migration = BASE_PATH . '/database/migrations/2026_12_26_add_media_manager.sql';
        $sql = is_readable($migration) ? file_get_contents($migration) : false;
        $statement = $sql === false ? false : strstr($sql, 'INSERT INTO media_images (');
        if ($statement === false) {
            throw new LogicException('Media image import statement is unavailable.');
        }
        Database::execute(trim(explode(';', $statement, 2)[0]));
    }

    public static function importCloudImage(array $asset): void {
        $url = $asset['secure_url'] ?? '';
        $publicId = $asset['public_id'] ?? '';
        if (!is_string($url) || strlen($url) > 500 || !is_string($publicId)
            || CloudinaryService::libraryPublicId($url) !== $publicId || $publicId === '') {
            return;
        }
        $format = strtolower((string)($asset['format'] ?? ''));
        if (!in_array($format, ['avif', 'bmp', 'gif', 'jpeg', 'jpg', 'png', 'webp'], true)) {
            return;
        }
        $bytes = max(0, (int)($asset['bytes'] ?? 0));
        $etag = strtolower(trim((string)($asset['etag'] ?? ''), '"'));
        $checksum = preg_match('/^[a-f0-9]{32}$/D', $etag) ? $etag : null;
        $updated = Database::execute(
            'UPDATE media_images SET size_bytes = IF(? > 0, ?, size_bytes), content_md5 = COALESCE(?, content_md5) WHERE storage_url = ?',
            [$bytes, $bytes, $checksum, $url]
        );
        if ($updated > 0) {
            return;
        }
        $managed = preg_match('#^' . self::FOLDER . '/([0-9]+)/([a-f0-9]{64})$#D', $publicId, $matches);
        $scope = $managed ? (int)$matches[1] : 0;
        $hash = $managed ? $matches[2] : hash('sha256', 'legacy:' . $url);
        $name = $asset['display_name'] ?? basename($publicId) . '.' . $format;
        Database::execute(
            'INSERT IGNORE INTO media_images (concern_id, sha256, original_name, mime_type, size_bytes, storage_url, source_folder, content_md5)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$scope, $hash, mb_substr((string)$name, 0, 255), 'image/' . ($format === 'jpg' ? 'jpeg' : $format),
                $bytes, $url, mb_substr(dirname($publicId), 0, 150), $checksum]
        );
    }

    public static function catalogSource(string $folder): bool {
        return in_array($folder, [self::FOLDER, 'grm_inventory/catalog'], true);
    }

    public static function register(int $scope, string $hash, string $name, string $mime, int $bytes, string $url, string $folder): void {
        Database::execute(
            'INSERT INTO media_images (concern_id, sha256, original_name, mime_type, size_bytes, storage_url, source_folder, catalog_reusable)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE
             storage_url = VALUES(storage_url), catalog_reusable = GREATEST(catalog_reusable, VALUES(catalog_reusable))',
            [$scope, $hash, mb_substr($name, 0, 255), $mime, $bytes, $url, mb_substr($folder, 0, 150), (int)self::catalogSource($folder)]
        );
    }

    public static function allowCatalogReuse(int $id, int $scope): void {
        Database::execute('UPDATE media_images SET catalog_reusable = 1 WHERE id = ? AND concern_id = ?', [$id, $scope]);
    }

    public static function reactivate(int $id): bool {
        return Database::execute('UPDATE media_images SET archived_at = NULL WHERE id = ? AND archived_at IS NOT NULL', [$id]) > 0
            || Database::fetchOne('SELECT id FROM media_images WHERE id = ? AND archived_at IS NULL FOR UPDATE', [$id]) !== null;
    }

    public static function deletePermanently(int $id, ?int $scope): void {
        Database::beginTransaction();
        try {
            $sql = 'SELECT storage_url FROM media_images WHERE id = ?';
            $params = [$id];
            if ($scope !== null) {
                $sql .= ' AND concern_id = ?';
                $params[] = $scope;
            }
            $image = Database::fetchOne($sql . ' FOR UPDATE', $params);
            if (!$image) {
                throw new DomainException('Image unavailable in this library.');
            }
            $url = $image['storage_url'];
            $publicId = CloudinaryService::libraryPublicId($url);
            $local = preg_match('#^(?:public/)?(uploads/[a-zA-Z0-9_./ -]+\.(?:avif|bmp|gif|jpe?g|png|webp))$#iD', $url, $matches)
                && !preg_match('#(?:^|/)\.{1,2}(?:/|$)#', $matches[1]) ? $matches[1] : null;
            if ($publicId === null && $local === null) {
                throw new DomainException('This image is outside the configured Cloudinary library and local uploads.');
            }
            $reference = $local ?? '/' . $publicId . '.';
            if (self::isReferenced($id, $reference, $publicId)) {
                throw new DomainException('This image is still used by an inventory record or another library entry. Remove those references first.');
            }
            if ($local !== null) {
                $filename = BASE_PATH . '/public/' . $local;
                $resolved = realpath($filename);
                $root = realpath(BASE_PATH . '/public/uploads');
                if ($resolved !== false && ($root === false || !str_starts_with($resolved, $root . DIRECTORY_SEPARATOR)
                    || !is_file($resolved) || !@unlink($resolved))) {
                    throw new RuntimeException('The local image could not be deleted. The library entry was kept.');
                }
            } elseif (!CloudinaryService::destroyLibraryImage($url)) {
                throw new RuntimeException('Cloudinary did not confirm deletion. The library entry was kept.');
            }
            Database::execute('DELETE FROM media_images WHERE id = ?', [$id]);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    private static function isReferenced(int $id, string $reference, ?string $publicId): bool {
        if (Database::fetchOne("SELECT id FROM media_images WHERE id <> ? AND INSTR(REPLACE(storage_url, '%20', ' '), ?) > 0 LIMIT 1", [$id, $reference])) {
            return true;
        }
        $columns = Database::fetchAll(
            "SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME <> 'media_images'
               AND DATA_TYPE IN ('varchar', 'char', 'text', 'mediumtext', 'longtext', 'json')
               AND COLUMN_NAME REGEXP 'image|photo|logo|attachment|screenshot|document|receipt|avatar|public_id'"
        );
        foreach ($columns as $column) {
            $table = $column['table_name'];
            $field = $column['column_name'];
            if (!preg_match('/^\w+$/D', $table) || !preg_match('/^\w+$/D', $field)) {
                continue;
            }
            $columnSql = "`$field`";
            $query = "SELECT 1 FROM `$table` WHERE INSTR(REPLACE(REPLACE($columnSql, CHAR(92), ''), '%20', ' '), ?) > 0";
            $params = [$reference];
            if ($publicId !== null && str_contains($field, 'public_id')) {
                $query .= " OR $columnSql = ?";
                $params[] = $publicId;
            }
            if (Database::fetchOne($query . ' LIMIT 1', $params)) {
                return true;
            }
        }
        return false;
    }

    public static function libraryScope(): ?int {
        $scope = self::scope();
        if ($scope > 0) {
            return $scope;
        }
        return isSuperAdmin() ? null : -1;
    }

    public static function browse(?int $scope, string $query, bool $archived, int $before = 0, bool $catalogOnly = false): array {
        $where = [$archived ? 'archived_at IS NOT NULL' : 'archived_at IS NULL'];
        $params = [];
        if ($scope !== null) {
            $where[] = 'concern_id IN (?, 0)';
            $params[] = $scope;
        }
        if ($query !== '') {
            $where[] = 'INSTR(original_name, ?) > 0';
            $params[] = $query;
        }
        if ($before > 0) {
            $where[] = 'id < ?';
            $params[] = $before;
        }
        if ($catalogOnly) {
            $where[] = 'catalog_reusable = 1';
        }
        return Database::fetchAll(
            'SELECT id, concern_id, original_name, size_bytes, storage_url, source_folder, archived_at
             FROM media_images WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 49',
            $params
        );
    }

    public static function countTotal(?int $scope, string $query, bool $archived): int {
        $where = [$archived ? 'archived_at IS NOT NULL' : 'archived_at IS NULL'];
        $params = [];
        if ($scope !== null) {
            $where[] = 'concern_id IN (?, 0)';
            $params[] = $scope;
        }
        if ($query !== '') {
            $where[] = 'INSTR(original_name, ?) > 0';
            $params[] = $query;
        }
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM media_images WHERE ' . implode(' AND ', $where),
            $params
        );
        return (int)($row['cnt'] ?? 0);
    }

    public static function update(int $id, ?int $scope, string $name, bool $archive): void {
        $sql = 'UPDATE media_images SET original_name = ?, archived_at = '
            . ($archive ? 'COALESCE(archived_at, NOW())' : 'NULL') . ' WHERE id = ?';
        $params = [$name, $id];
        if ($scope !== null) {
            $sql .= ' AND concern_id = ?';
            $params[] = $scope;
        }
        Database::execute($sql, $params);
    }

    public static function catalogSelection(mixed $value, int $scope): ?string {
        if ($value === '' || $value === null) {
            return null;
        }
        if (!is_string($value) || !ctype_digit($value) || !hasPermission('media_manager', 'view')
            || (self::libraryScope() !== null && self::libraryScope() !== $scope)) {
            throw new DomainException('That image is unavailable in this concern.');
        }
        $row = Database::fetchOne(
            'SELECT storage_url FROM media_images WHERE id = ? AND concern_id = ? AND archived_at IS NULL AND catalog_reusable = 1',
            [(int)$value, $scope]
        );
        return $row['storage_url'] ?? throw new DomainException('That image is unavailable in this concern.');
    }
}
