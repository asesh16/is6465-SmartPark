<?php
// Shared Add / Update vehicle form fields (include-only).
// Before including, set:
//   $formValues - license_plate, vehicle_type, color
//   $errors     - field => message validation errors
// Uses $validVehicleTypes from vehicle-data.php

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<div class="mb-3">
    <label for="license-plate" class="form-label">License Plate</label>
    <input id="license-plate" name="license_plate" type="text" maxlength="15" required
           placeholder="Example: 7KP 42R" style="text-transform: uppercase;"
           class="form-control<?= sp_field_class($errors, 'license_plate') ?>"
           value="<?= h($formValues['license_plate']) ?>">
    <div class="form-text">Saved in uppercase. Each plate can be registered only once.</div>
    <?= sp_field_error($errors, 'license_plate') ?>
</div>

<div class="mb-3">
    <label for="vehicle-type" class="form-label">Vehicle Type</label>
    <select id="vehicle-type" name="vehicle_type" required
            class="form-select<?= sp_field_class($errors, 'vehicle_type') ?>">
        <option value="">Choose a vehicle type</option>
        <?php foreach ($validVehicleTypes as $type): ?>
            <option value="<?= h($type) ?>" <?= $formValues['vehicle_type'] === $type ? 'selected' : '' ?>><?= h($type) ?></option>
        <?php endforeach; ?>
    </select>
    <?= sp_field_error($errors, 'vehicle_type') ?>
</div>

<div class="mb-4">
    <label for="color" class="form-label">Color (optional)</label>
    <input id="color" name="color" type="text" maxlength="30"
           class="form-control<?= sp_field_class($errors, 'color') ?>"
           value="<?= h($formValues['color']) ?>">
    <?= sp_field_error($errors, 'color') ?>
</div>
