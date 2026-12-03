<?php

class ReportService
{
    /**
     * Список должников: читатели с просроченными книгами и суммой штрафа.
     */
    public static function debtors()
    {
        // Один запрос вместо запроса выдач на каждого читателя и двух запросов на каждую просроченную книгу.
        // Порядок как раньше: читатели по ФИО, книги читателя — по порядку выдач.
        $today = date('Y-m-d');
        $rows = Database::fetchAll(
            "SELECT u.*, l.due_at AS loan_due_at, c.inventory_number AS loan_inventory_number, b.title AS loan_title
             FROM users u
             JOIN loans l ON l.user_id = u.id AND l.returned_at IS NULL AND l.due_at < ?
             JOIN copies c ON c.id = l.copy_id
             JOIN books b ON b.id = c.book_id
             WHERE u.role = 'reader'
             ORDER BY u.full_name, u.id, l.id",
            [$today]
        );
        $result = [];
        $current = null;
        foreach ($rows as $row) {
            if ($current === null || $result[$current]['user']['id'] != $row['id']) {
                $user = $row;
                unset($user['loan_due_at'], $user['loan_inventory_number'], $user['loan_title']);
                $result[] = ['user' => $user, 'books' => [], 'total_fine' => 0];
                $current = count($result) - 1;
            }
            $daysLate = floor((strtotime($today) - strtotime($row['loan_due_at'])) / 86400);
            $fine = 0;
            if ($row['category'] == 'student') {
                $fine = $daysLate * FINE_PER_DAY;
            }
            $result[$current]['total_fine'] += $fine;
            $result[$current]['books'][] = [
                'title' => $row['loan_title'],
                'inventory_number' => $row['loan_inventory_number'],
                'due_at' => $row['loan_due_at'],
                'days_late' => $daysLate,
                'fine' => $fine,
            ];
        }
        return $result;
    }

    /**
     * Выгрузка должников в CSV (открывается в Excel).
     */
    public static function debtorsCsv()
    {
        $rows = self::debtors();
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ФИО', 'Email', 'Группа', 'Книга', 'Инв. номер', 'Срок', 'Дней просрочки', 'Штраф'], ';');
        foreach ($rows as $row) {
            foreach ($row['books'] as $book) {
                fputcsv($out, [
                    $row['user']['full_name'],
                    $row['user']['email'],
                    $row['user']['group_name'],
                    $book['title'],
                    $book['inventory_number'],
                    format_date($book['due_at']),
                    $book['days_late'],
                    $book['fine'],
                ], ';');
            }
        }
        rewind($out);
        return stream_get_contents($out);
    }

    public static function stats()
    {
        return [
            'books' => Database::fetchOne('SELECT COUNT(*) AS cnt FROM books')['cnt'],
            'copies' => Database::fetchOne('SELECT COUNT(*) AS cnt FROM copies')['cnt'],
            'readers' => Database::fetchOne("SELECT COUNT(*) AS cnt FROM users WHERE role = 'reader'")['cnt'],
            'active_loans' => Database::fetchOne('SELECT COUNT(*) AS cnt FROM loans WHERE returned_at IS NULL')['cnt'],
        ];
    }
}
