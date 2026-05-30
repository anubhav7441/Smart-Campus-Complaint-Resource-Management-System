<?php
/**
 * Smart Campus — Bootstrap / Application Loader
 * File: /includes/bootstrap.php
 *
 * Include ONCE at the very top of every PHP page:
 *   require_once __DIR__ . '/../includes/bootstrap.php';
 */

// ── Load core config ──────────────────────────────────────────
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// ── Load helpers, session, security ──────────────────────────
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/security.php';

// ── Load mailer (lazy — PHPMailer may not be installed) ───────
require_once __DIR__ . '/mailer.php';

// ── Start secured session ─────────────────────────────────────
SessionManager::start();
