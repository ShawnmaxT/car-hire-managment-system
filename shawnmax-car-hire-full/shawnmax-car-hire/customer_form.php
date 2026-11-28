<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$pdo = db();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$returnTo = (string)($_GET['return'] ?? $_POST['return'] ?? '');
$returnTo = $returnTo === 'booking_new.php' ? $returnTo : 'customers.php';

$f = ['name' => '', 'phone' => '', 'id_number' => '', 'licence_no' => ''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'Customer not found.');
        redirect('customers.php');
    }
    foreach ($f as $k => $_) { $f[$k] = (string)$row[$k]; }
}

$errors = [];
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) { $f[$k] = post($k); }
    if ($f['name'] === '' || $f['phone'] === '') { $errors[] = 'Enter the customer name and phone number.'; }
    if ($f['id_number'] === '' || $f['licence_no'] === '') { $errors[] = 'Enter the ID number and driving licence number. Both are needed before a car is released.'; }

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE customers SET name=?, phone=?, id_number=?, licence_no=? WHERE id=?')
                ->execute([$f['name'], $f['phone'], $f['id_number'], $f['licence_no'], $id]);
            flash('ok', 'Customer updated.');
            redirect($returnTo);
        }
        $pdo->prepare('INSERT INTO customers (name, phone, id_number, licence_no) VALUES (?,?,?,?)')
            ->execute([$f['name'], $f['phone'], $f['id_number'], $f['licence_no']]);
        $newId = (int)$pdo->lastInsertId();
        flash('ok', 'Customer added.');
        redirect($returnTo === 'booking_new.php' ? 'booking_new.php?customer_id=' . $newId : $returnTo);
    }
}

layout_header($id ? 'Edit customer' : 'Add customer', 'customers');
?>
<div class="head"><h2><?= $id ? 'Edit customer' : 'Add customer' ?></h2></div>
<div class="panel formcard">
  <form method="post" action="customer_form.php">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="return" value="<?= e($returnTo) ?>">
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <label><span>Full name</span><input name="name" id="name" value="<?= e($f['name']) ?>" required></label>
    <div class="grid2">
      <label><span>Phone</span><input name="phone" id="phone" type="tel" value="<?= e($f['phone']) ?>" required></label>
      <label><span>National ID number</span><input name="id_number" id="id_number" value="<?= e($f['id_number']) ?>" required></label>
    </div>
    <label><span>Driving licence number</span><input name="licence_no" id="licence_no" value="<?= e($f['licence_no']) ?>" required></label>
    <div class="actions"><button class="btn" type="submit"><?= $id ? 'Save changes' : 'Add customer' ?></button><a class="btn plain" href="<?= e($returnTo) ?>">Cancel</a></div>
  </form>
</div>
<?php layout_footer(); ?>
