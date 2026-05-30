<?php
/**
 * Smart Campus — Auth Middleware
 * File: /includes/auth.php
 *
 * Include at the top of any protected page:
 *
 *   require_once ROOT_PATH . '/includes/auth.php';
 *   Auth::requireStudent();   // Only students
 *   Auth::requireStaff();     // Staff or Admin
 *   Auth::requireAdmin();     // Admin only
 *
 * Also provides Auth::guard() for API endpoints (returns JSON error).
 */

class Auth {

    /**
     * Require any logged-in user. Redirect to login if not.
     */
    public static function requireLogin(): void {
        SessionManager::requireLogin('/auth/login.php');
    }

    /**
     * Require student role.
     */
    public static function requireStudent(): void {
        self::requireLogin();
        if (!is_student()) redirect('/index.php');
    }

    /**
     * Require staff or admin role.
     */
    public static function requireStaff(): void {
        self::requireLogin();
        if (!is_staff()) redirect('/index.php');
    }

    /**
     * Require admin role only.
     */
    public static function requireAdmin(): void {
        self::requireLogin();
        if (!is_admin()) redirect('/index.php');
    }

    /**
     * API guard — sends JSON 401 instead of redirecting.
     */
    public static function guard(string|array $roles = []): void {
        if (!SessionManager::isLoggedIn()) {
            json_response(['error' => true, 'message' => 'Unauthenticated.'], 401);
        }
        if (!empty($roles)) {
            $roles = (array)$roles;
            if (!in_array(current_role(), $roles, true)) {
                json_response(['error' => true, 'message' => 'Unauthorized.'], 403);
            }
        }
    }

    /**
     * Redirect already-logged-in users away from auth pages.
     */
    public static function redirectIfAuthenticated(): void {
        if (!SessionManager::isLoggedIn()) return;
        $role = SessionManager::role();
        if ($role === ROLE_ADMIN || $role === ROLE_STAFF) {
            redirect('/admin/index.php');
        } else {
            redirect('/student/index.php');
        }
    }
}
