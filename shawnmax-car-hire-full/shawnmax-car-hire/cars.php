<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pdo = db();

if (is_post()) {
    require_admin();
    csrf_check();
    $id  = (int)post('id');
    $act = post('action');

    $st = $pdo->prepare('SELECT * FROM cars WHERE id = ?');
    $st->execute([$id]);
    $car = $st->fetch();

    if (!$car) {
        flash('error', 'Car not found.');
    } elseif ($act === 'workshop') {
        $map = car_statuses();
        if ((int)$car['in_workshop'] === 0 && isset($map[$id])) {
            flash('error', $car['plate'] . ' is out on hire. Return it before sending it to the workshop.');
        } else {
            $new = (int)$car['in_workshop'] === 1 ? 0 : 1;
            $pdo->prepare('UPDATE cars SET in_workshop = ? WHERE id = ?')->execute([$new, $id]);
            flash('ok', $car['plate'] . ($new ? ' is in the workshop.' : ' is back in service.'));
        }
    } elseif ($act === 'delete') {
        $n = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE car_id = ?');
        $n->execute([$id]);
        if ((int)$n->fetchColumn() > 0) {
            flash('error', $car['plate'] . ' has booking history, so it cannot be deleted. Send it to the workshop instead.');
        } else {
            $pdo->prepare('DELETE FROM cars WHERE id = ?')->execute([$id]);
            flash('ok', $car['plate'] . ' deleted.');
        }
    }
    redirect('cars.php');
}

$cars = $pdo->query('SELECT * FROM cars ORDER BY plate')->fetchAll();
$map  = car_statuses();

layout_header('Fleet', 'cars');
?>
<div class="head"><h2>Fleet</h2><?php if (is_admin()): ?><a class="btn" href="car_form.php">Add car</a><?php endif; ?></div>
<div class="panel">
<?php if (!$cars): ?>
  <div class="empty">No cars yet. <?= is_admin() ? 'Add the first car to start taking bookings.' : 'Ask an admin to add the fleet.' ?></div>
<?php else: ?>
<div class="scroll"><table>
<thead><tr><th>Plate</th><th>Vehicle</th><th>Type</th><th class="num">Rate per day</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($cars as $c): $s = car_status($c, $map); ?>
<tr>
  <td><span class="plate"><?= e($c['plate']) ?></span></td>
  <td><?= e($c['make'] . ' ' . $c['model']) ?><div class="sub"><?= e($c['model_year']) ?></div></td>
  <td><?= e($c['type']) ?></td>
  <td class="num"><?= e(money($c['daily_rate'])) ?></td>
  <td><?= pill($s) ?></td>
  <td class="act">
    <?php if ($s === 'available'): ?><a class="btn sm" href="booking_new.php?car_id=<?= (int)$c['id'] ?>">Book</a><?php endif; ?>
    <?php if (is_admin()): ?>
      <a class="btn sm plain" href="car_form.php?id=<?= (int)$c['id'] ?>">Edit</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="workshop">
        <button class="btn sm plain" type="submit"><?= (int)$c['in_workshop'] ? 'Back in service' : 'Send to workshop' ?></button></form>
      <form method="post" class="inline" data-confirm="Delete <?= e($c['plate']) ?>? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="delete">
        <button class="btn sm plain" type="submit">Delete</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>
<?php layout_footer(); ?>
