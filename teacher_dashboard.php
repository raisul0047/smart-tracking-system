<?php
/**
 * Teacher Dashboard
 * 
 * This page allows teachers to:
 * - View today's attendance summary
 * - Select sections and view attendance records
 * - Set class time windows
 * - Download attendance reports
 * - Change password
 */

session_start();
include 'db.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher'])) {
    header('Location: teacher_login.php');
    exit();
}

// ============================================================================
// FETCH TEACHER DETAILS
// ============================================================================

$teacher_email = $_SESSION['teacher'];
$stmt = $pdo->prepare("SELECT * FROM teacher WHERE email = :email");
$stmt->bindParam(':email', $teacher_email);
$stmt->execute();
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$assigned_class = $teacher['assigned_class'];

// ============================================================================
// HANDLE PASSWORD CHANGE
// ============================================================================

$password_message = '';
$password_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate current password
    if ($current_password !== $teacher['password']) {
        $password_error = "Current password is incorrect.";
    } elseif (empty($new_password)) {
        $password_error = "New password cannot be empty.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "New passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $password_error = "Password must be at least 6 characters long.";
    } else {
        // Update password in database
        $update_stmt = $pdo->prepare("UPDATE teacher SET password = :password WHERE id = :id");
        $update_stmt->execute(['password' => $new_password, 'id' => $teacher['id']]);
        $password_message = "✓ Password changed successfully!";
    }
}

// ============================================================================
// INITIALIZE VARIABLES
// ============================================================================

$today = date('Y-m-d');
$total_present = 0;
$total_absent = 0;
$total_late = 0;

// ============================================================================
// HANDLE CLASS TIME UPDATES
// ============================================================================

if (isset($_POST['update_times'])) {
    $sec = $_POST['section'];
    $time_in_start = $_POST['time_in_start'];
    $time_in_end = $_POST['time_in_end'];
    $time_out_start = $_POST['time_out_start'];
    $time_out_end = $_POST['time_out_end'];

    // Check if class time record exists
    $check_stmt = $pdo->prepare("SELECT * FROM class_times WHERE class = :class AND section = :section");
    $check_stmt->execute(['class' => $assigned_class, 'section' => $sec]);

    if ($check_stmt->rowCount() > 0) {
        // Update existing record
        $update_stmt = $pdo->prepare("
            UPDATE class_times 
            SET time_in_start = :time_in_start, 
                time_in_end = :time_in_end,
                time_out_start = :time_out_start, 
                time_out_end = :time_out_end
            WHERE class = :class AND section = :section
        ");
        $update_stmt->execute([
            'time_in_start' => $time_in_start,
            'time_in_end' => $time_in_end,
            'time_out_start' => $time_out_start,
            'time_out_end' => $time_out_end,
            'class' => $assigned_class,
            'section' => $sec
        ]);
    } else {
        // Insert new record
        $insert_stmt = $pdo->prepare("
            INSERT INTO class_times 
            (class, section, time_in_start, time_in_end, time_out_start, time_out_end)
            VALUES (:class, :section, :time_in_start, :time_in_end, :time_out_start, :time_out_end)
        ");
        $insert_stmt->execute([
            'class' => $assigned_class,
            'section' => $sec,
            'time_in_start' => $time_in_start,
            'time_in_end' => $time_in_end,
            'time_out_start' => $time_out_start,
            'time_out_end' => $time_out_end
        ]);
    }
}

// ============================================================================
// FETCH TODAY'S ATTENDANCE SUMMARY
// ============================================================================

$summary_stmt = $pdo->prepare("
    SELECT 
        SUM(status='present') AS present,
        SUM(status='absent') AS absent,
        SUM(status='late') AS late
    FROM attendance a
    JOIN students s ON a.ID = s.ID
    WHERE s.class = :class AND a.date = :today
");
$summary_stmt->bindParam(':class', $assigned_class);
$summary_stmt->bindParam(':today', $today);
$summary_stmt->execute();
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

$total_present = $summary['present'] ?? 0;
$total_absent = $summary['absent'] ?? 0;
$total_late = $summary['late'] ?? 0;

// ============================================================================
// FETCH SECTIONS
// ============================================================================

$section_stmt = $pdo->prepare("SELECT DISTINCT section FROM students WHERE class = :class");
$section_stmt->bindParam(':class', $assigned_class);
$section_stmt->execute();
$sections = $section_stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================================================
// HANDLE SECTION SELECTION
// ============================================================================

$selected_section = $_POST['section_selected'] ?? '';
$selected_date = $_POST['selected_date'] ?? $today;
$attendance_data = [];
$class_time = null;

if ($selected_section) {
    // Fetch attendance data for selected section and date
    $att_stmt = $pdo->prepare("
        SELECT 
            s.ID, 
            c.name AS student_name, 
            s.roll, 
            s.section, 
            a.status, 
            a.time_in, 
            a.time_out
        FROM students s
        LEFT JOIN class{$assigned_class} c ON s.ID = c.ID
        LEFT JOIN attendance a ON s.ID = a.ID AND a.date = :date
        WHERE s.class = :class AND s.section = :section
        ORDER BY s.roll ASC
    ");
    $att_stmt->execute([
        'class' => $assigned_class,
        'section' => $selected_section,
        'date' => $selected_date
    ]);
    $attendance_data = $att_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch class times for selected section
    $time_stmt = $pdo->prepare("
        SELECT * FROM class_times 
        WHERE class = :class AND section = :section
    ");
    $time_stmt->execute(['class' => $assigned_class, 'section' => $selected_section]);
    $class_time = $time_stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* ===== TYPOGRAPHY ===== */
        h2 {
            color: #2563eb;
            text-align: center;
            margin-bottom: 20px;
            font-size: 2rem;
        }

        h3 {
            color: #1e40af;
            margin-top: 0;
            font-size: 1.3rem;
        }

        /* ===== BUTTONS ===== */
        .btn {
            text-decoration: none;
            border: none;
            cursor: pointer;
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn.primary {
            background: #2563eb;
            color: #fff;
        }

        .btn.primary:hover {
            background: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .btn.secondary {
            background: #e5e7eb;
            color: #111827;
        }

        .btn.secondary:hover {
            background: #d1d5db;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: #fff;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .navbar-brand {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .navbar-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .navbar-actions button,
        .navbar-actions a {
            padding: 8px 14px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .btn-password {
            background: #10b981;
            color: #fff;
        }

        .btn-password:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-logout {
            background: #ef4444;
            color: #fff;
        }

        .btn-logout:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        /* ===== ATTENDANCE SUMMARY ===== */
        .attendance-summary {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .circle {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            font-weight: 700;
            font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            color: #fff;
            transition: transform 0.3s ease;
        }

        .circle:hover {
            transform: scale(1.08);
        }

        .circle p {
            margin: 5px 0 0;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .present {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        }

        .absent {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .late {
            background: linear-gradient(135deg, #facc15 0%, #eab308 100%);
            color: #111;
        }

        /* ===== SECTION CARDS ===== */
        .section-cards {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            min-width: 140px;
            border: 2px solid transparent;
            font-weight: 600;
            color: #333;
        }

        .card:hover {
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-5px);
            border-color: #2563eb;
        }

        /* ===== TABLES ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #2563eb;
            color: #fff;
            font-weight: 600;
        }

        tr:hover {
            background: #f9fafb;
        }

        /* ===== FORMS ===== */
        .filter-section {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin: 20px 0;
        }

        .box {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-top: 25px;
        }

        label {
            font-weight: 600;
            display: block;
            margin: 12px 0 6px;
            color: #333;
        }

        input[type="password"],
        input[type="time"],
        input[type="date"],
        input[type="month"],
        select {
            padding: 10px 12px;
            border-radius: 6px;
            border: 1px solid #ddd;
            width: 100%;
            max-width: 220px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        input[type="password"]:focus,
        input[type="time"]:focus,
        input[type="date"]:focus,
        input[type="month"]:focus,
        select:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            animation: fadeIn 0.3s ease;
        }

        .modal.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .modal-content {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }

        .modal-header h3 {
            margin: 0;
            color: #2563eb;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s ease;
        }

        .close-btn:hover {
            color: #333;
        }

        .password-message {
            background: #dcfce7;
            color: #065f46;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #10b981;
        }

        .password-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #ef4444;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        /* ===== UTILITY ===== */
        .back-home {
            text-align: right;
            margin-bottom: 15px;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 0.9rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
            }

            .navbar-brand {
                width: 100%;
            }

            .attendance-summary {
                gap: 15px;
            }

            .circle {
                width: 90px;
                height: 90px;
                font-size: 1.2rem;
            }

            .section-cards {
                gap: 10px;
            }

            .card {
                min-width: 120px;
                padding: 15px;
            }

            .modal-content {
                max-width: 90%;
            }
        }
    </style>
</head>
<body>
    <div class="container">

        <!-- ===== NAVIGATION BAR ===== -->
        <div class="navbar">
            <div class="navbar-brand">📚 Teacher Dashboard</div>
            <div class="navbar-actions">
                <button class="btn-password" onclick="openPasswordModal()">
                    🔐 Change Password
                </button>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <!-- ===== PASSWORD CHANGE MODAL ===== -->
        <div id="passwordModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Change Password</h3>
                    <button class="close-btn" onclick="closePasswordModal()">&times;</button>
                </div>

                <?php if ($password_message): ?>
                    <div class="password-message">
                        <?php echo htmlspecialchars($password_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($password_error): ?>
                    <div class="password-error">
                        <?php echo htmlspecialchars($password_error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <label for="current_password">Current Password:</label>
                    <input type="password" id="current_password" name="current_password" required>

                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password" name="new_password" required>

                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>

                    <div class="modal-footer">
                        <button type="button" class="btn secondary" onclick="closePasswordModal()">
                            Cancel
                        </button>
                        <button type="submit" name="change_password" class="btn primary">
                            Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===== BACK TO HOME ===== -->

        <!-- ===== WELCOME MESSAGE ===== -->
        <h2>Welcome, <?php echo htmlspecialchars($teacher['name']); ?></h2>

        <!-- ===== TODAY'S SUMMARY ===== -->
        <div class="attendance-summary">
            <div class="circle present">
                <?php echo $total_present; ?>
                <p>Present</p>
            </div>
            <div class="circle absent">
                <?php echo $total_absent; ?>
                <p>Absent</p>
            </div>
            <div class="circle late">
                <?php echo $total_late; ?>
                <p>Late</p>
            </div>
        </div>

        <!-- ===== SECTION SELECTION ===== -->
        <form method="POST">
            <div class="section-cards">
                <?php foreach ($sections as $sec): ?>
                    <button name="section_selected" value="<?php echo htmlspecialchars($sec['section']); ?>" class="card">
                        Section <?php echo htmlspecialchars($sec['section']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </form>

        <!-- ===== DATE FILTER ===== -->
        <?php if ($selected_section): ?>
            <form method="POST" class="filter-section">
                <input type="hidden" name="section_selected" value="<?php echo htmlspecialchars($selected_section); ?>">
                <input type="date" name="selected_date" value="<?php echo $selected_date; ?>" required>
                <input type="submit" name="view_date" value="View Attendance" class="btn primary">
            </form>
        <?php endif; ?>

        <!-- ===== ATTENDANCE TABLE ===== -->
        <?php if (!empty($attendance_data)): ?>
            <div class="box">
                <h3>
                    Attendance - Section <?php echo htmlspecialchars($selected_section); ?> 
                    (<?php echo date('Y-m-d', strtotime($selected_date)); ?>)
                </h3>
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Roll</th>
                            <th>Section</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendance_data as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['ID']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['roll']); ?></td>
                                <td><?php echo htmlspecialchars($row['section']); ?></td>
                                <td><?php echo $row['time_in'] ?? '-'; ?></td>
                                <td><?php echo $row['time_out'] ?? '-'; ?></td>
                                <td>
                                    <strong>
                                        <?php echo ucfirst($row['status'] ?? 'absent'); ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- ===== CLASS TIME SETTINGS ===== -->
        <?php if ($selected_section): ?>
            <div class="box">
                <h3>Set Class Times - Section <?php echo htmlspecialchars($selected_section); ?></h3>
                <form method="POST">
                    <input type="hidden" name="section" value="<?php echo htmlspecialchars($selected_section); ?>">

                    <label>Class Start Time Range:</label>
                    <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                        <input type="time" name="time_in_start" 
                               value="<?php echo $class_time['time_in_start'] ?? '07:30:00'; ?>" required>
                        <span style="align-self: center; font-weight: bold;">to</span>
                        <input type="time" name="time_in_end" 
                               value="<?php echo $class_time['time_in_end'] ?? '08:20:00'; ?>" required>
                    </div>

                    <label>Class End Time Range:</label>
                    <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                        <input type="time" name="time_out_start" 
                               value="<?php echo $class_time['time_out_start'] ?? '12:50:00'; ?>" required>
                        <span style="align-self: center; font-weight: bold;">to</span>
                        <input type="time" name="time_out_end" 
                               value="<?php echo $class_time['time_out_end'] ?? '13:30:00'; ?>" required>
                    </div>

                    <button type="submit" name="update_times" class="btn primary">
                        💾 Save Times
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <!-- ===== DOWNLOAD REPORT ===== -->
        <div class="box">
            <h3>Download Report</h3>
            <form method="POST" action="download_report.php" class="filter-section">
                <input type="hidden" name="class" value="<?php echo htmlspecialchars($assigned_class); ?>">
                <select name="report_type" required>
                    <option value="">-- Select Report Type --</option>
                    <option value="daily">Daily Report</option>
                    <option value="monthly">Monthly Report</option>
                </select>
                <input type="month" name="selected_month">
                <input type="date" name="selected_date">
                <input type="submit" value="📥 Download Report" class="btn primary">
            </form>
        </div>

        <!-- ===== FOOTER ===== -->
        <div class="footer">
            &copy; <?php echo date('Y'); ?> Attendance Management System. All rights reserved.
        </div>

    </div>

    <!-- ===== JAVASCRIPT ===== -->
    <script>
        /**
         * Open password change modal
         */
        function openPasswordModal() {
            document.getElementById('passwordModal').classList.add('active');
        }

        /**
         * Close password change modal
         */
        function closePasswordModal() {
            document.getElementById('passwordModal').classList.remove('active');
        }

        /**
         * Close modal when clicking outside of modal content
         */
        window.onclick = function (event) {
            const modal = document.getElementById('passwordModal');
            if (event.target === modal) {
                modal.classList.remove('active');
            }
        };
    </script>
</body>
</html>
