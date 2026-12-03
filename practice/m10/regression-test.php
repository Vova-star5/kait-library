<?php

/**
 * Регрессионные проверки М10 (запуск из корня проекта): php practice/m10/regression-test.php [--dump файл.json]
 *
 * Перед запуском загрузите учебные данные: database/schema.sql, database/seed.sql и practice/m08/test-data.sql.
 * R1 — подсветка просрочки в таблице «Книги на руках» (Issue #10): срок вчера — row-late, сегодня и завтра — нет.
 * R2 — штраф в списке должников считается по ставке FINE_PER_DAY и только студентам.
 * R3 — итог по читателю равен сумме штрафов его книг.
 * С --dump список должников сохраняется в JSON, чтобы сравнить результат до и после оптимизации.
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

// R1. Подсветка строк на странице библиотекаря
$today = date('Y-m-d');
$fixture = [
    'вчера' => date('Y-m-d', strtotime('-1 day')),
    'сегодня' => $today,
    'завтра' => date('Y-m-d', strtotime('+1 day')),
];
$expectedLate = ['вчера' => true, 'сегодня' => false, 'завтра' => false];
$loans = [];
$id = 900;
foreach ($fixture as $name => $due) {
    $loans[] = [
        'id' => ++$id, 'full_name' => 'Тестовый читатель', 'email' => 'reader@example.test', 'title' => 'Книга',
        'inventory_number' => 'INV-9999', 'issued_at' => $today, 'due_at' => $due,
    ];
}
$stats = ['books' => 0, 'copies' => 0, 'readers' => 0, 'active_loans' => count($loans)];
ob_start();
include __DIR__ . '/../../templates/librarian.php';
$html = ob_get_clean();
$id = 900;
foreach ($fixture as $name => $due) {
    $id++;
    preg_match('/<tr class="([^"]*)" data-loan-id="' . $id . '"/', $html, $m);
    $isLate = isset($m[1]) && strpos($m[1], 'row-late') !== false;
    check("R1 срок $name ($due)", $isLate === $expectedLate[$name],
        'row-late ' . ($isLate ? 'есть' : 'нет') . ', ожидалось ' . ($expectedLate[$name] ? 'есть' : 'нет'));
}

// R2–R3. Список должников
$debtors = ReportService::debtors();
$dump = [];
foreach ($debtors as $d) {
    $sum = 0;
    $books = [];
    foreach ($d['books'] as $b) {
        $days = floor((strtotime($today) - strtotime($b['due_at'])) / 86400);
        $expected = $d['user']['category'] === 'student' ? $days * FINE_PER_DAY : 0;
        check("R2 {$d['user']['email']} {$b['inventory_number']}", $b['fine'] == $expected && $b['days_late'] == $days,
            "просрочка {$b['days_late']} дн., штраф {$b['fine']}, ожидалось $expected (ставка " . FINE_PER_DAY . ')');
        $sum += $b['fine'];
        $books[] = [$b['inventory_number'], $b['title'], $b['due_at'], (int)$b['days_late'], (float)$b['fine']];
    }
    check("R3 {$d['user']['email']}", $d['total_fine'] == $sum, "итого {$d['total_fine']}, сумма строк $sum");
    $dump[] = ['user_id' => (int)$d['user']['id'], 'email' => $d['user']['email'],
        'total_fine' => (float)$d['total_fine'], 'books' => $books];
}

$i = array_search('--dump', $argv);
if ($i !== false && isset($argv[$i + 1])) {
    file_put_contents($argv[$i + 1], json_encode($dump, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL);
}

echo ($failed ? "ИТОГ: $failed проверок не прошло" : 'ИТОГ: все проверки прошли') . " (дата $today)" . PHP_EOL;
exit($failed ? 1 : 0);
