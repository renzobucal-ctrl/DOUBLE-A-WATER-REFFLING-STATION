(function () {
    var map;
    var markersLayer;
    var routesLayer;
    var pickingDeliveryPin = false;
    var mapSection = document.getElementById("map-section");
    var trackingStatus = document.getElementById("customer-tracking-status");
    var ordersContainer = document.getElementById("customer-orders");
    var pickLocationButton = document.getElementById("pick-delivery-location");
    var nasugbuCenter = [14.0675, 120.641];
    var hasCenteredOnLocations = false;
    var hasCenteredOnLiveDriver = false;

    function ensureMap() {
        if (map) return;
        map = L.map("customer-tracking-map").setView(nasugbuCenter, 14);
        map.attributionControl.setPrefix(false);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);
        markersLayer = L.layerGroup().addTo(map);
        routesLayer = L.layerGroup().addTo(map);
        map.on("click", function (event) {
            if (pickingDeliveryPin) {
                saveDeliveryPin(event.latlng.lat, event.latlng.lng);
            }
        });
    }

    function addPopup(marker, title, detail) {
        var content = document.createElement("div");
        var heading = document.createElement("strong");
        heading.textContent = title;
        content.appendChild(heading);
        if (detail) {
            content.appendChild(document.createElement("br"));
            content.appendChild(document.createTextNode(detail));
        }
        marker.bindPopup(content);
    }

    function validCoordinate(latitude, longitude) {
        return latitude !== null && latitude !== "" && longitude !== null && longitude !== "" &&
            Number.isFinite(Number(latitude)) && Number.isFinite(Number(longitude)) &&
            Number(latitude) >= -90 && Number(latitude) <= 90 &&
            Number(longitude) >= -180 && Number(longitude) <= 180;
    }

    function gpsIsFresh(recordedAt) {
        var gpsTime = recordedAt ? new Date(String(recordedAt).replace(" ", "T")) : null;
        var ageMs = gpsTime && Number.isFinite(gpsTime.getTime()) ? Date.now() - gpsTime.getTime() : Infinity;
        return ageMs >= -5000 && ageMs <= 30000;
    }

    function captureBestLocation(onSuccess, onError, onProgress) {
        var watchId = null;
        var timeoutId = null;
        var bestPosition = null;
        var finished = false;

        function finish(error) {
            if (finished) return;
            finished = true;
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            if (timeoutId !== null) window.clearTimeout(timeoutId);
            if (bestPosition) {
                onSuccess(bestPosition);
            } else {
                onError(error);
            }
        }

        watchId = navigator.geolocation.watchPosition(function (position) {
            if (!bestPosition || position.coords.accuracy < bestPosition.coords.accuracy) {
                bestPosition = position;
                onProgress(bestPosition);
            }
            if (bestPosition.coords.accuracy <= 25) finish();
        }, function (error) {
            finish(error);
        }, { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 });

        timeoutId = window.setTimeout(function () {
            finish();
        }, 30000);
    }

    function showRoadRoute(driver, destination, status) {
        status.textContent = "Kinukuha ang road route mula sa public OpenStreetMap routing service...";
        routesLayer.clearLayers();
        var url = "https://router.project-osrm.org/route/v1/driving/" +
            Number(driver.lng) + "," + Number(driver.lat) + ";" +
                Number(destination.lng) + "," + Number(destination.lat) +
            "?overview=full&geometries=geojson&steps=false";

        fetch(url)
            .then(function (response) {
                if (!response.ok) throw new Error("Hindi makuha ang road route.");
                return response.json();
            })
            .then(function (data) {
                if (data.code !== "Ok" || !data.routes || !data.routes.length) {
                    throw new Error("Walang road route para sa lokasyong ito.");
                }
                var path = data.routes[0].geometry.coordinates.map(function (point) {
                    return [point[1], point[0]];
                });
                var route = L.polyline(path, { color: "#2563eb", weight: 5, opacity: 0.85 })
                    .addTo(routesLayer);
                map.fitBounds(route.getBounds(), { padding: [30, 30], maxZoom: 15 });
                status.textContent = "Ipinapakita ang rutang dumadaan sa mga kalsada.";
            })
            .catch(function (error) {
                status.textContent = error.message || "Hindi makuha ang road route.";
            });
    }

    function addDirectionsButton(card, driver, destination) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "btn btn-sm btn-outline-primary mt-2";
        button.textContent = "Ipakita ang tamang daan";
        var status = document.createElement("small");
        status.className = "text-muted d-block mt-1";
        button.addEventListener("click", function () {
            showRoadRoute(driver, destination, status);
        });
        card.appendChild(button);

        card.appendChild(status);
    }

    function renderOrder(order) {
        var card = document.createElement("div");
        card.className = "tracking-order";

        var heading = document.createElement("strong");
        heading.textContent = "Order #" + order.order_id + " â€” " + order.delivery_status;
        card.appendChild(heading);

        var details = document.createElement("p");
        details.className = "mb-0 mt-1";
        details.textContent = order.driver_name
            ? "Driver: " + order.driver_name + (order.vehicle_plate ? " (" + order.vehicle_plate + ")" : "")
            : "Wala pang naka-assign na driver.";
        card.appendChild(details);

        if (validCoordinate(order.driver_lat, order.driver_lng)) {
            var gpsTime = order.last_gps_time ? new Date(String(order.last_gps_time).replace(" ", "T")) : null;
            var ageMs = gpsTime && Number.isFinite(gpsTime.getTime()) ? Date.now() - gpsTime.getTime() : Infinity;
            var freshness = ageMs >= -5000 && ageMs <= 30000 ? "Live location" : "Last known location";
            var gpsDetails = document.createElement("small");
            gpsDetails.className = "text-muted d-block";
            gpsDetails.textContent = freshness + (order.last_gps_time ? " Â· GPS: " + order.last_gps_time : "");
            card.appendChild(gpsDetails);
        } else if (order.delivery_status === "Out for delivery") {
            var waiting = document.createElement("small");
            waiting.className = "text-muted d-block";
            waiting.textContent = "Wala pang GPS report mula sa driver.";
            card.appendChild(waiting);
        }
        if (order.delivery_status === "Out for delivery" &&
            gpsIsFresh(order.last_gps_time) &&
            validCoordinate(order.driver_lat, order.driver_lng) &&
            validCoordinate(order.destination_lat, order.destination_lng)) {
            addDirectionsButton(card, {
                lat: Number(order.driver_lat),
                lng: Number(order.driver_lng)
            }, {
                lat: Number(order.destination_lat),
                lng: Number(order.destination_lng)
            });
        }
        ordersContainer.appendChild(card);
    }

    async function loadCustomerTracking() {
        if (!mapSection.classList.contains("active")) return;
        ensureMap();
        window.setTimeout(function () { map.invalidateSize(); }, 100);

        try {
            var response = await fetch("../TRIPLE_A_IOT/api.php?action=customer_tracking", {
                credentials: "same-origin"
            });
            var data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.error || "Hindi ma-load ang delivery tracking.");
            }

            markersLayer.clearLayers();
            ordersContainer.replaceChildren();
            var liveDrivers = 0;
            var hasLiveDriver = false;
            var missingDestination = false;
            var fitLayers = [];

            if (!data.orders.length) {
                trackingStatus.textContent = "Wala kang kasalukuyang active order.";
                return;
            }

            data.orders.forEach(function (order) {
                renderOrder(order);
                var destinationValid = validCoordinate(order.destination_lat, order.destination_lng);
                var driverValid = validCoordinate(order.driver_lat, order.driver_lng);
                if (!destinationValid) missingDestination = true;

                if (destinationValid) {
                    var destination = [Number(order.destination_lat), Number(order.destination_lng)];
                    var destinationMarker = L.circleMarker(destination, {
                        radius: 9, color: "#b91c1c", fillColor: "#ef4444", fillOpacity: 0.9
                    }).addTo(markersLayer);
                    addPopup(destinationMarker, "Your delivery address", "Order #" + order.order_id);
                    fitLayers.push(destinationMarker);
                }

                if (driverValid && gpsIsFresh(order.last_gps_time)) {
                    var driverPosition = [Number(order.driver_lat), Number(order.driver_lng)];
                    var driverMarker = L.marker(driverPosition).addTo(markersLayer);
                    addPopup(
                        driverMarker,
                        order.driver_name || "Driver",
                        "Live GPS" +
                            (order.last_gps_time ? " Â· " + order.last_gps_time : "") +
                            " Â· Order #" + order.order_id
                    );

                    liveDrivers += 1;
                    hasLiveDriver = true;
                    fitLayers.push(driverMarker);
                }
            });

            if (fitLayers.length &&
                (!hasCenteredOnLocations || (hasLiveDriver && !hasCenteredOnLiveDriver))) {
                map.fitBounds(L.featureGroup(fitLayers).getBounds(), {
                    padding: [30, 30],
                    maxZoom: 16
                });
                hasCenteredOnLocations = true;
                if (hasLiveDriver) hasCenteredOnLiveDriver = true;
            }

            var trackingMessages = [];
            if (liveDrivers) {
                trackingMessages.push(
                    "May " + liveDrivers + " driver location na nag-u-update nang live. Nagre-refresh kada 8 segundo."
                );
            }
            if (missingDestination) {
                trackingMessages.push("I-pin ang totoong delivery address para makita ang lokasyon.");
            }
            trackingStatus.textContent = trackingMessages.join(" ");

        } catch (error) {
            trackingStatus.textContent = error.message || "Hindi ma-load ang delivery tracking.";
        }
    }

    document.addEventListener("customer:tracking-tab", function () {
        loadCustomerTracking();
    });

    async function saveDeliveryPin(latitude, longitude, accuracy) {
        var status = document.getElementById("customer-location-status");
        pickLocationButton.disabled = true;
        status.textContent = "Sine-save ang delivery pin...";
        try {
            var location = { latitude: latitude, longitude: longitude };
            if (Number.isFinite(accuracy)) location.accuracy_m = accuracy;
            var response = await fetch("../TRIPLE_A_IOT/api.php?action=customer_update_location", {
                method: "POST",
                credentials: "same-origin",
                headers: (function () {
                    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    return {
                        "Content-Type": "application/json",
                        "X-CSRF-Token": csrfMeta ? csrfMeta.content : ""
                    };
                })(),
                body: JSON.stringify(location)
            });
            var data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.error || "Hindi na-save ang delivery pin.");
            }
            pickingDeliveryPin = false;
            pickLocationButton.textContent = "Pick delivery pin on map";
            map.getContainer().style.cursor = "";
            status.textContent = Number.isFinite(accuracy)
                ? "Na-update ang delivery pin. GPS accuracy: Â±" + Math.round(accuracy) + " m; i-pin sa mapa kung kailangang itama."
                : "Na-update ang delivery pin.";
            await loadCustomerTracking();
        } catch (error) {
            status.textContent = error.message || "Hindi na-save ang delivery pin.";
        } finally {
            pickLocationButton.disabled = false;
        }
    }

    pickLocationButton.addEventListener("click", function () {
        ensureMap();
        pickingDeliveryPin = !pickingDeliveryPin;
        this.textContent = pickingDeliveryPin ? "Cancel map pin" : "Pick delivery pin on map";
        document.getElementById("customer-location-status").textContent = pickingDeliveryPin
            ? "Kinukuha ang kasalukuyang lokasyon para ma-center ang mapa. I-click ang eksaktong delivery address para i-save."
            : "";
        map.getContainer().style.cursor = pickingDeliveryPin ? "crosshair" : "";
        if (pickingDeliveryPin && navigator.geolocation && window.isSecureContext) {
            var locationStatus = document.getElementById("customer-location-status");
            captureBestLocation(function (position) {
                if (!pickingDeliveryPin) return;
                map.setView([position.coords.latitude, position.coords.longitude], 17);
                locationStatus.textContent =
                    "Naka-center sa GPS (accuracy Â±" + Math.round(position.coords.accuracy) +
                    " m). I-click ang eksaktong delivery address para i-save.";
            }, function () {
                locationStatus.textContent =
                    "Hindi makuha ang GPS. I-zoom at ilipat ang mapa papunta sa delivery address, tapos i-click ang pin.";
            }, function (position) {
                if (pickingDeliveryPin) {
                    locationStatus.textContent =
                        "GPS accuracy Â±" + Math.round(position.coords.accuracy) + " m; naghahanap ng mas tumpak na reading...";
                }
            });
        } else if (pickingDeliveryPin) {
            document.getElementById("customer-location-status").textContent =
                "Kailangan ng HTTPS para i-center gamit ang GPS. I-zoom at ilipat ang mapa papunta sa delivery address, tapos i-click ang pin.";
        }
        window.setTimeout(function () { map.invalidateSize(); }, 100);
    });

    document.getElementById("set-delivery-location").addEventListener("click", function () {
        var button = this;
        var status = document.getElementById("customer-location-status");
        if (!navigator.geolocation) {
            status.textContent = "Hindi suportado ng browser ang location.";
            return;
        }
        if (!window.isSecureContext) {
            status.textContent = "Kailangan ng HTTPS para gumana ang GPS sa cellphone. Sa HTTP local IP, gamitin muna ang Pick delivery pin on map.";
            return;
        }

        button.disabled = true;
        status.textContent = "Kinukuha ang location...";
        captureBestLocation(function (position) {
            if (position.coords.accuracy > 50) {
                status.textContent =
                    "Mahina ang GPS signal (Â±" + Math.round(position.coords.accuracy) +
                    " m). Hindi ito na-save; lumipat sa open area o i-pin nang mano-mano sa mapa.";
                button.disabled = false;
                return;
            }
            saveDeliveryPin(position.coords.latitude, position.coords.longitude, position.coords.accuracy)
                .finally(function () { button.disabled = false; });
        }, function (error) {
            status.textContent = error && error.code === error.PERMISSION_DENIED
                ? "Hindi pinayagan ang location. I-enable ang location permission ng browser."
                : "Hindi makuha ang GPS location. Subukang lumabas sa open area o i-pin ang lokasyon sa mapa.";
            button.disabled = false;
        }, function (position) {
            status.textContent = "GPS accuracy Â±" + Math.round(position.coords.accuracy) + " m; naghahanap ng mas tumpak na reading...";
        });
    });

    window.loadCustomerTracking = loadCustomerTracking;
    window.setInterval(loadCustomerTracking, 8000);
})();
