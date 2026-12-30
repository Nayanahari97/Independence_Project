<?php
// Downloads the report shown on admin/reports.php as a CSV file, which opens in Excel.
// CSV is plain text: one line for each row, with commas between the values.
session_start();
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/check_login.php';
require '../includes/request_functions.php';
require '../includes/report_functions.php';

// Only the Administrator may download reports.
if ($user['role'] !== 'Administrator') {
    http_response_code(403);
    exit('You do not have permission to view this page.');
}

$filters = read_report_filters($conn);
$report = get_report($conn, $filters);

// Excel runs a cell that starts with = + - or @ as a formula. A ' in front makes typed text stay as text.
// Numbers are not changed, so Excel can still add them up.
function csv_value($value)
{
    if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"])) {
        return "'" . $value;
    }
    return $value;
}

// Tell the browser to save the result as a file instead of showing it.
$period = $filters['report'] === 'spending' ? $filters['year'] : $filters['from'] . '_to_' . $filters['to'];
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filters['report'] . '_report_' . $period . '.csv"');

$file = fopen('php://output', 'w');   // "php://output" sends each line straight to the browser
fwrite($file, "\xEF\xBB\xBF");        // tells Excel that the file is UTF-8, so all letters show correctly

// Writes one line of the file.
function write_line($file, $values)
{
    fputcsv($file, array_map('csv_value', $values), ',', '"', '');
}

write_line($file, [report_names()[$filters['report']] . ' report']);
write_line($file, [report_period($filters)]);

foreach ($report['tables'] as $table) {
    write_line($file, []);
    write_line($file, [$table['title']]);
    write_line($file, array_keys($table['columns']));
    foreach ($table['rows'] as $row) {
        write_line($file, $row);
    }
    if (isset($table['total']) && count($table['rows']) > 0) {
        write_line($file, $table['total']);
    }
}
fclose($file);
