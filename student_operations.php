<?php
/******************************************************
 * Student Operations (Enrollment / Delete / Search+Attendance)
 * DB: mysqli; Output: HTML page with results
 ******************************************************/

// ---- DB CONFIG ----
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "biometric_attendance_system";

// ---- UTILITIES ----
function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = @new mysqli($GLOBALS['DB_HOST'], $GLOBALS['DB_USER'], $GLOBALS['DB_PASS'], $GLOBALS['DB_NAME']);
        if ($conn->connect_error) {
            http_response_code(500);
            die("DB connection failed: " . htmlspecialchars($conn->connect_error));
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

function class_table(int $class): string {
    return "class" . $class;
}

function parse_raw_id(string $rawId): array {
    $rawId = trim($rawId);
    if (strlen($rawId) < 10) {
        return [false, "ID must be at least 10 characters (device(2)+serial(3)+class(2)+section(2)+roll)."];
    }
    $deviceID  = substr($rawId, 0, 2);
    $serialNum = substr($rawId, 2, 3);
    $class     = substr($rawId, 5, 2);
    $section   = substr($rawId, 7, 2);
    $roll      = substr($rawId, 9);

    if (!ctype_digit($deviceID) || !ctype_digit($serialNum) || !ctype_digit($class) || $roll === "" || !ctype_digit($roll)) {
        return [false, "ID format invalid. Expect device(2), serial(3), class(2), section(2), roll(numeric)."];
    }

    return [true, [
        'deviceID'  => (int)$deviceID,
        'serialNum' => (int)$serialNum,
        'class'     => (int)$class,
        'section'   => $section,
        'roll'      => (int)$roll,
        'rawId'     => $rawId
    ]];
}

function ensure_class_table_exists(mysqli $conn, int $class): bool {
    $t = class_table($class);
    $res = $conn->query("SHOW TABLES LIKE '{$conn->real_escape_string($t)}'");
    return $res && $res->num_rows === 1;
}

function build_enrolled_id(string $device2, string $serial3, string $last7): string {
    return $device2 . $serial3 . $last7;
}

$resultMsg = null;
$resultType = null; // success | error
$details = [];

// ---- HANDLE POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = db();
    $action = isset($_POST['action']) ? strtolower(trim($_POST['action'])) : '';
    $idInput = isset($_POST['id']) ? trim($_POST['id']) : '';

    if ($action === '' || $idInput === '') {
        $resultType = 'error';
        $resultMsg = "Please provide both ID and an action.";
    } else {
        try {
            if ($action === 'enrollment') {
                list($ok, $partsOrErr) = parse_raw_id($idInput);
                if (!$ok) throw new Exception($partsOrErr);
                $p = $partsOrErr;

                if (!ensure_class_table_exists($conn, $p['class'])) {
                    throw new Exception("Class table " . class_table($p['class']) . " does not exist.");
                }

                $device2  = str_pad((string)$p['deviceID'], 2, '0', STR_PAD_LEFT);
                $serial3  = str_pad((string)$p['serialNum'], 3, '0', STR_PAD_LEFT);

                $stmt = $conn->prepare("SELECT ID FROM students WHERE class=? AND section=? AND roll=? AND enrolled=0 LIMIT 1");
                $stmt->bind_param("isi", $p['class'], $p['section'], $p['roll']);
                $stmt->execute();
                $slot = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$slot) throw new Exception("No unenrolled student slot found for class={$p['class']}, section={$p['section']}, roll={$p['roll']}.");

                $last7 = $slot['ID'];
                if (strlen($last7) < 7) throw new Exception("Existing student ID is not 7 chars (found: '{$last7}').");

                $enrolledID = build_enrolled_id($device2, $serial3, $last7);

                $stmt = $conn->prepare("SELECT 1 FROM students WHERE ID=? AND deviceID=? AND serialNum=? AND enrolled=1 LIMIT 1");
                $stmt->bind_param("sii", $enrolledID, $p['deviceID'], $p['serialNum']);
                $stmt->execute();
                $already = $stmt->get_result()->fetch_row();
                $stmt->close();
                if ($already) throw new Exception("Student already enrolled with this ID.");

                $conn->begin_transaction();

                $stmt = $conn->prepare("UPDATE students SET ID=?, deviceID=?, serialNum=?, enrolled=1 WHERE class=? AND section=? AND roll=? AND enrolled=0");
                $stmt->bind_param("siiisi", $enrolledID, $p['deviceID'], $p['serialNum'], $p['class'], $p['section'], $p['roll']);
                if (!$stmt->execute() || $stmt->affected_rows !== 1) { $conn->rollback(); throw new Exception("Failed to enroll student."); }
                $stmt->close();

                $t = class_table($p['class']);
                $stmt = $conn->prepare("UPDATE `$t` SET ID=? WHERE section=? AND roll=?");
                $stmt->bind_param("ssi", $enrolledID, $p['section'], $p['roll']);
                if (!$stmt->execute()) { $conn->rollback(); throw new Exception("Failed to sync class table ID."); }
                $stmt->close();

                $stmt = $conn->prepare("SELECT name, phoneNum FROM `$t` WHERE section=? AND roll=?");
                $stmt->bind_param("si", $p['section'], $p['roll']);
                $stmt->execute();
                $info = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $conn->commit();
                $resultType = 'success';
                $resultMsg = "Enrollment successful.";
                $details = [
                    'ID'      => $enrolledID,
                    'class'   => $p['class'],
                    'section' => $p['section'],
                    'roll'    => $p['roll'],
                    'name'    => $info['name'] ?? '',
                    'phone'   => $info['phoneNum'] ?? ''
                ];

            } elseif ($action === 'delete') {
                $enrolledID = $idInput;
                $stmt = $conn->prepare("SELECT ID, class, section, roll FROM students WHERE ID=? AND enrolled=1 LIMIT 1");
                $stmt->bind_param("s", $enrolledID);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$row) throw new Exception("Active enrollment not found for given ID.");

                $class   = (int)$row['class'];
                $section = $row['section'];
                $roll    = (int)$row['roll'];
                if (!ensure_class_table_exists($conn, $class)) throw new Exception("Class table " . class_table($class) . " does not exist.");

                if (strlen($enrolledID) < 12) throw new Exception("Given ID is not a 12-char enrolled ID.");
                $last7 = substr($enrolledID, 5);

                $conn->begin_transaction();
                $stmt = $conn->prepare("UPDATE students SET ID=?, deviceID=NULL, serialNum=NULL, enrolled=0 WHERE class=? AND section=? AND roll=? AND enrolled=1");
                $stmt->bind_param("sisi", $last7, $class, $section, $roll);
                if (!$stmt->execute() || $stmt->affected_rows !== 1) { $conn->rollback(); throw new Exception("Failed to update students."); }
                $stmt->close();

                $t = class_table($class);
                $stmt = $conn->prepare("UPDATE `$t` SET ID=? WHERE ID=?");
                $stmt->bind_param("ss", $last7, $enrolledID);
                if (!$stmt->execute()) { $conn->rollback(); throw new Exception("Failed to sync class table ID."); }
                $stmt->close();

                $stmt = $conn->prepare("SELECT name, phoneNum FROM `$t` WHERE section=? AND roll=?");
                $stmt->bind_param("si", $section, $roll);
                $stmt->execute();
                $info = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $conn->commit();
                $resultType = 'success';
                $resultMsg  = "Enrollment removed.";
                $details = [
                    'old_ID'  => $enrolledID,
                    'new_ID'  => $last7,
                    'class'   => $class,
                    'section' => $section,
                    'roll'    => $roll,
                    'name'    => $info['name'] ?? '',
                    'phone'   => $info['phoneNum'] ?? ''
                ];

            } elseif ($action === 'search') {
                $deviceID = intval(substr($idInput, 0, 2));
                $serialNum = intval(substr($idInput, 2));
                $id = $idInput;

                // Step 1: Check if enrolled student exists
                $stmt = $conn->prepare("SELECT class, section, roll FROM Students WHERE deviceID = ? AND serialNum = ? AND enrolled = 1");
                $stmt->bind_param("ii", $deviceID, $serialNum);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $student = $result->fetch_assoc();
                    $class = $student['class'];
                    $classTable = "class" . $class;
                    $section = $student['section'];
                    $roll = $student['roll'];

                    // Step 2: Get class time information
                    $stmt = $conn->prepare("SELECT time_in_start, time_in_end, time_out_start, time_out_end FROM class_times WHERE class = ? AND section = ?");
                    $stmt->bind_param("is", $class, $section);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        $classTime = $result->fetch_assoc();
                        $timeInStart = $classTime['time_in_start'];
                        $timeInEnd = $classTime['time_in_end'];
                        $timeOutStart = $classTime['time_out_start'];
                        $timeOutEnd = $classTime['time_out_end'];

                        // Step 3: Check if attendance already marked for the time range
                        $currentTime = date('H:i:s'); // Get current time

                        // Check for time_in
                        if ($currentTime >= $timeInStart && $currentTime <= $timeInEnd) {
                            // Check if 'time_in' is already marked
                            $stmt = $conn->prepare("SELECT status FROM attendance WHERE ID = ? AND class = ? AND section = ? AND date = ? AND status = 'present'");
                            $stmt->bind_param("siis", $id, $class, $section, date('Y-m-d'));
                            $stmt->execute();
                            $result = $stmt->get_result();

                            if ($result->num_rows > 0) {
                                echo json_encode(["status" => "Failed", "message" => "Attendance Already marked"]);
                                $stmt->close();
                                exit;
                            } else {
                                // Mark attendance as 'present' for the first valid time_in
                                $stmt = $conn->prepare("INSERT INTO attendance (ID, class, section, roll, date, time_in, status) VALUES (?, ?, ?, ?, ?, ?, 'present')");
                                $stmt->bind_param("siisss", $id, $class, $section, $roll, date('Y-m-d'), $currentTime);
                                $stmt->execute();

                                echo json_encode(["status" => "Successful", "message" => "Attendance marked as 'present'"]);
                                $stmt->close();
                                exit;
                            }
                        }

                        // Check for time_out
                        if ($currentTime >= $timeOutStart && $currentTime <= $timeOutEnd) {
                            // Check if 'time_out' is already marked
                            $stmt = $conn->prepare("SELECT status FROM attendance WHERE ID = ? AND class = ? AND section = ? AND date = ? AND status = 'absent'");
                            $stmt->bind_param("siis", $id, $class, $section, date('Y-m-d'));
                            $stmt->execute();
                            $result = $stmt->get_result();

                            if ($result->num_rows > 0) {
                                echo json_encode(["status" => "Failed", "message" => "Attendance Already marked"]);
                                $stmt->close();
                                exit;
                            } else {
                                // Mark attendance as 'absent' for the first valid time_out
                                $stmt = $conn->prepare("INSERT INTO attendance (ID, class, section, roll, date, time_out, status) VALUES (?, ?, ?, ?, ?, ?, 'absent')");
                                $stmt->bind_param("siisss", $id, $class, $section, $roll, date('Y-m-d'), $currentTime);
                                $stmt->execute();

                                echo json_encode(["status" => "Successful", "message" => "Attendance marked as 'absent'"]);
                                $stmt->close();
                                exit;
                            }
                        }

                        // If time is not within time_in or time_out range
                        echo json_encode(["status" => "Failed", "message" => "Out of allowed time range"]);
                        $stmt->close();
                    } else {
                        echo json_encode(["status" => "Failed", "message" => "Class time records not found"]);
                        $stmt->close();
                    }
                } else {
                    echo json_encode(["status" => "Failed", "message" => "Student not enrolled"]);
                }

                $stmt->close();
            } else {
                throw new Exception("Invalid action. Choose enrollment, delete, or search.");
            }

        } catch (Exception $ex) {
            $resultType = 'error';
            $resultMsg  = $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Ops • Enroll / Delete / Search+Attendance</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  /* Your previous CSS styling here */
</style>
</head>
<body>
  <section class="wrap">
    <header>
      <div class="logo" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" stroke="currentColor" fill="none">
          <path stroke-width="1.6" d="M4 19.5V5.8A2.8 2.8 0 0 1 6.8 3h10.4A2.8 2.8 0 0 1 20 5.8V19c0 .6-.5 1-1.1.9l-7.3-1.4L5 20c-.6.1-1-.3-1-1z"/>
          <path stroke-width="1.6" d="m9 10 2 2 4-4"/>
        </svg>
      </div>
      <div>
        <h1>Student Operations</h1>
        <p class="sub">Enroll / Delete / Search & mark attendance (time-in / time-out)</p>
      </div>
    </header>

    <form method="post">
      <div class="field">
        <label for="id">ID</label>
        <input id="id" name="id" placeholder="e.g. 0100401A0004" required>
      </div>

      <div class="field">
        <label for="action">Action</label>
        <select id="action" name="action" required>
          <option value="">— Select —</option>
          <option value="enrollment">Enrollment</option>
          <option value="delete">Delete</option>
          <option value="search">Search & Mark Attendance</option>
        </select>
      </div>

      <button type="submit">Run</button>
    </form>

    <?php if ($resultMsg !== null): ?>
      <div class="alert <?php echo $resultType === 'success' ? 'success' : 'error'; ?>">
        <?php echo htmlspecialchars($resultMsg); ?>
      </div>

      <?php if (!empty($details)): ?>
        <div class="details">
          <table>
            <thead><tr><th>Field</th><th>Value</th></tr></thead>
            <tbody>
              <?php foreach ($details as $k=>$v): ?>
                <tr>
                  <td><?php echo htmlspecialchars($k); ?></td>
                  <td><?php echo htmlspecialchars((string)$v); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <p class="hint">
      <strong>Enrollment</strong>: Provide raw ID with device(2)+serial(3)+class(2)+section(2)+roll → system expands student ID to 12-char and sets enrolled=1.<br>
      <strong>Delete</strong>: Provide the enrolled 12-char ID → system rolls it back to last 7, clears device/serial, enrolled=0.<br>
      <strong>Search</strong>: Provide current student ID (typically 12-char) → system toggles attendance (first = time-in, second same day = time-out).
    </p>
  </section>
</body>
</html>
