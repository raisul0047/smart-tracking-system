<?php
/**
 * Add New Class and Sections
 * 
 * Creates class tables and manages section information
 */

require 'db.php';
require 'functions.php';
require_admin();

$error = '';
$success = '';
$created_class = null;
$sections = [];

// ============================================================================
// CREATE CLASS TABLE
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_class'])) {
    $classRaw = trim($_POST['class'] ?? '');

    // Validate class input: must be integer 1-99
    if (!ctype_digit($classRaw) || (int)$classRaw < 1 || (int)$classRaw > 99) {
        $error = "Invalid class number. Must be 1-99.";
    } else {
        $classNum = (int)$classRaw;
        $tname = 'class' . $classNum;

        try {
            // Check if table already exists
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$tname]);
            if ($stmt->fetchColumn()) {
                $error = "Table '$tname' already exists.";
            } else {
                // Create class table
                $sql = "CREATE TABLE `$tname` (
                    ID varchar(12) DEFAULT NULL,
                    section varchar(25) NOT NULL,
                    roll int NOT NULL,
                    name varchar(50) DEFAULT NULL,
                    fathersName varchar(50) DEFAULT NULL,
                    mothersName varchar(50) DEFAULT NULL,
                    phoneNum varchar(25) DEFAULT NULL,
                    PRIMARY KEY (section, roll),
                    KEY ID (ID),
                    CONSTRAINT {$tname}_ibfk_1 FOREIGN KEY (ID) REFERENCES students(ID)
                        ON UPDATE CASCADE ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

                $pdo->exec($sql);
                $_SESSION['class_success'] = "Class table '$tname' created successfully! Now add sections below.";
                header("Location: add_class.php?class=" . $classNum);
                exit;
            }
        } catch (Exception $e) {
            $error = "Error creating class table: " . $e->getMessage();
        }
    }
}

// ============================================================================
// CREATE SECTION
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_section'])) {
    $classNum = (int)($_POST['section_class'] ?? 0);
    $sectionId = strtoupper(trim($_POST['section_id'] ?? ''));
    $sectionName = trim($_POST['section_name'] ?? '');

    // Validation
    if ($classNum < 1 || $classNum > 99) {
        $error = "Invalid class number.";
    } elseif (!preg_match('/^[A-Z][0-9]$/', $sectionId)) {
        $error = "Invalid section ID format. Use format like A0, B1, C2 (letter + digit).";
    } elseif (empty($sectionName)) {
        $error = "Section name cannot be empty.";
    } else {
        try {
            // Check if section already exists
            $check = $pdo->prepare("SELECT id FROM sections WHERE class = ? AND section_id = ?");
            $check->execute([$classNum, $sectionId]);

            if ($check->rowCount() > 0) {
                $error = "Section '$sectionId' already exists for class $classNum.";
            } else {
                // Insert section
                $insert = $pdo->prepare("INSERT INTO sections (class, section_id, section_name) VALUES (?, ?, ?)");
                $insert->execute([$classNum, $sectionId, $sectionName]);
                $_SESSION['section_success'] = "Section '$sectionId' ($sectionName) added successfully!";
                header("Location: add_class.php?class=" . $classNum);
                exit;
            }
        } catch (Exception $e) {
            $error = "Error creating section: " . $e->getMessage();
        }
    }
}

// ============================================================================
// FETCH SECTIONS FOR SELECTED CLASS
// ============================================================================

$selected_class = null;
if (isset($_GET['class'])) {
    $selected_class = (int)$_GET['class'];
    if ($selected_class >= 1 && $selected_class <= 99) {
        $stmt = $pdo->prepare("SELECT * FROM sections WHERE class = ? ORDER BY section_id ASC");
        $stmt->execute([$selected_class]);
        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$section_success = $_SESSION['section_success'] ?? '';
unset($_SESSION['section_success']);

$class_success = $_SESSION['class_success'] ?? '';
unset($_SESSION['class_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Manage Classes & Sections • Attendance</title>
    <style>
        :root {
            --bg1: #0ea5e9;
            --bg2: #6366f1;
            --bg3: #22c55e;
            --card: #ffffffd9;
            --border: #ffffff7a;
            --text: #0f172a;
            --muted: #64748b;
            --accent: #10b981;
            --warn: #f59e0b;
            --danger: #ef4444;
            --focus: #3b82f6;
            --radius: 18px;
            --shadow: 0 14px 40px rgba(2, 6, 23, .18);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--text);
            background:
                radial-gradient(900px 500px at -10% -10%, #ffffff22, transparent 60%),
                radial-gradient(900px 500px at 110% 10%, #ffffff1a, transparent 60%),
                linear-gradient(120deg, var(--bg1), var(--bg2) 55%, var(--bg3));
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px;
        }

        .wrap {
            width: 100%;
            max-width: 900px;
            background: var(--card);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 24px 22px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: linear-gradient(145deg, #fff, #ffffff95);
            box-shadow: 0 6px 18px #00000022;
        }

        header h1 {
            margin: 0;
            font-size: 1.25rem;
        }

        .sub {
            margin: 2px 0 0;
            color: var(--muted);
            font-size: .95rem;
        }

        .alert {
            border-radius: 10px;
            padding: 12px 14px;
            margin: 10px 0;
            font-size: .95rem;
            border-left: 4px solid;
        }

        .alert.error {
            background: #fee2e2;
            color: #7f1d1d;
            border-color: #ef4444;
        }

        .alert.ok {
            background: #ecfdf5;
            color: #065f46;
            border-color: #10b981;
        }

        .sections-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }

        @media (max-width: 800px) {
            .sections-container {
                grid-template-columns: 1fr;
            }
        }

        .section-form {
            background: #f8fafb;
            padding: 20px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
        }

        .section-list {
            background: #f8fafb;
            padding: 20px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
        }

        .section-form h3,
        .section-list h3 {
            margin-top: 0;
            color: #1e40af;
            font-size: 1.1rem;
        }

        form {
            margin-top: 8px;
        }

        .grid {
            display: grid;
            gap: 14px;
            grid-template-columns: 1fr 1fr;
        }

        @media (max-width: 600px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        label {
            font-size: .92rem;
            font-weight: 600;
        }

        input,
        select {
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #dbe3f0;
            background: #fff;
            font-size: 15px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        input:focus,
        select:focus {
            border-color: var(--focus);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .18);
        }

        .hint {
            font-size: .86rem;
            color: var(--muted);
        }

        .btns {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 16px;
        }

        .btn {
            appearance: none;
            border: none;
            cursor: pointer;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 800;
            background: linear-gradient(135deg, #34d399, #10b981);
            color: #fff;
            box-shadow: 0 10px 24px rgba(16, 185, 129, .28);
            transition: transform .1s ease, box-shadow .15s ease;
            font-size: 0.95rem;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 30px rgba(16, 185, 129, .34);
        }

        .btn.secondary {
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
            box-shadow: 0 10px 24px rgba(59, 130, 246, .28);
        }

        .btn.secondary:hover {
            box-shadow: 0 14px 30px rgba(59, 130, 246, .34);
        }

        .btn.danger {
            background: linear-gradient(135deg, #f87171, #ef4444);
            box-shadow: 0 10px 24px rgba(239, 68, 68, .28);
        }

        .btn.danger:hover {
            box-shadow: 0 14px 30px rgba(239, 68, 68, .34);
        }

        .section-item {
            background: #fff;
            padding: 12px 14px;
            border-radius: 10px;
            border-left: 4px solid var(--accent);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        }

        .section-info {
            flex: 1;
        }

        .section-id {
            font-weight: 700;
            color: #0f172a;
            font-size: 1rem;
        }

        .section-name {
            font-size: 0.9rem;
            color: var(--muted);
            margin-top: 2px;
        }

        .preview {
            margin: 12px 0 0;
            padding: 10px 12px;
            background: #ffffff;
            border: 1px dashed #e2e8f0;
            border-radius: 10px;
            font-size: .95rem;
        }

        .no-sections {
            text-align: center;
            color: var(--muted);
            padding: 20px;
            font-size: 0.95rem;
        }

        .footer-links {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            font-size: .92rem;
        }

        .footer-links a {
            text-decoration: none;
            color: #0b62ff;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <section class="wrap">
        <header>
            <div class="brand">
                <div class="logo" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path stroke-width="1.7" d="M4 19.5V5.8A2.8 2.8 0 0 1 6.8 3h10.4A2.8 2.8 0 0 1 20 5.8V19c0 .6-.5 1-1.1.9l-7.3-1.4L5 20c-.6.1-1-.3-1-1z"/>
                    </svg>
                </div>
                <div>
                    <h1>Manage Classes & Sections</h1>
                    <p class="sub">Create class tables and organize sections with names.</p>
                </div>
            </div>
        </header>

        <?php if ($error): ?>
            <div class="alert error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert ok">✓ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($section_success): ?>
            <div class="alert ok">✓ <?php echo htmlspecialchars($section_success); ?></div>
        <?php endif; ?>

        <!-- CREATE CLASS FORM -->
        <section class="section-form">
            <h3>📚 Step 1: Create New Class Table</h3>
            <form method="POST" autocomplete="off">
                <div class="grid">
                    <div class="field">
                        <label for="class">Class Number</label>
                        <input id="class" type="text" name="class" required placeholder="e.g., 4" inputmode="numeric" pattern="[0-9]{1,2}"/>
                        <span class="hint">Numeric only: 1-99</span>
                    </div>

                    <div class="field">
                        <label>Table Name (preview)</label>
                        <input id="tname" type="text" value="class" disabled/>
                        <span class="hint">Auto-generated from class number</span>
                    </div>
                </div>

                <div class="btns">
                    <button class="btn" name="create_class" type="submit">Create Class Table</button>
                </div>
            </form>

            <?php
            if (!empty($_POST['class']) && ctype_digit($_POST['class'])) {
                $cn = (int)$_POST['class'];
                if ($cn >= 1 && $cn <= 99) {
                    $preview = 'class' . $cn;
                    echo '<div class="preview"><strong>Will create:</strong> ' . htmlspecialchars($preview) . '</div>';
                }
            }
            ?>
        </section>

        <!-- SECTIONS MANAGEMENT -->
        <section class="sections-container">
            <section class="section-form">
                <h3>🏷️ Step 2: Add Sections</h3>

                <?php if ($selected_class): ?>
                    <p style="color: var(--muted); margin: 0 0 15px; font-size: 0.95rem;">
                        Creating sections for <strong>Class <?php echo $selected_class; ?></strong>
                    </p>

                    <form method="POST" autocomplete="off">
                        <input type="hidden" name="section_class" value="<?php echo $selected_class; ?>">

                        <div class="grid">
                            <div class="field">
                                <label for="section_id">Section ID</label>
                                <input id="section_id" type="text" name="section_id" required placeholder="e.g., A0" pattern="[A-Za-z][0-9]" maxlength="2" style="text-transform: uppercase;"/>
                                <span class="hint">Format: Letter + Digit (e.g., A0, B1)</span>
                            </div>

                            <div class="field">
                                <label for="section_name">Section Name</label>
                                <input id="section_name" type="text" name="section_name" required placeholder="e.g., Science Branch" maxlength="50"/>
                                <span class="hint">Descriptive name for section</span>
                            </div>
                        </div>

                        <div class="btns">
                            <button class="btn secondary" name="create_section" type="submit">Add Section</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="no-sections">
                        <p>👆 First, create a class table above, then it will appear here.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- SECTIONS LIST -->
            <section class="section-list">
                <h3>📋 Sections for Class <?php echo $selected_class ?? '—'; ?></h3>

                <?php if ($selected_class && count($sections) > 0): ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($sections as $section): ?>
                            <div class="section-item">
                                <div class="section-info">
                                    <div class="section-id"><?php echo htmlspecialchars($section['section_name']); ?></div>
                                    <div class="section-name"><?php echo htmlspecialchars($section['section_id']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($selected_class): ?>
                    <div class="no-sections">
                        <p>No sections yet. Add one using the form above.</p>
                    </div>
                <?php else: ?>
                    <div class="no-sections">
                        <p>Create a class first to add sections.</p>
                    </div>
                <?php endif; ?>
            </section>
        </section>

        <div class="footer-links">
            <a href="dashboard.php">← Back to Dashboard</a>
            <a href="help.php">Help (বাংলা)</a>
        </div>
    </section>

    <script>
        // Update the "Table Name (preview)" field as user types
        const classInput = document.getElementById('class');
        const tname = document.getElementById('tname');
        if (classInput && tname) {
            classInput.addEventListener('input', () => {
                const val = classInput.value.replace(/[^0-9]/g, '').slice(0, 2);
                if (val) {
                    tname.value = 'class' + parseInt(val, 10);
                } else {
                    tname.value = 'class';
                }
            });
        }

        // Auto-uppercase section ID
        const sectionIdInput = document.getElementById('section_id');
        if (sectionIdInput) {
            sectionIdInput.addEventListener('input', (e) => {
                e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 2);
            });
        }
    </script>
</body>
</html>
