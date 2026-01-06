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

// Pagination
$per_page = 12;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Build query
$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

if ($category_filter) {
    $where[] = "b.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM books b $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_books = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_books / $per_page);

// Get books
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

// Get student's borrowed books count
$borrowed_count = $conn->query("SELECT COUNT(*) as count FROM student_books WHERE student_id = $student_id AND status = 'borrowed'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Library</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">📚 Student Portal - <?= $_SESSION['student_name'] ?></div>
        <div class="nav-links">
            <a href="dashboard.php" class="btn-primary">Browse Books</a>
            <a href="my_books.php">My Books (<?= $borrowed_count ?>)</a>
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
        
        <div class="dashboard-header">
            <form method="GET" class="search-bar" style="max-width: 100%;">
                <input type="text" name="search" placeholder="🔍 Search books..." value="<?= $search ?>" style="flex: 1;">
                <button type="submit" class="btn-primary" style="padding: 0.875rem 2.5rem; font-size: 1.1rem; font-weight: 700;">🔍 Search</button>
                <?php if ($search): ?>
                    <a href="dashboard.php" class="btn-secondary" style="padding: 0.875rem 1.5rem;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        
        <h3 style="margin: 2rem 0 1.5rem; font-size: 1.75rem; color: var(--text-dark);">
            📚 Available Books (<?= $total_books ?> books)
        </h3>
        
        <div class="books-grid">
        <?php if ($books->num_rows > 0): ?>
            <?php while ($book = $books->fetch_assoc()): 
                // Get cover from Google Books API
                $cover_url = '';
                $google_api_url = "https://www.googleapis.com/books/v1/volumes?q=isbn:" . $book['isbn'];
                
                $context = stream_context_create([
                    'http' => [
                        'timeout' => 2,
                        'ignore_errors' => true
                    ]
                ]);
                
                $response = @file_get_contents($google_api_url, false, $context);
                if ($response) {
                    $data = json_decode($response, true);
                    if (isset($data['items'][0]['volumeInfo']['imageLinks']['thumbnail'])) {
                        $cover_url = str_replace('http://', 'https://', $data['items'][0]['volumeInfo']['imageLinks']['thumbnail']);
                    }
                }
            ?>
            <div class="book-card glass-card">
                <div class="book-cover">
                    <?php if ($cover_url): ?>
                        <img src="<?= $cover_url ?>" 
                             alt="<?= $book['title'] ?>" 
                             style="width: 100%; height: 100%; object-fit: contain; object-position: center;">
                    <?php else: ?>
                        <div class="book-cover-placeholder">
                            <span style="font-size: 3rem;">📖</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="book-info">
                    <h4><?= $book['title'] ?></h4>
                    <p><strong>✍️ Author:</strong> <?= $book['author'] ?></p>
                    
                    <?php if ($book['category_name']): ?>
                        <p><span class="badge"><?= $book['category_name'] ?></span></p>
                    <?php endif; ?>
                    
                    <?php if ($book['description']): ?>
                        <p class="book-description"><?= substr($book['description'], 0, 100) ?><?= strlen($book['description']) > 100 ? '...' : '' ?></p>
                    <?php endif; ?>
                    
                    <p><strong>🔢 ISBN:</strong> <?= $book['isbn'] ?></p>
                    
                    <p><strong>📦 Available:</strong> <span style="color: <?= $book['available'] > 0 ? '#10b981' : '#ef4444' ?>; font-weight: 700;"><?= $book['available'] ?> / <?= $book['quantity'] ?> copies</span></p>
                    
                    <?php if ($book['available'] > 0): ?>
                    <form method="POST" action="reserve.php">
                        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                        <button type="submit" class="btn-primary">📚 Reserve Book</button>
                    </form>
                    <?php else: ?>
                    <button class="btn-disabled" disabled>❌ Out of Stock</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="glass-card" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                <h3 style="color: #64748b;">📚 No books found</h3>
                <p style="color: #94a3b8; margin-top: 1rem;">Try adjusting your search or filter criteria</p>
            </div>
        <?php endif; ?>
        </div>
        
        <?php if ($total_pages > 1): ?>
        <div class="pagination" style="margin-top: 3rem;">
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
    </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
