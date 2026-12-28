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

// Simpan tempahan. Pulang ['ok'=>true,'ref'=>'#10001'] atau ['ok'=>false,'error'=>'...']
// TODO : ganti dengan INSERT ke jadual tempahan sebenar
function createBooking(string $machine, string $time, float $price, string $receipt): array
{
    if (machinesAt($time)[$machine]['status'] !== 'available') {
        return ['ok' => false, 'error' => 'Mesin ini baru sahaja ditempah orang lain. Sila pilih mesin lain.'];
    }
    $ref = '#' . (10001 + count($_SESSION['bookings'] ?? []));
    $_SESSION['bookings'][] = [
        'ref' => $ref,
        'machine' => $machine,
        'time' => $time,
        'price' => $price,
        'receipt' => $receipt,
        'status' => 'pending',
    ];
    return ['ok' => true, 'ref' => $ref];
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
    return '<svg viewBox="0 0 80 96" class="machine-icon-svg" aria-hidden="true">'
        . '<rect class="machine-shell" x="7" y="3" width="66" height="88" rx="5" stroke="var(--black)" stroke-width="3"/>'
        . '<path d="M8 27h64" fill="none" stroke="var(--black)" stroke-width="3"/>'
        . '<rect x="10" y="10" width="21" height="9" rx="1" fill="none" stroke="var(--black)" stroke-width="3"/>'
        . '<circle cx="42" cy="14.5" r="3" fill="var(--black)"/><circle cx="53" cy="14.5" r="3" fill="var(--black)"/>'
        . '<path d="M63 14.5h3m4 0h3" stroke="var(--black)" stroke-width="3" stroke-linecap="round"/>'
        . '<circle cx="40" cy="58" r="20" fill="none" stroke="var(--black)" stroke-width="3"/>'
        . '<circle cx="40" cy="58" r="15.5" fill="none" stroke="var(--black)" stroke-width="2"/>'
        . '<path d="M25 62c5-3 10-4 15-1s10 4 15 1" fill="none" stroke="var(--black)" stroke-width="3" stroke-linecap="round"/>'
        . '<path d="M9 88v4h8v-4m46 0v4h8v-4" fill="none" stroke="var(--black)" stroke-width="3" stroke-linejoin="round"/>'
        . '</svg>';
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
