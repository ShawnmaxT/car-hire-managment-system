<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_name('SHAWNMAX_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* SQL expression for the money value of a booking (alias b). */
const TOTAL_SQL = "CASE WHEN b.status = 'returned' THEN b.final_total
                        ELSE DATEDIFF(b.end_date, b.start_date) * b.daily_rate END";

const STATE_LABELS = [
    'available'   => 'Available',
    'onhire'      => 'On hire',
    'overdue'     => 'Overdue',
    'reserved'    => 'Reserved',
    'returned'    => 'Returned',
    'cancelled'   => 'Cancelled',
    'maintenance' => 'In workshop',
];

/* ---------- database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
                header('Location: install.php');
                exit;
            }
            throw $e;
        }
    }
    return $pdo;
}

/* ---------- small helpers ---------- */

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($n): string
{
    return CURRENCY . ' ' . number_format((float)$n, 0);
}

function today(): string
{
    return date('Y-m-d');
}

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

function days_between(string $a, string $b): int
{
    $diff = (new DateTime($a))->diff(new DateTime($b));
    return $diff->invert ? -$diff->days : $diff->days;
}

function fmt_date(?string $d): string
{
    return $d ? date('j M Y', strtotime($d)) : '';
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

/* ---------- authentication ---------- */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, name, username, role FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): void
{
    if (current_user() === null) {
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'Only an admin can do that.');
        redirect('dashboard.php');
    }
}

/* ---------- fleet and booking state ---------- */

/* Map of car id => 'onhire' | 'overdue' for cars currently out. */
function car_statuses(): array
{
    $st = db()->prepare(
        "SELECT car_id, MIN(end_date) AS first_end
           FROM bookings
          WHERE status = 'active' AND start_date <= ?
          GROUP BY car_id"
    );
    $st->execute([today()]);
    $map = [];
    foreach ($st->fetchAll() as $r) {
        $map[(int)$r['car_id']] = $r['first_end'] < today() ? 'overdue' : 'onhire';
    }
    return $map;
}

function car_status(array $car, array $map): string
{
    if ((int)$car['in_workshop'] === 1) {
        return 'maintenance';
    }
    return $map[(int)$car['id']] ?? 'available';
}

function booking_state(array $b): string
{
    if ($b['status'] !== 'active') {
        return $b['status'];
    }
    $t = today();
    if ($b['end_date'] < $t) {
        return 'overdue';
    }
    if ($b['start_date'] > $t) {
        return 'reserved';
    }
    return 'onhire';
}

function pill(string $state): string
{
    return '<span class="pill p-' . e($state) . '">' . e(STATE_LABELS[$state] ?? $state) . '</span>';
}

/* Bookings joined with car and customer, with state, total and balance added. */
function fetch_bookings(string $where = '1=1', array $params = [], int $limit = 500): array
{
    $sql = 'SELECT b.*, c.plate, c.make, c.model,
                   u.name AS customer_name, u.phone AS customer_phone,
                   ' . TOTAL_SQL . ' AS total
              FROM bookings b
              JOIN cars c      ON c.id = b.car_id
              JOIN customers u ON u.id = b.customer_id
             WHERE ' . $where . '
             ORDER BY b.id DESC
             LIMIT ' . (int)$limit;
    $st = db()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['state']   = booking_state($r);
        $r['total']   = (float)$r['total'];
        $r['balance'] = $r['status'] === 'active' ? max(0.0, $r['total'] - (float)$r['deposit']) : 0.0;
    }
    return $rows;
}

require_once __DIR__ . '/layout.php';
