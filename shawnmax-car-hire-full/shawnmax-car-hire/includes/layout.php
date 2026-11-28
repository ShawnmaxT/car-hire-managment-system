<?php
declare(strict_types=1);

/* Page header: logo, navigation, signed-in user. */
function layout_header(string $title, string $active = '', bool $bare = false): void
{
    $u = $bare ? null : current_user();
    $nav = [
        'dashboard' => ['Dashboard', 'dashboard.php', false],
        'bookings'  => ['Bookings',  'bookings.php',  false],
        'cars'      => ['Fleet',     'cars.php',      false],
        'customers' => ['Customers', 'customers.php', false],
        'reports'   => ['Reports',   'reports.php',   true],
        'users'     => ['Users',     'users.php',     true],
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="wrap">
<header class="top">
  <a class="brand" href="dashboard.php"><?= e(APP_NAME) ?><small>Fleet, customers, bookings and returns</small></a>
  <?php if ($u): ?>
  <nav aria-label="Sections">
    <?php foreach ($nav as $key => [$label, $href, $adminOnly]): ?>
      <?php if ($adminOnly && $u['role'] !== 'admin') { continue; } ?>
      <a href="<?= e($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="who">
    <span><?= e($u['name']) ?> <span class="pill p-reserved"><?= $u['role'] === 'admin' ? 'Admin' : 'Staff' ?></span></span>
    <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn sm plain" type="submit">Log out</button></form>
  </div>
  <?php endif; ?>
</header>
<?php foreach (take_flashes() as [$type, $msg]): ?>
  <div class="flash <?= e($type) ?>" role="status"><?= e($msg) ?></div>
<?php endforeach; ?>
<main>
<?php
}

/* Page footer. */
function layout_footer(): void
{
    ?>
</main>
<footer class="foot">
  <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
  <span>Fleet, customers, bookings and returns</span>
</footer>
</div>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}

/* Table of bookings with row actions. */
function booking_table(array $rows, string $empty = 'No bookings here yet.'): void
{
    if (!$rows) {
        echo '<div class="empty">' . e($empty) . '</div>';
        return;
    }
    ?>
<div class="scroll"><table>
<thead><tr><th>Ref</th><th>Customer</th><th>Car</th><th>Dates</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $b): $days = days_between($b['start_date'], $b['end_date']); ?>
<tr>
  <td class="num"><a href="booking_view.php?id=<?= (int)$b['id'] ?>">#<?= (int)$b['id'] + 1000 ?></a></td>
  <td><?= e($b['customer_name']) ?><div class="sub"><?= e($b['customer_phone']) ?></div></td>
  <td><span class="plate"><?= e($b['plate']) ?></span><div class="sub"><?= e($b['make'] . ' ' . $b['model']) ?></div></td>
  <td><?= e(fmt_date($b['start_date'])) ?> to <?= e(fmt_date($b['end_date'])) ?>
    <div class="sub"><?= $b['status'] === 'returned' && $b['returned_on'] ? 'Back ' . e(fmt_date($b['returned_on'])) : $days . ' day' . ($days === 1 ? '' : 's') ?></div></td>
  <td class="num"><?= e(money($b['total'])) ?></td>
  <td class="num"><?= $b['balance'] > 0 ? e(money($b['balance'])) : '–' ?></td>
  <td><?= pill($b['state']) ?></td>
  <td class="act">
    <?php if (in_array($b['state'], ['onhire', 'overdue'], true)): ?>
      <a class="btn sm" href="booking_return.php?id=<?= (int)$b['id'] ?>">Return</a>
    <?php endif; ?>
    <?php if ($b['status'] === 'active' && is_admin()): ?>
      <form method="post" action="booking_cancel.php" class="inline" data-confirm="Cancel booking #<?= (int)$b['id'] + 1000 ?>? The car becomes free for those dates.">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
        <button class="btn sm plain" type="submit">Cancel</button>
      </form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php
}
