<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

 

if (isset($_GET["logout"])) {

   
unset($_SESSION["user"], $_SESSION["user_id"],
$_SESSION["fullname"]);

   
header("Location: ../Index(Login)/index.php");

    exit;

}

 

if (!isset($_SESSION["user"])) {

   
header("Location: ../Index(Login)/index.php");

    exit;

}

 

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

header("Pragma: no-cache");

 

if (!isset($_SESSION["drivers"])) {

   
$_SESSION["drivers"] = ["Kuya Jun", "Kuya Marco", "Kuya Rey"];

}

 

if (!isset($_SESSION["delivery_orders"])) {

    $today =
date("Y-m-d");

   
$_SESSION["delivery_orders"] = [

        [

           
"id" => "ORD-301",

           
"date" => $today,

           
"barangay" => "Barangay Poblacion",

           
"customer_name" => "Maria Santos",

           
"phone" => "09171234567",

           
"address" => "142 Rizal St., Brgy. Poblacion",

           
"landmark" => "Tapat ng Bakery at Waiting Shed",

           
"lat" => 14.0715,

           
"lng" => 120.6328,

           
"items" => [

               
["name" => "Slim Gallon (Refill)",
"qty" => 4, "price" => 25],

               
["name" => "Round Gallon (Refill)",
"qty" => 2, "price" => 25]

            ],

           
"total_amount" => 150,

           
"payment_status" => "Unpaid",

           
"driver" => "Kuya Jun",

           
"delivery_status" => "Pending",

           
"delivered_at" => null

        ],

        [

           
"id" => "ORD-302",

           
"date" => $today,

           
"barangay" => "Barangay Poblacion",

           
"customer_name" => "Carlo Reyes",

           
"phone" => "09189876543",

           
"address" => "58 Mabini St., Brgy. Poblacion",

           
"landmark" => "Kulay asul na gate sa tabi ng sari-sari store",

           
"lat" => 14.0738,

           
"lng" => 120.6355,

           
"items" => [

               
["name" => "Slim Gallon (Refill)",
"qty" => 6, "price" => 25]

            ],

           
"total_amount" => 150,

           
"payment_status" => "Paid",

           
"driver" => "Kuya Jun",

           
"delivery_status" => "Out for delivery",

           
"delivered_at" => null

        ],

        [

           
"id" => "ORD-303",

           
"date" => $today,

           
"barangay" => "Barangay Bucana",

           
"customer_name" => "Elena Mendoza",

           
"phone" => "09205551234",

           
"address" => "Block 4 Lot 9, Brgy. Bucana",

           
"landmark" => "Malapit sa Basketball Court",

           
"lat" => 14.0662,

           
"lng" => 120.6254,

           
"items" => [

               
["name" => "Round Gallon (Refill)",
"qty" => 5, "price" => 25],

               
["name" => "Alkaline Gallon", "qty"
=> 2, "price" => 35]

            ],

           
"total_amount" => 195,

           
"payment_status" => "Unpaid",

           
"driver" => "Kuya Marco",

           
"delivery_status" => "Pending",

           
"delivered_at" => null

        ],

        [

           
"id" => "ORD-304",

           
"date" => $today,

           
"barangay" => "Barangay Wawa",

            "customer_name"
=> "Pedro Dela Cruz",

           
"phone" => "09954448899",

           
"address" => "Purok 2, Brgy. Wawa",

           
"landmark" => "Likod ng Barangay Hall",

           
"lat" => 14.0792,

           
"lng" => 120.6289,

           
"items" => [

               
["name" => "Slim Gallon (Refill)",
"qty" => 3, "price" => 25]

            ],

           
"total_amount" => 75,

           
"payment_status" => "Paid",

           
"driver" => "Kuya Rey",

           
"delivery_status" => "Delivered",

           
"delivered_at" => date("Y-m-d h:i A")

        ]

    ];

}

 

if ($_SERVER["REQUEST_METHOD"] ===
"POST" && isset($_POST["delivery_ajax"])) {

   
header("Content-Type: application/json");

    $orderId =
$_POST["order_id"] ?? "";

    $field =
$_POST["field"] ?? "";

    $value =
$_POST["value"] ?? "";

 

    foreach
($_SESSION["delivery_orders"] as &$ord) {

        if
($ord["id"] === $orderId) {

            if ($field
=== "payment_status" && in_array($value, ["Paid",
"Unpaid"], true)) {

                $ord["payment_status"]
= $value;

            } elseif
($field === "driver" && trim($value) !== "") {

               
$ord["driver"] = trim($value);

            } elseif
($field === "delivery_status" && in_array($value,
["Pending", "Out for delivery", "Delivered"],
true)) {

               
$ord["delivery_status"] = $value;

                if
($value === "Delivered") {

                   
$ord["delivered_at"] = date("Y-m-d h:i A");

                   
$ord["payment_status"] = "Paid";

                } else
{

                   
$ord["delivered_at"] = null;

                }

            }

            echo
json_encode(["ok" => true, "order" => $ord]);

            exit;

        }

    }

    echo
json_encode(["ok" => false]);

    exit;

}

 

$todayStr = date("Y-m-d");

$activeOrders = [];

$historyOrders = [];

 

foreach ($_SESSION["delivery_orders"] as $ord) {

    if
(($ord["date"] ?? $todayStr) === $todayStr &&
($ord["delivery_status"] ?? "Pending") !==
"Delivered") {

       
$activeOrders[] = $ord;

    } elseif
(($ord["delivery_status"] ?? "") === "Delivered")
{

       
$historyOrders[] = $ord;

    }

}

 

$groupedByBarangay = [];

foreach ($activeOrders as $ord) {

    $brgy =
$ord["barangay"] ?: "Unassigned Barangay";

   
$groupedByBarangay[$brgy][] = $ord;

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta
charset="UTF-8">

    <meta
name="viewport" content="width=device-width, initial-scale=1.0,
viewport-fit=cover">

   
<title>Delivery Dashboard | DOUBLE A WATER STATION</title>

    <link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

    <link
rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <link
rel="stylesheet" href="../dashboard/style.css?v=142">

    <link
rel="stylesheet" href="delivery_dashboard.css?v=142">

</head>

<body class="dash">

 

    <!-- TOPBAR
(Matched to dashboard.php) -->

    <div
class="topbar">

       
<strong>DOUBLE A delivery DASHBOARD</strong>

 

        <a
href="../dashboard/dashboard.php" class="logout-btn
text-decoration-none">

           
<span>Main Menu</span>

        </a>

    </div>

 

    <!-- SECTION 1:
ORDER TODAY (GROUPED BY BARANGAY) -->

    <div
class="section active" id="dd-orders-section">

        <div
class="d-flex align-items-center justify-content-between mb-3">

           
<div>

                <h5
class="mb-0 box-title">Order Today</h5>

               
<small class="text-muted"><?= date("F d, Y") ?> &bull; Grouped by Barangay</small>

           
</div>

            <span
class="chip chip-ok"><?= count($activeOrders) ?>
Active</span>

        </div>

 

        <?php if
(empty($groupedByBarangay)): ?>

            <div
class="box text-center py-4">

               
<div class="fw-semibold text-muted">Walang pending o
out-for-delivery orders ngayon.</div>

               
<small class="text-muted">Buksan ang History tab para
makita ang mga natapos nang delivery.</small>

           
</div>

        <?php else:
?>

            <?php
foreach ($groupedByBarangay as $barangay => $orders): ?>

               
<div class="dd-barangay-block mb-3">

                   
<div class="dd-barangay-banner d-flex align-items-center
justify-content-between">

                       
<span>ðŸ“ <?=
htmlspecialchars($barangay) ?></span>

                       
<span class="dd-barangay-count"><?= count($orders)
?> order(s)</span>

                   
</div>

 

                   
<?php foreach ($orders as $order): ?>

                       
<?php

                       
$isPaid = $order["payment_status"] === "Paid";

                       
$statusClass = match ($order["delivery_status"]) {

                           
"Out for delivery" => "dd-badge-out",

                           
"Delivered" => "dd-badge-delivered",

                           
default => "dd-badge-pending"

                       
};

                       
?>

                       
<div class="box mt-2 dd-order-card"
data-order-id="<?= htmlspecialchars($order["id"])
?>">

                           
<div class="d-flex justify-content-between align-items-start
gap-2">

                                <div>

                                    <div
class="dd-order-id">#<?=
htmlspecialchars($order["id"]) ?></div>

                                    <div
class="profile-name"><?=
htmlspecialchars($order["customer_name"]) ?></div>

                                    <div
class="profile-user">ðŸ“ž <?=
htmlspecialchars($order["phone"]) ?></div>

                                </div>

                                <div
class="text-end">

                                    <span
class="dd-status-badge <?= $statusClass ?> status-pill">

                                        <?=
htmlspecialchars($order["delivery_status"]) ?>

                                   
</span>

                                    <div
class="cart-total mt-1">â‚±<?=
number_format((float)$order["total_amount"], 2) ?></div>

                                </div>

                           
</div>

 

                           
<div class="dd-location-box mt-2">

                               
<div><strong>Address:</strong> <?=
htmlspecialchars($order["address"]) ?></div>

                               
<div><strong>Landmark:</strong> <?=
htmlspecialchars($order["landmark"]) ?></div>

                           
</div>

 

                           
<div class="dd-items-box mt-2">

                                <div
class="small fw-semibold text-secondary mb-1">Items (Uri at Dami
ng Galon)</div>

                                <?php
foreach ($order["items"] as $item): ?>

                                    <div
class="d-flex justify-content-between small py-0.5">

                                       
<span><?= htmlspecialchars($item["name"])
?></span>

                                       
<span class="fw-bold text-primary">x<?=
(int)$item["qty"] ?></span>

                                   
</div>

                                <?php
endforeach; ?>

                           
</div>

 

                           
<div class="row g-2 mt-2">

                                <div
class="col-6">

                                    <label
class="form-label small fw-semibold mb-1">Payment
Status</label>

                                    <select
class="form-select form-select-sm payment-select"
data-order-id="<?= htmlspecialchars($order["id"])
?>">

                                       
<option value="Unpaid" <?= !$isPaid ?
"selected" : "" ?>>Unpaid</option>

                                       
<option value="Paid" <?= $isPaid ? "selected"
: "" ?>>Paid</option>

                                   
</select>

                                </div>

                                <div
class="col-6">

                                    <label
class="form-label small fw-semibold mb-1">Assign
Driver</label>

                                    <select
class="form-select form-select-sm driver-select"
data-order-id="<?= htmlspecialchars($order["id"])
?>">

                                       
<?php foreach ($_SESSION["drivers"] as $drv): ?>

                                           
<option value="<?= htmlspecialchars($drv) ?>" <?=
$order["driver"] === $drv ? "selected" : ""
?>>

                                               
<?= htmlspecialchars($drv) ?>

                                           
</option>

                                       
<?php endforeach; ?>

                                   
</select>

                                </div>

                           
</div>

 

                           
<div class="row g-2 mt-2 align-items-end">

                                <div
class="col-7">

                                    <label
class="form-label small fw-semibold mb-1">Delivery
Status</label>

                                    <select
class="form-select form-select-sm delivery-status-select"
data-order-id="<?= htmlspecialchars($order["id"])
?>">

                                       
<option value="Pending" <?= $order["delivery_status"]
=== "Pending" ? "selected" : ""
?>>Pending</option>

                                       
<option value="Out for delivery" <?=
$order["delivery_status"] === "Out for delivery" ?
"selected" : "" ?>>Out for delivery</option>

                                       
<option value="Delivered" <?=
$order["delivery_status"] === "Delivered" ?
"selected" : "" ?>>Delivered</option>

                                   
</select>

                                </div>

                                <div
class="col-5">

                                    <button
type="button"

                                           
class="btn btn-water btn-sm w-100 dd-map-btn"

                                           
data-order-id="<?= htmlspecialchars($order["id"])
?>"

                                           
data-lat="<?= htmlspecialchars((string)$order["lat"])
?>"

                                           
data-lng="<?= htmlspecialchars((string)$order["lng"])
?>">

                                        View
Map

                                   
</button>

                                </div>

                           
</div>

 

                           
<div class="mt-2 pt-2 border-top d-flex justify-content-between
align-items-center small">

                                <span
class="dd-pay-badge <?= $isPaid ? "is-paid" :
"is-unpaid" ?> payment-badge">

                                    <?=
htmlspecialchars($order["payment_status"]) ?>

                                </span>

                                <span
class="text-muted">

                                    Driver:
<strong class="driver-label"><?=
htmlspecialchars($order["driver"]) ?></strong>

                                </span>

                           
</div>

                       
</div>

                   
<?php endforeach; ?>

               
</div>

            <?php
endforeach; ?>

        <?php
endif; ?>

    </div>

 

    <!-- SECTION 2:
MAP (LOKASYON NG CUSTOMER) -->

    <div
class="section" id="dd-map-section">

        <h5
class="box-title mb-2">Customer Location Map</h5>

        <div
class="box p-2">

            <div
id="map"></div>

        </div>

    </div>

 

    <!-- SECTION 3:
delivery HISTORY -->

    <div
class="section" id="dd-history-section">

        <h5
class="box-title mb-2">Delivery History (<?=
count($historyOrders) ?>)</h5>

        <?php if
(empty($historyOrders)): ?>

            <div
class="box text-center py-4">

               
<div class="fw-semibold text-muted">Wala pang delivered
orders sa history.</div>

               
<small class="text-muted">Kapag ginawang
<strong>Delivered</strong> ang status, malilipat ito
rito.</small>

           
</div>

        <?php else:
?>

            <?php
foreach ($historyOrders as $hist): ?>

               
<div class="box mb-2">

                   
<div class="d-flex justify-content-between align-items-start
gap-2">

                       
<div>

                           
<div class="dd-order-id">#<?= htmlspecialchars($hist["id"])
?> â€¢ <?= htmlspecialchars($hist["barangay"]) ?></div>

                           
<div class="profile-name"><?=
htmlspecialchars($hist["customer_name"]) ?></div>

                           
<div class="profile-user">ðŸ“ž <?=
htmlspecialchars($hist["phone"]) ?></div>

                       
</div>

                       
<div class="text-end">

                           
<span class="dd-status-badge
dd-badge-delivered">Delivered</span>

                           
<div class="cart-total mt-1">â‚±<?=
number_format((float)$hist["total_amount"], 2) ?></div>

                       
</div>

                   
</div>

 

                   
<div class="dd-location-box mt-2">

                       
<div><strong>Address:</strong> <?=
htmlspecialchars($hist["address"]) ?></div>

                       
<div><strong>Landmark:</strong> <?=
htmlspecialchars($hist["landmark"]) ?></div>

                   
</div>

 

                   
<div class="dd-items-box mt-2">

                       
<?php foreach ($hist["items"] as $hItem): ?>

                           
<div class="d-flex justify-content-between small">

                               
<span><?= htmlspecialchars($hItem["name"])
?></span>

                               
<strong>x<?= (int)$hItem["qty"] ?></strong>

                           
</div>

                       
<?php endforeach; ?>

                   
</div>

 

                   
<div class="small mt-2 pt-2 border-top d-flex
justify-content-between text-muted">

                       
<span>Driver: <strong><?=
htmlspecialchars($hist["driver"]) ?></strong> â€¢
Paid</span>

                       
<span><?= htmlspecialchars($hist["delivered_at"] ??
"Completed") ?></span>

                   
</div>

               
</div>

            <?php
endforeach; ?>

        <?php
endif; ?>

    </div>

 

    <!-- BOTTOM
MENU (Matched to dashboard.php) -->

    <nav
class="bottom-nav">

        <button
type="button" class="active"
data-target="dd-orders-section">

            <span
class="icon">

               
<svg viewBox="0 0 24 24" fill="none"
stroke="currentColor" stroke-width="1.6"
stroke-linecap="round" stroke-linejoin="round">

                   
<path d="M5 17h14M5 17a2 2 0 1 0 4 0m-4 0a2 2 0 1 1 4 0m6 0a2 2
0 1 0 4 0m-4 0a2 2 0 1 1 4 0"/>

                   
<path d="M3 5h11v12H3zM14 9h4l3 3v5h-7z"/>

               
</svg>

           
</span>Orders

       
</button>

 

        <button
type="button" data-target="dd-map-section">

            <span
class="icon">

               
<svg viewBox="0 0 24 24" fill="currentColor">

                   
<path fill-rule="evenodd" d="M12 2C8.1 2 5 5.1 5 9c0
5.2 7 13 7 13s7-7.8 7-13c0-3.9-3.1-7-7-7zM12 6.5a2.5 2.5 0 1 0 0 5a2.5 2.5 0 1
0 0-5z"/>

               
</svg>

           
</span>Map

       
</button>

 

        <button
type="button" data-target="dd-history-section">

            <span
class="icon">

               
<svg viewBox="0 0 24 24" fill="none"
stroke="currentColor" stroke-width="1.6"
stroke-linecap="round" stroke-linejoin="round">

                   
<circle cx="12" cy="12" r="9"/>

                   
<path d="M12 7v5l3 3"/>

               
</svg>

           
</span>History

       
</button>

    </nav>

 

    <script>

       
window.DD_ACTIVE_ORDERS = <?=
json_encode(array_values($activeOrders)) ?>;

    </script>

    <script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script
src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script
src="delivery_dashboard.js?v=142"></script>

</body>

</html>
