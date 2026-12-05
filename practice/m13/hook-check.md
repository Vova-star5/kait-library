# М13. Локальный pre-commit

Проверка выполнена на одноразовом Git-репозитории, Git 2.56.1, PHP CLI 8.4.28. Хук [hooks/pre-commit](hooks/pre-commit) исполняемый, с окончаниями LF. Из корня пробного клона: `git config --local core.hooksPath practice/m13/hooks`.

1. Добавить в индекс PHP-файл с незакрытой скобкой.
2. Исправить только рабочий файл, оставив ошибку в индексе. Сверить `git diff` и `git diff --cached`.
3. Попробовать коммит. Хук читает содержание по `git show :путь`. Коммит отклоняется, HEAD сохраняется.
4. Добавить исправление в индекс. Второй коммит завершается успешно.

Серверная валидация проверяет данные запросов. Хук проверяет синтаксис PHP в индексе до локального коммита. CI М11 независимо проверяет проект на GitHub.

## Вывод стенда

```text
git version 2.56.1
PHP 8.4.28 (cli) (built: Nov 18 2026 10:55:31) (NTS)
practice/m13/hooks
diff --git a/pp03-demo.php b/pp03-demo.php
index 08b1d5a..c6f092a 100644
--- a/pp03-demo.php
+++ b/pp03-demo.php
@@ -1,2 +1,2 @@
 <?php
-function pp03_demo(
+function pp03_demo() {}
diff --git a/pp03-demo.php b/pp03-demo.php
new file mode 100644
index 0000000..08b1d5a
--- /dev/null
+++ b/pp03-demo.php
@@ -0,0 +1,2 @@
+<?php
+function pp03_demo(
pre-commit: checking staged pp03-demo.php

Parse error: Unclosed '(' on line 2 in <временный путь>/staged.php on line 3
Errors parsing <временный путь>/staged.php
pre-commit: rejected staged pp03-demo.php
reject exit=1
HEAD unchanged after rejected commit
pre-commit: checking staged pp03-demo.php
No syntax errors detected in <временный путь>/staged.php
[master b2d8516] test: staged syntax corrected
 1 file changed, 2 insertions(+)
 create mode 100644 pp03-demo.php
accept exit=0
b2d8516 test: staged syntax corrected
```
