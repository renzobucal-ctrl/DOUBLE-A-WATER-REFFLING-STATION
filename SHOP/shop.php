<?php
if (session_status() === PHP_SESSION_NONE) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}


if (basename($_SERVER["SCRIPT_FILENAME"]) === "shop.php") {
    header("Location: ../dashboard/dashboard.php");
    exit;
}

require_once __DIR__ . '/../TRIPLE_A_IOT/config.php';
$products = getDB()->query(
    'SELECT product_id, product_name, unit_label, price, stock_qty
     FROM products WHERE stock_qty > 0 ORDER BY product_id ASC'
)->fetchAll();
$gallonTypes = getDB()->query(
    'SELECT DISTINCT unit_label FROM products WHERE unit_label IS NOT NULL AND unit_label <> "" ORDER BY unit_label ASC'
)->fetchAll();
?>
<h5 class="mb-3">Shop</h5>

<div class="row g-3">
    <?php if (!$products): ?>
        <div class="col-12"><p class="text-muted">Walang produktong kasalukuyang may stock.</p></div>
    <?php endif; ?>
    <?php foreach ($products as $p): ?>
        <div class="col-6 col-md-4">
            <div class="item-card" data-product-id="<?= (int)$p["product_id"] ?>" data-price="<?= htmlspecialchars((string)$p["price"], ENT_QUOTES, "UTF-8") ?>" data-stock="<?= (int)$p["stock_qty"] ?>">
                <div class="item-img">
                    <svg viewBox="0 0 64 80" aria-hidden="true">
                        <rect x="24" y="2" width="16" height="8" rx="2" fill="#0077b6"/>
                        <path d="M22 10h20l8 14v46a8 8 0 0 1-8 8H22a8 8 0 0 1-8-8V24z" fill="#d9f1ff" stroke="#00aaff" stroke-width="2"/>
                        <path d="M16 44h32v26a6 6 0 0 1-6 6H22a6 6 0 0 1-6-6z" fill="#00aaff" opacity=".75"/>
                    </svg>
                </div>
                <div class="item-body">
                    <div class="item-name"><?= htmlspecialchars($p["product_name"], ENT_QUOTES, "UTF-8") ?></div>
                    <div class="item-detail"><?= htmlspecialchars($p["unit_label"], ENT_QUOTES, "UTF-8") ?></div>
                    <div class="item-price">â‚±<?= number_format((float)$p["price"], 2) ?></div>
                    <small class="text-muted">Stock: <?= (int)$p["stock_qty"] ?></small>
                    <button type="button" class="btn-add">Add</button>
                    <div class="stepper d-none">
                        <button type="button" class="step-minus">âˆ’</button>
                        <span class="step-count">1</span>
                        <button type="button" class="step-plus">+</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>


<div class="cart-bar" id="cartBar">
    <div>
        <div class="cart-count" id="cartCount">0 items</div>
        <div class="cart-total" id="cartTotal">â‚±0</div>
    </div>
    <button type="button" class="btn-order" id="orderBtn">Place order</button>
</div>


<div class="modal fade logout-modal" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center p-3">
            <div class="fs-1 text-success" id="order-result-icon">âœ“</div>
            <h5 class="mb-1" id="order-result-title">Order placed</h5>
            <p class="text-muted small mb-3" id="order-result-message">Your order was saved.</p>
            <button type="button" class="btn btn-success w-100" data-bs-dismiss="modal">OK</button>
        </div>
    </div>
</div>

<div class="modal fade" id="gallonRequestModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <h5 class="mb-3">Gallon Request</h5>
            <form id="gallonRequestForm">
                <label class="form-label" for="gallon-request-type">Request type</label>
                <select id="gallon-request-type" class="form-select mb-2" required>
                    <option value="Refill">Refill empty gallon</option>
                    <option value="Repair">Repair my gallon</option>
                    <option value="Buy New">Buy replacement gallon</option>
                </select>
                <label class="form-label" for="gallon-request-type-name">Gallon type</label>
                <select id="gallon-request-type-name" class="form-select mb-2" required>
                    <?php foreach ($gallonTypes as $gallonType): ?>
                        <option value="<?= htmlspecialchars($gallonType["unit_label"], ENT_QUOTES, "UTF-8") ?>">
                            <?= htmlspecialchars($gallonType["unit_label"], ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="form-label" for="gallon-request-qty">Quantity</label>
                <input id="gallon-request-qty" class="form-control mb-2" type="number" min="1" max="100" value="1" required>
                <label class="form-label" for="gallon-request-notes">Details</label>
                <textarea id="gallon-request-notes" class="form-control mb-3" maxlength="255" placeholder="Example: damaged cap or need 2 replacement gallons"></textarea>
                <p id="gallon-request-status" class="small text-muted" role="status" aria-live="polite"></p>
                <button type="submit" class="btn btn-primary w-100">Submit Request</button>
            </form>
            <div id="gallon-request-success" class="text-center d-none py-2">
                <div class="gallon-request-success-icon" aria-hidden="true">âœ“</div>
                <h5 class="mt-2 mb-1">Request sent</h5>
                <p class="small text-muted mb-1" id="gallon-request-success-id"></p>
                <p class="mb-3" id="gallon-request-success-type"></p>
                <button type="button" class="btn btn-primary w-100 mb-2" id="gallon-request-another">Send Another Request</button>
                <button type="button" class="btn btn-outline-secondary w-100" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>