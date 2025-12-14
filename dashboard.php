<?php
require 'db.php';
require 'functions.php';
require_admin();

// Get today's date
$today = date('Y-m-d');

// Fetch all class tables dynamically (tables starting with 'class')
$classes = [];
$stmt = $pdo->query("SHOW TABLES LIKE 'class%'");
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $classes[] = $row[0]; // e.g., class1, class2, class5
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard • Attendance</title>

  <style>
    :root{
      --bg1:#0ea5e9; --bg2:#6366f1; --bg3:#22c55e;
      --card:#ffffffd9; --border:#ffffff7a;
      --text:#0f172a; --muted:#64748b;
      --present:#10b981; --late:#f59e0b; --absent:#ef4444;
      --radius:18px; --shadow:0 14px 40px rgba(2,6,23,.18);
    }
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
      color:var(--text);
      background:
        radial-gradient(900px 500px at -10% -10%, #ffffff22, transparent 60%),
        radial-gradient(900px 500px at 110% 10%, #ffffff1a, transparent 60%),
        linear-gradient(120deg,var(--bg1), var(--bg2) 55%, var(--bg3));
      min-height:100vh;
      display:flex; flex-direction:column;
    }

    /* Header */
    .topbar{
      position:sticky; top:0; z-index:10;
      backdrop-filter: blur(8px);
      background:linear-gradient(to bottom, #ffffffb0, #ffffff70);
      border-bottom:1px solid #e2e8f0aa;
    }
    .topbar-inner{
      max-width:1200px; margin:0 auto; padding:14px 16px;
      display:flex; align-items:center; gap:14px; justify-content:space-between;
    }
    .brand{
      display:flex; align-items:center; gap:12px;
    }
    .logo{
      width:44px; height:44px; border-radius:12px;
      display:grid; place-items:center;
      background:linear-gradient(145deg,#fff,#ffffff8f);
      box-shadow:0 6px 16px #0000001e;
    }
    .brand h1{margin:0; font-size:1.2rem}
    .brand small{display:block; color:var(--muted); margin-top:2px}

    /* Nav Pills */
    .nav{
      display:flex; flex-wrap:wrap; gap:8px;
    }
    .pill{
      text-decoration:none; color:#0b1220; font-weight:600;
      background:#ffffff; border:1px solid #e2e8f0; border-radius:999px;
      padding:10px 14px; transition:all .15s ease;
      box-shadow:0 6px 16px rgba(2,6,23,.06);
    }
    .pill:hover{transform:translateY(-1px); box-shadow:0 10px 22px rgba(2,6,23,.1)}
    .pill--primary{background:linear-gradient(135deg,#34d399,#10b981); color:#fff; border-color:transparent}

    /* Page container */
    .wrap{
      max-width:1200px; margin:26px auto; padding:0 16px 40px;
      width:100%;
    }

    /* Welcome line */
    .hello{
      color:#fff; font-weight:600; letter-spacing:.2px; margin:8px 0 12px;
      text-shadow:0 1px 2px rgba(0,0,0,.12);
    }

    /* Cards grid */
    .grid{
      display:grid; gap:16px;
      grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    }

    .card{
      background:var(--card);
      backdrop-filter: blur(8px);
      border:1px solid var(--border);
      border-radius:var(--radius);
      box-shadow:var(--shadow);
      padding:18px 16px;
      transition:transform .12s ease, box-shadow .12s ease, border-color .12s ease;
      position:relative;
      overflow:hidden;
    }
    .card::after{
      content:"";
      position:absolute; inset:auto -40% -60% -40%;
      height:120px; background:linear-gradient(90deg, #ffffff80, transparent);
      filter:blur(40px);
      transform:rotate(3deg);
    }
    .card:hover{transform:translateY(-3px); box-shadow:0 20px 44px rgba(2,6,23,.22); border-color:#e2e8f0}

    .card h3{margin:0 0 4px; font-size:1.05rem; letter-spacing:.3px}
    .meta{margin:2px 0 12px; color:var(--muted); font-size:.92rem}

    /* badges / circles */
    .stats{
      display:flex; gap:10px; align-items:center; flex-wrap:wrap;
    }
    .dot{
      display:flex; align-items:center; gap:8px;
      padding:10px 12px; border-radius:14px; background:#fff;
      border:1px solid #e7eef8; font-weight:700; min-width:92px;
      box-shadow:0 6px 16px rgba(2,6,23,.06);
    }
    .circle{
      width:34px; height:34px; border-radius:50%; display:grid; place-items:center; color:#fff; font-weight:800;
      box-shadow:inset 0 0 0 3px #ffffff50;
    }
    .c-present{ background:var(--present); }
    .c-late{ background:var(--late); }
    .c-absent{ background:var(--absent); }

    .go-link{
      position:absolute; inset:auto 14px 14px auto;
      text-decoration:none; font-weight:700; font-size:.9rem;
      color:#0b62ff;
    }
    .go-link:hover{text-decoration:underline}

    /* Empty state */
    .empty{
      background:#ffffffb8; border:1px dashed #e2e8f0; border-radius:12px;
      padding:16px; color:#0b1220; box-shadow:0 6px 16px rgba(2,6,23,.06);
    }

    /* Footer spacer if you have a fixed footer elsewhere */
    .spacer{height:24px}
  </style>
</head>
<body>

  <!-- Top bar -->
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="logo" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-width="1.7" d="M4 19.5V5.8A2.8 2.8 0 0 1 6.8 3h10.4A2.8 2.8 0 0 1 20 5.8V19c0 .6-.5 1-1.1.9l-7.3-1.4L5 20c-.6.1-1-.3-1-1z"/>
            <path stroke-width="1.7" d="m9 10 1.8 1.8L15 7.6"/>
          </svg>
        </div>
        <div>
          <h1>Admin Dashboard</h1>
          <small>Biometric Attendance</small>
        </div>
      </div>

      <nav class="nav" aria-label="Primary">
        <a class="pill" href="enroll_student.php">Enroll Student</a>
        <a class="pill" href="add_class.php">Add Class</a>
        <a class="pill" href="manage_teachers.php">Manage Teachers</a>
        <a class="pill" href="logout.php">Logout</a>
      </nav>
    </div>
  </header>

  <main class="wrap">
    <div class="hello">Welcome, <?php echo htmlspecialchars($_SESSION['admin']); ?>.</div>

    <h2 style="color:#fff; margin:10px 0 16px; text-shadow:0 1px 2px rgba(0,0,0,.12);">Classes Overview (Today)</h2>

    <?php if (empty($classes)): ?>
      <div class="empty">No classes found. Please add a class first.</div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($classes as $table): ?>
          <?php
            // Count total students in this class table
            $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
            $total_students = (int)$stmt->fetchColumn();

            // Extract numeric class number from table name
            preg_match('/\d+/', $table, $matches);
            if (empty($matches)) {
                continue; // skip tables like class_time
            }
            $class_num = (int)$matches[0];

            // Count today's attendance
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE class=? AND date=? AND status='present'");
            $stmt->execute([$class_num, $today]);
            $total_present = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE class=? AND date=? AND status='late'");
            $stmt->execute([$class_num, $today]);
            $total_late = (int)$stmt->fetchColumn();

            $total_absent = max(0, $total_students - $total_present - $total_late);
          ?>
            <a class="card" href="teacher_login.php" aria-label="Open Teacher Login">
            <h3><?php echo htmlspecialchars(strtoupper($table)); ?></h3>
            <div class="meta">Total Students: <strong><?php echo $total_students; ?></strong></div>

            <div class="stats">
              <div class="dot">
                <span class="circle c-present"><?php echo $total_present; ?></span>
                Present
              </div>
              <div class="dot">
                <span class="circle c-late"><?php echo $total_late; ?></span>
                Late
              </div>
              <div class="dot">
                <span class="circle c-absent"><?php echo $total_absent; ?></span>
                Absent
              </div>
            </div>

            <span class="go-link">Open →</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="spacer"></div>
  </main>

  <?php /* If you use a global footer.php, include it here: */ ?>
  <?php if (file_exists('footer.php')) include 'footer.php'; ?>
</body>
</html>
