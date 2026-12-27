<?php
// Report controller: Module 4.0 (UC-04, FR-04, FR-05).
// Handles receipt verification, session status updates and report generation.
//
// Included by views/manager/dashboard.php. It prepares these variables for the view:
//   $pendingReceipts    receipts waiting for approval
//   $confirmedBookings  confirmed bookings (Completed / No-Show buttons)
//   $verifyMsg          message after approve, reject, complete or no-show
//   $reportError        error message for the report form
//   $reportSummary      report preview data (or null)
//   $reportForm         values to keep in the report form

// Izzah's connection file. It creates the PDO object $pdo.
require_once __DIR__ . '/../config/database.php';
/** @var PDO $pdo */
require_once __DIR__ . '/../services/paymentVerifyService.php';
require_once __DIR__ . '/../services/reportService.php';

// Fatin's login check (BR-01): only the Laundry Manager can use this page.
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
AuthMiddleware::requireRole('Laundry Manager');

// Fatin's CSRF check (config/csrf.php): every POST form must send csrf_token.
require_once __DIR__ . '/../config/csrf.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid form token. Please refresh the page.');
}

$verifyMsg     = "";
$reportError   = "";
$reportSummary = null;
$reportForm    = [
    'report_type' => ReportService::REPORT_TYPES[0],
    'start_date'  => '',
    'end_date'    => '',
];

$verifyService = new PaymentVerifyService($pdo);
$reportService = new ReportService($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Receipt verification and session status buttons
    if (in_array($action, ['approve', 'reject', 'complete', 'noshow'], true)) {
        $bookingId = (int)($_POST['booking_id'] ?? 0);

        if ($action === 'approve') {
            $result = $verifyService->approve($bookingId);
        } elseif ($action === 'reject') {
            $result = $verifyService->reject($bookingId);
        } elseif ($action === 'complete') {
            $result = $verifyService->markCompleted($bookingId);
        } else {
            $result = $verifyService->markNoShow($bookingId);
        }
        $verifyMsg = $result['message'];
    }

    // Report form: preview or download
    if (in_array($action, ['preview', 'download'], true)) {
        $reportForm = [
            'report_type' => $_POST['report_type'] ?? '',
            'start_date'  => $_POST['start_date'] ?? '',
            'end_date'    => $_POST['end_date'] ?? '',
        ];

        if (!in_array($reportForm['report_type'], ReportService::REPORT_TYPES, true)) {
            $reportError = "Invalid report type.";
        } else {
            $summary = $reportService->buildSummary($reportForm['start_date'], $reportForm['end_date']);

            if (isset($summary['error'])) {
                $reportError = $summary['error'];
            } else {
                $reportSummary = $summary;

                if ($action === 'download') {
                    try {
                        // Fatin's login stores the manager id in $_SESSION['user_id']
                        $managerId = (int)$_SESSION['user_id'];
                        $reportService->saveReport($managerId, $reportForm['report_type'], $summary);
                        $reportService->generatePdf($summary, $reportForm['report_type']);
                        exit; // the PDF was sent to the browser
                    } catch (PDOException $e) {
                        $reportError = "Could not save the report record. Please try again.";
                    } catch (RuntimeException $e) {
                        $reportError = $e->getMessage();
                    }
                }
            }
        }
    }
}

// Data for the tables (loaded after any status change above)
$pendingReceipts   = $verifyService->getPendingReceipts();
$confirmedBookings = $verifyService->getConfirmedBookings();