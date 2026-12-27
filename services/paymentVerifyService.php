<?php
// PaymentVerifyService: verify DuitNow receipts and finalize sessions.
// FR-04, FR-05, BR-06, BR-08, BR-09, UC-04 (SDD Section 2.3, Module 4.0).
//
// Uses PDO prepared statements (SDD Section 2.1).
// The PDO object is passed in, so this class does not depend on how
// Izzah names her connection variable.
//
// Booking status flow used here:
//   Pending   --approve-->    Confirmed
//   Pending   --reject--->    Cancelled   (the slot is released, UC-04)
//   Confirmed --complete-->   Completed
//   Confirmed --no-show--->   No-Show     (only after the 5-minute grace period)

class PaymentVerifyService
{
    // BR-08: grace period in minutes before a booking can be marked No-Show
    private const GRACE_MINUTES = 5;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Bookings that wait for the manager (UI-05). Every booking is saved with a receipt.
    public function getPendingReceipts(): array
    {
        $sql = "SELECT b.booking_id, b.time_slot, b.start_time, b.amount,
                       b.receipt_file, b.created_at,
                       u.username, u.code,
                       m.machine_code, m.machine_type
                FROM booking b
                JOIN `user` u  ON u.user_id = b.user_id
                JOIN machine m ON m.machine_id = b.machine_id
                WHERE b.status = 'Pending'
                ORDER BY b.created_at ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Confirmed bookings, so the manager can mark them Completed or No-Show.
    // grace_over = 1 when the 5-minute grace period after start_time has passed.
    public function getConfirmedBookings(): array
    {
        $sql = "SELECT b.booking_id, b.time_slot, b.start_time,
                       u.username, m.machine_code,
                       (NOW() >= DATE_ADD(b.start_time, INTERVAL " . self::GRACE_MINUTES . " MINUTE)) AS grace_over
                FROM booking b
                JOIN `user` u  ON u.user_id = b.user_id
                JOIN machine m ON m.machine_id = b.machine_id
                WHERE b.status = 'Confirmed'
                ORDER BY b.start_time ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Approve a receipt: Pending -> Confirmed
    public function approve(int $bookingId): array
    {
        return $this->changeStatus(
            $bookingId, 'Pending', 'Confirmed',
            "Receipt approved. Booking confirmed."
        );
    }

    // Reject a receipt: Pending -> Cancelled (frees the slot)
    // TODO: BR-06 says invalid transactions may be penalized, but the report
    //       does not define the penalty. Add it here once the group decides.
    public function reject(int $bookingId): array
    {
        return $this->changeStatus(
            $bookingId, 'Pending', 'Cancelled',
            "Receipt rejected. Booking cancelled and the slot is released."
        );
    }

    // Session finished: Confirmed -> Completed (BR-09)
    public function markCompleted(int $bookingId): array
    {
        return $this->changeStatus(
            $bookingId, 'Confirmed', 'Completed',
            "Session marked as Completed."
        );
    }

    // Late student: Confirmed -> No-Show, only after the grace period (BR-08)
    public function markNoShow(int $bookingId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT status,
                    (NOW() >= DATE_ADD(start_time, INTERVAL " . self::GRACE_MINUTES . " MINUTE)) AS grace_over
             FROM booking WHERE booking_id = ?"
        );
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            return ['ok' => false, 'message' => "Booking not found."];
        }
        if ($booking['status'] !== 'Confirmed') {
            return ['ok' => false, 'message' => "Only confirmed bookings can be marked as No-Show."];
        }
        if (!$booking['grace_over']) {
            return ['ok' => false, 'message' => "The " . self::GRACE_MINUTES . "-minute grace period has not ended yet."];
        }

        return $this->changeStatus(
            $bookingId, 'Confirmed', 'No-Show',
            "Booking marked as No-Show."
        );
    }

    // Change the status only if the booking is currently in the expected status
    private function changeStatus(int $bookingId, string $expectedStatus, string $newStatus, string $okMessage): array
    {
        $stmt = $this->pdo->prepare("SELECT status FROM booking WHERE booking_id = ?");
        $stmt->execute([$bookingId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            return ['ok' => false, 'message' => "Booking not found."];
        }
        if ($current !== $expectedStatus) {
            return ['ok' => false, 'message' => "This booking is already $current. Action not allowed."];
        }

        try {
            $update = $this->pdo->prepare(
                "UPDATE booking SET status = ? WHERE booking_id = ? AND status = ?"
            );
            $update->execute([$newStatus, $bookingId, $expectedStatus]);
        } catch (PDOException $e) {
            // Cause: the unique index on (machine_id, time_slot, status) in the booking table
            return ['ok' => false, 'message' => "The database rejected the change: another booking with the same machine, time slot and status already exists."];
        }

        if ($update->rowCount() === 0) {
            return ['ok' => false, 'message' => "The booking was changed by someone else. Please refresh."];
        }
        return ['ok' => true, 'message' => $okMessage];
    }
}