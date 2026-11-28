<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$pdo  = db();
$me   = current_user();
$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$self = $id === (int)$me['id'];

$f = ['name' => '', 'username' => '', 'role' => 'staff'];
if ($id) {
    $st = $pdo->prepare('SELECT id, name, username, role FROM users WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'User not found.');
        redirect('users.php');
    }
    $f = ['name' => $row['name'], 'username' => $row['username'], 'role' => $row['role']];
}

$errors = [];
if (is_post()) {
    csrf_check();
    $f['name'] = post('name');
    if (!$id) { $f['username'] = strtolower(post('username')); }
    $f['role'] = $self ? $f['role'] : (post('role') === 'admin' ? 'admin' : 'staff');
    $pw = (string)($_POST['password'] ?? '');

    if ($f['name'] === '') { $errors[] = 'Enter the full name.'; }
    if (!$id) {
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $f['username'])) { $errors[] = 'The username needs 3 or more letters, numbers, dots or dashes.'; }
        else {
            $dupe = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $dupe->execute([$f['username']]);
            if ((int)$dupe->fetchColumn()) { $errors[] = 'That username is already taken.'; }
        }
    }
    if ($id === 0 || $pw !== '') {
        if (strlen($pw) < 8) { $errors[] = 'Use a password of at least 8 characters.'; }
        if ($pw !== (string)($_POST['password2'] ?? '')) { $errors[] = 'The two passwords do not match.'; }
    }
    if ($id && !$self && $row['role'] === 'admin' && $f['role'] === 'staff') {
        $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($admins <= 1) { $errors[] = 'There must be at least one admin.'; }
    }

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE users SET name = ?, role = ? WHERE id = ?')->execute([$f['name'], $f['role'], $id]);
            if ($pw !== '') {
                $pdo->prepare('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
                    ->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            }
            flash('ok', 'User updated.');
        } else {
            $pdo->prepare('INSERT INTO users (name, username, password_hash, role) VALUES (?,?,?,?)')
                ->execute([$f['name'], $f['username'], password_hash($pw, PASSWORD_DEFAULT), $f['role']]);
            flash('ok', 'User added.');
        }
        redirect('users.php');
    }
}

layout_header($id ? 'Edit user' : 'Add user', 'users');
?>
<div class="head"><h2><?= $id ? 'Edit user' : 'Add user' ?></h2></div>
<div class="panel formcard">
  <form method="post" action="user_form.php" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <label><span>Full name</span><input name="name" id="name" value="<?= e($f['name']) ?>" required></label>
    <div class="grid2">
      <label><span>Username</span><input name="username" id="username" value="<?= e($f['username']) ?>" autocapitalize="none"<?= $id ? ' disabled' : ' required' ?>></label>
      <label><span>Access</span>
        <select name="role" id="role"<?= $self ? ' disabled' : '' ?>>
          <option value="staff"<?= $f['role'] === 'staff' ? ' selected' : '' ?>>Staff</option>
          <option value="admin"<?= $f['role'] === 'admin' ? ' selected' : '' ?>>Admin</option>
        </select></label>
    </div>
    <div class="grid2">
      <label><span><?= $id ? 'New password (leave blank to keep)' : 'Password (8 or more characters)' ?></span><input name="password" id="password" type="password" autocomplete="new-password"<?= $id ? '' : ' required' ?>></label>
      <label><span>Confirm password</span><input name="password2" id="password2" type="password" autocomplete="new-password"<?= $id ? '' : ' required' ?>></label>
    </div>
    <div class="actions"><button class="btn" type="submit"><?= $id ? 'Save changes' : 'Add user' ?></button><a class="btn plain" href="users.php">Cancel</a></div>
  </form>
</div>
<?php layout_footer(); ?>
