<?php
// services/bookingLockService.php

function isSlotAvailable($conn, $machine_id, $booking_date, $start_time, $end_time) {
    $sql = "SELECT booking_id FROM bookings 
            WHERE machine_id = ? 
              AND booking_date = ? 
              AND status IN ('pending', 'confirmed')
              AND (start_time < ? AND end_time > ?)";

    $stmt = $conn->prepare($sql);
    
    $stmt->bind_param("isss", $machine_id, $booking_date, $end_time, $start_time);
        $stmt->execute();
    $result = $stmt->get_result();
    return ($result->num_rows === 0);
}
?>