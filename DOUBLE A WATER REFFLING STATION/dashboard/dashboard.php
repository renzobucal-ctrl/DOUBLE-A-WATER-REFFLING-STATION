<?php
require_once __DIR__ . '/../TRIPLE_A_IOT/auth.php';

if (isset($_GET["logout"])) {
    unset($_SESSION["user"], $_SESSION["user_id"], $_SESSION["customer_id"], $_SESSION["fullname"]);
    header("Location: ../Index(Login)/index.php");
    exit;
}

if (!isCustomerAuthenticated()) {
    header("Location: ../Index(Login)/index.php");
    exit;
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= htmlspecialchars(ensureCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Dashboard | DOUBLE A WATER STATION</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="style.css?v=154">
    <link rel="stylesheet" href="../SHOP/style.css?v=145">
</head>
<body class="dash">

    <div class="topbar">
        <strong>DOUBLE A PURIFIED WATER STATION</strong>

        <button type="button" class="logout-btn" data-bs-toggle="modal" data-bs-target="#logoutModal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <path d="M16 17l5-5-5-5"/>
                <path d="M21 12H9"/>
            </svg>
            <span>Logout</span>
        </button>
    </div>

    <!-- shop  -->
    <div class="section active" id="shop">
        <?php include __DIR__ . "/../SHOP/shop.php"; ?>
    </div>

    <!-- MAP -->
    <div class="section" id="map-section">
        <div class="customer-tracking-layout">
            <aside class="customer-tracking-panel">
                <h5 class="mb-2">Track your delivery</h5>
                <p id="customer-tracking-status" class="text-muted" role="status" aria-live="polite">
                    Makikita rito ang driver kapag na-assign at nagsimula na ang delivery.
                </p>
                <div class="customer-tracking-actions">
                    <button type="button" class="btn btn-outline-primary" id="set-delivery-location">
                        Use this device's GPS for my delivery pin
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="pick-delivery-location">
                        Pick delivery pin on map
                    </button>
                </div>
                <p id="customer-location-status" class="small text-muted mt-2" role="status" aria-live="polite"></p>
                <div id="customer-orders"></div>
                <div class="gallon-request-map-card">
                    <h6 class="mb-2">Gallon Request</h6>
                    <div class="gallon-request-options" aria-label="Gallon request choices">
                        <button type="button" class="btn gallon-request-option" data-request-type="Refill">Refill</button>
                        <button type="button" class="btn gallon-request-option" data-request-type="Repair">Repair</button>
                        <button type="button" class="btn gallon-request-option" data-request-type="Buy New">Buy New</button>
                    </div>
                    <div class="gallon-request-confirm d-none" role="dialog" aria-live="polite">
                        <strong>Confirm <span class="gallon-request-confirm-type"></span> request?</strong>
                        <span class="text-muted small">Are you sure you want to submit this gallon request?</span>
                        <div class="gallon-request-confirm-actions">
                            <button type="button" class="btn btn-outline-secondary gallon-request-cancel">Cancel</button>
                            <button type="button" class="btn btn-primary gallon-request-yes">Yes</button>
                        </div>
                    </div>
                    <div class="gallon-request-loading d-none" role="status" aria-live="polite">
                        <span class="gallon-request-spinner-dark" aria-hidden="true"></span>
                        <span>Sending <strong class="gallon-request-loading-type"></strong> request...</span>
                    </div>
                    <div class="gallon-request-sent d-none" role="status" aria-live="polite">
                        <div class="gallon-request-success-icon" aria-hidden="true">âœ“</div>
                        <strong>Request sent</strong>
                        <span class="gallon-request-sent-id"></span>
                        <button type="button" class="btn btn-outline-primary gallon-request-another">Send another request</button>
                    </div>
                </div>
            </aside>
            <div id="customer-tracking-map" aria-label="Map showing your driver and delivery destination"></div>
        </div>
    </div>

    
    <!-- PROFILE -->
    <div class="section" id="profile">
        <?php include __DIR__ . "/profile.php"; ?>
    </div>

    <!-- BOTTOM MENU -->
    <nav class="bottom-nav">
        <button type="button" class="active" data-target="shop">
            <span class="icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9L5 4H19L21 9"/>
                    <path d="M3 9q1.5 3 3 0q1.5 3 3 0q1.5 3 3 0q1.5 3 3 0q1.5 3 3 0q1.5 3 3 0"/>
                    <path d="M5 12V20M19 12V20M3 20H21"/>
                    <path d="M8 20V14H12V20"/>
                    <rect x="14" y="14" width="3" height="3"/>
                </svg>
            </span>Shop
        </button>

        <button type="button" data-target="map-section">
            <span class="icon">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <path fill-rule="evenodd" d="M12 2C8.1 2 5 5.1 5 9c0 5.2 7 13 7 13s7-7.8 7-13c0-3.9-3.1-7-7-7zM12 6.5a2.5 2.5 0 1 0 0 5a2.5 2.5 0 1 0 0-5z"/>
                </svg>
            </span>Track
        </button>

        <button type="button" data-target="profile">
            <span class="icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                </svg>
            </span>Profile
        </button>
    </nav>

    <!-- LOGOUT CONFIRM -->
    <div class="modal fade logout-modal" id="logoutModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-center p-3">
                <h5 class="mt-2 mb-1">Log out?</h5>
                <p class="text-muted small mb-3">Are you sure you want to log out?</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-cancel w-100" data-bs-dismiss="modal">Cancel</button>
                    <a href="dashboard.php?logout=1" class="btn btn-danger w-100">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../SHOP/java.js?v=146"></script>
    <script src="java.js?v=150"></script>
    <script src="tracking.js?v=155"></script>
</body>
</html>