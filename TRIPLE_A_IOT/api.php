<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-API-Key, X-Customer-Id, X-Staff-Id, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/auth.php';

$action = $_GET['action'] ?? '';

ensureCsrfToken();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $source = is_string($origin) && $origin !== '' ? $origin : $referer;
    if (is_string($source) && $source !== '') {
        $sourceHost = parse_url($source, PHP_URL_HOST);
        $requestHost = $_SERVER['HTTP_HOST'] ?? '';
        if (is_string($sourceHost) && strcasecmp($sourceHost, $requestHost) !== 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Cross-origin request blocked.']);
            exit;
        }
    }
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($csrfToken === '') {
        $rawInput = file_get_contents('php://input');
        $jsonInput = json_decode(is_string($rawInput) ? $rawInput : '', true);
        if (is_array($jsonInput) && isset($jsonInput['csrf_token'])) {
            $csrfToken = (string)$jsonInput['csrf_token'];
        }
    }
    if (!verifyCsrfToken(is_string($csrfToken) ? $csrfToken : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid or expired security token. Refresh the page and try again.']);
        exit;
    }
}

function currentCustomerId(): int {
    return (int)($_GET['customer_id'] ?? $_SERVER['HTTP_X_CUSTOMER_ID'] ?? $_SESSION['customer_id'] ?? 0);
}

function currentStaffId(): int {
    return (int)($_GET['staff_id'] ?? $_SERVER['HTTP_X_STAFF_ID'] ?? $_SESSION['staff_id'] ?? 0);
}

function findDriverForLoggedInRider(PDO $pdo): ?array {
    $staffId = (int)($_SESSION['staff_id'] ?? 0);
    if ($staffId > 0) {
        $linkedStmt = $pdo->prepare(
            'SELECT driver_id, full_name FROM drivers
             WHERE staff_id = :staff_id LIMIT 1'
        );
        $linkedStmt->execute([':staff_id' => $staffId]);
        $linked = $linkedStmt->fetch();
        if ($linked) {
            return $linked;
        }
    }

    $staffName = trim((string)($_SESSION['staff_name'] ?? ''));
    if ($staffName === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT driver_id, full_name FROM drivers
         WHERE LOWER(TRIM(full_name)) = LOWER(TRIM(:full_name))
         ORDER BY driver_id ASC LIMIT 2'
    );
    $stmt->execute([':full_name' => $staffName]);
    $matches = $stmt->fetchAll();
    return count($matches) === 1 ? $matches[0] : null;
}

function ensureDriverStaffLinks(PDO $pdo): void {
    $column = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'drivers'
           AND COLUMN_NAME = 'staff_id'"
    )->fetchColumn();
    if (!(int)$column) {
        $pdo->exec('ALTER TABLE drivers ADD COLUMN staff_id INT UNSIGNED NULL UNIQUE');
    }

    $constraint = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'drivers'
           AND CONSTRAINT_NAME = 'fk_drivers_staff'"
    )->fetchColumn();
    if (!(int)$constraint) {
        try {
            $pdo->exec(
                'ALTER TABLE drivers
                 ADD CONSTRAINT fk_drivers_staff
                 FOREIGN KEY (staff_id) REFERENCES staff_members(staff_id) ON DELETE SET NULL'
            );
        } catch (PDOException $e) {
            // Keep the mapping usable even if the foreign key was already introduced by another request.
        }
    }

    $riders = $pdo->query(
        "SELECT staff_id, full_name FROM staff_members
         WHERE assigned_to IN ('Delivery Rider', 'Partner Rider') AND is_active = 1
         ORDER BY staff_id ASC"
    )->fetchAll();

    foreach ($riders as $rider) {
        $linked = $pdo->prepare('SELECT driver_id FROM drivers WHERE staff_id = :staff_id LIMIT 1');
        $linked->execute([':staff_id' => (int)$rider['staff_id']]);
        if ($linked->fetchColumn()) {
            continue;
        }

        $exact = $pdo->prepare(
            'SELECT driver_id FROM drivers
             WHERE LOWER(TRIM(full_name)) = LOWER(TRIM(:full_name))
               AND staff_id IS NULL LIMIT 2'
        );
        $exact->execute([':full_name' => $rider['full_name']]);
        $matches = $exact->fetchAll();
        $driverId = count($matches) === 1 ? (int)$matches[0]['driver_id'] : null;

        if (!$driverId) {
            $available = $pdo->query(
                'SELECT driver_id FROM drivers
                 WHERE staff_id IS NULL
                 ORDER BY driver_id ASC LIMIT 1'
            )->fetchColumn();
            $driverId = $available ? (int)$available : null;
        }

        if ($driverId) {
            $pdo->prepare('UPDATE drivers SET staff_id = :staff_id WHERE driver_id = :driver_id')
                ->execute([
                    ':staff_id' => (int)$rider['staff_id'],
                    ':driver_id' => $driverId,
                ]);
        }
    }
}

$pdo = getDB();

ensureDriverStaffLinks($pdo);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS customer_gallon_requests (
        request_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        customer_id INT UNSIGNED NOT NULL,
        request_type ENUM('Refill','Repair','Buy New') NOT NULL,
        gallon_type VARCHAR(100) NOT NULL,
        quantity INT UNSIGNED NOT NULL DEFAULT 1,
        notes VARCHAR(255) DEFAULT NULL,
        request_status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_gallon_request_customer FOREIGN KEY (customer_id)
            REFERENCES customers(customer_id) ON DELETE CASCADE
    ) ENGINE=InnoDB"
);

$stockAppliedColumn = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'customer_gallon_requests'
       AND COLUMN_NAME = 'stock_applied'"
)->fetchColumn();
if (!(int)$stockAppliedColumn) {
    $pdo->exec(
        'ALTER TABLE customer_gallon_requests
         ADD COLUMN stock_applied TINYINT(1) NOT NULL DEFAULT 0 AFTER request_status'
    );
}

$requestTimestampColumns = [
    'approved_at' => 'DATETIME DEFAULT NULL',
    'rejected_at' => 'DATETIME DEFAULT NULL',
    'completed_at' => 'DATETIME DEFAULT NULL',
    'reviewed_by_staff_id' => 'INT UNSIGNED DEFAULT NULL',
    'scheduled_date' => 'DATE DEFAULT NULL',
    'scheduled_time' => 'TIME DEFAULT NULL',
];
foreach ($requestTimestampColumns as $columnName => $columnDefinition) {
    $columnExists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'customer_gallon_requests'
           AND COLUMN_NAME = " . $pdo->quote($columnName)
    )->fetchColumn();
    if (!(int)$columnExists) {
        $pdo->exec("ALTER TABLE customer_gallon_requests ADD COLUMN {$columnName} {$columnDefinition}");
    }
}

$orderProofColumns = [
    'received_by' => 'VARCHAR(100) DEFAULT NULL',
    'delivery_notes' => 'VARCHAR(255) DEFAULT NULL',
];
foreach ($orderProofColumns as $columnName => $columnDefinition) {
    $proofColumn = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'orders'
           AND COLUMN_NAME = " . $pdo->quote($columnName)
    )->fetchColumn();
    if (!(int)$proofColumn) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN {$columnName} {$columnDefinition}");
    }
}

$adminActions = [
    'staff_list',
    'create_staff',
    'staff_profile',
    'update_staff_driver',
    'assign_driver',
    'update_order_status',
    'create_order',
    'save_product',
    'add_customer',
    'add_driver',
];
$customerActions = [
    'customer_place_order',
    'customer_tracking',
    'customer_history',
    'customer_update_location',
    'customer_place_gallon_request',
];
$staffActions = [
    'staff_data',
    'change_staff_password',
    'update_gallon_request',
];

if (in_array($action, $adminActions, true) && !isAdminAuthenticated()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Admin authentication is required.']);
    exit;
}
if (in_array($action, $customerActions, true) && !isCustomerAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Customer authentication is required.']);
    exit;
}
if ($action === 'update_gallon_request' &&
    !isAdminAuthenticated() &&
    !isStaffAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Admin or staff authentication is required.']);
    exit;
}
if (in_array($action, $staffActions, true) &&
    $action !== 'update_gallon_request' &&
    !isStaffAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Staff authentication is required.']);
    exit;
}

try {
    if ($action === 'customer_place_order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $items = $input['items'] ?? null;
        if (!is_array($items) || count($items) < 1 || count($items) > 50) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Select at least one product.']);
            exit;
        }

        $quantities = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid order item.']);
                exit;
            }
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || !$quantity || $quantity < 1 || $quantity > 100) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid product or quantity.']);
                exit;
            }
            $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
            if ($quantities[$productId] > 100) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Maximum quantity per product is 100.']);
                exit;
            }
        }

        $pdo->beginTransaction();
        $productStmt = $pdo->prepare(
            'SELECT product_id, price, stock_qty FROM products WHERE product_id = :product_id FOR UPDATE'
        );
        $orderItems = [];
        $total = 0.0;
        foreach ($quantities as $productId => $quantity) {
            $productStmt->execute([':product_id' => $productId]);
            $product = $productStmt->fetch();
            if (!$product || (int)$product['stock_qty'] < $quantity) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'A selected product is unavailable or has insufficient stock.']);
                exit;
            }
            $subtotal = (float)$product['price'] * $quantity;
            $total += $subtotal;
            $orderItems[] = [
                'product_id' => (int)$product['product_id'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];
        }

        $orderStmt = $pdo->prepare(
            "INSERT INTO orders (customer_id, total_amount, payment_status, delivery_status)
             VALUES (:customer_id, :total, 'Unpaid', 'Pending')"
        );
        $orderStmt->execute([
            ':customer_id' => currentCustomerId(),
            ':total' => $total,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, subtotal)
             VALUES (:order_id, :product_id, :quantity, :subtotal)'
        );
        $stockStmt = $pdo->prepare(
            'UPDATE products SET stock_qty = stock_qty - :quantity WHERE product_id = :product_id'
        );
        foreach ($orderItems as $item) {
            $itemStmt->execute([
                ':order_id' => $orderId,
                ':product_id' => $item['product_id'],
                ':quantity' => $item['quantity'],
                ':subtotal' => $item['subtotal'],
            ]);
            $stockStmt->execute([
                ':quantity' => $item['quantity'],
                ':product_id' => $item['product_id'],
            ]);
        }
        $pdo->commit();
        http_response_code(201);
        echo json_encode(['success' => true, 'order_id' => $orderId, 'total_amount' => $total]);
        exit;
    }

    if ($action === 'customer_place_gallon_request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $requestType = trim((string)($input['request_type'] ?? ''));
        $gallonType = trim((string)($input['gallon_type'] ?? ''));
        $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
        $notes = trim((string)($input['notes'] ?? ''));
        if (!in_array($requestType, ['Refill', 'Repair', 'Buy New'], true) ||
            $gallonType === '' ||
            !$quantity || $quantity < 1 || $quantity > 100) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Select a valid gallon request type, gallon, and quantity.']);
            exit;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO customer_gallon_requests
             (customer_id, request_type, gallon_type, quantity, notes)
             VALUES (:customer_id, :request_type, :gallon_type, :quantity, :notes)'
        );
        $stmt->execute([
            ':customer_id' => currentCustomerId(),
            ':request_type' => $requestType,
            ':gallon_type' => $gallonType,
            ':quantity' => $quantity,
            ':notes' => $notes !== '' ? mb_substr($notes, 0, 255) : null,
        ]);
        echo json_encode(['success' => true, 'request_id' => (int)$pdo->lastInsertId()]);
        exit;
    }

    if ($action === 'customer_history') {
        $orderStmt = $pdo->prepare(
            "SELECT o.order_id, o.total_amount, o.payment_status, o.delivery_status,
                    o.order_date, o.delivered_at,
                    COALESCE(GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.product_name) SEPARATOR ', '), 'No items') AS items_summary
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.order_id
             LEFT JOIN products p ON p.product_id = oi.product_id
             WHERE o.customer_id = :customer_id
             GROUP BY o.order_id
             ORDER BY o.order_date DESC, o.order_id DESC"
        );
        $orderStmt->execute([':customer_id' => currentCustomerId()]);

        $requestStmt = $pdo->prepare(
            "SELECT request_id, request_type, gallon_type, quantity, notes,
                    request_status, created_at, approved_at, rejected_at, completed_at,
                    scheduled_date, scheduled_time
             FROM customer_gallon_requests
             WHERE customer_id = :customer_id
             ORDER BY created_at DESC, request_id DESC"
        );
        $requestStmt->execute([':customer_id' => currentCustomerId()]);

        echo json_encode([
            'success' => true,
            'orders' => $orderStmt->fetchAll(),
            'gallon_requests' => $requestStmt->fetchAll(),
        ]);
        exit;
    }

    if ($action === 'customer_tracking') {
        $stmt = $pdo->prepare(
            "SELECT
                o.order_id, o.delivery_status, o.order_date,
                CASE WHEN c.location_updated_at IS NOT NULL THEN c.latitude ELSE NULL END AS destination_lat,
                CASE WHEN c.location_updated_at IS NOT NULL THEN c.longitude ELSE NULL END AS destination_lng,
                c.location_updated_at,
                d.full_name AS driver_name, d.vehicle_plate,
                gt.latitude AS driver_lat, gt.longitude AS driver_lng,
                gt.speed_kmh, gt.recorded_at AS last_gps_time
             FROM orders o
             INNER JOIN customers c ON c.customer_id = o.customer_id
             LEFT JOIN drivers d ON d.driver_id = o.driver_id
             LEFT JOIN gps_telemetry gt ON gt.telemetry_id = (
                 SELECT gt2.telemetry_id FROM gps_telemetry gt2
                 WHERE gt2.driver_id = o.driver_id
                 ORDER BY gt2.recorded_at DESC, gt2.telemetry_id DESC LIMIT 1
             )
             WHERE o.customer_id = :customer_id
               AND o.delivery_status IN ('Pending', 'Out for delivery')
             ORDER BY o.order_date DESC, o.order_id DESC"
        );
        $stmt->execute([':customer_id' => currentCustomerId()]);
        echo json_encode(['success' => true, 'orders' => $stmt->fetchAll()]);
        exit;
    }

    if ($action === 'customer_update_location' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $latitude = $input['latitude'] ?? null;
        $longitude = $input['longitude'] ?? null;
        $accuracy = $input['accuracy_m'] ?? null;
        if (
            !is_numeric($latitude) || !is_numeric($longitude) ||
            (float)$latitude < -90 || (float)$latitude > 90 ||
            (float)$longitude < -180 || (float)$longitude > 180 ||
            ($accuracy !== null && (
                !is_numeric($accuracy) || (float)$accuracy < 0 || (float)$accuracy > 50
            ))
        ) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Valid coordinates are required, and reported GPS accuracy must be 50 meters or better.']);
            exit;
        }
        $stmt = $pdo->prepare(
            'UPDATE customers
             SET latitude = :latitude, longitude = :longitude, location_updated_at = NOW()
             WHERE customer_id = :customer_id'
        );
        $stmt->execute([
            ':latitude' => (float)$latitude,
            ':longitude' => (float)$longitude,
            ':customer_id' => currentCustomerId(),
        ]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'driver_phone_telemetry' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $isDeliveryRider = isStaffInRole(['Delivery Rider', 'Partner Rider']);
        if (!$isDeliveryRider && !isAdminAuthenticated()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Sign in as a delivery rider or admin to send GPS.']);
            exit;
        }

        if ($isDeliveryRider) {
            $loggedInDriver = findDriverForLoggedInRider($pdo);
            if (!$loggedInDriver) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'error' => 'Hindi mahanap ang iisang driver record para sa account mo. Ipa-match sa admin ang pangalan ng rider at driver.',
                ]);
                exit;
            }
            $driverId = (int)$loggedInDriver['driver_id'];
        } else {
            $driverId = filter_var($input['driver_id'] ?? null, FILTER_VALIDATE_INT);
        }
        $latitude = $input['latitude'] ?? null;
        $longitude = $input['longitude'] ?? null;
        $speedKmh = $input['speed_kmh'] ?? 0;
        $accuracy = $input['accuracy_m'] ?? null;
        if (
            !$driverId ||
            !is_numeric($latitude) ||
            !is_numeric($longitude) ||
            !is_numeric($speedKmh) ||
            !is_numeric($accuracy) ||
            (float)$latitude < -90 || (float)$latitude > 90 ||
            (float)$longitude < -180 || (float)$longitude > 180 ||
            (float)$speedKmh < 0 || (float)$speedKmh > 300 ||
            (float)$accuracy < 0 || (float)$accuracy > 50
        ) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Valid driver data with GPS accuracy of 50 meters or better is required.']);
            exit;
        }

        $driverStmt = $pdo->prepare(
            "SELECT driver_id FROM drivers
             WHERE driver_id = :driver_id
               AND EXISTS (
                   SELECT 1 FROM orders
                   WHERE orders.driver_id = drivers.driver_id
                     AND orders.delivery_status = 'Out for delivery'
               )
             LIMIT 1"
        );
        $driverStmt->execute([':driver_id' => $driverId]);
        if (!$driverStmt->fetchColumn()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => 'Assign this driver to an order and set it to Out for delivery first.']);
            exit;
        }

        $pdo->prepare(
            'INSERT INTO gps_telemetry (driver_id, latitude, longitude, speed_kmh)
             VALUES (:driver_id, :latitude, :longitude, :speed_kmh)'
        )->execute([
            ':driver_id' => $driverId,
            ':latitude' => (float)$latitude,
            ':longitude' => (float)$longitude,
            ':speed_kmh' => (float)$speedKmh,
        ]);
        echo json_encode(['success' => true, 'driver_id' => $driverId]);
        exit;
    }

    if ($action === 'staff_list') {
        $staff = $pdo->query("
            SELECT
                s.staff_id, s.full_name, s.username, s.assigned_to, s.contact_no,
                s.is_active, s.created_at, s.last_login_at, d.driver_id,
                d.full_name AS driver_name,
                (
                    SELECT a.time_in FROM staff_attendance a
                    WHERE a.staff_id = s.staff_id
                    ORDER BY a.attendance_id DESC LIMIT 1
                ) AS last_time_in,
                (
                    SELECT a.time_out FROM staff_attendance a
                    WHERE a.staff_id = s.staff_id
                    ORDER BY a.attendance_id DESC LIMIT 1
                ) AS last_time_out
            FROM staff_members s
            LEFT JOIN drivers d ON d.staff_id = s.staff_id
            ORDER BY s.full_name ASC
        ")->fetchAll();
        echo json_encode(['success' => true, 'staff' => $staff]);
        exit;
    }

    if ($action === 'create_staff' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $fullName = trim((string)($input['full_name'] ?? ''));
        $username = trim((string)($input['username'] ?? ''));
        $assignedTo = trim((string)($input['assigned_to'] ?? ''));
        $contactNo = trim((string)($input['contact_no'] ?? ''));
        $password = $input['password'] ?? '';
        $roleTables = [
            'Delivery Rider' => 'delivery_riders',
            'Partner Rider' => 'partner_riders',
            'Refilling' => 'refilling_staff',
        ];

        if ($fullName === '' || $assignedTo === '' || $contactNo === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Name, assignment, and contact number are required.']);
            exit;
        }
        if (!array_key_exists($assignedTo, $roleTables)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Select a valid staff role.']);
            exit;
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/D', $username) || strcasecmp($username, ADMIN_USERNAME) === 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Use a staff username of 3-40 letters, numbers, dots, underscores, or hyphens.']);
            exit;
        }
        if (!is_string($password) || strlen($password) < 8) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Temporary password must be at least 8 characters.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO staff_members (full_name, username, password_hash, assigned_to, contact_no) VALUES (:full_name, :username, :password_hash, :assigned_to, :contact_no)'
            );
            $stmt->execute([
                ':full_name' => $fullName,
                ':username' => $username,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':assigned_to' => $assignedTo,
                ':contact_no' => $contactNo,
            ]);
            $staffId = (int)$pdo->lastInsertId();
            $roleStmt = $pdo->prepare(
                'INSERT INTO ' . $roleTables[$assignedTo] . ' (staff_id) VALUES (:staff_id)'
            );
            $roleStmt->execute([':staff_id' => $staffId]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'That staff username already exists.']);
                exit;
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        http_response_code(201);
        echo json_encode(['success' => true, 'staff_id' => $staffId]);
        exit;
    }

    if ($action === 'staff_profile') {
        $staffId = (int)($_GET['staff_id'] ?? 0);
        $stmt = $pdo->prepare(
            'SELECT s.staff_id, s.full_name, s.username, s.assigned_to, s.contact_no, s.is_active,
                    s.created_at, s.last_login_at, d.driver_id,
                    d.full_name AS driver_name
             FROM staff_members s
             LEFT JOIN drivers d ON d.staff_id = s.staff_id
             WHERE s.staff_id = :staff_id'
        );
        $stmt->execute([':staff_id' => $staffId]);
        $profile = $stmt->fetch();
        if (!$profile) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Staff member not found.']);
            exit;
        }
        $attendanceStmt = $pdo->prepare(
            'SELECT time_in, time_out FROM staff_attendance WHERE staff_id = :staff_id ORDER BY time_in DESC LIMIT 10'
        );
        $attendanceStmt->execute([':staff_id' => $staffId]);
        echo json_encode([
            'success' => true,
            'profile' => $profile,
            'attendance' => $attendanceStmt->fetchAll(),
        ]);
        exit;
    }

    if ($action === 'update_staff_driver' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $staffId = (int)($input['staff_id'] ?? 0);
        $driverId = (int)($input['driver_id'] ?? 0);
        if (!$staffId) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Staff is required.']);
            exit;
        }

        $role = $pdo->prepare(
            "SELECT assigned_to FROM staff_members
             WHERE staff_id = :staff_id AND assigned_to IN ('Delivery Rider', 'Partner Rider')"
        );
        $role->execute([':staff_id' => $staffId]);
        if (!$role->fetchColumn()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => 'Only delivery and partner riders can be linked to a driver.']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE drivers SET staff_id = NULL WHERE staff_id = :staff_id')
                ->execute([':staff_id' => $staffId]);
            if (!$driverId) {
                $pdo->commit();
                echo json_encode(['success' => true]);
                exit;
            }
            $driver = $pdo->prepare('SELECT driver_id FROM drivers WHERE driver_id = :driver_id');
            $driver->execute([':driver_id' => $driverId]);
            if (!$driver->fetchColumn()) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Driver not found.']);
                exit;
            }
            $pdo->prepare('UPDATE drivers SET staff_id = NULL WHERE driver_id = :driver_id')
                ->execute([':driver_id' => $driverId]);
            $pdo->prepare('UPDATE drivers SET staff_id = :staff_id WHERE driver_id = :driver_id')
                ->execute([':staff_id' => $staffId, ':driver_id' => $driverId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'staff_data') {
        $staffId = currentStaffId();
        $stmt = $pdo->prepare(
            'SELECT staff_id, full_name, username, assigned_to, contact_no, last_login_at FROM staff_members WHERE staff_id = :staff_id AND is_active = 1'
        );
        $stmt->execute([':staff_id' => $staffId]);
        $profile = $stmt->fetch();
        if (!$profile) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Staff account is inactive or no longer exists.']);
            exit;
        }
        $attendanceStmt = $pdo->prepare(
            'SELECT time_in, time_out FROM staff_attendance WHERE staff_id = :staff_id ORDER BY time_in DESC LIMIT 10'
        );
        $attendanceStmt->execute([':staff_id' => $staffId]);
        $gallonRequests = $pdo->query(
            "SELECT gr.request_id, gr.customer_id, c.full_name AS customer_name,
                    c.phone AS customer_phone, c.address_line, c.landmark,
                    c.barangay, gr.request_type, gr.gallon_type, gr.quantity,
                    gr.notes, gr.request_status, gr.created_at,
                    gr.approved_at, gr.rejected_at, gr.completed_at,
                    gr.scheduled_date, gr.scheduled_time
             FROM customer_gallon_requests gr
             INNER JOIN customers c ON c.customer_id = gr.customer_id
             ORDER BY gr.created_at DESC, gr.request_id DESC"
        )->fetchAll();
        echo json_encode([
            'success' => true,
            'profile' => $profile,
            'attendance' => $attendanceStmt->fetchAll(),
            'gallon_requests' => $gallonRequests,
        ]);
        exit;
    }

    if ($action === 'change_staff_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $currentPassword = $input['current_password'] ?? '';
        $newPassword = $input['new_password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';
        if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Invalid password values.']);
            exit;
        }
        if (strlen($newPassword) < 8) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'New password must be at least 8 characters.']);
            exit;
        }
        if ($newPassword !== $confirmPassword) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'New passwords do not match.']);
            exit;
        }
        $stmt = $pdo->prepare(
            'SELECT password_hash FROM staff_members WHERE staff_id = :staff_id AND is_active = 1'
        );
        $stmt->execute([':staff_id' => currentStaffId()]);
        $passwordHash = $stmt->fetchColumn();
        if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Current password is incorrect.']);
            exit;
        }
        $pdo->prepare('UPDATE staff_members SET password_hash = :password_hash WHERE staff_id = :staff_id')
            ->execute([
                ':password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':staff_id' => currentStaffId(),
            ]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'dashboard_data') {
        if (!isAdminAuthenticated() && !isStaffInRole(['Delivery Rider', 'Partner Rider'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Sign in as a delivery rider or admin to view delivery data.']);
            exit;
        }

        $ordersSql = "
            SELECT
                o.order_id, o.customer_id, o.driver_id, o.total_amount,
                o.payment_status, o.delivery_status, o.order_date, o.delivered_at,
                o.received_by, o.delivery_notes,
                c.full_name AS customer_name, c.phone AS customer_phone,
                c.barangay, c.address_line, c.landmark,
                CASE WHEN c.location_updated_at IS NOT NULL THEN c.latitude ELSE NULL END AS cust_lat,
                CASE WHEN c.location_updated_at IS NOT NULL THEN c.longitude ELSE NULL END AS cust_lng,
                d.full_name AS driver_name, d.vehicle_plate,
                GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.product_name) SEPARATOR ', ') AS items_summary
            FROM orders o
            INNER JOIN customers c ON c.customer_id = o.customer_id
            LEFT JOIN drivers d ON d.driver_id = o.driver_id
            LEFT JOIN order_items oi ON oi.order_id = o.order_id
            LEFT JOIN products p ON p.product_id = oi.product_id
            GROUP BY o.order_id
            ORDER BY o.order_date DESC, o.order_id DESC
        ";
        $orders = $pdo->query($ordersSql)->fetchAll();

        $driversSql = "
            SELECT
                d.*,
                (
                    SELECT CONCAT('#', o2.order_id, ' - ', c2.full_name, ' (', c2.barangay, ')')
                    FROM orders o2
                    INNER JOIN customers c2 ON c2.customer_id = o2.customer_id
                    WHERE o2.driver_id = d.driver_id AND o2.delivery_status = 'Out for delivery'
                    ORDER BY o2.order_id DESC LIMIT 1
                ) AS current_order,
                gt.latitude AS live_lat,
                gt.longitude AS live_lng,
                gt.recorded_at AS last_gps_time
            FROM drivers d
            LEFT JOIN gps_telemetry gt ON gt.telemetry_id = (
                SELECT gt2.telemetry_id FROM gps_telemetry gt2
                WHERE gt2.driver_id = d.driver_id
                ORDER BY gt2.recorded_at DESC, gt2.telemetry_id DESC LIMIT 1
            )
            ORDER BY d.driver_id ASC
        ";
        $drivers = $pdo->query($driversSql)->fetchAll();

        $products = $pdo->query("SELECT * FROM products ORDER BY product_id ASC")->fetchAll();
        $customers = $pdo->query("SELECT * FROM customers ORDER BY full_name ASC")->fetchAll();

        $salarySql = "
            SELECT
                d.driver_id, d.full_name, d.daily_rate, d.per_delivery_rate,
                COUNT(o.order_id) AS completed_deliveries,
                (d.daily_rate + (COUNT(o.order_id) * d.per_delivery_rate)) AS estimated_pay
            FROM drivers d
            LEFT JOIN orders o ON o.driver_id = d.driver_id AND o.delivery_status = 'Delivered'
            GROUP BY d.driver_id
        ";
        $salaries = $pdo->query($salarySql)->fetchAll();

        $incomePeriod = (string)($_GET['income_period'] ?? 'today');
        $incomeDate = trim((string)($_GET['income_date'] ?? ''));
        $incomeWhere = "payment_status = 'Paid'";
        $incomeParams = [];
        if ($incomePeriod === 'month') {
            $incomeWhere .= ' AND YEAR(order_date) = YEAR(CURDATE()) AND MONTH(order_date) = MONTH(CURDATE())';
        } elseif ($incomePeriod === 'year') {
            $incomeWhere .= ' AND YEAR(order_date) = YEAR(CURDATE())';
        } elseif ($incomePeriod === 'custom' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $incomeDate)) {
            $incomeWhere .= ' AND DATE(order_date) = :income_date';
            $incomeParams[':income_date'] = $incomeDate;
        } else {
            $incomeWhere .= ' AND DATE(order_date) = CURDATE()';
        }
        $incomeStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) AS income FROM orders WHERE $incomeWhere");
        $incomeStmt->execute($incomeParams);
        $income = (float)$incomeStmt->fetchColumn();

        $dailyVolume = $pdo->query(
            "SELECT DATE(o.order_date) AS volume_date,
                    p.product_id, p.product_name, p.unit_label,
                    SUM(oi.quantity) AS quantity
             FROM orders o
             INNER JOIN order_items oi ON oi.order_id = o.order_id
             INNER JOIN products p ON p.product_id = oi.product_id
             WHERE o.order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(o.order_date), p.product_id
             ORDER BY volume_date ASC"
        )->fetchAll();

        $gallonRequests = $pdo->query(
            "SELECT gr.request_id, gr.customer_id, c.full_name AS customer_name,
                    c.barangay, gr.request_type, gr.gallon_type, gr.quantity,
                    gr.notes, gr.request_status, gr.created_at,
                    gr.approved_at, gr.rejected_at, gr.completed_at,
                    gr.scheduled_date, gr.scheduled_time
             FROM customer_gallon_requests gr
             INNER JOIN customers c ON c.customer_id = gr.customer_id
             ORDER BY gr.created_at DESC, gr.request_id DESC"
        )->fetchAll();

        echo json_encode([
            'success'   => true,
            'orders'    => $orders,
            'drivers'   => $drivers,
            'products'  => $products,
            'customers' => $customers,
            'salaries'  => $salaries,
            'income'    => $income,
            'income_period' => $incomePeriod,
            'daily_volume' => $dailyVolume,
            'gallon_requests' => $gallonRequests,
        ]);
        exit;
    }

    if ($action === 'assign_driver' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $orderId = (int)($input['order_id'] ?? 0);
        $driverId = !empty($input['driver_id']) ? (int)$input['driver_id'] : null;

        $stmt = $pdo->prepare("UPDATE orders SET driver_id = :driver_id, delivery_status = IF(:driver_id2 IS NOT NULL AND delivery_status = 'Pending', 'Out for delivery', delivery_status) WHERE order_id = :order_id");
        $stmt->execute([':driver_id' => $driverId, ':driver_id2' => $driverId, ':order_id' => $orderId]);

        if ($driverId) {
            $pdo->prepare("UPDATE drivers SET status = 'On Delivery' WHERE driver_id = :id")->execute([':id' => $driverId]);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'update_order_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $orderId = (int)($input['order_id'] ?? 0);

        if (!empty($input['delivery_status'])) {
            $status = $input['delivery_status'];
            $deliveredAt = ($status === 'Delivered') ? date('Y-m-d H:i:s') : null;
            $receivedBy = trim((string)($input['received_by'] ?? ''));
            $deliveryNotes = trim((string)($input['delivery_notes'] ?? ''));
            $stmt = $pdo->prepare(
                "UPDATE orders SET delivery_status = :status,
                                  delivered_at = COALESCE(:delivered_at, delivered_at),
                                  received_by = CASE WHEN :status2 = 'Delivered' AND :received_by2 <> '' THEN :received_by3 ELSE received_by END,
                                  delivery_notes = CASE WHEN :status3 = 'Delivered' AND :notes2 <> '' THEN :notes3 ELSE delivery_notes END
                 WHERE order_id = :id"
            );
            $stmt->execute([
                ':status' => $status,
                ':status2' => $status,
                ':status3' => $status,
                ':delivered_at' => $deliveredAt,
                ':received_by2' => $receivedBy,
                ':received_by3' => $receivedBy,
                ':notes2' => $deliveryNotes,
                ':notes3' => $deliveryNotes,
                ':id' => $orderId,
            ]);

            if ($status === 'Delivered') {
                $drvStmt = $pdo->prepare("SELECT driver_id FROM orders WHERE order_id = :id");
                $drvStmt->execute([':id' => $orderId]);
                $drvId = $drvStmt->fetchColumn();
                if ($drvId) {
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE driver_id = :did AND delivery_status = 'Out for delivery'");
                    $chk->execute([':did' => $drvId]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $pdo->prepare("UPDATE drivers SET status = 'Available' WHERE driver_id = :did")->execute([':did' => $drvId]);
                    }
                }
            }
        }

        if (!empty($input['payment_status'])) {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = :pstatus WHERE order_id = :id");
            $stmt->execute([':pstatus' => $input['payment_status'], ':id' => $orderId]);
        }

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'update_gallon_request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isStaffAuthenticated() && !isStaffInRole(['Refilling'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Only refilling staff can approve or reject gallon requests.']);
            exit;
        }
        $input = getJsonInput();
        $requestId = (int)($input['request_id'] ?? 0);
        $status = trim((string)($input['request_status'] ?? ''));
        $scheduledDate = trim((string)($input['scheduled_date'] ?? ''));
        $scheduledTime = trim((string)($input['scheduled_time'] ?? ''));
        if (!$requestId || !in_array($status, ['Pending', 'Approved', 'Rejected', 'Completed'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Valid request and status are required.']);
            exit;
        }
        if ($status === 'Approved' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $scheduledDate) ||
            !preg_match('/^\d{2}:\d{2}$/', $scheduledTime))) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Choose a valid delivery date and time before approving.']);
            exit;
        }
        $pdo->beginTransaction();
        $request = $pdo->prepare(
            'SELECT request_id, request_type, gallon_type, quantity, stock_applied
             FROM customer_gallon_requests
             WHERE request_id = :request_id FOR UPDATE'
        );
        $request->execute([':request_id' => $requestId]);
        $requestData = $request->fetch();
        if (!$requestData) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Gallon request not found.']);
            exit;
        }
        if ($status === 'Completed' &&
            $requestData['request_type'] === 'Buy New' &&
            !(int)$requestData['stock_applied']) {
            $product = $pdo->prepare(
                'SELECT product_id, stock_qty FROM products
                 WHERE unit_label = :gallon_type OR product_name LIKE :gallon_name
                 ORDER BY product_id ASC LIMIT 1 FOR UPDATE'
            );
            $product->execute([
                ':gallon_type' => $requestData['gallon_type'],
                ':gallon_name' => '%' . $requestData['gallon_type'] . '%',
            ]);
            $productData = $product->fetch();
            $quantity = (int)$requestData['quantity'];
            if (!$productData || (int)$productData['stock_qty'] < $quantity) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Insufficient matching gallon stock to complete this request.']);
                exit;
            }
            $pdo->prepare(
                'UPDATE products SET stock_qty = stock_qty - :quantity WHERE product_id = :product_id'
            )->execute([
                ':quantity' => $quantity,
                ':product_id' => (int)$productData['product_id'],
            ]);
            $pdo->prepare(
                'UPDATE customer_gallon_requests SET stock_applied = 1 WHERE request_id = :request_id'
            )->execute([':request_id' => $requestId]);
        }
        $reviewedBy = isStaffAuthenticated() ? (int)$_SESSION['staff_id'] : null;
        $stmt = $pdo->prepare(
            'UPDATE customer_gallon_requests
             SET request_status = :status,
                 approved_at = CASE WHEN :status2 = "Approved" THEN NOW() ELSE approved_at END,
                 rejected_at = CASE WHEN :status3 = "Rejected" THEN NOW() ELSE rejected_at END,
                 completed_at = CASE WHEN :status4 = "Completed" THEN NOW() ELSE completed_at END,
                 reviewed_by_staff_id = CASE WHEN :status5 IN ("Approved","Rejected","Completed") THEN :reviewed_by_staff_id ELSE reviewed_by_staff_id END,
                 scheduled_date = CASE WHEN :status6 = "Approved" THEN :scheduled_date ELSE scheduled_date END,
                 scheduled_time = CASE WHEN :status7 = "Approved" THEN :scheduled_time ELSE scheduled_time END
             WHERE request_id = :request_id'
        );
        $stmt->execute([
            ':status' => $status,
            ':status2' => $status,
            ':status3' => $status,
            ':status4' => $status,
            ':status5' => $status,
            ':status6' => $status,
            ':status7' => $status,
            ':scheduled_date' => $scheduledDate !== '' ? $scheduledDate : null,
            ':scheduled_time' => $scheduledTime !== '' ? $scheduledTime : null,
            ':reviewed_by_staff_id' => $reviewedBy,
            ':request_id' => $requestId,
        ]);
        $pdo->commit();
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'create_order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $customerId = (int)$input['customer_id'];
        $productId = (int)$input['product_id'];
        $qty = max(1, (int)$input['quantity']);
        $paymentStatus = 'Unpaid';

        $pStmt = $pdo->prepare("SELECT price, stock_qty FROM products WHERE product_id = :pid");
        $pStmt->execute([':pid' => $productId]);
        $prod = $pStmt->fetch();
        if (!$prod) throw new Exception('Product not found');
        if ((int)$prod['stock_qty'] < $qty) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => 'Insufficient stock for this product.']);
            exit;
        }

        $total = $prod['price'] * $qty;

        $pdo->beginTransaction();
        $oStmt = $pdo->prepare("INSERT INTO orders (customer_id, total_amount, payment_status, delivery_status) VALUES (:cid, :total, :pstat, 'Pending')");
        $oStmt->execute([':cid' => $customerId, ':total' => $total, ':pstat' => $paymentStatus]);
        $orderId = (int)$pdo->lastInsertId();

        $iStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (:oid, :pid, :qty, :sub)");
        $iStmt->execute([':oid' => $orderId, ':pid' => $productId, ':qty' => $qty, ':sub' => $total]);

        $pdo->prepare("UPDATE products SET stock_qty = GREATEST(0, stock_qty - :qty) WHERE product_id = :pid")->execute([':qty' => $qty, ':pid' => $productId]);
        $pdo->commit();

        echo json_encode(['success' => true, 'order_id' => $orderId]);
        exit;
    }

    if ($action === 'save_product' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        if (!empty($input['product_id'])) {
            $stmt = $pdo->prepare("UPDATE products SET stock_qty = :stock, price = :price WHERE product_id = :id");
            $stmt->execute([':stock' => (int)$input['stock_qty'], ':price' => (float)$input['price'], ':id' => (int)$input['product_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (product_name, unit_label, price, stock_qty) VALUES (:name, :unit, :price, :stock)");
            $stmt->execute([
                ':name'  => trim($input['product_name']),
                ':unit'  => trim($input['unit_label'] ?? 'Gallon'),
                ':price' => (float)$input['price'],
                ':stock' => (int)$input['stock_qty'],
            ]);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'add_customer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $fullName = $input['full_name'] ?? null;
        $phone = $input['phone'] ?? null;
        $barangay = $input['barangay'] ?? null;
        $addressLine = $input['address_line'] ?? null;
        $landmark = $input['landmark'] ?? '';
        if (
            !is_string($fullName) || trim($fullName) === '' ||
            !is_string($phone) || trim($phone) === '' ||
            !is_string($barangay) || trim($barangay) === '' ||
            !is_string($addressLine) || trim($addressLine) === '' ||
            !is_string($landmark)
        ) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Customer name, phone, barangay, and address are required.']);
            exit;
        }

        $latitude = $input['latitude'] ?? null;
        $longitude = $input['longitude'] ?? null;
        if (
            ($latitude === null) !== ($longitude === null) ||
            ($latitude !== null && (
                !is_numeric($latitude) || !is_numeric($longitude) ||
                (float)$latitude < -90 || (float)$latitude > 90 ||
                (float)$longitude < -180 || (float)$longitude > 180
            ))
        ) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Provide both valid coordinates or leave both empty.']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO customers (full_name, phone, barangay, address_line, landmark, latitude, longitude, location_updated_at) VALUES (:name, :phone, :brgy, :addr, :landmark, :lat, :lng, :location_updated_at)");
        $stmt->execute([
            ':name'     => trim($fullName),
            ':phone'    => trim($phone),
            ':brgy'     => trim($barangay),
            ':addr'     => trim($addressLine),
            ':landmark' => trim($landmark),
            ':lat'      => $latitude === null ? null : (float)$latitude,
            ':lng'      => $longitude === null ? null : (float)$longitude,
            ':location_updated_at' => $latitude === null ? null : date('Y-m-d H:i:s'),
        ]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'add_driver' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = getJsonInput();
        $stmt = $pdo->prepare("INSERT INTO drivers (rfid_uid, full_name, contact_no, vehicle_plate, daily_rate, per_delivery_rate) VALUES (:uid, :name, :phone, :plate, :daily, :per_del)");
        $stmt->execute([
            ':uid'     => strtoupper(trim($input['rfid_uid'])),
            ':name'    => trim($input['full_name']),
            ':phone'   => trim($input['contact_no']),
            ':plate'   => trim($input['vehicle_plate']),
            ':daily'   => (float)($input['daily_rate'] ?: 500),
            ':per_del' => (float)($input['per_delivery_rate'] ?: 15),
        ]);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid action']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}