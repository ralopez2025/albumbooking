<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch bookings with album selections
$result = $conn->query("
    SELECT b.*, a.album_name, a.quantity, b.total_amount, b.rush_fee
    FROM bookings b
    LEFT JOIN album_selection a ON b.id = a.booking_id
    WHERE b.user_id = $user_id 
    ORDER BY b.created_at DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Bookings</title>
    <link rel="stylesheet" href="my_bookings.css">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
 <header class="top-nav">
        <div class="logo-container">
        <img src="img/logo_with_name-removebg.png" alt="LRGB Logo">
        </div>
        <nav>
            <a href="homepage.php">Home</a>
            <a href="album.php">Albums</a>
            <a href="contact.php">Contact Us</a>
        </nav>
        <div class="user"> 
         <i class="fa-solid fa-user"></i> 
        <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>
</div>
    </header>
<main class="content">
    <div class="layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <h3>Menu</h3>
            <a href="my_bookings.php" class="active">📒 My Bookings</a>
            <a href="homepage.php">🏠 Dashboard</a>
            <a href=""><i class="fa-solid fa-user"></i>Account Settings</a>
            <a href="homepage.php">⬅ Back</a>
        </aside>

<?php if ($result->num_rows > 0): ?>
    <?php 
    $bookings = []; 

    // 🔹 Group bookings by booking_id
    while ($row = $result->fetch_assoc()) {
        $bookings[$row['id']]['info'] = $row;
        $bookings[$row['id']]['albums'][] = [
            'album_name' => $row['album_name'],
            'quantity'   => $row['quantity']
        ];
    }
    ?>

    <?php foreach ($bookings as $booking_id => $data): ?>
        <?php
            $info       = $data['info'];
            $albums     = $data['albums'];
            $total_qty  = 0;
            $album_list = [];

            foreach ($albums as $album) {
                if (!empty($album['album_name'])) {
                    $album_list[] = $album['album_name'] . " (" . $album['quantity'] . ")";
                    $total_qty += $album['quantity'];
                }
            }

            // ✅ Rush fee computation
            $rush_fee = (strtolower($info['order_type']) === 'rush') ? ($total_qty * 200) : 0;

            // ✅ Final total
            $final_total = $info['total_amount'] + $rush_fee;
        ?>

        <div class="booking-card">
            <p><strong>📅 Date:</strong> <?php echo $info['booking_date']; ?></p>
            <p><strong>💿 Albums:</strong> <?php echo implode(", ", $album_list); ?></p>
            <p><strong>📦 Total Quantity:</strong> <?php echo $total_qty; ?></p>
            <p><strong>💰 Total:</strong> ₱<?php echo number_format($final_total, 2); ?></p>
            <?php if ($rush_fee > 0): ?>
                <p><strong>⚡ Rush Fee:</strong> ₱<?php echo number_format($rush_fee, 2); ?></p>
            <?php endif; ?>
            <p><strong>💳 Payment:</strong> <?php echo $info['payment_option']; ?></p>
            <p><strong>📂 Album Type:</strong> <?php echo $info['album_type']; ?></p>
            <p><strong>🚚 Order Type:</strong> <?php echo $info['order_type']; ?></p>
            <p><strong>Status:</strong> <?php echo $info['status']; ?></p>
        </div>
            </main>
            
            
    <?php endforeach; ?>
<?php else: ?>
    <p>No bookings yet.</p>
<?php endif; ?>

</body>
</html>
