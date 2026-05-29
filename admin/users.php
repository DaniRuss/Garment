<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$errors = [];
$success = '';

$roles = [
    'admin' => 'Admin',
    'owner' => 'Owner',
    'graphics_design' => 'Graphics Design',
    'front_desk' => 'Front Desk',
    'cut' => 'Cut',
    'sublimation_printing' => 'Sublimation Paper Printing',
    'heat_press' => 'Heat Press',
    'sewing' => 'Sewing',
];

function find_managed_user($userId)
{
    global $conn;

    $stmt = $conn->prepare('SELECT id, full_name, username, email, phone, role, status, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function username_exists_for_other_user($username, $userId = 0)
{
    global $conn;

    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
    $stmt->bind_param('si', $username, $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() !== null;
}

function validate_user_profile($fullName, $username, $email, $role, $status, $roles, &$errors)
{
    if ($fullName === '' || $username === '' || $role === '') {
        $errors[] = 'Full name, username, and role are required.';
    }

    if (!isset($roles[$role])) {
        $errors[] = 'Please select a valid role.';
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Please select a valid status.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
}

$editUserId = (int) ($_GET['edit'] ?? $_POST['user_id'] ?? 0);
$editUser = $editUserId > 0 ? find_managed_user($editUserId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'create_user') === 'create_user') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? 'active';

    validate_user_profile($fullName, $username, $email, $role, $status, $roles, $errors);

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors && username_exists_for_other_user($username)) {
        $errors[] = 'Username already exists.';
    }

    if (!$errors) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('
            INSERT INTO users (full_name, username, email, phone, password_hash, role, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->bind_param('sssssss', $fullName, $username, $email, $phone, $passwordHash, $role, $status);

        if ($stmt->execute()) {
            log_activity(
                'Registered user',
                'Created user ' . $username . ' with role ' . $role . '.',
                'user',
                $stmt->insert_id
            );
            $success = 'User registered successfully.';
        } else {
            $errors[] = 'User could not be saved: ' . $conn->error;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_user') {
    $editUserId = (int) ($_POST['user_id'] ?? 0);
    $editUser = find_managed_user($editUserId);
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $currentUserId = (int) (current_user()['id'] ?? 0);

    if (!$editUser) {
        $errors[] = 'User was not found.';
    } else {
        validate_user_profile($fullName, $username, $email, $role, $status, $roles, $errors);
    }

    if (!$errors && $editUserId === $currentUserId && $status !== 'active') {
        $errors[] = 'You cannot deactivate the account you are currently using.';
    }

    if (!$errors && $editUserId === $currentUserId && $role !== 'admin') {
        $errors[] = 'You cannot remove admin access from the account you are currently using.';
    }

    if (!$errors && username_exists_for_other_user($username, $editUserId)) {
        $errors[] = 'Username already exists.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('
            UPDATE users
            SET full_name = ?, username = ?, email = ?, phone = ?, role = ?, status = ?
            WHERE id = ?
        ');
        $stmt->bind_param('ssssssi', $fullName, $username, $email, $phone, $role, $status, $editUserId);

        if ($stmt->execute()) {
            log_activity('Updated user', 'Updated user ' . $username . '.', 'user', $editUserId);
            $success = 'User details updated successfully.';
            $editUser = find_managed_user($editUserId);

            if ($editUserId === $currentUserId) {
                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['role'] = $role;
            }
        } else {
            $errors[] = 'User could not be updated: ' . $conn->error;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $editUserId = (int) ($_POST['user_id'] ?? 0);
    $editUser = find_managed_user($editUserId);
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$editUser) {
        $errors[] = 'User was not found.';
    }

    if ($password === '') {
        $errors[] = 'New password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->bind_param('si', $passwordHash, $editUserId);

        if ($stmt->execute()) {
            log_activity('Changed user password', 'Admin changed password for user ' . $editUser['username'] . '.', 'user', $editUserId);
            $success = 'Password changed successfully.';
        } else {
            $errors[] = 'Password could not be changed: ' . $conn->error;
        }
    }
}

$users = [];
$result = $conn->query('SELECT id, full_name, username, email, phone, role, status, created_at FROM users ORDER BY created_at DESC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">User Registration</h2>
    <p class="text-muted mb-0">Admin can create staff accounts for the ERP workflow.</p>
  </div>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-body">
    <h4 class="fw-bold mb-3">Register New User</h4>
    <form method="post" class="row g-3">
      <input type="hidden" name="action" value="create_user">
      <div class="col-md-4">
        <label class="form-label">Full name</label>
        <input type="text" class="form-control" name="full_name" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" name="username" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Role</label>
        <select class="form-select" name="role" required>
          <option value="">Select role</option>
          <?php foreach ($roles as $value => $label): ?>
            <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" name="email">
      </div>
      <div class="col-md-4">
        <label class="form-label">Phone</label>
        <input type="text" class="form-control" name="phone">
      </div>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" minlength="6" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Confirm password</label>
        <input type="password" class="form-control" name="confirm_password" minlength="6" required>
      </div>
      <div class="col-12">
        <button class="btn btn-dark btn-lg" type="submit">Register user</button>
      </div>
    </form>
  </div>
</div>

<?php if ($editUser): ?>
  <div class="card mb-4" id="manage-user">
    <div class="card-body">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
        <div>
          <h4 class="fw-bold mb-1">Manage User</h4>
          <p class="text-muted mb-0"><?php echo htmlspecialchars($editUser['full_name'] . ' (' . $editUser['username'] . ')'); ?></p>
        </div>
        <a class="btn btn-outline-secondary" href="users.php">Close</a>
      </div>
      <div class="row g-4">
        <div class="col-lg-8">
          <form method="post" class="row g-3">
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" value="<?php echo (int) $editUser['id']; ?>">
            <div class="col-md-6">
              <label class="form-label">Full name</label>
              <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($editUser['full_name']); ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($editUser['username']); ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($editUser['phone'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Role</label>
              <select class="form-select" name="role" required>
                <?php foreach ($roles as $value => $label): ?>
                  <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $editUser['role'] === $value ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select class="form-select" name="status">
                <option value="active" <?php echo $editUser['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $editUser['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
              </select>
            </div>
            <div class="col-12">
              <button class="btn btn-dark" type="submit">Save user details</button>
            </div>
          </form>
        </div>
        <div class="col-lg-4">
          <form method="post" class="border rounded p-3 h-100">
            <input type="hidden" name="action" value="change_password">
            <input type="hidden" name="user_id" value="<?php echo (int) $editUser['id']; ?>">
            <h5 class="fw-bold mb-3">Change Password</h5>
            <div class="mb-3">
              <label class="form-label">New password</label>
              <input type="password" class="form-control" name="password" minlength="6" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm password</label>
              <input type="password" class="form-control" name="confirm_password" minlength="6" required>
            </div>
            <button class="btn btn-outline-dark w-100" type="submit">Change password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-body">
    <h4 class="fw-bold mb-3">System Users</h4>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Full name</th>
            <th>Username</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Role</th>
            <th>Status</th>
            <th>Created</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $userRow): ?>
            <tr>
              <td><?php echo (int) $userRow['id']; ?></td>
              <td><?php echo htmlspecialchars($userRow['full_name']); ?></td>
              <td><?php echo htmlspecialchars($userRow['username']); ?></td>
              <td><?php echo htmlspecialchars($userRow['email'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($userRow['phone'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars(str_replace('_', ' ', $userRow['role'])); ?></td>
              <td><?php echo htmlspecialchars($userRow['status']); ?></td>
              <td><?php echo htmlspecialchars($userRow['created_at']); ?></td>
              <td>
                <a class="btn btn-sm btn-outline-dark" href="users.php?edit=<?php echo (int) $userRow['id']; ?>#manage-user">Manage</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?>
            <tr><td colspan="9" class="text-center text-muted py-4">No users registered yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
