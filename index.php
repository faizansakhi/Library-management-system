<?php
session_start();
require_once 'includes/db.php';

$error = '';
$success = isset($_GET['msg']) ? $_GET['msg'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    
    // Check if admin
    $stmt = $conn->prepare('SELECT * FROM admins WHERE email = ? AND password = ?');
    $stmt->bind_param('ss', $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin'] = true;
        header('Location: admin/dashboard.php');
        exit();
    } else {
        // Check if student
        $stmt = $conn->prepare('SELECT * FROM students WHERE email = ? AND password = ?');
        $stmt->bind_param('ss', $email, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $student = $result->fetch_assoc();
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_name'] = $student['name'];
            $_SESSION['student_email'] = $student['email'];
            header('Location: student/dashboard.php');
            exit();
        } else {
            $error = 'Invalid credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-bg">
    <div class="login-container glass-card">
        <h2>📚 Library Management System</h2>
        <p class="subtitle">Sign in to access your account</p>
        <?php if ($error): ?>
            <div class="error-msg">❌ <?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-msg">✅ <?= $success ?></div>
        <?php endif; ?>
        <form method="POST" class="login-form">
            <input type="email" name="email" placeholder="Enter your email" required>
            <input type="password" name="password" placeholder="Enter your password" required>
            <button type="submit" class="btn-primary">Sign In</button>
        </form>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>
