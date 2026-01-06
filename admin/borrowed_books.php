<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

// Get borrowed books with overdue information
$sql = "SELECT sb.id, s.name as student_name, s.email, s.student_id as student_number,
               b.title, b.author, b.isbn,
               sb.reserve_date, sb.return_date, sb.status,
               CASE 
                   WHEN sb.status = 'borrowed' AND NOW() > sb.return_date THEN 'overdue'
                   ELSE sb.status
               END as actual_status,
               CASE 
                   WHEN sb.status = 'borrowed' AND NOW() > sb.return_date THEN DATEDIFF(NOW(), sb.return_date)
                   ELSE 0
               END as days_overdue
        FROM student_books sb
        JOIN students s ON sb.student_id = s.id
        JOIN books b ON sb.book_id = b.id
        WHERE sb.status = 'borrowed'
        ORDER BY sb.return_date ASC";
        
$borrowed_books = $conn->query($sql);

// Get statistics
$total_borrowed = $borrowed_books->num_rows;
$overdue_count = $conn->query("SELECT COUNT(*) as count FROM student_books WHERE status = 'borrowed' AND NOW() > return_date")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowed Books Report - Library Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">📚 Admin Panel</div>
        <div class="nav-links">
            <a href="dashboard.php">Books</a>
            <a href="add_book.php">Add Book</a>
            <a href="view_students.php">Students</a>
            <a href="borrowed_books.php" class="btn-primary">Borrowed Books</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    <main class="container">
        <!-- Statistics -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="stat-card glass-card">
                <div class="stat-icon">📖</div>
                <div class="stat-content">
                    <div class="stat-value"><?= $total_borrowed ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">⚠️</div>
                <div class="stat-content">
                    <div class="stat-value" style="color: #ef4444;"><?= $overdue_count ?></div>
                    <div class="stat-label">Overdue Books</div>
                </div>
            </div>
        </div>
        
        <div class="books-table glass-card">
            <h3>📚 Borrowed Books Report</h3>
            
            <?php if ($total_borrowed > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Book Title</th>
                        <th>Author</th>
                        <th>ISBN</th>
                        <th>Borrowed Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $borrowed_books->data_seek(0); // Reset pointer
                while ($record = $borrowed_books->fetch_assoc()): 
                    $is_overdue = $record['actual_status'] === 'overdue';
                ?>
                    <tr <?= $is_overdue ? 'style="background: #fef2f2;"' : '' ?>>
                        <td>
                            <strong><?= $record['student_name'] ?></strong>
                            <br><small style="color: #64748b;"><?= $record['email'] ?></small>
                            <?php if ($record['student_number']): ?>
                                <br><small style="color: #64748b;">ID: <?= $record['student_number'] ?></small>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= $record['title'] ?></strong></td>
                        <td><?= $record['author'] ?></td>
                        <td><?= $record['isbn'] ?></td>
                        <td><?= date('M j, Y', strtotime($record['reserve_date'])) ?></td>
                        <td>
                            <?= date('M j, Y', strtotime($record['return_date'])) ?>
                            <?php if ($is_overdue): ?>
                                <br><span style="color: #dc2626; font-weight: 700; font-size: 0.85rem;">
                                    ⚠️ <?= $record['days_overdue'] ?> day(s) overdue
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($is_overdue): ?>
                                <span class="status-out">⚠️ OVERDUE</span>
                            <?php else: ?>
                                <span class="status-in">✅ Active</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #64748b;">
                    <h3 style="margin-bottom: 1rem;">📚 No borrowed books</h3>
                    <p>There are currently no books borrowed from the library.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
