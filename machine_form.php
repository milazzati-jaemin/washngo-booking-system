<?php
// UC-02: Add or edit a machine (FR-02)
// Without ?id=  -> add a new machine
// With ?id=     -> edit an existing machine
// TODO: add the Laundry Manager session check once Fatin's login is ready.

require 'db.php';

$id      = (int)($_GET['id'] ?? 0);
$error   = "";
$machine = ['machine_code' => '', 'machine_type' => 'Washer', 'price' => ''];

// If editing, load the machine from the database
if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM machine WHERE machine_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    if (!$found) {
        die("Machine not found.");
    }
    $machine = $found;
}

// When the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code  = trim($_POST['machine_code'] ?? '');
    $type  = $_POST['machine_type'] ?? '';
    $price = $_POST['price'] ?? '';

    $machine = ['machine_code' => $code, 'machine_type' => $type, 'price' => $price];

    // Validate the input
    if ($code === '' || strlen($code) > 20) {
        $error = "Machine code is required (maximum 20 characters).";
    } elseif (!in_array($type, ['Washer', 'Dryer'], true)) {
        $error = "Invalid machine type.";
    } elseif (!is_numeric($price) || $price < 0 || $price > 99.99) {
        $error = "Price must be between 0.00 and 99.99.";
    } else {
        $price = (float)$price;
        try {
            if ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE machine SET machine_code=?, machine_type=?, price=? WHERE machine_id=?"
                );
                $stmt->bind_param("ssdi", $code, $type, $price, $id);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO machine (machine_code, machine_type, price) VALUES (?, ?, ?)"
                );
                $stmt->bind_param("ssd", $code, $type, $price);
            }
            $stmt->execute();
            header("Location: machines.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = "Machine code already exists. Please use a different code.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $id > 0 ? "Edit" : "Add" ?> Machine - WashNGo</title>
</head>
<body>
  <h1><?= $id > 0 ? "Edit Machine" : "Add Machine" ?></h1>

  <?php if ($error !== ""): ?>
    <p><strong><?= htmlspecialchars($error) ?></strong></p>
  <?php endif; ?>

  <form method="post">
    <p>
      <label>Machine Code<br>
        <input type="text" name="machine_code" maxlength="20"
               value="<?= htmlspecialchars($machine['machine_code']) ?>" required>
      </label>
    </p>
    <p>
      <label>Type<br>
        <select name="machine_type">
          <option value="Washer" <?= $machine['machine_type'] === 'Washer' ? 'selected' : '' ?>>Washer</option>
          <option value="Dryer" <?= $machine['machine_type'] === 'Dryer' ? 'selected' : '' ?>>Dryer</option>
        </select>
      </label>
    </p>
    <p>
      <label>Price per slot (RM)<br>
        <input type="number" name="price" step="0.01" min="0" max="99.99"
               value="<?= htmlspecialchars((string)$machine['price']) ?>" required>
      </label>
    </p>
    <p>
      <button type="submit">Save</button>
      <a href="machines.php">Cancel</a>
    </p>
  </form>
</body>
</html>