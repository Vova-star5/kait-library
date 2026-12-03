# М10 Проверка защиты: публичные сообщения об ошибках

Стенд: отдельная копия проекта (git worktree) на порту 8091 со своим **вымышленным** учебным `.env`:
`DB_NAME=kait_library_demo`, `DB_USER=demo_user`, `DB_PASS=demo-not-a-real-password` — такого пользователя в MySQL нет, поэтому подключение к БД гарантированно падает. Рабочий `.env` проекта не менялся и в Git не попадает: `git check-ignore -v -- .env` → `.gitignore:1:.env .env`, `git ls-files -- .env` — пусто. Ниже пути к файлам стенда заменены на `<стенд>`.

| ID | Случай | До (SHA `50b595a`) | После (коммит `security(m10): …`) |
|---|---|---|---|
| S1 | `GET api.php?action=books.search`, БД недоступна, `APP_DEBUG=false` | `500 {"ok":false,"error":"SQLSTATE[HY000] [1045] Access denied for user 'demo_user'@'localhost' (using password: YES)"}` — видны имя пользователя БД, хост и код драйвера | `500 {"ok":false,"error":"Сервис временно недоступен. Попробуйте позже или сообщите администратору библиотеки."}` |
| S2 | `GET index.php`, БД недоступна, `APP_DEBUG` в `.env` не задан | значение по умолчанию `true` → на странице `Fatal error: Uncaught PDOException: SQLSTATE[HY000] [1045] Access denied for user 'demo_user'@'localhost' …` и стек: `#0 <стенд>/src/Database.php(15): PDO->__construct('mysql:host=127....', 'demo_user', …)`, `#3 <стенд>/public/index.php(15): BookRepository::genres()` | по умолчанию `false` → `HTTP 500`, страница «Библиотека КАИТ (учебный стенд) — Сервис временно недоступен. Попробуйте позже или сообщите администратору библиотеки.», без стека и путей |
| S3 | Журнал ошибок PHP (`error_log`) после S1–S2 | — | `api.php action=books.search: PDOException: SQLSTATE[HY000] [1045] Access denied for user 'demo_user'@'localhost' … Stack trace: #0 <стенд>/src/Database.php(15) …` — подробности для администратора остаются в журнале |
| S4 | `GET index.php`, БД недоступна, `APP_DEBUG=true` (разработчик включил явно) | Fatal error со стеком | понятное сообщение + текст исключения (`SQLSTATE[HY000] [1045] …`) для отладки, без стека |
| S5 | Обычная работа, правильный `.env` (порт 8080) | `api.php?action=books.search` → `{"ok":true,"items":[…]}`, `index.php` → HTTP 200 | то же: `{"ok":true,"items":[…]}`, `index.php` → HTTP 200, 2133 байт; регрессия C01–C08 и R1–R3 — см. fix-log.md |

Правило: пользователь видит только понятное сообщение о том, что делать; технические детали (текст драйвера, имена, пути, стек) пишутся в журнал ошибок PHP. Отладочный вывод включается только явной настройкой `APP_DEBUG=true`.
