<?php

session_start();
require_once 'db_connect.php';

 
if (empty($_SESSION['member_id'])) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$member = null;
try {
    $stmt = $conn->prepare(
        'SELECT id, full_name, email, goal, created_at FROM members WHERE id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $_SESSION['member_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $member = $result->fetch_assoc();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log('Dashboard Fetch Error: ' . $e->getMessage());
}

// If for some reason the member no longer exists, log them out
if (!$member) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$firstName = htmlspecialchars(explode(' ', $member['full_name'])[0], ENT_QUOTES, 'UTF-8');
$fullName  = htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8');
$email     = htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8');
$goal      = $member['goal'] ? htmlspecialchars($member['goal'], ENT_QUOTES, 'UTF-8') : 'Not set yet';
$memberSince = date('F Y', strtotime($member['created_at']));

// Initials for the avatar bubble
$nameParts = explode(' ', trim($member['full_name']));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

// ------------------------------------------------------------
// Simple static class schedule (could later come from a DB table)
// ------------------------------------------------------------
$schedule = [
    ['day' => 'Monday',    'time' => '6:30 AM', 'class' => 'Strength Foundations', 'coach' => 'Coach Dee'],
    ['day' => 'Tuesday',   'time' => '5:45 PM', 'class' => 'HIIT Circuit',         'coach' => 'Coach Marcus'],
    ['day' => 'Wednesday', 'time' => '7:00 AM', 'class' => 'Mobility & Stretch',   'coach' => 'Coach Amani'],
    ['day' => 'Thursday',  'time' => '6:00 PM', 'class' => 'Power Lifting',        'coach' => 'Coach Dee'],
    ['day' => 'Saturday',  'time' => '9:00 AM', 'class' => 'Community Yoga Flow',  'coach' => 'Coach Lina'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard | Peak Pulse Gym</title>
  <style>
    :root {
      --bg: #050814;
      --surface: rgba(15,23,42,0.92);
      --accent: #fca311;
      --accent-soft: #fcd980;
      --text: #f8fafc;
      --muted: #94a3b8;
      --border: rgba(255,255,255,0.08);
      --success: #4ade80;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: Inter, system-ui, sans-serif;
      color: var(--text);
      background: radial-gradient(circle at top left, rgba(252,163,17,0.16), transparent 24%),
                  linear-gradient(180deg, #050814 0%, #090b16 100%);
    }
    .page { max-width: 1180px; margin: 0 auto; padding: 28px 20px 60px; }

    /* ---------- Top bar ---------- */
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }
    .brand { font-size: 1.35rem; text-transform: uppercase; letter-spacing: 0.12em; font-weight: 800; color: var(--accent); }
    .user-menu { display: flex; align-items: center; gap: 14px; }
    .avatar {
      width: 42px; height: 42px; border-radius: 50%;
      background: linear-gradient(135deg, var(--accent), var(--accent-soft));
      color: #0b1220; font-weight: 800; font-size: 0.95rem;
      display: flex; align-items: center; justify-content: center;
    }
    .user-menu .uname { font-weight: 700; font-size: 0.95rem; }
    .user-menu .uemail { font-size: 0.8rem; color: var(--muted); }
    .logout-btn {
      display: inline-flex; align-items: center; justify-content: center;
      padding: 10px 18px; border-radius: 999px; font-weight: 700; font-size: 0.9rem;
      text-decoration: none; color: var(--text);
      border: 1px solid rgba(252,163,17,0.35); background: rgba(15,23,42,0.75);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .logout-btn:hover { transform: translateY(-1px); box-shadow: 0 16px 26px rgba(252,163,17,0.14); }

    /* ---------- Welcome banner ---------- */
    .welcome {
      border-radius: 28px;
      padding: 36px;
      background: linear-gradient(120deg, rgba(252,163,17,0.18), transparent 60%),
                  radial-gradient(circle at top right, rgba(252,163,17,0.16), transparent 30%),
                  #0b1220;
      border: 1px solid var(--border);
      margin-bottom: 28px;
    }
    .welcome h1 { margin: 0 0 10px; font-size: clamp(1.7rem, 3vw, 2.4rem); letter-spacing: -0.02em; }
    .welcome p { margin: 0; color: var(--muted); line-height: 1.7; max-width: 640px; }
    .welcome .badge {
      display: inline-block; margin-top: 18px;
      background: rgba(252,163,17,0.12); color: var(--accent-soft);
      border: 1px solid rgba(252,163,17,0.3);
      padding: 6px 14px; border-radius: 999px; font-size: 0.85rem; font-weight: 600;
    }

    /* ---------- Stat cards ---------- */
    .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; margin-bottom: 28px; }
    .stat-card {
      background: rgba(15, 23, 42, 0.88);
      border: 1px solid var(--border);
      border-radius: 22px;
      padding: 22px;
    }
    .stat-card .label { color: var(--muted); font-size: 0.85rem; margin-bottom: 8px; }
    .stat-card .value { font-size: 1.6rem; font-weight: 800; color: var(--accent); }

    /* ---------- Two column layout ---------- */
    .grid-2 { display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; align-items: start; }
    .panel {
      background: rgba(15, 23, 42, 0.9);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 26px;
      margin-bottom: 18px;
    }
    .panel h2 { margin: 0 0 18px; font-size: 1.25rem; }
    .panel h2 span { color: var(--muted); font-weight: 500; font-size: 0.85rem; display: block; margin-top: 4px; }

    /* Schedule table */
    .schedule-row {
      display: grid;
      grid-template-columns: 100px 1fr auto;
      align-items: center;
      gap: 14px;
      padding: 14px 0;
      border-bottom: 1px solid var(--border);
    }
    .schedule-row:last-child { border-bottom: none; }
    .schedule-day { font-weight: 700; color: var(--accent-soft); font-size: 0.9rem; }
    .schedule-class { font-weight: 600; }
    .schedule-coach { color: var(--muted); font-size: 0.85rem; }
    .schedule-time {
      background: rgba(252,163,17,0.1); color: var(--accent-soft);
      padding: 6px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 700;
      white-space: nowrap;
    }

    /* Profile / goal panel */
    .profile-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 0.92rem; }
    .profile-row:last-child { border-bottom: none; }
    .profile-row .k { color: var(--muted); }
    .profile-row .v { font-weight: 600; text-align: right; }

    .progress-track { background: rgba(255,255,255,0.06); border-radius: 999px; height: 10px; overflow: hidden; margin-top: 10px; }
    .progress-fill { height: 100%; background: linear-gradient(90deg, var(--accent), var(--accent-soft)); border-radius: 999px; }

    /* Quick actions */
    .actions-grid { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 14px; }
    .action-btn {
      display: flex; flex-direction: column; gap: 6px;
      background: rgba(252,163,17,0.07);
      border: 1px solid rgba(252,163,17,0.25);
      border-radius: 18px;
      padding: 16px;
      color: var(--text);
      text-decoration: none;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .action-btn:hover { transform: translateY(-2px); box-shadow: 0 14px 26px rgba(252,163,17,0.12); }
    .action-btn .icon { font-size: 1.3rem; }
    .action-btn .label { font-weight: 700; font-size: 0.9rem; }
    .action-btn .sub { color: var(--muted); font-size: 0.78rem; }

    footer.page-footer {
      margin-top: 40px; text-align: center; color: var(--muted); font-size: 0.88rem;
    }
    footer.page-footer a { color: var(--accent); text-decoration: none; }

    @media (max-width: 960px) {
      .grid-2 { grid-template-columns: 1fr; }
      .stats { grid-template-columns: repeat(2, minmax(0,1fr)); }
      .actions-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="page">
    <header>
      <div class="brand">Peak Pulse Gym</div>
      <div class="user-menu">
        <div class="avatar"><?= $initials ?></div>
        <div>
          <div class="uname"><?= $fullName ?></div>
          <div class="uemail"><?= $email ?></div>
        </div>
        <a href="dashboard.php?logout=1" class="logout-btn">Log Out</a>
      </div>
    </header>

    <section class="welcome">
      <h1>Welcome back, <?= $firstName ?> 👋</h1>
      <p>Here's a quick look at your membership, your upcoming classes, and your training goal. Keep up the consistency — every session moves the needle.</p>
      <span class="badge">Member since <?= $memberSince ?></span>
    </section>

    <section class="stats">
      <div class="stat-card">
        <div class="label">This Week's Workouts</div>
        <div class="value">3</div>
      </div>
      <div class="stat-card">
        <div class="label">Streak</div>
        <div class="value">5 days</div>
      </div>
      <div class="stat-card">
        <div class="label">Classes Booked</div>
        <div class="value">2</div>
      </div>
      <div class="stat-card">
        <div class="label">Membership Status</div>
        <div class="value" style="color: var(--success); font-size:1.1rem;">Active</div>
      </div>
    </section>

    <div class="grid-2">
      <div>
        <div class="panel">
          <h2>Upcoming Classes <span>Your weekly schedule at Peak Pulse Gym</span></h2>
          <?php foreach ($schedule as $row): ?>
            <div class="schedule-row">
              <div class="schedule-day"><?= htmlspecialchars($row['day']) ?></div>
              <div>
                <div class="schedule-class"><?= htmlspecialchars($row['class']) ?></div>
                <div class="schedule-coach"><?= htmlspecialchars($row['coach']) ?></div>
              </div>
              <div class="schedule-time"><?= htmlspecialchars($row['time']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="panel">
          <h2>Quick Actions <span>Jump back into training</span></h2>
          <div class="actions-grid">
            <a class="action-btn" href="#">
              <div class="icon">🏋️</div>
              <div class="label">Log a Workout</div>
              <div class="sub">Track sets, reps & weight</div>
            </a>
            <a class="action-btn" href="#">
              <div class="icon">📅</div>
              <div class="label">Book a Class</div>
              <div class="sub">Reserve your next session</div>
            </a>
            <a class="action-btn" href="#">
              <div class="icon">🥗</div>
              <div class="label">Nutrition Plan</div>
              <div class="sub">View coaching notes</div>
            </a>
          </div>
        </div>
      </div>

      <div>
        <div class="panel">
          <h2>Your Profile <span>Membership details</span></h2>
          <div class="profile-row"><div class="k">Full Name</div><div class="v"><?= $fullName ?></div></div>
          <div class="profile-row"><div class="k">Email</div><div class="v"><?= $email ?></div></div>
          <div class="profile-row"><div class="k">Primary Goal</div><div class="v"><?= $goal ?></div></div>
          <div class="profile-row"><div class="k">Member Since</div><div class="v"><?= $memberSince ?></div></div>
        </div>

        <div class="panel">
          <h2>Goal Progress <span>Estimated, based on logged workouts</span></h2>
          <div class="profile-row" style="border-bottom:none;">
            <div class="k">Monthly target</div>
            <div class="v">60%</div>
          </div>
          <div class="progress-track">
            <div class="progress-fill" style="width: 60%;"></div>
          </div>
        </div>
      </div>
    </div>

    <footer class="page-footer">
      Need anything? <a href="mailto:support@peakpulsegym.com">support@peakpulsegym.com</a> &middot; <a href="index.html">Back to home</a>
    </footer>
  </div>
</body>
</html>
