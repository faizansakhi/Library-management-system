<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'books';


header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $type . '_export_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($type === 'books') {
    // Export books
    fputcsv($output, ['ID', 'Title', 'Author', 'ISBN', 'Category', 'Publisher', 'Published Year', 'Description', 'Quantity', 'Available', 'Created At']);
    
    $result = $conn->query("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id ORDER BY b.id");
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['title'],
            $row['author'],
            $row['isbn'],
            $row['category_name'] ?? '',
            $row['publisher'] ?? '',
            $row['published_year'] ?? '',
            $row['description'] ?? '',
            $row['quantity'],
            $row['available'],
            $row['created_at']
        ]);
    }
    
} elseif ($type === 'students') {
    // Export students
    fputcsv($output, ['ID', 'Name', 'Email', 'Student ID', 'Phone', 'Department', 'Active Books', 'Total Borrowed', 'Joined Date']);
    
    $result = $conn->query("
        SELECT s.*, 
               COUNT(CASE WHEN sb.status = 'borrowed' THEN 1 END) as active_books,
               COUNT(sb.id) as total_borrowed
        FROM students s
        LEFT JOIN student_books sb ON s.id = sb.student_id
        GROUP BY s.id
        ORDER BY s.id
    ");
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['student_id'] ?? '',
            $row['phone'] ?? '',
            $row['department'] ?? '',
            $row['active_books'],
            $row['total_borrowed'],
            $row['created_at']
        ]);
    }
    
} elseif ($type === 'borrowed') {
    // Export borrowed books
    fputcsv($output, ['Reservation ID', 'Student Name', 'Student Email', 'Book Title', 'Author', 'ISBN', 'Borrowed Date', 'Due Date', 'Status', 'Days Overdue']);
    
    $result = $conn->query("
        SELECT sb.id, s.name, s.email, b.title, b.author, b.isbn, 
               sb.reserve_date, sb.return_date, sb.status,
               CASE 
                   WHEN sb.status = 'borrowed' AND NOW() > sb.return_date THEN DATEDIFF(NOW(), sb.return_date)
                   ELSE 0
               END as days_overdue
        FROM student_books sb
        JOIN students s ON sb.student_id = s.id
        JOIN books b ON sb.book_id = b.id
        WHERE sb.status = 'borrowed'
        ORDER BY sb.reserve_date DESC
    ");
    
    while ($row = $result->fetch_assoc()) {
        $status = $row['days_overdue'] > 0 ? 'OVERDUE' : 'Active';
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['title'],
            $row['author'],
            $row['isbn'],
            $row['reserve_date'],
            $row['return_date'],
            $status,
            $row['days_overdue']
        ]);
    }
}

fclose($output);
exit();
