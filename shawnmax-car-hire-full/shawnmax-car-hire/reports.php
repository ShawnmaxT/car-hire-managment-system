<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$pdo = db();
$from = date('Y-m-01', strtotime('-11 months'));

$st = $pdo->prepare('SELECT DATE_FORMAT(b.start_date, \'%Y-%m\') AS ym, COUNT(*) AS n,
                            COALESCE(SUM(' . TOTAL_SQL . '), 0) AS revenue
                       FROM bookings b
                      WHERE b.status <> \'cancelled\' AND b.start_date >= ?
                      GROUP BY ym ORDER BY ym DESC');
$st->execute([$from]);
$monthly = $st->fetchAll();

$byCar = $pdo->query('SELECT c.plate, c.make, c.model, COUNT(b.id) AS n,
                             COALESCE(SUM(DATEDIFF(b.end_date, b.start_date)), 0) AS days,
                             COALESCE(SUM(' . TOTAL_SQL . '), 0) AS revenue
                        FROM cars c
                        LEFT JOIN bookings b ON b.car_id = c.id AND b.status <> \'cancelled\'
                       GROUP BY c.id ORDER BY revenue DESC, c.plate')->fetchAll();

$o = $pdo->query('SELECT COALESCE(SUM(GREATEST(0, ' . TOTAL_SQL . ' - b.deposit)), 0) FROM bookings b WHERE b.status = \'active\'');
$outstanding = (float)$o->fetchColumn();
$all = (float)$pdo->query('SELECT COALESCE(SUM(' . TOTAL_SQL . '), 0) FROM bookings b WHERE b.status <> \'cancelled\'')->fetchColumn();

layout_header('Reports', 'reports');
?>
<div class="head"><h2>Reports</h2></div>
<div class="stats">
  <div class="stat"><div class="n"><?= e(money($all)) ?></div><div class="l">Total booked, all time</div></div>
  <div class="stat"><div class="n"><?= e(money($outstanding)) ?></div><div class="l">Balance still to collect</div></div>
</div>

<div class="panel">
  <h3>By pickup month, last 12 months</h3>
  <?php if (!$monthly): ?><div class="empty">No bookings in this period.</div><?php else: ?>
  <div class="scroll"><table>
    <thead><tr><th>Month</th><th class="num">Bookings</th><th class="num">Booked value</th></tr></thead>
    <tbody><?php foreach ($monthly as $m): ?>
      <tr><td><?= e(date('F Y', strtotime($m['ym'] . '-01'))) ?></td><td class="num"><?= (int)$m['n'] ?></td><td class="num"><?= e(money($m['revenue'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>By car</h3>
  <?php if (!$byCar): ?><div class="empty">No cars yet.</div><?php else: ?>
  <div class="scroll"><table>
    <thead><tr><th>Car</th><th class="num">Bookings</th><th class="num">Days hired</th><th class="num">Booked value</th></tr></thead>
    <tbody><?php foreach ($byCar as $c): ?>
      <tr><td><span class="plate"><?= e($c['plate']) ?></span><div class="sub"><?= e($c['make'] . ' ' . $c['model']) ?></div></td>
        <td class="num"><?= (int)$c['n'] ?></td><td class="num"><?= (int)$c['days'] ?></td><td class="num"><?= e(money($c['revenue'])) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>
<p class="sub">Booked value counts active and returned bookings. Cancelled bookings are left out. Returned bookings use the final total including late days.</p>
<?php layout_footer(); ?>
