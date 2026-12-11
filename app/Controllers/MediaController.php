<?php

class MediaController {
    private const MIGRATION_MESSAGE = 'The Media Manager database table is unavailable. Apply the Media Manager migration to enable the library.';

    private function schemaReady(): bool {
        try {
            MediaImage::ensureSchema();
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02' && !in_array((int)($e->errorInfo[1] ?? 0), [1044, 1142], true)) {
                throw $e;
            }
            error_log('[Media Manager] Schema unavailable: ' . $e->getMessage());
        } catch (LogicException $e) {
            error_log('[Media Manager] ' . $e->getMessage());
        }
        return false;
    }

    private function query(): string {
        return is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
    }

    public function index(): void {
        $query = $this->query();
        $archived = ($_GET['archived'] ?? '') === '1';
        $before = max(0, (int)($_GET['before'] ?? 0));
        $schemaReady = $this->schemaReady();
        $scope = MediaImage::libraryScope();
        $images = $schemaReady ? MediaImage::browse($scope, $query, $archived, $before) : [];
        $totalCount = $schemaReady ? MediaImage::countTotal($scope, $query, $archived) : 0;
        $next = count($images) > 48 ? (int)$images[47]['id'] : null;
        Response::view('admin.media', [
            'pageTitle' => 'Media Manager',
            'activeModule' => 'system',
            'activeMenu' => 'media-manager',
            'images' => array_slice($images, 0, 48),
            'totalCount' => $totalCount,
            'query' => $query,
            'archived' => $archived,
            'next' => $next,
            'libraryError' => $schemaReady ? null : self::MIGRATION_MESSAGE,
            'canUpload' => $schemaReady && MediaImage::libraryScope() !== -1 && hasPermission('media_manager', 'create'),
            'canEdit' => hasPermission('media_manager', 'edit'),
            'canDelete' => hasPermission('media_manager', 'delete'),
            'canSync' => $schemaReady && MediaImage::libraryScope() === null,
        ]);
    }

    public function sync(): void {
        if (MediaImage::libraryScope() !== null) {
            Response::jsonError('Switch to Global Admin to sync existing images.', [], 403);
            return;
        }
        if (!$this->schemaReady()) {
            Response::jsonError(self::MIGRATION_MESSAGE, [], 503);
            return;
        }
        $cursor = Session::get('media_cloud_sync_cursor');
        $force = ($_POST['force'] ?? '') === '1';
        if ($force) {
            $cursor = null;
            Session::remove('media_cloud_sync_cursor');
        } elseif ($cursor === null && time() - (int)Session::get('media_cloud_sync_completed', 0) < 900) {
            Response::jsonSuccess('Library is up to date.', ['more' => false, 'reload' => false]);
            return;
        }

        if (($force || !SettingsService::get('media_reference_backfill_completed')) && $cursor === null) {
            try {
                MediaImage::importExistingReferences();
                SettingsService::set('media_reference_backfill_completed', '1', 'media_manager');
            } catch (PDOException | LogicException $e) {
                error_log('[Media Manager] Older record import: ' . $e->getMessage());
            }
        }
        if (CloudinaryService::isConfigured()) {
            Database::ensureColumn('media_images', 'content_md5', 'CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL');
            Database::ensureIndex('media_images', 'idx_media_concern_md5', '`concern_id`, `content_md5`');
            $page = CloudinaryService::inventoryImages(is_string($cursor) ? $cursor : null);
            if (!is_array($page['resources'] ?? null)) {
                Response::jsonError('Cloudinary image sync is temporarily unavailable.', [], 503);
                return;
            }
            foreach ($page['resources'] as $asset) {
                if (is_array($asset)) {
                    MediaImage::importCloudImage($asset);
                }
            }
            if (is_string($page['next_cursor'] ?? null) && $page['next_cursor'] !== '' && $page['next_cursor'] !== $cursor) {
                Session::set('media_cloud_sync_cursor', $page['next_cursor']);
                Response::jsonSuccess('Syncing existing images.', ['more' => true, 'reload' => false]);
                return;
            }
        }
        Session::remove('media_cloud_sync_cursor');
        Session::set('media_cloud_sync_completed', time());
        Response::jsonSuccess('Image library synced.', ['more' => false, 'reload' => true]);
    }

    public function usage(): void {
        header('Cache-Control: private, no-store');
        $force = ($_GET['force'] ?? '') === '1';
        $cached = Session::get('media_cloudinary_usage', []);
        if (!$force && isset($cached['data']) && (int)($cached['expires'] ?? 0) > time()) {
            $data = $cached['data'];
        } else {
            $data = CloudinaryService::storageUsage();
            if ($data === null) {
                $message = CloudinaryService::isConfigured()
                    ? 'Cloudinary usage is temporarily unavailable.'
                    : 'Cloudinary credentials are not configured.';
                Response::jsonError($message, [], 503);
                return;
            }
            Session::set('media_cloudinary_usage', ['data' => $data, 'expires' => time() + 60]);
        }

        $libStats = $this->schemaReady()
            ? Database::fetchOne('SELECT COUNT(*) AS cnt, COALESCE(SUM(size_bytes), 0) AS bytes FROM media_images WHERE archived_at IS NULL')
            : ['cnt' => 0, 'bytes' => 0];
        $data['library_count'] = (int)($libStats['cnt'] ?? 0);
        $data['library_bytes'] = (float)($libStats['bytes'] ?? 0);

        Response::jsonSuccess('Cloudinary usage loaded.', $data);
    }

    public function delete(string $id): void {
        $redirect = url('admin/media' . (($_POST['archived'] ?? '') === '1' ? '?archived=1' : ''));
        if (!ctype_digit($id) || (int)$id < 1) {
            Response::redirect($redirect, 'error', 'Invalid image.');
            return;
        }
        if (!$this->schemaReady()) {
            Response::redirect($redirect, 'error', self::MIGRATION_MESSAGE);
            return;
        }
        try {
            MediaImage::deletePermanently((int)$id, MediaImage::libraryScope());
        } catch (DomainException $e) {
            Response::redirect($redirect, 'error', $e->getMessage());
            return;
        } catch (Throwable $e) {
            error_log('[Media Manager] Permanent deletion failed: ' . $e->getMessage());
            Response::redirect($redirect, 'error', 'Permanent deletion could not be confirmed. Refresh the library and try again.');
            return;
        }
        Session::remove('media_cloudinary_usage');
        AuditService::log('media_manager', 'DELETE', 'media_images', (int)$id);
        Response::redirect($redirect, 'success', 'Image permanently deleted from storage and the library.');
    }

    public function search(): void {
        $scope = MediaImage::libraryScope();
        if ($scope === null) {
            $requestedScope = $_GET['concern_id'] ?? '';
            $scope = is_string($requestedScope) && ctype_digit($requestedScope) ? max(1, (int)$requestedScope) : 1;
        }
        if (!$this->schemaReady()) {
            Response::jsonError(self::MIGRATION_MESSAGE, [], 503);
            return;
        }
        $images = MediaImage::browse($scope, $this->query(), false, 0, true);
        $items = array_map(static fn(array $image): array => [
            'id' => (int)$image['id'],
            'name' => $image['original_name'],
            'url' => uploadUrl($image['storage_url']),
        ], array_slice($images, 0, 48));
        Response::jsonSuccess('Images loaded.', ['items' => $items]);
    }

    public function upload(): void {
        if (MediaImage::libraryScope() === -1) {
            Response::error(403, 'Select an assigned concern before uploading images.');
            return;
        }
        $file = $_FILES['image'] ?? [];
        $path = $file['tmp_name'] ?? '';
        $bytes = is_string($path) && is_uploaded_file($path) ? filesize($path) : false;
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !$bytes
            || $bytes > MediaImage::MAX_UPLOAD_BYTES || MediaImage::mimeType($path) === null) {
            Response::redirect(url('admin/media'), 'error', 'Choose a supported image up to 10 MB.');
            return;
        }
        if (!$this->schemaReady()) {
            Response::redirect(url('admin/media'), 'error', self::MIGRATION_MESSAGE);
            return;
        }
        try {
            $hash = hash_file('sha256', $path);
            $scope = resolveSubmittedConcernId();
            $existing = $hash ? (MediaImage::findByHash($scope, $hash) ?? MediaImage::findByCloudChecksum($scope, $path)) : null;
            if (!empty($existing['archived_at']) && !hasPermission('media_manager', 'edit')) {
                Response::redirect(url('admin/media?archived=1'), 'error', 'This image is archived. Ask a staff member with Media Manager edit access to restore it.');
                return;
            }
            $stored = CloudinaryService::upload($file, MediaImage::FOLDER, 'image', $scope);
            $registered = $hash && MediaImage::findByHash($scope, $hash);
            if (!$stored || !$registered) {
                Response::redirect(url('admin/media'), 'error', 'The image could not be added to the library.');
                return;
            }
            Response::redirect(url('admin/media'), 'success', $existing
                ? 'This image is already in the library. The existing asset was reused.'
                : 'Image added to the library.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
            Response::error(503, 'Apply the Media Manager database migration before uploading.');
        }
    }

    public function update(string $id): void {
        $name = $_POST['name'] ?? '';
        if (!ctype_digit($id) || (int)$id < 1 || !is_string($name) || trim($name) === '') {
            Response::redirect(url('admin/media'), 'error', 'Enter an image name.');
            return;
        }
        if (!$this->schemaReady()) {
            Response::redirect(url('admin/media'), 'error', self::MIGRATION_MESSAGE);
            return;
        }
        $sourceArchived = ($_POST['archived'] ?? '') === '1';
        $archive = match ($_POST['action'] ?? '') {
            'archive' => true,
            'restore' => false,
            default => $sourceArchived,
        };
        MediaImage::update((int)$id, MediaImage::libraryScope(), mb_substr(trim($name), 0, 255), $archive);
        Response::redirect(url('admin/media' . ($sourceArchived ? '?archived=1' : '')), 'success', 'Library entry updated.');
    }
}
