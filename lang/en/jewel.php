<?php

/** The example day on the product page. The people and figures are made up, and the page says so. */
return [
    'sample' => 'উদাহরণ / Example',
    'sample_title' => 'What one day in the shop looks like in the app',
    'sample_text' => 'A memo at noon, a karigar in the afternoon, the count at night. Names and figures are made up, only to show how it works.',
    'memo' => [
        'title' => 'Memo with old gold', 'meta' => '22K chain, 8 ana 3 roti · 6.197 g',
        'rows' => [['Gold', '৳1,06,517.84', false], ['Making 8%', '৳8,521.43', false], ['Stones', '৳3,000.00', false], ['Total (VAT inside)', '৳1,18,039.27', false], ['Old gold, 9% deducted', '−৳74,711.00', false], ['To pay', '৳43,328.27', true]],
        'note' => 'VAT is already inside the announced price and is not added again.',
    ],
    'karigar' => [
        'title' => 'A karigar\'s two balances', 'meta' => 'Selim, in fine gold',
        'rows' => [['Given', '44.775 g', false], ['Received', '43.968 g', false], ['Allowed loss 1%', '0.440 g', false], ['Gold: you are owed', '0.367 g', true], ['Wages: you owe', '৳4,500', true]],
        'note' => 'Loss above the limit stays in the karigar\'s name until you forgive it with a reason.',
    ],
    'night' => [
        'title' => 'Night count', 'meta' => 'Showcase 2, 9 pm',
        'rows' => [['On the list', '48 pieces · 312.460 g', false], ['Counted', '47 pieces · 306.263 g', false], ['Missing', '1 piece · 6.197 g', true], ['Difference in the cash box', '৳0', false]],
        'note' => 'The missing piece is named by its tag, and the owner is told at once.',
    ],
];
