<?php
require_once "../config/database.php";
require_once "../services/bookingLockService.php";

$errors = [];
$old = function ($key) {
    return htmlspecialchars($_POST[$key] ?? "");
};

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id        = (int)($_POST["user_id"] ?? 1); 
    $machine_id     = (int)($_POST["machine_id"] ?? 0);
    $booking_date   = trim($_POST["booking_date"] ?? "");
    $start_time     = trim($_POST["start_time"] ?? "");
    $end_time       = trim($_POST["end_time"] ?? "");
    $payment_method = trim($_POST["payment_method"] ?? "qr_pay");

    if ($machine_id <= 0) {
        $errors[] = "Please select a machine.";
    }
    if (empty($booking_date)) {
        $errors[] = "Please select a booking date.";
    }
    if (empty($start_time) || empty($end_time)) {
        $errors[] = "Please select start and end time.";
    } elseif ($start_time >= $end_time) {
        $errors[] = "End time must be after start time.";
    }

    if (empty($errors)) {
        if (!isSlotAvailable($conn, $machine_id, $booking_date, $start_time, $end_time)) {
            $errors[] = "Sorry, this machine slot is already booked. Please choose another time.";
        } else {
            $sql = "INSERT INTO bookings (user_id, machine_id, booking_date, start_time, end_time, status)
                    VALUES (?, ?, ?, ?, ?, 'pending')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisss", $user_id, $machine_id, $booking_date, $start_time, $end_time);

            if ($stmt->execute()) {
                $booking_id = $stmt->insert_id;

                $priceStmt = $conn->prepare("SELECT price_per_session FROM machines WHERE machine_id = ?");
                $priceStmt->bind_param("i", $machine_id);
                $priceStmt->execute();
                $priceRow = $priceStmt->get_result()->fetch_assoc();
                $amount = $priceRow["price_per_session"] ?? 3.00;

                $paySql = "INSERT INTO payments (booking_id, amount, payment_method, payment_status)
                           VALUES (?, ?, ?, 'unpaid')";
                $payStmt = $conn->prepare($paySql);
                $payStmt->bind_param("ids", $booking_id, $amount, $payment_method);
                $payStmt->execute();

                $success = "Booking successful! Booking ID: #$booking_id (Amount: RM " . number_format($amount, 2) . ")";
            } else {
                $errors[] = "Failed to save booking: " . $conn->error;
            }
        }
    }
}
?>