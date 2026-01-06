<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

$book_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

// Fetch categories
$categories = $conn->query('SELECT * FROM categories ORDER BY name');

// Fetch book details
$stmt = $conn->prepare('SELECT * FROM books WHERE id = ?');
$stmt->bind_param('i', $book_id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();

if (!$book) {
    header('Location: dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $isbn = trim($_POST['isbn']);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $quantity = intval($_POST['quantity']);
    
    // Calculate available based on quantity change
    $quantity_diff = $quantity - $book['quantity'];
    $available = max(0, $book['available'] + $quantity_diff);
    
    $stmt = $conn->prepare('UPDATE books SET title = ?, author = ?, isbn = ?, category_id = ?, quantity = ?, available = ? WHERE id = ?');
    $stmt->bind_param('sssiiis', $title, $author, $isbn, $category_id, $quantity, $available, $book_id);
    
    if ($stmt->execute()) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Error updating book.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book - Library Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">📚 Admin Panel</div>
        <div class="nav-links">
            <a href="dashboard.php" class="btn-primary">Books</a>
            <a href="add_book.php">Add Book</a>
            <a href="view_students.php">Students</a>
            <a href="borrowed_books.php">Borrowed Books</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    <main class="container">
        <div class="glass-card form-card">
            <h3>✏️ Edit Book</h3>
            <?php if ($error): ?>
                <div class="error-msg">❌ <?= $error ?></div>
            <?php endif; ?>
            <form method="POST" class="book-form">
                <div class="form-group">
                    <input type="text" name="title" id="book-title" placeholder=" " value="<?= $book['title'] ?>" required>
                    <label for="book-title">Book Title</label>
                </div>
                
                <div class="form-group">
                    <input type="text" name="author" id="book-author" placeholder=" " value="<?= $book['author'] ?>" required>
                    <label for="book-author">Author</label>
                </div>
                
                <div class="form-group">
                    <input type="text" name="isbn" id="book-isbn" placeholder=" " value="<?= $book['isbn'] ?>" required>
                    <label for="book-isbn">ISBN</label>
                </div>
                
                <div class="form-group">
                    <label for="book-category">Category</label>
                    <select name="category_id" id="book-category" class="form-select">
                        <option value="">Select Category</option>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?= $category['id'] ?>" <?= $book['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                <?= $category['name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <input type="number" name="quantity" id="book-quantity" placeholder=" " min="0" value="<?= $book['quantity'] ?>" required>
                    <label for="book-quantity">Quantity</label>
                    <small style="color: #64748b; margin-top: 0.25rem; display: block;">Available: <?= $book['available'] ?> (Auto-calculated based on borrowed books)</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">💾 Update Book</button>
                    <a href="dashboard.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
