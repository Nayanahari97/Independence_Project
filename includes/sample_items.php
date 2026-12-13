<?php
// UI ONLY: the Bursar's item price list, until items are saved in the database (the "items" table).
// Staff do not get their own quotations: they choose items from this list, and the system
// uses these current prices to work out the cost of an item request.
//
// For each item:
//   'name'    what is ordered
//   'unit'    how it is counted (each, ream, box ...)
//   'price'   the current price of one unit, in rupees, set by the Bursar
//   'active'  false when the item can no longer be requested (it stays in the list for old requests)
//   'updated' when the Bursar last changed the price

// The items, grouped by category: [category => [item, item, ...]].
function sample_items()
{
    return [
        'Cleaning and sanitary supplies' => [
            ['name' => 'Floor cleaner (5 L)',            'unit' => 'bottle', 'price' => 2400,  'active' => true,  'updated' => '15 Oct 2026'],
            ['name' => 'Garbage bags (pack of 50)',      'unit' => 'pack',   'price' => 1100,  'active' => true,  'updated' => '15 Oct 2026'],
            ['name' => 'Hand wash (500 ml)',             'unit' => 'bottle', 'price' => 650,   'active' => true,  'updated' => '15 Oct 2026'],
            ['name' => 'Mop with bucket',                'unit' => 'set',    'price' => 3800,  'active' => true,  'updated' => '02 Sep 2026'],
            ['name' => 'Toilet paper (pack of 12)',      'unit' => 'pack',   'price' => 1900,  'active' => true,  'updated' => '15 Oct 2026'],
        ],
        'Furniture and office equipment' => [
            ['name' => 'Bookshelf (5 shelves)',          'unit' => 'each',   'price' => 32000, 'active' => true,  'updated' => '10 Aug 2026'],
            ['name' => 'Filing cabinet (4 drawers)',     'unit' => 'each',   'price' => 52000, 'active' => true,  'updated' => '10 Aug 2026'],
            ['name' => 'Office chair',                   'unit' => 'each',   'price' => 28000, 'active' => true,  'updated' => '10 Aug 2026'],
            ['name' => 'Office desk',                    'unit' => 'each',   'price' => 45000, 'active' => true,  'updated' => '10 Aug 2026'],
            ['name' => 'Visitor chair',                  'unit' => 'each',   'price' => 12500, 'active' => true,  'updated' => '10 Aug 2026'],
            ['name' => 'Wooden cupboard (old model)',    'unit' => 'each',   'price' => 38000, 'active' => false, 'updated' => '05 Jan 2026'],
        ],
        'IT accessories and spare parts' => [
            ['name' => '24-inch monitor',                'unit' => 'each',   'price' => 42000, 'active' => true,  'updated' => '01 Nov 2026'],
            ['name' => 'External hard disk (1 TB)',      'unit' => 'each',   'price' => 18500, 'active' => true,  'updated' => '01 Nov 2026'],
            ['name' => 'HDMI cable (2 m)',               'unit' => 'each',   'price' => 1500,  'active' => true,  'updated' => '01 Nov 2026'],
            ['name' => 'UPS battery (12V 9Ah)',          'unit' => 'each',   'price' => 6500,  'active' => true,  'updated' => '01 Nov 2026'],
            ['name' => 'USB keyboard',                   'unit' => 'each',   'price' => 3200,  'active' => true,  'updated' => '01 Nov 2026'],
            ['name' => 'USB mouse',                      'unit' => 'each',   'price' => 1800,  'active' => true,  'updated' => '01 Nov 2026'],
        ],
        'Office stationery and consumables' => [
            ['name' => 'A4 paper',                       'unit' => 'ream',   'price' => 1850,  'active' => true,  'updated' => '20 Oct 2026'],
            ['name' => 'Ballpoint pens, blue (box of 50)', 'unit' => 'box',  'price' => 1500,  'active' => true,  'updated' => '20 Oct 2026'],
            ['name' => 'File folders (pack of 10)',      'unit' => 'pack',   'price' => 900,   'active' => true,  'updated' => '20 Oct 2026'],
            ['name' => 'Printer toner (HP 85A)',         'unit' => 'each',   'price' => 14500, 'active' => true,  'updated' => '20 Oct 2026'],
            ['name' => 'Stapler',                        'unit' => 'each',   'price' => 950,   'active' => true,  'updated' => '20 Oct 2026'],
            ['name' => 'Whiteboard markers (pack of 4)', 'unit' => 'pack',   'price' => 1200,  'active' => true,  'updated' => '20 Oct 2026'],
        ],
    ];
}
