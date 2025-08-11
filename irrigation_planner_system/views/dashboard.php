<?php
session_start();
include '../php/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../views/login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user details maintaining this code add classy navigation bar 
$user_stmt = $mysqli->prepare("SELECT name, email, phone FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_stmt->bind_result($name, $email, $phone);
$user_stmt->fetch();
$user_stmt->close();

// Add farm logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crop'])) {
    $crop = $_POST['crop'];
    $size = $_POST['size'];
    $soil = $_POST['soil'];
    $location = $_POST['location'];

    $stmt = $mysqli->prepare("INSERT INTO farms (user_id, crop_type, field_size, soil_type, location) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isdss", $user_id, $crop, $size, $soil, $location);
    if ($stmt->execute()) {
        $farm_id = $stmt->insert_id;

        $today = new DateTime();
        $liters_per_acre = 100;
        for ($i = 0; $i <= 9; $i += 3) {
            $date = clone $today;
            $date->modify("+$i days");
            $date_str = $date->format("Y-m-d");
            $liters = $size * $liters_per_acre;
            $advice = ($i === 3) ? "Rain expected, check soil before watering." : "Water as scheduled.";
            $ws = $mysqli->prepare("INSERT INTO watering_schedule (farm_id, date, water_needed_liters, advice) VALUES (?, ?, ?, ?)");
            $ws->bind_param("isds", $farm_id, $date_str, $liters, $advice);
            $ws->execute();
            $ws->close();
        }
    }
    $stmt->close();
}

// Get farms
$farm_stmt = $mysqli->prepare("SELECT * FROM farms WHERE user_id = ?");
$farm_stmt->bind_param("i", $user_id);
$farm_stmt->execute();
$farm_result = $farm_stmt->get_result();

// Water usage (chart)
$usage_stmt = $mysqli->prepare("
    SELECT date, water_needed_liters 
    FROM watering_schedule 
    WHERE farm_id IN (SELECT id FROM farms WHERE user_id = ?) 
    ORDER BY date DESC LIMIT 7
");
$usage_stmt->bind_param("i", $user_id);
$usage_stmt->execute();
$usage_result = $usage_stmt->get_result();
$dates = []; $volumes = [];
while ($row = $usage_result->fetch_assoc()) {
    $dates[] = $row['date'];
    $volumes[] = $row['water_needed_liters'];
}
$usage_stmt->close();

// Upcoming watering schedule
$schedule_stmt = $mysqli->prepare("
    SELECT date, water_needed_liters, advice 
    FROM watering_schedule 
    WHERE farm_id IN (SELECT id FROM farms WHERE user_id = ?) 
      AND date >= CURDATE()
    ORDER BY date ASC LIMIT 5
");
$schedule_stmt->bind_param("i", $user_id);
$schedule_stmt->execute();
$schedule_result = $schedule_stmt->get_result();
$schedule_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmer Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root{
            --green-700: #2e7d32;
            --green-600: #388e3c;
            --green-800: #1b5e20;
            --accent: #c8e6c9;
            --danger: #c62828;
            --muted-bg: #f4f9f4;
            --card-bg: #ffffff;
            --radius: 10px;
            --max-width: 1100px;
        }

        *{box-sizing: border-box;}
        body {
            background: var(--muted-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 0;
            margin: 0;
            color: #222;
            -webkit-font-smoothing:antialiased;
        }

        /* Header / Nav */
        header {
            background: linear-gradient(90deg, var(--green-700), var(--green-600));
            color: white;
            padding: 0.6rem 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 3px 16px rgba(10,10,10,0.08);
        }

        .nav {
            width: 100%;
            max-width: var(--max-width);
            display: flex;
            gap: 1rem;
            align-items: center;
            justify-content: space-between;
        }

        .brand {
            display:flex;
            gap:.75rem;
            align-items:center;
        }
        .brand .logo {
            width:44px;
            height:44px;
            border-radius:8px;
            background: rgba(255,255,255,0.12);
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:700;
            font-size:1.05rem;
            box-shadow: inset 0 -8px 12px rgba(0,0,0,0.08);
        }
        .brand h1 {
            margin:0;
            font-size:1.1rem;
            letter-spacing:0.2px;
        }
        nav ul {
            list-style:none;
            margin:0;
            padding:0;
            display:flex;
            gap: .5rem;
            align-items:center;
        }
        nav a {
            color: rgba(255,255,255,0.95);
            text-decoration:none;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight:600;
            font-size:0.95rem;
            transition: background .18s, transform .08s;
        }
        nav a:hover { background: rgba(255,255,255,0.08); transform: translateY(-2px); }

        .user-area {
            display:flex;
            gap:.6rem;
            align-items:center;
        }
        .user-name {
            background: rgba(255,255,255,0.08);
            padding:6px 10px;
            border-radius:8px;
            font-weight:600;
            font-size:0.95rem;
        }
        .logout-btn {
            background: var(--danger);
            color: white;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 8px;
            font-weight:700;
        }
        .logout-btn:hover { background: #a81f1f; }

        /* Mobile toggle */
        .hamburger {
            display:none;
            background: transparent;
            border: none;
            color: white;
            font-size: 1.3rem;
            padding:6px;
        }

        /* Container & cards */
        .container {
            max-width: var(--max-width);
            margin: 1.4rem auto;
            padding: 0 1rem;
        }

        .grid {
            display:grid;
            grid-template-columns: 1fr 360px;
            gap: 1rem;
        }

        @media (max-width: 980px) {
            .grid { grid-template-columns: 1fr; }
            nav ul { display:none; position:absolute; top:64px; left:0; right:0; background: linear-gradient(90deg,var(--green-700),var(--green-600)); padding:12px 16px; flex-direction:column; gap:8px; }
            .hamburger { display:inline-block; }
        }

        .card {
            background: var(--card-bg);
            padding: 1.25rem;
            margin-bottom: 1rem;
            border-radius: var(--radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }

        .section-title {
            font-size: 1.05rem;
            margin-bottom: 0.8rem;
            color: var(--green-600);
            display:flex;
            align-items:center;
            gap:.6rem;
        }

        ul {
            list-style: none;
            padding-left: 0.6rem;
            margin: 0;
        }

        li {
            margin-bottom: 0.5rem;
            padding-left: 0.5rem;
            border-left: 4px solid var(--accent);
            padding-top:6px;
            padding-bottom:6px;
            border-radius:6px;
            background: #fbfffb;
        }

        canvas { background: #fff; padding: 1rem; border-radius: 8px; display:block; width:100%; height:auto; }

        form input, form select {
            padding: 10px;
            margin-bottom: 10px;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size:0.95rem;
        }

        form button {
            padding: 10px 20px;
            background: var(--green-700);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        form button:hover { background: var(--green-800); }

        footer {
            text-align: center;
            padding: 1rem;
            background: #eaf7ef;
            color: #555;
            font-size: 0.9rem;
            margin-top: 1.2rem;
        }

        /* small helper */
        .muted { color: #666; font-size:0.95rem; }
        .farm-list { display:flex; flex-direction:column; gap:.6rem; }
        .farm-item { padding:10px; border-radius:8px; background: linear-gradient(180deg,#fff,#fbfffb); border:1px solid #efefef; }
    </style>
</head>
<body>

<!-- Header -->
<header>
    <div class="nav">
        <div class="brand">
            <div class="logo">IP</div>
            <h1>Irrigation Planner</h1>
        </div>

        <button class="hamburger" id="navToggle" aria-label="Toggle navigation">☰</button>

        <nav id="mainNav">
            <ul>
                <li><a href="#">Dashboard</a></li>
                <li><a href="#farms">Farms</a></li>
                <li><a href="#schedule">Schedule</a></li>
                <li><a href="#usage">Usage</a></li>
                <?php if (isset($email) && $email === 'admin@gmail.com'): ?>
                    <li><a href="../views/admin.php">Admin</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="user-area">
            <div class="user-name"><?= htmlspecialchars($name ?: 'Farmer') ?></div>
            <a class="logout-btn" href="../php/logout.php">Logout</a>
        </div>
    </div>
</header>

<!-- Main Content -->
<div class="container">
    <div class="grid">
        <!-- Main column -->
        <div>
            <div class="card">
                <div class="section-title">Your Details</div>
                <ul>
                    <li><strong>Name:</strong> <?= htmlspecialchars($name) ?></li>
                    <li><strong>Email:</strong> <?= htmlspecialchars($email) ?></li>
                    <li><strong>Phone:</strong> <?= htmlspecialchars($phone) ?></li>
                </ul>
            </div>

            <div id="farms" class="card">
                <div class="section-title">Add New Farm</div>
                <form method="POST">
                    <input type="text" name="crop" placeholder="Crop Type" required />
                    <input type="number" step="0.1" name="size" placeholder="Field Size (acres)" required />
                    <select name="soil" required>
                        <option value="">-- Select Soil Type --</option>
                        <option value="Loam">Loam</option>
                        <option value="Clay">Clay</option>
                        <option value="Sandy">Sandy</option>
                    </select>
                    <input type="text" name="location" placeholder="Farm Location" required />
                    <button type="submit">Add Farm</button>
                </form>
            </div>

            <div class="card">
                <div class="section-title">Upcoming Watering Schedule</div>
                <ul>
                    <?php if ($schedule_result->num_rows === 0): ?>
                        <li class="muted">No upcoming scheduled waterings.</li>
                    <?php else: ?>
                        <?php while ($s = $schedule_result->fetch_assoc()): ?>
                            <li>
                                <strong><?= htmlspecialchars($s['date']) ?></strong> – <?= htmlspecialchars($s['water_needed_liters']) ?>L – <?= htmlspecialchars($s['advice']) ?>
                            </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <div id="usage" class="card">
                <div class="section-title">Watering Usage (Last 7 Records)</div>
                <canvas id="waterUsageChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Sidebar -->
        <aside>
            <div class="card">
                <div class="section-title">Your Farms</div>
                <div class="farm-list">
                    <?php while ($farm = $farm_result->fetch_assoc()): ?>
                        <div class="farm-item">
                            <div><strong>Crop:</strong> <?= htmlspecialchars($farm['crop_type']) ?></div>
                            <div class="muted"><strong>Size:</strong> <?= htmlspecialchars($farm['field_size']) ?> Acres</div>
                            <div class="muted"><strong>Soil:</strong> <?= htmlspecialchars($farm['soil_type']) ?></div>
                            <div class="muted"><strong>Location:</strong> <?= htmlspecialchars($farm['location']) ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="card">
                <div class="section-title">Quick Actions</div>
                <ul>
                    <li><a href="#farms">Add another farm</a></li>
                    <li><a href="#schedule">View schedule</a></li>
                    <li><a href="../php/export_schedule.php">Export schedule (CSV)</a></li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<!-- Footer -->
<footer>
    &copy; <?= date("Y") ?> Irrigation Planner System. All rights reserved.
</footer>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // nav toggle for small screens
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav').querySelector('ul');

    navToggle.addEventListener('click', () => {
        if (mainNav.style.display === 'flex' || mainNav.style.display === '') {
            mainNav.style.display = 'none';
        } else {
            mainNav.style.display = 'flex';
        }
    });

    // Chart data from PHP
    const labels = <?= json_encode(array_reverse($dates)) ?>;
    const data = <?= json_encode(array_reverse($volumes)) ?>;

    const ctx = document.getElementById('waterUsageChart').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Water Needed (Liters)',
                data: data,
                backgroundColor: 'rgba(46, 125, 50, 0.7)',
                borderColor: 'rgba(46, 125, 50, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>
</body>
</html>
