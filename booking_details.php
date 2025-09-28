<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    die("No booking ID provided.");
}

$booking_id = intval($_GET['id']);

// ✅ Fetch booking info
$stmt = $conn->prepare("
    SELECT 
        b.id, b.booking_date, b.order_type, b.status, b.payment_option, 
        COALESCE(b.total_amount,0) AS total_amount, 
        b.album_type, 
        u.name AS user_name, u.email, u.contact, u.Sname AS studio_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ?
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    die("Booking not found.");
}

// ✅ Album price list (pwede mong palitan depende sa actual prices)
$albumPrices = [
    "L1" => 6000,
    "L2" => 5500,
    "L3" => 2000,
    "L4" => 1500,
    "H1" => 25000,
    "H2" => 14000,
    "H3" => 11000,
    "H4" => 10000,
];

// ✅ Fetch ordered albums
$albumsQuery = $conn->query("
    SELECT album_name, quantity
    FROM album_selection
    WHERE booking_id = $booking_id
");

$totalQty = 0;
$albumList = [];
$albumsTotal = 0;

while ($a = $albumsQuery->fetch_assoc()) {
    $totalQty += $a['quantity'];

    // Kunin presyo base sa album_name
    $price = $albumPrices[$a['album_name']] ?? 0;
    $subtotal = $a['quantity'] * $price;
    $albumsTotal += $subtotal;

    $a['price'] = $price;
    $a['subtotal'] = $subtotal;
    $albumList[] = $a;
}

// ✅ Rush Fee
$rushFee = (strtolower($booking['order_type']) === "rush") ? ($totalQty * 200) : 0;

// ✅ Final total = sum ng lahat ng album subtotal + rush fee
$finalTotal = $albumsTotal + $rushFee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking Details</title>
    <link rel="stylesheet" href="booking_details.css">
</head>
<body>
    <div class="container">
        <h2>📖 Booking Details (ID: <?php echo $booking['id']; ?>)</h2>

        <p><b>Studio:</b> <?php echo htmlspecialchars($booking['studio_name']); ?></p>
        <p><b>Customer:</b> <?php echo htmlspecialchars($booking['user_name']); ?></p>
        <p><b>Email:</b> <?php echo htmlspecialchars($booking['email']); ?></p>
        <p><b>Contact:</b> <?php echo htmlspecialchars($booking['contact']); ?></p>
        <p><b>Date Reserved:</b> <?php echo $booking['booking_date']; ?></p>
        <p><b>Album Type:</b> <?php echo htmlspecialchars($booking['album_type']); ?></p>
        <p><b>Order Type:</b> <?php echo $booking['order_type']; ?></p>
        <p><b>Status:</b> <?php echo $booking['status']; ?></p>
        <p><b>Payment:</b> <?php echo $booking['payment_option']; ?></p>

        <h3>📀 Ordered Albums</h3>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr>
                <th>Album</th>
                <th>Qty</th>
                <th>Price (₱)</th>
                <th>Total Price Per Album (₱)</th>
            </tr>
            <?php foreach ($albumList as $a): ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['album_name']); ?></td>
                    <td><?php echo $a['quantity']; ?></td>
                    <td><?php echo number_format($a['price'], 2); ?></td>
                    <td><?php echo number_format($a['subtotal'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <br>
        <?php if ($rushFee > 0): ?>
    <div class="rush-fee">
        ⚡ Rush Fee: ₱<?php echo number_format($rushFee, 2); ?>
    </div>
<?php endif; ?>

<div class="final-total">
    💰 Final Total: ₱<?php echo number_format($finalTotal, 2); ?>
</div>


        <a href="bookings.php">⬅ Back to Bookings</a>
    </div>
</body>
</html>
