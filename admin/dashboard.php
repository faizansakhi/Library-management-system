<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Build query
$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "(title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

if ($category_filter) {
    $where[] = "category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM books $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_books = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_books / $per_page);

// Get books with pagination
$sql = "SELECT b.*, c.name as category_name FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        $where_clause 
        ORDER BY b.id DESC LIMIT ? OFFSET ?";
        
$params[] = $per_page;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$books = $stmt->get_result();

// Get categories for filter
$categories = $conn->query('SELECT * FROM categories ORDER BY name');

// Get statistics
$stats = [
    'total_books' => $conn->query('SELECT COUNT(*) as count FROM books')->fetch_assoc()['count'],
    'available_books' => $conn->query('SELECT SUM(available) as sum FROM books')->fetch_assoc()['sum'] ?? 0,
    'total_borrowed' => $conn->query("SELECT COUNT(*) as count FROM student_books WHERE status = 'borrowed'")->fetch_assoc()['count'],
    'total_students' => $conn->query('SELECT COUNT(*) as count FROM students')->fetch_assoc()['count']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Library Management</title>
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
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card glass-card">
                <div class="stat-icon">📚</div>
                <div class="stat-content">
                    <div class="stat-value"><?= $stats['total_books'] ?></div>
                    <div class="stat-label">Total Books</div>
                </div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <div class="stat-value"><?= $stats['total_borrowed'] ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
            </div>
            <div class="stat-card glass-card">                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <div class="stat-value" style="color: #10b981;"><?= $stats['available_books'] ?></div>
                    <div class="stat-label">Available Books</div>
                </div>
            </div>
            <div class="stat-card glass-card">                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <div class="stat-value"><?= $stats['total_students'] ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-header">
            <form method="GET" class="search-bar" style="max-width: 100%;">
                <input type="text" name="search" placeholder="🔍 Search books by title, author, or ISBN..." value="<?= $search ?>" style="flex: 1;">
                <button type="submit" class="btn-primary" style="padding: 0.875rem 2.5rem; font-size: 1.1rem; font-weight: 700;">🔍 Search</button>
                <?php if ($search): ?>
                    <a href="dashboard.php" class="btn-secondary" style="padding: 0.875rem 1.5rem;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="books-table glass-card">
            <h3>📖 Books Inventory (<?= $total_books ?> books found)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Qty</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($books->num_rows > 0): ?>
                    <?php while ($book = $books->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?= $book['title'] ?></strong>
                        </td>
                        <td><?= $book['author'] ?></td>
                        <td>
                            <?php if ($book['category_name']): ?>
                                <span class="badge"><?= $book['category_name'] ?></span>
                            <?php else: ?>
                                <span style="color: #94a3b8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $book['isbn'] ?></td>
                        <td><?= $book['quantity'] ?></td>
                        <td><?= $book['available'] ?></td>
                        <td>
                            <?= $book['available'] == 0 ? '<span class="status-out">Out of Stock</span>' : '<span class="status-in">In Stock</span>' ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_book.php?id=<?= $book['id'] ?>" class="btn-edit" title="Edit">✏️</a>
                                <form method="POST" action="delete_book.php" class="inline-form" onsubmit="return confirmDeleteBook();">
                                    <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                    <button type="submit" class="btn-danger" title="Delete">🗑️</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2rem; color: #64748b;">
                            No books found. Start by adding some books!
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
            
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="page-link">← Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="page-link">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
    <script src="../assets/js/main.js"></script>
    <script>
    function confirmDeleteBook() {
        return confirm('⚠️ Are you sure you want to delete this book?');
    }
    </script>
</body>
</html>
