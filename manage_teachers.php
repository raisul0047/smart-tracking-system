<?php
require 'db.php';
require 'functions.php';
require_admin();

$error = '';
$success = '';

// Build class options from existing class tables (class1, class2, ...)
$class_options = [];
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'class%'");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        if (preg_match('/^class(\d{1,2})$/i', $row[0], $m)) {
            $class_options[] = (int)$m[1];
        }
    }
    sort($class_options, SORT_NUMERIC);
} catch (Exception $e) {
    $error = "Could not load class list: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = trim($_POST['name'] ?? '');
    $password       = trim($_POST['password'] ?? '');
    $contact        = trim($_POST['contact'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $assigned_class = trim($_POST['assigned_class'] ?? '');

    if ($name === '' || $password === '') {
        $error = "Name and Password are required.";
    } else {
        try {
            $assigned_param = (ctype_digit($assigned_class) ? (int)$assigned_class : null);

            $stmt = $pdo->prepare("
                INSERT INTO teacher (name, password, contact, email, assigned_class)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    password = VALUES(password),
                    contact = VALUES(contact),
                    email = VALUES(email),
                    assigned_class = VALUES(assigned_class)
            ");
            $stmt->execute([$name, $password, $contact, $email, $assigned_param]);
            $success = "Teacher added/updated successfully.";
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

$teachers = [];
try {
    $teachers = $pdo->query("SELECT * FROM teacher ORDER BY id DESC")
                    ->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = $error ?: ("Failed to fetch teachers: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Manage Teachers • Attendance</title>
<style>
  :root{
    --bg1:#0ea5e9; --bg2:#6366f1; --bg3:#22c55e;
    --card:#ffffffd9; --border:#ffffff7a;
    --text:#0f172a; --muted:#64748b;
    --accent:#10b981; --warn:#f59e0b; --danger:#ef4444; --focus:#3b82f6;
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
    display:flex; align-items:flex-start; justify-content:center;
    padding:28px 16px;
  }
  .wrap{
    width:100%; max-width:1100px;
    background:var(--card); backdrop-filter: blur(10px);
    border:1px solid var(--border); border-radius:var(--radius);
    box-shadow:var(--shadow); padding:24px 22px;
  }
  header{
    display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:14px
  }
  .brand{display:flex; align-items:center; gap:12px}
  .logo{
    width:48px; height:48px; border-radius:14px; display:grid; place-items:center;
    background:linear-gradient(145deg,#fff,#ffffff95); box-shadow:0 6px 18px #00000022;
  }
  header h1{margin:0; font-size:1.25rem}
  .sub{margin:2px 0 0; color:var(--muted); font-size:.95rem}

  .alert{border-radius:10px; padding:10px 12px; margin:10px 0; font-size:.95rem}
  .alert.error{background:#fee2e2; color:#7f1d1d; border:1px solid #fecaca}
  .alert.ok{background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0}
  .note{margin:6px 0 0; font-size:.9rem; color:#0f172a98}

  /* Card */
  .card{
    background:#fff; border:1px solid #e7eef8; border-radius:14px; padding:16px;
    box-shadow:0 8px 22px rgba(2,6,23,.08); margin-bottom:16px;
  }
  .card h2{margin:0 0 8px; font-size:1.05rem}
  .hint{font-size:.86rem; color:var(--muted)}

  /* Form layout inside card */
  form .row{display:grid; gap:12px; grid-template-columns:1fr 1fr}
  @media (max-width:700px){ form .row{grid-template-columns:1fr} }
  .field{display:flex; flex-direction:column; gap:6px}
  label{font-size:.92rem; font-weight:600}
  input, select{
    padding:12px 14px; border-radius:12px; border:1px solid #dbe3f0; background:#fff; font-size:15px;
    outline:none; transition:border-color .15s, box-shadow .15s;
  }
  input:focus, select:focus{border-color:var(--focus); box-shadow:0 0 0 4px rgba(59,130,246,.18)}
  .btns{display:flex; gap:12px; flex-wrap:wrap; margin-top:8px}
  .btn{
    appearance:none; border:none; cursor:pointer; border-radius:12px; padding:12px 16px; font-weight:800;
    transition:transform .1s ease, box-shadow .15s ease;
    text-align:center; text-decoration:none;
  }
  .btn.primary{
    background:linear-gradient(135deg,#34d399,#10b981);
    color:#fff;
    box-shadow:0 10px 24px rgba(16,185,129,.28);
  }
  .btn.primary:hover{transform:translateY(-1px); box-shadow:0 14px 30px rgba(16,185,129,.34)}
  .btn.ghost{
    background:#fff; color:#0b1220; border:1px solid #e2e8f0; box-shadow:none;
  }
  .btn.ghost:hover{background:#f9fafb; border-color:#cbd5e1}

  /* Table */
  .table-wrap{
    overflow:auto; border-radius:12px; border:1px solid #e7eef8; background:#fff;
  }
  table{width:100%; border-collapse:collapse; min-width:720px}
  th, td{padding:12px 10px; border-bottom:1px solid #eef2f7; text-align:left; font-size:.96rem}
  th{background:#f7fafc; color:#0f172a; position:sticky; top:0; z-index:1}
  tr:hover td{background:#fafcff}
  .pwd{letter-spacing:.25em}
  .footer-links{display:flex; justify-content:space-between; margin-top:16px; font-size:.92rem}
  .footer-links a{text-decoration:none; color:#0b62ff}
  .footer-links a:hover{text-decoration:underline}
</style>
</head>
<body>
  <section class="wrap">
    <header>
      <div class="brand">
        <div class="logo" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-width="1.7" d="M4 19.5V5.8A2.8 2.8 0 0 1 6.8 3h10.4A2.8 2.8 0 0 1 20 5.8V19c0 .6-.5 1-1.1.9l-7.3-1.4L5 20c-.6.1-1-.3-1-1z"/>
            <path stroke-width="1.7" d="m9 10 1.8 1.8L15 7.6"/>
          </svg>
        </div>
        <div>
          <h1>Manage Teachers</h1>
          <p class="sub">Add or update teacher accounts and assign a class.</p>
        </div>
      </div>
    </header>

    <?php if ($error): ?>
      <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert ok"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <p class="note">Note: Passwords are stored in plain text in your current schema. Consider hashing later for security.</p>

    <!-- FORM CARD (top) -->
    <section class="card" aria-labelledby="formTitle">
      <h2 id="formTitle">Add / Update Teacher</h2>
      <p class="hint">If a teacher with the same <strong>name</strong> exists (unique constraint), their info will be updated.</p>

      <form method="POST" autocomplete="off">
        <div class="row">
          <div class="field">
            <label for="name">Name *</label>
            <input id="name" name="name" required placeholder="Teacher full name"/>
          </div>

          <div class="field">
            <label for="password">Password *</label>
            <input id="password" name="password" required placeholder="Password"/>
          </div>

          <div class="field">
            <label for="contact">Contact</label>
            <input id="contact" name="contact" placeholder="e.g., 017XXXXXXXX"/>
          </div>

          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="e.g., name@example.com"/>
          </div>

          <div class="field">
            <label for="assigned_class">Assigned Class</label>
            <select id="assigned_class" name="assigned_class">
              <option value="">— None —</option>
              <?php foreach ($class_options as $c): ?>
                <option value="<?php echo (int)$c; ?>">Class <?php echo (int)$c; ?></option>
              <?php endforeach; ?>
            </select>
            <span class="hint">Choose a class from existing class tables.</span>
          </div>
        </div>

        <div class="btns">
          <button class="btn primary" type="submit">Add / Update</button>
        </div>
      </form>
    </section>

    <!-- LIST CARD (below form, full width) -->
    <section class="card" aria-labelledby="listTitle">
      <h2 id="listTitle">Teachers List</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:60px">ID</th>
              <th>Name</th>
              <th>Password</th>
              <th>Contact</th>
              <th>Email</th>
              <th style="width:110px">Class</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$teachers): ?>
              <tr><td colspan="6" style="text-align:center; color:#64748b;">No teachers found.</td></tr>
            <?php else: ?>
              <?php foreach($teachers as $t): ?>
                <tr>
                  <td><?php echo (int)$t['id']; ?></td>
                  <td><?php echo htmlspecialchars($t['name']); ?></td>
                  <td class="pwd">
                    <?php
                      $len = strlen($t['password'] ?? '');
                      echo $len ? str_repeat('•', max(6, $len)) : '';
                    ?>
                  </td>
                  <td><?php echo htmlspecialchars($t['contact'] ?? ''); ?></td>
                  <td><?php echo htmlspecialchars($t['email'] ?? ''); ?></td>
                  <td><?php echo $t['assigned_class'] !== null ? (int)$t['assigned_class'] : '-'; ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <div class="footer-links">
      <a href="dashboard.php">← Back to Dashboard</a>
      <a href="help.php">Help (বাংলা)</a>
    </div>
  </section>
</body>
</html>
