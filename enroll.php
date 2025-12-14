<?php
// enroll.php
// Database Credentials
$host = "localhost";
$user = "root";
$password = "";
$db = "biometric_attendance_system";

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deviceID = intval($_POST['deviceID']);
    $serialNum = intval($_POST['serialNum']);
    $class = intval($_POST['class']);
    $section = strtoupper(trim($_POST['section']));
    $roll = intval($_POST['roll']);

    // RawID format = DeviceID(2) + Serial(3) + Class(2) + Section(2) + Roll
    $rawId = str_pad($deviceID, 2, "0", STR_PAD_LEFT) .
             str_pad($serialNum, 3, "0", STR_PAD_LEFT) .
             str_pad($class, 2, "0", STR_PAD_LEFT) .
             $section .
             str_pad($roll, 3, "0", STR_PAD_LEFT);

    $conn = new mysqli($host, $user, $password, $db);
    if ($conn->connect_error) {
        die("DB Connection Failed: " . $conn->connect_error);
    }

    // Check if student exists and not enrolled
    $stmt = $conn->prepare("SELECT ID FROM students WHERE class=? AND section=? AND roll=? AND enrolled=0");
    $stmt->bind_param("isi", $class, $section, $roll);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $oldId = $row['ID'];

        // Build final ID = DeviceID + SerialNum + OldID
        $newId = str_pad($deviceID, 2, "0", STR_PAD_LEFT) .
                 str_pad($serialNum, 3, "0", STR_PAD_LEFT) .
                 $oldId;

        $stmt->close();

        // Update student
        $update = $conn->prepare("UPDATE students 
                                  SET ID=?, deviceID=?, serialNum=?, enrolled=1 
                                  WHERE class=? AND section=? AND roll=? AND enrolled=0");
        $update->bind_param("siiisi", $newId, $deviceID, $serialNum, $class, $section, $roll);

        if ($update->execute()) {
            $message = "<p style='color:green;'>✅ Enrollment Successful<br>ID: $newId</p>";
        } else {
            $message = "<p style='color:red;'>❌ Update Failed: " . $update->error . "</p>";
        }
        $update->close();

    } else {
        $message = "<p style='color:red;'>❌ Student not found or already enrolled</p>";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Enrollment</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; padding: 20px; }
        form { background: #fff; padding: 20px; border-radius: 8px; width: 350px; }
        input { padding: 8px; margin: 5px 0; width: 100%; }
        button { padding: 10px; background: #007BFF; color: white; border: none; cursor: pointer; }
        button:hover { background: #0056b3; }
        .msg { margin-top: 15px; }
    </style>
</head>
<body>
    <h2>📌 Student Enrollment</h2>
    <form method="POST" action="">
        <label>Device ID (2 digits)</label>
        <input type="number" name="deviceID" required>

        <label>Serial Number (3 digits)</label>
        <input type="number" name="serialNum" required>

        <label>Class</label>
        <input type="number" name="class" required>

        <label>Section</label>
        <input type="text" name="section" maxlength="2" required>

        <label>Roll</label>
        <input type="number" name="roll" required>

        <button type="submit">Enroll Student</button>
    </form>

    <div class="msg"><?php echo $message; ?></div>
</body>
</html>
