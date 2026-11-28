<?php
/*
 * One-time installer: creates the database, the tables and the first admin account.
 * Open http://localhost/shawnmax-car-hire/install.php once, then delete this file.
 */
require __DIR__ . '/includes/bootstrap.php';

$connError = null;
$server    = null;
$installed = false;
$done      = false;
$errors    = [];
$f         = ['name' => '', 'username' => '', 'sample' => '1'];

try {
    $server = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $ex) {
    $connError = $ex->getMessage();
}

if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
    exit('DB_NAME in config.php may only contain letters, numbers and underscores.');
}

if ($server) {
    try {
        $installed = (int)$server->query('SELECT COUNT(*) FROM `' . DB_NAME . '`.users')->fetchColumn() > 0;
    } catch (PDOException $ex) {
        $installed = false;
    }
}

function seed_sample(PDO $pdo, int $adminId): void
{
    $d = fn(int $n): string => date('Y-m-d', strtotime(($n >= 0 ? '+' : '') . $n . ' days'));

    $car = $pdo->prepare('INSERT INTO cars (plate, make, model, model_year, type, daily_rate, in_workshop) VALUES (?,?,?,?,?,?,?)');
    foreach ([
        ['KDG 214T', 'Toyota', 'Axio', 2018, 'Saloon', 4500, 0],
        ['KDK 580M', 'Toyota', 'Prado', 2017, 'SUV', 12000, 0],
        ['KCY 902B', 'Nissan', 'Note', 2016, 'Hatchback', 3500, 0],
        ['KDM 118Q', 'Toyota', 'Hiace', 2019, 'Van', 9000, 0],
        ['KDA 345L', 'Mazda', 'CX-5', 2019, 'SUV', 8500, 0],
        ['KCZ 467H', 'Subaru', 'Forester', 2015, 'SUV', 7000, 1],
    ] as $r) {
        $car->execute($r);
    }

    $cust = $pdo->prepare('INSERT INTO customers (name, phone, id_number, licence_no) VALUES (?,?,?,?)');
    foreach ([
        ['Amina Wanjiru', '0712 345 678', '28451920', 'DL-4471920'],
        ['Brian Otieno', '0723 456 789', '30118274', 'DL-5528101'],
        ['Grace Chebet', '0734 567 890', '27904456', 'DL-3390872'],
        ['Peter Mwangi', '0745 678 901', '31266017', 'DL-6012245'],
    ] as $r) {
        $cust->execute($r);
    }

    $bk = $pdo->prepare('INSERT INTO bookings (car_id, customer_id, created_by, start_date, end_date, daily_rate, deposit, pay_method, status, returned_on, final_total)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $bk->execute([2, 1, $adminId, $d(-3), $d(2), 12000, 20000, 'M-Pesa', 'active', null, null]);
    $bk->execute([4, 2, $adminId, $d(-6), $d(-1), 9000, 15000, 'Cash', 'active', null, null]);
    $bk->execute([1, 3, $adminId, $d(2), $d(5), 4500, 5000, 'M-Pesa', 'active', null, null]);
    $bk->execute([3, 4, $adminId, $d(-9), $d(-6), 3500, 5000, 'Card', 'returned', $d(-6), 10500]);
}

if ($server && !$installed && is_post()) {
    csrf_check();
    $f['name']     = post('name');
    $f['username'] = strtolower(post('username'));
    $f['sample']   = isset($_POST['sample']) ? '1' : '0';
    $pw            = (string)($_POST['password'] ?? '');

    if ($f['name'] === '') { $errors[] = 'Enter your full name.'; }
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $f['username'])) { $errors[] = 'The username needs 3 or more letters, numbers, dots or dashes.'; }
    if (strlen($pw) < 8) { $errors[] = 'Use a password of at least 8 characters.'; }
    if ($pw !== (string)($_POST['password2'] ?? '')) { $errors[] = 'The two passwords do not match.'; }

    if (!$errors) {
        try {
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $server->exec('USE `' . DB_NAME . '`');
            foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(__DIR__ . '/sql/schema.sql')))) as $stmt) {
                $server->exec($stmt);
            }
            $ins = $server->prepare('INSERT INTO users (name, username, password_hash, role) VALUES (?,?,?,?)');
            $ins->execute([$f['name'], $f['username'], password_hash($pw, PASSWORD_DEFAULT), 'admin']);
            $adminId = (int)$server->lastInsertId();
            if ($f['sample'] === '1') {
                seed_sample($server, $adminId);
            }
            $done = true;
        } catch (PDOException $ex) {
            $errors[] = 'Setup failed: ' . $ex->getMessage();
        }
    }
}

layout_header('Install', '', true);
?>
<div class="panel auth" style="max-width:520px">
<?php if ($connError): ?>
  <h2>Cannot reach the database</h2>
  <div class="err"><p><?= e($connError) ?></p></div>
  <p class="note">Open the XAMPP Control Panel and start <b>MySQL</b>. If you changed the MySQL password, update <code>config.php</code>. Then refresh this page.</p>
<?php elseif ($done): ?>
  <h2>Installed</h2>
  <p>The database <b><?= e(DB_NAME) ?></b> is ready and your admin account exists.<?= $f['sample'] === '1' ? ' Example cars, customers and bookings were added.' : '' ?></p>
  <p class="note">For safety, delete <code>install.php</code> from the project folder now.</p>
  <div class="actions"><a class="btn" href="login.php">Go to login</a></div>
<?php elseif ($installed): ?>
  <h2>Already installed</h2>
  <p>This system already has an admin account, so the installer is locked. Delete <code>install.php</code> from the project folder.</p>
  <div class="actions"><a class="btn" href="login.php">Go to login</a></div>
<?php else: ?>
  <h2>Install <?= e(APP_NAME) ?></h2>
  <p class="sub" style="margin:0 0 14px">This creates the database <b><?= e(DB_NAME) ?></b>, its tables and the first admin account. You can add staff accounts after you sign in.</p>
  <form method="post" action="install.php">
    <?= csrf_field() ?>
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <label><span>Full name</span><input name="name" id="name" required value="<?= e($f['name']) ?>"></label>
    <label><span>Username</span><input name="username" id="username" required autocapitalize="none" value="<?= e($f['username']) ?>"></label>
    <div class="grid2">
      <label><span>Password (8 or more characters)</span><input name="password" id="password" type="password" required autocomplete="new-password"></label>
      <label><span>Confirm password</span><input name="password2" id="password2" type="password" required autocomplete="new-password"></label>
    </div>
    <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="sample" value="1" style="width:auto"<?= $f['sample'] === '1' ? ' checked' : '' ?>> Add example cars, customers and bookings</label>
    <button class="btn" type="submit" style="width:100%">Install</button>
  </form>
<?php endif; ?>
</div>
<?php layout_footer(); ?>
