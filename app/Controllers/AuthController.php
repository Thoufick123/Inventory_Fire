<?php
/**
 * Auth Controller
 * Handles login, logout, and password management.
 */

require_once BASE_PATH . '/app/Models/User.php';

class AuthController {
    /**
     * Show login form.
     */
    public function loginForm(): void {
        // Redirect if already logged in
        if (Session::isLoggedIn()) {
            Response::redirect(url('admin/dashboard'));
        }
        Response::viewOnly('auth.login', ['pageTitle' => 'Login']);
    }

    /**
     * Process login.
     */
    public function login(): void {
        // Validate CSRF
        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid form submission. Please try again.');
            Response::redirect(url('login'));
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        Session::set('_old_input', ['username' => $username]);

        // Rate limiting: max 5 failed attempts per 15 minutes per IP + username
        $rateKey = sha1(($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . strtolower($username));
        $rateDir = BASE_PATH . '/storage/cache/rate_limit';
        $rateFile = $rateDir . '/' . $rateKey . '.json';
        $now = time();
        $windowSeconds = 900;
        $maxAttempts = 5;
        $attempts = [];
        if (is_file($rateFile)) {
            $data = json_decode((string)@file_get_contents($rateFile), true);
            if (is_array($data)) {
                $attempts = array_values(array_filter($data, fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));
            }
        }
        if (count($attempts) >= $maxAttempts) {
            Session::flash('error', 'Too many failed login attempts. Please try again in 15 minutes.');
            Response::redirect(url('login'));
        }

        // Validate input
        $validator = Validator::make($_POST)
            ->required('username', 'Username, Email or Employee ID')
            ->required('password', 'Password');

        if ($validator->fails()) {
            Session::flash('error', implode(' ', $validator->allErrors()));
            Response::redirect(url('login'));
        }

        // Find user
        $user = User::findByUsername($username);

        $passwordValid = false;
        if ($user) {
            $passwordValid = !empty($user['password_hash']) && password_verify($password, $user['password_hash']);
            // Bootstrap fallback ONLY in local environment if password_hash is completely empty
            if (!$passwordValid && empty($user['password_hash']) && env('APP_ENV', 'local') === 'local' && ($user['username'] === 'admin' || $user['email'] === 'admin@grm.com')) {
                if ($password === 'admin123') {
                    $passwordValid = true;
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    Database::execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
                }
            }
        }

        if (!$user || !$passwordValid) {
            $attempts[] = $now;
            if (!is_dir($rateDir)) {
                @mkdir($rateDir, 0750, true);
            }
            @file_put_contents($rateFile, json_encode($attempts), LOCK_EX);
            Session::flash('error', 'Invalid username, email, employee ID or password.');
            Response::redirect(url('login'));
        }

        // Clear rate limit on successful login
        if (is_file($rateFile)) {
            @unlink($rateFile);
        }

        // Clean up old input on success
        Session::remove('_old_input');

        // Check if active
        if (!$user['is_active']) {
            Session::flash('error', 'Your account is deactivated. Contact administrator.');
            Response::redirect(url('login'));
        }

        // Regenerate session ID for security
        Session::regenerate();

        // Super admins start globally; staff use their assigned default concern.
        $isSuperAdmin = (int)($user['role_id'] ?? 0) === 1
            || strtolower((string)($user['role_slug'] ?? '')) === 'super_admin';
        $userDefaultConcern = null;
        if (!$isSuperAdmin) {
            $userDefaultConcern = (int)($user['default_concern_id'] ?? 0);
            if ($userDefaultConcern <= 0 && class_exists('Database')) {
                $userDefaultConcern = (int)Database::fetchColumn(
                    "SELECT concern_id FROM user_concerns WHERE user_id = ? ORDER BY is_default DESC, id ASC LIMIT 1",
                    [$user['id']]
                ) ?: 1;
            }
        }

        // Load permissions (scoped to default concern when applicable)
        $permissions = User::getPermissions($user['id'], $userDefaultConcern);

        // Store user in session
        Session::set('user', [
            'id'                   => (int) $user['id'],
            'username'             => $user['username'],
            'emp_id'               => $user['emp_id'] ?? null,
            'full_name'            => $user['full_name'],
            'email'                => $user['email'],
            'role_id'              => (int) $user['role_id'],
            'role_name'            => $user['role_name'],
            'role_slug'            => $user['role_slug'],
            'department'           => $user['department'] ?? null,
            'production_unit_id'   => !empty($user['production_unit_id']) ? (int)$user['production_unit_id'] : null,
            'warehouse_id'         => !empty($user['warehouse_id']) ? (int)$user['warehouse_id'] : null,
            'shop_id'              => !empty($user['shop_id']) ? (int)$user['shop_id'] : null,
            'production_unit_name' => $user['production_unit_name'] ?? null,
            'warehouse_name'       => $user['warehouse_name'] ?? null,
            'shop_name'            => $user['shop_name'] ?? null,
            'default_concern_id'   => $userDefaultConcern ?: null,
            'is_active'            => (int) $user['is_active'],
        ]);
        Session::set('permissions', $permissions);
        if ($isSuperAdmin) {
            Session::set('active_concern_id', 0);
        } elseif ($userDefaultConcern > 0) {
            Session::set('active_concern_id', $userDefaultConcern);
        }

        // Update last login
        User::updateLastLogin($user['id']);

        // The dashboard renders the modules available to this user's permissions.
        $defaultLanding = url('admin/dashboard');

        // Redirect to intended URL or determined landing page
        $intended = (string)Session::get('_intended_url', '');
        Session::remove('_intended_url');
        if ($intended !== '') {
            $basePath = rtrim((string)parse_url(url(''), PHP_URL_PATH), '/');
            $decodedIntended = rawurldecode($intended);
            if ($basePath !== '' && str_starts_with($decodedIntended, $basePath . '/')) {
                $intended = url(ltrim(substr($decodedIntended, strlen($basePath)), '/'));
            } elseif (str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
                $intended = url(ltrim($intended, '/'));
            }
        } else {
            $intended = $defaultLanding;
        }

        Session::flash('success', 'Welcome back, ' . e($user['full_name']) . '!');
        Response::redirect($intended);
    }

    /**
     * Logout.
     */
    public function logout(): void {
        Session::destroy();
        Session::start();
        Session::flash('success', 'You have been logged out successfully.');
        Response::redirect(url('login'));
    }

    /**
     * Show change password form.
     */
    public function changePasswordForm(): void {
        Response::view('auth.change_password', [
            'pageTitle' => 'Change Password',
            'breadcrumb' => [['label' => 'Change Password']],
        ]);
    }

    /**
     * Process password change.
     */
    public function changePassword(): void {
        $fromSettings = ($_POST['redirect_to'] ?? '') === 'settings_security';
        $errorRedirect = $fromSettings ? url('system/settings?tab=security') : url('admin/change-password');
        $successRedirect = $fromSettings ? url('system/settings?tab=security') : url('admin/dashboard');

        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid form submission.');
            Response::redirect($errorRedirect);
        }

        $validator = Validator::make($_POST)
            ->required('current_password', 'Current Password')
            ->required('new_password', 'New Password')
            ->minLength('new_password', 6, 'New Password')
            ->confirmed('new_password', 'confirm_password', 'New Password');

        if ($validator->fails()) {
            Session::flash('error', implode(' ', $validator->allErrors()));
            Response::redirect($errorRedirect);
        }

        $userId = Session::userId();
        $user = User::findById($userId);

        if (!$user || !password_verify($_POST['current_password'], $user['password_hash'])) {
            Session::flash('error', 'Current password is incorrect.');
            Response::redirect($errorRedirect);
        }

        User::changePassword($userId, $_POST['new_password']);

        Session::flash('success', 'Password changed successfully. Please use your new password on your next login.');
        Response::redirect($successRedirect);
    }

    /**
     * Live heartbeat to check if currently logged-in user is still active in DB.
     */
    public function checkSessionStatus(): void {
        if (!Session::isLoggedIn()) {
            Response::json(['active' => false, 'redirect' => url('login')]);
            return;
        }

        $userId = Session::userId();
        if (!$userId) {
            Response::json(['active' => false, 'redirect' => url('login')]);
            return;
        }

        $dbUser = User::findById($userId);
        if (!$dbUser || empty($dbUser['is_active'])) {
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your account has been deactivated by the administrator. Contact administrator.');
            Response::json(['active' => false, 'redirect' => url('login')]);
            return;
        }

        Response::json(['active' => true]);
    }
}
