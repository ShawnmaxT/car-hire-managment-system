<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('dashboard.php');
}

$role  = (($_GET['role'] ?? $_POST['role'] ?? 'admin') === 'staff') ? 'staff' : 'admin';
$error = '';

if (is_post()) {
    csrf_check();
    $username = strtolower(post('username'));
    $password = (string)($_POST['password'] ?? '');

    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $user = $st->fetch();

    $now = date('Y-m-d H:i:s');
    if ($user && $user['locked_until'] && $user['locked_until'] > $now) {
        $mins = (int)ceil((strtotime($user['locked_until']) - time()) / 60);
        $error = 'Too many wrong passwords. Try again in ' . max(1, $mins) . ' minute' . ($mins > 1 ? 's' : '') . '.';
    } else {
        // Always run one hash check so timing does not reveal whether the username exists.
        $hash = $user['password_hash'] ?? password_hash('x', PASSWORD_DEFAULT);
        $ok   = password_verify($password, $hash) && $user && $user['role'] === $role;

        if ($ok) {
            db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$user['id']]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$user['id'];
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            redirect('dashboard.php');
        }

        if ($user) {
            $fails = (int)$user['failed_attempts'] + 1;
            if ($fails >= 5) {
                db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = ? WHERE id = ?')
                    ->execute([date('Y-m-d H:i:s', time() + 300), $user['id']]);
            } else {
                db()->prepare('UPDATE users SET failed_attempts = ? WHERE id = ?')->execute([$fails, $user['id']]);
            }
        }
        $error = 'Wrong username or password for the ' . $role . ' login.';
    }
}

layout_header('Log in', '', true);
?>
<div class="panel auth">
  <div class="tabs">
    <a href="login.php?role=admin"<?= $role === 'admin' ? ' aria-current="true"' : '' ?>>Admin login</a>
    <a href="login.php?role=staff"<?= $role === 'staff' ? ' aria-current="true"' : '' ?>>Staff login</a>
  </div>
  <form method="post" action="login.php?role=<?= e($role) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <input type="hidden" name="role" value="<?= e($role) ?>">
    <?php if ($error): ?><div class="err"><p><?= e($error) ?></p></div><?php endif; ?>
    <label><span>Username</span><input name="username" id="username" required autofocus autocapitalize="none" autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>"></label>
    <label><span>Password</span><input name="password" id="password" type="password" required autocomplete="current-password"></label>
    <button class="btn" type="submit" style="width:100%">Log in as <?= e($role) ?></button>
  </form>
  <p class="note"><?= $role === 'staff' ? 'Staff accounts are created by an admin.' : 'Admins manage the fleet, staff and cancellations.' ?></p>
</div>
<?php layout_footer(); ?>
