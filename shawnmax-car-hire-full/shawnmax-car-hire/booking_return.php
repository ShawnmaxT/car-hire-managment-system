<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pdo = db();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$rows = fetch_bookings('b.id = ?', [$id], 1);
$b = $rows[0] ?? null;

if (!$b || !in_array($b['state'], ['onhire', 'overdue'], true)) {
    flash('error', 'That booking is not out on hire, so it cannot be returned.');
    redirect('bookings.php');
}

$errors = [];
$returnedOn = today();

if (is_post()) {
    csrf_check();
    $returnedOn = post('returned_on');
    if (!valid_date($returnedOn)) {
        $errors[] = 'Enter a valid return date.';
    } elseif ($returnedOn < $b['start_date'] || $returnedOn > today()) {
        $errors[] = 'The return date must be between the pickup date and today.';
    }
    if (!$errors) {
        $used  = max(1, days_between($b['start_date'], $returnedOn));
        $final = max(days_between($b['start_date'], $b['end_date']), $used) * (float)$b['daily_rate'];
        $st = $pdo->prepare("UPDATE bookings SET status = 'returned', returned_on = ?, final_total = ? WHERE id = ? AND status = 'active'");
        $st->execute([$returnedOn, $final, $id]);
        flash('ok', 'Return completed. Collect ' . money(max(0, $final - (float)$b['deposit'])) . ' from the customer.');
        redirect('booking_view.php?id=' . $id);
    }
}

layout_header('Return car', 'bookings');
?>
<div class="head"><h2>Return <?= e($b['plate']) ?></h2></div>
<div class="panel formcard">
  <p class="sub" style="margin:0 0 12px"><?= e($b['make'] . ' ' . $b['model']) ?> hired by <?= e($b['customer_name']) ?>, due back <?= e(fmt_date($b['end_date'])) ?>.</p>
  <form method="post" action="booking_return.php" id="return-form"
        data-start="<?= e($b['start_date']) ?>" data-end="<?= e($b['end_date']) ?>" data-rate="<?= e($b['daily_rate']) ?>" data-deposit="<?= e($b['deposit']) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <label><span>Returned on</span><input type="date" name="returned_on" id="returned_on" value="<?= e($returnedOn) ?>" min="<?= e($b['start_date']) ?>" max="<?= e(today()) ?>" required></label>
    <div class="quote" id="quote"></div>
    <div class="actions"><button class="btn" type="submit">Complete return</button><a class="btn plain" href="bookings.php">Back</a></div>
  </form>
</div>
<?php layout_footer(); ?>
