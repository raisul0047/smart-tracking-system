<?php
session_start();
include('db.php'); // Database connection

if (!isset($_SESSION['teacher'])) {
    header('Location: teacher_login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $assigned_class = $_POST['class'];
    $report_type = $_POST['report_type'] ?? 'daily';

    // CSV filename
    if ($report_type === 'daily') {
        $selected_date = $_POST['selected_date'] ?? date('Y-m-d');
        $filename = "Attendance_Report_{$assigned_class}_{$selected_date}.csv";

        // Fetch data for the selected date
        $stmt = $pdo->prepare("
            SELECT s.ID, c.name AS student_name, s.roll, s.section, 
                   COUNT(a.serial) AS total_classes,
                   SUM(a.status='present') AS total_present,
                   SUM(a.status='absent') AS total_absent,
                   SUM(a.status='late') AS total_late
            FROM students s
            LEFT JOIN class{$assigned_class} c ON s.ID = c.ID
            LEFT JOIN attendance a ON s.ID = a.ID AND a.date = :date
            WHERE s.class = :class
            GROUP BY s.ID
            ORDER BY s.section, s.roll
        ");
        $stmt->bindParam(':class', $assigned_class, PDO::PARAM_INT);
        $stmt->bindParam(':date', $selected_date);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($report_type === 'monthly') {
        $selected_month = $_POST['selected_month'] ?? date('Y-m');
        $filename = "Attendance_Report_{$assigned_class}_{$selected_month}.csv";

        $start_date = $selected_month . "-01";
        $end_date = date("Y-m-t", strtotime($start_date));

        // Fetch data for the selected month
        $stmt = $pdo->prepare("
            SELECT s.ID, c.name AS student_name, s.roll, s.section,
                   COUNT(a.serial) AS total_classes,
                   SUM(a.status='present') AS total_present,
                   SUM(a.status='absent') AS total_absent,
                   SUM(a.status='late') AS total_late
            FROM students s
            LEFT JOIN class{$assigned_class} c ON s.ID = c.ID
            LEFT JOIN attendance a ON s.ID = a.ID AND a.date BETWEEN :start AND :end
            WHERE s.class = :class
            GROUP BY s.ID
            ORDER BY s.section, s.roll
        ");
        $stmt->bindParam(':class', $assigned_class, PDO::PARAM_INT);
        $stmt->bindParam(':start', $start_date);
        $stmt->bindParam(':end', $end_date);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        die("Invalid report type.");
    }

    // Output CSV headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    // Column headers
    fputcsv($output, ['ID', 'Name', 'Roll', 'Section', 'Total Classes', 'Total Present', 'Total Absent', 'Total Late']);

    foreach ($data as $row) {
        fputcsv($output, [
            $row['ID'],
            $row['student_name'] ?? 'N/A',
            $row['roll'],
            $row['section'],
            $row['total_classes'] ?? 0,
            $row['total_present'] ?? 0,
            $row['total_absent'] ?? 0,
            $row['total_late'] ?? 0
        ]);
    }
    fclose($output);
    exit();
} else {
    die("Invalid request.");
}
