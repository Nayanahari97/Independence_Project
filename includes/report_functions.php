<?php
// Functions for the Administrator's reports. They only read the database, they never change it.
// Used by admin/reports.php (shows a report) and admin/download_report.php (the same report as a CSV file).
// The page must include db.php, functions.php and request_functions.php first.
//
// Every report function gives back the same three things, so one page can show any of them:
//   cards  = the numbers in the boxes at the top
//   chart  = the bar chart (or null)
//   tables = the tables. 'columns' is [heading => kind], and the kind (text, number, money, percent)
//            says how the values under that heading are shown.

// The reports, in the order of the tabs. The key is used in the address: reports.php?report=leave
function report_names()
{
    return [
        'summary'  => 'Request summary',
        'time'     => 'Approval time',
        'leave'    => 'Leave',
        'spending' => 'Item spending',
    ];
}

const NO_DEPARTMENT = 'No department (Bursar)';   // the Bursar does not belong to a department

// ---------------------------------------------------------------------
// The filters
// ---------------------------------------------------------------------

// Reads the chosen report and filters from the address, and replaces anything wrong with a safe value.
function read_report_filters($conn)
{
    // is_string() is needed because an address such as ?from[]=x sends a list instead of text.
    $get = [];
    foreach (['report', 'from', 'to', 'department', 'year'] as $name) {
        $get[$name] = is_string($_GET[$name] ?? null) ? $_GET[$name] : '';
    }

    $filters = [
        'report'          => isset(report_names()[$get['report']]) ? $get['report'] : 'summary',
        'from'            => date('Y') . '-01-01',
        'to'              => date('Y') . '-12-31',
        'department'      => '',                 // '' = all, 'none' = no department, or a department id
        'department_name' => 'All departments',
        'year'            => (int) date('Y'),
        'years'           => [],
        'departments'     => $conn->query('SELECT id, name FROM departments ORDER BY name')->fetchAll(),
        'error'           => '',
    ];

    // ---- The dates (this whole year if none were chosen) ----
    $from = $get['from'] === '' ? $filters['from'] : $get['from'];
    $to = $get['to'] === '' ? $filters['to'] : $get['to'];
    if (!is_real_date($from) || !is_real_date($to)) {
        $filters['error'] = 'Choose two correct dates. This year is shown instead.';
    } elseif ($from > $to) {
        $filters['error'] = 'The "From" date must not be after the "To" date. This year is shown instead.';
    } elseif ($to > date('Y-m-d', strtotime($from . ' +3 years'))) {
        $filters['error'] = 'Choose a period of 3 years or less. This year is shown instead.';
    } else {
        $filters['from'] = $from;
        $filters['to'] = $to;
    }

    // ---- The department ----
    if ($get['department'] === 'none') {
        $filters['department'] = 'none';
        $filters['department_name'] = NO_DEPARTMENT;
    }
    foreach ($filters['departments'] as $department) {
        if ((string) $department['id'] === $get['department']) {
            $filters['department'] = $department['id'];
            $filters['department_name'] = $department['name'];
        }
    }

    // ---- The year (only the spending report uses it): this year, and every year that has a budget ----
    $years = $conn->query('SELECT DISTINCT year FROM budgets')->fetchAll(PDO::FETCH_COLUMN);
    $years[] = (int) date('Y');
    $filters['years'] = array_unique($years);
    rsort($filters['years']);
    if (in_array((int) $get['year'], $filters['years'])) {
        $filters['year'] = (int) $get['year'];
    }

    return $filters;
}

// Adds the department filter to a WHERE. Returns the new WHERE and its values.
function add_department_filter($where, $values, $filters)
{
    if ($filters['department'] === 'none') {
        $where .= ' AND users.department_id IS NULL';
    } elseif ($filters['department'] !== '') {
        $where .= ' AND users.department_id = ?';
        $values[] = $filters['department'];
    }
    return [$where, $values];
}

// The requests submitted between the two dates.
function get_submitted_requests($conn, $filters)
{
    [$where, $values] = add_department_filter(
        'DATE(requests.created_at) BETWEEN ? AND ?',
        [$filters['from'], $filters['to']],
        $filters
    );
    return get_requests($conn, $where, $values);
}

// The department rows a report shows: all of them, or only the chosen one.
function report_departments($filters)
{
    if ($filters['department'] !== '') {
        return [$filters['department_name']];
    }
    $names = array_column($filters['departments'], 'name');
    $names[] = NO_DEPARTMENT;
    return $names;
}

// get_requests() writes '-' when there is no department.
function department_label($request)
{
    return $request['department_id'] === null ? NO_DEPARTMENT : $request['department'];
}

// Runs the chosen report.
function get_report($conn, $filters)
{
    if ($filters['report'] === 'time') {
        return time_report($conn, $filters);
    }
    if ($filters['report'] === 'leave') {
        return leave_report($conn, $filters);
    }
    if ($filters['report'] === 'spending') {
        return spending_report($conn, $filters);
    }
    return summary_report($conn, $filters);
}

// ---------------------------------------------------------------------
// Report 1: how many requests were made, and what happened to them
// ---------------------------------------------------------------------
function summary_report($conn, $filters)
{
    $requests = get_submitted_requests($conn, $filters);
    $statuses = ['Pending', 'Approved', 'Rejected', 'Returned', 'Cancelled'];

    // Start every count at 0, so a department with no requests is still shown.
    $counts = [];
    foreach (report_departments($filters) as $department) {
        $counts[$department] = array_fill_keys($statuses, 0);
    }
    $totals = array_fill_keys($statuses, 0);

    // Every month between the two dates, for example '2026-01' => ['Leave' => 0, 'Item' => 0].
    $months = [];
    $month = date('Y-m-01', strtotime($filters['from']));
    while ($month <= $filters['to']) {
        $months[date('Y-m', strtotime($month))] = ['Leave' => 0, 'Item' => 0];
        $month = date('Y-m-01', strtotime($month . ' +1 month'));
    }

    // Go through the requests once and add 1 in each right place.
    foreach ($requests as $request) {
        $counts[department_label($request)][$request['status']]++;
        $totals[$request['status']]++;
        $months[date('Y-m', strtotime($request['submitted_at']))][$request['type']]++;
    }

    $rows = [];
    foreach ($counts as $department => $count) {
        $rows[] = array_merge([$department], array_values($count), [array_sum($count)]);
    }

    $monthRows = [];
    foreach ($months as $month => $count) {
        $monthRows[] = [date('M Y', strtotime($month . '-01')), $count['Leave'], $count['Item']];
    }

    return [
        'cards' => [
            ['All requests', count($requests), 'blue'],
            ['Pending', $totals['Pending'], 'blue'],
            ['Approved', $totals['Approved'], 'green'],
            ['Rejected', $totals['Rejected'], 'red'],
        ],
        'chart' => ['title' => 'Requests submitted each month', 'kind' => 'months', 'rows' => $monthRows],
        'tables' => [[
            'title'   => 'Requests by department',
            'columns' => ['Department' => 'text', 'Pending' => 'number', 'Approved' => 'number', 'Rejected' => 'number',
                          'Returned' => 'number', 'Cancelled' => 'number', 'Total' => 'number'],
            'rows'    => $rows,
            'total'   => array_merge(['Total'], array_values($totals), [count($requests)]),
        ]],
        'note' => 'Counts the requests submitted between the two dates, with the status they have now.',
    ];
}

// ---------------------------------------------------------------------
// Report 2: how long approvals take, and what is waiting now
// ---------------------------------------------------------------------

// The number of days between two times, for example 1.5.
function days_between($start, $end)
{
    return (strtotime($end) - strtotime($start)) / 86400;   // 86400 = the seconds in one day
}

// The average of a list of numbers, or null if the list is empty (dividing by 0 is an error).
function average($numbers)
{
    return count($numbers) === 0 ? null : array_sum($numbers) / count($numbers);
}

// Every decision, and every time an applicant changed a request, oldest first: $history[request id] is a list.
function get_request_history($conn)
{
    $rows = $conn->query(
        "SELECT decisions.request_id, decisions.created_at, decisions.decision AS event, positions.name AS position
         FROM decisions
         JOIN positions ON positions.id = decisions.position_id
         UNION ALL
         SELECT request_id, created_at, 'Updated', NULL
         FROM audit_log
         WHERE action IN ('LEAVE_UPDATED', 'ITEM_REQUEST_UPDATED') AND request_id IS NOT NULL
         ORDER BY created_at"
    )->fetchAll();

    $history = [];
    foreach ($rows as $row) {
        $history[$row['request_id']][] = $row;
    }
    return $history;
}

// Follows one request through its history. Returns:
//   'waits' = a list of [position, days that approver took]
//   'since' = when it reached the approver it is with now
// While a returned request is back with the applicant, nobody's time is counted.
function follow_request($request, $events)
{
    $since = $request['submitted_at'];
    $waits = [];

    foreach ($events as $event) {
        if ($event['event'] === 'Updated') {
            if ($since === null) {                  // it was returned, and is now sent again
                $since = $event['created_at'];
            }
            continue;
        }
        if ($since !== null) {
            $waits[] = [$event['position'], days_between($since, $event['created_at'])];
        }
        // Approved: the next approver's time starts now. Returned: wait for the applicant.
        $since = $event['event'] === 'Approved' ? $event['created_at'] : null;
    }

    return ['waits' => $waits, 'since' => $since ?? $request['submitted_at']];
}

function time_report($conn, $filters)
{
    $history = get_request_history($conn);

    // ---- The finished requests: days from submitting to the final decision ----
    $totalDays = ['Leave' => [], 'Item' => []];
    $approverDays = [];
    foreach (item_route($conn) as $stage) {
        $approverDays[$stage['name']] = [];         // HOD, Bursar, Director
    }

    foreach (get_submitted_requests($conn, $filters) as $request) {
        $events = $history[$request['id']] ?? [];

        if ($request['type'] === 'Item') {
            foreach (follow_request($request, $events)['waits'] as [$position, $days]) {
                $approverDays[$position][] = $days;
            }
        }

        if ($request['status'] === 'Approved' || $request['status'] === 'Rejected') {
            $decisions = array_filter($events, fn($event) => $event['event'] !== 'Updated');
            if ($decisions !== []) {
                $totalDays[$request['type']][] = days_between($request['submitted_at'], end($decisions)['created_at']);
            }
        }
    }

    // ---- The requests waiting now (whenever they were submitted) ----
    [$where, $values] = add_department_filter("requests.status = 'Pending'", [], $filters);
    $waiting = [];
    $waitingLong = 0;
    foreach (get_requests($conn, $where, $values) as $request) {
        $since = follow_request($request, $history[$request['id']] ?? [])['since'];
        $days = (int) floor(days_between($since, date('Y-m-d H:i:s')));   // whole days
        if ($days > 7) {
            $waitingLong++;
        }
        $waiting[] = [
            $request['reference'],
            $request['type'],
            $request['applicant'],
            $request['stage'],
            date('d M Y', strtotime($since)),
            $days,
        ];
    }
    // Longest first: column 5 is the number of days.
    usort($waiting, fn($a, $b) => $b[5] <=> $a[5]);

    // ---- The table and chart of each approver's average ----
    $approverRows = [];
    $chartRows = [];
    foreach ($approverDays as $position => $days) {
        $average = average($days);
        $approverRows[] = [$position, count($days), $average === null ? null : round($average, 1)];
        $chartRows[] = [$position, $average === null ? 0 : round($average, 1)];
    }

    $leaveAverage = average($totalDays['Leave']);
    $itemAverage = average($totalDays['Item']);

    return [
        'cards' => [
            ['Leave: average time', $leaveAverage === null ? '-' : number_format($leaveAverage, 1) . ' days', 'blue'],
            ['Item: average time', $itemAverage === null ? '-' : number_format($itemAverage, 1) . ' days', 'blue'],
            ['Waiting now', count($waiting), 'blue'],
            ['Waiting over 7 days', $waitingLong, 'red'],
        ],
        'chart' => ['title' => 'Item requests: average days with each approver', 'kind' => 'bars', 'rows' => $chartRows],
        'tables' => [
            [
                'title'   => 'Item requests: time with each approver',
                'columns' => ['Approver' => 'text', 'Decisions made' => 'number', 'Average days' => 'number'],
                'rows'    => $approverRows,
            ],
            [
                'title'   => 'Waiting now, longest first',
                'columns' => ['Reference' => 'text', 'Type' => 'text', 'Applicant' => 'text', 'Waiting for' => 'text',
                              'Waiting since' => 'text', 'Days waiting' => 'number'],
                'rows'    => $waiting,
            ],
        ],
        'note' => 'Averages use the requests submitted between the two dates. The average time is from submitting to the final '
            . 'decision, and includes any time the applicant took to correct a returned request. '
            . '"Waiting now" shows every pending request, whatever its date.',
    ];
}

// ---------------------------------------------------------------------
// Report 3: approved leave
// ---------------------------------------------------------------------
function leave_report($conn, $filters)
{
    [$where, $values] = add_department_filter(
        "requests.status = 'Approved' AND leave_details.start_date BETWEEN ? AND ?",
        [$filters['from'], $filters['to']],
        $filters
    );
    // The reason and the PDF are private, so this report does not read them.
    $stmt = $conn->prepare(
        "SELECT users.full_name, departments.name AS department,
                SUM(leave_details.casual_days) AS casual, SUM(leave_details.vacation_days) AS vacation,
                SUM(leave_details.other_days) AS other
         FROM requests
         JOIN leave_details ON leave_details.request_id = requests.id
         JOIN users ON users.id = requests.applicant_id
         LEFT JOIN departments ON departments.id = users.department_id
         WHERE $where
         GROUP BY users.id, users.full_name, departments.name
         ORDER BY departments.name IS NULL, departments.name, users.full_name"
    );
    $stmt->execute($values);

    $rows = [];
    $totals = ['casual' => 0, 'vacation' => 0, 'other' => 0];
    $departmentDays = array_fill_keys(report_departments($filters), 0);

    foreach ($stmt->fetchAll() as $row) {
        $department = $row['department'] ?? NO_DEPARTMENT;
        $days = $row['casual'] + $row['vacation'] + $row['other'];
        $rows[] = [$row['full_name'], $department, (float) $row['casual'], (float) $row['vacation'], (float) $row['other'], $days];
        $departmentDays[$department] += $days;
        foreach ($totals as $type => $total) {
            $totals[$type] = $total + $row[$type];
        }
    }

    $chartRows = [];
    foreach ($departmentDays as $department => $days) {
        $chartRows[] = [$department, $days];
    }

    // The limits are for one calendar year, so the headings show them only when the dates are in the same year.
    $sameYear = substr($filters['from'], 0, 4) === substr($filters['to'], 0, 4);
    $columns = ['Name' => 'text', 'Department' => 'text'];
    foreach (leave_limits() as $type => $limit) {
        $columns[ucfirst($type) . ($sameYear ? " (of $limit)" : '')] = 'number';
    }
    $columns['Total days'] = 'number';

    return [
        'cards' => [
            ['Total days approved', show_value(array_sum($totals), 'number'), 'green'],
            ['Casual', show_value($totals['casual'], 'number'), 'blue'],
            ['Vacation', show_value($totals['vacation'], 'number'), 'blue'],
            ['Other', show_value($totals['other'], 'number'), 'blue'],
        ],
        'chart' => ['title' => 'Approved leave days by department', 'kind' => 'bars', 'rows' => $chartRows],
        'tables' => [[
            'title'   => 'Approved leave for each person',
            'columns' => $columns,
            'rows'    => $rows,
            'total'   => ['Total', '', $totals['casual'], $totals['vacation'], $totals['other'], array_sum($totals)],
        ]],
        'note' => 'Counts approved leave that starts between the two dates. People with no approved leave are not listed.',
    ];
}

// ---------------------------------------------------------------------
// Report 4: item spending against the yearly budgets
// ---------------------------------------------------------------------
function spending_report($conn, $filters)
{
    $year = $filters['year'];

    // This year's budgets: $budgets[category id] is the amount.
    $stmt = $conn->prepare('SELECT category_id, amount FROM budgets WHERE year = ?');
    $stmt->execute([$year]);
    $budgets = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // One row for each category. budget_use() is the same function the Bursar's page uses, so the numbers agree.
    $rows = [];
    $totals = ['allocated' => 0, 'approved' => 0, 'reserved' => 0];
    foreach ($conn->query('SELECT id, name FROM item_categories ORDER BY name')->fetchAll() as $category) {
        $allocated = (float) ($budgets[$category['id']] ?? 0);   // 0 if no budget has been set
        $use = budget_use($conn, $category['id'], $year);
        $used = $use['approved'] + $use['reserved'];
        $rows[] = [
            $category['name'],
            $allocated,
            $use['approved'],
            $use['reserved'],
            $allocated - $used,
            $allocated > 0 ? round($used / $allocated * 100) : null,
        ];
        $totals['allocated'] += $allocated;
        $totals['approved'] += $use['approved'];
        $totals['reserved'] += $use['reserved'];
    }
    $remaining = $totals['allocated'] - $totals['approved'] - $totals['reserved'];

    // The ten items in the most approved requests.
    $stmt = $conn->prepare(
        "SELECT items.name, item_categories.name AS category, COUNT(DISTINCT requests.id) AS request_count,
                SUM(item_request_lines.quantity) AS quantity,
                SUM(item_request_lines.quantity * item_request_lines.unit_price) AS cost
         FROM requests
         JOIN item_request_lines ON item_request_lines.request_id = requests.id
         JOIN items ON items.id = item_request_lines.item_id
         JOIN item_categories ON item_categories.id = items.category_id
         WHERE requests.status = 'Approved' AND YEAR(requests.created_at) = ?
         GROUP BY items.id, items.name, item_categories.name
         ORDER BY request_count DESC, quantity DESC, items.name
         LIMIT 10"
    );
    $stmt->execute([$year]);
    $itemRows = [];
    foreach ($stmt->fetchAll() as $row) {
        $itemRows[] = [$row['name'], $row['category'], (int) $row['request_count'], (int) $row['quantity'], (float) $row['cost']];
    }

    return [
        'cards' => [
            ['Allocated', format_rupees($totals['allocated']), 'blue'],
            ['Approved', format_rupees($totals['approved']), 'green'],
            ['Reserved', format_rupees($totals['reserved']), 'blue'],
            ['Remaining', format_rupees($remaining), $remaining < 0 ? 'red' : 'blue'],
        ],
        'chart' => null,   // the "Used" column of the table has the bars
        'tables' => [
            [
                'title'   => 'Budget by category (Rs)',
                'columns' => ['Category' => 'text', 'Allocated' => 'money', 'Approved' => 'money', 'Reserved' => 'money',
                              'Remaining' => 'money', 'Used' => 'percent'],
                'rows'    => $rows,
                'total'   => ['Total', $totals['allocated'], $totals['approved'], $totals['reserved'], $remaining, null],
            ],
            [
                'title'   => 'Most requested items (approved requests)',
                'columns' => ['Item' => 'text', 'Category' => 'text', 'Requests' => 'number', 'Quantity' => 'number', 'Cost (Rs)' => 'money'],
                'rows'    => $itemRows,
            ],
        ],
        'note' => 'Approved: item requests given final approval. Reserved: requests that passed the budget check and are waiting for '
            . 'the Director. Remaining = Allocated − Approved − Reserved.',
    ];
}

// ---------------------------------------------------------------------
// Showing the values
// ---------------------------------------------------------------------

// The text shown for one value: 28000 as money is "28,000.00", and 9.5 as a number is "9.5".
function show_value($value, $kind)
{
    if ($value === null) {
        return '-';
    }
    if ($kind === 'money') {
        return number_format($value, 2);
    }
    if ($kind === 'number') {
        return number_format($value, floor($value) == $value ? 0 : 1);   // no ".0" on whole numbers
    }
    if ($kind === 'percent') {
        return $value . '%';
    }
    return $value;
}

// The line under the heading that says what the report covers.
function report_period($filters)
{
    if ($filters['report'] === 'spending') {
        return 'Year ' . $filters['year'];
    }
    return date('d M Y', strtotime($filters['from'])) . ' to ' . date('d M Y', strtotime($filters['to']))
        . ', ' . $filters['department_name'];
}
