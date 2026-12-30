<?php
// Opens the supporting document (PDF) of a leave request.
// The uploads folder cannot be opened directly (uploads/.htaccess blocks it), so documents such as
// medical certificates are only shown through this page, to: the applicant, the approver
// the request is waiting for, and an approver who has already decided it.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';

$request = get_request($conn, $_GET['ref'] ?? '');

$path = false;
if ($request !== null && ($request['applicant_id'] == $user['id'] || can_review_request($conn, $user, $request))) {
    $stmt = $conn->prepare('SELECT document_path FROM leave_details WHERE request_id = ?');
    $stmt->execute([$request['id']]);
    $path = $stmt->fetchColumn();
}

if (!$path || !is_file(__DIR__ . '/../' . $path)) {
    http_response_code(404);
    exit('Document not found.');
}

// Send the file to the browser as a PDF.
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="leave-document.pdf"');
readfile(__DIR__ . '/../' . $path);
