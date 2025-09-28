<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head><title>Admin Dashboard</title></head>
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<body>
    <header class="top-nav">
        <div class="logo-container">
        <img src="img/logo_with_name-removebg.png" alt="LRGB Logo">
    </div>
        <!-- Profile dropdown (left side) -->
        <div class="profile-dropdown" id="profileDropdown">
            <button class="profile-btn" onclick="toggleProfileMenu()">
              <i class="fa-solid fa-user"></i> 
              <?php echo htmlspecialchars($_SESSION['name']); ?>
              <i class="fa-solid fa-caret-down"></i>
            </button>
            <div class="profile-menu" id="profileMenu">
              <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>

        
    </header>
<main class="content">
    <div class="layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <h3>Menu</h3>
            <a href="bookings.php" class="active">📒 Manage Bookings</a>
            <a href="user.php"><i class="fa-solid fa-user"></i>Users</a>
        </aside>

<h2 class="title-content">Admin Panel - Welcome <?php echo $_SESSION['name']; ?>!</h2>
<script src="admin.js"></script>
</body>
</html>
