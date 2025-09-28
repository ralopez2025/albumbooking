<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

// Ensure there is something to show
if (empty($_SESSION['pending_booking'])) {
    header("Location: book.php");
    exit();
}

$data = $_SESSION['pending_booking'];

// Calculate totals (same logic as before)
$totalAmount = 0;
$rushFee = 0;
$order_type = strtolower($data['order_type']);

foreach ($data['albums'] as $name => $album) {
    $qty   = intval($album['quantity']);
    $price = floatval($album['price']);
    if ($qty > 0) {
        $totalAmount += $qty * $price;
        if ($order_type === "rush") {
            $rushFee += $qty * 200;
        }
    }
}
$grandTotal = $totalAmount + $rushFee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Summary</title>
    <link rel="stylesheet" href="order-summary.css">
</head>
<body>
<div class="summary-container">
    <h2>📋 Order Summary</h2>

    <div class="details">
        <p><strong>Date:</strong> <?=htmlspecialchars($data['date'])?></p>
        <p><strong>Payment Option:</strong> <?=htmlspecialchars($data['payment_option'])?></p>
        <p><strong>Album Type:</strong> <?=htmlspecialchars($data['album_type'])?></p>
        <p><strong>Order Type:</strong> <?=htmlspecialchars($data['order_type'])?></p>
    </div>

    <h3>🖼 Selected Albums</h3>
    <table>
        <thead>
            <tr>
                <th>Album Name</th>
                <th>Quantity</th>
                <th>Price (₱)</th>
                <th>Subtotal (₱)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($data['albums'] as $name => $album): 
              if ((int)$album['quantity'] > 0): ?>
            <tr>
                <td><?=htmlspecialchars($name)?></td>
                <td><?=intval($album['quantity'])?></td>
                <td><?=number_format($album['price'],2)?></td>
                <td><?=number_format($album['quantity'] * $album['price'],2)?></td>
            </tr>
        <?php endif; endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <p><strong>Total:</strong> ₱<?=number_format($totalAmount,2)?></p>
        <?php if($rushFee>0): ?>
        <p><strong>Rush Fee:</strong> ₱<?=number_format($rushFee,2)?></p>
        <?php endif; ?>
        <p class="grand"><strong>Grand Total:</strong> ₱<?=number_format($grandTotal,2)?></p>
    </div>

    <?php if (!empty($data['frontPhoto'])): ?>
        <div class="photos">
            <p><strong>Front Photo:</strong></p>
            <img src="<?=htmlspecialchars($data['frontPhoto'])?>" alt="Front Photo">
        </div>
    <?php endif; ?>

    <?php if (!empty($data['allPhotos'])): ?>
        <p><strong>Other Photos:</strong> <?=count($data['allPhotos'])?> files uploaded</p>
    <?php endif; ?>

    <form method="post" action="save-booking.php">
        <button type="submit" name="confirm">✅ Confirm & Place Order</button>
    </form>
    <a href="book.php" class="back-link">⬅ Edit Booking</a>
</div>
</body>
</html>
