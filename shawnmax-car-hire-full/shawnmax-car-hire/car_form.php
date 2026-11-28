<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

$pdo = db();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$types = ['Saloon', 'Hatchback', 'SUV', 'Van', 'Pickup'];

$f = ['plate' => '', 'make' => '', 'model' => '', 'model_year' => '', 'type' => 'Saloon', 'daily_rate' => ''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM cars WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'Car not found.');
        redirect('cars.php');
    }
    foreach ($f as $k => $_) { $f[$k] = (string)($row[$k] ?? ''); }
    $f['daily_rate'] = (string)(int)$row['daily_rate'];
}

$errors = [];
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) { $f[$k] = post($k); }
    $f['plate'] = strtoupper($f['plate']);

    if ($f['plate'] === '' || $f['make'] === '' || $f['model'] === '') { $errors[] = 'Enter the plate, make and model.'; }
    if (!is_numeric($f['daily_rate']) || (float)$f['daily_rate'] <= 0) { $errors[] = 'Enter a daily rate above zero.'; }
    if ($f['model_year'] !== '' && (!ctype_digit($f['model_year']) || (int)$f['model_year'] < 1990 || (int)$f['model_year'] > (int)date('Y') + 1)) { $errors[] = 'Enter a valid model year.'; }
    if (!in_array($f['type'], $types, true)) { $errors[] = 'Choose a car type.'; }

    if (!$errors) {
        $dupe = $pdo->prepare('SELECT COUNT(*) FROM cars WHERE plate = ? AND id <> ?');
        $dupe->execute([$f['plate'], $id]);
        if ((int)$dupe->fetchColumn()) { $errors[] = 'A car with plate ' . $f['plate'] . ' is already in the fleet.'; }
    }

    if (!$errors) {
        $year = $f['model_year'] === '' ? null : (int)$f['model_year'];
        if ($id) {
            $pdo->prepare('UPDATE cars SET plate=?, make=?, model=?, model_year=?, type=?, daily_rate=? WHERE id=?')
                ->execute([$f['plate'], $f['make'], $f['model'], $year, $f['type'], $f['daily_rate'], $id]);
            flash('ok', 'Car updated.');
        } else {
            $pdo->prepare('INSERT INTO cars (plate, make, model, model_year, type, daily_rate) VALUES (?,?,?,?,?,?)')
                ->execute([$f['plate'], $f['make'], $f['model'], $year, $f['type'], $f['daily_rate']]);
            flash('ok', 'Car added.');
        }
        redirect('cars.php');
    }
}

layout_header($id ? 'Edit car' : 'Add car', 'cars');
?>
<div class="head"><h2><?= $id ? 'Edit car' : 'Add car' ?></h2></div>
<div class="panel formcard">
  <form method="post" action="car_form.php">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <div class="grid2">
      <label><span>Number plate</span><input name="plate" id="plate" value="<?= e($f['plate']) ?>" placeholder="KDA 123A" required></label>
      <label><span>Model year</span><input name="model_year" id="model_year" type="number" value="<?= e($f['model_year']) ?>" min="1990"></label>
    </div>
    <div class="grid2">
      <label><span>Make</span><input name="make" id="make" value="<?= e($f['make']) ?>" required></label>
      <label><span>Model</span><input name="model" id="model" value="<?= e($f['model']) ?>" required></label>
    </div>
    <div class="grid2">
      <label><span>Type</span><select name="type" id="type"><?php foreach ($types as $t): ?><option<?= $f['type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
      <label><span>Rate per day (<?= e(CURRENCY) ?>)</span><input name="daily_rate" id="daily_rate" type="number" value="<?= e($f['daily_rate']) ?>" min="1" step="100" required></label>
    </div>
    <div class="actions"><button class="btn" type="submit"><?= $id ? 'Save changes' : 'Add car' ?></button><a class="btn plain" href="cars.php">Cancel</a></div>
  </form>
</div>
<?php layout_footer(); ?>
