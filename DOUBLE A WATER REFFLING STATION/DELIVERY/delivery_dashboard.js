document.addEventListener("DOMContentLoaded",
function () {

    var navButtons =
document.querySelectorAll(".bottom-nav button");

    var sections =
document.querySelectorAll(".section");

    var mapInstance =
null;

    var markers = {};

 

    function initMap()
{

        var mapEl = document.getElementById("map");

        if (!mapEl ||
typeof L === "undefined") return;

 

        if
(!mapInstance) {

            var orders
= window.DD_ACTIVE_ORDERS || [];
 
            var nasugbuBounds = [[14.035, 120.605], [14.09, 120.69]];
            mapInstance = L.map("map", {
                maxBounds: nasugbuBounds,
                maxBoundsViscosity: 1,
                minZoom: 15
            }).setView([14.0675, 120.641], 15);

           
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
{

               
attribution: "&copy; OpenStreetMap contributors"

           
}).addTo(mapInstance);

 

           
orders.forEach(function (ord) {

                if
(!ord.lat || !ord.lng) return;

                var
marker = L.marker([parseFloat(ord.lat), parseFloat(ord.lng)])

                   
.addTo(mapInstance)

                   
.bindPopup(

                       
"<strong>" + escapeHtml(ord.customer_name) +
"</strong> (#" + escapeHtml(ord.id) + ")<br>" +

                       
"<small>" + escapeHtml(ord.address) +
"</small><br>" +

                       
"<small><strong>Landmark:</strong> " +
escapeHtml(ord.landmark) + "</small>"

                    );

               
markers[ord.id] = marker;

            });

        }

 

       
setTimeout(function () {

           
mapInstance.invalidateSize();

        }, 160);

    }

 

    function
switchSection(targetId) {

       
navButtons.forEach(function (b) {

           
b.classList.toggle("active", b.dataset.target === targetId);

        });

        sections.forEach(function
(s) {

           
s.classList.toggle("active", s.id === targetId);

        });

        if (targetId
=== "dd-map-section") {

            initMap();

        }

    }

 

   
navButtons.forEach(function (btn) {

       
btn.addEventListener("click", function () {

           
switchSection(btn.dataset.target);

        });

    });

 

   
document.querySelectorAll(".dd-map-btn").forEach(function
(btn) {

       
btn.addEventListener("click", function () {

            var lat =
parseFloat(btn.dataset.lat);

            var lng =
parseFloat(btn.dataset.lng);

            var
orderId = btn.dataset.orderId;

 

           
switchSection("dd-map-section");

           
setTimeout(function () {

                if
(mapInstance && !isNaN(lat) && !isNaN(lng)) {

                   
mapInstance.setView([lat, lng], 16);

                    if
(markers[orderId]) {

                       
markers[orderId].openPopup();

                    }

                }

            }, 220);

        });

    });

 

    function
updateField(orderId, field, value, callback) {

        var body = new
URLSearchParams();

       
body.append("delivery_ajax", "1");

       
body.append("order_id", orderId);

       
body.append("field", field);

       
body.append("value", value);

 

       
fetch("delivery_dashboard.php", {

            method:
"POST",

            headers: {
"Content-Type": "application/x-www-form-urlencoded" },

            body:
body.toString()

        })

           
.then(function (res) { return res.json(); })

           
.then(function (data) {

                if
(data.ok && typeof callback === "function") {

                   
callback(data.order);

                }

            });

    }

 

   
document.querySelectorAll(".payment-select").forEach(function
(sel) {

       
sel.addEventListener("change", function () {

            var val =
sel.value;

           
updateField(sel.dataset.orderId, "payment_status", val,
function () {

                var
badge = sel.closest(".dd-order-card")?.querySelector(".payment-badge");

                if
(badge) {

                   
badge.textContent = val;

                   
badge.className = "dd-pay-badge payment-badge " + (val ===
"Paid" ? "is-paid" : "is-unpaid");

                }

            });

        });

    });

 

   
document.querySelectorAll(".driver-select").forEach(function
(sel) {

       
sel.addEventListener("change", function () {

            var val =
sel.value;

           
updateField(sel.dataset.orderId, "driver", val, function () {

                var
lbl =
sel.closest(".dd-order-card")?.querySelector(".driver-label");

                if
(lbl) lbl.textContent = val;

            });

        });

    });

 

   
document.querySelectorAll(".delivery-status-select").forEach(function
(sel) {

       
sel.addEventListener("change", function () {

            var val =
sel.value;

           
updateField(sel.dataset.orderId, "delivery_status", val,
function () {

                if
(val === "Delivered") {

                   
window.location.reload();

                } else
{

                   
var pill =
sel.closest(".dd-order-card")?.querySelector(".status-pill");

                    if
(pill) {

                       
pill.textContent = val;

                       
var cls = val === "Out for delivery" ?
"dd-badge-out" : "dd-badge-pending";

                       
pill.className = "dd-status-badge status-pill " + cls;

                    }

                }

            });

        });

    });

 

    function
escapeHtml(text) {

        return
String(text || "")

           
.replace(/&/g, "&amp;")

           
.replace(/</g, "&lt;")

           
.replace(/>/g, "&gt;")

           
.replace(/"/g, "&quot;");

    }

});
