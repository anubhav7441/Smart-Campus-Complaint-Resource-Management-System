<?php
/**
 * Smart Campus — Logout
 * File: /auth/logout.php
 *
 * Destroys the session and redirects to login.
 * Can be called as a plain link or a POST action.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    log_activity('logout', 'User logged out', current_user_id());
}

SessionManager::destroy();
flash('success', 'You have been signed out successfully.');
redirect('/auth/login.php');
