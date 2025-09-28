<?php
session_start();
require 'config.php';
require 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// ✅ Handle Update (status update from form)
// ✅ Handle Update (status update from form)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $reservation_id = intval($_POST['reservation_id']);
    $status = $_POST['new_status'];
    $payment_option = $_POST['payment_option'];

    // 🔎 Get total_amount, total_qty, user email and name
    $q = $conn->prepare("
        SELECT b.total_amount, b.order_type, COALESCE(SUM(a.quantity), 0) AS total_qty, u.email, u.name
        FROM bookings b
        LEFT JOIN album_selection a ON b.id = a.booking_id
        JOIN users u ON b.user_id = u.id
        WHERE b.id = ?
        GROUP BY b.id
    ");
    $q->bind_param("i", $reservation_id);
    $q->execute();
    $res = $q->get_result();
    $row = $res->fetch_assoc();

    // ✅ Compute rush_fee
    $rush_fee = (strtolower($row['order_type']) === 'rush') ? ($row['total_qty'] * 200) : 0;
    $final_total = $row['total_amount'] + $rush_fee;

    // ✅ Update booking
    $stmt = $conn->prepare("UPDATE bookings SET status=?, payment_option=?, total_amount=? WHERE id=?");
    $stmt->bind_param("ssdi", $status, $payment_option, $final_total, $reservation_id);
    $stmt->execute();

    // ✅ Send email if status is Confirmed or Completed
   if (in_array(strtolower($status), ['confirmed', 'completed'])) {
    $userEmail = $row['email'];
    $userName = $row['name'];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'lopezrandolf25@gmail.com';  // Gmail
        $mail->Password   = 'uuwl ohlt kvks oqzj';       // App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('lopezrandolf25@gmail.com', 'LRGB Photo Album Service');
        $mail->addAddress($userEmail);
        $mail->isHTML(true); // Enable HTML email

        // Path to your logo
        $logoPath = __DIR__ . "/img/logo_with_name-removebg.png"; 
        $logoData = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : '';

        if (strtolower($status) === 'confirmed') {
            $mail->Subject = "Booking Confirmed - LRGB Photo Album Service";
            $mail->Body = "
                <div style='text-align:center;'>
                    ".($logoData ? "<img src='data:image/png;base64,{$logoData}' style='max-width:150px; margin-bottom:10px;'/>" : "")."
                    <h2 style='color:green;'>BOOKING CONFIRMED</h2>
                </div>
                <p>Hello <strong>$userName</strong>,</p>
                <p>Your booking (ID: <strong>$reservation_id</strong>) has been 
                <span style='color:green; font-weight:bold;'>CONFIRMED</span>.</p>
                <p>Thank you for choosing us!</p>
            ";
        } else { // Completed
            $mail->Subject = "Booking Completed - LRGB Photo Album Service";
            $mail->Body = "
                <div style='text-align:center;'>
                    ".($logoData ? "<img src='data:image/png;base64,{$logoData}' style='max-width:150px; margin-bottom:10px;'/>" : "")."
                    <h2 style='color:blue;'>BOOKING COMPLETED</h2>
                </div>
                <p>Hello <strong>$userName</strong>,</p>
                <p>Your booking (ID: <strong>$reservation_id</strong>) has been 
                <span style='color:blue; font-weight:bold;'>COMPLETED</span>.</p>
                <p>Thank you for choosing us!</p>
            ";
        }

        $mail->send();
    } catch (Exception $e) {
        error_log("Email error: {$mail->ErrorInfo}");
    }
}

    header("Location: bookings.php");
    exit();
}




$result = $conn->query("
    SELECT 
        b.id,
        b.booking_date,
        b.order_type,
        b.status,
        b.payment_option,
        b.total_amount,
        b.created_at,
        b.album_type,
        u.name AS user_name,
        u.email,
        u.contact,
        u.Sname AS studio_name,
        GROUP_CONCAT(CONCAT(a.album_name, ' (', a.quantity, ')') SEPARATOR ', ') AS album_list,
        COALESCE(SUM(a.quantity), 0) AS total_qty,
        -- ✅ Rush fee = 200 × total_qty kung rush
        CASE 
            WHEN LOWER(b.order_type) = 'rush' THEN (COALESCE(SUM(a.quantity), 0) * 200)
            ELSE 0
        END AS rush_fee,
        -- ✅ Grand total = total_amount + rush_fee
        (b.total_amount + 
            CASE 
                WHEN LOWER(b.order_type) = 'rush' THEN (COALESCE(SUM(a.quantity), 0) * 200) 
                ELSE 0 
            END
        ) AS grand_total
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN album_selection a ON b.id = a.booking_id
    GROUP BY b.id
    ORDER BY 
        b.booking_date ASC, 
        FIELD(LOWER(b.order_type), 'rush', 'regular') ASC,
        grand_total DESC
");


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Bookings</title>
    <link rel="stylesheet" href="bookings.css">
</head>
<body>

    <header>
    <h1>📚 Admin Dashboard - Album Book Reservation</h1>
  </header>

    <div class="container">
        <h2 class="title">📋 Customer Reservations</h2>
        <div>
    <a href="admin.php" class="back-btn">⬅ Back to Dashboard</a>
</div>

        <!-- ✅ Bookings Table -->
        <table class="bookings-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Studio</th>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Date Reserved</th>
                    <th>Album Type</th>
                    <th>Order Type</th>
                    <th>Rush Fee</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="action-col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): 
                        $grand_total = $row['total_amount'] + $row['rush_fee'];
                    ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['studio_name'] ?? "-"); ?></td>
                            <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email'] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($row['contact'] ?? ""); ?></td>
                            <td><?php echo $row['booking_date']; ?></td>
                            <td><?php echo htmlspecialchars($row['album_type'] ?? "-"); ?></td>
                            <td><?php echo $row['order_type']; ?></td>
                            <td>₱<?php echo number_format($row['rush_fee'], 2); ?></td>
                            <td><?php echo $row['payment_option']; ?></td>
                            <td>₱<?php echo number_format($grand_total, 2); ?></td>
                            <td><?php echo $row['status']; ?></td>
                             <td class="action-col">
            <a href="booking_details.php?id=<?php echo $row['id']; ?>">
                <button type="button">🔍</button>
            </a>
        </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="14">No bookings found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- ✅ Update Section -->
        <div class="update-section">
            <h3>Update Reservation</h3>
            <form method="POST">
                <label for="reservation_id">Reservation ID:</label>
                <input type="number" name="reservation_id" placeholder="Enter Reservation ID" required>

                <label for="new_status">New Status:</label>
                <select name="new_status" id="new_status">
                    <option value="Pending">Pending</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Completed">Completed</option>
                </select>   


                <button type="submit" name="update">✅ Update</button>
            </form>
        </div>
    </div>
</body>
</html>
