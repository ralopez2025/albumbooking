<?php
session_start();
require 'config.php';
require 'vendor/autoload.php';   // Load PHPMailer & Dompdf

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dompdf\Dompdf;

// --- Check session ---
if (!isset($_SESSION['user_id']) || empty($_SESSION['pending_booking'])) {
    header("Location: book.php");
    exit();
}

$frontPhotoPath = null;
$allPhotosPath = []; // ✅ Always an array

// --- Retrieve booking info from session ---
$booking = $_SESSION['pending_booking'];
$user_id = $_SESSION['user_id'];
$date = $booking['date'];
$payment = $booking['payment_option'];
$album_type = $booking['album_type'];
$order_type = $booking['order_type'];
$albums = $booking['albums'];


// ------------------ Prepare directories (absolute) ------------------
if (!is_dir("final/front")) mkdir("final/front", 0777, true);
if (!is_dir("final/all")) mkdir("final/all", 0777, true);

if (!empty($booking['frontPhoto']) && file_exists($booking['frontPhoto'])) {
    $newPath = "final/front/" . basename($booking['frontPhoto']);
    rename($booking['frontPhoto'], $newPath);
    $frontPhotoPath = $newPath;
}

// --- Move all other photos ---
if (!empty($booking['allPhotos']) && is_array($booking['allPhotos'])) {
    foreach ($booking['allPhotos'] as $p) {
        if (file_exists($p)) {
            $newPath = "final/all/" . basename($p);
            rename($p, $newPath);
            $allPhotosPath[] = $newPath;
        }
    }
}

// Convert all photos array to string for DB storage
$allPhotosDb = !empty($allPhotosPath) ? implode(',', $allPhotosPath) : '';

// --- Compute totals ---
$totalAmount = 0;
$rushFee = 0;
foreach ($albums as $name => $album) {
    $qty = intval($album['quantity']);
    $price = floatval($album['price']);
    if ($qty > 0) {
        $totalAmount += $qty * $price;
        if (strtolower($order_type) === "rush") $rushFee += $qty * 200;
    }
}
$grandTotal = $totalAmount + $rushFee;


// --- Begin transaction ---
$conn->begin_transaction();

try {
    // --- Slot availability ---
    $stmtSlot = $conn->prepare("SELECT booked_count FROM booking_slots WHERE booking_date=?");
    $stmtSlot->bind_param("s", $date);
    $stmtSlot->execute();
    $slotRes = $stmtSlot->get_result()->fetch_assoc();

    if ($slotRes && $slotRes['booked_count'] >= 50) {
        throw new Exception("Date fully booked.");
    }

    if ($slotRes) {
        $stmtUpdate = $conn->prepare("UPDATE booking_slots SET booked_count = booked_count + 1 WHERE booking_date=?");
        $stmtUpdate->bind_param("s", $date);
        $stmtUpdate->execute();
    } else {
        $stmtInsert = $conn->prepare("INSERT INTO booking_slots (booking_date, booked_count) VALUES (?,1)");
        $stmtInsert->bind_param("s", $date);
        $stmtInsert->execute();
    }

    // --- Insert booking ---
    $stmt = $conn->prepare("INSERT INTO bookings
        (user_id, booking_date, payment_option, album_type, order_type, status,
         total_amount, rush_fee, front_photo, all_photos)
        VALUES (?,?,?,?,?,'pending',?,?,?,?)");

        $allPhotosStr = implode(",", $allPhotosPath);
    $stmt->bind_param(
        "issssddss",
        $user_id, $date, $payment, $album_type, $order_type,
        $totalAmount, $rushFee, $frontPhotoPath, $allPhotosStr
    );
    $stmt->execute();
    $booking_id = $stmt->insert_id;

    // --- Insert album selections ---
    foreach ($albums as $name => $a) {
        if (intval($a['quantity']) > 0) {
            $stmtAlbum = $conn->prepare(
                "INSERT INTO album_selection (booking_id, album_name, quantity) VALUES (?,?,?)"
            );
            $stmtAlbum->bind_param("isi", $booking_id, $name, $a['quantity']);
            $stmtAlbum->execute();
        }
    }

    $conn->commit();

    // --- Clear pending booking session ---
    unset($_SESSION['pending_booking']);

    // --- Fetch user details ---
    $stmtUser = $conn->prepare("SELECT name, contact, address, email FROM users WHERE id=?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userRes = $stmtUser->get_result()->fetch_assoc();
    $userName = $userRes['name'];
    $userContact = $userRes['contact'];
    $userAddress = $userRes['address'];
    $userEmail = $userRes['email'];

    $adminEmail = "lopezrandolf25@gmail.com"; // <-- replace with actual admin email

    // --- Build album table for PDF ---
    $albumHtml = "<table style='width:100%; border-collapse: collapse;' border='1'>
    <tr style='background-color:#f2f2f2;'>
        <th style='padding:8px;'>Album Name</th>
        <th style='padding:8px;'>Quantity</th>
        <th style='padding:8px;'>Price</th>
        <th style='padding:8px;'>Subtotal</th>
    </tr>";

    foreach ($albums as $name => $album) {
        $qty = intval($album['quantity']);
        $price = floatval($album['price']);
        if ($qty > 0) {
            $subtotal = $qty * $price;
            $albumHtml .= "<tr>
                <td style='padding:8px;'>{$name}</td>
                <td style='padding:8px;'>{$qty}</td>
                <td style='padding:8px;'>₱" . number_format($price,2) . "</td>
                <td style='padding:8px;'>₱" . number_format($subtotal,2) . "</td>
            </tr>";
        }
    }
    $albumHtml .= "</table>";

    // --- Generate Sales Invoice HTML with LRGB logo ---
    $logoPath = __DIR__ . "\img\logo_with_name-removebg.png"; // <-- path to your LRGB logo
    $logoData = file_exists($logoPath) ? base64_encode(file_get_contents($logoPath)) : '';

    $html = "
    <div style='text-align:center;'>
        " . ($logoData ? "<img src='data:image/png;base64,{$logoData}' style='max-width:150px; margin-bottom:10px;'/>" : "") . "
        <h1>LRGB Photo Album Service</h1>
        <h2>Sales Invoice #{$booking_id}</h2>
    </div>
    <p><strong>User:</strong> {$userName}</p>
    <p><strong>Contact:</strong> {$userContact}</p>
    <p><strong>Address:</strong> {$userAddress}</p>
    <p><strong>Date:</strong> {$date}</p>
    <p><strong>Payment:</strong> {$payment}</p>
    <p><strong>Album Type:</strong> {$album_type}</p>
    <p><strong>Order Type:</strong> {$order_type}</p>
    <h3>Album Orders</h3>
    {$albumHtml}
    <p><strong>Total Amount:</strong> ₱" . number_format($totalAmount,2) . "</p>
    <p><strong>Rush Fee:</strong> ₱" . number_format($rushFee,2) . "</p>
    <p><strong>Grand Total:</strong> ₱" . number_format($grandTotal,2) . "</p>
    ";

    $pdfFile = __DIR__ . "/invoices/sales-invoice-{$booking_id}.pdf";
    if (!file_exists(__DIR__ . "/invoices")) mkdir(__DIR__ . "/invoices", 0777, true);

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->render();
    file_put_contents($pdfFile, $dompdf->output());

    // --- Send emails ---
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'lopezrandolf25@gmail.com';  // your Gmail
        $mail->Password   = 'uuwl ohlt kvks oqzj';       // Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('lopezrandolf25@gmail.com', 'LRGB Photo Album Service');

        // Send to user
        $mail->addAddress($userEmail);
        $mail->Subject = "Sales Invoice #{$booking_id}";
        $mail->Body = "Hello,\n\nPlease find attached your sales invoice.\n\nThank you!";
        $mail->addAttachment($pdfFile);
        $mail->send();
        $mail->clearAddresses();
        $mail->clearAttachments();

        // Send to admin
        $mail->addAddress($adminEmail);
        $mail->Subject = "New Booking: Sales Invoice #{$booking_id}";
        $mail->Body = "Hello Admin,\n\nA new booking has been placed by {$userEmail}.\nPlease find attached the sales invoice for confirmation.";
        $mail->addAttachment($pdfFile);
        $mail->send();

    } catch (Exception $e) {
        error_log("Email error: {$mail->ErrorInfo}");
    }

    // --- Success page ---
    echo "<!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'><title>Order Confirmed</title>
    <style>
      .btn {padding:10px 20px; margin:10px; background:#4CAF50; color:#fff;
            text-decoration:none; border-radius:5px;}
      .btn-secondary {background:#2196F3;}
    </style>
    </head>
    <body>
        <h2>Order Confirmed!</h2>
        <p>Your invoice has been emailed to <strong>{$userEmail}</strong>.</p>
        <a class='btn' href='invoices/" . basename($pdfFile) . "' target='_blank'>📄 Download Invoice</a>
        <a class='btn btn-secondary' href='my_bookings.php'>➡ Go to My Bookings</a>
    </body>
    </html>";

} catch (Exception $e) {
    $conn->rollback();
    echo "Error: " . $e->getMessage();
}
