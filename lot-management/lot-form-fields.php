<?php
// Shared Add / Update parking lot form fields (include-only).
// Before including, set:
//   $formValues - the lot fields (from sp_read_lot_input)
//   $errors     - field => message validation errors

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<div class="mb-3">
    <label for="name" class="form-label">Lot Name</label>
    <input id="name" name="name" type="text" maxlength="100" required
           class="form-control<?= sp_field_class($errors, 'name') ?>"
           value="<?= h($formValues['name']) ?>">
    <?= sp_field_error($errors, 'name') ?>
</div>

<div class="mb-3">
    <label for="address" class="form-label">Address</label>
    <input id="address" name="address" type="text" maxlength="255" required
           class="form-control<?= sp_field_class($errors, 'address') ?>"
           value="<?= h($formValues['address']) ?>">
    <?= sp_field_error($errors, 'address') ?>
</div>

<div class="row">
    <div class="col-sm-6 mb-3">
        <label for="latitude" class="form-label">Latitude (optional)</label>
        <input id="latitude" name="latitude" type="number" step="0.000001" min="-90" max="90"
               class="form-control<?= sp_field_class($errors, 'latitude') ?>"
               value="<?= h($formValues['latitude']) ?>">
        <?= sp_field_error($errors, 'latitude') ?>
    </div>
    <div class="col-sm-6 mb-3">
        <label for="longitude" class="form-label">Longitude (optional)</label>
        <input id="longitude" name="longitude" type="number" step="0.000001" min="-180" max="180"
               class="form-control<?= sp_field_class($errors, 'longitude') ?>"
               value="<?= h($formValues['longitude']) ?>">
        <?= sp_field_error($errors, 'longitude') ?>
    </div>
</div>

<div class="row">
    <div class="col-sm-6 mb-3">
        <label for="total-spots" class="form-label">Total Spots</label>
        <input id="total-spots" name="total_spots" type="number" min="1" step="1" required
               class="form-control<?= sp_field_class($errors, 'total_spots') ?>"
               value="<?= h($formValues['total_spots']) ?>">
        <?= sp_field_error($errors, 'total_spots') ?>
    </div>
    <div class="col-sm-6 mb-3">
        <label for="available-spots" class="form-label">Available Spots</label>
        <input id="available-spots" name="available_spots" type="number" min="0" step="1"
               class="form-control<?= sp_field_class($errors, 'available_spots') ?>"
               value="<?= h($formValues['available_spots']) ?>">
        <div class="form-text">Between 0 and the total spots. Leave blank on a new lot to open every spot. Reservations update this automatically.</div>
        <?= sp_field_error($errors, 'available_spots') ?>
    </div>
</div>

<div class="mb-4">
    <label for="hourly-rate" class="form-label">Hourly Rate</label>
    <div class="input-group has-validation" style="max-width: 420px;">
        <span class="input-group-text">$</span>
        <input id="hourly-rate" name="hourly_rate" type="number" min="0" max="999.99" step="0.01" required
               class="form-control<?= sp_field_class($errors, 'hourly_rate') ?>"
               value="<?= h($formValues['hourly_rate']) ?>">
    </div>
    <?= sp_field_error($errors, 'hourly_rate') ?>
</div>
