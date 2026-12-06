<?php
// Shared Add / Update user form fields (include-only).
// Before including, set:
//   $formValues - the user fields (from sp_read_user_input)
//   $errors     - field => message validation errors
//   $isNewUser  - true on the Add page (Username editable, password required)
//   $roleLocked - true when the role may not be changed (e.g. your own account)

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

$roleLocked = $roleLocked ?? false;
?>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="username" class="form-label">Username</label>
        <?php if ($isNewUser): ?>
            <input id="username" name="username" type="text" maxlength="100" required autocomplete="off"
                   class="form-control<?= sp_field_class($errors, 'username') ?>"
                   value="<?= h($formValues['username']) ?>">
            <?= sp_field_error($errors, 'username') ?>
        <?php else: ?>
            <input id="username" type="text" class="form-control" value="<?= h($formValues['username']) ?>" readonly>
            <div class="form-text">Usernames cannot be changed.</div>
        <?php endif; ?>
    </div>

    <div class="col-md-6 mb-3">
        <label for="name" class="form-label">Full Name</label>
        <input id="name" name="name" type="text" maxlength="150" required
               class="form-control<?= sp_field_class($errors, 'name') ?>"
               value="<?= h($formValues['name']) ?>">
        <?= sp_field_error($errors, 'name') ?>
    </div>

    <div class="col-md-6 mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" maxlength="254" required
               class="form-control<?= sp_field_class($errors, 'email') ?>"
               value="<?= h($formValues['email']) ?>">
        <?= sp_field_error($errors, 'email') ?>
    </div>

    <div class="col-md-6 mb-3">
        <label for="phone" class="form-label">Phone (optional)</label>
        <input id="phone" name="phone" type="text" maxlength="30"
               class="form-control<?= sp_field_class($errors, 'phone') ?>"
               value="<?= h($formValues['phone']) ?>">
        <?= sp_field_error($errors, 'phone') ?>
    </div>

    <div class="col-md-6 mb-3">
        <label for="role" class="form-label">Role</label>
        <?php if ($roleLocked): ?>
            <input type="hidden" name="role" value="<?= h($formValues['role']) ?>">
            <input id="role" type="text" class="form-control" value="<?= h($userRoles[$formValues['role']] ?? $formValues['role']) ?>" readonly>
            <div class="form-text">You cannot change the role of your own account.</div>
        <?php else: ?>
            <select id="role" name="role" required class="form-select<?= sp_field_class($errors, 'role') ?>">
                <option value="">Choose a role</option>
                <?php foreach ($userRoles as $roleValue => $roleLabel): ?>
                    <option value="<?= h($roleValue) ?>" <?= $formValues['role'] === $roleValue ? 'selected' : '' ?>>
                        <?= h($roleLabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= sp_field_error($errors, 'role') ?>
        <?php endif; ?>
    </div>
</div>

<hr>

<p class="text-muted mb-3">
    <?= $isNewUser
        ? 'Choose a password for the new account (8-72 characters).'
        : 'Leave the password fields blank to keep the current password.' ?>
</p>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="password" class="form-label"><?= $isNewUser ? 'Password' : 'New Password (optional)' ?></label>
        <input id="password" name="password" type="password" maxlength="72" autocomplete="new-password"
               <?= $isNewUser ? 'required' : '' ?>
               class="form-control<?= sp_field_class($errors, 'password') ?>">
        <?= sp_field_error($errors, 'password') ?>
    </div>

    <div class="col-md-6 mb-4">
        <label for="confirm-password" class="form-label">Confirm Password</label>
        <input id="confirm-password" name="confirm_password" type="password" maxlength="72" autocomplete="new-password"
               <?= $isNewUser ? 'required' : '' ?>
               class="form-control<?= sp_field_class($errors, 'confirm_password') ?>">
        <?= sp_field_error($errors, 'confirm_password') ?>
    </div>
</div>
