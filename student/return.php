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
    
    // Update book availability
    $conn->query("UPDATE books SET available = available + 1 WHERE id = $book_id");
    
    // Update student_books record
    $actual_return_date = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("UPDATE student_books SET status = 'returned', actual_return_date = ? WHERE student_id = ? AND book_id = ? AND status = 'borrowed'");
    $stmt->bind_param('sii', $actual_return_date, $student_id, $book_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        $msg = 'Book returned successfully. Thank you!';
        header('Location: my_books.php?msg=' . urlencode($msg));
        exit();
    }
}

header('Location: my_books.php?error=' . urlencode('Error returning book.'));
exit();

