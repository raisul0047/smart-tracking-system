<?php
session_start();
include('db.php'); // Include the database connection

// Check if the form is submitted
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Query to check if the teacher exists (PDO version)
    $query = "SELECT * FROM teacher WHERE email = :email";
    
    try {
        // Prepare the statement
        $stmt = $pdo->prepare($query);
        
        // Bind parameters
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        
        // Execute the query
        $stmt->execute();
        
        // Check if teacher exists
        if ($stmt->rowCount() > 0) {
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Compare plain text password (for testing, only for plain text password in DB)
            if ($password == $teacher['password']) {
                $_SESSION['teacher'] = $email; // Store teacher's email in session
                header('Location: teacher_dashboard.php'); // Redirect to the teacher's dashboard
                exit();
            } else {
                $error = "Invalid credentials!";
            }
        } else {
            $error = "No teacher found with that email!";
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
?>

<!-- Teacher Login Form -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login • Attendance</title>
    <style>
        :root {
            --bg1: #0ea5e9;
            --bg2: #6366f1;
            --bg3: #22c55e;
            --card: #ffffffd8;
            --border: #ffffff7a;
            --text: #0f172a;
            --muted: #64748b;
            --accent: #10b981;
            --danger: #ef4444;
            --focus: #3b82f6;
            --radius: 18px;
            --shadow: 0 14px 40px rgba(2, 6, 23, .22);
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
        }

        body {
            margin: 0;
            min-height: 100%;
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--text);
            background:
                radial-gradient(900px 500px at -10% -10%, #ffffff22, transparent 60%),
                radial-gradient(900px 500px at 110% 10%, #ffffff1a, transparent 60%),
                linear-gradient(120deg, var(--bg1), var(--bg2) 55%, var(--bg3));
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 28px 18px 90px;
            overflow-x: hidden;
        }

        /* Decorative blobs */
        .blob {
            position: fixed;
            filter: blur(50px);
            opacity: .35;
            z-index: -1;
            transform: translateZ(0);
        }

        .b1 {
            width: 380px;
            height: 380px;
            background: #22c55e;
            top: -80px;
            left: -80px;
            border-radius: 50%;
        }

        .b2 {
            width: 420px;
            height: 420px;
            background: #0ea5e9;
            bottom: -120px;
            right: -120px;
            border-radius: 50%;
        }

        .card {
            width: 100%;
            max-width: 420px;
            background: var(--card);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 28px 24px;
            animation: pop .35s ease-out both;
        }

        @keyframes pop {
            from {
                transform: translateY(8px) scale(.98);
                opacity: 0;
            }

            to {
                transform: none;
                opacity: 1;
            }
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .logo {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background: linear-gradient(145deg, #fff, #ffffff9c);
            box-shadow: 0 6px 20px #00000022;
        }

        .brand h1 {
            font-size: 1.28rem;
            margin: 0;
            color: #0b1220;
            letter-spacing: .2px;
        }

        .subtitle {
            margin: .35rem 0 1rem;
            color: #0b1220cc;
            font-size: .98rem;
        }

        form {
            margin-top: 10px;
        }

        .field {
            position: relative;
            margin: 14px 0 18px;
        }

        .label {
            font-size: .86rem;
            color: #0f172a;
            margin: 0 0 6px 6px;
            display: block;
            opacity: .85;
        }

        .input {
            width: 100%;
            padding: 14px 70px 14px 46px;
            border-radius: 12px;
            border: 1px solid #dbe3f0;
            background: #fff;
            font-size: 15.5px;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        .input:focus {
            border-color: var(--focus);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .18);
        }

        .field .icon-left {
            position: absolute;
            left: 14px;
            top: 65%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            opacity: .7;
            pointer-events: none;
        }

        .brand .logo svg {
            position: static;
            transform: none;
            width: 28px;
            height: 28px;
            opacity: .9;
        }

        .toggle {
            position: absolute;
            right: 14px;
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

        .btn {
            width: 100%;
            padding: 13px 16px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            background: linear-gradient(135deg, #34d399, #10b981);
            color: #fff;
            font-weight: 800;
            letter-spacing: .2px;
            box-shadow: 0 10px 24px rgba(16, 185, 129, .28);
            transition: transform .1s ease, box-shadow .15s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 30px rgba(16, 185, 129, .34);
        }

        .btn:active {
            transform: translateY(0);
        }

        .error {
            margin: 10px 0 10px;
            padding: 11px 12px;
            border-radius: 10px;
            font-size: .92rem;
            color: #7f1d1d;
            background: #fee2e2;
            border: 1px solid #fecaca;
            display: flex;
            gap: 8px;
            align-items: flex-start;
        }

        .error svg {
            min-width: 20px;
            margin-top: 2px;
        }

        .links {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            font-size: .92rem;
            color: #0f172a98;
        }

        .links a {
            color: #0b62ff;
            text-decoration: none;
        }

        .links a:hover {
            text-decoration: underline;
        }

        .hint {
            margin-top: 16px;
            text-align: center;
            font-size: .9rem;
            color: #0f172a98;
        }
    </style>
</head>
<body>
    <!-- Decorative blobs -->
    <div class="blob b1"></div>
    <div class="blob b2"></div>

    <section class="card" role="dialog" aria-labelledby="title">
        <div class="brand">
            <div class="logo" aria-hidden="true">
                <svg style="width:28px;height:28px;opacity:.9" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-width="1.7" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="3.5" stroke-width="1.5" />
                </svg>
            </div>
            <div>
                <h1 id="title">Teacher Login</h1>
                <p class="subtitle">Manage class attendance and student records.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <circle cx="12" cy="12" r="9" stroke-width="1.5" />
                    <path d="M12 7v7m0 3v.01" stroke-width="1.7" />
                </svg>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off" novalidate>
            <div class="field">
                <label class="label" for="email">Email Address</label>
                <svg class="icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <rect x="2" y="4" width="20" height="16" rx="2" stroke-width="1.5" />
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" stroke-width="1.5" />
                </svg>
                <input class="input" id="email" type="email" name="email" placeholder="Enter your email" required />
            </div>

            <div class="field">
                <label class="label" for="pass">Password</label>
                <svg class="icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <rect x="3.5" y="8" width="17" height="11" rx="2" stroke-width="1.5" />
                    <path d="M7 8V6a5 5 0 0 1 10 0v2" stroke-width="1.5" />
                </svg>
                <input class="input" id="pass" type="password" name="password" placeholder="Enter password" required />
                <button class="toggle" type="button" onclick="togglePass()">Show</button>
            </div>

            <button class="btn" type="submit" name="login">Login</button>

            <div class="links">
                <a href="index.php">← Back to Home</a>
                <a href="help.php">Help (বাংলা)</a>
            </div>

            <p class="hint">Note: Use your registered email and password to login to your account.</p>
        </form>
    </section>

    <script>
        function togglePass() {
            const input = document.getElementById('pass');
            const btn = event.currentTarget;
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        }
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>
