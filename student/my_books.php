<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

$student_id = $_SESSION['student_id'];
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';

$sql = "SELECT b.title, b.author, b.isbn, sb.reserve_date, sb.return_date, sb.status, b.id as book_id, sb.id as reservation_id, 
        CASE 
            WHEN sb.status = 'borrowed' AND NOW() > sb.return_date THEN 'overdue'
            ELSE sb.status
        END as actual_status,
        CASE 
            WHEN sb.status = 'borrowed' AND NOW() > sb.return_date THEN DATEDIFF(NOW(), sb.return_date)
            ELSE 0
        END as days_overdue
        FROM student_books sb 
        JOIN books b ON sb.book_id = b.id 
        WHERE sb.student_id = ? AND sb.status = 'borrowed'
        ORDER BY sb.reserve_date DESC";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $student_id);
$stmt->execute();
$books = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Books - Library</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">📚 Student Portal</div>
        <div class="nav-links">
            <a href="dashboard.php">Browse Books</a>
            <a href="my_books.php" class="btn-primary">My Books</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    <main class="container">
        <?php if ($msg): ?>
            <div class="success-msg">✅ <?= $msg ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-msg">❌ <?= $error ?></div>
        <?php endif; ?>
        
        <div class="books-table glass-card">
            <h3>📚 My Borrowed Books</h3>
            <?php if ($books->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>ISBN</th>
                        <th>Borrowed Date</th>
                        <th>Return Deadline</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($book = $books->fetch_assoc()): 
                    $is_overdue = $book['actual_status'] === 'overdue';
                ?>
                    <tr <?= $is_overdue ? 'style="background: #fef2f2;"' : '' ?>>
                        <td>
                            <strong><?= $book['title'] ?></strong>
                        </td>
                        <td><?= $book['author'] ?></td>
                        <td><?= $book['isbn'] ?></td>
                        <td><?= date('M j, Y', strtotime($book['reserve_date'])) ?></td>
                        <td>
                            <?= date('M j, Y', strtotime($book['return_date'])) ?>
                            <?php if ($is_overdue): ?>
                                <br><span style="color: #dc2626; font-weight: 700; font-size: 0.85rem;">
                                    ⚠️ <?= $book['days_overdue'] ?> day(s) overdue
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
                        <td>
                            <form method="POST" action="return.php">
                                <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                                <button type="submit" class="btn-primary" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                                    ✅ Return Book
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #64748b;">
                    <h3 style="margin-bottom: 1rem;">📚 No borrowed books</h3>
                    <p>You haven't borrowed any books yet.</p>
                    <a href="dashboard.php" class="btn-primary" style="margin-top: 1.5rem; display: inline-block;">
                        Browse Books
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
