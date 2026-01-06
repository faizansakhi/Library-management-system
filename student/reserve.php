<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: ../index.php');
    exit();
}
require_once '../includes/db.php';

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_id'])) {
    $book_id = intval($_POST['book_id']);
    
    // Get book information
    $book_stmt = $conn->prepare("SELECT title, available FROM books WHERE id = ?");
    $book_stmt->bind_param('i', $book_id);
    $book_stmt->execute();
    $book = $book_stmt->get_result()->fetch_assoc();
    
    if (!$book) {
        header('Location: dashboard.php?error=' . urlencode('Book not found.'));
        exit();
    }
    
    if ($book['available'] <= 0) {
        header('Location: dashboard.php?error=' . urlencode('This book is currently out of stock.'));
        exit();
    }
    
    // Check if student already reserved this book
    $check = $conn->prepare("SELECT id FROM student_books WHERE student_id = ? AND book_id = ? AND status = 'borrowed'");
    $check->bind_param('ii', $student_id, $book_id);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $msg = "You have already reserved this book.";
        header('Location: dashboard.php?error=' . urlencode($msg));
        exit();
    }
    
    // Update book availability
    $conn->query("UPDATE books SET available = available - 1 WHERE id = $book_id");
    
    // Reserve the book for 14 days (2 weeks)
    $reserve_date = date('Y-m-d H:i:s');
    $return_date = date('Y-m-d H:i:s', strtotime('+14 days'));
    
    $stmt = $conn->prepare("INSERT INTO student_books (student_id, book_id, reserve_date, return_date, status) VALUES (?, ?, ?, ?, 'borrowed')");
    $stmt->bind_param('iiss', $student_id, $book_id, $reserve_date, $return_date);
    
    if ($stmt->execute()) {
        $msg = "You have successfully reserved '{$book['title']}' for 14 days. Please return it before " . date('F j, Y', strtotime($return_date)) . ".";
        header('Location: dashboard.php?msg=' . urlencode($msg));
        exit();
    } else {
        header('Location: dashboard.php?error=' . urlencode('Error reserving book. Please try again.'));
        exit();
    }
}

header('Location: dashboard.php');
exit();

