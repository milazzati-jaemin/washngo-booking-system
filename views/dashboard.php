<?php
require __DIR__ . '/../includes/machines.php';
// if (empty($_SESSION['user'])) { header('Location: login.php'); exit; } // aktifkan bila login siap

$time     = validTime($_GET['time'] ?? null);
$machines = machinesAt($time);
$labels   = ['available' => 'Available', 'occupied' => 'Occupied', 'unavailable' => 'Unavailable'];

function grid(array $machines, string $prefix, string $time, array $labels): void
{
    echo '<div class="machine-grid">';
    foreach ($machines as $m) {
        if ($m['id'][0] !== $prefix) continue;
        $s = $m['status'];
        $inner = machineIcon($m['id']) . '<strong class="machine-label">' . e($m['id']) . '</strong><span class="sr-only">' . $labels[$s] . '</span>';
        if ($s === 'available') {
            $href = 'bookingSlot.php?machine=' . urlencode($m['id']) . '&time=' . urlencode($time);
            echo '<a class="machine is-available" href="' . $href . '" aria-label="' . e($m['id'] . ' ' . $labels[$s]) . '">' . $inner . '</a>';
        } else {
            echo '<button type="button" class="machine is-' . $s . '" data-unavailable="' . $labels[$s] . '" aria-label="' . e($m['id'] . ' ' . $labels[$s]) . '" aria-disabled="true">' . $inner . '</button>';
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
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body" data-page="dashboard">
    <main class="dashboard-page">
        <a class="dashboard-back" href="login.php" aria-label="Back">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 12H4m0 0 7-7m-7 7 7 7" />
            </svg>
        </a>
        <h1 class="dashboard-title">Time Selection</h1>

        <form method="get" class="dashboard-time-form" id="timeForm">
            <label for="time" class="sr-only">Time selection</label>
            <select name="time" id="time" class="dashboard-time-select">
                <?php foreach (timeSlots() as $t): ?>
                    <option value="<?= $t ?>" <?= $t === $time ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <section class="machine-section machine-section-dryer">
            <h2>DRYER</h2>
            <?php grid($machines, 'D', $time, $labels); ?>
        </section>

        <section class="machine-section machine-section-washer">
            <h2>WASHER</h2>
            <?php grid($machines, 'W', $time, $labels); ?>
        </section>
    </main>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="../assets/js/booking.js"></script>
</body>

</html>