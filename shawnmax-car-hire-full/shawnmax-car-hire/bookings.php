<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$filters = ['all' => 'All', 'active' => 'Active', 'overdue' => 'Overdue', 'returned' => 'Returned', 'cancelled' => 'Cancelled'];
$filter  = $_GET['filter'] ?? 'all';
if (!isset($filters[$filter])) {
    $filter = 'all';
}

$rows = fetch_bookings();
if ($filter !== 'all') {
    $rows = array_values(array_filter($rows, function ($b) use ($filter) {
        return $filter === 'active'
            ? in_array($b['state'], ['onhire', 'reserved', 'overdue'], true)
            : $b['state'] === $filter;
    }));
}

layout_header('Bookings', 'bookings');
?>
<div class="head"><h2>Bookings</h2><a class="btn" href="booking_new.php">New booking</a></div>
<div class="chips">
  <?php foreach ($filters as $key => $label): ?>
    <a class="chip" href="bookings.php?filter=<?= e($key) ?>"<?= $filter === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<div class="panel"><?php booking_table($rows); ?></div>
<?php layout_footer(); ?>
