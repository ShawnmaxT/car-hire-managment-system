<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pdo  = db();
$cars = $pdo->query('SELECT * FROM cars ORDER BY plate')->fetchAll();
$map  = car_statuses();
$cnt  = ['available' => 0, 'onhire' => 0, 'overdue' => 0, 'maintenance' => 0];
foreach ($cars as $c) {
    $cnt[car_status($c, $map)]++;
}

$st = $pdo->prepare('SELECT COALESCE(SUM(' . TOTAL_SQL . '), 0)
                       FROM bookings b
                      WHERE b.status <> \'cancelled\' AND b.start_date BETWEEN ? AND ?');
$st->execute([date('Y-m-01'), date('Y-m-t')]);
$month = (float)$st->fetchColumn();

$active = fetch_bookings("b.status = 'active'");
$out = array_values(array_filter($active, fn($b) => in_array($b['state'], ['onhire', 'overdue'], true)));
usort($out, fn($a, $b) => strcmp($a['end_date'], $b['end_date']));
$coming = array_values(array_filter($active, fn($b) => $b['state'] === 'reserved'));
usort($coming, fn($a, $b) => strcmp($a['start_date'], $b['start_date']));

$seg = [['c-av', $cnt['available'], 'Available'], ['c-on', $cnt['onhire'], 'On hire'], ['c-od', $cnt['overdue'], 'Overdue'], ['c-mt', $cnt['maintenance'], 'In workshop']];

layout_header('Dashboard', 'dashboard');
?>
<div class="head"><h2>Dashboard</h2><a class="btn" href="booking_new.php">New booking</a></div>

<div class="stats">
  <div class="stat"><div class="n"><?= $cnt['available'] ?></div><div class="l">Cars available now</div></div>
  <div class="stat"><div class="n"><?= $cnt['onhire'] ?></div><div class="l">Out on hire</div></div>
  <div class="stat<?= $cnt['overdue'] ? ' bad' : '' ?>"><div class="n"><?= $cnt['overdue'] ?></div><div class="l">Overdue returns</div></div>
  <?php if (is_admin()): ?>
  <div class="stat"><div class="n"><?= e(money($month)) ?></div><div class="l">Booked this month</div></div>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>Fleet status</h3>
  <?php if ($cars): ?>
    <div class="seg" role="img" aria-label="Fleet status">
      <?php foreach ($seg as [$cls, $n, $label]): if ($n): ?><i class="<?= $cls ?>" style="flex:<?= $n ?>"></i><?php endif; endforeach; ?>
    </div>
    <div class="legend">
      <?php foreach ($seg as [$cls, $n, $label]): ?><span><span class="dot <?= $cls ?>"></span><?= e($label) ?> <b><?= $n ?></b></span><?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty">Add your first car in Fleet to see its status here.</div>
  <?php endif; ?>
</div>

<div class="panel"><h3>Cars out and due back</h3><?php booking_table($out, 'No cars are out right now.'); ?></div>
<div class="panel"><h3>Upcoming pickups</h3><?php booking_table($coming, 'No upcoming bookings.'); ?></div>
<?php layout_footer(); ?>
