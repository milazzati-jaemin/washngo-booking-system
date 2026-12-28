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
        $error = 'Receipt must be upload in JPG, PNG or PDF format and it should not be more than 2MB.';
    } else {
        $name = 'rcpt_' . $id . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (move_uploaded_file($f['tmp_name'], __DIR__ . '/../../uploads/receipts/' . $name)) {
            $_SESSION['bookings'][] = [
                'ref' => '#' . (10000 + count($_SESSION['bookings'] ?? []) + 1),
                'machine' => $id,
                'time' => $time,
                'price' => $price,
                'receipt' => $name,
                'status' => 'pending',
            ];
            header('Location: bookingSlot.php?machine=' . urlencode($id) . '&time=' . urlencode($time) . '&done=1');
            exit;
        }
        $error = 'Upload Failed. Try Again.';
    }
}
if ($done) {
    $last = end($_SESSION['bookings']) ?: ['ref' => '-'];
}
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WashNGo - Booking <?= e($id) ?></title>
    <link rel="stylesheet" href="../../assets/css/app.css">
</head>

<body data-page="booking">
    <main class="screen">
        <header class="topbar"><a class="back" href="<?= $back ?>" aria-label="Kembali">&larr;</a></header>

        <?php if ($done): ?>
            <section class="card center">
                <h1 class="title">Booking submitted</h1>
                <p>Booking <?= e($last['ref']) ?> for <?= e($id) ?> at <?= e($time) ?> waiting manager's approval.</p>
                <a class="btn btn-primary" href="<?= $back ?>">back to machine list</a>
            </section>
        <?php else: ?>
            <section class="card center">
                <div class="hero-machine"><?= machineIcon($id) ?></div>
                <h1 class="title"><?= e($id) ?></h1>
                <p class="status-line"><?= e($m['type']) ?> &middot; Available</p>
            </section>

            <form method="post" enctype="multipart/form-data" id="bookingForm" novalidate>
                <input type="hidden" name="machine" value="<?= e($id) ?>">
                <input type="hidden" name="time" value="<?= e($time) ?>">

                <section class="card summary">
                    <h2 class="section">Booking Summary</h2>
                    <div class="summary-row">
                        <dl>
                            <dt>Machine</dt>
                            <dd><?= e($id) ?> (<?= e($m['type']) ?>)</dd>
                            <dt>Time</dt>
                            <dd><?= e($time) ?></dd>
                            <dt>Price</dt>
                            <dd>RM <?= number_format($price, 2) ?></dd>
                        </dl>
                        <div class="qr">
                            <img src="../../assets/img/qr.png" alt="Payment code QR" onerror="this.replaceWith(Object.assign(document.createElement('span'),{textContent:'Letak qr.png di assets/img'}))">
                        </div>
                    </div>

                    <input type="file" name="receipt" id="receipt" accept=".jpg,.jpeg,.png,.pdf" hidden>
                    <button type="button" class="btn btn-outline" id="uploadBtn">Upload Receipt</button>
                    <p class="file-name" id="fileName">No receipt has been selected</p>
                    <p class="error" id="error" role="alert"><?= e($error) ?></p>
                </section>

                <div class="actions">
                    <a class="btn btn-outline" href="<?= $back ?>" id="cancelBtn">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="confirmBtn">Confirm Booking</button>
                </div>
            </form>
        <?php endif; ?>
    </main>
    <script src="../../assets/js/booking.js"></script>
</body>

</html>