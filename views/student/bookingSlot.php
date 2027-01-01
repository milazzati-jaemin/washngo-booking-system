<?php
require __DIR__ . '/../includes/machines.php';

$id   = strtoupper($_REQUEST['machine'] ?? '');
$time = validTime($_REQUEST['time'] ?? null);
$all  = machinesAt($time);
$back = 'dashboard.php?time=' . urlencode($time);

if (!isset($all[$id])) {
    header('Location: ' . $back);
    exit;
}
$m     = $all[$id];
$price = PRICES[$id[0]];
$error = '';
$done  = isset($_GET['done']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_FILES['receipt'] ?? null;
    $ext = $f ? strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) : '';
    if ($m['status'] !== 'available') {
        $error = 'Machine has been booked by other user. Please choose a different machine.';
    } elseif (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload receipt beforehand.';
    } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true) || $f['size'] > 2 * 1024 * 1024) {
        $error = 'Receipt must be in JPG, PNG or PDF format and not more than 2MB.';
    } else {
        $name = 'rcpt_' . $id . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest = __DIR__ . '/../../uploads/receipts/' . $name;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $r = createBooking($id, $time, $price, $name);
            if ($r['ok']) {
                header('Location: bookingSlot.php?machine=' . urlencode($id) . '&time=' . urlencode($time) . '&done=1&ref=' . urlencode($r['ref']));
                exit;
            }
            @unlink($dest);
            $error = $r['error'];
        } else {
            $error = 'Upload Failed. Try Again.';
        }
    }
}
if ($done) {
    $last = ['ref' => $_GET['ref'] ?? '-'];
}
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WashNGo - Booking <?= e($id) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="booking-body" data-page="booking">
    <main class="booking-page">
        <section class="booking-panel">
            <?php if ($done): ?>
                <div class="booking-success">
                    <h1>Booking submitted</h1>
                    <p>Booking <?= e($last['ref']) ?> for <?= e($id) ?> at <?= e($time) ?> waiting manager's approval.</p>
                    <a class="booking-button booking-confirm" href="<?= $back ?>">back to machine list</a>
                </div>
            <?php else: ?>
                <form method="post" enctype="multipart/form-data" id="bookingForm" class="booking-form" novalidate>
                    <input type="hidden" name="machine" value="<?= e($id) ?>">
                    <input type="hidden" name="time" value="<?= e($time) ?>">

                    <div class="booking-machine is-available">
                        <?= machineIcon($id) ?>
                        <h1 class="booking-machine-label"><?= e($id) ?></h1>
                    </div>
                    <p class="booking-status"><?= e($m['type']) ?> &middot; Available</p>

                    <section class="booking-summary">
                        <h2>Booking Summary</h2>
                        <div class="booking-summary-row machine-row">
                            <span>Machine</span>
                            <strong><?= e($id) ?> (<?= e($m['type']) ?>)</strong>
                        </div>
                        <div class="booking-summary-row time-row">
                            <span>Time</span>
                            <strong><?= e($time) ?></strong>
                        </div>
                        <div class="booking-summary-row price-row">
                            <span>Price</span>
                            <strong>RM <?= number_format($price, 2) ?></strong>
                        </div>

                        <div class="qr">
                            <img src="../../assets/img/qr.png" alt="Payment code QR" onerror="this.replaceWith(Object.assign(document.createElement('span'),{textContent:'Letak qr.png di assets/img'}))">
                        </div>
                        <input type="file" name="receipt" id="receipt" accept=".jpg,.jpeg,.png,.pdf" hidden>
                        <button type="button" class="booking-upload" id="uploadBtn"><span aria-hidden="true">*</span> Upload Receipt</button>
                        <p class="file-name" id="fileName">No receipt has been selected</p>
                        <p class="error" id="error" role="alert"><?= e($error) ?></p>
                    </section>

                    <div class="booking-actions">
                        <a class="booking-button booking-cancel" href="<?= $back ?>" id="cancelBtn">Cancel</a>
                        <button type="submit" class="booking-button booking-confirm" id="confirmBtn">Confirm Booking</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>
    <script src="../assets/js/booking.js"></script>
</body>

</html>