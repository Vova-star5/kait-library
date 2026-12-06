<?php
date_default_timezone_set('Europe/Moscow');
define('FINE_PER_DAY', 10);
require __DIR__ . '/../../src/LoanService.php';

class Database {
    static array $loan;
    static string $status;
    static bool $fail;
    static function fetchOne($sql, $params) { return self::$loan; }
    static function execute($sql, $params) {
        if (str_starts_with($sql, 'UPDATE loans')) {
            [self::$loan['returned_at'], self::$loan['fine']] = $params;
        } elseif (str_starts_with($sql, 'UPDATE copies')) {
            if (self::$fail) { throw new RuntimeException('test double: second UPDATE failed'); }
            self::$status = 'available';
        } else {
            throw new LogicException('Unexpected query');
        }
    }
}

$scenarios = [
    ['C01', 'student', '+1 day', false, 0],
    ['C02', 'student', 'today', false, 0],
    ['C03', 'student', '-1 day', false, 10],
    ['C04', 'teacher', '-1 day', false, 0],
    ['C05', 'student', 'today', true, 0],
];
foreach ($scenarios as [$id, $category, $offset, $fail, $fine]) {
    $due = date('Y-m-d', strtotime($offset));
    Database::$loan = ['returned_at'=>null, 'fine'=>0, 'due_at'=>$due, 'category'=>$category, 'copy_id'=>1];
    Database::$status = 'issued';
    Database::$fail = $fail;
    $result = null;
    $error = null;
    try {
        $result = LoanService::returnBook(1);
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
    $returned = Database::$loan['returned_at'];
    $stored = Database::$loan['fine'];
    $status = Database::$status;
    $pass = $returned === date('Y-m-d') && $stored == $fine
        && ($fail ? $error !== null && $status === 'issued'
                  : $result['ok'] && $result['fine'] == $fine && $status === 'available');
    printf("%s %s due=%s returned=%s fine=%s copy=%s%s\n",
        $id, $pass ? 'PASS' : 'FAIL', $due, $returned, $stored, $status, $error ? " error=$error" : '');
    if (!$pass) { exit(1); }
}
