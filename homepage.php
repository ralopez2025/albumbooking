<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>LRGB - Homepage</title>
  <link rel="stylesheet" href="homepage.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
   <div class="header">
    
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
              <a href="my_bookings.php"><i class="fa-solid fa-book"></i> My Bookings</a>
              <a href="contact.php"><i class="fa-solid fa-id-badge"></i> Contact Us</a>
              <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>

        <!-- Existing nav links (right side) -->
    </div>

    <div class="content">
        <img src="img/logolrgb.png" alt="LRGB Logo" class="logo">
        <div class="text-container">
            <h1 class="title">L R G B</h1>
            <p class="subtitle">ALBUM FACTORY & <span>DIGITAL PRINTS</span></p>
            <a href="album.php" class="album-button">Go to Album</a>
        </div>
    </div>

    <script src="homepage.js"></script>
</body>
</html>
