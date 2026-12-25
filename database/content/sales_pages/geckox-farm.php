<?php

return [
    'name' => ['Poultry & Dairy Farm Management System', 'পোল্ট্রি ও ডেইরি খামার ম্যানেজমেন্ট সিস্টেম'],
    'cover' => 'today',
    'demo' => 'https://geckox.net/farm/demo',
    'tagline' => ['What does one kilogram, one egg or one litre really cost you? Know it before you sell, not after the batch is gone.', 'এক কেজি মুরগি, একটা ডিম বা এক লিটার দুধে আপনার আসল খরচ কত? জানুন বেচার আগে, ব্যাচ শেষ হওয়ার পরে নয়।'],
    'problem' => [
        'heading' => ['You feed them every day. Are you making a profit?', 'রোজ খাবার দিচ্ছেন। লাভ হচ্ছে তো?'],
        'before' => ['With khata and guess', 'খাতা আর আন্দাজে'],
        'problems' => [
            ['The batch is sold, and only then you see the loss', 'ব্যাচ বেচার পর বোঝা যায় লোকসান হয়েছে'],
            ['The dealer\'s account and yours never agree', 'ডিলারের হিসাব আর আপনার হিসাব মেলে না'],
            ['Feed or water drops, and nobody notices the same day', 'খাবার বা পানি কমে যায়, সেদিন কারও চোখে পড়ে না'],
            ['The day of a vaccine or the heat of a cow is missed', 'টিকার তারিখ বা গাভীর গরম হওয়ার দিন পার হয়ে যায়'],
            ['Milk is sold too soon after medicine', 'ওষুধ দেওয়ার পর সময়ের আগেই দুধ বিক্রি হয়ে যায়'],
        ],
        'solutions' => [
            ['The cost of one kilogram, egg and litre, day by day', 'প্রতি কেজি, ডিম ও লিটারের খরচ, দিন ধরে'],
            ['The two books side by side show which line differs', 'দুই হিসাব পাশাপাশি রাখলেই দেখা যায় কোন লাইনে গরমিল'],
            ['You are told the same day when feed or water falls', 'খাবার বা পানি কমলে সেদিনই জানিয়ে দেয়'],
            ['Vaccines, heat and calving come up on their day', 'টিকা, গরম হওয়া ও প্রসবের তারিখ সময়মতো মনে করায়'],
            ['Sale is locked until the days on the label are over', 'লেবেলে লেখা দিন পার না হলে বিক্রি বন্ধ থাকে'],
        ],
    ],
    'show' => [
        ['keep', ['Sell today, or keep them?', 'আজ বেচবেন, নাকি আরও রাখবেন?'], ['Write the price of the day. The next seven days stand beside each other, worked out from your own weights and feed.', 'আজকের দর লিখুন। আগামী সাত দিনের হিসাব পাশাপাশি দেখুন, আপনার নিজের ওজন আর খাবারের হিসাব ধরে।'], [
            ['The price below which you lose', 'কত দরের নিচে বেচলে লোকসান, সেটাও লেখা থাকে'],
        ]],
        ['flock', ['Is this batch better than the last?', 'এই ব্যাচ কি আগেরটার চেয়ে ভালো?'], ['The line of this flock runs beside the batch before it. You see early where it falls behind.', 'এই ঝাঁকের রেখার পাশেই আগের ব্যাচ। কোথায় পিছিয়ে পড়ছে, আগেভাগেই চোখে পড়ে।'], []],
        ['cow', ['Every cow has her own ring', 'প্রতিটি গাভীর পুরো চক্র এক ছবিতে'], ['Days since calving, the next heat and the milk she gives. You see what comes next.', 'প্রসবের পর কত দিন, পরের গরম কবে, দুধ কত। সামনে কী আসছে, দেখেই বোঝা যায়।'], []],
    ],
    'try' => ['Walk through a sample farm first', 'আগে একটা নমুনা খামার ঘুরে দেখুন', 'It opens at once in your browser, without an account. The farm in it is invented.', 'ব্রাউজারেই খুলবে, অ্যাকাউন্ট লাগবে না। ভেতরের খামারটি বানানো।', 'Open the sample farm', 'নমুনা খামার খুলুন', 'https://geckox.net/farm/demo'],
    'middle' => ['chick_cost'],
    'features' => ['For the shed, the cattle and the accounts', 'শেড, গরু আর হিসাব, সবকিছুর জন্য'],
    'gallery' => [],
    'steps' => [
        ['home-modern', ['Add a shed or a cow', 'শেড বা গরু যোগ করুন'], ['Start with the batch that is running now.', 'এখন যে ব্যাচ চলছে, সেটা দিয়েই শুরু।']],
        ['pencil-square', ['Write the day', 'দিনের হিসাব লিখুন'], ['About half a minute for one shed.', 'এক শেডে আধা মিনিটের মতো।']],
        ['chart-bar', ['See the real cost', 'আসল খরচ দেখুন'], ['It is worked out from what you wrote.', 'আপনার লেখা থেকেই হিসাব তৈরি হয়।']],
    ],
    'pricing' => ['Pay for the size of your farm', 'খামার যত বড়, প্যাকেজ তত', 'The size of the farm sets the price. What keeps animals and people safe is in every package.', 'খামারের মাপ ধরে দাম। পশু ও মানুষের নিরাপত্তার সবকিছু সব প্যাকেজেই আছে।'],
    'cta' => ['Know the cost of this very batch', 'চলতি ব্যাচের আসল খরচটা জেনে নিন', 'Put in the batch that is in your shed now. 14 days are free.', 'এখন শেডে যে ব্যাচ আছে সেটাই তুলুন। ১৪ দিন ফ্রি।'],
];
