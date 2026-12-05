# М13. Проверка пароля регистрации в двух браузерах

Версия приложения — [bfd7350816981d4d0b98e215ff84571071ac9d5c](https://github.com/Vova-star5/kait-library/commit/bfd7350816981d4d0b98e215ff84571071ac9d5c). Дата — 05.12.2026. Среда — Chromium 151.0.7922.34 (Blink), Firefox 153.0 (Gecko), PHP 8.4.28. Поле связано с [реестром вводов М02](../m02/input-points.md) и [матрицей М06](../m06/compat-matrix.md).

В шаблоне `templates/register.php:13` стоят `required minlength="6"`. В ветке регистрации `public/index.php:44` вызываются `required('password')->minLength('password', 6)` из `src/Validator.php`. Браузерные проверки выполнялись с настоящим шаблоном проекта на отдельном PHP HTTP-стенде. Обработчик стенда выполняет ту же цепочку проверок через исходный класс Validator и возвращает 422 или 200. Интеграция с MySQL, создание пользователя и перенаправление приложения в этот прогон не входили.

| ID | Значение | Chromium | Firefox |
|---|---|---|---|
| V01 | Пусто | Фокус на пароле, нативная подсказка, valueMissing, POST 0 | Фокус на пароле, нативная подсказка, valueMissing, POST 0 |
| V02 | 5 латинских символов | Фокус на пароле, нативная подсказка, tooShort, POST 0 | Фокус на пароле, нативная подсказка, tooShort, POST 0 |
| V03 | 6 латинских символов | POST 1, ответ стенда 200, valid=true | POST 1, ответ стенда 200, valid=true |
| V04 | 7 латинских символов | POST 1, ответ стенда 200, valid=true | POST 1, ответ стенда 200, valid=true |

Порядок: открыть форму в каждом браузере, заполнить ФИО и учебный email, ввести пароль клавиатурой, нажать обычную кнопку регистрации и считать POST. Проверить состояние поля и фокус при отказе. При отправке проверить статус и ответ. Для отдельного серверного контроля отправить POST на стенд напрямую, обойдя ограничения браузера.

## Вывод браузерного прогона

```text
Chromium 151.0.7922.34
V01 PASS POST=0 focus=password native-message=yes valueMissing=true tooShort=false
V02 PASS POST=0 focus=password native-message=yes valueMissing=false tooShort=true
V03 PASS POST=1 HTTP=200 valid=true
V04 PASS POST=1 HTTP=200 valid=true
Firefox 153.0
V01 PASS POST=0 focus=password native-message=yes valueMissing=true tooShort=false
V02 PASS POST=0 focus=password native-message=yes valueMissing=false tooShort=true
V03 PASS POST=1 HTTP=200 valid=true
V04 PASS POST=1 HTTP=200 valid=true
```

## Контроль сервера прямым POST

```text
length=0 HTTP=422 {"valid":false,"errors":{"password":"Минимальная длина — 6 символов"}}
length=5 HTTP=422 {"valid":false,"errors":{"password":"Минимальная длина — 6 символов"}}
length=6 HTTP=200 {"valid":true,"errors":[]}
length=7 HTTP=200 {"valid":true,"errors":[]}
```
