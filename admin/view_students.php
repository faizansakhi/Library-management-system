<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

// Get all students with their borrowed books count
$students = $conn->query("
    SELECT s.*, 
           COUNT(CASE WHEN sb.status = 'borrowed' THEN 1 END) as active_books,
           COUNT(sb.id) as total_borrowed
    FROM students s
    LEFT JOIN student_books sb ON s.id = sb.student_id
    GROUP BY s.id
    ORDER BY s.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - Library Management</title>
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
        <div class="students-table glass-card">
            <h3>👥 Registered Students</h3>
            <?php if ($students->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Student ID</th>
                        <th>Department</th>
                        <th>Active Books</th>
                        <th>Total Borrowed</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($student = $students->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= $student['name'] ?></strong></td>
                        <td><?= $student['email'] ?></td>
                        <td>
                            <?= $student['student_id'] ? $student['student_id'] : '<span style="color: #94a3b8;">N/A</span>' ?>
                        </td>
                        <td>
                            <?= $student['department'] ? $student['department'] : '<span style="color: #94a3b8;">N/A</span>' ?>
                        </td>
                        <td>
                            <?php if ($student['active_books'] > 0): ?>
                                <span style="color: #2563eb; font-weight: 700;"><?= $student['active_books'] ?></span>
                            <?php else: ?>
                                <span style="color: #94a3b8;">0</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $student['total_borrowed'] ?></td>
                        <td><?= date('M j, Y', strtotime($student['created_at'])) ?></td>
                        <td>
                            <form method="POST" action="delete_student.php" class="inline-form" onsubmit="return confirmDeleteStudent();">
                                <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                                <button type="submit" class="btn-danger" title="Delete">🗑️</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #64748b;">
                    <h3 style="margin-bottom: 1rem;">👥 No students registered</h3>
                    <p>Start by adding some students.</p>
                    <a href="add_student.php" class="btn-primary" style="margin-top: 1.5rem; display: inline-block;">
                        ➕ Add Student
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
    <script>
    function confirmDeleteStudent() {
        return confirm('⚠️ Are you sure you want to delete this student?\n\nThis action cannot be undone.');
    }
    </script>
</body>
</html>
