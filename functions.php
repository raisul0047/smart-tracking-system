<?php
date_default_timezone_set('Asia/Dhaka');
session_start();

// Require admin login
function require_admin() {
    if (!isset($_SESSION['admin'])) {
        header('Location: admin_login.php');
        exit;
    }
}

// Build student ID
function build_student_id(string $class2, string $section2, string $roll3): string {
    return $class2 . $section2 . $roll3;
}

// Normalize class (2 digits)
function normalize_class_input(string $c): ?string {
    $c = preg_replace('/[^0-9]/', '', $c);
    if ($c === '' || (int)$c < 1 || (int)$c > 99) return null;
    return str_pad((string)(int)$c, 2, '0', STR_PAD_LEFT);
}

// Normalize section (e.g., A0, B1)
function normalize_section_input(string $s): ?string {
    if (!preg_match('/^[A-Z][0-9]$/', strtoupper($s))) return null;
    return strtoupper($s);
}

// Normalize roll (3 digits)
function normalize_roll_input(string $r): ?string {
    $r = preg_replace('/[^0-9]/', '', $r);
    if ($r === '' || (int)$r < 1 || (int)$r > 999) return null;
    return str_pad((string)(int)$r, 3, '0', STR_PAD_LEFT);
}

// Class table name
function class_table_name_from_class2(string $class2): string {
    return 'class' . (int)$class2;
}

// Ensure per-class table exists
function ensure_class_table(PDO $pdo, int $classNum): void {
    $tname = 'class' . $classNum;
    $sql = "CREATE TABLE IF NOT EXISTS `$tname` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $pdo->exec($sql);
}
