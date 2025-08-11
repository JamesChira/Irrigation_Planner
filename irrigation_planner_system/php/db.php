<?php
$mysqli = new mysqli("localhost", "root", "", "irrigation_planner");
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
?>