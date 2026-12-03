<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/BookRepository.php';
require_once __DIR__ . '/LoanService.php';
require_once __DIR__ . '/ReviewRepository.php';
require_once __DIR__ . '/UserRepository.php';
require_once __DIR__ . '/ReportService.php';
require_once __DIR__ . '/ReservationRepository.php';

define('PUBLIC_ERROR_MESSAGE', 'Сервис временно недоступен. Попробуйте позже или сообщите администратору библиотеки.');

// Необработанная ошибка на страницах: подробности — в журнал ошибок PHP, пользователю — понятное сообщение
// без путей, имён пользователей БД и стека вызовов. При APP_DEBUG=true разработчик видит текст исключения.
set_exception_handler(function ($ex) {
    error_log('Необработанная ошибка: ' . $ex);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Ошибка</title></head><body>'
        . '<h1>' . e(APP_NAME) . '</h1><p>' . e(PUBLIC_ERROR_MESSAGE) . '</p>'
        . (APP_DEBUG ? '<pre>' . e($ex->getMessage()) . '</pre>' : '')
        . '</body></html>';
});

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
