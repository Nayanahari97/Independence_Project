<?php
// UI ONLY: sample requests used by the request, approval, Coordinator and report pages
// until leave and item requests are saved in the database.
// When requests are built, these pages will read the "requests" table instead.
//
// For each request:
//   'stage'  is the approver it is waiting for (empty once it is finished)
//   'start', 'end', 'days' and 'form' are only used for leave requests
//   'steps'  is the approval history: [step name, person, date or note, state]
//            where state is done, current, waiting or rejected

$sampleRequests = [
    [
        'reference'  => 'LV-2026-0015',
        'type'       => 'Leave',
        'applicant'  => 'Kamal Perera',
        'department' => 'Department of Computation and Intelligent Systems',
        'section'    => 'Software Laboratory',
        'summary'    => 'Vacation leave, 17–18 Nov (2 days)',
        'submitted'  => '06 Nov 2026',
        'status'     => 'Approved',
        'stage'      => '',
        'leave_type' => 'Vacation',
        'start'      => '2026-11-17',
        'end'        => '2026-11-18',
        'days'       => 2,
        'details'    => [
            'Leave applied for'      => 'Vacation: 2 days',
            'From'                   => '17 Nov 2026',
            'To'                     => '18 Nov 2026',
            'Resuming duties'        => '19 Nov 2026',
            'Reason'                 => 'Attending a wedding.',
            'Acting officer'         => 'Ruwan Jayawardena',
            'Supporting document'    => 'None',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 0,
            'vacation_days' => 2,
            'other_days'    => 0,
            'resume'        => '2026-11-19',
            'reason'        => 'Attending a wedding.',
            'acting'        => 'Ruwan Jayawardena',
        ],
        'steps' => [
            ['Submitted', 'Kamal Perera', '06 Nov 2026, 09:00', 'done'],
            ['HOD approval', 'Dr. A. Silva', '07 Nov 2026, 10:20', 'done'],
            ['Coordinator informed', 'Mr. S. Bandara', '07 Nov 2026, 10:20', 'done'],
        ],
    ],
    [
        'reference'  => 'LV-2026-0014',
        'type'       => 'Leave',
        'applicant'  => 'Kamal Perera',
        'department' => 'Department of Computation and Intelligent Systems',
        'section'    => 'Software Laboratory',
        'summary'    => 'Casual leave, 23–24 Nov (2 days)',
        'submitted'  => '09 Nov 2026',
        'status'     => 'Pending',
        'stage'      => 'HOD',
        'leave_type' => 'Casual',
        'start'      => '2026-11-23',
        'end'        => '2026-11-24',
        'days'       => 2,
        'details'    => [
            'Leave applied for'      => 'Casual: 2 days',
            'From'                   => '23 Nov 2026',
            'To'                     => '24 Nov 2026',
            'Resuming duties'        => '25 Nov 2026',
            'Reason'                 => 'Family function in Kandy.',
            'Acting officer'         => 'Ruwan Jayawardena',
            'Supporting document'    => 'None',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 2,
            'vacation_days' => 0,
            'other_days'    => 0,
            'resume'        => '2026-11-25',
            'reason'        => 'Family function in Kandy.',
            'acting'        => 'Ruwan Jayawardena',
        ],
        'steps' => [
            ['Submitted', 'Kamal Perera', '09 Nov 2026, 10:15', 'done'],
            ['HOD decision', 'Dr. A. Silva', 'Waiting for decision', 'current'],
            ['Coordinator informed', 'Mr. S. Bandara', 'After the HOD decides', 'waiting'],
        ],
    ],
    [
        'reference'  => 'IR-2026-0007',
        'type'       => 'Item',
        'applicant'  => 'Nimali Dias',
        'department' => 'Department of Information Systems Engineering',
        'section'    => 'Academic Support',
        'summary'    => 'Cleaning and sanitary supplies, Rs 6,100',
        'submitted'  => '02 Nov 2026',
        'status'     => 'Pending',
        'stage'      => 'Director',
        'details'    => [
            'Category'      => 'Cleaning and sanitary supplies',
            'Items'         => '4 x Hand wash (500 ml) at Rs 650.00 = Rs 2,600.00<br>'
                             . '1 x Floor cleaner (5 L) at Rs 2,400.00 = Rs 2,400.00<br>'
                             . '1 x Garbage bags (pack of 50) at Rs 1,100.00 = Rs 1,100.00',
            'Total cost'    => 'Rs 6,100.00',
            'Justification' => 'Monthly cleaning supplies for the Academic Support office.',
        ],
        // The item lines, used to fill the item request form when editing.
        'lines' => [
            ['item' => 'Hand wash (500 ml)', 'quantity' => 4],
            ['item' => 'Floor cleaner (5 L)', 'quantity' => 1],
            ['item' => 'Garbage bags (pack of 50)', 'quantity' => 1],
        ],
        'steps' => [
            ['Submitted', 'Nimali Dias', '02 Nov 2026, 11:30', 'done'],
            ['HOD approval', 'Dr. N. Wijesinghe', '03 Nov 2026, 09:15', 'done'],
            ['Budget check: funds confirmed', 'Ms. R. Jayasinghe (Bursar)', '04 Nov 2026, 13:40', 'done'],
            ['Director approval', 'Prof. D. Fernando', 'Waiting for decision', 'current'],
        ],
    ],
    [
        'reference'  => 'IR-2026-0006',
        'type'       => 'Item',
        'applicant'  => 'Nimali Dias',
        'department' => 'Department of Information Systems Engineering',
        'section'    => 'Academic Support',
        'summary'    => 'IT accessories and spare parts, Rs 44,000',
        'submitted'  => '05 Nov 2026',
        'status'     => 'Pending',
        'stage'      => 'Bursar',
        'details'    => [
            'Category'      => 'IT accessories and spare parts',
            'Items'         => '6 x UPS battery (12V 9Ah) at Rs 6,500.00 = Rs 39,000.00<br>'
                             . '1 x USB keyboard at Rs 3,200.00 = Rs 3,200.00<br>'
                             . '1 x USB mouse at Rs 1,800.00 = Rs 1,800.00',
            'Total cost'    => 'Rs 44,000.00',
            'Justification' => 'The UPS units in the Academic Support office no longer hold a charge, and the front desk keyboard and mouse are broken.',
        ],
        'lines' => [
            ['item' => 'UPS battery (12V 9Ah)', 'quantity' => 6],
            ['item' => 'USB keyboard', 'quantity' => 1],
            ['item' => 'USB mouse', 'quantity' => 1],
        ],
        'steps' => [
            ['Submitted', 'Nimali Dias', '05 Nov 2026, 09:40', 'done'],
            ['HOD approval', 'Dr. N. Wijesinghe', '06 Nov 2026, 14:05', 'done'],
            ['Budget check', 'Ms. R. Jayasinghe (Bursar)', 'Waiting for the budget check', 'current'],
            ['Director approval', 'Prof. D. Fernando', 'After the budget check', 'waiting'],
        ],
    ],
    [
        'reference'  => 'LV-2026-0013',
        'type'       => 'Leave',
        'applicant'  => 'Nimali Dias',
        'department' => 'Department of Information Systems Engineering',
        'section'    => 'Academic Support',
        'summary'    => 'Other leave (medical), 03 Nov (1 day)',
        'submitted'  => '03 Nov 2026',
        'status'     => 'Approved',
        'stage'      => '',
        'leave_type' => 'Other',
        'start'      => '2026-11-03',
        'end'        => '2026-11-03',
        'days'       => 1,
        'details'    => [
            'Leave applied for'      => 'Other: 1 day',
            'From'                   => '03 Nov 2026',
            'To'                     => '03 Nov 2026',
            'Resuming duties'        => '04 Nov 2026',
            'Reason'                 => 'Fever (medical leave).',
            'Acting officer'         => 'None',
            'Supporting document'    => 'medical_certificate.pdf',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 0,
            'vacation_days' => 0,
            'other_days'    => 1,
            'resume'        => '2026-11-04',
            'reason'        => 'Fever (medical leave).',
            'acting'        => 'None',
        ],
        'steps' => [
            ['Submitted', 'Nimali Dias', '03 Nov 2026, 08:05', 'done'],
            ['HOD approval', 'Dr. N. Wijesinghe', '03 Nov 2026, 11:30', 'done'],
            ['Coordinator informed', 'Section Coordinator', '03 Nov 2026, 11:30', 'done'],
        ],
    ],
    [
        // The Bursar has no HOD, so the Bursar's leave goes straight to the Director.
        'reference'  => 'LV-2026-0012',
        'type'       => 'Leave',
        'applicant'  => 'Ms. R. Jayasinghe',
        'department' => '-',
        'section'    => '',
        'summary'    => 'Casual leave, 01–02 Dec (2 days)',
        'submitted'  => '08 Nov 2026',
        'status'     => 'Pending',
        'stage'      => 'Director',
        'leave_type' => 'Casual',
        'start'      => '2026-12-01',
        'end'        => '2026-12-02',
        'days'       => 2,
        'details'    => [
            'Leave applied for'      => 'Casual: 2 days',
            'From'                   => '01 Dec 2026',
            'To'                     => '02 Dec 2026',
            'Resuming duties'        => '03 Dec 2026',
            'Reason'                 => 'Personal matters.',
            'Acting officer'         => 'None',
            'Supporting document'    => 'None',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 2,
            'vacation_days' => 0,
            'other_days'    => 0,
            'resume'        => '2026-12-03',
            'reason'        => 'Personal matters.',
            'acting'        => 'None',
        ],
        'steps' => [
            ['Submitted', 'Ms. R. Jayasinghe', '08 Nov 2026, 11:30', 'done'],
            ['Director decision', 'Prof. D. Fernando', 'Waiting for decision', 'current'],
        ],
    ],
    [
        'reference'  => 'LV-2026-0009',
        'type'       => 'Leave',
        'applicant'  => 'Ruwan Jayawardena',
        'department' => 'Department of Computation and Intelligent Systems',
        'section'    => 'Software Laboratory',
        'summary'    => 'Vacation leave, 10–12 Nov (3 days)',
        'submitted'  => '27 Oct 2026',
        'status'     => 'Approved',
        'stage'      => '',
        'leave_type' => 'Vacation',
        'start'      => '2026-11-10',
        'end'        => '2026-11-12',
        'days'       => 3,
        'details'    => [
            'Leave applied for'      => 'Vacation: 3 days',
            'From'                   => '10 Nov 2026',
            'To'                     => '12 Nov 2026',
            'Resuming duties'        => '13 Nov 2026',
            'Reason'                 => 'Family trip.',
            'Acting officer'         => 'Kamal Perera',
            'Supporting document'    => 'None',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 0,
            'vacation_days' => 3,
            'other_days'    => 0,
            'resume'        => '2026-11-13',
            'reason'        => 'Family trip.',
            'acting'        => 'Kamal Perera',
        ],
        'steps' => [
            ['Submitted', 'Ruwan Jayawardena', '27 Oct 2026, 14:10', 'done'],
            ['HOD approval', 'Dr. A. Silva', '28 Oct 2026, 09:05', 'done'],
            ['Coordinator informed', 'Mr. S. Bandara', '28 Oct 2026, 09:05', 'done'],
        ],
    ],
    [
        'reference'  => 'IR-2026-0005',
        'type'       => 'Item',
        'applicant'  => 'Kamal Perera',
        'department' => 'Department of Computation and Intelligent Systems',
        'section'    => 'Software Laboratory',
        'summary'    => 'Office stationery and consumables, Rs 8,600',
        'submitted'  => '28 Oct 2026',
        'status'     => 'Approved',
        'stage'      => '',
        'details'    => [
            'Category'      => 'Office stationery and consumables',
            'Items'         => '4 x A4 paper (ream) at Rs 1,850.00 = Rs 7,400.00<br>'
                             . '1 x Whiteboard markers (pack of 4) at Rs 1,200.00 = Rs 1,200.00',
            'Total cost'    => 'Rs 8,600.00',
            'Justification' => 'Printing of laboratory handouts for the new semester.',
        ],
        'lines' => [
            ['item' => 'A4 paper', 'quantity' => 4],
            ['item' => 'Whiteboard markers (pack of 4)', 'quantity' => 1],
        ],
        'steps' => [
            ['Submitted', 'Kamal Perera', '28 Oct 2026, 13:20', 'done'],
            ['HOD approval', 'Dr. A. Silva', '29 Oct 2026, 09:10', 'done'],
            ['Budget check: funds confirmed', 'Ms. R. Jayasinghe (Bursar)', '30 Oct 2026, 15:45', 'done'],
            ['Director approval', 'Prof. D. Fernando', '31 Oct 2026, 10:00', 'done'],
        ],
    ],
    [
        'reference'  => 'IR-2026-0004',
        'type'       => 'Item',
        'applicant'  => 'Mr. S. Bandara',
        'department' => 'Department of Computation and Intelligent Systems',
        'section'    => 'Software Laboratory',
        'summary'    => 'Furniture and office equipment, Rs 112,000',
        'submitted'  => '20 Oct 2026',
        'status'     => 'Returned',
        'stage'      => 'Bursar',
        'details'    => [
            'Category'      => 'Furniture and office equipment',
            'Items'         => '4 x Office chair at Rs 28,000.00 = Rs 112,000.00',
            'Total cost'    => 'Rs 112,000.00',
            'Justification' => 'Replacement chairs for the Software Laboratory.',
        ],
        'lines' => [
            ['item' => 'Office chair', 'quantity' => 4],
        ],
        'steps' => [
            ['Submitted', 'Mr. S. Bandara', '20 Oct 2026, 11:00', 'done'],
            ['HOD approval', 'Dr. A. Silva', '21 Oct 2026, 08:45', 'done'],
            ['Budget check: returned, insufficient funds', 'Ms. R. Jayasinghe (Bursar)', '22 Oct 2026, 14:20 – "This is more than the furniture budget left this year. Please request 3 chairs."', 'rejected'],
        ],
    ],
    [
        'reference'  => 'LV-2026-0011',
        'type'       => 'Leave',
        'applicant'  => 'Kamal Perera',
        'department' => 'Department of Computation and Intelligent Systems',
        'section'    => 'Software Laboratory',
        'summary'    => 'Vacation leave, 12–14 Oct (3 days)',
        'submitted'  => '01 Oct 2026',
        'status'     => 'Rejected',
        'stage'      => '',
        'leave_type' => 'Vacation',
        'start'      => '2026-10-12',
        'end'        => '2026-10-14',
        'days'       => 3,
        'details'    => [
            'Leave applied for'      => 'Vacation: 3 days',
            'From'                   => '12 Oct 2026',
            'To'                     => '14 Oct 2026',
            'Resuming duties'        => '15 Oct 2026',
            'Reason'                 => 'Personal travel.',
            'Acting officer'         => 'Ruwan Jayawardena',
            'Supporting document'    => 'None',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 0,
            'vacation_days' => 3,
            'other_days'    => 0,
            'resume'        => '2026-10-15',
            'reason'        => 'Personal travel.',
            'acting'        => 'Ruwan Jayawardena',
        ],
        'steps' => [
            ['Submitted', 'Kamal Perera', '01 Oct 2026, 16:00', 'done'],
            ['HOD rejected', 'Dr. A. Silva', '02 Oct 2026, 09:30 – "Laboratory exams that week."', 'rejected'],
        ],
    ],
    [
        'reference'  => 'LV-2026-0010',
        'type'       => 'Leave',
        'applicant'  => 'Dr. K. Rathnayake',
        'department' => 'Department of Communication and Media Technologies',
        'section'    => '',
        'summary'    => 'Vacation leave, 30 Oct (1 day)',
        'submitted'  => '15 Oct 2026',
        'status'     => 'Cancelled',
        'stage'      => '',
        'leave_type' => 'Vacation',
        'start'      => '2026-10-30',
        'end'        => '2026-10-30',
        'days'       => 1,
        'details'    => [
            'Leave applied for'      => 'Vacation: 1 day',
            'From'                   => '30 Oct 2026',
            'To'                     => '30 Oct 2026',
            'Resuming duties'        => '31 Oct 2026',
            'Reason'                 => 'Conference travel.',
            'Acting officer'         => 'None',
            'Supporting document'    => 'None',
        ],
        // The form's values, used to fill the leave form when editing.
        'form' => [
            'casual_days'   => 0,
            'vacation_days' => 1,
            'other_days'    => 0,
            'resume'        => '2026-10-31',
            'reason'        => 'Conference travel.',
            'acting'        => 'None',
        ],
        'steps' => [
            ['Submitted', 'Dr. K. Rathnayake', '15 Oct 2026, 10:10', 'done'],
            ['Cancelled by applicant', 'Dr. K. Rathnayake', '17 Oct 2026, 09:00', 'rejected'],
        ],
    ],
];

// The text shown in a request's status tag, for example "Pending – HOD".
function sample_status_text($request)
{
    // The Bursar's step on an item request is a budget check, not an approval.
    if ($request['type'] === 'Item' && $request['stage'] === 'Bursar') {
        return $request['status'] . ' – Budget check';
    }
    if ($request['stage'] !== '') {
        return $request['status'] . ' – ' . $request['stage'];
    }
    return $request['status'];
}

// Returns the sample request with this reference, or null if there is none.
function find_sample_request($sampleRequests, $reference)
{
    foreach ($sampleRequests as $request) {
        if ($request['reference'] === $reference) {
            return $request;
        }
    }
    return null;
}

// The requests submitted by this user.
function sample_my_requests($sampleRequests, $user)
{
    $mine = [];
    foreach ($sampleRequests as $request) {
        if ($request['applicant'] === $user['full_name']) {
            $mine[] = $request;
        }
    }
    return $mine;
}

// The requests waiting for this approver's decision.
// An HOD only sees requests from their own department; the Bursar and Director see all.
function sample_waiting_for($sampleRequests, $user)
{
    $waiting = [];
    foreach ($sampleRequests as $request) {
        if ($request['status'] !== 'Pending' || $request['stage'] !== $user['position']) {
            continue;
        }
        if ($user['position'] === 'HOD' && $request['department'] !== $user['department']) {
            continue;
        }
        $waiting[] = $request;
    }
    return $waiting;
}

// The requests this approver has already decided (approved, returned or rejected).
function sample_decided_by($sampleRequests, $user)
{
    $decided = [];
    foreach ($sampleRequests as $request) {
        // The first step is "Submitted", so the approvers' steps start at the second one.
        foreach (array_slice($request['steps'], 1) as [$stepName, $person, $when, $state]) {
            if ($person === $user['full_name'] && $state !== 'current' && $state !== 'waiting') {
                $request['my_decision'] = $stepName;
                $request['decided_on'] = $when;
                $decided[] = $request;
            }
        }
    }
    return $decided;
}

// The leave decisions (approved or rejected) for staff in this Coordinator's section.
function sample_section_leave($sampleRequests, $user)
{
    $leave = [];
    foreach ($sampleRequests as $request) {
        if ($request['type'] === 'Leave'
            && $request['section'] === $user['section']
            && $request['department'] === $user['department']
            && ($request['status'] === 'Approved' || $request['status'] === 'Rejected')) {
            $leave[] = $request;
        }
    }
    return $leave;
}
