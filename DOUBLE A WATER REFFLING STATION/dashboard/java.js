var buttons = document.querySelectorAll(".bottom-nav button");
var sections = document.querySelectorAll(".section");

buttons.forEach(function (btn) {
    btn.addEventListener("click", function () {
        buttons.forEach(function (b) { b.classList.remove("active"); });
        sections.forEach(function (s) { s.classList.remove("active"); });

        btn.classList.add("active");
        document.getElementById(btn.dataset.target).classList.add("active");

        document.getElementById("cartBar").classList.toggle("hide-on-tab", btn.dataset.target !== "shop");
        if (btn.dataset.target === "map-section") {
            document.dispatchEvent(new Event("customer:tracking-tab"));
        }
    });
});

var profileModal = document.getElementById("profileModal");
if (profileModal) {
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelector('.bottom-nav [data-target="profile"]').click();
        new bootstrap.Modal(profileModal).show();
    });
}

var profilePictureButton = document.getElementById("edit-profile-picture");
var profilePictureInput = document.getElementById("profile-picture-input");
var profilePictureAvatar = document.getElementById("customer-profile-avatar");
var profilePictureStatus = document.getElementById("profile-picture-status");
var customerHistory = { orders: [], gallon_requests: [] };

function escapeCustomerHistory(value) {
    return String(value ?? "").replace(/[&<>"']/g, function (character) {
        return {"&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#039;"}[character];
    });
}

function formatHistoryDate(value) {
    if (!value) return "N/A";
    var date = new Date(String(value).replace(" ", "T"));
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString();
}

function renderCustomerHistory() {
    var orderContainer = document.getElementById("customer-order-history");
    var requestContainer = document.getElementById("customer-request-history");
    if (!orderContainer || !requestContainer) return;

    orderContainer.innerHTML = customerHistory.orders.length
        ? customerHistory.orders.map(function (order) {
            var status = escapeCustomerHistory(order.delivery_status);
            return '<article class="customer-history-card">' +
                '<div class="customer-history-card-head"><strong>Order #' + Number(order.order_id) + '</strong><span class="history-status ' + status.toLowerCase().replaceAll(" ", "-") + '">' + status + '</span></div>' +
                '<p>' + escapeCustomerHistory(order.items_summary) + '</p>' +
                '<div class="customer-history-meta"><span>â‚±' + Number(order.total_amount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</span><span>' + escapeCustomerHistory(order.payment_status) + '</span></div>' +
                '<small>' + formatHistoryDate(order.order_date) + (order.delivered_at ? ' Â· Delivered ' + formatHistoryDate(order.delivered_at) : "") + '</small>' +
            '</article>';
        }).join("")
        : '<p class="customer-history-empty">Wala pang order history.</p>';

    requestContainer.innerHTML = customerHistory.gallon_requests.length
        ? customerHistory.gallon_requests.map(function (request) {
            var status = escapeCustomerHistory(request.request_status);
            var statusDate = request.request_status === "Approved"
                ? request.approved_at
                : request.request_status === "Rejected"
                    ? request.rejected_at
                    : request.request_status === "Completed"
                        ? request.completed_at
                        : request.created_at;
            return '<article class="customer-history-card">' +
                '<div class="customer-history-card-head"><strong>Request #' + Number(request.request_id) + '</strong><span class="history-status ' + status.toLowerCase() + '">' + status + '</span></div>' +
                '<p>' + escapeCustomerHistory(request.request_type) + ' Â· ' + escapeCustomerHistory(request.gallon_type) + ' Ã— ' + Number(request.quantity) + '</p>' +
                (request.notes ? '<div class="customer-history-meta"><span>' + escapeCustomerHistory(request.notes) + '</span></div>' : '') +
                '<small>Submitted ' + formatHistoryDate(request.created_at) +
                    (statusDate && request.request_status !== "Pending" ? ' Â· ' + escapeCustomerHistory(request.request_status) + ' ' + formatHistoryDate(statusDate) : "") +
                '</small>' +
                (request.request_status === "Approved" && request.scheduled_date
                    ? '<small>Scheduled delivery: ' + escapeCustomerHistory(request.scheduled_date) +
                        (request.scheduled_time ? ' at ' + escapeCustomerHistory(request.scheduled_time) : '') + '</small>'
                    : '') +
            '</article>';
        }).join("")
        : '<p class="customer-history-empty">Wala pang gallon request history.</p>';
}

async function loadCustomerHistory() {
    try {
        var response = await fetch("../TRIPLE_A_IOT/api.php?action=customer_history", { credentials: "same-origin" });
        var data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.error || "Unable to load history.");
        customerHistory.orders = data.orders || [];
        customerHistory.gallon_requests = data.gallon_requests || [];
        renderCustomerHistory();
    } catch (error) {
        var orderContainer = document.getElementById("customer-order-history");
        if (orderContainer) orderContainer.innerHTML = '<p class="customer-history-empty">' + escapeCustomerHistory(error.message) + '</p>';
    }
}

document.querySelectorAll(".customer-history-tabs button").forEach(function (button) {
    button.addEventListener("click", function () {
        document.querySelectorAll(".customer-history-tabs button").forEach(function (item) { item.classList.remove("active"); });
        button.classList.add("active");
        var showOrders = button.dataset.historyView === "orders";
        document.getElementById("customer-order-history").classList.toggle("d-none", !showOrders);
        document.getElementById("customer-request-history").classList.toggle("d-none", showOrders);
    });
});

loadCustomerHistory();
setInterval(loadCustomerHistory, 15000);
if (profilePictureButton && profilePictureInput && profilePictureAvatar && profilePictureStatus) {
    profilePictureButton.addEventListener("click", function () {
        profilePictureInput.click();
    });

    profilePictureInput.addEventListener("change", async function () {
        var image = profilePictureInput.files && profilePictureInput.files[0];
        if (!image) return;
        if (image.size > 5 * 1024 * 1024) {
            profilePictureStatus.textContent = "Choose an image smaller than 5 MB.";
            profilePictureInput.value = "";
            return;
        }

        var formData = new FormData();
        formData.append("profile_picture", image);
        formData.append("csrf_token", document.getElementById("profile-picture-csrf").value);
        profilePictureButton.disabled = true;
        profilePictureStatus.textContent = "Uploading profile picture...";

        try {
            var response = await fetch("profile-picture.php", {
                method: "POST",
                credentials: "same-origin",
                body: formData
            });
            var result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || "Could not update the profile picture.");
            }

            var photo = profilePictureAvatar.querySelector("img");
            if (!photo) {
                photo = document.createElement("img");
                photo.alt = "Profile picture";
                profilePictureAvatar.replaceChildren(photo);
            }
            photo.id = "customer-profile-photo";
            photo.src = result.image_url;
            profilePictureStatus.textContent = "Profile picture updated.";
        } catch (error) {
            profilePictureStatus.textContent = error.message || "Could not update the profile picture.";
        } finally {
            profilePictureButton.disabled = false;
            profilePictureInput.value = "";
        }
    });
}
