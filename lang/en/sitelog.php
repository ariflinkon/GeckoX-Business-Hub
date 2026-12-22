<?php

/** The example report on the product page. The company, project and figures are made up, and the page says so. */
return [
    'sample' => 'উদাহরণ / Example',
    'sample_title' => 'How a day on site looks in the report',
    'sample_text' => 'On the left, what happened that day. On the right, the report the client receives. The company, project and figures are made up, only to show how it works.',
    'spoken_label' => 'The day on site',
    'spoken' => 'We cast the third floor slab today, three hundred and fifty cubic feet. Eight masons, twelve helpers. Fifty bags of cement came in, thirty were used. Rain stopped work for two hours in the afternoon.',
    'report' => 'Daily Site Report',
    'meta' => 'Rupsha Tower · 21 December 2026 · Full day',
    'rows' => [
        ['Work done', 'Third floor slab casting, 350 cft', false],
        ['Manpower', 'Masons 8, helpers 12', false],
        ['Materials', 'Cement: 50 bags received, 30 used', false],
        ['Weather', 'Rain, 2 hours lost', false],
        ['Safety', 'Not mentioned', true],
    ],
    'note' => 'What nobody wrote is marked as not mentioned. Until someone approves the log, the PDF is marked as a draft.',
];
