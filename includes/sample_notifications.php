<?php
// UI ONLY: sample notifications, until requests and notifications are saved in the database.
// Later, these will come from the notifications table instead.
//
// Each notification has:
//   'reference' the request it is about
//   'message'   what happened
//   'when'      when it happened
//   'unread'    true until the user opens it
//   'kind'      sets the colour of the dot: approved (green), returned (amber), rejected (red), waiting (blue)
//   'link'      the page that opens when it is clicked

// The notifications of one user, newest first. They are chosen by the user's email.
function sample_notifications($email)
{
    $view = '/independenceProject/requests/view.php?ref=';
    $review = '/independenceProject/approvals/review.php?ref=';
    $sectionLeave = '/independenceProject/coordinator/section_leave.php';

    $notifications = [

        // ---- Applicants ----
        'kamal@ucsc.test' => [
            ['reference' => 'LV-2026-0014', 'message' => 'Your casual leave request was sent to your HOD for approval.',
             'when' => '09 Nov 2026, 10:15', 'unread' => true, 'kind' => 'waiting', 'link' => $view . 'LV-2026-0014'],
            ['reference' => 'LV-2026-0015', 'message' => 'Your vacation leave (17–18 Nov) was approved by Dr. A. Silva.',
             'when' => '07 Nov 2026, 10:20', 'unread' => true, 'kind' => 'approved', 'link' => $view . 'LV-2026-0015'],
            ['reference' => 'IR-2026-0005', 'message' => 'Your item request was given final approval by the Director.',
             'when' => '31 Oct 2026, 10:00', 'unread' => false, 'kind' => 'approved', 'link' => $view . 'IR-2026-0005'],
            ['reference' => 'LV-2026-0011', 'message' => 'Your leave was not approved: "Laboratory exams that week."',
             'when' => '02 Oct 2026, 09:30', 'unread' => false, 'kind' => 'rejected', 'link' => $view . 'LV-2026-0011'],
        ],

        'nimali@ucsc.test' => [
            ['reference' => 'IR-2026-0006', 'message' => 'Your item request was approved by your HOD and is now with the Bursar for the budget check.',
             'when' => '06 Nov 2026, 14:05', 'unread' => true, 'kind' => 'approved', 'link' => $view . 'IR-2026-0006'],
            ['reference' => 'IR-2026-0007', 'message' => 'Your item request passed the Bursar\'s budget check and is now with the Director.',
             'when' => '04 Nov 2026, 13:40', 'unread' => true, 'kind' => 'approved', 'link' => $view . 'IR-2026-0007'],
            ['reference' => 'LV-2026-0013', 'message' => 'Your other leave (03 Nov) was approved by Dr. N. Wijesinghe.',
             'when' => '03 Nov 2026, 11:30', 'unread' => false, 'kind' => 'approved', 'link' => $view . 'LV-2026-0013'],
        ],

        // ---- Coordinator: leave decisions in the section, and their own requests ----
        'coordinator@ucsc.test' => [
            ['reference' => 'LV-2026-0015', 'message' => 'Kamal Perera will be on vacation leave on 17–18 Nov (approved).',
             'when' => '07 Nov 2026, 10:20', 'unread' => true, 'kind' => 'approved', 'link' => $sectionLeave],
            ['reference' => 'LV-2026-0009', 'message' => 'Ruwan Jayawardena will be on vacation leave on 10–12 Nov (approved).',
             'when' => '28 Oct 2026, 09:05', 'unread' => false, 'kind' => 'approved', 'link' => $sectionLeave],
            ['reference' => 'IR-2026-0004', 'message' => 'Your item request was returned after the budget check (insufficient funds): "This is more than the furniture budget left this year. Please request 3 chairs."',
             'when' => '22 Oct 2026, 14:20', 'unread' => true, 'kind' => 'returned', 'link' => $view . 'IR-2026-0004'],
        ],

        // ---- Approvers: requests waiting for them ----
        'hod.cs@ucsc.test' => [
            ['reference' => 'LV-2026-0014', 'message' => 'Kamal Perera applied for casual leave (23–24 Nov). It is waiting for your decision.',
             'when' => '09 Nov 2026, 10:15', 'unread' => true, 'kind' => 'waiting', 'link' => $review . 'LV-2026-0014'],
            ['reference' => 'IR-2026-0004', 'message' => 'The Bursar returned Mr. S. Bandara\'s item request after the budget check: insufficient funds.',
             'when' => '22 Oct 2026, 14:20', 'unread' => false, 'kind' => 'returned', 'link' => $review . 'IR-2026-0004'],
        ],

        'hod.is@ucsc.test' => [
            ['reference' => 'IR-2026-0006', 'message' => 'Nimali Dias submitted an item request (IT accessories, Rs 44,000).',
             'when' => '05 Nov 2026, 09:40', 'unread' => false, 'kind' => 'waiting', 'link' => $review . 'IR-2026-0006'],
        ],

        'hod.cmt@ucsc.test' => [
            ['reference' => 'LV-2026-0010', 'message' => 'You cancelled your vacation leave request (30 Oct).',
             'when' => '17 Oct 2026, 09:00', 'unread' => false, 'kind' => 'rejected', 'link' => $view . 'LV-2026-0010'],
        ],

        'bursar@ucsc.test' => [
            ['reference' => 'LV-2026-0012', 'message' => 'Your casual leave request was sent to the Director for approval.',
             'when' => '08 Nov 2026, 11:30', 'unread' => false, 'kind' => 'waiting', 'link' => $view . 'LV-2026-0012'],
            ['reference' => 'IR-2026-0006', 'message' => 'Nimali Dias\'s item request (Rs 44,000) needs your budget check.',
             'when' => '06 Nov 2026, 14:05', 'unread' => true, 'kind' => 'waiting', 'link' => $review . 'IR-2026-0006'],
        ],

        'director@ucsc.test' => [
            ['reference' => 'IR-2026-0007', 'message' => 'Nimali Dias\'s item request (Rs 6,100) is ready for your final approval.',
             'when' => '04 Nov 2026, 13:40', 'unread' => true, 'kind' => 'waiting', 'link' => $review . 'IR-2026-0007'],
        ],

    ];

    // ?? [] gives an empty list to anyone not in the list above (for example the Administrator).
    return $notifications[$email] ?? [];
}

// How many of the notifications are unread.
function count_unread($notifications)
{
    $count = 0;
    foreach ($notifications as $notification) {
        if ($notification['unread']) {
            $count++;
        }
    }
    return $count;
}
