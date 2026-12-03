-- Учебные данные для замера нагрузки страницы «Должники» (М10).
-- Загружать после database/schema.sql, database/seed.sql и practice/m08/test-data.sql.
-- 300 вымышленных читателей (каждый 5-й — преподаватель), у каждого 3 выдачи:
-- две просроченные (на 5–24 и на 30 дней) и одна со сроком через 3 дня. Адреса — в зоне example.test.
SET @D = CURDATE();
SET SESSION cte_max_recursion_depth = 2000;

DELETE FROM loans WHERE id BETWEEN 5001 AND 5900;
DELETE FROM copies WHERE id BETWEEN 3001 AND 3900;
DELETE FROM users WHERE id BETWEEN 2001 AND 2300;

INSERT INTO users (id, full_name, email, password, role, category, group_name, created_at)
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 300)
SELECT 2000 + i, CONCAT('Нагрузочный читатель ', LPAD(i, 3, '0')), CONCAT('perf', LPAD(i, 3, '0'), '@example.test'),
       '-', 'reader', IF(i % 5 = 0, 'teacher', 'student'), IF(i % 5 = 0, NULL, 'ИСП-999'), NOW()
FROM n;

INSERT INTO copies (id, book_id, inventory_number, status)
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 900)
SELECT 3000 + i, 1 + (i % 10), CONCAT('PRF-', LPAD(i, 4, '0')), 'issued' FROM n;

INSERT INTO loans (id, copy_id, user_id, librarian_id, issued_at, due_at, returned_at, fine)
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 900)
SELECT 5000 + i, 3000 + i, 2000 + CEIL(i / 3), 2,
       @D - INTERVAL 40 DAY,
       CASE i % 3 WHEN 1 THEN @D - INTERVAL (5 + i % 20) DAY WHEN 2 THEN @D - INTERVAL 30 DAY ELSE @D + INTERVAL 3 DAY END,
       NULL, 0
FROM n;
