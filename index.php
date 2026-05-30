<?php
/**
 * Smart Campus — Entry Point
 * File: /index.php
 *
 * Redirects to dashboard if logged in, otherwise to login page.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (SessionManager::isLoggedIn()) {
    $role = SessionManager::role();
    if ($role === ROLE_ADMIN || $role === ROLE_STAFF) {
        redirect('/admin/index.php');
    } else {
        redirect('/student/index.php');
    }
} else {
    redirect('/auth/login.php');
}
