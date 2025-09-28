<?php
session_start();
require 'config.php';

$errors = [];
$success = "";

/* ---------- Handle Login ---------- */
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];

        header("Location: " . ($user['role'] === 'admin' ? 'admin.php' : 'homepage.php'));
        exit();
    } else {
        $errors[] = "Incorrect email or password.";
    }
}

/* ---------- Handle Register ---------- */
if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $Sname    = trim($_POST['Sname']);
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = "user";
    $contact = trim($_POST['contact']);
    $address = trim($_POST['address']);

    // Optional: Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $errors[] = "Email is already registered.";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (Sname, name, email, contact, address, password, role) VALUES (?, ?, ?, ?,?,?,?)");
        $stmt->bind_param("sssssss",$Sname, $name, $email, $contact, $address, $password, $role);
        if ($stmt->execute()) {
            $success = "Registration successful! Please log in.";
            echo "<script>window.registrationSuccess = true;</script>";
        } else {
            $errors[] = "Registration failed: " . $stmt->error;
        }

    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login & Register</title>
<link rel="stylesheet" href="login_register.css">
</head>
<body>
<div class="container">
    <img src="img/logolrgb.png" alt="Logo" class="logo" />
    <div class="tabs">
        <button id="loginTab" class="active" onclick="showTab('login')">Login</button>
        <button id="registerTab" onclick="showTab('register')">Register</button>
    </div>

    <?php
        foreach ($errors as $e) echo "<p class='error'>$e</p>";
        if ($success) echo "<p class='success'>$success</p>";
    ?>

    <!-- Login Form -->
    <form id="loginForm" class="active" method="post">
        <input type="hidden" name="action" value="login">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>

    <!-- Register Form -->
    <form id="registerForm" method="post">
        <input type="hidden" name="action" value="register">
        <input type="text" name="Sname" placeholder="Studio Name" required>
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="text" name="contact" placeholder="Contact No." required maxlength="11">
        <input type="text" name="address" placeholder="Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Register</button>
    </form>
</div>
</body>
<script src="login_register.js" defer></script>
</html>

