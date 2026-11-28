<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pdo       = db();
$cars      = $pdo->query('SELECT * FROM cars WHERE in_workshop = 0 ORDER BY plate')->fetchAll();
$customers = $pdo->query('SELECT id, name, phone FROM customers ORDER BY name')->fetchAll();
$errors    = [];

$f = [
    'car_id'      => (string)($_GET['car_id'] ?? ''),
    'customer_id' => (string)($_GET['customer_id'] ?? ''),
    'start_date'  => today(),
    'end_date'    => date('Y-m-d', strtotime('+1 day')),
    'deposit'     => '0',
    'pay_method'  => 'M-Pesa',
];

if (is_post()) {
    csrf_check();
    foreach (array_keys($f) as $k) {
        $f[$k] = post($k);
    }
    $carId  = (int)$f['car_id'];
    $custId = (int)$f['customer_id'];

    if (!valid_date($f['start_date']) || !valid_date($f['end_date'])) {
        $errors[] = 'Enter a valid pickup date and return date.';
    } else {
        if ($f['start_date'] < today()) { $errors[] = 'The pickup date cannot be in the past.'; }
        if ($f['end_date'] <= $f['start_date']) { $errors[] = 'The return date must be after the pickup date.'; }
    }
    if (!is_numeric($f['deposit']) || (float)$f['deposit'] < 0) { $errors[] = 'Enter a deposit of zero or more.'; }
    if (!in_array($f['pay_method'], ['M-Pesa', 'Cash', 'Card'], true)) { $errors[] = 'Choose how the deposit was paid.'; }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Lock the car row so two staff members cannot book the same dates at once.
            $st = $pdo->prepare('SELECT * FROM cars WHERE id = ? FOR UPDATE');
            $st->execute([$carId]);
            $car = $st->fetch();
            if (!$car || (int)$car['in_workshop'] === 1) {
                throw new RuntimeException('Choose a car that is in service.');
            }

            $st = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE id = ?');
            $st->execute([$custId]);
            if (!(int)$st->fetchColumn()) {
                throw new RuntimeException('Choose a customer.');
            }

            $st = $pdo->prepare("SELECT start_date, end_date FROM bookings
                                  WHERE car_id = ? AND status = 'active' AND start_date < ? AND end_date > ? LIMIT 1");
            $st->execute([$carId, $f['end_date'], $f['start_date']]);
            if ($c = $st->fetch()) {
                throw new RuntimeException('That car is already booked from ' . fmt_date($c['start_date']) . ' to ' . fmt_date($c['end_date']) . '. Pick other dates or another car.');
            }

            $st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id = ? AND status = 'active' AND end_date < ?");
            $st->execute([$carId, today()]);
            if ((int)$st->fetchColumn() && $f['start_date'] <= today()) {
                throw new RuntimeException('That car is overdue and has not been returned yet.');
            }

            $total = days_between($f['start_date'], $f['end_date']) * (float)$car['daily_rate'];
            if ((float)$f['deposit'] > $total) {
                throw new RuntimeException('The deposit cannot be more than the hire total of ' . money($total) . '.');
            }

            $ins = $pdo->prepare('INSERT INTO bookings (car_id, customer_id, created_by, start_date, end_date, daily_rate, deposit, pay_method)
                                  VALUES (?,?,?,?,?,?,?,?)');
            $ins->execute([$carId, $custId, current_user()['id'], $f['start_date'], $f['end_date'], $car['daily_rate'], $f['deposit'], $f['pay_method']]);
            $id = (int)$pdo->lastInsertId();
            $pdo->commit();

            flash('ok', 'Booking #' . ($id + 1000) . ' confirmed.');
            redirect('booking_view.php?id=' . $id);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        }
    }
}

layout_header('New booking', 'bookings');
?>
<div class="head"><h2>New booking</h2></div>
<?php if (!$cars): ?>
  <div class="panel"><div class="empty">There are no cars in service. <?= is_admin() ? '<a href="car_form.php">Add a car</a>.' : 'Ask an admin to add a car.' ?></div></div>
<?php elseif (!$customers): ?>
  <div class="panel"><div class="empty">Add a customer first. <a href="customer_form.php?return=booking_new.php">Add customer</a></div></div>
<?php else: ?>
<div class="panel formcard">
  <form method="post" action="booking_new.php" id="booking-form">
    <?= csrf_field() ?>
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <label><span>Customer (<a href="customer_form.php?return=booking_new.php">add new</a>)</span>
      <select name="customer_id" id="customer_id" required>
        <?php foreach ($customers as $u): ?>
          <option value="<?= (int)$u['id'] ?>"<?= (string)$u['id'] === $f['customer_id'] ? ' selected' : '' ?>><?= e($u['name'] . ' · ' . $u['phone']) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label><span>Car</span>
      <select name="car_id" id="car_id" required>
        <?php foreach ($cars as $c): ?>
          <option value="<?= (int)$c['id'] ?>" data-rate="<?= e($c['daily_rate']) ?>"<?= (string)$c['id'] === $f['car_id'] ? ' selected' : '' ?>><?= e($c['plate'] . ' · ' . $c['make'] . ' ' . $c['model'] . ' · ' . money($c['daily_rate']) . '/day') ?></option>
        <?php endforeach; ?>
      </select></label>
    <div class="grid2">
      <label><span>Pickup date</span><input type="date" name="start_date" id="start_date" value="<?= e($f['start_date']) ?>" min="<?= e(today()) ?>" required></label>
      <label><span>Return date</span><input type="date" name="end_date" id="end_date" value="<?= e($f['end_date']) ?>" min="<?= e(today()) ?>" required></label>
    </div>
    <div class="grid2">
      <label><span>Deposit paid (<?= e(CURRENCY) ?>)</span><input type="number" name="deposit" id="deposit" value="<?= e($f['deposit']) ?>" min="0" step="100" required></label>
      <label><span>Paid by</span>
        <select name="pay_method" id="pay_method">
          <?php foreach (['M-Pesa', 'Cash', 'Card'] as $m): ?><option<?= $f['pay_method'] === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <div class="quote" id="quote"></div>
    <div class="actions"><button class="btn" type="submit">Confirm booking</button><a class="btn plain" href="bookings.php">Cancel</a></div>
  </form>
</div>
<?php endif; ?>
<?php layout_footer(); ?>
