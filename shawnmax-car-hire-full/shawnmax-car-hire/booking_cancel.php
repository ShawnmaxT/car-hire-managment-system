<?php
require __DIR__ . '/includes/bootstrap.php';
require_admin();

if (!is_post()) {
    redirect('bookings.php');
}
csrf_check();

$id = (int)post('id');
$st = db()->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'active'");
$st->execute([$id]);

if ($st->rowCount()) {
    flash('ok', 'Booking #' . ($id + 1000) . ' cancelled. Refund any deposit separately.');
} else {
    flash('error', 'That booking could not be cancelled.');
}
redirect($_SERVER['HTTP_REFERER'] ?? 'bookings.php');
