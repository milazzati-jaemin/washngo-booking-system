<?php
// Data mesin sementara (tukar kepada query database bila backend siap)
if (session_status() === PHP_SESSION_NONE) session_start();

const PRICES = ['W' => 5.50, 'D' => 5.00]; // W = Washer, D = Dryer (ubah ikut harga sebenar)

function baseMachines(): array
{
    // a = available, o = occupied, u = unavailable
    $dryer  = ['a' => [2, 4, 6, 8, 9], 'o' => [1], 'u' => [3, 5, 7]];
    $washer = ['a' => [1, 2, 3, 8, 9], 'o' => [7], 'u' => [4, 5, 6]];
    $out = [];
    foreach (['D' => $dryer, 'W' => $washer] as $p => $set) {
        for ($i = 1; $i <= 9; $i++) {
            $id = sprintf('%s%02d', $p, $i);
            $s = in_array($i, $set['o']) ? 'occupied' : (in_array($i, $set['u']) ? 'unavailable' : 'available');
            $out[$id] = ['id' => $id, 'type' => $p === 'W' ? 'Washing' : 'Drying', 'status' => $s];
        }
    }
    return $out;
}

// Status mesin untuk slot masa tertentu (tempahan pelajar dalam session dikira "occupied")
function machinesAt(string $time): array
{
    $m = baseMachines();
    foreach ($_SESSION['bookings'] ?? [] as $b) {
        if ($b['time'] === $time && isset($m[$b['machine']]) && $m[$b['machine']]['status'] === 'available') {
            $m[$b['machine']]['status'] = 'occupied';
        }
    }
    return $m;
}

function timeSlots(): array
{
    $slots = [];
    for ($h = 8; $h <= 21; $h++) {
        $slots[] = sprintf('%02d:00', $h);
        $slots[] = sprintf('%02d:30', $h);
    }
    return $slots;
}

function validTime(?string $t): string
{
    $slots = timeSlots();
    if ($t && in_array($t, $slots, true)) return $t;
    $now = date('H:i');
    foreach ($slots as $s) if ($s >= $now) return $s;
    return $slots[0];
}

function machineIcon(string $id): string
{
    $dryer = $id[0] === 'D';
    return '<svg viewBox="0 0 40 40" class="mi" aria-hidden="true"><rect x="7" y="4" width="26" height="32" rx="3" fill="none" stroke="currentColor" stroke-width="2.4"/>'
        . '<circle cx="20" cy="23" r="8" fill="none" stroke="currentColor" stroke-width="2.4"/>'
        . ($dryer ? '<path d="M16 23c2-3 6 3 8 0" fill="none" stroke="currentColor" stroke-width="2"/>' : '<path d="M14 23h12" stroke="currentColor" stroke-width="2"/>')
        . '<circle cx="13" cy="9" r="1.4" fill="currentColor"/><circle cx="18" cy="9" r="1.4" fill="currentColor"/></svg>';
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
