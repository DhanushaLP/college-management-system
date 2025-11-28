<?php
// includes/session.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require login and optionally require role(s).
 * Usage: require_login(); or require_login(['admin']);
 */
function require_login($allowed_roles = null) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /college_management/login.php");
        exit;
    }
    if ($allowed_roles !== null) {
        // convert to array if single string
        if (!is_array($allowed_roles)) $allowed_roles = [$allowed_roles];
        if (!in_array($_SESSION['role'], $allowed_roles)) {
            // unauthorized - redirect to appropriate dashboard or login
            header("Location: /college_management/login.php");
            exit;
        }
    }
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}
?>
