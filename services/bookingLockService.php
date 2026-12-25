<?php
function isSlotAvailable(PDO $conn, int $machine_id, string $start_time, string $finish_time): bool {
    $sql = "SELECT booking_id FROM `booking`
            WHERE machine_id = :machine_id
              AND status IN ('Pending', 'Confirmed')
              AND (start_time < :finish_time AND finish_time > :start_time)";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':machine_id'  => $machine_id,
        ':finish_time' => $finish_time,
        ':start_time'  => $start_time,
    ]);

    return $stmt->rowCount() === 0;
}
?>