<?php
// ReportService: usage and revenue summary, report record and PDF export.
// FR-05, BR-09, UC-04 (SDD Section 2.3, Module 4.0).
//
// Uses PDO prepared statements (SDD Section 2.1) and TCPDF (SDD Section 2.2).


class ReportService
{
    // Examples taken from the REPORT table in the data dictionary (SDD 3.2)
    public const REPORT_TYPES = ['Weekly Sales', 'Monthly Usage Performance'];

    private const REVENUE_STATUSES = ['Confirmed', 'Completed', 'No-Show'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Count bookings and revenue per machine for a date range.
    // Returns the summary array, or ['error' => '...'] when the input is invalid.
    public function buildSummary(string $startDate, string $endDate): array
    {
        if (!$this->isValidDate($startDate) || !$this->isValidDate($endDate)) {
            return ['error' => "Please choose a valid start date and end date."];
        }
        if ($endDate < $startDate) {
            return ['error' => "The end date cannot be earlier than the start date."];
        }

        // The status list comes from the constant above, so it is safe to place in the query
        $paid = "'" . implode("','", self::REVENUE_STATUSES) . "'";

        $sql = "SELECT m.machine_code, m.machine_type,
                       COUNT(b.booking_id) AS total_bookings,
                       COALESCE(SUM(b.status = 'Completed'), 0) AS completed,
                       COALESCE(SUM(b.status = 'Cancelled'), 0) AS cancelled,
                       COALESCE(SUM(b.status = 'No-Show'), 0)   AS no_show,
                       COALESCE(SUM(CASE WHEN b.status IN ($paid) THEN b.amount ELSE 0 END), 0) AS revenue
                FROM machine m
                LEFT JOIN booking b
                       ON b.machine_id = m.machine_id
                      AND DATE(b.start_time) BETWEEN ? AND ?
                GROUP BY m.machine_id, m.machine_code, m.machine_type
                ORDER BY m.machine_code";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$startDate, $endDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalBookings = 0;
        $totalRevenue  = 0.0;
        foreach ($rows as $row) {
            $totalBookings += (int)$row['total_bookings'];
            $totalRevenue  += (float)$row['revenue'];
        }

        return [
            'start'          => $startDate,
            'end'            => $endDate,
            'rows'           => $rows,
            'total_bookings' => $totalBookings,
            'total_revenue'  => $totalRevenue,
        ];
    }

    // Save a record in the report table. Returns the new report_id.
    public function saveReport(int $managerId, string $reportType, array $summary): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO report (user_id, report_type, start_date, end_date, total_bookings, total_revenue)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $managerId,
            $reportType,
            $summary['start'],
            $summary['end'],
            $summary['total_bookings'],
            $summary['total_revenue'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // Create the PDF with TCPDF and send it to the browser as a download.
    public function generatePdf(array $summary, string $reportType): void
    {
        // Loaded here so the preview still works when the library is not installed yet.
        $library = __DIR__ . '/../libs/tcpdf/tcpdf.php';
        if (!file_exists($library)) {
            throw new RuntimeException("TCPDF library not found at libs/tcpdf/tcpdf.php");
        }
        require_once $library;

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('WashNGo');
        $pdf->SetTitle('WashNGo Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        // Title
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'WashNGo Report', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 7, $reportType . ': ' . $summary['start'] . ' to ' . $summary['end'], 0, 1, 'C');
        $pdf->Ln(4);

        // Table header (total width 180 mm)
        $widths  = [28, 24, 24, 26, 24, 24, 30];
        $headers = ['Machine', 'Type', 'Bookings', 'Completed', 'Cancelled', 'No-Show', 'Revenue (RM)'];
        $pdf->SetFont('helvetica', 'B', 10);
        foreach ($headers as $i => $text) {
            $pdf->Cell($widths[$i], 8, $text, 1, 0, 'C');
        }
        $pdf->Ln();

        // Table rows
        $pdf->SetFont('helvetica', '', 10);
        foreach ($summary['rows'] as $row) {
            $cells = [
                $row['machine_code'],
                $row['machine_type'],
                $row['total_bookings'],
                $row['completed'],
                $row['cancelled'],
                $row['no_show'],
                number_format((float)$row['revenue'], 2),
            ];
            foreach ($cells as $i => $text) {
                $pdf->Cell($widths[$i], 7, (string)$text, 1, 0, 'C');
            }
            $pdf->Ln();
        }

        // Totals
        $pdf->Ln(3);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 7, 'Total bookings: ' . $summary['total_bookings'], 0, 1);
        $pdf->Cell(0, 7, 'Total revenue: RM' . number_format($summary['total_revenue'], 2), 0, 1);

        $pdf->Output('WashNGo_Report_' . $summary['start'] . '_to_' . $summary['end'] . '.pdf', 'D');
    }

    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}