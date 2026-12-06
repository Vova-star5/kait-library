<?php

/**
 * Тест сервиса возврата книги (М12, замечание I04): php practice/m12/return-test.php
 *
 * Перед запуском загрузите учебные данные: database/schema.sql, database/seed.sql и practice/m08/test-data.sql
 * (тест закрывает выдачи 101–107, поэтому перед повтором данные нужно загрузить заново).
 * R01–R07 — ветви returnBook() на уровне сервиса (как C01–C07 из М08, без браузера).
 * R08 — сбой между записями (I01): учебный триггер отклоняет UPDATE copies, данные не должны измениться.
 * R09 — два одновременных возврата одной выдачи (I02): «Книга принята» должен получить ровно один.
 * Для R08 нужна учётная запись БД с правом CREATE TRIGGER (локальный стенд, пользователь root).
 */

require __DIR__ . '/../../src/bootstrap.php';

$failed = 0;

function check($id, $ok, $details)
{
    global $failed;
    if (!$ok) {
        $failed++;
    }
    echo ($ok ? 'PASS' : 'FAIL') . " $id — $details" . PHP_EOL;
}

function state($loanId)
{
    return Database::fetchOne(
        'SELECT l.returned_at, l.fine, c.status FROM loans l JOIN copies c ON c.id = l.copy_id WHERE l.id = ?',
        [$loanId]
    );
}

$today = date('Y-m-d');
$cases = [
    // ID, выдача, ожидаемые ok, message, fine, returned_at после, статус экземпляра после
    ['R01 срок после D', 101, true, 'Книга принята', 0, $today, 'available'],
    ['R02 срок = D', 102, true, 'Книга принята', 0, $today, 'available'],
    ['R03 срок D − 1', 103, true, 'Книга принята. Штраф: 10 руб.', 10, $today, 'available'],
    ['R05 преподаватель, D − 3', 105, true, 'Книга принята', 0, $today, 'available'],
    ['R07 студент, D − 10', 107, true, 'Книга принята. Штраф: 100 руб.', 100, $today, 'available'],
];
foreach ($cases as [$id, $loanId, $ok, $message, $fine, $returnedAt, $status]) {
    $r = LoanService::returnBook($loanId);
    $s = state($loanId);
    check($id, $r['ok'] === $ok && $r['message'] === $message && $r['fine'] == $fine
        && $s['returned_at'] === $returnedAt && (float)$s['fine'] == $fine && $s['status'] === $status,
        json_encode($r, JSON_UNESCAPED_UNICODE) . "; после: {$s['returned_at']}, {$s['fine']}, {$s['status']}");
}

$before = state(104);
$r = LoanService::returnBook(104);
check('R04 уже возвращена', $r === ['ok' => false, 'message' => 'Книга уже возвращена'] && state(104) === $before,
    json_encode($r, JSON_UNESCAPED_UNICODE) . '; данные выдачи 104 не изменились');

$r = LoanService::returnBook(999);
check('R06 выдачи нет', $r === ['ok' => false, 'message' => 'Выдача не найдена'], json_encode($r, JSON_UNESCAPED_UNICODE));

// R08. Сбой второй записи: выдача 2 (студент, экземпляр 4) должна остаться открытой
Database::execute('DROP TRIGGER IF EXISTS m12_fail_copy');
Database::execute("CREATE TRIGGER m12_fail_copy BEFORE UPDATE ON copies FOR EACH ROW
    BEGIN IF NEW.id = 4 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'M12: simulated failure'; END IF; END");
$error = '';
try {
    LoanService::returnBook(2);
} catch (Exception $ex) {
    $error = $ex->getMessage();
}
$s = state(2);
check('R08 сбой между записями', $error !== '' && $s['returned_at'] === null && $s['status'] === 'issued',
    'исключение: ' . ($error ?: 'нет') . "; после: returned_at " . var_export($s['returned_at'], true) . ", {$s['status']}");
Database::execute('DROP TRIGGER m12_fail_copy');
$r = LoanService::returnBook(2);
$s = state(2);
check('R08 повтор после снятия сбоя', $r['ok'] === true && $s['returned_at'] === $today && $s['status'] === 'available',
    json_encode($r, JSON_UNESCAPED_UNICODE) . "; после: {$s['returned_at']}, {$s['status']}");

// R09. Два одновременных возврата выдачи 4 (студент ivanov, экземпляр 12)
$code = 'require ' . var_export(realpath(__DIR__ . '/../../src/bootstrap.php'), true) . ';'
    . '$r = LoanService::returnBook(4); echo $r["ok"] ? "ok" : "отказ";';
$procs = [];
for ($i = 0; $i < 2; $i++) {
    $procs[] = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-r', $code], [1 => ['pipe', 'w']], $pipes[$i]);
}
$answers = [];
foreach ($procs as $i => $p) {
    $answers[] = trim(stream_get_contents($pipes[$i][1]));
    proc_close($p);
}
sort($answers);
check('R09 два одновременных возврата', $answers === ['ok', 'отказ'], 'ответы: ' . implode(', ', $answers));

echo ($failed ? "ИТОГ: $failed проверок не прошло" : 'ИТОГ: все проверки прошли') . " (дата $today)" . PHP_EOL;
exit($failed ? 1 : 0);
