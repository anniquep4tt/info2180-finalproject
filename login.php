<?php
session_start();
require_once 'includes/db.php';

// Already logged in? Go to the dashboard
if (isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        echo json_encode(['success' => false, 'error' => 'Please enter your email and password.']);
        exit;
    }

    $stmt = $conn->prepare('SELECT id, firstname, lastname, password, role FROM Users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int)$user['id'];     // contacts pages rely on this exact key
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['firstname'] . ' ' . $user['lastname'];
        echo json_encode(['success' => true, 'redirect' => 'dashboard.php']);
    } else {
        // Same message for wrong email or wrong password
        echo json_encode(['success' => false, 'error' => 'Invalid email or password.']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Dolphin CRM</title>
    <link rel="stylesheet" href="style.css">
    <script src="/info2180-finalproject/ajax.js" defer></script>
</head>
<body>
    <h1>Dolphin CRM</h1>
    <div id="message"></div>

    <form id="login-form">
        <label>Email <input type="email" name="email" required></label>
        <label>Password <input type="password" name="password" required></label>
        <button type="submit">Login</button>
    </form>

    <script>
    const form = document.getElementById('login-form');
    const msg  = document.getElementById('message');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        msg.textContent = '';
        try {
            const res  = await fetch('login.php', { method: 'POST', body: new FormData(form) });
            const data = await res.json();
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                msg.style.color = 'red';
                msg.textContent = data.error;
            }
        } catch (err) {
            msg.style.color = 'red';
            msg.textContent = 'Something went wrong. Please try again.';
        }
    });
    </script>
</body>
</html>