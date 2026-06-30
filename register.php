<?php


session_start();
require_once 'db_connect.php';

$errors = [];
$success = false;

$fullNameValue = '';
$emailValue    = '';
$goalValue     = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- 1. Collect & trim raw input -------------------------
    $fullName        = trim($_POST['fullName'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $goal            = trim($_POST['goal'] ?? '');

    // Keep sticky values (never re-stick passwords for security)
    $fullNameValue = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $emailValue    = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $goalValue     = htmlspecialchars($goal, ENT_QUOTES, 'UTF-8');

    // --- 2. Validation ----------------------------------------
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    } elseif (!preg_match("/^[a-zA-Z\s'-]{2,100}$/", $fullName)) {
        $errors[] = 'Full name may only contain letters, spaces, hyphens and apostrophes.';
    }

    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must include at least one uppercase letter and one number.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirm password do not match.';
    }

    if (strlen($goal) > 150) {
        $errors[] = 'Primary goal must be under 150 characters.';
    }

    // --- 3. If validation passed, talk to the database --------
    if (empty($errors)) {
        try {
            // Check if email already exists (prepared statement)
            $checkStmt = $conn->prepare('SELECT id FROM members WHERE email = ? LIMIT 1');
            $checkStmt->bind_param('s', $email);
            $checkStmt->execute();
            $checkStmt->store_result();

            if ($checkStmt->num_rows > 0) {
                $errors[] = 'An account with this email already exists. Please log in instead.';
            }
            $checkStmt->close();

            // --- 4. Insert new member if email is free ---------
            if (empty($errors)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $conn->prepare(
                    'INSERT INTO members (full_name, email, password, goal) VALUES (?, ?, ?, ?)'
                );
                $insertStmt->bind_param('ssss', $fullName, $email, $hashedPassword, $goal);
                $insertStmt->execute();
                $insertStmt->close();

                $success = true;

                // Clear sticky values after a successful registration
                $fullNameValue = '';
                $emailValue    = '';
                $goalValue     = '';
            }

        } catch (mysqli_sql_exception $e) {
            error_log('Registration Error: ' . $e->getMessage());
            $errors[] = 'Something went wrong while creating your account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register | Peak Pulse Gym</title>
  <style>
    :root {
      --bg: #0f172a;
      --surface: #14213d;
      --primary: #fca311;
      --primary-soft: #ffe8a1;
      --text: #e5e7eb;
      --muted: #9ca3af;
      --border: rgba(255,255,255,0.08);
      --danger: #f87171;
      --success: #4ade80;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Inter, system-ui, sans-serif;
      background: radial-gradient(circle at top, rgba(25, 99, 128, 0.14), transparent 28%),
                  linear-gradient(180deg, #0b1124 0%, #179b7180 100%);
      color: var(--text);
      min-height: 100vh;
    }
    .page-shell { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
    header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
    .brand { font-size: 1.35rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: var(--primary); }
    .nav-links { display: flex; gap: 18px; flex-wrap: wrap; font-size: 0.95rem; }
    .nav-links a { color: var(--muted); text-decoration: none; transition: color 0.2s ease; }
    .nav-links a:hover { color: var(--text); }
    .form-card {
      background: rgba(15, 23, 42, 0.95);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 32px;
      box-shadow: 0 30px 50px rgba(0,0,0,0.18);
    }
    .form-card h1 { margin: 0 0 10px; font-size: 2rem; color: white; }
    .form-card p { margin: 0 0 24px; color: var(--muted); line-height: 1.75; }
    .field { display: grid; gap: 8px; margin-bottom: 18px; }
    label { font-size: 0.95rem; color: var(--text); }
    input {
      width: 100%;
      border: 1px solid rgba(255,255,255,0.1);
      background: rgba(15, 23, 42, 0.9);
      color: var(--text);
      border-radius: 14px;
      padding: 14px 16px;
      font-size: 1rem;
    }
    input:focus { outline: 2px solid rgba(252,163,17,0.4); outline-offset: 2px; }
    .actions { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .button-primary, .button-secondary {
      display: inline-flex; align-items: center; justify-content: center;
      padding: 14px 24px; border-radius: 999px; font-weight: 700; text-decoration: none;
      border: none; cursor: pointer; font-size: 1rem;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .button-primary { background: var(--primary); color: #0f172a; }
    .button-secondary { border: 1px solid rgba(252,163,17,0.3); color: var(--text); background: transparent; }
    .button-primary:hover, .button-secondary:hover { transform: translateY(-1px); box-shadow: 0 16px 30px rgba(252,163,17,0.16); }
    .footnote { margin-top: 20px; color: var(--muted); font-size: 0.92rem; line-height: 1.7; }
    .link-inline { color: var(--primary); text-decoration: none; }
    .link-inline:hover { text-decoration: underline; }
    .alert {
      border-radius: 14px;
      padding: 16px 18px;
      margin-bottom: 22px;
      font-size: 0.95rem;
      line-height: 1.6;
    }
    .alert-error {
      background: rgba(248, 113, 113, 0.1);
      border: 1px solid rgba(248, 113, 113, 0.35);
      color: var(--danger);
    }
    .alert-success {
      background: rgba(74, 222, 128, 0.1);
      border: 1px solid rgba(74, 222, 128, 0.35);
      color: var(--success);
    }
    .alert ul { margin: 8px 0 0; padding-left: 20px; }
  </style>
</head>
<body>
  <div class="page-shell">
    <header>
      <div class="brand">Peak Pulse Gym</div>
      <nav class="nav-links">
        <a href="index.html">Home</a>
        <a href="login.php">Log In</a>
      </nav>
    </header>

    <main class="form-card">
      <h1>Create your membership</h1>
      <p>Join Peak Pulse Gym and unlock strength training, expert coaching, nutrition support, and a motivating community. Register now to begin your fitness journey.</p>

      <?php if ($success): ?>
        <div class="alert alert-success">
          🎉 Your account has been created successfully! You can now
          <a href="login.php" class="link-inline">log in</a> to access your dashboard.
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          Please fix the following:
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php" novalidate>
        <div class="field">
          <label for="fullName">Full Name</label>
          <input id="fullName" name="fullName" type="text" placeholder="Amina Shah"
                 value="<?= $fullNameValue ?>" required />
        </div>
        <div class="field">
          <label for="email">Email Address</label>
          <input id="email" name="email" type="email" placeholder="amina@example.com"
                 value="<?= $emailValue ?>" required />
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password"
                 placeholder="Min 8 characters, 1 uppercase, 1 number" required />
        </div>
        <div class="field">
          <label for="confirmPassword">Confirm Password</label>
          <input id="confirmPassword" name="confirmPassword" type="password"
                 placeholder="Re-enter your password" required />
        </div>
        <div class="field">
          <label for="goal">Primary goal</label>
          <input id="goal" name="goal" type="text"
                 placeholder="Build muscle, lose weight, improve endurance"
                 value="<?= $goalValue ?>" />
        </div>

        <div class="actions">
          <button type="submit" class="button-primary">Register Now</button>
          <a href="login.php" class="button-secondary">Already have an account?</a>
        </div>
      </form>

      <p class="footnote">Registration is free. Your membership includes access to strength studios, cardio zones, recovery lounges, optional 1-on-1 training programs, and mobile workout tracking.</p>
      <p class="footnote">Need help? <a href="index.html" class="link-inline">Return to the home page</a> or contact us at support@peakpulsegym.com.</p>
    </main>
  </div>
</body>
</html>
