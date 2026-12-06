<?php
// SmartPark shared footer

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<div class="sp-footer-spacer"></div>

<footer class="sp-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; 2026 SmartPark Solutions</span>
        <span>IS 6465 Group 7 Project</span>
    </div>
</footer>
