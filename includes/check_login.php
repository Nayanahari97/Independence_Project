<?php
// Included at the top of every page that only logged-in users may see.
// It puts the logged-in user's details into $user,
// or sends the visitor to the login page.
// The page must include db.php before this file.

// Nobody is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: /independenceProject/login.php');
    exit;
}

// Idle timeout: if nothing was opened for longer than SESSION_IDLE_LIMIT (functions.php), sign the user out.
// $_SESSION['last_activity'] is the time of their last page, saved at the end of this block.
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_IDLE_LIMIT) {
    log_action($conn, $_SESSION['user_id'], 'SESSION_TIMEOUT', 'Signed out after ' . (SESSION_IDLE_LIMIT / 60) . ' minutes without activity');

    // Delete the old session, then start a fresh empty one only to carry the message to the login page.
    $_SESSION = [];//empty the session array when logged out due to inactivity
    session_destroy();//delete old session
    session_start();
    $_SESSION['login_message'] = 'You were signed out because you were inactive for ' . (SESSION_IDLE_LIMIT / 60) . ' minutes. Please sign in again.';

    header('Location: /independenceProject/login.php');
    exit;
}
// Still active: remember the time of this page.
$_SESSION['last_activity'] = time();

// Load the user, with the names of their position, department and section.
//JOIN would drop that user, because nothing matches. LEFT JOIN keeps the user, and puts null (empty) for the missing name
$stmt = $conn->prepare(
    'SELECT users.id, users.full_name, users.designation, users.email, users.role, users.department_id,
            positions.name AS position, departments.name AS department, sections.name AS section
     FROM users
     LEFT JOIN positions ON positions.id = users.position_id
     LEFT JOIN departments ON departments.id = users.department_id
     LEFT JOIN sections ON sections.id = users.section_id
     WHERE users.id = ? AND users.is_active = 1'
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// The account was deactivated after they logged in, so log them out.
if (!$user) {
    session_destroy();
    header('Location: /independenceProject/login.php');
    exit;
}

// The job shown on screen: their position (for example HOD) if they have one, otherwise their role.
$user['job'] = $user['position'] ?? $user['role'];
