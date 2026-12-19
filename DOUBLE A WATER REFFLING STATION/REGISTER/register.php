<?php
require_once __DIR__ . '/../TRIPLE_A_IOT/auth.php';
ensureCsrfToken();
require_once __DIR__ . '/../TRIPLE_A_IOT/config.php';

if (isset($_SESSION["user"])) {
    header("Location: ../dashboard/dashboard.php");
    exit;
}

$error = "";
$fullname = "";
$username = "";
$phone = "";
$barangay = "";
$address = "";
$landmark = "";
$latitude = "";
$longitude = "";
$nasugbuBarangays = [
    "Barangay 1 (Poblacion)",
    "Barangay 2 (Poblacion)",
    "Barangay 3 (Poblacion)",
    "Barangay 4 (Poblacion)",
    "Barangay 5 (Poblacion)",
    "Barangay 6 (Poblacion)",
    "Barangay 7 (Poblacion)",
    "Barangay 8 (Poblacion)",
    "Barangay 9 (Poblacion)",
    "Barangay 10 (Poblacion)",
    "Barangay 11 (Poblacion)",
    "Barangay 12 (Poblacion)",
    "Aga",
    "Balaytigui",
    "Banilad",
    "Bilaran",
    "Bucana",
    "Bulihan",
    "Bunducan",
    "Butucan",
    "Calayo",
    "Catandaan",
    "Cogunan",
    "Dayap",
    "Kaylaway",
    "Kayrilaw",
    "Latag",
    "Looc",
    "Lumbangan",
    "Malapad na Bato",
    "Mataas na Pulo",
    "Maugat",
    "Munting Indan",
    "Natipuan",
    "Pantalan",
    "Papaya",
    "Putat",
    "Reparo",
    "Talangan",
    "Tumalim",
    "Utod",
    "Wawa",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfInput = $_POST["csrf_token"] ?? "";
    if (!verifyCsrfToken(is_string($csrfInput) ? $csrfInput : null)) {
        $error = "Your session expired. Refresh the page and try again.";
    } else {
    $fields = ["fullname", "username", "phone", "barangay", "address", "landmark", "latitude", "longitude"];
    $input = [];

    foreach ($fields as $field) {
        $value = $_POST[$field] ?? "";
        $input[$field] = is_string($value) ? trim($value) : "";
    }
    $passwordValue = $_POST["password"] ?? "";
    $confirmPasswordValue = $_POST["confirm_password"] ?? "";
    $password = is_string($passwordValue) ? $passwordValue : "";
    $confirmPassword = is_string($confirmPasswordValue) ? $confirmPasswordValue : "";

    $fullname = $input["fullname"];
    $username = $input["username"];
    $phone = $input["phone"];
    $barangay = $input["barangay"];
    $address = $input["address"];
    $landmark = $input["landmark"];
    $latitude = $input["latitude"];
    $longitude = $input["longitude"];

    if ($fullname === "" || $username === "" || $password === "") {
        $error = "Please fill in your full name, username, and password.";
    } elseif (!in_array($barangay, $nasugbuBarangays, true)) {
        $error = "Please select a barangay in Nasugbu, Batangas.";
    } elseif ($phone !== "" && !preg_match('/^09\d{9}$/', $phone)) {
        $error = "Phone must be 11 digits, starting with 09.";
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,40}$/D', $username)) {
        $error = "Username must be 3-40 letters, numbers, dots, underscores, or hyphens.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (($latitude === "") !== ($longitude === "")) {
        $error = "Both location coordinates are required when setting your delivery location.";
    } elseif ($latitude !== "" && (
        !is_numeric($latitude) || !is_numeric($longitude) ||
        (float)$latitude < -90 || (float)$latitude > 90 ||
        (float)$longitude < -180 || (float)$longitude > 180
    )) {
        $error = "The delivery location coordinates are invalid.";
    } else {
        $pdo = getDB();
        $existing = $pdo->prepare("SELECT 1 FROM customer_accounts WHERE username = :username LIMIT 1");
        $existing->execute([":username" => $username]);
        if ($existing->fetchColumn()) {
            $error = "That username is already taken.";
        } else {
            $pdo->beginTransaction();
            try {
                $customerStmt = $pdo->prepare(
                    "INSERT INTO customers (full_name, phone, barangay, address_line, landmark, latitude, longitude)
                     VALUES (:name, :phone, :barangay, :address, :landmark, :latitude, :longitude)"
                );
                $customerStmt->execute([
                    ":name" => $fullname,
                    ":phone" => $phone,
                    ":barangay" => $barangay,
                    ":address" => $address,
                    ":landmark" => $landmark,
                    ":latitude" => $latitude === "" ? null : (float)$latitude,
                    ":longitude" => $longitude === "" ? null : (float)$longitude,
                ]);
                $customerId = (int)$pdo->lastInsertId();

                $accountStmt = $pdo->prepare(
                    "INSERT INTO customer_accounts (customer_id, username, password_hash)
                     VALUES (:customer_id, :username, :password_hash)"
                );
                $accountStmt->execute([
                    ":customer_id" => $customerId,
                    ":username" => $username,
                    ":password_hash" => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e->getCode() === "23000") {
                    $error = "That username is already taken.";
                } else {
                    throw $e;
                }
            }
        }

        if ($error === "") {
            $_SESSION["new_user"] = $username;
            $_SESSION["flash"] = "Account created. Please log in.";
            header("Location: ../Index(Login)/index.php");
            exit;
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=17">
    <title>Create account | DOUBLE A WATER PURIFIED WATER STATION</title>
</head>
<body>
    <main class="register-layout" inert>
        <aside class="register-brand" aria-label="Double A Water">
            <div class="register-brand-head">
                <span class="register-logo-frame">
                    <img src="../logo.jpg" alt="" class="register-logo">
                </span>
                <span class="register-brand-name">
                    <strong>DOUBLE A</strong>
                    <span>Purified Water Station</span>
                </span>
            </div>

            <div class="register-brand-message">
                <p class="register-brand-kicker">WELCOME TO DOUBLE A</p>
                <h2>Water for your day,<br><span>made simple.</span></h2>
                <p>Create an account to order purified water and keep your delivery details in one place.</p>
            </div>

            <div class="register-brand-art" aria-hidden="true">
                <span class="register-ripple register-ripple-one"></span>
                <span class="register-ripple register-ripple-two"></span>
                <svg viewBox="0 0 120 150" fill="none">
                    <path d="M60 10C48 32 22 58 22 88a38 38 0 0 0 76 0c0-30-26-56-38-78Z" fill="url(#register-drop-gradient)"/>
                    <path d="M43 91c2 11 8 17 18 20" stroke="white" stroke-width="4" stroke-linecap="round" opacity=".8"/>
                    <defs>
                        <linearGradient id="register-drop-gradient" x1="25" y1="25" x2="95" y2="125" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#BDF7FF"/>
                            <stop offset="1" stop-color="#42C6D7"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <div class="register-brand-footer">
                <span>Serving Nasugbu, Batangas</span>
                <span class="register-brand-dot" aria-hidden="true"></span>
                <span>Manage orders and delivery details</span>
            </div>
        </aside>

        <section class="register-content">
            <div class="register-card">
                <div class="register-heading field" style="--i:0">
                    <h1>Create your account</h1>
                    <p>Fill in your details to get started.</p>
                </div>

                <form class="register-form" method="post" action="register.php" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3 field register-fullname" style="--i:1">
                        <label for="fullname" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="fullname" name="fullname"
                               value="<?= htmlspecialchars($fullname, ENT_QUOTES, "UTF-8") ?>" autocomplete="name" required>
                    </div>

                    <div class="mb-3 field register-username" style="--i:2">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>" autocomplete="username" required>
                    </div>

                    <div class="mb-3 field register-phone" style="--i:3">
                        <label for="phone" class="form-label">Phone number <span class="text-muted">(optional)</span></label>
                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="11"
                               placeholder="09XXXXXXXXX" value="<?= htmlspecialchars($phone, ENT_QUOTES, "UTF-8") ?>" autocomplete="tel">
                    </div>

                    <div class="mb-3 field register-barangay" style="--i:4">
                        <label for="barangay" class="form-label">Barangay <span class="text-muted">(Nasugbu, Batangas)</span></label>
                        <select class="form-select" id="barangay" name="barangay" required>
                            <option value="">Select your barangay</option>
                            <?php foreach ($nasugbuBarangays as $option): ?>
                                <option value="<?= htmlspecialchars($option, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $barangay === $option ? "selected" : "" ?>>
                                    <?= htmlspecialchars($option, ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3 field register-address" style="--i:5">
                        <label for="address" class="form-label">House / street details <span class="text-muted">(optional)</span></label>
                        <textarea class="form-control" id="address" name="address" rows="2" autocomplete="street-address"><?= htmlspecialchars($address, ENT_QUOTES, "UTF-8") ?></textarea>
                    </div>

                    <div class="mb-3 field register-landmark" style="--i:6">
                        <label for="landmark" class="form-label">Landmark <span class="text-muted">(optional)</span></label>
                        <input type="text" class="form-control" id="landmark" name="landmark"
                               value="<?= htmlspecialchars($landmark, ENT_QUOTES, "UTF-8") ?>">
                    </div>

                    <div class="mb-3 field register-location" style="--i:7">
                        <input type="hidden" id="latitude" name="latitude" value="<?= htmlspecialchars($latitude, ENT_QUOTES, "UTF-8") ?>">
                        <input type="hidden" id="longitude" name="longitude" value="<?= htmlspecialchars($longitude, ENT_QUOTES, "UTF-8") ?>">
                        <button type="button" class="btn btn-outline-primary w-100" id="set-location">Set delivery location from this device</button>
                        <small class="form-text" id="location-status" aria-live="polite">
                            Optional; set this to show your destination on the live tracking map.
                        </small>
                    </div>

                    <div class="mb-3 field register-password" style="--i:8">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               minlength="8" autocomplete="new-password" required>
                    </div>

                    <div class="mb-3 field register-confirm" style="--i:9">
                        <label for="confirm_password" class="form-label">Confirm password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               minlength="8" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 field register-submit" style="--i:10">Create account</button>
                </form>

                <p class="register-login-prompt field" style="--i:11">
                    Already have an account? <a href="../Index(Login)/index.php">Log in</a>
                </p>
            </div>
        </section>
    </main>

    <div class="center" role="status" aria-live="polite" aria-label="Loading sign-up page">
        <span class="loader-logo-frame">
            <img src="../logo.jpg" alt="Double A Purified Water Station" class="img-fluid">
        </span>
        <div id="loading">
            <div class="loader-icon" aria-hidden="true">
                <span></span>
                <svg viewBox="0 0 24 30" fill="none">
                    <path d="M12 2C9.5 6.5 4 12 4 18a8 8 0 0 0 16 0c0-6-5.5-11.5-8-16Z" fill="currentColor"/>
                    <path d="M8.5 18.5c.4 2.2 1.6 3.4 3.5 4" stroke="#08708D" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </div>
            <p class="loading-title">Preparing your account</p>
            <div class="loader-bar"><div class="loader-fill"></div></div>
            <p class="loading-caption">Getting things ready<span class="dot">.</span><span class="dot">.</span><span class="dot">.</span></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($error): ?>
        <div class="modal fade" id="registerErrorModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content text-center p-3">
                    <div class="modal-body pb-0">
                        <div class="fs-1 text-danger">âœ•</div>
                        <h5 class="mt-2">Registration failed</h5>
                        <p class="mb-0"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
                    </div>
                    <button type="button" class="btn btn-danger w-100 mt-3" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script>
    document.getElementById("set-location").addEventListener("click", function () {
        var status = document.getElementById("location-status");
        if (!navigator.geolocation) {
            status.textContent = "Location is not supported by this browser.";
            return;
        }
        status.textContent = "Getting your location...";
        navigator.geolocation.getCurrentPosition(function (position) {
            document.getElementById("latitude").value = position.coords.latitude.toFixed(7);
            document.getElementById("longitude").value = position.coords.longitude.toFixed(7);
            status.textContent = "Delivery location saved for your account.";
        }, function () {
            status.textContent = "Could not get location. Allow location access or set it later from the dashboard.";
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
    </script>
    <script src="java.js?v=12"></script>
</body>
</html>