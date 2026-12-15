<?php
// TEMPORARY: for testing on your own laptop only.
// Replace this file once Izzah finishes the group's database connection file.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli("localhost", "root", "", "washngo_db");
$conn->set_charset("utf8mb4");