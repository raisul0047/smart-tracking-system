<?php
// If form is submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header("Content-Type: application/json");

    $studentID = trim($_POST['id'] ?? "");

    if (!$studentID) {
        echo json_encode(["status" => "Failed", "message" => "Student ID is required"]);
        exit;
    }

    // DB Config
    $host = "localhost";
    $user = "root";
    $password = "";
    $db = "biometric_attendance_system";

    $conn = new mysqli($host, $user, $password, $db);
    if ($conn->connect_error) {
        echo json_encode(["status" => "Failed", "message" => "DB connection error"]);
        exit;
    }

    // ========== Step 1: Find student ==========
    $stmt = $conn->prepare("SELECT ID, class, section, roll FROM Students WHERE ID = ? AND enrolled = 1");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(["status" => "Failed", "message" => "Student not enrolled"]);
        exit;
    }

    $student = $result->fetch_assoc();
    $class = $student['class'];
    $section = $student['section'];
    $roll = $student['roll'];
    $classTable = "class" . $class;
    $stmt->close();

    // Fetch student name & phone
    $stmt = $conn->prepare("SELECT name, phoneNum FROM $classTable WHERE ID = ?");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $info = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $name = $info['name'];
    $phone = $info['phoneNum'];

    // Time windows
    $now = strtotime(date("H:i:s"));
    $date = date("Y-m-d");

    $time_in_start = strtotime("12:30:00");
    $time_in_end   = strtotime("13:30:00");

    $time_out_start = strtotime("14:00:00");
    $time_out_end   = strtotime("14:30:00");

    // Check attendance for today
    $stmt = $conn->prepare("SELECT serial, time_in, time_out FROM attendance WHERE ID = ? AND date = ?");
    $stmt->bind_param("ss", $studentID, $date);
    $stmt->execute();
    $attendance = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // -------- TIME IN --------
    if ($now >= $time_in_start && $now <= $time_in_end) {
        if ($attendance && $attendance['time_in']) {
            echo json_encode(["status" => "Failed", "message" => "Already in_time attendance marked"]);
        } else {
            $status = ($now <= strtotime("13:00:00")) ? "present" : "late";
            $timeNow = date("H:i:s");

            if ($attendance) {
                $update = $conn->prepare("UPDATE attendance SET time_in=?, status=? WHERE serial=?");
                $update->bind_param("ssi", $timeNow, $status, $attendance['serial']);
                $update->execute();
                $update->close();
            } else {
                $insert = $conn->prepare("INSERT INTO attendance (ID,class,section,roll,date,time_in,status) VALUES (?,?,?,?,?,?,?)");
                $insert->bind_param("sisssss", $studentID, $class, $section, $roll, $date, $timeNow, $status);
                $insert->execute();
                $insert->close();
            }

            echo json_encode(["status" => "Successful", "message" => "Time-in recorded", "name" => $name, "status" => $status, "time_in" => $timeNow]);
        }
    }
    // -------- TIME OUT --------
    elseif ($now >= $time_out_start && $now <= $time_out_end) {
        if ($attendance && $attendance['time_out']) {
            echo json_encode(["status" => "Failed", "message" => "Already out_time attendance marked"]);
        } elseif ($attendance) {
            $timeNow = date("H:i:s");
            $update = $conn->prepare("UPDATE attendance SET time_out=? WHERE serial=?");
            $update->bind_param("si", $timeNow, $attendance['serial']);
            $update->execute();
            $update->close();
            echo json_encode(["status" => "Successful", "message" => "Time-out recorded", "name" => $name, "time_out" => $timeNow]);
        } else {
            echo json_encode(["status" => "Failed", "message" => "No time-in record found for student"]);
        }
    }
    // -------- OUTSIDE TIME WINDOWS --------
    else {
        echo json_encode(["status" => "Failed", "message" => "Not a valid attendance window"]);
    }

    $conn->close();
    exit;
}
?>

<!-- FRONTEND FORM -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Search & Mark Attendance</title>
</head>
<body>
  <h2>Mark Attendance</h2>
  <form method="POST">
    <label for="id">Student ID:</label>
    <input type="text" name="id" id="id" required>
    <button type="submit">Mark Attendance</button>
  </form>
</body>
</html>
