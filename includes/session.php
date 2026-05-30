<?php
/**
 * Smart Campus - Session Manager
 * File: /includes/session.php
 *
 * Handles secure session start, regeneration, and timeout.
 */

class SessionManager {

    /**
     * Start session with security hardening.
     */
    public static function start(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        // Harden session cookie
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,                    // Browser session only
            'path'     => '/',
            'domain'   => '',
            'secure'   => isset($_SERVER['HTTPS']), // HTTPS only in prod
            'httponly' => true,                 // No JS access
            'samesite' => 'Lax',
        ]);

        session_start();

        // Timeout check
        if (isset($_SESSION['last_activity'])) {
            if ((time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
                self::destroy();
                return;
            }
        }
        $_SESSION['last_activity'] = time();

        // Regenerate session ID periodically to prevent fixation
        if (!isset($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }
    }

    /**
     * Destroy the session completely.
     */
    public static function destroy(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /**
     * Log in a user — store their identity in session.
     */
    public static function login(array $user): void {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email']= $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['last_activity'] = time();
    }

    /**
     * Check if a user is currently logged in.
     */
    public static function isLoggedIn(): bool {
        return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
    }

    /**
     * Return the current user's role.
     */
    public static function role(): string {
        return $_SESSION['user_role'] ?? '';
    }

    /**
     * Return the current user's ID.
     */
    public static function userId(): int {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    /**
     * Require that the user is logged in; redirect if not.
     */
    public static function requireLogin(string $redirect = '/index.php'): void {
        if (!self::isLoggedIn()) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
            header('Location: ' . BASE_URL . $redirect);
            exit;
        }
    }

    /**
     * Require a specific role; redirect if mismatch.
     */
    public static function requireRole(string|array $roles, string $redirect = '/index.php'): void {
        self::requireLogin();
        $roles = (array)$roles;
        if (!in_array(self::role(), $roles, true)) {
            header('Location: ' . BASE_URL . $redirect);
            exit;
        }
    }
}

// ── Convenience wrappers ────────────────────────────────────

function is_logged_in(): bool { return SessionManager::isLoggedIn(); }
function current_user_id(): int { return SessionManager::userId(); }
function current_role(): string { return SessionManager::role(); }

function is_admin(): bool { return in_array(current_role(), [ROLE_ADMIN]); }
function is_staff(): bool { return in_array(current_role(), [ROLE_STAFF, ROLE_ADMIN]); }
function is_student(): bool { return current_role() === ROLE_STUDENT; }
