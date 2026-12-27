<?php
// Machine controller: add, edit, block, unblock and delete machines.
// FR-02, FR-04, BR-01, BR-03 (UC-02). Uses PDO prepared statements (SDD Section 2.1).
//
// Included by views/manager/dashboard.php. It prepares these variables for the view:
//   $machines    list of all machines (array)
//   $msg         success or info message
//   $error       form error message
//   $editMachine machine data to show in the form (or null)

// Izzah's connection file. It creates the PDO object $pdo.
require_once __DIR__ . '/../config/database.php';
/** @var PDO $pdo */

// Fatin's login check (BR-01): only the Laundry Manager can use this page.
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
AuthMiddleware::requireRole('Laundry Manager');

// Fatin's CSRF check (config/csrf.php): every POST form must send csrf_token.
require_once __DIR__ . '/../config/csrf.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid form token. Please refresh the page.');
}

// Dashboard address, used for links and redirects. It works when the page is opened
// directly (views/manager/dashboard.php) and through Fatin's router
// (public/index.php?page=manager-dashboard).
if (!function_exists('dashboardUrl')) {
    function dashboardUrl(array $extra = []): string
    {
        $path  = $_SERVER['SCRIPT_NAME'];
        $query = [];
        if (basename($path) === 'index.php') {
            $query['page'] = 'manager-dashboard';
        }
        $query = array_merge($query, $extra);
        return $path . ($query ? '?' . http_build_query($query) : '');
    }
}

$msg         = "";
$error       = "";
$editMachine = null;

if (isset($_GET['saved'])) {
    $msg = "Machine saved.";
}

// Load a machine into the form when the URL has ?edit=ID
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM machine WHERE machine_id = ?");
    $stmt->execute([$editId]);
    $editMachine = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$editMachine) {
        $error = "Machine not found.";
    }
}

// Handle the buttons and the form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['machine_id'] ?? 0);

    try {
        if ($action === 'block') {
            $reason = trim($_POST['reason'] ?? '');
            if ($reason === '') {
                $msg = "Please enter a reason before blocking.";
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE machine SET status = 'Under Maintenance', reason = ? WHERE machine_id = ?"
                );
                $stmt->execute([$reason, $id]);
                $msg = "Machine marked as Under Maintenance.";
            }
        } elseif ($action === 'unblock') {
            $stmt = $pdo->prepare(
                "UPDATE machine SET status = 'Available', reason = NULL WHERE machine_id = ?"
            );
            $stmt->execute([$id]);
            $msg = "Machine is available again.";
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM machine WHERE machine_id = ?");
            $stmt->execute([$id]);
            $msg = "Machine deleted.";
        } elseif ($action === 'save') {
            // Add (machine_id = 0) or update (machine_id > 0)
            $code  = trim($_POST['machine_code'] ?? '');
            $type  = $_POST['machine_type'] ?? '';
            $price = $_POST['price'] ?? '';

            // Keep what the user typed so the form is not cleared on error
            $editMachine = [
                'machine_id'   => $id,
                'machine_code' => $code,
                'machine_type' => $type,
                'price'        => $price,
            ];

            if ($code === '' || strlen($code) > 20) {
                $error = "Machine code is required (maximum 20 characters).";
            } elseif (!in_array($type, ['Washer', 'Dryer'], true)) {
                $error = "Invalid machine type.";
            } elseif (!is_numeric($price) || $price < 0 || $price > 99.99) {
                $error = "Price must be between 0.00 and 99.99.";
            } else {
                $price = (float)$price;
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        "UPDATE machine SET machine_code = ?, machine_type = ?, price = ? WHERE machine_id = ?"
                    );
                    $stmt->execute([$code, $type, $price, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO machine (machine_code, machine_type, price) VALUES (?, ?, ?)"
                    );
                    $stmt->execute([$code, $type, $price]);
                }
                header("Location: " . dashboardUrl(['saved' => 1]));
                exit;
            }
        }
    } catch (PDOException $e) {
        if ($action === 'save') {
            $error = "Machine code already exists. Please use a different code.";
        } else {
            $msg = "Action failed. The machine may already have bookings.";
        }
    }
}

// Load all machines for the table
$machines = $pdo->query("SELECT * FROM machine ORDER BY machine_code")->fetchAll(PDO::FETCH_ASSOC);