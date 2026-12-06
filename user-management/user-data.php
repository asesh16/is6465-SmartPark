<?php
// SmartPark User Management shared functions (include-only).
// Loads users, reads the Add/Update user form, and validates it on the server.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/helpers.php';

// Roles stored in users.Role, with the label shown on screen
$userRoles = ['manager' => 'Lot Manager', 'driver' => 'Driver'];

// Load one user by UserID, plus counts of related rows (subqueries), or null
function sp_find_user(PDO $pdo, int $userId): ?array
{
    $statement = $pdo->prepare(
        'SELECT u.UserID, u.Username, u.Name, u.Email, u.Phone, u.Role, u.CreatedAt,
                (SELECT COUNT(*) FROM vehicles v WHERE v.UserID = u.UserID)      AS VehicleCount,
                (SELECT COUNT(*) FROM reservations r WHERE r.UserID = u.UserID)  AS ReservationCount,
                (SELECT COUNT(*) FROM parking_lots l WHERE l.ManagerID = u.UserID) AS LotCount
         FROM users u
         WHERE u.UserID = ?'
    );
    $statement->execute([$userId]);
    $user = $statement->fetch();

    return $user === false ? null : $user;
}

// Read the user form (passwords are not trimmed)
function sp_read_user_input(array $source): array
{
    $input = [];

    foreach (['username', 'name', 'email', 'phone', 'role'] as $field) {
        $input[$field] = is_string($source[$field] ?? null) ? trim($source[$field]) : '';
    }

    foreach (['password', 'confirm_password'] as $field) {
        $input[$field] = is_string($source[$field] ?? null) ? $source[$field] : '';
    }

    return $input;
}

// Validate the user form. Returns field => message errors.
//   $editingId - the user being edited (null when adding)
// When adding, Username and Password are required.
// When editing, Username cannot change and Password is optional.
function sp_validate_user(PDO $pdo, array $input, ?int $editingId = null): array
{
    global $userRoles;
    $errors = [];
    $isNew = ($editingId === null);

    // Username (add only): 3-100 letters, numbers, dots, dashes, underscores; unique
    if ($isNew) {
        if (!preg_match('/^[A-Za-z0-9._-]{3,100}$/', $input['username'])) {
            $errors['username'] = 'Username must be 3-100 characters: letters, numbers, dot, dash, or underscore.';
        } else {
            $statement = $pdo->prepare('SELECT UserID FROM users WHERE Username = ?');
            $statement->execute([$input['username']]);
            if ($statement->fetch() !== false) {
                $errors['username'] = 'That username is already taken.';
            }
        }
    }

    // Full name
    if ($input['name'] === '') {
        $errors['name'] = 'Please enter the full name.';
    } elseif (mb_strlen($input['name']) > 150) {
        $errors['name'] = 'Name cannot exceed 150 characters.';
    }

    // Email: valid format and unique (ignoring the user being edited)
    if (filter_var($input['email'], FILTER_VALIDATE_EMAIL) === false || strlen($input['email']) > 254) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $statement = $pdo->prepare('SELECT UserID FROM users WHERE Email = ? AND UserID <> ?');
        $statement->execute([$input['email'], $editingId ?? 0]);
        if ($statement->fetch() !== false) {
            $errors['email'] = 'That email address is already used by another account.';
        }
    }

    // Phone: optional; digits and common phone punctuation only
    if ($input['phone'] !== '' && !preg_match('/^[0-9+().\- ]{7,30}$/', $input['phone'])) {
        $errors['phone'] = 'Phone may contain 7-30 digits, spaces, +, -, ., and parentheses.';
    }

    // Role must be one of the allowed values
    if (!array_key_exists($input['role'], $userRoles)) {
        $errors['role'] = 'Please choose a role.';
    }

    // Password: required when adding, optional when editing (only changed if filled in)
    if ($isNew || $input['password'] !== '') {
        if (strlen($input['password']) < 8 || strlen($input['password']) > 72) {
            $errors['password'] = 'Password must be 8-72 characters.';
        } elseif ($input['password'] !== $input['confirm_password']) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
    }

    return $errors;
}
