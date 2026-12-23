<?php
/**
 * Cross-Site Request Forgery (CSRF) Protection Helper.
 *
 * Generates and stores a per-session random token that must be included
 * in every state-changing form submission to prevent CSRF attacks.
 */

/**
 * Generate a cryptographically secure random hex string (64 chars = 256 bits).
 */
function generate_random_token(): string {
    return bin2hex(openssl_random_pseudo_bytes(32));
}

// Create the CSRF token once per session and keep it in $_SESSION
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = generate_random_token();
}

/**
 * Render a hidden <input> field containing the current CSRF token.
 *
 * Usage inside a <form>:
 *   <?= csrfTokenField() ?>
 */
function csrfTokenField(): string {
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
