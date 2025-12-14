<?php
require 'db.php';
require 'functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
         // ✅ start session first
require_admin();          // then check admin

$error = '';
$success = '';

// STEP 1 submission: insert into universal students table
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step1'])) {
    $classRaw = $_POST['class'] ?? '';
    $sectionRaw = $_POST['section'] ?? '';
    $rollRaw = $_POST['roll'] ?? '';

    $class2 = normalize_class_input($classRaw);
    $section2 = normalize_section_input($sectionRaw);
    $roll3 = normalize_roll_input($rollRaw);

    if (!$class2 || !$section2 || !$roll3) {
        $error = "Invalid class/section/roll format.";
    } else {
        $studentID = build_student_id($class2, $section2, $roll3);
        $classNum = (int)$class2;

        try {
            $pdo->beginTransaction();

            // check duplicate
            $stmt = $pdo->prepare("SELECT 1 FROM students WHERE ID=? LIMIT 1");
            $stmt->execute([$studentID]);
            if ($stmt->fetchColumn()) throw new Exception("Student ID already exists.");

            // insert into students
            $ins = $pdo->prepare("INSERT INTO students
                (ID, deviceID, serialNum, class, section, roll, enrolled)
                VALUES (?, NULL, NULL, ?, ?, ?, 0)");
            $ins->execute([$studentID, $classNum, $section2, (int)$roll3]);

            $pdo->commit();

            // store for step 2
            $_SESSION['step1_student'] = [
                'studentID' => $studentID,
                'classNum' => $classNum,
                'section2' => $section2,
                'roll3' => $roll3
            ];

            header("Location: enroll_student.php?step=2");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// STEP 2 submission: insert/update classN table
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2'])) {
    if (!isset($_SESSION['step1_student'])) {
        $error = "Step 1 not completed.";
    } else {
        $step1 = $_SESSION['step1_student'];
        $studentID = $step1['studentID'];
        $classNum = $step1['classNum'];
        $section2 = $step1['section2'];
        $roll3 = $step1['roll3'];
        $tname = class_table_name_from_class2(str_pad($classNum,2,'0','0'));

        $name = trim($_POST['name'] ?? '');
        $fathersName = trim($_POST['fathersName'] ?? '');
        $mothersName = trim($_POST['mothersName'] ?? '');
        $phoneNum = trim($_POST['phoneNum'] ?? '');

        if (!$name) {
            $error = "Student name is required.";
        } else {
            try {
                // ensure class table exists (DDL outside transaction)
                ensure_class_table($pdo, $classNum);

                // transaction for insert/update
                $pdo->beginTransaction();

                $insClass = $pdo->prepare("INSERT INTO `$tname`
                    (ID, section, roll, name, fathersName, mothersName, phoneNum)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        name=VALUES(name),
                        fathersName=VALUES(fathersName),
                        mothersName=VALUES(mothersName),
                        phoneNum=VALUES(phoneNum)");
                $insClass->execute([$studentID, $section2, (int)$roll3, $name, $fathersName, $mothersName, $phoneNum]);

                $pdo->commit();

                // clear step1 session & redirect to Step 1
                unset($_SESSION['step1_student']);
                header("Location: enroll_student.php?step=1&success=1");
                exit;

            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

// FETCH AVAILABLE CLASSES (tables that exist in database)
$available_classes = [];
try {
    $result = $pdo->query("SHOW TABLES LIKE 'class%'");
    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        $table_name = $row[0];
        if (preg_match('/^class(\d+)$/', $table_name, $matches)) {
            $class_num = (int)$matches[1];
            $available_classes[] = $class_num;
        }
    }
    sort($available_classes);
} catch (Exception $e) {
    // If query fails, keep empty array
}

// FETCH SECTIONS FOR A CLASS (via AJAX)
if (isset($_GET['action']) && $_GET['action'] === 'get_sections') {
    header('Content-Type: application/json');
    $classNum = (int)($_GET['class'] ?? 0);
    
    if ($classNum < 1 || $classNum > 99) {
        echo json_encode(['sections' => []]);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT section_id, section_name FROM sections WHERE class = ? ORDER BY section_id ASC");
        $stmt->execute([$classNum]);
        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['sections' => $sections]);
    } catch (Exception $e) {
        echo json_encode(['sections' => []]);
    }
    exit;
}

// STEP determination
$step = 1; // default Step 1
if (isset($_GET['step']) && $_GET['step'] == 2 && isset($_SESSION['step1_student'])) {
    $step = 2;
}

// Show success message after Step 2 completion
if (isset($_GET['success'])) $success = "Student enrolled successfully!";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Enroll Student • Attendance</title>
  <style>
    :root{
      --bg1:#0ea5e9; --bg2:#6366f1; --bg3:#22c55e;
      --card:#ffffffd9; --border:#ffffff7a;
      --text:#0f172a; --muted:#64748b;
      --accent:#10b981; --warn:#f59e0b; --danger:#ef4444;
      --radius:18px; --shadow:0 14px 40px rgba(2,6,23,.18);
    }
    *{box-sizing:border-box}
    body{
      margin:0; min-height:100vh;
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
      color:var(--text);
      background:
        radial-gradient(900px 500px at -10% -10%, #ffffff22, transparent 60%),
        radial-gradient(900px 500px at 110% 10%, #ffffff1a, transparent 60%),
        linear-gradient(120deg,var(--bg1), var(--bg2) 55%, var(--bg3));
      display:flex; align-items:center; justify-content:center;
      padding:28px 16px;
    }
    .wrap{
      width:100%; max-width:780px;
      background:var(--card); backdrop-filter: blur(10px);
      border:1px solid var(--border); border-radius:var(--radius);
      box-shadow:var(--shadow); padding:24px 22px;
    }
    header{display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:10px}
    header h1{margin:0; font-size:1.3rem}
    .sub{margin:2px 0 0; color:var(--muted); font-size:.95rem}

    /* Step pills */
    .steps{display:flex; gap:8px; margin:10px 0 18px; flex-wrap:wrap}
    .pill{
      padding:8px 12px; border-radius:999px; border:1px solid #e2e8f0;
      background:#fff; font-weight:700; font-size:.9rem; color:#0b1220; opacity:.7;
    }
    .pill.active{background:linear-gradient(135deg,#34d399,#10b981); color:#fff; border-color:transparent; opacity:1}

    /* Alerts */
    .alert{border-radius:10px; padding:10px 12px; margin:8px 0; font-size:.95rem}
    .alert.error{background:#fee2e2; color:#7f1d1d; border:1px solid #fecaca}
    .alert.ok{background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0}

    form{margin-top:8px}
    .grid{display:grid; gap:14px; grid-template-columns:1fr 1fr}
    .grid-1{grid-template-columns:1fr}
    @media (max-width:600px){ .grid{grid-template-columns:1fr} }

    .field{display:flex; flex-direction:column; gap:6px}
    label{font-size:.9rem; font-weight:600}
    input{
      padding:12px 14px; border-radius:12px; border:1px solid #dbe3f0; background:#fff; font-size:15px;
      outline:none; transition:border-color .15s, box-shadow .15s;
    }
    input:focus{border-color:#3b82f6; box-shadow:0 0 0 4px rgba(59,130,246,.18)}
    
    select {
      padding: 12px 14px;
      border-radius: 12px;
      border: 1px solid #dbe3f0;
      background: #fff;
      font-size: 15px;
      outline: none;
      transition: border-color .15s, box-shadow .15s;
      cursor: pointer;
    }
    
    select:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 4px rgba(59, 130, 246, .18);
    }

    .hint{font-size:.86rem; color:var(--muted)}
    .btns{display:flex; gap:12px; flex-wrap:wrap; margin-top:10px}
    .btn{
      appearance:none; border:none; cursor:pointer; border-radius:12px; padding:12px 16px; font-weight:800;
      background:linear-gradient(135deg,#34d399,#10b981); color:#fff; box-shadow:0 10px 24px rgba(16,185,129,.28);
      transition:transform .1s ease, box-shadow .15s ease;
    }
    .btn:hover{transform:translateY(-1px); box-shadow:0 14px 30px rgba(16,185,129,.34)}
    .ghost{background:#fff; color:#0b1220; border:1px solid #e2e8f0}

    .preview{
      margin:10px 0 0; padding:10px 12px; background:#ffffff; border:1px dashed #e2e8f0; border-radius:10px;
      font-size:.95rem;
    }

    .footer-links{display:flex; justify-content:space-between; margin-top:14px; font-size:.92rem}
    .footer-links a{text-decoration:none; color:#0b62ff}
    .footer-links a:hover{text-decoration:underline}
  </style>
</head>
<body>
  <section class="wrap">
    <header>
      <div>
        <h1>Enroll Student</h1>
        <p class="sub">Create a student ID, then add the student’s details.</p>
      </div>
      <div class="steps" aria-label="Steps">
        <span class="pill <?php echo $step===1?'active':''; ?>">Step 1: ID</span>
        <span class="pill <?php echo $step===2?'active':''; ?>">Step 2: Details</span>
      </div>
    </header>

    <?php if ($error): ?>
      <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert ok"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($step == 1): ?>
      <form method="POST" autocomplete="off">
        <input type="hidden" name="step1" value="1">
        <div class="grid">
          <div class="field">
            <label for="class">Class</label>
            <select id="class" name="class" required>
              <option value="">-- Select Class --</option>
              <?php foreach ($available_classes as $classNum): ?>
                <option value="<?php echo $classNum; ?>">Class <?php echo $classNum; ?></option>
              <?php endforeach; ?>
            </select>
            <span class="hint">Select a class from the list</span>
          </div>

          <div class="field">
            <label for="section">Section</label>
            <select id="section" name="section" required>
              <option value="">-- Select Section --</option>
            </select>
            <span class="hint">Section will populate after selecting a class</span>
          </div>

          <div class="field">
            <label for="roll">Roll</label>
            <input id="roll" name="roll" required placeholder="e.g., 20" inputmode="numeric" pattern="[0-9]{1,3}" />
            <span class="hint">Numeric only. Example: 7, 20, 105</span>
          </div>
        </div>

        <div class="btns">
          <button class="btn" type="submit">Next</button>
          <a class="btn ghost" href="dashboard.php">Cancel</a>
        </div>
      </form>

      <?php if (!empty($_SESSION['step1_student'])): ?>
        <div class="preview">
          <strong>Last generated Student ID:</strong>
          <?php echo htmlspecialchars($_SESSION['step1_student']['studentID']); ?>  
          (Class <?php echo (int)$_SESSION['step1_student']['classNum']; ?>, Section <?php echo htmlspecialchars($_SESSION['step1_student']['section2']); ?>, Roll <?php echo htmlspecialchars($_SESSION['step1_student']['roll3']); ?>)
        </div>
      <?php endif; ?>

    <?php elseif ($step == 2): ?>
      <form method="POST" autocomplete="off">
        <input type="hidden" name="step2" value="1">
        <div class="grid grid-1">
          <div class="field">
            <label>Student ID</label>
            <input value="<?php echo htmlspecialchars($_SESSION['step1_student']['studentID']); ?>" disabled />
            <span class="hint">Generated from Class + Section + Roll</span>
          </div>
        </div>

        <div class="grid">
          <div class="field">
            <label for="name">Name</label>
            <input id="name" name="name" required placeholder="Student full name" />
          </div>

          <div class="field">
            <label for="phoneNum">Phone Number</label>
            <input id="phoneNum" name="phoneNum" placeholder="e.g., 017XXXXXXXX" />
          </div>

          <div class="field">
            <label for="fathersName">Father's Name</label>
            <input id="fathersName" name="fathersName" placeholder="Father's name" />
          </div>

          <div class="field">
            <label for="mothersName">Mother's Name</label>
            <input id="mothersName" name="mothersName" placeholder="Mother's name" />
          </div>
        </div>

        <div class="btns">
          <button class="btn" type="submit">Enroll Student</button>
          <a class="btn ghost" href="enroll_student.php?step=1">← Back to Step 1</a>
        </div>
      </form>
    <?php endif; ?>

    <div class="footer-links">
      <a href="dashboard.php">← Back to Dashboard</a>
      <a href="help.php">Help (বাংলা)</a>
    </div>
  </section>

  <script>
    // Handle dynamic section loading when class is selected
    const classSelect = document.getElementById('class');
    const sectionSelect = document.getElementById('section');

    if (classSelect && sectionSelect) {
      classSelect.addEventListener('change', async function() {
        const classNum = this.value;
        
        // Reset section dropdown
        sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';
        
        if (!classNum) {
          return;
        }

        try {
          const response = await fetch('enroll_student.php?action=get_sections&class=' + encodeURIComponent(classNum));
          const data = await response.json();
          
          if (data.sections && data.sections.length > 0) {
            data.sections.forEach(section => {
              const option = document.createElement('option');
              option.value = section.section_id;
              option.textContent = section.section_id + ' - ' + section.section_name;
              sectionSelect.appendChild(option);
            });
          } else {
            sectionSelect.innerHTML += '<option value="">No sections available for this class</option>';
          }
        } catch (error) {
          console.error('Error loading sections:', error);
          sectionSelect.innerHTML += '<option value="">Error loading sections</option>';
        }
      });
    }
  </script>
</body>
</html>
