<?php

return [
    'name' => ['Jewellery Shop Management System', 'জুয়েলারি শপ ম্যানেজমেন্ট সিস্টেম'],
    'tagline' => ['How much gold you have, who holds it, and what you really earned. Taka and gold, both accounts add up every night.', 'কত স্বর্ণ আছে, কার কাছে আছে, আসলে কত লাভ হলো। টাকা আর স্বর্ণ, দুই হিসাবই মিলবে প্রতি রাতে।'],
    'problem' => [
        'heading' => ['Gold is dear. Can you afford a mistake in the account?', 'স্বর্ণের যা দাম, হিসাবে একটু ভুলও কি পোষায়?'],
        'before' => ['With khata and calculator', 'খাতা আর ক্যালকুলেটরে'],
        'problems' => [
            ['How much gold is with which karigar, you must search the khata', 'কোন কারিগরের কাছে কত স্বর্ণ, খাতা ঘেঁটে বের করতে হয়'],
            ['A sum with ana, roti, VAT and making charge goes wrong when the shop is full', 'ভিড়ের সময় আনা, রতি, ভ্যাট আর মজুরির হিসাবে ভুল হয়ে যায়'],
            ['The deduction on old gold ends in a quarrel with the customer', 'পুরোনো স্বর্ণের কাটতি নিয়ে কাস্টমারের সাথে তর্ক'],
            ['The price went up, and you think it is profit', 'স্বর্ণের দাম বেড়েছে, মনে হয় ব্যবসায় লাভ হয়েছে'],
            ['One piece is missing from the tray, and nobody noticed', 'ট্রে থেকে একটা গহনা কম, কেউ খেয়ালই করেনি'],
        ],
        'solutions' => [
            ['A gold balance and a taka balance for each karigar', 'প্রতিটি কারিগরের স্বর্ণ ও টাকার আলাদা ব্যালেন্স'],
            ['Scan the tag, and the memo works out everything', 'ট্যাগ স্ক্যান করলেই মেমোর সব হিসাব তৈরি'],
            ['The deduction is worked out in the memo by one fixed rule', 'ঠিক করা নিয়মেই মেমোতে কাটতির হিসাব হয়, মুখে মুখে নয়'],
            ['Profit from making charge and from metal shown apart', 'মজুরির লাভ আর স্বর্ণের লাভ আলাদা করে দেখা যায়'],
            ['The tray is matched with its list, and what is missing shows', 'ট্রে মিলিয়ে দেখলেই ধরা পড়ে কোনটা কম'],
        ],
    ],
    'show' => [
        ['map', ['Where is your gold right now?', 'আপনার স্বর্ণ এখন কোথায়?'], ['In the shop, in the safe, with a karigar or with a party. Every bhori in one table.', 'দোকানে, সিন্দুকে, কারিগরের কাছে, নাকি পার্টির কাছে। প্রতিটি ভরির হিসাব এক তালিকায়।'], [
            ['In bhori, ana and roti, and in grams', 'ভরি, আনা, রতি আর গ্রাম, দুইভাবেই'],
            ['Gold of a customer is never counted as yours', 'কাস্টমারের স্বর্ণ কখনো আপনার স্টকে মেশে না'],
        ]],
        ['karigar', ['An open account with every karigar', 'কারিগরের সাথে পরিষ্কার হিসাব'], ['Gold given, pieces received, loss and wages in one book. If the loss is above the limit, you know at once.', 'কত স্বর্ণ দিলেন, কত গহনা পেলেন, কত ঘাটতি আর কত মজুরি, এক খাতায়। ঘাটতি সীমার বেশি হলে সাথে সাথে জানবেন।'], []],
        ['profit', ['What did you really earn?', 'আসলে কত লাভ হলো?'], ['Making charge, metal and stones are shown apart. A rise in the price of gold is not mixed into your profit.', 'মজুরি, ধাতু ও পাথরের লাভ আলাদা। স্বর্ণের দাম বাড়াকে ব্যবসার লাভ বলে ভুল হবে না।'], []],
    ],
    'middle' => ['jewel_sample'],
    'features' => ['From the morning rate to the night count', 'সকালের রেট থেকে রাতের গণনা পর্যন্ত'],
    'gallery' => [
        ['calc', 'Calculator: the full price from weight, making charge and VAT', 'ক্যালকুলেটর: ওজন, মজুরি ও ভ্যাটসহ পুরো দাম'],
        ['stock', 'Stock, tag by tag', 'ট্যাগ ধরে পুরো স্টক'],
        ['party', 'A wholesale party: taka and gold side by side', 'পাইকারি পার্টি: টাকা ও স্বর্ণ পাশাপাশি'],
        ['rates', 'The rate of the day, by karat', 'ক্যারেট অনুযায়ী আজকের রেট'],
    ],
    'invented' => ['Real screens, with an invented shop', 'আসল স্ক্রিন, বানানো দোকান'],
    'steps' => [
        ['scale', ['Enter your opening stock', 'শুরুর স্টক তুলুন'], ['By hand or from Excel, with the gold karigars hold.', 'হাতে বা Excel থেকে, কারিগরের কাছে থাকা স্বর্ণসহ।']],
        ['tag', ['Check today\'s rate', 'আজকের রেট দেখুন'], ['Take the published rate, or set your own.', 'প্রকাশিত রেট নিন, অথবা নিজের রেট দিন।']],
        ['document-text', ['Make the first memo', 'প্রথম মেমো বানান'], ['Scan the tag, put the weight, print.', 'ট্যাগ স্ক্যান, ওজন, প্রিন্ট।']],
    ],
    'pricing' => ['A year costs less than a few ana of gold', 'কয়েক আনা স্বর্ণের দামেই সারা বছরের নিশ্চিন্ত হিসাব', 'For one counter, for a busy shop, or for wholesale and branches.', 'এক কাউন্টারের দোকান, ব্যস্ত শোরুম, নাকি পাইকারি ও ব্রাঞ্চ, বেছে নিন।'],
    'cta' => ['Count your gold here tonight', 'আজ রাতের হিসাবটা এখানে মিলিয়ে দেখুন', 'Work with your own stock for 14 days, then decide.', '১৪ দিন নিজের স্টক দিয়ে চালান, তারপর সিদ্ধান্ত নিন।'],
];
