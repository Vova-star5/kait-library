<?php

/**
 * Счётчик обращений к БД за один вызов ReportService::debtors() (М10, замер нагрузки).
 * Запуск из корня проекта: php practice/m10/count-queries.php
 *
 * Счётчик — переменная сеанса MySQL Questions на том же соединении PDO, которым пользуется приложение:
 * её значение читается до и после ровно одного вызова debtors(). Сам запрос SHOW SESSION STATUS
 * тоже учитывается в Questions, поэтому из разницы вычитается 1. Код приложения не меняется.
 */

require __DIR__ . '/../../src/bootstrap.php';

function questions()
{
    return (int)Database::fetchOne("SHOW SESSION STATUS LIKE 'Questions'")['Value'];
}

$before = questions();
$t0 = hrtime(true);
$rows = ReportService::debtors();
$ms = (hrtime(true) - $t0) / 1e6;
$after = questions();

$books = 0;
$total = 0;
foreach ($rows as $r) {
    $books += count($r['books']);
    $total += $r['total_fine'];
}
printf("Обращений к БД за один вызов debtors(): %d\n", $after - $before - 1);
printf("Должников: %d, просроченных выдач: %d, сумма штрафов: %s руб., время вызова: %.1f мс\n",
    count($rows), $books, $total, $ms);
