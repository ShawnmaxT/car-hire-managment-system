<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pdo = db();

if (is_post()) {
    require_admin();
    csrf_check();
    $id = (int)post('id');
    $n = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE customer_id = ?');
    $n->execute([$id]);
    if ((int)$n->fetchColumn() > 0) {
        flash('error', 'This customer has booking history, so the record cannot be deleted.');
    } else {
        $pdo->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
        flash('ok', 'Customer deleted.');
    }
    redirect('customers.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = u.id AND b.status <> 'cancelled') AS n_bookings
          FROM customers u";
$params = [];
if ($q !== '') {
    $sql .= ' WHERE u.name LIKE ? OR u.phone LIKE ? OR u.id_number LIKE ? OR u.licence_no LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY u.name LIMIT 500';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

layout_header('Customers', 'customers');
?>
<div class="head"><h2>Customers</h2><a class="btn" href="customer_form.php">Add customer</a></div>
<form class="search" method="get" action="customers.php">
  <input type="search" name="q" id="q" value="<?= e($q) ?>" placeholder="Search name, phone, ID or licence" aria-label="Search customers">
  <button class="btn plain" type="submit">Search</button>
</form>
<div class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= $q !== '' ? 'No customers match that search.' : 'No customers yet. Add one here or while creating a booking.' ?></div>
<?php else: ?>
<div class="scroll"><table>
<thead><tr><th>Name</th><th>Phone</th><th>ID number</th><th>Licence</th><th class="num">Bookings</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $u): ?>
<tr>
  <td><?= e($u['name']) ?></td><td><?= e($u['phone']) ?></td><td><?= e($u['id_number']) ?></td><td><?= e($u['licence_no']) ?></td>
  <td class="num"><?= (int)$u['n_bookings'] ?></td>
  <td class="act">
    <a class="btn sm" href="booking_new.php?customer_id=<?= (int)$u['id'] ?>">Book</a>
    <a class="btn sm plain" href="customer_form.php?id=<?= (int)$u['id'] ?>">Edit</a>
    <?php if (is_admin()): ?>
      <form method="post" class="inline" data-confirm="Delete <?= e($u['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <button class="btn sm plain" type="submit">Delete</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>
<?php layout_footer(); ?>
