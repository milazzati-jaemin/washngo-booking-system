<?php
require __DIR__ . '/../../includes/machines.php';
// if (empty($_SESSION['user'])) { header('Location: login.php'); exit; } // aktifkan bila login siap

$time     = validTime($_GET['time'] ?? null);
$machines = machinesAt($time);
$labels   = ['available' => 'Available', 'occupied' => 'Occupied', 'unavailable' => 'Unavailable'];

function grid(array $machines, string $prefix, string $time, array $labels): void
{
    echo '<div class="grid">';
    foreach ($machines as $m) {
        if ($m['id'][0] !== $prefix) continue;
        $s = $m['status'];
        $inner = machineIcon($m['id']) . '<strong>' . e($m['id']) . '</strong><span>' . $labels[$s] . '</span>';
        if ($s === 'available') {
            $href = 'bookingSlot.php?machine=' . urlencode($m['id']) . '&time=' . urlencode($time);
            echo '<a class="machine is-available" href="' . $href . '">' . $inner . '</a>';
        } else {
            echo '<button type="button" class="machine is-' . $s . '" data-unavailable="' . $labels[$s] . '" aria-disabled="true">' . $inner . '</button>';
        }
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WashNGo - Select Machine</title>
    <link rel="stylesheet" href="../../assets/css/app.css">
</head>

<body data-page="dashboard">
    <main class="screen">
        <header class="topbar">
            <a class="back" href="login.php" aria-label="Kembali">&larr;</a>
            <h1 class="title">Machine selection</h1>
        </header>

        <form method="get" class="time-form" id="timeForm">
            <label for="time" class="sr-only">Time selection</label>
            <select name="time" id="time" class="time-select">
                <?php foreach (timeSlots() as $t): ?>
                    <option value="<?= $t ?>" <?= $t === $time ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <ul class="legend">
            <li><i class="dot available"></i>Available</li>
            <li><i class="dot occupied"></i>Occupied</li>
            <li><i class="dot unavailable"></i>Unavailable</li>
        </ul>

        <h2 class="section">Dryer</h2>
        <?php grid($machines, 'D', $time, $labels); ?>

        <h2 class="section">Washer</h2>
        <?php grid($machines, 'W', $time, $labels); ?>
    </main>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../../assets/js/booking.js"></script>
</body>

</html>