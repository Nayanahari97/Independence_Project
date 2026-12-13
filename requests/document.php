<?php
// Opens the supporting document (PDF) of one of the user's own leave requests.
// The uploads folder cannot be opened directly (uploads/.htaccess blocks it),
// so documents such as medical certificates are only shown to their owner, through this page.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';

$stmt = $conn->prepare(
    'SELECT leave_details.document_path
     FROM requests
     JOIN leave_details ON leave_details.request_id = requests.id
     WHERE requests.reference_no = ? AND requests.applicant_id = ?'
);
$stmt->execute([$_GET['ref'] ?? '', $user['id']]);
$path = $stmt->fetchColumn();

if (!$path || !is_file(__DIR__ . '/../' . $path)) {
    http_response_code(404);
    exit('Document not found.');
}

// Send the file to the browser as a PDF.
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="leave-document.pdf"');
readfile(__DIR__ . '/../' . $path);
