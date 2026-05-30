<?php
/**
 * Smart Campus — User Model
 * File: /modules/User.php
 *
 * All database operations related to the users table.
 * Used by auth pages and admin user management.
 */

class User {

    // ── Fetch ──────────────────────────────────────────────────

    public static function findById(int $id): array|false {
        return db_fetch(
            "SELECT * FROM users WHERE id = ? AND is_active = 1 LIMIT 1",
            [$id]
        );
    }

    public static function findByEmail(string $email): array|false {
        return db_fetch(
            "SELECT * FROM users WHERE email = ? LIMIT 1",
            [strtolower(trim($email))]
        );
    }

    public static function findByResetToken(string $token): array|false {
        return db_fetch(
            "SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1",
            [$token]
        );
    }

    // ── Auth ───────────────────────────────────────────────────

    /**
     * Attempt login. Returns user row on success, false on failure.
     */
    public static function attempt(string $email, string $password): array|false {
        $user = self::findByEmail($email);
        if (!$user) return false;
        if (!$user['is_active']) return false;
        if (!password_verify($password, $user['password'])) return false;

        // Update last login timestamp
        db_execute(
            "UPDATE users SET last_login = NOW() WHERE id = ?",
            [$user['id']]
        );

        return $user;
    }

    // ── Create / Register ──────────────────────────────────────

    public static function register(array $data): int|false {
        // Check email uniqueness
        if (self::findByEmail($data['email'])) return false;

        $id = db_insert(
            "INSERT INTO users (name, email, password, role, student_id, department, phone, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                sanitize_string($data['name']),
                strtolower(trim($data['email'])),
                password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]),
                $data['role']       ?? ROLE_STUDENT,
                $data['student_id'] ?? null,
                $data['department'] ?? null,
                $data['phone']      ?? null,
            ]
        );
        return $id ? (int)$id : false;
    }

    // ── Password Reset ─────────────────────────────────────────

    public static function setResetToken(int $userId): string {
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        db_execute(
            "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?",
            [$token, $expires, $userId]
        );
        return $token;
    }

    public static function resetPassword(string $token, string $newPassword): bool {
        $user = self::findByResetToken($token);
        if (!$user) return false;

        db_execute(
            "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?",
            [password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]), $user['id']]
        );
        return true;
    }

    // ── Update ─────────────────────────────────────────────────

    public static function updateProfile(int $id, array $data): bool {
        $rows = db_execute(
            "UPDATE users SET name = ?, phone = ?, department = ?, updated_at = NOW() WHERE id = ?",
            [
                sanitize_string($data['name']),
                $data['phone']      ?? null,
                $data['department'] ?? null,
                $id,
            ]
        );
        return $rows > 0;
    }

    public static function updatePassword(int $id, string $newPassword): bool {
        $rows = db_execute(
            "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?",
            [password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]), $id]
        );
        return $rows > 0;
    }

    public static function updateAvatar(int $id, string $filename): void {
        db_execute(
            "UPDATE users SET profile_pic = ?, updated_at = NOW() WHERE id = ?",
            [$filename, $id]
        );
    }

    // ── Helpers ────────────────────────────────────────────────

    /**
     * Return initials for avatar placeholder: "Arjun Sharma" → "AS"
     */
    public static function initials(string $name): string {
        $parts = explode(' ', trim($name));
        $init  = '';
        foreach ($parts as $part) $init .= strtoupper($part[0] ?? '');
        return substr($init, 0, 2);
    }

    /**
     * List of departments for the registration dropdown.
     */
    public static function departments(): array {
        return [
            'Computer Science & Engineering',
            'Electronics & Communication Engineering',
            'Mechanical Engineering',
            'Civil Engineering',
            'Electrical Engineering',
            'Information Technology',
            'Chemical Engineering',
            'Biotechnology',
            'Mathematics & Computing',
            'Physics',
            'Chemistry',
            'Management Studies',
            'Administration',
            'Other',
        ];
    }
}
