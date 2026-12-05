<?php

// Requires a fresh, disposable MySQL instance bound to the loopback interface.
$port = $argc === 2 ? filter_var($argv[1], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1024, 'max_range' => 65535],
]) : false;
if ($port === false) {
    fwrite(STDERR, "Usage: php practice/m12/mysql-control.php <local-test-port>\n");
    exit(2);
}

date_default_timezone_set('Europe/Moscow');
define('DB_DRIVER', 'mysql');
define('DB_HOST', '127.0.0.1');
define('DB_PORT', $port);
define('DB_NAME', 'pp03_m12_i02_lab');
define('DB_USER', 'root');
define('DB_PASS', '');
define('FINE_PER_DAY', 10);

$root = dirname(__DIR__, 2);
require $root . '/src/Database.php';
require $root . '/src/LoanService.php';

$admin = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT, DB_USER, DB_PASS);
$admin->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$admin->exec('CREATE DATABASE ' . DB_NAME . ' CHARACTER SET utf8mb4');

try {
    $db = Database::get();
    $db->exec(file_get_contents($root . '/database/schema.sql'));
    $checks = $db->query('SELECT VERSION() AS version, @@autocommit AS autocommit')->fetch();
    printf("MySQL %s; PHP %s; autocommit=%s\n", $checks['version'], PHP_VERSION, $checks['autocommit']);
    $db->exec("INSERT INTO users (id,full_name,email,password,created_at) VALUES
        (1,'Reader','m12@example.test','test-only',NOW())");
    $db->exec("INSERT INTO books (id,title,author,created_at) VALUES (1,'Fixture','Fixture',NOW())");
    $db->exec("INSERT INTO copies (id,book_id,inventory_number,status) VALUES
        (1,1,'M12-C02','issued'),(2,1,'M12-C05','issued')");
    $today = date('Y-m-d');
    $insert = $db->prepare('INSERT INTO loans (id,copy_id,user_id,issued_at,due_at) VALUES
        (1,1,1,?,?),(2,2,1,?,?)');
    $insert->execute([date('Y-m-d', strtotime('-7 days')), $today,
        date('Y-m-d', strtotime('-7 days')), date('Y-m-d', strtotime('-1 day'))]);
    $db->exec("CREATE TRIGGER m12_reject_copy BEFORE UPDATE ON copies FOR EACH ROW
        BEGIN
            IF OLD.id = 2 AND NEW.status = 'available' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'M12 test failure on copies UPDATE';
            END IF;
        END");

    // Read through a separate connection to distinguish committed data from session state.
    $observer = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $state = $observer->prepare('SELECT returned_at, fine, status FROM loans
        JOIN copies ON copies.id = loans.copy_id WHERE loans.id = ?');
    $read = static function (int $id) use ($state): array {
        $state->execute([$id]);
        return $state->fetch(PDO::FETCH_ASSOC);
    };
    $show = static function (string $label, array $row): void {
        printf("%s returned_at=%s fine=%s copies.status=%s\n",
            $label, $row['returned_at'] ?? 'NULL', $row['fine'], $row['status']);
    };

    $show('C02 before', $read(1));
    $result = LoanService::returnBook(1);
    $after = $read(1);
    $show('C02 after ', $after);
    if (!$result['ok'] || (float)$result['fine'] !== 0.0 || $after['returned_at'] !== $today
        || (float)$after['fine'] !== 0.0 || $after['status'] !== 'available') {
        throw new RuntimeException('Unexpected successful control result');
    }

    $show('C05 before', $read(2));
    $rejected = false;
    try {
        LoanService::returnBook(2);
    } catch (PDOException $error) {
        $rejected = $error->getCode() === '45000';
        printf("C05 SQLSTATE=%s\n", $error->getCode());
    }
    $after = $read(2);
    $show('C05 after ', $after);
    if (!$rejected || $after['returned_at'] !== $today
        || (float)$after['fine'] !== 10.0 || $after['status'] !== 'issued') {
        throw new RuntimeException('I02 not confirmed under the test conditions');
    }
    echo "I02 CONFIRMED: partial update committed\n";
} finally {
    $admin->exec('DROP DATABASE ' . DB_NAME);
}
