<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $student_id = trim($_POST['student_id']);
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if email already exists
        $check = $conn->prepare('SELECT id FROM students WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email already exists.';
        } else {
            $stmt = $conn->prepare('INSERT INTO students (name, email, password, student_id, phone, department) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssss', $name, $email, $password, $student_id, $phone, $department);
            
            if ($stmt->execute()) {
                $msg = 'Student added successfully!';
            } else {
                $error = 'Error adding student: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Library Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">📚 Admin Panel</div>
        <div class="nav-links">
            <a href="dashboard.php">Books</a>
            <a href="add_book.php">Add Book</a>
            <a href="view_students.php" class="btn-primary">Students</a>
            <a href="borrowed_books.php">Borrowed Books</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    <main class="container">
        <div class="glass-card form-card">
            <h3>👨‍🎓 Add New Student</h3>
            <?php if ($msg): ?>
                <div class="success-msg">✅ <?= $msg ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error-msg">❌ <?= $error ?></div>
            <?php endif; ?>
            <form method="POST" class="student-form">
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" name="name" id="student-name" placeholder=" " required>
                        <label for="student-name">Student Name</label>
                    </div>
                    <div class="form-group">
                        <input type="text" name="student_id" id="student-id" placeholder=" ">
                        <label for="student-id">Student ID</label>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <input type="email" name="email" id="student-email" placeholder=" " required>
                        <label for="student-email">Email</label>
                    </div>
                    <div class="form-group">
                        <input type="tel" name="phone" id="student-phone" placeholder=" ">
                        <label for="student-phone">Phone Number</label>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" name="department" id="student-department" placeholder=" ">
                        <label for="student-department">Department</label>
                    </div>
                    <div class="form-group">
                        <input type="password" name="password" id="student-password" placeholder=" " required>
                        <label for="student-password">Password</label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">➕ Add Student</button>
            </form>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
