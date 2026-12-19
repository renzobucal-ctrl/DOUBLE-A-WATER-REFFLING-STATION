<?php
require_once __DIR__ . '/../TRIPLE_A_IOT/auth.php';
ensureCsrfToken();

function closeStaffAttendance(): void
{
    if (!isStaffAuthenticated()) {
        return;
    }

    require_once __DIR__ . '/../TRIPLE_A_IOT/config.php';
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'UPDATE staff_attendance SET time_out = COALESCE(time_out, NOW()) WHERE attendance_id = :attendance_id AND staff_id = :staff_id'
    );
    $stmt->execute([
        ':attendance_id' => (int)($_SESSION['staff_attendance_id'] ?? 0),
        ':staff_id' => (int)$_SESSION['staff_id'],
    ]);
}

function clearAuthenticatedAccount(): void
{
    unset(
        $_SESSION['admin_authenticated'],
        $_SESSION['staff_authenticated'],
        $_SESSION['staff_id'],
        $_SESSION['staff_name'],
        $_SESSION['staff_role'],
        $_SESSION['staff_attendance_id'],
        $_SESSION['user'],
        $_SESSION['user_id'],
        $_SESSION['customer_id'],
        $_SESSION['fullname']
    );
}

if (($_GET['logout'] ?? '') === 'admin') {
    closeStaffAttendance();
    clearAuthenticatedAccount();
    session_regenerate_id(true);
    header("Location: index.php");
    exit;
}

if (($_GET['logout'] ?? '') === 'staff' && isStaffAuthenticated()) {
    closeStaffAttendance();
    clearAuthenticatedAccount();
    session_regenerate_id(true);
    header("Location: index.php");
    exit;
}

$forceAdminLogin = ($_GET['login'] ?? '') === 'admin';
if ($forceAdminLogin) {
    closeStaffAttendance();
    clearAuthenticatedAccount();
    session_regenerate_id(true);
}

if (!$forceAdminLogin && isAdminAuthenticated()) {
    header("Location: ../TRIPLE_A_IOT/admin.php");
    exit;
}

if (!$forceAdminLogin && isStaffAuthenticated()) {
    header("Location: ../TRIPLE_A_IOT/staff_redirect.php");
    exit;
}

if (!$forceAdminLogin && isset($_SESSION["user"])) {
    header("Location: ../dashboard/dashboard.php");
    exit;
}


$error = "";
$username = $_SESSION["new_user"] ?? "";
$success = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"], $_SESSION["new_user"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usernameInput = $_POST["username"] ?? "";
    $passwordInput = $_POST["password"] ?? "";
    $csrfInput = $_POST["csrf_token"] ?? "";

    if (is_string($usernameInput) && is_string($passwordInput)) {
        $username = trim($usernameInput);
        if (!verifyCsrfToken(is_string($csrfInput) ? $csrfInput : null)) {
            $error = "Your session expired. Refresh the page and try again.";
        } elseif (isLoginLocked($username)) {
            $error = "Too many failed attempts. Try again in 15 minutes.";
        } else {
            if (hash_equals(ADMIN_USERNAME, $username) &&
                password_verify($passwordInput, ADMIN_PASSWORD_HASH)) {
                clearLoginFailures($username);
                clearAuthenticatedAccount();
                session_regenerate_id(true);
                $_SESSION['admin_authenticated'] = true;
                header("Location: ../TRIPLE_A_IOT/admin.php");
                exit;
            }

            if (!$forceAdminLogin) {
                require_once __DIR__ . '/../TRIPLE_A_IOT/config.php';
                $pdo = getDB();
                $staffStmt = $pdo->prepare(
                    'SELECT staff_id, full_name, password_hash, assigned_to FROM staff_members WHERE username = :username AND is_active = 1 LIMIT 1'
                );
                $staffStmt->execute([':username' => $username]);
                $staff = $staffStmt->fetch();
                if ($staff && password_verify($passwordInput, $staff['password_hash'])) {
                    clearLoginFailures($username);
                    clearAuthenticatedAccount();
                    $pdo->prepare('UPDATE staff_attendance SET time_out = NOW() WHERE staff_id = :staff_id AND time_out IS NULL')
                        ->execute([':staff_id' => $staff['staff_id']]);
                    $attendanceStmt = $pdo->prepare('INSERT INTO staff_attendance (staff_id, time_in) VALUES (:staff_id, NOW())');
                    $attendanceStmt->execute([':staff_id' => $staff['staff_id']]);
                    session_regenerate_id(true);
                    $_SESSION['staff_authenticated'] = true;
                    $_SESSION['staff_id'] = (int)$staff['staff_id'];
                    $_SESSION['staff_name'] = $staff['full_name'];
                    $_SESSION['staff_role'] = $staff['assigned_to'];
                    $_SESSION['staff_attendance_id'] = (int)$pdo->lastInsertId();
                    $pdo->prepare('UPDATE staff_members SET last_login_at = NOW() WHERE staff_id = :staff_id')
                        ->execute([':staff_id' => $staff['staff_id']]);
                    header("Location: ../TRIPLE_A_IOT/staff_redirect.php");
                    exit;
                }

                $customerStmt = $pdo->prepare(
                    'SELECT ca.customer_id, ca.password_hash, c.full_name
                     FROM customer_accounts ca
                     INNER JOIN customers c ON c.customer_id = ca.customer_id
                     WHERE ca.username = :username LIMIT 1'
                );
                $customerStmt->execute([':username' => $username]);
                $customer = $customerStmt->fetch();
                if ($customer && password_verify($passwordInput, $customer['password_hash'])) {
                    clearLoginFailures($username);
                    session_regenerate_id(true);
                    $_SESSION["user"] = $username;
                    $_SESSION["user_id"] = (int)$customer['customer_id'];
                    $_SESSION["customer_id"] = (int)$customer['customer_id'];
                    $_SESSION["fullname"] = $customer['full_name'];
                    header("Location: ../dashboard/dashboard.php");
                    exit;
                }
            }
            $error = registerLoginFailure($username);
        }
    }
}

$message = $error ?: $success;
$color = $error ? "danger" : "success";
?>
<!DOCTYPE html>
<html lang="en" class="login-page-fixed">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=18">
    <title>DOUBLE A WATER PURIFIED WATER STATION</title>
</head>
<body>
    <div class="bg" aria-hidden="true">
        <div class="slide s1"></div>
        <div class="slide s2"></div>
        <div class="slide s3"></div>
    </div>

    <main class="login-layout" inert>
        <section class="brand-panel" aria-label="Double A Water">
            <div class="brand-panel-head">
                <a class="brand-logo-frame" href="index.php?login=admin" aria-label="Admin sign in">
                    <img src="../logo.jpg" alt="" class="brand-logo">
                </a>
                <span class="brand-name">
                    <strong>DOUBLE A</strong>
                    <span>Purified Water Station</span>
                </span>
            </div>

            <div class="brand-message">
                <p class="brand-kicker">PURE WATER, MADE EASY</p>
                <h1>Make every day<br><span>a little fresher.</span></h1>
                <p>Sign in to order purified water and keep an eye on your deliveries.</p>
            </div>

            <div class="brand-art" aria-hidden="true">
                <span class="brand-ripple brand-ripple-one"></span>
                <span class="brand-ripple brand-ripple-two"></span>
                <svg viewBox="0 0 120 150" fill="none">
                    <path d="M60 10C48 32 22 58 22 88a38 38 0 0 0 76 0c0-30-26-56-38-78Z" fill="url(#water-drop-gradient)"/>
                    <path d="M43 91c2 11 8 17 18 20" stroke="white" stroke-width="4" stroke-linecap="round" opacity=".8"/>
                    <defs>
                        <linearGradient id="water-drop-gradient" x1="25" y1="25" x2="95" y2="125" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#BDF7FF"/>
                            <stop offset="1" stop-color="#42C6D7"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <div class="brand-footer">
                <span>Serving Nasugbu, Batangas</span>
                <span class="brand-footer-dot" aria-hidden="true"></span>
                <span>Water for your everyday needs</span>
            </div>
        </section>

        <section class="form-card" aria-labelledby="login-heading">
            <div class="form-content">
                <div class="form-intro field" style="--i:0">
                    <h2 id="login-heading"><?= $forceAdminLogin ? 'Admin sign in' : 'Welcome back' ?></h2>
                    <p>Sign in to continue to your account.</p>
                </div>

                <form id="loginForm" action="" method="post" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="login-field field" style="--i:1">
                        <label for="username" class="visually-hidden">Username</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5"/>
                                <path d="M5 20c.5-3.5 2.8-5.5 7-5.5s6.5 2 7 5.5"/>
                            </svg>
                            <input type="text" class="form-control" id="username" name="username"
                                   placeholder="Username"
                                   value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                                   autocomplete="username" required>
                        </div>
                    </div>

                    <div class="login-field field" style="--i:2">
                        <label for="password" class="visually-hidden">Password</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2"/>
                                <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>
                            </svg>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="Password"
                                   autocomplete="current-password" required>
                        </div>
                    </div>

                    <button type="submit" id="loginBtn" class="btn btn-primary w-100 field" style="--i:3">Sign in</button>
                </form>

                <p class="account-prompt field" style="--i:4">
                    Don't have an account? <a href="../REGISTER/register.php">Create account</a>
                </p>
                <p class="form-footnote">Your account is protected by secure sign-in.</p>
            </div>
        </section>
    </main>

    <div class="center" role="status" aria-live="polite" aria-label="Loading sign-in page">
        <span class="loader-logo-frame">
            <img src="../logo.jpg" id="myImage" alt="Double A Purified Water Station" class="img-fluid">
        </span>
        <div id="loading">
            <div class="loader-icon" aria-hidden="true">
                <span></span>
                <svg viewBox="0 0 24 30" fill="none">
                    <path d="M12 2C9.5 6.5 4 12 4 18a8 8 0 0 0 16 0c0-6-5.5-11.5-8-16Z" fill="currentColor"/>
                    <path d="M8.5 18.5c.4 2.2 1.6 3.4 3.5 4" stroke="#08708D" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </div>
            <p class="loading-title">Preparing your sign-in</p>
            <div class="loader-bar"><div class="loader-fill"></div></div>
            <p class="loading-caption">Getting things ready<span class="dot">.</span><span class="dot">.</span><span class="dot">.</span></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($message): ?>
        <div class="modal fade" id="msgModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content text-center p-3">
                    <div class="modal-body pb-0">
                        <div class="fs-1 text-<?= $color ?>"><?= $error ? 'âœ•' : 'âœ“' ?></div>
                        <h5 class="mt-2"><?= $error ? 'Login failed' : 'Success' ?></h5>
                        <p class="mb-0"><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></p>
                    </div>
                    <button type="button" class="btn btn-<?= $color ?> w-100 mt-3" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script src="java.js?v=13"></script>
</body>
</html>