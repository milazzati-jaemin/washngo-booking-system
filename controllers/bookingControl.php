<?php
require_once "../config/database.php";
require_once "../services/bookingLockService.php";

$errors = [];

$old = function ($key) {
    return htmlspecialchars($_POST[$key] ?? "");
};

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id      = (int)($_POST["user_id"] ?? 1);
    $machine_id   = (int)($_POST["machine_id"] ?? 0);
    $time_slot    = trim($_POST["time_slot"] ?? "");
    $start_time   = trim($_POST["start_time"] ?? "");
    $finish_time  = trim($_POST["finish_time"] ?? "");
    $receipt_file = trim($_POST["receipt_file"] ?? "");

    if ($machine_id <= 0) {
        $errors[] = "Please select a machine.";
    }
    if (empty($time_slot) || empty($start_time) || empty($finish_time)) {
        $errors[] = "Please select a valid time slot.";
    } elseif ($start_time >= $finish_time) {
        $errors[] = "Finish time must be after start time.";
    }
    if (empty($receipt_file)) {
        $errors[] = "Please upload your DuitNow receipt.";
    }

    if (empty($errors)) {
        if (!isSlotAvailable($pdo, $machine_id, $start_time, $finish_time)) {
            $errors[] = "Sorry, this machine slot is already booked.";
        } else {
            try {
                
                $priceStmt = $pdo->prepare("SELECT price FROM `machine` WHERE machine_id = :machine_id");
                $priceStmt->execute([':machine_id' => $machine_id]);
                $priceRow = $priceStmt->fetch();
                $amount = $priceRow ? $priceRow["price"] : 5.00;

                
                $sql = "INSERT INTO `booking` (user_id, machine_id, time_slot, start_time, finish_time, amount, receipt_file, status)
                        VALUES (:user_id, :machine_id, :time_slot, :start_time, :finish_time, :amount, :receipt_file, 'Pending')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':user_id'      => $user_id,
                    ':machine_id'   => $machine_id,
                    ':time_slot'    => $time_slot,
                    ':start_time'   => $start_time,
                    ':finish_time'  => $finish_time,
                    ':amount'       => $amount,
                    ':receipt_file' => $receipt_file,
                ]);

                $booking_id = $pdo->lastInsertId();
                $success = "Booking successful! Booking ID: #$booking_id (Amount: RM " . number_format($amount, 2) . ")";
            } catch (PDOException $e) {
                $errors[] = "Failed to save booking: " . $e->getMessage();
            }
        }
    }
}
?>