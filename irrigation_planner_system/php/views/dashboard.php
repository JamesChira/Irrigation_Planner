<?php
session_start();
include '../php/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
$uid = $_SESSION['user_id'];
$result = $mysqli->query("SELECT * FROM farms WHERE user_id = $uid");
include '../php/get_watering_advice.php';
$weather = getWeatherForecast();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Irrigation Planner System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(to right, #a8e063, #56ab2f);
            color: #fff;
            text-align: center;
        }
        .container {
            padding: 30px 20px;
            max-width: 500px;
            margin: auto;
            background-color: rgba(0,0,0,0.2);
            border-radius: 20px;
            margin-top: 40px;
        }
        input, select {
            padding: 12px;
            margin: 10px 0;
            width: 100%;
            border-radius: 10px;
            border: none;
        }
        button {
            padding: 12px 30px;
            border: none;
            background: #fff;
            color: #2d6a4f;
            border-radius: 25px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background-color: #2d6a4f;
            color: #fff;
        }
        a {
            color: #fff;
            text-decoration: underline;
        }
        .farm {
            background: rgba(255,255,255,0.9);
            color: #333;
            margin: 20px auto;
            padding: 20px;
            border-radius: 15px;
            max-width: 500px;
            text-align: left;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Farmer Dashboard</h2>
        <p><strong>Today's Weather:</strong> <?php echo $weather; ?></p>
        <a href="add_farm.html"><button>Add New Farm</button></a>
        <h3>Your Farms</h3>
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="farm">
                <p><strong>Crop:</strong> <?= $row['crop_type'] ?></p>
                <p><strong>Size:</strong> <?= $row['field_size'] ?> acres</p>
                <p><strong>Soil:</strong> <?= $row['soil_type'] ?></p>
                <p><strong>Location:</strong> <?= $row['location'] ?></p>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>