var cartBar = document.getElementById("cartBar");
function getSecurityHeaders() {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    return {
        "Content-Type": "application/json",
        "X-CSRF-Token": csrfMeta ? csrfMeta.content : ""
    };
}

function updateCart() {
    var count = 0, total = 0;

    document.querySelectorAll(".item-card").forEach(function (card) {
        if (!card.querySelector(".stepper").classList.contains("d-none")) {
            var q = Number(card.querySelector(".step-count").textContent);
            count += q;
            total += q * Number(card.dataset.price);
        }
    });

    document.getElementById("cartCount").textContent = count + (count === 1 ? " item" : " items");
    document.getElementById("cartTotal").textContent = "â‚±" + total.toLocaleString();
    cartBar.classList.toggle("show", count > 0);
}

document.querySelectorAll(".item-card").forEach(function (card) {
    var add = card.querySelector(".btn-add");
    var stepper = card.querySelector(".stepper");
    var countEl = card.querySelector(".step-count");

    add.addEventListener("click", function () {
        countEl.textContent = 1;
        add.classList.add("d-none");
        stepper.classList.remove("d-none");
        updateCart();
    });

    card.querySelector(".step-plus").addEventListener("click", function () {
        var stock = Number(card.dataset.stock || 0);
        var next = Number(countEl.textContent) + 1;
        countEl.textContent = stock > 0 ? String(Math.min(next, stock)) : "0";
        updateCart();
    });

    card.querySelector(".step-minus").addEventListener("click", function () {
        var n = Number(countEl.textContent) - 1;
        if (n <= 0) {
            stepper.classList.add("d-none");
            add.classList.remove("d-none");
        } else {
            countEl.textContent = n;
        }
        updateCart();
    });
});

async function submitMapGallonRequest(requestType) {
    var card = document.querySelector(".gallon-request-map-card");
    if (!card) return;

    var options = card.querySelector(".gallon-request-options");
    var loading = card.querySelector(".gallon-request-loading");
    var success = card.querySelector(".gallon-request-sent");
    var confirm = card.querySelector(".gallon-request-confirm");
    var loadingType = card.querySelector(".gallon-request-loading-type");
    var successId = card.querySelector(".gallon-request-sent-id");

    if (confirm) confirm.classList.add("d-none");
    options.classList.add("d-none");
    success.classList.add("d-none");
    loading.classList.remove("d-none");
    loadingType.textContent = requestType;

    var minimumLoading = new Promise(function (resolve) {
        window.setTimeout(resolve, 3000);
    });

    try {
        var response = await Promise.all([
            fetch("../TRIPLE_A_IOT/api.php?action=customer_place_gallon_request", {
                method: "POST",
                headers: getSecurityHeaders(),
                body: JSON.stringify({
                    request_type: requestType,
                    gallon_type: document.getElementById("gallon-request-type-name").value,
                    quantity: 1,
                    notes: ""
                })
            }),
            minimumLoading
        ]).then(function (results) { return results[0]; });
        var data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.error || "Unable to submit gallon request.");
        }
        loading.classList.add("d-none");
        successId.textContent = "Request #" + data.request_id + " Â· " + requestType;
        success.classList.remove("d-none");
    } catch (error) {
        await minimumLoading;
        loading.classList.add("d-none");
        options.classList.remove("d-none");
        loadingType.textContent = "";
        var status = document.getElementById("gallon-request-status");
        if (status) status.textContent = error.message || "Unable to submit gallon request.";
    }
}

document.querySelectorAll(".gallon-request-option").forEach(function (option) {
    option.addEventListener("click", function () {
        if (option.closest(".gallon-request-map-card")) {
            var card = option.closest(".gallon-request-map-card");
            card.querySelector(".gallon-request-options").classList.add("d-none");
            card.querySelector(".gallon-request-loading").classList.add("d-none");
            card.querySelector(".gallon-request-sent").classList.add("d-none");
            var confirm = card.querySelector(".gallon-request-confirm");
            confirm.querySelector(".gallon-request-confirm-type").textContent = option.dataset.requestType;
            confirm.classList.remove("d-none");
            confirm.dataset.requestType = option.dataset.requestType;
            return;
        }
        var requestType = document.getElementById("gallon-request-type");
        requestType.value = this.dataset.requestType;
        document.getElementById("gallon-request-status").textContent = "";
        gallonRequestForm.classList.remove("d-none");
        document.getElementById("gallon-request-success").classList.add("d-none");
        new bootstrap.Modal(document.getElementById("gallonRequestModal")).show();
    });
});

document.querySelectorAll(".gallon-request-cancel").forEach(function (button) {
    button.addEventListener("click", function () {
        var card = button.closest(".gallon-request-map-card");
        card.querySelector(".gallon-request-confirm").classList.add("d-none");
        card.querySelector(".gallon-request-options").classList.remove("d-none");
    });
});

document.querySelectorAll(".gallon-request-yes").forEach(function (button) {
    button.addEventListener("click", function () {
        var card = button.closest(".gallon-request-map-card");
        var confirm = card.querySelector(".gallon-request-confirm");
        submitMapGallonRequest(confirm.dataset.requestType);
    });
});

var gallonRequestForm = document.getElementById("gallonRequestForm");
if (gallonRequestForm) {
    gallonRequestForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        var status = document.getElementById("gallon-request-status");
        var submitButton = gallonRequestForm.querySelector('button[type="submit"]');
        var successPanel = document.getElementById("gallon-request-success");
        var inputs = gallonRequestForm.querySelectorAll("select, input, textarea");
        inputs.forEach(function (input) { input.disabled = true; });
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="gallon-request-spinner" aria-hidden="true"></span> Sending request...';
        status.textContent = "Sending request...";
        try {
            var minimumLoading = new Promise(function (resolve) {
                window.setTimeout(resolve, 3000);
            });
            var requestResponse = fetch("../TRIPLE_A_IOT/api.php?action=customer_place_gallon_request", {
                    method: "POST",
                    headers: getSecurityHeaders(),
                    body: JSON.stringify({
                        request_type: document.getElementById("gallon-request-type").value,
                        gallon_type: document.getElementById("gallon-request-type-name").value,
                        quantity: Number(document.getElementById("gallon-request-qty").value),
                        notes: document.getElementById("gallon-request-notes").value
                    })
                });
            var response = await requestResponse;
            await minimumLoading;
            var data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.error || "Unable to submit gallon request.");
            }
            status.textContent = "Request #" + data.request_id + " submitted.";
            document.getElementById("gallon-request-success-id").textContent = "Request #" + data.request_id;
            document.getElementById("gallon-request-success-type").textContent =
                document.getElementById("gallon-request-type").value;
            gallonRequestForm.classList.add("d-none");
            successPanel.classList.remove("d-none");
            gallonRequestForm.reset();
            document.getElementById("gallon-request-qty").value = "1";
        } catch (error) {
            status.textContent = error.message || "Unable to submit gallon request.";
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = "Submit Request";
            inputs.forEach(function (input) { input.disabled = false; });
        }
    });
}

var gallonRequestAnother = document.getElementById("gallon-request-another");
if (gallonRequestAnother) {
    gallonRequestAnother.addEventListener("click", function () {
        gallonRequestForm.classList.remove("d-none");
        document.getElementById("gallon-request-success").classList.add("d-none");
        document.getElementById("gallon-request-status").textContent = "";
        gallonRequestForm.reset();
        document.getElementById("gallon-request-qty").value = "1";
    });
}

var mapGallonRequestAnother = document.querySelector(".gallon-request-another");
if (mapGallonRequestAnother) {
    mapGallonRequestAnother.addEventListener("click", function () {
        var card = this.closest(".gallon-request-map-card");
        card.querySelector(".gallon-request-sent").classList.add("d-none");
        card.querySelector(".gallon-request-options").classList.remove("d-none");
    });
}

document.getElementById("orderBtn").addEventListener("click", function () {
    var button = this;
    var items = [];
    document.querySelectorAll(".item-card").forEach(function (card) {
        var stepper = card.querySelector(".stepper");
        if (!stepper.classList.contains("d-none")) {
            items.push({
                product_id: Number(card.dataset.productId),
                quantity: Number(card.querySelector(".step-count").textContent)
            });
        }
    });

    if (items.length === 0) return;

    button.disabled = true;
    button.textContent = "Placing order...";
    fetch("../TRIPLE_A_IOT/api.php?action=customer_place_order", {
        method: "POST",
        headers: getSecurityHeaders(),
        body: JSON.stringify({ items: items })
    }).then(function (response) {
        return response.json().then(function (data) {
            if (!response.ok || !data.success) {
                throw new Error(data.error || "Hindi na-save ang order.");
            }
            return data;
        });
    }).then(function (data) {
        document.getElementById("order-result-icon").textContent = "âœ“";
        document.getElementById("order-result-icon").className = "fs-1 text-success";
        document.getElementById("order-result-title").textContent = "Order placed";
        document.getElementById("order-result-message").textContent =
            "Order #" + data.order_id + " saved. Tingnan ang Tracking tab para sa status at driver.";
        document.querySelectorAll(".item-card").forEach(function (card) {
            card.querySelector(".stepper").classList.add("d-none");
            card.querySelector(".btn-add").classList.remove("d-none");
            card.querySelector(".step-count").textContent = "1";
        });
        updateCart();
        new bootstrap.Modal(document.getElementById("orderModal")).show();
        if (typeof window.loadCustomerTracking === "function") {
            window.loadCustomerTracking();
        }
    }).catch(function (error) {
        document.getElementById("order-result-icon").textContent = "!";
        document.getElementById("order-result-icon").className = "fs-1 text-danger";
        document.getElementById("order-result-title").textContent = "Order not placed";
        document.getElementById("order-result-message").textContent = error.message;
        new bootstrap.Modal(document.getElementById("orderModal")).show();
    }).finally(function () {
        button.disabled = false;
        button.textContent = "Place order";
    });
});