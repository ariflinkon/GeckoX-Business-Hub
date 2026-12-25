<?php

return [
    'name' => ['Diagnostic & Clinic Management System', 'ডায়াগনস্টিক ও ক্লিনিক ম্যানেজমেন্ট সিস্টেম'],
    'cover' => 'bill',
    'demo' => 'https://geckox.net/diagnostic-demo/demo',
    'tagline' => ['A quick bill, a sample that is never lost, a report signed in time. Everything of your diagnostic centre or clinic, from the counter to the profit.', 'দ্রুত বিল, নমুনা হারায় না, সময়মতো সই করা রিপোর্ট। কাউন্টার থেকে লাভের হিসাব পর্যন্ত, আপনার ডায়াগনস্টিক সেন্টার বা ক্লিনিকের সব।'],
    'problem' => [
        'heading' => ['Patients stand in line. Where does the time go?', 'রোগী লাইনে দাঁড়িয়ে। সময়টা যাচ্ছে কোথায়?'],
        'before' => ['With registers and Word files', 'রেজিস্টার আর Word ফাইলে'],
        'problems' => [
            ['One bill takes minutes, and the line grows', 'একটা বিলেই কয়েক মিনিট, পেছনে লাইন লম্বা হয়'],
            ['Whose sample is this tube? Somebody has to search', 'এই টিউব কার নমুনা, খুঁজতে হয়'],
            ['The patient has come, and the report is not ready', 'রোগী হাজির, রিপোর্ট তৈরি হয়নি'],
            ['A wrong unit or figure goes out on a report', 'ভুল একক বা সংখ্যা নিয়ে রিপোর্ট বেরিয়ে যায়'],
            ['You know the income, not which test really pays', 'আয় জানেন, কিন্তু কোন টেস্টে আসলে লাভ জানেন না'],
        ],
        'solutions' => [
            ['Phone number and tests in one line, and the bill is done', 'এক লাইনে ফোন নম্বর আর টেস্টের নাম, বিল তৈরি'],
            ['A barcode on each tube, and you see where it is', 'প্রতিটি টিউবে বারকোড, এখন কোথায় সেটাও দেখা যায়'],
            ['Late work shows before the patient comes', 'কোন কাজ দেরি হচ্ছে, রোগী আসার আগেই জানা যায়'],
            ['A result that looks wrong is held until somebody checks', 'অস্বাভাবিক ফল কেউ যাচাই না করা পর্যন্ত আটকে থাকে'],
            ['The profit of each test, after reagent, share and discount', 'রিএজেন্ট, ভাগ ও ছাড় বাদে প্রতিটি টেস্টের লাভ'],
        ],
    ],
    'show' => [
        ['bill', ['Type one line, the bill is done', 'এক লাইন লিখুন, বিল তৈরি'], ['The phone number and the short names of the tests go in one line. Prices, tubes and the time of delivery come while you type.', 'ফোন নম্বর আর টেস্টের ছোট নাম এক লাইনে লিখুন। দাম, টিউব ও ডেলিভারির সময় লিখতে লিখতেই চলে আসে।'], []],
        ['path', ['Where is the sample now?', 'নমুনা এখন কোথায়?'], ['Each step of the sample, who had it last and how long it has been waiting.', 'নমুনার প্রতিটি ধাপ, শেষ কার হাতে ছিল, কতক্ষণ ধরে অপেক্ষায়, সব দেখা যায়।'], []],
        ['report', ['A report your doctors sign with trust', 'যে রিপোর্টে ডাক্তার নিশ্চিন্তে সই করেন'], ['Only a qualified signer approves. The ranges are the ones your own laboratory has set.', 'শুধু অনুমোদিত স্বাক্ষরকারী অনুমোদন দেন। রেঞ্জ থাকে আপনার নিজের ল্যাবের ঠিক করা।'], [
            ['A corrected report keeps the old one beside it', 'সংশোধন করলে পুরোনো রিপোর্টও পাশে থেকে যায়'],
            ['Names, phones and results are kept encrypted', 'নাম, ফোন ও ফলাফল এনক্রিপ্ট করে রাখা হয়'],
        ]],
    ],
    'try' => ['Make a bill in the demo centre now', 'এখনই ডেমো সেন্টারে একটা বিল বানিয়ে দেখুন', 'No sign-in, no payment and nothing to install. All patients there are invented.', 'সাইন ইন, টাকা বা ইনস্টল কিছুই লাগবে না। সেখানকার সব রোগী বানানো।', 'Open the demo centre', 'ডেমো সেন্টার খুলুন', 'https://geckox.net/diagnostic-demo/demo'],
    'middle' => ['test_profit'],
    'features' => ['From the counter to the clinic bed', 'কাউন্টার থেকে ক্লিনিকের বেড পর্যন্ত'],
    'gallery' => [
        ['rack', 'The tube rack: the laboratory sees its work as it stands on the table', 'টিউব র‍্যাক: টেবিলে যেমন সাজানো, স্ক্রিনেও তেমন'],
        ['profit', 'Which test really pays', 'কোন টেস্টে আসলে লাভ'],
    ],
    'invented' => ['Real screens, invented patients', 'আসল স্ক্রিন, বানানো রোগী'],
    'steps' => [
        ['clipboard-document-list', ['Choose your tests', 'আপনার টেস্ট বাছুন'], ['A list is ready. You set the prices and your own ranges.', 'তালিকা তৈরি আছে। দাম আর নিজের ল্যাবের রেঞ্জ বসান।']],
        ['users', ['Add your staff', 'কর্মচারী যোগ করুন'], ['Everybody sees only what their work needs.', 'যার যতটুকু কাজ, সে ততটুকুই দেখে।']],
        ['document-check', ['Make the first bill', 'প্রথম বিল বানান'], ['The report follows, signed by your doctor.', 'এরপর আপনার ডাক্তারের সই করা রিপোর্ট।']],
    ],
    'pricing' => ['Three packages, three sizes', 'তিন মাপের তিন প্যাকেজ', 'What keeps patients safe is in every package. The size is the number of bills a month; the number of staff is never limited.', 'রোগীর নিরাপত্তার সবকিছু সব প্যাকেজে আছে। মাপ ধরা হয় মাসে কত বিল তা দিয়ে, কর্মচারীর সংখ্যায় কোনো সীমা নেই।'],
    'cta' => ['Start with your own counter', 'নিজের কাউন্টারেই শুরু করুন', 'Work with your own tests and prices for 14 days, then decide.', '১৪ দিন নিজের টেস্ট আর দাম দিয়ে চালান, তারপর সিদ্ধান্ত নিন।'],
];
