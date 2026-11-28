<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$pdo = db();
$me  = current_user();

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();

    if (!$u) {
        flash('error', 'User not found.');
    } elseif ($id === (int)$me['id']) {
        flash('error', 'You cannot remove your own account.');
    } else {
        $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($u['role'] === 'admin' && $admins <= 1) {
            flash('error', 'There must be at least one admin.');
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('ok', $u['name'] . ' was removed and can no longer log in.');
        }
    }
    redirect('users.php');
}

$users = $pdo->query('SELECT id, name, username, role, created_at FROM users ORDER BY role, name')->fetchAll();

layout_header('Users', 'users');
?>
<div class="head"><h2>Users</h2><a class="btn" href="user_form.php">Add user</a></div>
<div class="panel"><div class="scroll"><table>
<thead><tr><th>Name</th><th>Username</th><th>Access</th><th>Added</th><th></th></tr></thead>
<tbody>
<?php foreach ($users as $u): ?>
<tr>
  <td><?= e($u['name']) ?><?= (int)$u['id'] === (int)$me['id'] ? ' <span class="sub">(you)</span>' : '' ?></td>
  <td><?= e($u['username']) ?></td>
  <td><?= $u['role'] === 'admin' ? 'Admin' : 'Staff' ?></td>
  <td><?= e(fmt_date(substr($u['created_at'], 0, 10))) ?></td>
  <td class="act">
    <a class="btn sm plain" href="user_form.php?id=<?= (int)$u['id'] ?>">Edit</a>
    <?php if ((int)$u['id'] !== (int)$me['id']): ?>
      <form method="post" class="inline" data-confirm="Remove <?= e($u['name']) ?>? They will no longer be able to log in."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <button class="btn sm plain" type="submit">Remove</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<p class="sub">Admins can do everything. Staff can create bookings, process returns and manage customers. Only admins can edit the fleet, cancel bookings, see reports and manage users.</p>
<?php layout_footer(); ?>
