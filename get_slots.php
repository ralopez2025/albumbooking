<?php
require 'config.php';

$stmt = $conn->prepare("SELECT booking_date, booked_count FROM booking_slots");
$stmt->execute();
$result = $stmt->get_result();
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[$row['booking_date']] = (int)$row['booked_count'];
}
header('Content-Type: application/json');
echo json_encode($data);
?>
