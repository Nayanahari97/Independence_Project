<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

// Someone who is already logged in does not need to show login page.
if (isset($_SESSION['user_id'])) {
    header('Location: /independenceProject/dashboard.php');
    exit;
}

$error = ''; //The message "Invalid email or password". It's filled in only if the login fails
$email = ''; //The email the user typed. After a failed login, it can be put back in the box

// A message from check_login.php (for example "signed out because you were inactive"), shown once.
$loginMessage = $_SESSION['login_message'] ?? '';
//remove the message from session, otherwise user would see signed out message every time refresh the log in.
unset($_SESSION['login_message']);

// This part runs only when the Sign in button is clicked.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Find an active user with this email. The ? is filled in by execute(),
    // so the typed text can never change the SQL (this prevents SQL injection).
    $stmt = $conn->prepare('SELECT id, password_hash FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]); //search the email
    $account = $stmt->fetch(); //hold the id and password_hash value in the account variable

    // The database stores only a hash of each password. password_verify() checks the typed password against it.
    // $account=Was a user found with this email?
    if ($account && password_verify($password, $account['password_hash'])) {
        // Give the browser a new session id, so an old one cannot be reused by someone else.
        session_regenerate_id(true);

        // Take the id from $account, save it in session with the name user_id. Saving the user's id in the session is what "being logged in" means.
        $_SESSION['user_id'] = $account['id'];
        $_SESSION['last_activity'] = time();   // the idle timeout starts counting from now

        log_action($conn, $account['id'], 'LOGIN');
        header('Location: /independenceProject/dashboard.php');
        exit;
    }

    // The same message for a wrong email or a wrong password,
    // so the form does not reveal which email addresses exist.
    $error = 'Invalid email or password. Please try again.';

    // Record the failed attempt in the PHP error log (never the password), so repeated
    // failures can be investigated. "no active account" means a wrong email or an inactive user.
    error_log('Failed login for "' . $email . '": ' . ($account ? 'wrong password' : 'no active account with this email'));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | UCSC Document and Item Request Approval</title>
    <link rel="stylesheet" href="/independenceProject/assets/css/style.css">
</head>
<body class="login-page">
<section class="login-brand">
    <div>
        <h1>UCSC</h1>
        <h2>Document and Item Request Approval Workflow System</h2>
        <p>Submit leave and item requests online and track them at every approval stage.</p>
    </div>
    <small>University of Colombo School of Computing</small>
</section>

<section class="login-panel">
    <form method="post" class="card login-card">
        <h2>Sign in</h2>

        <?php if ($loginMessage !== '' && $error === ''): ?>
            <p class="alert alert-info" role="status"><?= e($loginMessage) ?></p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="alert alert-error" role="alert">! &nbsp;<?= e($error) ?></p>
        <?php endif; ?>

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>

        <label for="password">Password</label>
        <div class="password-field">
            <input type="password" id="password" name="password" required>
            <button type="button" id="toggle-password" class="link-button">Show</button>
        </div>

        <button type="submit" class="button button-full">Sign in</button>

        <p class="help">Forgot password? Contact the system administrator</p>
    </form>
</section>

<script>
    // The Show / Hide button switches the password box between hidden dots and plain text.
    document.getElementById('toggle-password').addEventListener('click', function () {
        const passwordBox = document.getElementById('password');

        if (passwordBox.type === 'password') {
            passwordBox.type = 'text';
            this.textContent = 'Hide';
        } else {
            passwordBox.type = 'password';
            this.textContent = 'Show';
        }
    });
</script>
</body>
</html>
