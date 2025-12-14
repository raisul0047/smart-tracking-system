<?php // templates/header.php
declare(strict_types=1);
ensure_csrf_token();
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Biometric Attendance — Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0;background:#f6f7fb;color:#222}
    header,footer{background:#0e4db7;color:#fff;padding:12px 16px}
    main{max-width:880px;margin:24px auto;padding:0 16px}
    .card{background:#fff;border-radius:12px;padding:16px;box-shadow:0 4px 16px rgba(0,0,0,.06);margin:16px 0}
    input,select{padding:10px;border:1px solid #ccc;border-radius:8px;width:100%}
    label{font-weight:600;display:block;margin-bottom:6px}
    .row{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}
    .btn{display:inline-block;background:#0e4db7;color:#fff;border:none;border-radius:10px;padding:10px 14px;cursor:pointer}
    .btn.secondary{background:#6b7280}
    .err{background:#fee2e2;color:#991b1b;padding:10px;border-radius:10px;margin-bottom:12px}
    .ok{background:#dcfce7;color:#065f46;padding:10px;border-radius:10px;margin-bottom:12px}
    a.btn{text-decoration:none;text-align:center}
  </style>
</head>
<body>
<header><strong>Biometric Attendance System</strong></header>
<main>
