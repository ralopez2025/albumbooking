<?php
session_start();
require 'config.php';

// ✅ Check if user is logged in as "user"
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
     
    if (empty($_POST['date'])) {
        $_SESSION['error'] = "⚠ Please select a booking date before continuing.";
        header("Location: book.php");
        exit();
    }
    // --- make sure temp folders exist ---
    if (!is_dir("temp/front")) mkdir("temp/front", 0777, true);
    if (!is_dir("temp/all")) mkdir("temp/all", 0777, true);

    // --- store booking info into session ---
    $_SESSION['pending_booking'] = [
        'date'           => $_POST['date'],
        'payment_option' => $_POST['paymentOption'],
        'album_type'     => $_POST['albumType'],
        'order_type'     => $_POST['orderType'],
        'albums'         => $_POST['albums'] ?? []
    ];

    // --- Front photo ---
     if (!empty($_FILES['frontPhoto']['tmp_name']) && is_uploaded_file($_FILES['frontPhoto']['tmp_name'])) {
        $newName = uniqid("front_") . "_" . basename($_FILES['frontPhoto']['name']);
        $tmpPath = "temp/front/" . $newName;
        move_uploaded_file($_FILES['frontPhoto']['tmp_name'], $tmpPath);
        $_SESSION['pending_booking']['frontPhoto'] = $tmpPath;
    }

    // --- All Other Photos Upload ---
    if (!empty($_FILES['allPhotos']['tmp_name'][0])) {
        $allTmp = [];
        foreach ($_FILES['allPhotos']['tmp_name'] as $i => $tmp) {
            if ($_FILES['allPhotos']['error'][$i] === UPLOAD_ERR_OK && is_uploaded_file($tmp)) {
                $newName = uniqid("all_") . "_" . basename($_FILES['allPhotos']['name'][$i]);
                $tmpPath = "temp/all/" . $newName;
                move_uploaded_file($tmp, $tmpPath);
                $allTmp[] = $tmpPath;
            }
        }
        $_SESSION['pending_booking']['allPhotos'] = $allTmp;
    }

    header("Location: order-summary.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Book</title>
    <link rel="stylesheet" href="book.css">
</head>
<body>
 <!-- NAVBAR -->
 <div class="navbar">
    <a href="homepage.php">Home</a>
    <a href="album.php">Albums</a>
    <a href="contact.php">Contact Us</a>
  </div>


<form method="post" id="bookingForm" enctype="multipart/form-data" class="container">
    <h1 class="main-title">Reserve Your Photo Album</h1>
    <div class="calendar-nav">
    <button type="button" id="prevMonth">⬅ Prev</button>
    <span id="monthLabel"></span>
    <button type="button" id="nextMonth">Next ➡</button>
    </div>

    <div id="calendar" class="calendar-grid"></div>
    <input type="hidden" name="date" id="dateInput" required>
    <p id="slotInfo"></p>
    <button type="button" id="bookDateBtn">✅ Book Date</button>
    <p id="bookedDate" style="display:none; font-weight:bold; color:#2e7d32;"></p>
    <br><br>

<!-- Album Selection -->
<div class="album-selection">
<div class="album-grid">
    <div class="album-item">
    <h2>Low-End Albums</h2>
    <div class="album-list" required>
            <label class="album-label">
            <img src="img/l1.png" alt="L1" class="album-image" />
                L1 – ₱6000 
                <input type="number"  class="album-quantity" name="albums[L1][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[L1][price]" value="6000">
            </label>
            <label class="album-label">
                <img src="img/l2.png" alt="L2" class="album-image" />
                L2 – ₱5500 
                <input type="number" class="album-quantity" name="albums[L2][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[L2][price]" value="5500">
            </label>
            <label class="album-label">
                <img src="img/l3.png" alt="L3" class="album-image" />
                L3 – ₱2000 
                <input type="number" class="album-quantity" name="albums[L3][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[L3][price]" value="2000">
            </label>
            <label class="album-label">
                <img src="img/l4.png" alt="L4" class="album-image" />
                L4 – ₱1500 
                <input type="number" class="album-quantity" name="albums[L4][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[L4][price]" value="1500">
            </label>
        </div>
</div>

        <div class="album-item">
            <h2>High-End Albums</h2>
            <div class="album-list">
            <label class="album-label">
                <img src="img/h1.png" alt="H1" class="album-image" />
                H1 – ₱25000 
                <input type="number" class="album-quantity" name="albums[H1][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[H1][price]" value="25000">
            </label>
            <label class="album-label">
                <img src="img/h2.png" alt="H2" class="album-image" />
                H2 – ₱14000 
                <input type="number" class="album-quantity" name="albums[H2][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[H2][price]" value="14000">
            </label>
            <label class="album-label">
                <img src="img/h3.png" alt="H3" class="album-image" />
                H3 – ₱11000 
                <input type="number" class="album-quantity" name="albums[H3][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[H3][price]" value="11000">
            </label>
            <label class="album-label">
                <img src="img/h4.png" alt="H4" class="album-image" />
                H4 – ₱10000 
                <input type="number" class="album-quantity" name="albums[H4][quantity]" min="0" max="10" value="0">
                <input type="hidden" name="albums[H4][price]" value="10000">
            </label>
        </div>
     </div>
  </div>
</div>
</div>
    <!-- Payment Option -->
     <div class="styled-order-description"> 
    <label class="styled-order-heading">Payment Option</label>
    <select class="styled-dropdown" name="paymentOption" required>
        <option value="COD">Cash on Delivery</option>
        <option value="Cheque">Cheque</option>
    </select>
</div>

    <!-- Album Type -->
     <div class="styled-order-description">
    <label class="styled-order-heading">Album Type</label>
    <select class="styled-dropdown" name="albumType" required>
        <option value="Wedding">Wedding Album</option>
        <option value="Birthday">Birthday Album</option>
        <option value="Debut">Debut Album</option>
        <option value="Family">Family Album</option>
    </select>
</div>

    <div class="styled-order-description">
    <label class="styled-order-heading">Order Option</label>
    <select class="styled-dropdown" name="orderType" required>
        <option value="Regular">Regular Orders (5–12 days)</option>
        <option value="Rush">Rush Orders (3–5 days)</option>
    </select>
</div>

    <div class="upload-photo-section">
      <h2>Upload Your Photos</h2>
        
      <!-- Upload for Front Page -->
      <div class="upload-front-photo">
        <label for="frontPhoto">Front Page Photo (1 only):</label>
        <input type="file" id="frontPhoto" name="frontPhoto" accept="image/*" required/>
        <img id="frontPhotoPreview" style="display:none; max-width: 200px; margin-top: 10px;" alt="Front Preview"/>
      </div>
    
      <!-- Upload for All Photos -->
      <div class="upload-all-photos">
        <label for="allPhotos">All Other Photos (Multiple):</label>
        <input type="file" id="allPhotos" name="allPhotos[]" accept="image/*" multiple required />
        <p id="photoCount" style="font-style: italic; margin-top: 5px;"></p>
      </div>
    </div>

    <button class="order-summary" type="submit">Order Summary</button>
    <p id="formError" style="color: red; font-weight: bold; margin-top: 10px; display: none;"></p>
</form>
</div>
</body>
<script src="calendar.js"></script>
<script src="book.js"></script>
</html>
