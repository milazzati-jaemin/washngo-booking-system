<?php
// UC-02: Manage Machine Inventory & Status (FR-02, FR-04, BR-01, BR-03)
// TODO: once Fatin finishes the login, add a session check here
//       so that only the Laundry Manager can open this page.

require 'db.php';

$msg = "";

// Handle the BLOCK, UNBLOCK and Delete buttons
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['machine_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'block') {
            $reason = trim($_POST['reason'] ?? '');
            if ($reason === '') {
                $msg = "Please enter a reason before blocking.";
            } else {
                $stmt = $conn->prepare(
                    "UPDATE machine SET status='Under Maintenance', reason=? WHERE machine_id=?"
                );
                $stmt->bind_param("si", $reason, $id);
                $stmt->execute();
                $msg = "Machine marked as Under Maintenance.";
            }
        } elseif ($action === 'unblock') {
            $stmt = $conn->prepare(
                "UPDATE machine SET status='Available', reason=NULL WHERE machine_id=?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $msg = "Machine is available again.";
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM machine WHERE machine_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $msg = "Machine deleted.";
        }
    } catch (mysqli_sql_exception $e) {
        $msg = "Action failed. The machine may already have bookings.";
    }
}

// Load all machines to display in the table
$result = $conn->query("SELECT * FROM machine ORDER BY machine_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Machines - WashNGo</title>
</head>
<body>
  <h1>Manage Machines</h1>

  <?php if ($msg !== ""): ?>
    <p><strong><?= htmlspecialchars($msg) ?></strong></p>
  <?php endif; ?>

  <p><a href="machine_form.php">+ Add Machine</a></p>

  <table border="1" cellpadding="6">
    <tr>
      <th>Code</th>
      <th>Type</th>
      <th>Status</th>
      <th>Price (RM)</th>
      <th>Reason</th>
      <th>Actions</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['machine_code']) ?></td>
      <td><?= htmlspecialchars($row['machine_type']) ?></td>
      <td><?= htmlspecialchars($row['status']) ?></td>
      <td><?= number_format($row['price'], 2) ?></td>
      <td><?= htmlspecialchars($row['reason'] ?? '') ?></td>
      <td>
        <?php if ($row['status'] === 'Under Maintenance'): ?>
          <form method="post" style="display:inline">
            <input type="hidden" name="machine_id" value="<?= (int)$row['machine_id'] ?>">
            <button type="submit" name="action" value="unblock">UNBLOCK</button>
          </form>
        <?php else: ?>
          <form method="post" style="display:inline">
            <input type="hidden" name="machine_id" value="<?= (int)$row['machine_id'] ?>">
            <input type="text" name="reason" placeholder="Reason" maxlength="500">
            <button type="submit" name="action" value="block">BLOCK</button>
          </form>
        <?php endif; ?>

        <a href="machine_form.php?id=<?= (int)$row['machine_id'] ?>">Edit</a>

        <form method="post" style="display:inline"
              onsubmit="return confirm('Delete this machine?');">
          <input type="hidden" name="machine_id" value="<?= (int)$row['machine_id'] ?>">
          <button type="submit" name="action" value="delete">Delete</button>
        </form>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</body>
</html>