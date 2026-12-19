<?php
$profileName = $_SESSION["fullname"] ?? $_SESSION["user"] ?? "";
$profileUsername = $_SESSION["user"] ?? "";
$customerId = (int)($_SESSION["customer_id"] ?? 0);
$profileInitial = strtoupper(substr(trim($profileName), 0, 1));
$profilePhotoUrl = null;
$profilePhotoTime = 0;
foreach (["jpg", "png", "webp"] as $extension) {
    $photoPath = __DIR__ . "/profile-pictures/customer_" . $customerId . "." . $extension;
    if (is_file($photoPath) && is_readable($photoPath)) {
        $modifiedAt = filemtime($photoPath);
        if ($modifiedAt !== false && $modifiedAt >= $profilePhotoTime) {
            $profilePhotoTime = $modifiedAt;
            $profilePhotoUrl = "profile-picture.php?v=" . $modifiedAt;
        }
    }
}
if (empty($_SESSION["profile_picture_csrf"])) {
    $_SESSION["profile_picture_csrf"] = bin2hex(random_bytes(32));
}
?>
<div class="customer-profile">
    <section class="customer-profile-hero" aria-labelledby="customer-profile-name">
        <div class="customer-profile-avatar-wrap">
            <div class="customer-profile-avatar" id="customer-profile-avatar">
                <?php if ($profilePhotoUrl !== null): ?>
                    <img id="customer-profile-photo" src="<?= htmlspecialchars($profilePhotoUrl, ENT_QUOTES, "UTF-8") ?>" alt="Profile picture">
                <?php else: ?>
                    <span id="customer-profile-initials"><?= htmlspecialchars($profileInitial, ENT_QUOTES, "UTF-8") ?></span>
                <?php endif; ?>
            </div>
            <button type="button" class="customer-profile-picture-edit" id="edit-profile-picture" aria-label="Edit profile picture" title="Edit profile picture">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 5h5a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/>
                    <circle cx="12" cy="12" r="3"/>
                    <path d="m8 5 1-2h6l1 2"/>
                </svg>
                <span>Edit</span>
            </button>
            <input type="file" id="profile-picture-input" accept="image/jpeg,image/png,image/webp" hidden>
            <input type="hidden" id="profile-picture-csrf" value="<?= htmlspecialchars($_SESSION["profile_picture_csrf"], ENT_QUOTES, "UTF-8") ?>">
        </div>
        <div class="customer-profile-identity">
            <p class="customer-profile-eyebrow">DOUBLE A CUSTOMER</p>
            <h1 id="customer-profile-name"><?= htmlspecialchars($profileName, ENT_QUOTES, "UTF-8") ?></h1>
            <p>@<?= htmlspecialchars($profileUsername, ENT_QUOTES, "UTF-8") ?></p>
        </div>
        <span class="customer-profile-badge">
            <span aria-hidden="true"></span>
            Signed in
        </span>
        <svg class="customer-profile-watermark" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <path d="M60 10C48 30 25 52 25 73a35 35 0 0 0 70 0c0-21-23-43-35-63Z" stroke="currentColor" stroke-width="3"/>
            <path d="M43 76c2 10 8 15 18 17" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
    </section>
    <p id="profile-picture-status" class="customer-profile-picture-status" role="status" aria-live="polite"></p>

    <section class="box customer-history" aria-labelledby="customer-history-heading">
        <div class="customer-profile-section-heading">
            <span class="customer-profile-section-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                    <circle cx="7" cy="6" r="1"/><circle cx="7" cy="12" r="1"/><circle cx="7" cy="18" r="1"/>
                </svg>
            </span>
            <div>
                <h2 id="customer-history-heading">Order & Request History</h2>
                <p>View your recent water orders and gallon requests</p>
            </div>
        </div>
        <div class="customer-history-tabs" role="tablist" aria-label="Customer history type">
            <button type="button" class="active" data-history-view="orders" role="tab">Orders</button>
            <button type="button" data-history-view="requests" role="tab">Gallon Requests</button>
        </div>
        <div id="customer-order-history" class="customer-history-list" role="tabpanel"></div>
        <div id="customer-request-history" class="customer-history-list d-none" role="tabpanel"></div>
    </section>

    <div class="customer-profile-grid">
        <section class="box customer-profile-details" aria-labelledby="customer-account-details">
            <div class="customer-profile-section-heading">
                <span class="customer-profile-section-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>
                    </svg>
                </span>
                <div>
                    <h2 id="customer-account-details">Account details</h2>
                    <p>Your profile information</p>
                </div>
            </div>

            <dl class="customer-profile-fields">
                <div class="customer-profile-field">
                    <dt>Full name</dt>
                    <dd><?= htmlspecialchars($profileName, ENT_QUOTES, "UTF-8") ?></dd>
                </div>
                <div class="customer-profile-field">
                    <dt>Username</dt>
                    <dd>@<?= htmlspecialchars($profileUsername, ENT_QUOTES, "UTF-8") ?></dd>
                </div>
            </dl>
        </section>

        <aside class="box customer-profile-note">
            <span class="customer-profile-note-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3C9.2 7.3 5.5 10.7 5.5 15a6.5 6.5 0 0 0 13 0c0-4.3-3.7-7.7-6.5-12Z"/>
                    <path d="M9 15.5c.3 1.4 1.2 2.2 2.5 2.5"/>
                </svg>
            </span>
            <p class="customer-profile-eyebrow">YOUR WATER ACCOUNT</p>
            <h2>Everything in one place</h2>
            <p>Use your customer account to place water orders, follow delivery updates, and set your delivery pin.</p>
            <div class="customer-profile-session">
                <span class="customer-profile-session-dot" aria-hidden="true"></span>
                <span>Account session</span>
                <strong>Active</strong>
            </div>
        </aside>
    </div>
</div>
