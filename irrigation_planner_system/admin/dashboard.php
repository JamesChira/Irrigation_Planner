<?php
// admin/dashboard.php
// TESTING / ADMIN UI: defensive against missing created_at on users table.

include '../php/db.php';

// Summary queries
$total_farmers_res = $mysqli->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'farmer'");
$total_farmers = $total_farmers_res->fetch_assoc()['cnt'] ?? 0;

$total_farms_res = $mysqli->query("SELECT COUNT(*) AS cnt FROM farms");
$total_farms = $total_farms_res->fetch_assoc()['cnt'] ?? 0;

$water_30d_res = $mysqli->query("
    SELECT IFNULL(SUM(water_needed_liters),0) AS total_used 
    FROM watering_schedule 
    WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$water_30d = $water_30d_res->fetch_assoc()['total_used'] ?? 0.0;

// --- Users query: check if created_at column exists and use appropriate query ---
$has_created_at = false;
$cols = $mysqli->query("SHOW COLUMNS FROM users LIKE 'created_at'");
if ($cols && $cols->num_rows > 0) {
    $has_created_at = true;
}

if ($has_created_at) {
    $users_stmt = $mysqli->prepare("SELECT id, name, email, phone, created_at FROM users WHERE role = 'farmer' ORDER BY created_at DESC");
} else {
    // Fallback: don't select created_at and order by id
    $users_stmt = $mysqli->prepare("SELECT id, name, email, phone FROM users WHERE role = 'farmer' ORDER BY id DESC");
}
$users_stmt->execute();
$users = $users_stmt->get_result();

// Farms list (farms table in your SQL has created_at, so this is safe)
$farms_stmt = $mysqli->prepare("
    SELECT farms.id, farms.crop_type, farms.field_size, farms.soil_type, farms.location, users.name AS farmer_name, users.email
    FROM farms JOIN users ON farms.user_id = users.id
    ORDER BY farms.created_at DESC
");
$farms_stmt->execute();
$farms = $farms_stmt->get_result();

// Upcoming watering schedule (all farms)
$schedule_stmt = $mysqli->prepare("
    SELECT ws.id, ws.farm_id, ws.date, ws.water_needed_liters, ws.advice, f.crop_type, u.name AS farmer_name
    FROM watering_schedule ws
    JOIN farms f ON ws.farm_id = f.id
    JOIN users u ON f.user_id = u.id
    WHERE ws.date >= CURDATE()
    ORDER BY ws.date ASC
    LIMIT 50
");
$schedule_stmt->execute();
$schedules = $schedule_stmt->get_result();

// Water used per farmer (last 30 days) for chart
$chart_stmt = $mysqli->prepare("
    SELECT u.name, IFNULL(SUM(ws.water_needed_liters),0) AS total_used
    FROM users u
    LEFT JOIN farms f ON f.user_id = u.id
    LEFT JOIN watering_schedule ws ON ws.farm_id = f.id AND ws.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    WHERE u.role = 'farmer'
    GROUP BY u.id
    ORDER BY total_used DESC
    LIMIT 10
");
$chart_stmt->execute();
$chart_res = $chart_stmt->get_result();
$chart_labels = [];
$chart_values = [];
while ($r = $chart_res->fetch_assoc()) {
    $chart_labels[] = $r['name'];
    $chart_values[] = (float)$r['total_used'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard — Irrigation Planner (TEST)</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="../css/style.css">
<style>
  :root{ --accent:#2e7d32; --muted:#6b7280; --card-bg:#ffffff; --page-bg:#f4f9f4; }
  *{box-sizing:border-box;font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;}
  body{margin:0;background:var(--page-bg);color:#222;}
  header{background:var(--accent);color:#fff;padding:1rem 2rem;display:flex;align-items:center;justify-content:space-between;}
  header h1{margin:0;font-size:1.25rem;}
  header .sub{font-size:0.9rem;opacity:0.92;}
  header .logout-btn{background:#c62828;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none;}
  header .logout-btn:hover{background:#b71c1c;}

  .container{max-width:1200px;margin:2rem auto;padding:0 1rem;}
  .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1rem;}
  .card{background:var(--card-bg);padding:1rem;border-radius:10px;box-shadow:0 6px 16px rgba(30,41,59,0.06);}
  .card h3{margin:0 0 0.5rem 0;color:var(--accent);}
  .muted{color:var(--muted);font-size:0.95rem;}
  .table-wrap{overflow:auto;}
  table{width:100%;border-collapse:collapse;}
  th,td{padding:10px;border-bottom:1px solid #eee;text-align:left;}
  th{background:#f7faf7;color:var(--accent);font-weight:600;}
  .action-btn{padding:6px 10px;border-radius:6px;border:0;cursor:pointer;}
  .btn-danger{background:#ef4444;color:#fff;}
  .btn-primary{background:var(--accent);color:#fff;}
  .chart-row{display:grid;grid-template-columns:2fr 1fr;gap:1rem;margin-bottom:1rem;}
  @media(max-width:900px){ .grid{grid-template-columns:1fr} .chart-row{grid-template-columns:1fr} }
  footer{background:#e9fcef;padding:1rem;text-align:center;color:#4b5563;border-top:1px solid #e6f4ea;margin-top:2rem;}
</style>
</head>
<body>

<header>
  <div>
    <h1>Irrigation Planner — Admin </h1>
    <div class="sub">Administration panel — manage farmers, farms and schedules</div>
  </div>
  <div>
    <a class="logout-btn" href="../php/logout.php">Logout</a>
  </div>
</header>

<main class="container">

  <!-- Summary -->
  <div class="grid">
    <div class="card">
      <h3>Total Farmers</h3>
      <div style="font-size:1.6rem;font-weight:700;"><?php echo (int)$total_farmers; ?></div>
      <div class="muted">Registered farmers in system</div>
    </div>

    <div class="card">
      <h3>Total Farms</h3>
      <div style="font-size:1.6rem;font-weight:700;"><?php echo (int)$total_farms; ?></div>
      <div class="muted">Farms added by farmers</div>
    </div>

    <div class="card">
      <h3>Water Used (30d)</h3>
      <div style="font-size:1.6rem;font-weight:700;"><?php echo number_format((float)$water_30d,2); ?> L</div>
      <div class="muted">Sum of scheduled water in last 30 days</div>
    </div>
  </div>

  <!-- Chart + Quick Lists -->
  <div class="chart-row">
    <div class="card">
      <h3>Water Use by Farmer (last 30 days)</h3>
      <canvas id="waterChart" style="width:100%;height:320px;"></canvas>
    </div>

    <div class="card">
      <h3>Quick Actions</h3>
      <p class="muted">Selecting an action will perform admin-level changes. These are placeholders — implement handlers in <code>admin_action.php</code>.</p>
      <form method="post" action="admin_action.php">
        <p><button name="action" value="email_all" class="action-btn btn-primary">Send Announcement Email</button></p>
        <p><button name="action" value="export_csv" class="action-btn">Export Farmers CSV</button></p>
      </form>
    </div>
  </div>

  <!-- Farmers table -->
  <div class="card">
    <h3>Registered Farmers</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><?php if ($has_created_at) echo "<th>Joined</th>"; ?><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($u = $users->fetch_assoc()): ?>
          <tr>
            <td><?= (int)$u['id'] ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['phone']) ?></td>
            <?php if ($has_created_at): ?>
              <td><?= htmlspecialchars($u['created_at']) ?></td>
            <?php endif; ?>
            <td>
              <form style="display:inline" method="post" action="admin_action.php">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="action-btn" name="action" value="view_farmer">View</button>
              </form>
              <form style="display:inline" method="post" action="admin_action.php" onsubmit="return confirm('Delete farmer? This cannot be undone')">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="action-btn btn-danger" name="action" value="delete_farmer">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Farms table -->
  <div class="card">
    <h3>Farms Overview</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Farmer</th><th>Crop</th><th>Size (acres)</th><th>Soil</th><th>Location</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($f = $farms->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($f['farmer_name']) ?> <div class="muted"><?= htmlspecialchars($f['email']) ?></div></td>
            <td><?= htmlspecialchars($f['crop_type']) ?></td>
            <td><?= htmlspecialchars($f['field_size']) ?></td>
            <td><?= htmlspecialchars($f['soil_type']) ?></td>
            <td><?= htmlspecialchars($f['location']) ?></td>
            <td>
              <form style="display:inline" method="post" action="admin_action.php">
                <input type="hidden" name="farm_id" value="<?= (int)$f['id'] ?>">
                <button class="action-btn" name="action" value="view_farm">View</button>
              </form>
              <form style="display:inline" method="post" action="admin_action.php" onsubmit="return confirm('Delete farm?')">
                <input type="hidden" name="farm_id" value="<?= (int)$f['id'] ?>">
                <button class="action-btn btn-danger" name="action" value="delete_farm">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Upcoming schedules -->
  <div class="card">
    <h3>Upcoming Watering Schedule</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Farmer</th><th>Crop</th><th>Liters</th><th>Advice</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($s = $schedules->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($s['date']) ?></td>
            <td><?= htmlspecialchars($s['farmer_name']) ?></td>
            <td><?= htmlspecialchars($s['crop_type']) ?></td>
            <td><?= htmlspecialchars($s['water_needed_liters']) ?></td>
            <td><?= htmlspecialchars($s['advice']) ?></td>
            <td>
              <form method="post" action="admin_action.php" style="display:inline">
                <input type="hidden" name="schedule_id" value="<?= (int)$s['id'] ?>">
                <button class="action-btn" name="action" value="mark_done">Mark Done</button>
              </form>
              <form method="post" action="admin_action.php" style="display:inline" onsubmit="return confirm('Delete schedule?')">
                <input type="hidden" name="schedule_id" value="<?= (int)$s['id'] ?>">
                <button class="action-btn btn-danger" name="action" value="delete_schedule">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <footer>
    &copy; <?php echo date('Y'); ?> Irrigation Planner — Admin. Built for farm efficiency.
  </footer>
</main>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const labels = <?= json_encode($chart_labels) ?>;
  const dataVals = <?= json_encode($chart_values) ?>;
  const ctx = document.getElementById('waterChart').getContext('2d');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Water Scheduled (L) — last 30 days',
        data: dataVals,
        backgroundColor: 'rgba(46,125,50,0.7)',
        borderColor: 'rgba(46,125,50,1)',
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      scales: { y: { beginAtZero: true } }
    }
  });
</script>

</body>
</html>
