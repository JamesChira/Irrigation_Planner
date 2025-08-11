<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $crop = $_POST['crop'];
    $size = $_POST['size'];
    $soil = $_POST['soil'];
    $location = $_POST['location'];
    $uid = $_SESSION['user_id'];

    $stmt = $mysqli->prepare("INSERT INTO farms (user_id, crop_type, field_size, soil_type, location) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isdss", $uid, $crop, $size, $soil, $location);
    if ($stmt->execute()) {
        header("Location: ../views/dashboard.php");
    } else {
        echo "Failed to add farm.";
    }
}
?>