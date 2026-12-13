<?php
// UI ONLY: sample yearly item budgets, until budgets are saved in the database.
// The Bursar sets a budget for each item category for each year.
// The category an item request is made under is the budget it is charged to.
//
// How much of a budget is left:
//   Approved  = item requests in this category that got final approval this year
//   Reserved  = requests the Bursar has approved that are now waiting for the Director
//               (the money is promised: it will be spent if the Director approves)
//   Remaining = Allocated - Approved - Reserved
// Requests still with the HOD or the Bursar, and rejected, returned or cancelled ones, are not counted.

// The budgets of each year: [year => [category => amount in rupees]].
// A category that is not listed has no budget set for that year yet.
function sample_budgets()
{
    return [
        '2026' => [
            'Office stationery and consumables' => 60000,
            'IT accessories and spare parts'    => 150000,
            'Furniture and office equipment'    => 100000,
            'Cleaning and sanitary supplies'    => 25000,
        ],
        '2027' => [
            'Office stationery and consumables' => 65000,
        ],
    ];
}

// "Rs 45,000.00" becomes 45000.0, so it can be added up.
function rupees_to_number($text)
{
    return (float) str_replace(['Rs ', ','], '', $text);
}

// 45000 becomes "Rs 45,000.00".
function format_rupees($amount)
{
    return 'Rs ' . number_format($amount, 2);
}

// How much of one category's budget is approved and reserved in a year.
// $skipReference leaves out one request: the one being reviewed, so it is not counted twice.
function budget_use($sampleRequests, $category, $year, $skipReference = '')
{
    $use = ['approved' => 0, 'reserved' => 0];

    foreach ($sampleRequests as $request) {
        if ($request['type'] !== 'Item' || $request['details']['Category'] !== $category
            || $request['reference'] === $skipReference) {
            continue;
        }
        // The year it was submitted in, for example "02 Nov 2026" gives "2026".
        if (substr($request['submitted'], -4) !== (string) $year) {
            continue;
        }

        $cost = rupees_to_number($request['details']['Total cost']);

        if ($request['status'] === 'Approved') {
            $use['approved'] += $cost;
        } elseif ($request['status'] === 'Pending' && $request['stage'] === 'Director') {
            $use['reserved'] += $cost;
        }
    }

    return $use;
}
