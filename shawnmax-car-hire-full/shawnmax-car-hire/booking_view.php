<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$id   = (int)($_GET['id'] ?? 0);
$rows = fetch_bookings('b.id = ?', [$id], 1);
$b    = $rows[0] ?? null;
if (!$b) {
    flash('error', 'Booking not found.');
    redirect('bookings.php');
}

$st = db()->prepare('SELECT name FROM users WHERE id = ?');
$st->execute([$b['created_by']]);
$by = $st->fetchColumn();

$cu = db()->prepare('SELECT * FROM customers WHERE id = ?');
$cu->execute([$b['customer_id']]);
$cust = $cu->fetch();

$days = days_between($b['start_date'], $b['end_date']);

layout_header('Booking #' . ($id + 1000), 'bookings');
?>
<div class="head">
  <h2>Booking #<?= $id + 1000 ?> <?= pill($b['state']) ?></h2>
  <div class="actions" style="margin:0">
    <button class="btn alt" type="button" onclick="window.print()">Print receipt</button>
    <?php if (in_array($b['state'], ['onhire', 'overdue'], true)): ?><a class="btn" href="booking_return.php?id=<?= $id ?>">Return car</a><?php endif; ?>
    <a class="btn plain" href="bookings.php">All bookings</a>
  </div>
</div>

<div class="panel">
  <h3><?= e(APP_NAME) ?> hire agreement</h3>
  <dl class="facts">
    <dt>Customer</dt><dd><?= e($b['customer_name']) ?>, <?= e($b['customer_phone']) ?></dd>
    <dt>ID number</dt><dd><?= e($cust['id_number'] ?? '') ?></dd>
    <dt>Driving licence</dt><dd><?= e($cust['licence_no'] ?? '') ?></dd>
    <dt>Car</dt><dd><span class="plate"><?= e($b['plate']) ?></span> <?= e($b['make'] . ' ' . $b['model']) ?></dd>
    <dt>Pickup</dt><dd><?= e(fmt_date($b['start_date'])) ?></dd>
    <dt>Due back</dt><dd><?= e(fmt_date($b['end_date'])) ?> (<?= $days ?> day<?= $days === 1 ? '' : 's' ?>)</dd>
    <?php if ($b['returned_on']): ?><dt>Returned</dt><dd><?= e(fmt_date($b['returned_on'])) ?></dd><?php endif; ?>
    <dt>Deposit paid by</dt><dd><?= e($b['pay_method']) ?></dd>
    <?php if ($by): ?><dt>Served by</dt><dd><?= e($by) ?></dd><?php endif; ?>
  </dl>
  <div class="totals">
    <div><span>Daily rate</span><span><?= e(money($b['daily_rate'])) ?></span></div>
    <div><span><?= $b['status'] === 'returned' ? 'Final total' : 'Hire total (' . $days . ' day' . ($days === 1 ? '' : 's') . ')' ?></span><span><?= e(money($b['total'])) ?></span></div>
    <div><span>Deposit paid</span><span><?= e(money($b['deposit'])) ?></span></div>
    <?php if ($b['status'] === 'active'): ?>
      <div class="big"><span>Balance due on return</span><span><?= e(money($b['balance'])) ?></span></div>
    <?php elseif ($b['status'] === 'returned'): ?>
      <div class="big"><span>Collected on return</span><span><?= e(money(max(0, $b['total'] - (float)$b['deposit']))) ?></span></div>
    <?php endif; ?>
  </div>
  <p class="note">Late returns are charged at the daily rate for each extra day. Fuel, fines and damage are settled separately.</p>
</div>
<?php layout_footer(); ?>
