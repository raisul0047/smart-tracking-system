<?php
session_start();
include('db.php'); // PDO: $pdo

$error = '';
$student = null;
$student_name = '';
$student_section = '';
$student_roll = '';
$total_present = 0;
$total_absent = 0;
$total_late = 0;
$attendance_history = [];
$valid_timeframes = ['7_days','15_days','30_days','6_months','full_history'];

/**
 * Helper: resolve start date from a timeframe key
 */
function timeframe_start_date(string $key): ?string {
    switch ($key) {
        case '7_days':     return date('Y-m-d', strtotime('-7 days'));
        case '15_days':    return date('Y-m-d', strtotime('-15 days'));
        case '30_days':    return date('Y-m-d', strtotime('-30 days'));
        case '6_months':   return date('Y-m-d', strtotime('-6 months'));
        case 'full_history': return null; // no lower bound
        default:           return date('Y-m-d', strtotime('-30 days'));
    }
}

/**
 * If user clicks download, stream CSV and exit.
 */
if (isset($_POST['download']) && isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
    $timeframe = $_POST['timeframe'] ?? '30_days';
    if (!in_array($timeframe, $valid_timeframes, true)) $timeframe = '30_days';
    $start_date = timeframe_start_date($timeframe);

    // Fetch attendance data for CSV
    try {
        if ($start_date) {
            $q = $pdo->prepare("SELECT date, status
                                FROM attendance
                                WHERE ID = :id AND date >= :start
                                ORDER BY date ASC");
            $q->execute([':id' => $student_id, ':start' => $start_date]);
        } else {
            $q = $pdo->prepare("SELECT date, status
                                FROM attendance
                                WHERE ID = :id
                                ORDER BY date ASC");
            $q->execute([':id' => $student_id]);
        }
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);

        // Get student info for the CSV
        $student_info = $pdo->prepare("SELECT * FROM students WHERE ID = :id");
        $student_info->execute([':id' => $student_id]);
        $student_data = $student_info->fetch(PDO::FETCH_ASSOC);
        
        // Get student's roll from class table
        $classTable = 'class' . (int)$student_data['class'];
        $roll_info = $pdo->prepare("SELECT roll, name FROM {$classTable} WHERE ID = :id");
        $roll_info->execute([':id' => $student_id]);
        $roll_data = $roll_info->fetch(PDO::FETCH_ASSOC);
        $student_roll = $roll_data['roll'] ?? 'N/A';
        $student_name = $roll_data['name'] ?? 'Unknown';

        // Build date range based on attendance data
        $status_map = [];
        $min_date = null;
        $max_date = null;
        
        foreach ($rows as $r) {
            $status_map[$r['date']] = $r['status'];
            if (!$min_date || $r['date'] < $min_date) $min_date = $r['date'];
            if (!$max_date || $r['date'] > $max_date) $max_date = $r['date'];
        }

        // Generate all dates in the range
        $all_dates = [];
        if ($min_date && $max_date) {
            $current = new DateTime($min_date);
            $end = new DateTime($max_date);
            while ($current <= $end) {
                $all_dates[] = $current->format('Y-m-d');
                $current->modify('+1 day');
            }
        }

        // Send CSV headers
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=attendance_'.$student_id.'_'.$timeframe.'.csv');

        $out = fopen('php://output', 'w');
        
        // Add header with student info
        fputcsv($out, ['Student Name: '.$student_name]);
        fputcsv($out, ['Student ID: '.$student_id]);
        fputcsv($out, ['Roll Number: '.$student_roll]);
        fputcsv($out, ['Timeframe: '.$timeframe]);
        fputcsv($out, []);
        
        // Create header row with dates (30 or 31 columns)
        $header = ['Roll'];
        foreach ($all_dates as $date) {
            // Extract day number from date (e.g., "15" from "2025-12-15")
            $day = date('d', strtotime($date));
            $header[] = $day;
        }
        fputcsv($out, $header);
        
        // Add date row showing the full dates
        $date_row = ['Date:'];
        foreach ($all_dates as $date) {
            $date_row[] = $date;
        }
        fputcsv($out, $date_row);
        
        // Create data row with status for each date
        $row = [$student_roll];
        foreach ($all_dates as $date) {
            $row[] = $status_map[$date] ?? 'Absent';
        }
        fputcsv($out, $row);
        
        // Add summary row
        fputcsv($out, []);
        $summary_row = ['Summary:'];
        $summary_row[] = 'Present: ' . count(array_filter($status_map, fn($s) => $s === 'present'));
        $summary_row[] = 'Late: ' . count(array_filter($status_map, fn($s) => $s === 'late'));
        $summary_row[] = 'Absent: ' . (count($all_dates) - count($status_map));
        fputcsv($out, $summary_row);
        
        fclose($out);
        exit;
    } catch (Exception $e) {
        // If download fails, fall back to page with an error
        $error = 'Download failed: '.$e->getMessage();
    }
}

// Handle login/lookup
if (isset($_POST['student_id'])) {
    $student_id = trim($_POST['student_id']);

    if (strlen($student_id) === 12) {
        // Find student
        $stmt = $pdo->prepare("SELECT * FROM students WHERE ID = :sid");
        $stmt->execute([':sid' => $student_id]);

        if ($stmt->rowCount() > 0) {
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            $_SESSION['student_id'] = $student['ID'];

            // Name from class table
            $classTable = 'class' . (int)$student['class']; // e.g., class1, class2
            // It’s assumed the table exists. You may want to check existence first if needed.
            $name_stmt = $pdo->prepare("SELECT name, section, roll FROM {$classTable} WHERE ID = :sid");
            $name_stmt->execute([':sid' => $student['ID']]);

            if ($name_stmt->rowCount() > 0) {
                $n = $name_stmt->fetch(PDO::FETCH_ASSOC);
                $student_name = $n['name'] ?? '';
                $student_section = $n['section'] ?? ($student['section'] ?? '');
                $student_roll = $n['roll'] ?? ($student['roll'] ?? '');
            } else {
                // Fallback if not found in class table
                $student_name = '';
                $student_section = $student['section'] ?? '';
                $student_roll = $student['roll'] ?? '';
            }

            // Summary (all-time)
            $sum_stmt = $pdo->prepare("
                SELECT 
                    SUM(status='present') AS total_present,
                    SUM(status='absent')  AS total_absent,
                    SUM(status='late')    AS total_late
                FROM attendance
                WHERE ID = :sid
            ");
            $sum_stmt->execute([':sid' => $student['ID']]);
            $sum = $sum_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $total_present = (int)($sum['total_present'] ?? 0);
            $total_absent  = (int)($sum['total_absent'] ?? 0);
            $total_late    = (int)($sum['total_late'] ?? 0);

        } else {
            $error = "Invalid student ID.";
        }
    } else {
        $error = "Please enter a valid 12-digit student ID.";
    }
}

// Determine timeframe to show in the table (after login)
$timeframe = $_POST['timeframe'] ?? '30_days';
if (!in_array($timeframe, $valid_timeframes, true)) $timeframe = '30_days';
$start_date = timeframe_start_date($timeframe);

// Load table data if student is set in the session (after login)
if (!$student && isset($_SESSION['student_id'])) {
    // if already logged in from a previous submit
    $stmt = $pdo->prepare("SELECT * FROM students WHERE ID = :sid");
    $stmt->execute([':sid' => $_SESSION['student_id']]);
    if ($stmt->rowCount() > 0) {
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        $classTable = 'class' . (int)$student['class'];
        $name_stmt = $pdo->prepare("SELECT name, section, roll FROM {$classTable} WHERE ID = :sid");
        $name_stmt->execute([':sid' => $student['ID']]);
        if ($name_stmt->rowCount() > 0) {
            $n = $name_stmt->fetch(PDO::FETCH_ASSOC);
            $student_name = $n['name'] ?? '';
            $student_section = $n['section'] ?? ($student['section'] ?? '');
            $student_roll = $n['roll'] ?? ($student['roll'] ?? '');
        } else {
            $student_name = '';
            $student_section = $student['section'] ?? '';
            $student_roll = $student['roll'] ?? '';
        }

        // Summary (all-time)
        $sum_stmt = $pdo->prepare("
            SELECT 
                SUM(status='present') AS total_present,
                SUM(status='absent')  AS total_absent,
                SUM(status='late')    AS total_late
            FROM attendance
            WHERE ID = :sid
        ");
        $sum_stmt->execute([':sid' => $student['ID']]);
        $sum = $sum_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $total_present = (int)($sum['total_present'] ?? 0);
        $total_absent  = (int)($sum['total_absent'] ?? 0);
        $total_late    = (int)($sum['total_late'] ?? 0);
    }
}

// Pull attendance history by timeframe
if ($student) {
    if ($start_date) {
        $h = $pdo->prepare("SELECT date, status, time_in, time_out
                            FROM attendance
                            WHERE ID = :sid AND date >= :start
                            ORDER BY date DESC, time_in DESC");
        $h->execute([':sid' => $student['ID'], ':start' => $start_date]);
    } else {
        $h = $pdo->prepare("SELECT date, status, time_in, time_out
                            FROM attendance
                            WHERE ID = :sid
                            ORDER BY date DESC, time_in DESC");
        $h->execute([':sid' => $student['ID']]);
    }
    $attendance_history = $h->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Biometric Attendance System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 20px;
        }

        .main-container {
            width: 100%;
            max-width: 900px;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
            padding: 20px;
        }

        .header h1 {
            font-size: 32px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            margin-bottom: 20px;
        }

        .login-section {
            max-width: 500px;
            margin: 0 auto;
            text-align: center;
        }

        .login-section h2 {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }

        .login-section p {
            color: #666;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        input[type="text"]::placeholder {
            color: #999;
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        button,
        .btn {
            flex: 1;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        button[type="submit"] {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        button[type="submit"]:active {
            transform: translateY(0);
        }

        .alert {
            margin-bottom: 20px;
            padding: 14px 16px;
            border-radius: 8px;
            font-size: 14px;
            border-left: 4px solid;
        }

        .alert.error {
            background: #fee2e2;
            color: #7f1d1d;
            border-left-color: #ef4444;
        }

        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border-left-color: #10b981;
        }

        .student-info {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
            border-radius: 12px;
        }

        .student-info h3 {
            font-size: 22px;
            color: #333;
            margin-bottom: 8px;
        }

        .student-info p {
            color: #666;
            font-size: 14px;
            margin: 4px 0;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            margin: 25px 0;
        }

        .stat-card {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            color: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .number {
            font-size: 36px;
            font-weight: 700;
            display: block;
            margin-bottom: 6px;
        }

        .stat-card .label {
            font-size: 13px;
            font-weight: 600;
            opacity: 0.95;
        }

        .present { background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); }
        .absent { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
        .late { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }

        .toolbar {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
            margin: 20px 0;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
        }

        .toolbar label {
            margin: 0;
            white-space: nowrap;
        }

        .toolbar select {
            margin: 0;
        }

        .toolbar button {
            margin: 0;
            flex: 0 0 auto;
        }

        .download-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
        }

        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
            padding: 12px 14px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
            font-size: 13px;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 14px;
            color: #555;
        }

        tr:hover td {
            background: #f9fafb;
        }

        .no-data {
            text-align: center;
            padding: 30px;
            color: #999;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            color: white;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .container {
                padding: 25px;
            }

            .header h1 {
                font-size: 24px;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .toolbar select,
            .toolbar button {
                width: 100%;
            }

            .button-group {
                flex-direction: column;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
<div class="main-container">
    <div class="header">
        <h1>🎓 Student Portal</h1>
        <p>Biometric Attendance System</p>
    </div>

    <div class="container">
        <?php if (!empty($error)): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!$student): ?>
            <div class="login-section">
                <h2>Welcome Back</h2>
                <p>Enter your 12-digit student ID to view your attendance records</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="student_id">Student ID</label>
                        <input type="text" name="student_id" id="student_id" placeholder="Enter your 12-digit ID" required>
                    </div>
                    <div class="button-group">
                        <button type="submit">Login</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="student-info">
                <h3>Welcome, <?php echo $student_name ? htmlspecialchars($student_name) : 'Student'; ?>!</h3>
                <p>
                    Class <?php echo htmlspecialchars((string)$student['class']); ?> | 
                    Section <?php echo htmlspecialchars((string)$student_section); ?> | 
                    Roll <?php echo htmlspecialchars((string)$student_roll); ?>
                </p>
            </div>

            <div class="stats-container">
                <div class="stat-card present">
                    <span class="number"><?php echo (int)$total_present; ?></span>
                    <span class="label">Present</span>
                </div>
                <div class="stat-card absent">
                    <span class="number"><?php echo (int)$total_absent; ?></span>
                    <span class="label">Absent</span>
                </div>
                <div class="stat-card late">
                    <span class="number"><?php echo (int)$total_late; ?></span>
                    <span class="label">Late</span>
                </div>
            </div>

            <form method="POST" class="toolbar">
                <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student['ID']); ?>">
                <label for="timeframe">Show Attendance:</label>
                <select name="timeframe" id="timeframe">
                    <option value="7_days"     <?php if ($timeframe==='7_days') echo 'selected'; ?>>Last 7 days</option>
                    <option value="15_days"    <?php if ($timeframe==='15_days') echo 'selected'; ?>>Last 15 days</option>
                    <option value="30_days"    <?php if ($timeframe==='30_days') echo 'selected'; ?>>Last 30 days</option>
                    <option value="6_months"   <?php if ($timeframe==='6_months') echo 'selected'; ?>>Last 6 months</option>
                    <option value="full_history" <?php if ($timeframe==='full_history') echo 'selected'; ?>>Full history</option>
                </select>
                <button type="submit" name="apply" class="btn">Apply Filter</button>
                <button type="submit" name="download" class="download-btn">📥 Download CSV</button>
            </form>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>📅 Date</th>
                            <th>Status</th>
                            <th>⏰ Time In</th>
                            <th>🚪 Time Out</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($attendance_history)): ?>
                        <?php foreach ($attendance_history as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['date']); ?></td>
                                <td>
                                    <span style="padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 12px; 
                                    <?php 
                                    if ($row['status'] === 'present') echo 'background: #d1fae5; color: #065f46;';
                                    elseif ($row['status'] === 'absent') echo 'background: #fee2e2; color: #7f1d1d;';
                                    elseif ($row['status'] === 'late') echo 'background: #fef3c7; color: #92400e;';
                                    ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $row['time_in'] ? htmlspecialchars($row['time_in']) : '—'; ?></td>
                                <td><?php echo $row['time_out'] ? htmlspecialchars($row['time_out']) : '—'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                            <tr><td colspan="4" class="no-data">No attendance records found for the selected period.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        
        <a href="index.php" class="back-btn">← Back to Home</a>
    </div>
</div>
</body>
</html>
