<?php
/**
 * Smart Campus — Rate Limiter
 * File: /includes/rate_limiter.php
 *
 * Session-based rate limiting. No Redis/APCu needed.
 * Works on standard XAMPP/shared hosting.
 *
 * Usage:
 *   RateLimiter::check('login', 5, 300);  // max 5 attempts per 5 min
 *   RateLimiter::hit('login');            // record an attempt
 *   RateLimiter::reset('login');          // clear after success
 */
class RateLimiter {

    /**
     * Check if the rate limit is exceeded for an action.
     * Sends a JSON error or redirects if blocked.
     *
     * @param string $action   Unique key (e.g. 'login', 'complaint_submit')
     * @param int    $maxHits  Maximum attempts allowed
     * @param int    $window   Time window in seconds
     * @param bool   $jsonMode Return JSON instead of redirect on block
     */
    public static function check(
        string $action,
        int    $maxHits  = 10,
        int    $window   = 60,
        bool   $jsonMode = false
    ): void {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "rl_{$action}_{$ip}";

        // Initialise bucket
        if (empty($_SESSION[$key])) {
            $_SESSION[$key] = ['hits' => 0, 'reset_at' => time() + $window];
        }

        // Reset window if expired
        if (time() > $_SESSION[$key]['reset_at']) {
            $_SESSION[$key] = ['hits' => 0, 'reset_at' => time() + $window];
        }

        if ($_SESSION[$key]['hits'] >= $maxHits) {
            $waitSecs = $_SESSION[$key]['reset_at'] - time();
            $msg      = "Too many attempts. Please wait {$waitSecs} seconds before trying again.";

            if ($jsonMode) {
                json_response(['error' => true, 'message' => $msg, 'rate_limited' => true], 429);
            }

            // Flash and redirect back
            flash('danger', $msg);
            $back = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/auth/login.php');
            header('Location: ' . $back);
            exit;
        }
    }

    /**
     * Record one hit for an action.
     */
    public static function hit(string $action): void {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "rl_{$action}_{$ip}";
        if (!empty($_SESSION[$key])) {
            $_SESSION[$key]['hits']++;
        }
    }

    /**
     * Clear hits after a successful action (e.g. successful login).
     */
    public static function reset(string $action): void {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "rl_{$action}_{$ip}";
        unset($_SESSION[$key]);
    }

    /**
     * Return remaining attempts for display in UI.
     */
    public static function remaining(string $action, int $maxHits = 10): int {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "rl_{$action}_{$ip}";
        if (empty($_SESSION[$key])) return $maxHits;
        if (time() > $_SESSION[$key]['reset_at']) return $maxHits;
        return max(0, $maxHits - $_SESSION[$key]['hits']);
    }
}
