<?php
require 'db.php';
require 'functions.php';
require_admin();

$student_data = null;
$attendance_summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roll = trim($_POST['roll']);
    $section = strtoupper(trim($_POST['section']));
    $class_num = trim($_POST['class']);

    $class_table = 'class'.$class_num;

    $stmt = $pdo->prepare("SELECT * FROM `$class_table` WHERE roll=? AND section=?");
    $stmt->execute([$roll, $section]);
    $student_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student_data) {
        // Attendance summary
        $studentID = $student_data['ID'];
        $stmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM attendance WHERE student_id=? GROUP BY status");
        $stmt->execute([$studentID]);
        $attendance_summary = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // status => count
        $attendance_summary = array_merge(['present'=>0,'late'=>0,'absent'=>0], $attendance_summary);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search Student</title>
    <style>
        .circle { width: 60px; height: 60px; border-radius: 50%; display:inline-block; line-height:60px; color:#fff; margin:5px; }
        .present { background: #4CAF50; }
        .late { background: #FF9800; }
        .absent { background: #f44336; }
    </style>
</head>
<body>
<h2>Search Student Attendance</h2>
<form method="POST">
    Class: <input name="class" required><br>
    Section: <input name="section" required><br>
    Roll Number: <input name="roll" required><br>
    <button type="submit">Search</button>
</form>

<?php if ($student_data): ?>
<h3><?php echo $student_data['name']; ?> (Roll: <?php echo $student_data['roll']; ?>)</h3>
<div class="circle present"><?php echo $attendance_summary['present']; ?></div>
<div class="circle late"><?php echo $attendance_summary['late']; ?></div>
<div class="circle absent"><?php echo $attendance_summary['absent']; ?></div>

<h3>Download Report:</h3>
<a href="export_report.php?student=<?php echo $student_data['ID']; ?>&period=monthly">Monthly</a> | 
<a href="export_report.php?student=<?php echo $student_data['ID']; ?>&period=yearly">Yearly</a>
<?php endif; ?>
<br><br><a href="dashboard.php">Back to Dashboard</a>
</body>
</html>
