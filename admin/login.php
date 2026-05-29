<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<?php
require_once '../includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = t('Please enter username and password.');
    } else {
        $stmt = $conn->prepare('SELECT id, full_name, username, password_hash, role FROM users WHERE username = ? AND status = "active" LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'role' => $user['role'],
            ];

            log_activity('User login', 'User signed in.', 'user', (int) $user['id'], (int) $user['id']);
            header('Location: index.php');
            exit;
        }

        $error = t('Invalid username or password.');
    }
}

include '../includes/header.php';
?>
    <style>
      html, body { height: 100%; }
      body {
        background: radial-gradient(circle at top left, rgba(17, 24, 39, .12), transparent 30%), #f5f7fb;
      }
      .form-signin { max-width: 430px; padding: 1rem; }
    </style>
  </head>
  <body class="d-flex align-items-center py-4 bg-body-tertiary">
    <main class="form-signin w-100 m-auto auth-card p-4">
      <form method="post">
        <img class="mb-3 system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
        <div class="d-flex justify-content-end mb-3">
          <div class="btn-group btn-group-sm" role="group" aria-label="<?php echo te('Language'); ?>">
            <a class="btn btn-outline-dark <?php echo current_lang() === 'en' ? 'active' : ''; ?>" href="<?php echo lang_switch_url('en'); ?>"><?php echo te('English'); ?></a>
            <a class="btn btn-outline-dark <?php echo current_lang() === 'am' ? 'active' : ''; ?>" href="<?php echo lang_switch_url('am'); ?>"><?php echo te('Amharic'); ?></a>
          </div>
        </div>
        <h1 class="h3 mb-2 fw-bold"><?php echo te('Kenan Garment ERP'); ?></h1>
        <p class="text-muted mb-4"><?php echo te('Sign in to manage orders, designs, and production flow.'); ?></p>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-floating mb-2">
          <input type="text" class="form-control" id="username" name="username" placeholder="username" required>
          <label for="username"><?php echo te('Username'); ?></label>
        </div>
        <div class="form-floating mb-3">
          <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
          <label for="password"><?php echo te('Password'); ?></label>
        </div>

        <button class="btn btn-dark w-100 py-2" type="submit"><?php echo te('Login'); ?></button>
        <!--<p class="mt-4 mb-1 text-body-secondary">Default users</p>-->
        <!--<p class="small text-body-secondary mb-0">admin/admin123, owner/owner123, designer/design123, frontdesk/front123</p>-->
      </form>
    </main>
    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
