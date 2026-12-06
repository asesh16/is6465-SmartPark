<?php
// Shared summary card (UC-RES-01 Reservation Summary wireframe,
// also used to review changes in UC-RES-03 Edit Reservation), include-only.
// Before including, set:
//   $summary     - the five reservation fields
//   $summaryCost - result of sp_validate_reservation (hours, rate, cost, lot, vehicle)

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Parking Reservation Details</h5>
    </div>

    <div class="card-body">
        <div class="row g-4">

            <div class="col-md-6">
                <h6 class="mb-3">Reservation Details</h6>

                <p><strong>Parking Lot:</strong>
                    <?= h($summaryCost['lot']['Name']) ?>
                </p>

                <p><strong>Reservation Date:</strong>
                    <?= h(sp_fmt_date($summary['reservation_date'])) ?>
                </p>

                <p><strong>Start Time:</strong>
                    <?= h(sp_fmt_time($summary['start_time'])) ?>
                </p>

                <p class="mb-0"><strong>End Time:</strong>
                    <?= h(sp_fmt_time($summary['end_time'])) ?>
                </p>
            </div>

            <div class="col-md-6">
                <h6 class="mb-3">Vehicle Information</h6>

                <p><strong>License Plate:</strong>
                    <?= h($summaryCost['vehicle']['LicensePlate']) ?>
                </p>

                <p><strong>Vehicle Type:</strong>
                    <?= h($summaryCost['vehicle']['VehicleType']) ?>
                </p>

                <p class="mb-0"><strong>Color:</strong>
                    <?= h($summaryCost['vehicle']['Color'] ?? '') ?: '<span class="text-muted">Not provided</span>' ?>
                </p>
            </div>

        </div>

        <hr>

        <div class="text-center">
            <h6>Total Parking Cost</h6>

            <h4 class="text-success mb-1">
                $<?= h(number_format($summaryCost['cost'], 2)) ?>
            </h4>

            <p class="text-muted mb-0">
                <?= h(rtrim(rtrim(number_format($summaryCost['hours'], 1), '0'), '.')) ?> hours
                at $<?= h(number_format($summaryCost['rate'], 2)) ?> per hour
                &middot; based on hourly parking rate
            </p>
        </div>
    </div>
</div>
