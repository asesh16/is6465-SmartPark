<?php
// Enforce an allow-list of roles on page entry.

require_once __DIR__ . '/require-login.php';

function require_role(array $allowedRoles): void
{
    global $currentRole;

    if (!in_array($currentRole, $allowedRoles, true)) {
        header('Location: ' . sp_app_base_path() . 'security/unauthorized.php');
        exit;
    }
}
