<?php
require 'db.php';
session_start();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admin WHERE name = ? AND password = ?");
    $stmt->execute([$name, $password]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        $_SESSION['admin'] = $admin['name'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Admin Login • Attendance</title>
<style>
  :root{
    --bg1:#0ea5e9; --bg2:#6366f1; --bg3:#22c55e;
    --card:#ffffffd8; --border:#ffffff7a;
    --text:#0f172a; --muted:#64748b;
    --accent:#10b981; --danger:#ef4444; --focus:#3b82f6;
    --radius:18px; --shadow:0 14px 40px rgba(2,6,23,.22);
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  body{
    margin:0; min-height:100%; font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial;
    color:var(--text);
    background:
      radial-gradient(900px 500px at -10% -10%, #ffffff22, transparent 60%),
      radial-gradient(900px 500px at 110% 10%, #ffffff1a, transparent 60%),
      linear-gradient(120deg,var(--bg1), var(--bg2) 55%, var(--bg3));
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    padding:28px 18px 90px; /* bottom space so fixed footer won't overlap */
    overflow-x:hidden;
  }

  /* Decorative blobs */
  .blob{position:fixed; filter: blur(50px); opacity:.35; z-index:-1; transform: translateZ(0);}
  .b1{ width:380px; height:380px; background:#22c55e; top:-80px; left:-80px; border-radius:50%;}
  .b2{ width:420px; height:420px; background:#0ea5e9; bottom:-120px; right:-120px; border-radius:50%;}

  .card{
    width:100%; max-width:420px; background:var(--card); backdrop-filter: blur(12px);
    border:1px solid var(--border); border-radius:var(--radius); box-shadow:var(--shadow);
    padding:28px 24px;
    animation: pop .35s ease-out both;
  }
  @keyframes pop{from{transform:translateY(8px) scale(.98); opacity:0} to{transform:none; opacity:1}}

  .brand{display:flex; align-items:center; gap:12px; margin-bottom:10px;}
  .logo{
    width:56px; height:56px; border-radius:16px; display:grid; place-items:center;
    background:linear-gradient(145deg,#fff,#ffffff9c); box-shadow:0 6px 20px #00000022;
  }
  .brand h1{font-size:1.28rem; margin:0; color:#0b1220; letter-spacing:.2px}
  .subtitle{margin:.35rem 0 1rem; color:#0b1220cc; font-size:.98rem}

  form{margin-top:10px}
  .field{position:relative; margin:14px 0 18px;}
  .label{font-size:.86rem; color:#0f172a; margin:0 0 6px 6px; display:block; opacity:.85;}
  .input {
  width: 100%;
  padding: 14px 70px 14px 46px; /* 👈 70px on right for toggle, 46px on left for icon */
  border-radius: 12px;
  border: 1px solid #dbe3f0;
  background: #fff;
  font-size: 15.5px;
  outline: none;
  transition: border-color .15s, box-shadow .15s, background .15s;
}
  .input:focus{border-color:var(--focus); box-shadow:0 0 0 4px rgba(59,130,246,.18);}

  /* FIX: icon stays inside the field and doesn't overlap text */
 /* Only position icons inside input fields */
.field .icon-left{
  position:absolute;
  left:14px;
  top:65%;
  transform:translateY(-50%);
  width:20px;
  height:20px;
  opacity:.7;
  pointer-events:none;
}

/* Keep the logo SVG normal so it won't jump to the label */
.brand .logo svg{
  position:static;
  transform:none;
  width:28px;
  height:28px;
  opacity:.9;
}

  .toggle {
  position: absolute;
  right: 14px;   /* a bit more breathing space */
  top: 70%;
  transform: translateY(-50%);
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  color: #0f172a;
  padding: 4px 10px;
  border-radius: 8px;
  font-size: .8rem;
  cursor: pointer;
  transition: background .2s, border-color .2s;
}

.toggle:hover {
  background: #e2e8f0;
  border-color: #cbd5e1;
}


  .btn{
    width:100%; padding:13px 16px; border:none; border-radius:12px; cursor:pointer;
    background:linear-gradient(135deg,#34d399,#10b981); color:#fff; font-weight:800; letter-spacing:.2px;
    box-shadow:0 10px 24px rgba(16,185,129,.28);
    transition:transform .1s ease, box-shadow .15s ease;
  }
  .btn:hover{transform:translateY(-1px); box-shadow:0 14px 30px rgba(16,185,129,.34)}
  .btn:active{transform:translateY(0)}

  .error{
    margin:10px 0 10px; padding:11px 12px; border-radius:10px; font-size:.92rem;
    color:#7f1d1d; background:#fee2e2; border:1px solid #fecaca; display:flex; gap:8px; align-items:flex-start;
  }
  .error svg{min-width:20px; margin-top:2px}

  .links{margin-top:14px; display:flex; justify-content:space-between; font-size:.92rem; color:#0f172a98;}
  .links a{color:#0b62ff; text-decoration:none}
  .links a:hover{text-decoration:underline}

  .hint{margin-top:16px; text-align:center; font-size:.9rem; color:#0f172a98;}
</style>
</head>
<body>
  <!-- Decorative blobs -->
  <div class="blob b1"></div>
  <div class="blob b2"></div>

  <section class="card" role="dialog" aria-labelledby="title">
    <div class="brand">
      <div class="logo" aria-hidden="true">
        <!-- Book/check icon -->
        <svg class="icon-left" style="width:28px;height:28px;opacity:.9" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path stroke-width="1.7" d="M4 19.5V5.8A2.8 2.8 0 0 1 6.8 3h10.4A2.8 2.8 0 0 1 20 5.8V19c0 .6-.5 1-1.1.9l-7.3-1.4L5 20c-.6.1-1-.3-1-1z"/>
          <path stroke-width="1.7" d="m9 10 1.8 1.8L15 7.6"/>
        </svg>
      </div>
      <div>
        <h1 id="title">Admin Login</h1>
        <p class="subtitle">Manage classes, teachers, and system settings.</p>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="error" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <circle cx="12" cy="12" r="9" stroke-width="1.5"/>
          <path d="M12 7v7m0 3v.01" stroke-width="1.7"/>
        </svg>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off" novalidate>
      <div class="field">
        <label class="label" for="name">Username</label>
        <svg class="icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke-width="1.5"/>
          <circle cx="12" cy="7" r="3.5" stroke-width="1.5"/>
        </svg>
        <input class="input" id="name" type="text" name="name" placeholder="Enter username" required />
      </div>

      <div class="field">
        <label class="label" for="pass">Password</label>
        <svg class="icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <rect x="3.5" y="8" width="17" height="11" rx="2" stroke-width="1.5"/>
          <path d="M7 8V6a5 5 0 0 1 10 0v2" stroke-width="1.5"/>
        </svg>
        <input class="input" id="pass" type="password" name="password" placeholder="Enter password" required />
        <button class="toggle" type="button" onclick="togglePass()">Show</button>
      </div>

      <button class="btn" type="submit">Login</button>

      <div class="links">
        <a href="index.php">← Back to Home</a>
        <a href="help.php">Help (বাংলা)</a>
      </div>

      <p class="hint">Note: Passwords are currently stored as plain text in DB. Consider hashing later for security.</p>
    </form>
  </section>

<script>
  function togglePass(){
    const input = document.getElementById('pass');
    const btn = event.currentTarget;
    if(input.type === 'password'){ input.type = 'text'; btn.textContent = 'Hide'; }
    else { input.type = 'password'; btn.textContent = 'Show'; }
  }
</script>

<!-- Keep your global site footer fixed at bottom -->
<?php include 'footer.php'; ?>
</body>
</html>
