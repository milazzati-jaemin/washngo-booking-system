<?php
// Manager dashboard view (UI-04, UI-05). Only displays data; the logic is in the controllers.

require_once __DIR__ . '/../../controllers/machineControl.php';
require_once __DIR__ . '/../../controllers/reportControl.php';

// Project folder address (for receipts and logout). Works when this page is opened
// directly (views/manager/dashboard.php) and through Fatin's router (public/index.php).
$viaRouter = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
$basePath  = $viaRouter
    ? dirname($_SERVER['SCRIPT_NAME'], 2)
    : dirname($_SERVER['SCRIPT_NAME'], 3);
$logoutUrl = $viaRouter
    ? $_SERVER['SCRIPT_NAME'] . '?page=logout'
    : $basePath . '/logout.php';

// Hidden CSRF token field, added to every POST form
$csrfField = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';

// Values for the machine form: the machine being edited, or empty values for a new machine
$form = $editMachine ?? [
    'machine_id'   => 0,
    'machine_code' => '',
    'machine_type' => 'Washer',
    'price'        => '',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manager Dashboard - WashNGo</title>
</head>
<body>
  <h1>Manager Dashboard</h1>
  <p><a href="<?= htmlspecialchars($logoutUrl) ?>">Logout</a></p>

  <?php if ($msg !== ""): ?>
    <p><strong><?= htmlspecialchars($msg) ?></strong></p>
  <?php endif; ?>

  <!-- ================= MACHINES ================= -->
  <h2>Machines</h2>
  <table border="1" cellpadding="6">
    <tr>
      <th>Code</th>
      <th>Type</th>
      <th>Status</th>
      <th>Price (RM)</th>
      <th>Reason</th>
      <th>Actions</th>
    </tr>

    <?php foreach ($machines as $row): ?>
    <tr>
      <td><?= htmlspecialchars($row['machine_code']) ?></td>
      <td><?= htmlspecialchars($row['machine_type']) ?></td>
      <td><?= htmlspecialchars($row['status']) ?></td>
      <td><?= number_format((float)$row['price'], 2) ?></td>
      <td><?= htmlspecialchars($row['reason'] ?? '') ?></td>
      <td>
        <?php if ($row['status'] === 'Under Maintenance'): ?>
          <form method="post" style="display:inline">
            <?= $csrfField ?>
            <input type="hidden" name="machine_id" value="<?= (int)$row['machine_id'] ?>">
            <button type="submit" name="action" value="unblock">UNBLOCK</button>
          </form>
        <?php else: ?>
          <form method="post" style="display:inline">
            <?= $csrfField ?>
            <input type="hidden" name="machine_id" value="<?= (int)$row['machine_id'] ?>">
            <input type="text" name="reason" placeholder="Reason" maxlength="500">
            <button type="submit" name="action" value="block">BLOCK</button>
          </form>
        <?php endif; ?>

        <a href="<?= htmlspecialchars(dashboardUrl(['edit' => (int)$row['machine_id']])) ?>">Edit</a>

        <form method="post" style="display:inline"
              onsubmit="return confirm('Delete this machine?');">
          <?= $csrfField ?>
          <input type="hidden" name="machine_id" value="<?= (int)$row['machine_id'] ?>">
          <button type="submit" name="action" value="delete">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>

  <h3><?= (int)$form['machine_id'] > 0 ? "Edit Machine" : "Add Machine" ?></h3>

  <?php if ($error !== ""): ?>
    <p><strong><?= htmlspecialchars($error) ?></strong></p>
  <?php endif; ?>

  <form method="post">
    <?= $csrfField ?>
    <input type="hidden" name="machine_id" value="<?= (int)$form['machine_id'] ?>">
    <p>
      <label>Machine Code<br>
        <input type="text" name="machine_code" maxlength="20"
               value="<?= htmlspecialchars($form['machine_code']) ?>" required>
      </label>
    </p>
    <p>
      <label>Type<br>
        <select name="machine_type">
          <option value="Washer" <?= $form['machine_type'] === 'Washer' ? 'selected' : '' ?>>Washer</option>
          <option value="Dryer" <?= $form['machine_type'] === 'Dryer' ? 'selected' : '' ?>>Dryer</option>
        </select>
      </label>
    </p>
    <p>
      <label>Price per slot (RM)<br>
        <input type="number" name="price" step="0.01" min="0" max="99.99"
               value="<?= htmlspecialchars((string)$form['price']) ?>" required>
      </label>
    </p>
    <p>
      <button type="submit" name="action" value="save">Save</button>
      <a href="<?= htmlspecialchars(dashboardUrl()) ?>">Cancel</a>
    </p>
  </form>

  <hr>

  <!-- ================= PENDING RECEIPTS ================= -->
  <h2>Pending Receipts</h2>

  <?php if ($verifyMsg !== ""): ?>
    <p><strong><?= htmlspecialchars($verifyMsg) ?></strong></p>
  <?php endif; ?>

  <?php if (empty($pendingReceipts)): ?>
    <p>No receipts waiting for approval.</p>
  <?php else: ?>
  <table border="1" cellpadding="6">
    <tr>
      <th>Booking</th>
      <th>Student</th>
      <th>Machine</th>
      <th>Slot</th>
      <th>Start</th>
      <th>Amount (RM)</th>
      <th>Receipt</th>
      <th>Action</th>
    </tr>
    <?php foreach ($pendingReceipts as $r): ?>
    <tr>
      <td>#<?= (int)$r['booking_id'] ?></td>
      <td><?= htmlspecialchars($r['username']) ?> (<?= htmlspecialchars($r['code']) ?>)</td>
      <td><?= htmlspecialchars($r['machine_code']) ?> (<?= htmlspecialchars($r['machine_type']) ?>)</td>
      <td><?= htmlspecialchars($r['time_slot']) ?></td>
      <td><?= htmlspecialchars($r['start_time']) ?></td>
      <td><?= number_format((float)$r['amount'], 2) ?></td>
      <td><a href="<?= htmlspecialchars($basePath . '/' . ltrim($r['receipt_file'], '/')) ?>" target="_blank">View receipt</a></td>
      <td>
        <form method="post" style="display:inline">
          <?= $csrfField ?>
          <input type="hidden" name="booking_id" value="<?= (int)$r['booking_id'] ?>">
          <button type="submit" name="action" value="approve">APPROVE</button>
          <button type="submit" name="action" value="reject"
                  onclick="return confirm('Reject this receipt and cancel the booking?');">REJECT</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <!-- ================= CONFIRMED SESSIONS ================= -->
  <h2>Confirmed Sessions</h2>

  <?php if (empty($confirmedBookings)): ?>
    <p>No confirmed bookings.</p>
  <?php else: ?>
  <table border="1" cellpadding="6">
    <tr>
      <th>Booking</th>
      <th>Student</th>
      <th>Machine</th>
      <th>Slot</th>
      <th>Start</th>
      <th>Action</th>
    </tr>
    <?php foreach ($confirmedBookings as $c): ?>
    <tr>
      <td>#<?= (int)$c['booking_id'] ?></td>
      <td><?= htmlspecialchars($c['username']) ?></td>
      <td><?= htmlspecialchars($c['machine_code']) ?></td>
      <td><?= htmlspecialchars($c['time_slot']) ?></td>
      <td><?= htmlspecialchars($c['start_time']) ?></td>
      <td>
        <form method="post" style="display:inline">
          <?= $csrfField ?>
          <input type="hidden" name="booking_id" value="<?= (int)$c['booking_id'] ?>">
          <button type="submit" name="action" value="complete">COMPLETED</button>
          <button type="submit" name="action" value="noshow"
                  <?= $c['grace_over'] ? '' : 'disabled title="Available after the 5-minute grace period"' ?>>NO-SHOW</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <hr>

  <!-- ================= GENERATE REPORT ================= -->
  <h2>Generate Report</h2>

  <?php if ($reportError !== ""): ?>
    <p><strong><?= htmlspecialchars($reportError) ?></strong></p>
  <?php endif; ?>

  <form method="post">
    <?= $csrfField ?>
    <p>
      <label>Report Type<br>
        <select name="report_type">
          <?php foreach (ReportService::REPORT_TYPES as $type): ?>
            <option value="<?= htmlspecialchars($type) ?>"
              <?= $reportForm['report_type'] === $type ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </p>
    <p>
      <label>Start Date<br>
        <input type="date" name="start_date" value="<?= htmlspecialchars($reportForm['start_date']) ?>" required>
      </label>
    </p>
    <p>
      <label>End Date<br>
        <input type="date" name="end_date" value="<?= htmlspecialchars($reportForm['end_date']) ?>" required>
      </label>
    </p>
    <p>
      <button type="submit" name="action" value="preview">Preview</button>
      <button type="submit" name="action" value="download">Download PDF</button>
    </p>
  </form>

  <?php if ($reportSummary !== null): ?>
    <h3>Preview: <?= htmlspecialchars($reportSummary['start']) ?> to <?= htmlspecialchars($reportSummary['end']) ?></h3>
    <table border="1" cellpadding="6">
      <tr>
        <th>Machine</th>
        <th>Type</th>
        <th>Bookings</th>
        <th>Completed</th>
        <th>Cancelled</th>
        <th>No-Show</th>
        <th>Revenue (RM)</th>
      </tr>
      <?php foreach ($reportSummary['rows'] as $row): ?>
      <tr>
        <td><?= htmlspecialchars($row['machine_code']) ?></td>
        <td><?= htmlspecialchars($row['machine_type']) ?></td>
        <td><?= (int)$row['total_bookings'] ?></td>
        <td><?= (int)$row['completed'] ?></td>
        <td><?= (int)$row['cancelled'] ?></td>
        <td><?= (int)$row['no_show'] ?></td>
        <td><?= number_format((float)$row['revenue'], 2) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <p><strong>Total bookings: <?= (int)$reportSummary['total_bookings'] ?></strong></p>
    <p><strong>Total revenue: RM<?= number_format($reportSummary['total_revenue'], 2) ?></strong></p>
  <?php endif; ?>
</body>
</html>