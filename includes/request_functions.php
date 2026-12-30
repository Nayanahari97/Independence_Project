<?php
// Functions that read requests from the database. They are used by every page that shows requests:
// the dashboard, My requests, request details, approvals, section leave, budgets and All requests.
// The page must include db.php and functions.php first.

// 45000 becomes "Rs 45,000.00".
function format_rupees($amount)
{
    return 'Rs ' . number_format($amount, 2);
}

// Returns a list of requests (leave and item requests together), newest first.
// $where chooses which ones, for example 'requests.applicant_id = ?', and $values fills its ? marks.
// Never put typed text into $where: put a ? there, and the text in $values.
function get_requests($conn, $where, $values = [])
{
    // LEFT JOIN keeps a request even if the other table has no row for it:
    // a leave request has no item details, and an item request has no leave details.
    $stmt = $conn->prepare(
        "SELECT requests.id, requests.reference_no, requests.status, requests.applicant_id, requests.created_at,
                request_types.code, positions.name AS stage,
                users.full_name, users.department_id, departments.name AS department, sections.name AS section,
                leave_details.casual_days, leave_details.vacation_days, leave_details.other_days,
                leave_details.start_date, leave_details.end_date,
                item_request_details.category_id, item_categories.name AS category,
                (SELECT SUM(quantity * unit_price) FROM item_request_lines
                 WHERE item_request_lines.request_id = requests.id) AS total_cost,
                (SELECT MAX(created_at) FROM decisions
                 WHERE decisions.request_id = requests.id) AS decided_at
         FROM requests
         JOIN request_types ON request_types.id = requests.request_type_id
         JOIN users ON users.id = requests.applicant_id
         LEFT JOIN departments ON departments.id = users.department_id
         LEFT JOIN sections ON sections.id = users.section_id
         LEFT JOIN positions ON positions.id = requests.current_position_id
         LEFT JOIN leave_details ON leave_details.request_id = requests.id
         LEFT JOIN item_request_details ON item_request_details.request_id = requests.id
         LEFT JOIN item_categories ON item_categories.id = item_request_details.category_id
         WHERE $where
         ORDER BY requests.id DESC"
    );
    $stmt->execute($values);

    $requests = [];
    foreach ($stmt->fetchAll() as $row) {
        $request = [
            'id'            => $row['id'],
            'reference'     => $row['reference_no'],
            'type'          => $row['code'] === 'LV' ? 'Leave' : 'Item',
            'applicant_id'  => $row['applicant_id'],
            'applicant'     => $row['full_name'],
            'department_id' => $row['department_id'],
            'department'    => $row['department'] ?? '-',
            'section'       => $row['section'] ?? '-',
            'submitted'     => date('d M Y', strtotime($row['created_at'])),
            'submitted_at'  => $row['created_at'],
            'decided'       => $row['decided_at'] ? date('d M Y, H:i', strtotime($row['decided_at'])) : '-',
            'status'        => $row['status'],
            'stage'         => $row['stage'] ?? '',      // the approver it is waiting for
        ];

        if ($request['type'] === 'Leave') {
            // The leave types that have days, for example "Casual and other".
            $types = [];
            foreach (['casual', 'vacation', 'other'] as $type) {
                if ($row[$type . '_days'] > 0) {
                    $types[] = $type;
                }
            }
            $request['leave_type'] = ucfirst(implode(' and ', $types));
            $request['days'] = $row['casual_days'] + $row['vacation_days'] + $row['other_days'];
            $request['start'] = $row['start_date'];
            $request['end'] = $row['end_date'];
            $request['summary'] = $request['leave_type'] . ' leave, '
                . date('d M', strtotime($row['start_date'])) . ' – ' . date('d M', strtotime($row['end_date']))
                . ' (' . $request['days'] . ' days)';
        } else {
            $request['category_id'] = $row['category_id'];
            $request['category'] = $row['category'];
            $request['total_cost'] = (float) $row['total_cost'];
            $request['summary'] = $row['category'] . ', ' . format_rupees($request['total_cost']);
        }

        $requests[] = $request;
    }

    return $requests;
}

// The requests waiting for this approver's decision.
// An HOD only sees requests from their own department; the Bursar and the Director see all.
function get_waiting_requests($conn, $user)
{
    if ($user['position'] === 'HOD') {
        return get_requests(
            $conn,
            "requests.status = 'Pending' AND positions.name = 'HOD' AND users.department_id = ? AND requests.applicant_id <> ?",
            [$user['department_id'], $user['id']]
        );
    }
    return get_requests(
        $conn,
        "requests.status = 'Pending' AND positions.name = ? AND requests.applicant_id <> ?",
        [$user['position'], $user['id']]
    );
}

// Can this approver open this request? Yes if it is waiting for them, or if they have already decided it.
function can_review_request($conn, $user, $request)
{
    if ($user['role'] !== 'Approver') {
        return false;
    }
    foreach (get_waiting_requests($conn, $user) as $waitingRequest) {
        if ($waitingRequest['id'] == $request['id']) {
            return true;
        }
    }
    $stmt = $conn->prepare('SELECT COUNT(*) FROM decisions WHERE request_id = ? AND approver_id = ?');
    $stmt->execute([$request['id'], $user['id']]);
    return $stmt->fetchColumn() > 0;
}

// Everything about one request, for the details page and the review page, or null if there is none.
function get_request($conn, $reference)
{
    $found = get_requests($conn, 'requests.reference_no = ?', [$reference]);
    if (count($found) === 0) {
        return null;
    }
    $request = $found[0];

    if ($request['type'] === 'Leave') {
        $stmt = $conn->prepare('SELECT * FROM leave_details WHERE request_id = ?');
        $stmt->execute([$request['id']]);
        $leave = $stmt->fetch();

        // The leave applied for, for example "Casual: 2 day(s)".
        $leaveTypes = [];
        foreach (['casual' => 'Casual', 'vacation' => 'Vacation', 'other' => 'Other'] as $key => $label) {
            if ($leave[$key . '_days'] > 0) {
                $leaveTypes[] = $label . ': ' . (float) $leave[$key . '_days'] . ' day(s)';
            }
        }

        // The supporting document opens through document.php, which checks who is asking.
        $document = 'None';
        if ($leave['document_path']) {
            $document = '<a class="ref-link" href="/independenceProject/requests/document.php?ref=' . $request['reference'] . '" target="_blank">View PDF</a>';
        }

        // These values are printed as they are, so typed text goes through e() here.
        $request['details'] = [
            'Leave applied for'   => implode(', ', $leaveTypes),
            'From'                => date('d M Y', strtotime($leave['start_date'])),
            'To'                  => date('d M Y', strtotime($leave['end_date'])),
            'Resuming duties'     => date('d M Y', strtotime($leave['resume_date'])),
            'Reason'              => e($leave['reason']),
            'Supporting document' => $document,
        ];
        // The values that fill the leave form when the request is edited.
        $request['form'] = [
            'casual_days'    => (float) $leave['casual_days'],
            'vacation_days'  => (float) $leave['vacation_days'],
            'other_days'     => (float) $leave['other_days'],
            'start_date'     => $leave['start_date'],
            'end_date'       => $leave['end_date'],
            'resume_date'    => $leave['resume_date'],
            'reason'         => $leave['reason'],
            'acting_officer' => $leave['acting_officer_id'] ?? '',
        ];
        $request['has_document'] = $leave['document_path'] !== null;
    } else {
        $stmt = $conn->prepare('SELECT justification FROM item_request_details WHERE request_id = ?');
        $stmt->execute([$request['id']]);
        $justification = $stmt->fetchColumn();

        $stmt = $conn->prepare(
            'SELECT item_request_lines.item_id, item_request_lines.quantity, item_request_lines.unit_price, items.name
             FROM item_request_lines
             JOIN items ON items.id = item_request_lines.item_id
             WHERE item_request_lines.request_id = ?
             ORDER BY item_request_lines.id'
        );
        $stmt->execute([$request['id']]);

        // One line of text for each item, for example "2 x Office chair at Rs 28,000.00 = Rs 56,000.00".
        $itemTexts = [];
        $lines = [];
        foreach ($stmt->fetchAll() as $line) {
            $itemTexts[] = $line['quantity'] . ' x ' . e($line['name']) . ' at ' . format_rupees($line['unit_price'])
                . ' = ' . format_rupees($line['quantity'] * $line['unit_price']);
            $lines[] = ['item' => $line['item_id'], 'quantity' => $line['quantity']];
        }

        $request['details'] = [
            'Category'      => e($request['category']),
            'Items'         => implode('<br>', $itemTexts),
            'Total cost'    => format_rupees($request['total_cost']),
            'Justification' => e($justification),
        ];
        // The values that fill the item request form when the request is edited.
        $request['form'] = [
            'category'      => $request['category_id'],
            'justification' => $justification,
            'lines'         => $lines,
        ];
    }

    $request['steps'] = get_steps($conn, $request);
    return $request;
}

// The approver positions an item request goes through, in order: HOD, Bursar, Director.
// They come from the route_stages table.
function item_route($conn)
{
    return $conn->query(
        "SELECT positions.id, positions.name
         FROM route_stages
         JOIN positions ON positions.id = route_stages.position_id
         JOIN request_types ON request_types.id = route_stages.request_type_id
         WHERE request_types.code = 'IR'
         ORDER BY route_stages.stage_order"
    )->fetchAll();
}

// What an approver's step is called. The Bursar's step on an item request is a budget check, not an approval.
function step_name($type, $position)
{
    if ($type === 'Item' && $position === 'Bursar') {
        return 'Budget check';
    }
    return $position . ' approval';
}

// The approval history ("Where is my request?"): a list of [step name, person, date or note, state].
// The state is done, current, waiting or rejected.
function get_steps($conn, $request)
{
    $steps = [['Submitted', $request['applicant'], date('d M Y, H:i', strtotime($request['submitted_at'])), 'done']];

    // ---- The decisions already made ----
    $stmt = $conn->prepare(
        'SELECT decisions.decision, decisions.comment, decisions.created_at, users.full_name, positions.name AS position
         FROM decisions
         JOIN users ON users.id = decisions.approver_id
         JOIN positions ON positions.id = decisions.position_id
         WHERE decisions.request_id = ?
         ORDER BY decisions.id'
    );
    $stmt->execute([$request['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $name = step_name($request['type'], $row['position']);
        if ($row['decision'] !== 'Approved') {
            $name .= ': ' . strtolower($row['decision']);
        }
        $when = date('d M Y, H:i', strtotime($row['created_at']));
        if ($row['comment']) {
            $when .= ' – "' . $row['comment'] . '"';
        }
        $steps[] = [$name, $row['full_name'], $when, $row['decision'] === 'Approved' ? 'done' : 'rejected'];
    }

    // ---- What happens next ----
    if ($request['status'] === 'Pending') {
        $steps[] = [
            step_name($request['type'], $request['stage']),
            approver_name($conn, $request['stage'], $request['department_id']),
            'Waiting for decision',
            'current',
        ];

        // An item request still has the approvers after the current one to go through.
        if ($request['type'] === 'Item') {
            $afterCurrent = false;
            foreach (item_route($conn) as $stage) {
                if ($afterCurrent) {
                    $steps[] = [
                        step_name('Item', $stage['name']),
                        approver_name($conn, $stage['name'], $request['department_id']),
                        'Not reached yet',
                        'waiting',
                    ];
                }
                if ($stage['name'] === $request['stage']) {
                    $afterCurrent = true;
                }
            }
        }
    } elseif ($request['status'] === 'Cancelled') {
        $stmt = $conn->prepare('SELECT updated_at FROM requests WHERE id = ?');
        $stmt->execute([$request['id']]);
        $steps[] = ['Cancelled by applicant', $request['applicant'], date('d M Y, H:i', strtotime($stmt->fetchColumn())), 'rejected'];
    }

    return $steps;
}

// The active person who holds an approver position, or false if nobody does.
// Each department has its own HOD, so the applicant's department is needed too.
function get_approver($conn, $position, $departmentId)
{
    $stmt = $conn->prepare(
        "SELECT users.id, users.full_name FROM users
         JOIN positions ON positions.id = users.position_id
         WHERE positions.name = ? AND users.is_active = 1
           AND (positions.name <> 'HOD' OR users.department_id = ?)"
    );
    $stmt->execute([$position, $departmentId ?? 0]);
    return $stmt->fetch();
}

function approver_name($conn, $position, $departmentId)
{
    $approver = get_approver($conn, $position, $departmentId);
    return $approver ? $approver['full_name'] : 'Not assigned yet';
}

// The text shown in a request's status tag, for example "Pending – HOD".
function status_text($request)
{
    if ($request['stage'] === '') {
        return $request['status'];
    }
    if ($request['type'] === 'Item' && $request['stage'] === 'Bursar') {
        return $request['status'] . ' – Budget check';
    }
    return $request['status'] . ' – ' . $request['stage'];
}

// The applicant can edit a request that was returned to them, or one that nobody has approved yet.
// An item request the HOD has already approved cannot be edited, because the HOD approved those exact items.
function can_edit_request($request)
{
    if ($request['status'] === 'Returned') {
        return true;
    }
    return $request['status'] === 'Pending' && ($request['type'] === 'Leave' || $request['stage'] === 'HOD');
}

// How much of one category's budget is used in a year:
//   approved = item requests that got the Director's final approval
//   reserved = requests that passed the Bursar's budget check and are waiting for the Director
// Requests still with the HOD or the Bursar, and rejected, returned or cancelled ones, are not counted.
function budget_use($conn, $categoryId, $year)
{
    $stmt = $conn->prepare(
        "SELECT requests.status, SUM(item_request_lines.quantity * item_request_lines.unit_price) AS cost
         FROM requests
         JOIN item_request_details ON item_request_details.request_id = requests.id
         JOIN item_request_lines ON item_request_lines.request_id = requests.id
         LEFT JOIN positions ON positions.id = requests.current_position_id
         WHERE item_request_details.category_id = ? AND YEAR(requests.created_at) = ?
           AND (requests.status = 'Approved' OR (requests.status = 'Pending' AND positions.name = 'Director'))
         GROUP BY requests.status"
    );
    $stmt->execute([$categoryId, $year]);

    $use = ['approved' => 0, 'reserved' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $use[$row['status'] === 'Approved' ? 'approved' : 'reserved'] = (float) $row['cost'];
    }
    return $use;
}

// The Bursar's budget check of one item request, against its category's budget for the year it was submitted.
// 'allocated' is null if no budget has been set, and 'enough' says whether the request can be paid for.
function check_budget($conn, $request)
{
    $year = date('Y', strtotime($request['submitted_at']));

    $stmt = $conn->prepare('SELECT amount FROM budgets WHERE category_id = ? AND year = ?');
    $stmt->execute([$request['category_id'], $year]);
    $amount = $stmt->fetchColumn();

    $use = budget_use($conn, $request['category_id'], $year);
    $remaining = (float) $amount - $use['approved'] - $use['reserved'];

    return [
        'category'  => $request['category'],
        'year'      => $year,
        'allocated' => $amount === false ? null : (float) $amount,
        'approved'  => $use['approved'],
        'reserved'  => $use['reserved'],
        'remaining' => $remaining,
        'cost'      => $request['total_cost'],
        'enough'    => $amount !== false && $request['total_cost'] <= $remaining,
    ];
}

// Saves a notification for one user. $kind is the colour of its dot: waiting, approved, returned or rejected.
function notify($conn, $userId, $requestId, $kind, $message)
{
    $stmt = $conn->prepare('INSERT INTO notifications (user_id, request_id, kind, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $requestId, $kind, $message]);
}

// Tells the approver that a request is waiting for them (if someone holds that position).
function notify_approver($conn, $position, $departmentId, $requestId, $message)
{
    $approver = get_approver($conn, $position, $departmentId);
    if ($approver) {
        notify($conn, $approver['id'], $requestId, 'waiting', $message);
    }
}

// This user's notifications, newest first. Clicking one opens open_notification.php,
// which marks it as read and then goes to the request.
function get_notifications($conn, $userId)
{
    $stmt = $conn->prepare(
        'SELECT notifications.id, notifications.kind, notifications.message, notifications.is_read,
                notifications.created_at, requests.reference_no
         FROM notifications
         JOIN requests ON requests.id = notifications.request_id
         WHERE notifications.user_id = ?
         ORDER BY notifications.id DESC'
    );
    $stmt->execute([$userId]);

    $notifications = [];
    foreach ($stmt->fetchAll() as $row) {
        $notifications[] = [
            'reference' => $row['reference_no'],
            'message'   => $row['message'],
            'when'      => date('d M Y, H:i', strtotime($row['created_at'])),
            'unread'    => $row['is_read'] == 0,
            'kind'      => $row['kind'],
            'link'      => '/independenceProject/open_notification.php?id=' . $row['id'],
        ];
    }
    return $notifications;
}

// ================= Leave rules, used by the leave form, save_leave.php and update_leave.php =================

// Is this text a real date? "abc" and 2027-02-31 are not.
function is_real_date($text)
{
    return date('Y-m-d', strtotime($text)) === $text;
}

// How many days the dates cover, counting both the first and the last day. 10 to 12 January is 3 days.
// Dates that are not real cover 0 days, so the request is refused.
function covered_days($startDate, $endDate)
{
    if (!is_real_date($startDate) || !is_real_date($endDate)) {
        return 0;
    }

    // strtotime() gives the date in seconds. One day is 86400 seconds.
    return (int) round((strtotime($endDate) - strtotime($startDate)) / 86400) + 1;
}

// The reference of this user's pending or approved leave that shares a date with these dates, or false if there is none.
// Two periods share a date if each one starts before (or on the day) the other one ends.
// $exceptId leaves out the request being edited (0 = none).
function find_same_dates($conn, $userId, $startDate, $endDate, $exceptId = 0)
{
    $stmt = $conn->prepare(
        "SELECT requests.reference_no
         FROM requests
         JOIN leave_details ON leave_details.request_id = requests.id
         WHERE requests.applicant_id = ?
           AND requests.status IN ('Pending', 'Approved')
           AND leave_details.start_date <= ? AND leave_details.end_date >= ?
           AND requests.id <> ?
         LIMIT 1"
    );
    $stmt->execute([$userId, $endDate, $startDate, $exceptId]);
    return $stmt->fetchColumn();
}

// This user's leave balance in one year: the days used and the days left of each type.
// Pending and approved leave counts, in the year the leave starts. Rejected, returned and cancelled leave does not.
// $exceptId leaves out the request being edited (0 = none).
function leave_balance($conn, $userId, $year, $exceptId = 0)
{
    $stmt = $conn->prepare(
        "SELECT SUM(leave_details.casual_days) AS casual, SUM(leave_details.vacation_days) AS vacation,
                SUM(leave_details.other_days) AS other
         FROM requests
         JOIN leave_details ON leave_details.request_id = requests.id
         WHERE requests.applicant_id = ?
           AND requests.status IN ('Pending', 'Approved')
           AND YEAR(leave_details.start_date) = ?
           AND requests.id <> ?"
    );
    $stmt->execute([$userId, $year, $exceptId]);
    $sums = $stmt->fetch();

    $balance = ['used' => [], 'left' => []];
    foreach (leave_limits() as $type => $limit) {
        $balance['used'][$type] = (float) $sums[$type];   // no leave yet gives 0
        $balance['left'][$type] = $limit - $balance['used'][$type];
    }
    return $balance;
}
