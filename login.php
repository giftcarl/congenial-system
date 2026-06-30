<?php


session_start();
require_once 'db_connect.php';


if (!empty($_SESSION['member_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$emailValue = '';


if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

const MAX_ATTEMPTS = 5;
const LOCKOUT_SECONDS = 60;

$isLockedOut = false;
if ($_SESSION['login_attempts'] >= MAX_ATTEMPTS) {
    $secondsSinceLast = time() - $_SESSION['last_attempt_time'];
    if ($secondsSinceLast < LOCKOUT_SECONDS) {
        $isLockedOut = true;
        $errors[] = 'Too many failed login attempts. Please wait ' .
                     (LOCKOUT_SECONDS - $secondsSinceLast) . ' seconds and try again.';
    } else {
        // Cooldown expired - reset the counter
        $_SESSION['login_attempts'] = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLockedOut) {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $emailValue = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    // --- 2. Look up the member and verify password --------------
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                'SELECT id, full_name, email, password FROM members WHERE email = ? LIMIT 1'
            );
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $member = $result->fetch_assoc();
            $stmt->close();

            if ($member && password_verify($password, $member['password'])) {

                // --- 3. Success: regenerate session id (prevents
                //        session fixation attacks) and store data --
                session_regenerate_id(true);

                $_SESSION['member_id']   = $member['id'];
                $_SESSION['member_name'] = $member['full_name'];
                $_SESSION['member_email']= $member['email'];

                // Reset throttle counters on success
                $_SESSION['login_attempts'] = 0;

                header('Location: dashboard.php');
                exit;

            } else {
                // Generic message on purpose: never reveal whether
                // the email or the password was the wrong part,
                // since that helps attackers enumerate accounts.
                $errors[] = 'Invalid email or password.';

                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
            }

        } catch (mysqli_sql_exception $e) {
            error_log('Login Error: ' . $e->getMessage());
            $errors[] = 'Something went wrong while logging you in. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | Peak Pulse Gym</title>
  <style>
    :root {
      --bg: #09101e;
      --surface: #111827;
      --primary: #fca311;
      --text: #e5e7eb;
      --muted: #9ca3af;
      --border: rgba(255,255,255,0.1);
      --danger: #f87171;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: Inter, system-ui, sans-serif;
      background: linear-gradient(180deg, #070b17 0%, #0e172a 100%);
      color: var(--text);
    }
    .container { max-width: 860px; margin: 0 auto; padding: 44px 20px; }
    header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 34px; }
    .brand { font-size: 1.35rem; font-weight: 800; letter-spacing: 0.08em; color: var(--primary); text-transform: uppercase; }
    .nav-links a { color: var(--muted); text-decoration: none; margin-left: 18px; }
    .nav-links a:hover { color: var(--text); }
    .card {
      background: rgba(17, 24, 39, 0.95);
      border: 1px solid rgba(255,255,255,0.08);
      border-radius: 24px;
      padding: 32px;
      box-shadow: 0 24px 48px rgba(0,0,0,0.25);
    }
    .card h1 { margin-top: 0; font-size: 2rem; }
    .card p { margin-bottom: 26px; color: var(--muted); line-height: 1.75; }
    .field { margin-bottom: 18px; }
    label { display: block; margin-bottom: 8px; font-size: 0.95rem; color: var(--text); }
    input {
      width: 100%; padding: 14px 16px; border-radius: 14px;
      border: 1px solid var(--border); background: rgba(15, 23, 42, 0.9); color: var(--text);
      font-size: 1rem;
    }
    button {
      width: 100%; margin-top: 10px;
      padding: 14px 18px; border: none; border-radius: 999px;
      background: var(--primary); color: #0f172a; font-weight: 700;
      cursor: pointer;
      transition: transform 0.2s ease;
    }
    button:hover { transform: translateY(-1px); }
    button:disabled { opacity: 0.6; cursor: not-allowed; }
    .help {
      margin-top: 18px; display: flex; justify-content: space-between; align-items: center;
      color: var(--muted); font-size: 0.95rem;
      flex-wrap: wrap; gap: 12px;
    }
    .help a { color: var(--primary); text-decoration: none; }
    .help a:hover { text-decoration: underline; }
    .alert {
      border-radius: 14px;
      padding: 16px 18px;
      margin-bottom: 22px;
      font-size: 0.95rem;
      line-height: 1.6;
      background: rgba(248, 113, 113, 0.1);
      border: 1px solid rgba(248, 113, 113, 0.35);
      color: var(--danger);
    }
    .alert ul { margin: 8px 0 0; padding-left: 20px; }
  </style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand">Peak Pulse Gym</div>
      <nav class="nav-links">
        <a href="index.html">Home</a>
        <a href="register.php">Register</a>
      </nav>
    </header>

    <section class="card">
      <h1>Member login</h1>
      <p>Access your workout plan, class calendar, progress dashboard, and membership perks. Log in to continue training with the Peak Pulse community.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" novalidate>
        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" placeholder="you@example.com"
                 value="<?= $emailValue ?>" required <?= $isLockedOut ? 'disabled' : '' ?> />
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" placeholder="Enter your password"
                 required <?= $isLockedOut ? 'disabled' : '' ?> />
        </div>
        <button type="submit" <?= $isLockedOut ? 'disabled' : '' ?>>Log In</button>
      </form>
      <div class="help">
        <a href="register.php">Create a new account</a>
        <a href="index.html">Back to home</a>
      </div>
    </section>
  </div>
</body>
</html>
