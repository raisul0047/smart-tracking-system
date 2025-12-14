<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Biometric Attendance Management System</title>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: #333;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Header */
    .header {
      padding: 30px 20px;
      text-align: center;
      color: white;
    }

    .brand {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      margin-bottom: 10px;
    }

    .brand-logo {
      width: 56px;
      height: 56px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.2);
      display: grid;
      place-items: center;
      backdrop-filter: blur(10px);
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .brand-logo svg {
      width: 32px;
      height: 32px;
      color: white;
    }

    .brand h1 {
      font-size: 32px;
      font-weight: 700;
      letter-spacing: 0.5px;
    }

    .brand p {
      font-size: 16px;
      opacity: 0.95;
      margin-top: 8px;
    }

    /* Hero Section */
    .hero {
      max-width: 900px;
      margin: 0 auto;
      padding: 20px;
      color: white;
      text-align: center;
    }

    .hero h2 {
      font-size: 28px;
      margin-bottom: 12px;
      font-weight: 700;
    }

    .hero p {
      font-size: 16px;
      opacity: 0.95;
      line-height: 1.6;
      max-width: 600px;
      margin: 0 auto;
    }

    /* Main Content */
    .wrap {
      max-width: 1000px;
      margin: 30px auto;
      padding: 0 20px;
      width: 100%;
      flex: 1;
    }

    /* Action Cards */
    .card--actions {
      background: white;
      border-radius: 16px;
      padding: 30px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
      margin-bottom: 30px;
    }

    .actions {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-top: 10px;
    }

    .action {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 24px 20px;
      border-radius: 12px;
      text-decoration: none;
      color: white;
      font-weight: 600;
      font-size: 15px;
      border: none;
      cursor: pointer;
      transition: all 0.3s;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
      gap: 12px;
    }

    .action:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
    }

    .action:active {
      transform: translateY(-4px);
    }

    .icon {
      font-size: 36px;
      display: block;
    }

    .action-student {
      background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    }

    .action-admin {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }

    .action-teacher {
      background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }

    .action-help {
      background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
    }

    /* Info Cards */
    .info-section {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .card {
      background: white;
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      transition: all 0.3s;
    }

    .card:hover {
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
      transform: translateY(-4px);
    }

    .card h3 {
      font-size: 18px;
      margin-bottom: 12px;
      color: #333;
      font-weight: 700;
    }

    .card p {
      color: #666;
      font-size: 14px;
      line-height: 1.6;
    }

    .card ul {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .card li {
      padding: 6px 0;
      color: #666;
      font-size: 14px;
      line-height: 1.6;
    }

    .card li:before {
      content: "✓ ";
      color: #22c55e;
      font-weight: bold;
      margin-right: 8px;
    }

    /* Features Grid */
    .features {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-top: 20px;
    }

    .feature-item {
      padding: 16px;
      background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
      border-radius: 12px;
      border-left: 4px solid #667eea;
    }

    .feature-item strong {
      color: #333;
      display: block;
      margin-bottom: 6px;
    }

    .feature-item span {
      color: #666;
      font-size: 13px;
    }

    /* Footer Spacer */
    .footer-spacer {
      height: 20px;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .brand h1 {
        font-size: 24px;
      }

      .hero h2 {
        font-size: 22px;
      }

      .actions {
        grid-template-columns: 1fr 1fr;
      }

      .action {
        padding: 20px 16px;
        font-size: 14px;
      }

      .icon {
        font-size: 32px;
      }

      .info-section {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>

  <!-- Header / Brand -->
  <header class="header">
    <div class="brand">
      <div class="brand-logo">
        📚
      </div>
      <div>
        <h1>📋 Smart Tracking System</h1>
        <p>Biometric attendance management for schools</p>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <h2>Welcome to Your Attendance Portal</h2>
  </section>

  <!-- Main Content -->
  <main class="wrap">
    <!-- Quick Action Buttons -->
    <section class="card--actions">
      <h3 style="margin: 0 0 20px; font-size: 20px; color: #333;">Quick Access</h3>
      <div class="actions">
        <a class="action action-student" href="student_login.php">
          <span class="icon">👩‍🎓</span>
          <span>Student Login</span>
        </a>

        <a class="action action-teacher" href="teacher_login.php">
          <span class="icon">👨‍🏫</span>
          <span>Teacher Login</span>
        </a>

        <a class="action action-admin" href="admin_login.php">
          <span class="icon">🛡️</span>
          <span>Admin Login</span>
        </a>

        <a class="action action-help" href="help.php">
          <span class="icon">❓</span>
          <span>Help (বাংলা)</span>
        </a>
      </div>
    </section>

  </main>

  <div class="footer-spacer"></div>

  <!-- Global footer (shared) -->
  <?php include('footer.php'); ?>
</body>
</html>
