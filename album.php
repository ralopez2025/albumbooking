<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Albums – LRGB</title>
  <link rel="stylesheet" href="album.css">
</head>
<body>

  <!-- Navbar -->
  <div class="navbar">
    <a href="homepage.php">Home</a>
    <a href="contact.php">Contact Us</a>
  </div>

  <!-- Album Listings -->
  <div class="albums">
    <!-- Low-End Section -->
    <div class="section">
      <h2>LOW-END</h2>
      <div class="album-list">
        <div class="album">
          <a href="L1.php"><img src="img/l1.png" alt="Low-End Album 1"></a>
          <p>₱6,000.00</p>
        </div>
        <div class="album">
          <a href="L2.php"><img src="img/l2.png" alt="Low-End Album 2"></a>
          <p>₱5,500.00</p>
        </div>
        <div class="album">
          <a href="L3.php"><img src="img/l3.png" alt="Low-End Album 3"></a>
          <p>₱2,000.00</p>
        </div>
        <div class="album">
          <a href="L4.php"><img src="img/l4.png" alt="Low-End Album 4"></a>
          <p>₱1,500.00</p>
        </div>
      </div>
    </div>

    <div class="divider"></div>

    <!-- High-End Section -->
    <div class="section">
      <h2>HIGH-END</h2>
      <div class="album-list">
        <div class="album">
          <a href="H1.php"><img src="img/h1.png" alt="High-End Album 1"></a>
          <p>₱25,000.00</p>
        </div>
        <div class="album">
          <a href="H2.php"><img src="img/h2.png" alt="High-End Album 2"></a>
          <p>₱14,000.00</p>
        </div>
        <div class="album">
          <a href="H3.php"><img src="img/h3.png" alt="High-End Album 3"></a>
          <p>₱11,000.00</p>
        </div>
        <div class="album">
          <a href="H4.php"><img src="img/h4.png" alt="High-End Album 4"></a>
          <p>₱10,000.00</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Next Button -->
  <div class="next-button">
    <button onclick="location.href='book.php';">NEXT</button>
  </div>

</body>
</html>
