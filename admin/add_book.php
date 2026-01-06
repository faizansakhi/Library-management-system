<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

$error = '';

// Fetch categories
$categories = $conn->query('SELECT * FROM categories ORDER BY name');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $isbn = trim($_POST['isbn']);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $quantity = intval($_POST['quantity']);
    $available = $quantity;
    
    $stmt = $conn->prepare('INSERT INTO books (title, author, isbn, category_id, quantity, available) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssiii', $title, $author, $isbn, $category_id, $quantity, $available);
    
    if ($stmt->execute()) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Error adding book: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Book - Library Management</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">📚 Admin Panel</div>
        <div class="nav-links">
            <a href="dashboard.php">Books</a>
            <a href="add_book.php" class="btn-primary">Add Book</a>
            <a href="view_students.php">Students</a>
            <a href="borrowed_books.php">Borrowed Books</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    <main class="container">
        <div class="glass-card form-card">
            <h3>➕ Add New Book</h3>
            <?php if ($error): ?>
                <div class="error-msg">❌ <?= $error ?></div>
            <?php endif; ?>
            <form method="POST" class="book-form">
                <div class="form-group">
                    <input type="text" name="title" id="book-title" placeholder=" " required>
                    <label for="book-title">Book Title</label>
                </div>
                
                <div class="form-group">
                    <input type="text" name="author" id="book-author" placeholder=" " required>
                    <label for="book-author">Author</label>
                </div>
                
                <div class="form-group">
                    <input type="text" name="isbn" id="book-isbn" placeholder=" " required>
                    <label for="book-isbn">ISBN</label>
                </div>
                
                <div class="form-group">
                    <label for="book-category">Category</label>
                    <select name="category_id" id="book-category" class="form-select">
                        <option value="">Select Category</option>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <input type="number" name="quantity" id="book-quantity" placeholder=" " min="1" required>
                    <label for="book-quantity">Quantity</label>
                </div>
                
                <button type="submit" class="btn-primary">➕ Add Book</button>
            </form>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
