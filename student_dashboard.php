<?php
session_start();
include('db.php'); // Include the database connection

// Check if the student is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: student_login.php'); // Redirect to login if not logged in
    exit();
}

// Get student details using 'ID' (the foreign key)
$student_id = $_SESSION['student_id']; // The student's ID is saved in the session after login
$query = "SELECT * FROM students WHERE ID = :student_id"; // Using 'ID' to fetch the student's details
$stmt = $pdo->prepare($query);
$stmt->bindParam(':student_id', $student_id, PDO::PARAM_STR);
$stmt->execute();

// Check if the student data is retrieved successfully
if ($stmt->rowCount() > 0) {
    $student = $stmt->fetch(PDO::FETCH_ASSOC); // Fetch student data
} else {
    // Handle the case when no student is found
    die("Student not found.");
}

// Get student name from the respective class table (class1, class2, etc.)
$class_table = 'class' . $student['class']; // Dynamically get the correct class table (class1, class2, etc.)
$student_name_query = "SELECT name FROM $class_table WHERE ID = :student_id";
$name_stmt = $pdo->prepare($student_name_query);
$name_stmt->bindParam(':student_id', $student_id, PDO::PARAM_STR);
$name_stmt->execute();

// Fetch the student's name from the class table
if ($name_stmt->rowCount() > 0) {
    $name_result = $name_stmt->fetch(PDO::FETCH_ASSOC);
    $student_name = $name_result['name'];
} else {
    // If no name is found, handle the error
    die("Student name not found in the class table.");
}

// Get attendance summary (present, absent, late)
$attendance_summary_query = "
    SELECT 
        SUM(status = 'present') AS total_present,
        SUM(status = 'absent') AS total_absent,
        SUM(status = 'late') AS total_late
    FROM attendance
    WHERE student_id = :student_id
"; // Using student_id (foreign key) to query the attendance table
$attendance_summary_stmt = $pdo->prepare($attendance_summary_query);
$attendance_summary_stmt->bindParam(':student_id', $student_id, PDO::PARAM_STR);
$attendance_summary_stmt->execute();
$attendance_summary = $attendance_summary_stmt->fetch(PDO::FETCH_ASSOC);

$total_present = $attendance_summary['total_present'];
$total_absent = $attendance_summary['total_absent'];
$total_late = $attendance_summary['total_late'];

// Handle filtering by time frame
$start_date = '';
$filter_condition = '';

if (isset($_POST['filter'])) {
    $timeframe = $_POST['timeframe'];

    switch ($timeframe) {
        case '7_days':
            $start_date = date('Y-m-d', strtotime('-7 days'));
            break;
        case '15_days':
            $start_date = date('Y-m-d', strtotime('-15 days'));
            break;
        case '30_days':
            $start_date = date('Y-m-d', strtotime('-30 days'));
            break;
        case '6_months':
            $start_date = date('Y-m-d', strtotime('-6 months'));
            break;
        case 'full_history':
            $start_date = '2000-01-01'; // Earliest date in history (or a reasonable date)
            break;
        default:
            $start_date = date('Y-m-d', strtotime('-30 days'));
            break;
    }

    $filter_condition = "AND a.date >= :start_date";
}

// Fetch attendance records based on filter
$attendance_query = "
    SELECT a.date, a.time_in, a.status
    FROM attendance a
    WHERE a.student_id = :student_id $filter_condition
    ORDER BY a.date DESC, a.time_in DESC
"; // Again, using 'student_id' as the foreign key
$attendance_stmt = $pdo->prepare($attendance_query);
$attendance_stmt->bindParam(':student_id', $student_id, PDO::PARAM_STR);
if ($start_date) {
    $attendance_stmt->bindParam(':start_date', $start_date, PDO::PARAM_STR);
}
$attendance_stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #0ea5e9 0%, #6366f1 100%);
            color: #333;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            font-size: 2rem;
            color: #4CAF50;
            margin-bottom: 20px;
        }

        .attendance-summary {
            display: flex;
            justify-content: space-around;
            margin-bottom: 20px;
        }

        .circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.2rem;
            color: white;
            text-align: center;
        }

        .present {
            background-color: #4CAF50;
        }

        .absent {
            background-color: #F44336;
        }

        .late {
            background-color: #FFC107;
        }

        .filter-form {
            text-align: center;
            margin-bottom: 20px;
        }

        .filter-form select {
            padding: 10px;
            font-size: 1rem;
            margin-right: 10px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .filter-form input[type="submit"] {
            padding: 10px 20px;
            font-size: 1rem;
            background-color: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .filter-form input[type="submit"]:hover {
            background-color: #4CAF50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f4f4f4;
            font-weight: bold;
        }

        td {
            color: #555;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            color: #4CAF50;
        }

        .btn {
            appearance: none;
            border: none;
            cursor: pointer;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 800;
            transition: background-color 0.2s, box-shadow 0.2s ease;
            width: 100%;
        }

        .btn.primary {
            background: linear-gradient(135deg, #34d399, #10b981);
            color: #fff;
            box-shadow: 0 10px 24px rgba(16, 185, 129, .28);
        }

        .btn.primary:hover {
            background-color: #4CAF50;
            box-shadow: 0 14px 30px rgba(16, 185, 129, .34);
        }

        .btn.ghost {
            background: #fff;
            color: #0b1220;
            border: 1px solid #e2e8f0;
            box-shadow: none;
        }

        .btn.ghost:hover {
            background: #f9fafb;
            border-color: #cbd5e1;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 16px;
            background: #0b62ff;
            color: #fff;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 800;
            text-align: center;
            transition: background-color 0.2s, box-shadow 0.2s ease;
        }

        .back-btn:hover {
            background-color: #3b82f6;
            box-shadow: 0 10px 24px rgba(16, 185, 129, .28);
        }
    </style>
</head>
<body>

    <div class="container">
        <h2>Welcome, <?php echo htmlspecialchars($student_name); ?></h2>

        <!-- Attendance Summary -->
        <div class="attendance-summary">
            <div class="circle present">
                <div><?php echo $total_present; ?></div>
                <p>Present</p>
            </div>
            <div class="circle absent">
                <div><?php echo $total_absent; ?></div>
                <p>Absent</p>
            </div>
            <div class="circle late">
                <div><?php echo $total_late; ?></div>
                <p>Late</p>
            </div>
        </div>

        <!-- Filter by Timeframe -->
        <form method="POST" action="" class="filter-form">
            <label>Filter by Timeframe:</label>
            <select name="timeframe">
                <option value="7_days">Last 7 Days</option>
                <option value="15_days">Last 15 Days</option>
                <option value="30_days">Last 30 Days</option>
                <option value="6_months">Last 6 Months</option>
                <option value="full_history">Full History</option>
            </select>
            <input type="submit" name="filter" value="Filter">
        </form>

        <!-- Attendance Records Table -->
        <table border="1">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($attendance_stmt->rowCount() > 0) {
                    while ($row = $attendance_stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['time_in']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>No attendance records found for the selected period.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Download Attendance Report -->
        <form method="POST" action="download_report.php">
            <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student['ID']); ?>">
            <input type="hidden" name="timeframe" value="<?php echo htmlspecialchars($timeframe); ?>">
            <button class="btn primary" type="submit" name="download">Download Report</button>
        </form>

        <!-- Back Button -->
        <a href="index.php" class="back-btn">Back to Dashboard</a>

        <div class="footer">
            <p>&copy; <?php echo date("Y"); ?> Attendance System</p>
        </div>
    </div>

</body>
</html>
