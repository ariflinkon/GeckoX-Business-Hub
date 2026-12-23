<?php

/** The example month on the product page. The house, people and figures are made up, and the page says so. */
return [
    'sample' => 'উদাহরণ / Example',
    'sample_title' => 'What one month looks like in the app',
    'sample_text' => 'The bill went to the tenant, the caretaker took the money, and the receipt followed. The house, names and figures are made up, only to show how it works.',
    'bill' => [
        'title' => 'Bill for December 2026', 'meta' => 'Shapla Villa, flat 3A',
        'rows' => [['Rent', '৳15,000.00', false], ['Electricity, 135 units', '৳1,342.50', false], ['Service charge', '৳1,000.00', false], ['Old dues', '৳0.00', false], ['Total', '৳17,342.50', true]],
        'note' => 'The old and new meter readings are written on the bill.',
    ],
    'cash' => [
        'title' => 'In the caretaker\'s hand', 'meta' => 'Rahim, December 2026',
        'rows' => [['Collected', '৳45,000', false], ['Approved expenses', '৳2,500', false], ['Received by the owner', '৳40,000', false], ['Still in hand', '৳2,500', true]],
        'note' => 'Until the owner confirms, the money is shown in the caretaker\'s hand.',
    ],
    'receipt' => [
        'title' => 'Money receipt 2026-0123', 'meta' => '5 December 2026, cash',
        'rows' => [['Received from', 'Karim Ahmed', false], ['For', 'December bill', false], ['Received', '৳17,342.50', true], ['Still due', '৳0.00', false]],
        'note' => 'The QR code on the receipt shows whether it is genuine.',
    ],
];
