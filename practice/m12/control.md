# М12. Контрольная проверка

Версия приложения `bfd7350816981d4d0b98e215ff84571071ac9d5c`, PHP CLI 8.4.28, часовой пояс сценария Europe/Moscow. Выполнялся реальный код `LoanService::returnBook()` с тестовой реализацией методов Database и ставкой 10 руб. Из корня проекта: `php practice/m12/return-control.php`. Идентификаторы C01–C05 в этом файле относятся к локальному набору М12.

| Случай | Условие | Наблюдаемый результат |
|---|---|---|
| C01 | Студент, срок завтра | Возврат успешен, штраф 0, экземпляр available |
| C02 | Студент, срок сегодня | Возврат успешен, returned_at = D, штраф 0 в ответе и записи, экземпляр available |
| C03 | Студент, срок вчера | Возврат успешен, штраф 10, экземпляр available |
| C04 | Преподаватель, срок вчера | Возврат успешен, штраф 0, экземпляр available |
| C05 | Второй UPDATE выбрасывает исключение | returned_at уже заполнена, экземпляр ещё issued. Стенд подтвердил частичную запись в модели |

В C05 метка PASS означает, что стенд воспроизвёл ожидаемое рассогласование, требующее исправления. Результат отдельно подтверждён на MySQL, см. раздел ниже. Подсветку в C02 подтверждает ранее выполненная проверка [R1 модуля М10](../m10/test-after.txt).

## Вывод прогона

```text
C01 PASS due=2026-12-06 returned=2026-12-05 fine=0 copy=available
C02 PASS due=2026-12-05 returned=2026-12-05 fine=0 copy=available
C03 PASS due=2026-12-04 returned=2026-12-05 fine=10 copy=available
C04 PASS due=2026-12-04 returned=2026-12-05 fine=0 copy=available
C05 PASS due=2026-12-05 returned=2026-12-05 fine=0 copy=issued error=test double: second UPDATE failed
```

## Подтверждение I02 на MySQL

Прогон 05.12.2026 на MySQL Community Server 8.4.9 и PHP 8.4.28 с PDO MySQL. Использованы исходные `database/schema.sql`, `src/Database.php` и `src/LoanService.php` на SHA `bfd7350816981d4d0b98e215ff84571071ac9d5c`. Стенд создан на отдельном экземпляре MySQL, доступном по loopback. InnoDB, autocommit=1.

- C02: обычный возврат на дату срока. Вернулись нулевой штраф и успешный результат. В базе записана дата возврата, экземпляр стал available.
- C05: отдельная учебная выдача со сроком вчера. Триггер BEFORE UPDATE намеренно отклонил перевод только тестового экземпляра C05 в available с SQLSTATE 45000. Из второго соединения видны сохранённые дата возврата и штраф 10.00, экземпляр остался issued. Это подтверждает частичное сохранение.
- Решение для обсуждения: объединить обе записи в транзакцию. После правки контроль C05 должен показать исходные значения обеих записей, а C02 — штатный возврат.

Для повтора запустить отдельный одноразовый MySQL на loopback с включённым autocommit, PHP с PDO MySQL. Например: `php practice/m12/mysql-control.php 3399`. Скрипт создаёт собственную базу `pp03_m12_i02_lab` и удаляет её после теста.

```text
MySQL 8.4.9; PHP 8.4.28; autocommit=1
C02 before returned_at=NULL fine=0.00 copies.status=issued
C02 after  returned_at=2026-12-05 fine=0.00 copies.status=available
C05 before returned_at=NULL fine=0.00 copies.status=issued
C05 SQLSTATE=45000
C05 after  returned_at=2026-12-05 fine=10.00 copies.status=issued
I02 CONFIRMED: partial update committed
```
