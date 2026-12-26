<?php

/**
 * The texts of School, Madrasa & Coaching: the product page and the four pages for advertising.
 * Nothing here is a promise the product does not keep, and no number, review or customer is made up.
 */
$raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
$line = fn (string $en, string $bn) => ['text' => $raw($en, $bn)];
$item = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
$faq = fn (array $question, array $answer) => compact('question', 'answer');
$picture = fn (string $name) => "/images/tools/geckox-academy/$name.jpg";

$common = [
    'trial' => $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free, with the phone app and the cloud. Nothing is charged when they end.', 'যাবে। প্রথম ১৪ দিন মোবাইল অ্যাপ ও ক্লাউড দুটোই ফ্রি। মেয়াদ শেষে নিজে থেকে কোনো টাকা কাটে না।')),
    'offline' => $faq($raw('Does it work without internet?', 'ইন্টারনেট না থাকলে চলবে?'), $raw('Attendance, fees with receipts, marks, hifz lessons, donations and expenses go on. All is synced when the connection is back.', 'হাজিরা, ফি আদায় ও রসিদ, নম্বর, হিফজের সবক, দান ও খরচ চলবে। নেট এলে নিজে থেকে সিঙ্ক হয়।')),
    'guardian' => $faq($raw('Does a guardian need an account?', 'অভিভাবকের কি অ্যাকাউন্ট খুলতে হবে?'), $raw('No. They sign in with the code of the institute, their mobile number and a PIN from a printed slip. A guardian sees only their own children.', 'না। প্রতিষ্ঠানের কোড, মোবাইল নম্বর আর ছাপানো স্লিপের পিন দিয়ে ঢুকবেন। শুধু নিজের সন্তানের তথ্য দেখবেন।')),
    'sms' => $faq($raw('Is there a cost for each message?', 'প্রতি মেসেজে কি খরচ আছে?'), $raw('App notifications cost nothing. For those without the app, one tap opens WhatsApp or SMS on your own phone with the text ready.', 'অ্যাপের নোটিফিকেশনে খরচ নেই। যাদের অ্যাপ নেই, এক চাপে আপনার ফোনের WhatsApp বা SMS খুলবে, মেসেজ লেখা থাকবে।')),
    'excel' => $faq($raw('We have hundreds of students. Must we type them all?', 'কয়েকশ শিক্ষার্থী আছে। সব কি হাতে লিখতে হবে?'), $raw('No. Bring them from Excel, with guardians and old dues. Wrong rows are shown separately.', 'না। Excel থেকে শিক্ষার্থী, অভিভাবক ও আগের বাকি একসাথে আনা যায়। ভুল সারি আলাদা করে দেখায়।')),
    'end' => $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('You are told days before. After that you can see and download everything, but not write new entries. Guardians are not cut off suddenly.', 'কয়েক দিন আগে থেকে জানানো হয়। এরপর পুরোনো সব দেখা ও নামানো যাবে, নতুন এন্ট্রি বন্ধ থাকবে। অভিভাবকের দেখা হঠাৎ বন্ধ হবে না।')),
    'two' => $faq($raw('I run a school and a coaching centre. One account?', 'আমার একটি স্কুল ও একটি কোচিং আছে। এক অ্যাকাউন্টে হবে?'), $raw('Yes, one sign-in for both. Each has its own records, accounts and package.', 'হবে। এক লগইনে দুটোই চলবে। প্রতিটির ডেটা, হিসাব ও প্যাকেজ আলাদা।')),
    'pay' => $faq($raw('How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'), $raw('Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।')),
];

$steps = ['type' => 'steps', 'data' => ['heading' => $raw('Start in three steps', 'তিন ধাপে শুরু'), 'items' => [
    $item('user-plus', $raw('Open an account', 'অ্যাকাউন্ট খুলুন'), $raw('With Google, Facebook or e-mail.', 'Google, Facebook বা ইমেইল দিয়ে।')),
    $item('academic-cap', $raw('Choose your kind', 'ধরন বাছুন'), $raw('Classes, subjects, fees and grades come ready. Change what you like.', 'শ্রেণি, বিষয়, ফি-র খাত ও গ্রেড তৈরি থাকে। যা দরকার বদলে নিন।')),
    $item('check-circle', $raw('Take attendance', 'হাজিরা নিন'), $raw('Bring students from Excel and begin the same day.', 'Excel থেকে শিক্ষার্থী আনুন, সেদিনই শুরু।')),
]]];
$keep = ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $raw('Your records stay yours', 'আপনার তথ্য আপনারই থাকবে'),
    'text' => $raw('When a package ends, nothing is deleted without telling you. Old records can still be opened and downloaded.', 'প্যাকেজ শেষ হলেও না জানিয়ে কিছু মোছা হয় না। পুরোনো সব তথ্য দেখা ও নামানো যায়।')]];
$picturePart = fn (string $image, string $side, array $heading, array $body, array $points = []) => ['type' => 'media_text', 'data' => [
    'background' => $side === 'right' ? 'surface' : 'paper', 'heading' => $heading, 'body' => $raw("<p>{$body['en']}</p>", "<p>{$body['bn']}</p>"), 'points' => $points, 'image' => $picture($image), 'image_whole' => true, 'image_side' => $side]];
$attendance = $picturePart('attendance', 'right', $raw('The register you know, on the phone', 'চেনা হাজিরা খাতা, এবার ফোনে'), $raw('Everybody counts as present. Touch only those who are absent.', 'সবাই উপস্থিত ধরা থাকে। শুধু যারা আসেনি তাদের ঘরে চাপ দিন।'),
    [$line('Works without internet', 'নেট ছাড়াও চলে'), $line('The guardian gets a notification', 'অভিভাবকের ফোনে নোটিফিকেশন যায়')]);
$marks = $picturePart('marks', 'left', $raw('Marks as in Excel', 'Excel-এর মতো নম্বর এন্ট্রি'), $raw('Go from cell to cell with the keyboard. Each number is saved at once, and one above the full marks is stopped.', 'কিবোর্ডে এক ঘর থেকে আরেক ঘরে যান। সাথে সাথে সেভ হয়, পূর্ণ নম্বরের বেশি লিখলে আটকায়।'));
$hifz = $picturePart('hifz', 'right', $raw('Thirty paras at a glance', 'এক নজরে ৩০ পারা'), $raw('How many pages are learnt, which para is weak and which was not heard for long.', 'কোন পারার কত পৃষ্ঠা মুখস্থ, কোনটা দুর্বল আর কোনটা অনেক দিন শোনানো হয়নি।'));
$board = $picturePart('board', 'left', $raw('Rooms and times on one board', 'কক্ষ আর সময়, এক বোর্ডে'), $raw('Which room is free, which batch still has seats, and where two classes clash.', 'কোন কক্ষ ফাঁকা, কোন ব্যাচে সিট বাকি আর কোথায় দুই ক্লাস একসাথে পড়েছে।'));

/** One page for advertising. */
$page = function (string $kind, array $title, array $hero, array $sub, array $problems, array $solutions, array $pictures, array $features, array $questions, array $seo) use ($raw, $steps, $keep, $common): array {
    return [
        'title' => $title,
        'blocks' => [
            ['type' => 'hero', 'data' => ['style' => 'centered', 'eyebrow' => $title, 'heading' => $hero, 'subheading' => $sub, 'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#pricing', 'secondary_label' => $raw('See what it does', 'কী কী করে দেখুন'), 'secondary_url' => '#features']],
            ['type' => 'problem_solution', 'data' => ['heading' => $raw('What changes', 'কী বদলাবে'), 'before_label' => $raw('Now', 'এখন'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'), 'problems' => $problems, 'solutions' => $solutions]],
            ...$pictures,
            ['type' => 'features', 'data' => ['anchor' => 'features', 'heading' => $raw('Made for this work', 'এই কাজের জন্যই বানানো'), 'columns' => 3, 'items' => $features]],
            $steps,
            ['type' => 'product_pricing', 'data' => ['license_product_code' => 'geckox-academy', 'kind' => $kind, 'background' => 'surface', 'heading' => $raw('Phone app, cloud or both', 'মোবাইল, ক্লাউড বা দুটোই'), 'subheading' => $raw('Choose the number of students first.', 'আগে শিক্ষার্থীর সংখ্যা বেছে নিন।')]],
            $keep,
            ['type' => 'faq', 'data' => ['heading' => $raw('Questions people ask', 'যা জানতে চান'), 'items' => [...$questions, $common['trial'], $common['offline'], $common['guardian'], $common['end']]]],
        ],
        'seo' => ['title' => $seo[0], 'description' => $seo[1]],
    ];
};

return [
    'product' => [
        'tagline' => $raw('Attendance, fees, results, hifz, funds and batches for kindergartens, schools, madrasas and coaching centres. One app for the office, the teacher and the guardian.',
            'কিন্ডারগার্টেন, স্কুল, মাদ্রাসা ও কোচিংয়ের হাজিরা, ফি, ফল, হিফজ, ফান্ড ও ব্যাচ। অফিস, শিক্ষক আর অভিভাবক, সবার জন্য এক অ্যাপ।'),
        'features' => [
            $item('clipboard-document-check', $raw('Attendance in 30 seconds', '৩০ সেকেন্ডে হাজিরা'), $raw('Touch only the absent ones. Or scan the QR of the ID card with the phone.', 'শুধু অনুপস্থিতদের চাপুন। চাইলে ফোনের ক্যামেরায় আইডি কার্ডের QR স্ক্যান করুন।')),
            $item('banknotes', $raw('Fees and dues without a fight', 'ফি আর বাকির পরিষ্কার হিসাব'), $raw('Months, part payments, advance and siblings on one receipt. Reminders go only to the guardian.', 'কয়েক মাস, আংশিক, আগাম ও ভাইবোনের ফি এক রসিদে। তাগাদা যায় শুধু অভিভাবকের কাছে।')),
            $item('document-text', $raw('Results on time', 'সময়মতো ফল'), $raw('Marks, grades, mark sheets and tabulation by themselves. Published results are locked.', 'নম্বর দিলেই গ্রেড, মার্কশিট ও ট্যাবুলেশন তৈরি। প্রকাশের পর ফল লক থাকে।')),
            $item('book-open', $raw('Hifz para by para', 'পারা ধরে হিফজ'), $raw('Sabak, sat sabak and amokhta, a map of 30 paras, and a list of what must be heard today.', 'সবক, সাত সবক ও আমোখতা, ৩০ পারার মানচিত্র, আর আজ কোন পারা শুনতে হবে তার তালিকা।')),
            $item('scale', $raw('Zakat and lillah kept apart', 'যাকাত ও লিল্লাহ আলাদা'), $raw('Each fund has its own income, spending and balance. Moving money needs two approvals.', 'প্রতি ফান্ডের আয়, ব্যয় ও ব্যালেন্স আলাদা। ফান্ড বদলাতে দুজনের অনুমোদন লাগে।')),
            $item('chart-bar', $raw('The real profit of a batch', 'ব্যাচের আসল লাভ'), $raw('Income less the teacher, sheets, room and advertising. The share of each teacher is counted by itself.', 'আয় থেকে শিক্ষক, শিট, কক্ষ ও বিজ্ঞাপনের খরচ বাদ। শিক্ষকের ভাগ নিজে থেকে হিসাব হয়।')),
            $item('camera', $raw('OMR with the phone', 'ফোনেই OMR দেখা'), $raw('Print your own sheets and read them with the camera, without internet. A doubtful mark is shown to the teacher.', 'নিজের OMR শিট ছাপান, ক্যামেরায় দেখুন, নেট লাগে না। সন্দেহ থাকলে শিক্ষককে জিজ্ঞেস করে।')),
            $item('shield-check', $raw('The child goes home safely', 'শিশু নিরাপদে বাড়ি যায়'), $raw('Pictures of those who may take the child. Anybody else gives a warning at the gate.', 'কে শিশুকে নিতে পারবেন তার ছবি থাকে। অন্য কেউ এলে গেটে সতর্কতা আসে।')),
        ],
        'faqs' => array_values($common),
        'landing' => [
            ['type' => 'problem_solution', 'data' => [
                'heading' => $raw('Ten registers, and still no answer?', 'দশটা খাতা, তবু হিসাব মেলে না?'), 'before_label' => $raw('With registers', 'খাতার হিসাবে'), 'after_label' => $raw('With this software', 'এই সফটওয়্যারে'),
                'problems' => [$line('Who is absent is known at noon', 'কে আসেনি জানতে দুপুর'), $line('Dues are in one book, receipts in another', 'বাকি এক খাতায়, রসিদ আরেক খাতায়'), $line('Mark sheets take a week of nights', 'মার্কশিট বানাতে সপ্তাহজুড়ে রাত জাগা'), $line('Guardians call for every small thing', 'ছোট ছোট কথায় অভিভাবকের ফোন')],
                'solutions' => [$line('The head sees it in the morning', 'প্রধান সকালেই এক পাতায় দেখেন'), $line('Bill, receipt and due in one place', 'বিল, রসিদ আর বাকি এক জায়গায়'), $line('Marks in, mark sheets out', 'নম্বর দিলেই মার্কশিট তৈরি'), $line('Attendance, lessons and dues in the app of the guardian', 'হাজিরা, পড়া ও বাকি অভিভাবকের অ্যাপেই')],
            ]],
            $attendance, $marks, $hifz, $board,
            ['type' => 'product_features', 'data' => ['heading' => $raw('For the head, the teacher and the guardian', 'প্রধান, শিক্ষক আর অভিভাবক, সবার জন্য')]],
            $steps,
            ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('Choose your kind and size', 'ধরন ও শিক্ষার্থীর সংখ্যা বাছুন'), 'subheading' => $raw('Every package has all the features of its kind.', 'প্রতিটি প্যাকেজে সেই ধরনের সব ফিচার থাকে।')]],
            $keep,
            ['type' => 'product_faq', 'data' => []],
            ['type' => 'cta', 'data' => ['style' => 'primary', 'heading' => $raw('Take tomorrow\'s attendance here', 'কালকের হাজিরাটা এখানেই নিয়ে দেখুন'), 'text' => $raw('One class is enough to see the difference.', 'এক শ্রেণিতে চালালেই পার্থক্য বুঝবেন।'),
                'primary_label' => $raw('Start free for 14 days', '১৪ দিন ফ্রি চালান'), 'primary_url' => '#pricing', 'secondary_label' => $raw('See the packages', 'প্যাকেজ দেখুন'), 'secondary_url' => '#pricing']],
        ],
        'seo' => ['title' => $raw('School, madrasa, kindergarten and coaching software for Bangladesh', 'স্কুল, মাদ্রাসা, কিন্ডারগার্টেন ও কোচিং সেন্টারের সফটওয়্যার'),
            'description' => $raw('Attendance, fees, results, hifz, funds, batches and a guardian app in Bangla. Phone app and cloud, works offline. 14 days free.', 'হাজিরা, ফি, ফল, হিফজ, ফান্ড, ব্যাচ ও অভিভাবকের অ্যাপ, সব বাংলায়। মোবাইল ও কম্পিউটারে, নেট ছাড়াও চলে। ১৪ দিন ফ্রি।')],
    ],
    'pages' => [
        'kindergarten-software' => $page('kg', $raw('Kindergarten software', 'কিন্ডারগার্টেন সফটওয়্যার'),
            $raw('Parents know how the day went', 'শিশুর দিনটা কেমন গেল, মা-বাবা জানেন'), $raw('Safe hand-over, the day of the child, allergies, fees and results in one app.', 'নিরাপদ হস্তান্তর, শিশুর দিন, অ্যালার্জির সতর্কতা, ফি ও ফল, সব এক অ্যাপে।'),
            [$line('Someone new comes to take the child, and nobody is sure', 'নতুন কেউ শিশুকে নিতে এলে কেউ নিশ্চিত নয়'), $line('The allergy is written in an old file', 'অ্যালার্জির কথা পুরোনো ফাইলে পড়ে আছে'), $line('Parents ask every evening what the child ate', 'বাচ্চা কী খেল, রোজ সন্ধ্যায় একই ফোন')],
            [$line('Pictures of those who may come, and a one-time PIN', 'কে নিতে পারবেন তার ছবি, সাথে এককালীন পিন'), $line('A warning on the screen of the class teacher', 'শ্রেণি শিক্ষকের স্ক্রিনেই সতর্কতা'), $line('Food, sleep, mood and a small note in the app', 'খাওয়া, ঘুম, মেজাজ আর ছোট নোট অ্যাপেই')],
            [$attendance],
            [$item('shield-check', $raw('Safe hand-over', 'নিরাপদ হস্তান্তর'), $raw('A warning when somebody without permission comes.', 'অনুমতি নেই এমন কেউ এলে সতর্কতা।')), $item('star', $raw('Skills with stars', 'তারকা দিয়ে দক্ষতা'), $raw('Language, numbers, drawing and friends, without marks.', 'ভাষা, সংখ্যা, আঁকা ও মেলামেশা, নম্বর ছাড়া।')), $item('photo', $raw('Album of the child', 'শিশুর অ্যালবাম'), $raw('Drawings and work, only for the own guardian.', 'আঁকা ও কাজের ছবি, শুধু নিজের অভিভাবকের জন্য।'))],
            [$common['excel']],
            [$raw('Kindergarten management software in Bangla', 'কিন্ডারগার্টেন ম্যানেজমেন্ট সফটওয়্যার, বাংলায়'), $raw('Safe hand-over, daily report, attendance, fees and results for kindergartens in Bangladesh. 14 days free.', 'নিরাপদ হস্তান্তর, শিশুর দিনের খবর, হাজিরা, ফি ও ফল। মোবাইল ও কম্পিউটারে। ১৪ দিন ফ্রি।')]),
        'school-management-software' => $page('school', $raw('School software', 'স্কুল সফটওয়্যার'),
            $raw('From attendance to mark sheet, in one place', 'হাজিরা থেকে মার্কশিট, সব এক জায়গায়'), $raw('Teachers on the phone, the office on a computer, guardians in the app.', 'শিক্ষক মোবাইলে, অফিস কম্পিউটারে, অভিভাবক অ্যাপে।'),
            [$line('A teacher is absent and the class sits empty', 'শিক্ষক আসেননি, ক্লাস ফাঁকা পড়ে আছে'), $line('Nobody knows who has not given the marks', 'কে এখনো নম্বর দেননি কেউ জানে না'), $line('The committee asks for accounts and the search begins', 'কমিটি হিসাব চাইলে খোঁজ শুরু হয়')],
            [$line('Free teachers are listed for the class', 'কোন শিক্ষক ফাঁকা আছেন তার তালিকা'), $line('Missing marks by subject and teacher', 'বিষয় ও শিক্ষক ধরে বাকি নম্বরের তালিকা'), $line('The month on one page, ready to print', 'এক পাতায় মাসের আয়-ব্যয়, ছাপানোর মতো')],
            [$attendance, $marks],
            [$item('document-text', $raw('Ready assessment', 'রেডি মূল্যায়ন'), $raw('Primary, GPA 5 or your own. Everything can be changed.', 'প্রাথমিক, GPA ৫ বা নিজের তৈরি। সব বদলানো যায়।')), $item('banknotes', $raw('Fees and receipts', 'ফি ও রসিদ'), $raw('Discounts, part payments and siblings together.', 'ছাড়, আংশিক ও ভাইবোনের ফি একসাথে।')), $item('globe-alt', $raw('Your own website', 'নিজের ওয়েবসাইট'), $raw('Notices, teachers, admission and results without code.', 'নোটিশ, শিক্ষক, ভর্তি ও ফল, কোড ছাড়াই।'))],
            [$common['excel'], $common['two']],
            [$raw('School management software for Bangladesh', 'স্কুল ম্যানেজমেন্ট সফটওয়্যার, বাংলায়'), $raw('Attendance, fees, exams, mark sheets, accounts and a guardian app for schools. 14 days free.', 'হাজিরা, ফি, পরীক্ষা, মার্কশিট, হিসাব ও অভিভাবকের অ্যাপ। নেট ছাড়াও চলে। ১৪ দিন ফ্রি।')]),
        'madrasa-management-software' => $page('madrasa', $raw('Madrasa software', 'মাদ্রাসা সফটওয়্যার'),
            $raw('Hifz, kitab and funds, each in its own place', 'হিফজ, কিতাব আর ফান্ড, যার যার জায়গায়'), $raw('For Alia, Qawmi, Hifz and Noorani madrasas, in your own words.', 'আলিয়া, কওমি, হিফজ ও নূরানী মাদ্রাসার জন্য, আপনাদের চেনা শব্দে।'),
            [$line('A para was not heard for months, and nobody noticed', 'এক পারা কয়েক মাস শোনানো হয়নি, কেউ খেয়াল করেনি'), $line('Zakat and general money in one box', 'যাকাত আর সাধারণ টাকা এক বাক্সে'), $line('The cook asks how many will eat', 'বাবুর্চি জিজ্ঞেস করেন, আজ কতজন খাবে')],
            [$line('Today\'s paras to hear, by student', 'আজ কার কোন পারা শুনতে হবে তার তালিকা'), $line('A separate ledger for each fund', 'প্রতি ফান্ডের আলাদা খাতা'), $line('The number of meals is counted by itself', 'কত জনের রান্না, নিজে থেকে গোনা')],
            [$hifz, $attendance],
            [$item('book-open', $raw('Fast hifz entry', 'দ্রুত হিফজ এন্ট্রি'), $raw('Yesterday\'s sabak comes by itself. Works offline.', 'আগের দিনের সবক নিজে থেকে আসে। নেট ছাড়াও চলে।')), $item('scale', $raw('Funds and donors', 'ফান্ড ও দাতা'), $raw('Collect in the field and give the receipt at once. The rules of each fund are yours to set.', 'মাঠে দান নিয়ে সাথে সাথে রসিদ দিন। কোন ফান্ড কোথায় খরচ হবে, নিয়ম আপনারাই ঠিক করবেন।')), $item('home-modern', $raw('Boarding and meals', 'আবাসিক ও মিল'), $raw('Rooms, meals, leave and pocket money.', 'কক্ষ, মিল, ছুটি ও পকেট মানির হিসাব।'))],
            [$common['excel']],
            [$raw('Madrasa management software: hifz, kitab, funds', 'মাদ্রাসা ম্যানেজমেন্ট সফটওয়্যার: হিফজ, কিতাব ও ফান্ড'), $raw('Hifz map of 30 paras, results, separate funds, donations, boarding and meals for madrasas. 14 days free.', '৩০ পারার হিফজ মানচিত্র, ফল, আলাদা ফান্ড, দান, আবাসিক ও মিল। নেট ছাড়াও চলে। ১৪ দিন ফ্রি।')]),
        'coaching-management-software' => $page('coaching', $raw('Coaching software', 'কোচিং সেন্টার সফটওয়্যার'),
            $raw('Which batch really makes money?', 'কোন ব্যাচে আসলে লাভ হচ্ছে?'), $raw('Batches, leads, fees, share of teachers and OMR for centres and for a teacher alone.', 'ব্যাচ, ভর্তির খোঁজ, ফি, শিক্ষকের ভাগ ও OMR। বড় সেন্টার বা একক শিক্ষক, দুজনের জন্যই।'),
            [$line('Somebody called about admission, and nobody called back', 'ভর্তির জন্য ফোন করেছিল, পরে কেউ আর খোঁজ নেয়নি'), $line('The share of the teacher is counted again and again', 'শিক্ষকের ভাগ বারবার গুনতে হয়'), $line('Half-empty batches in busy rooms', 'কক্ষ ব্যস্ত, অথচ ব্যাচ অর্ধেক খালি')],
            [$line('Whom to call today, on the first screen', 'আজ কাকে ফোন করতে হবে, প্রথম স্ক্রিনেই'), $line('The share follows the money received', 'আদায় হলেই শিক্ষকের ভাগ হিসাব'), $line('Free rooms and seats on one board', 'ফাঁকা কক্ষ ও সিট এক বোর্ডে')],
            [$board],
            [$item('users', $raw('Several batches, one bill', 'কয়েক ব্যাচ, এক বিল'), $raw('Attendance and results of each batch stay apart.', 'প্রতি ব্যাচের হাজিরা ও ফল আলাদা থাকে।')), $item('camera', $raw('OMR with the phone', 'ফোনেই OMR দেখা'), $raw('30, 50 or 100 questions, sets and negative marks, offline.', '৩০, ৫০ বা ১০০ প্রশ্ন, সেট ও নেগেটিভ মার্ক, নেট ছাড়াই।')), $item('megaphone', $raw('Where admissions come from', 'কোথা থেকে ভর্তি আসে'), $raw('Facebook, poster or referral, and the cost of each admission.', 'Facebook, পোস্টার না রেফারেল, আর ভর্তি প্রতি বিজ্ঞাপনের খরচ।'))],
            [$common['two']],
            [$raw('Coaching centre management software for Bangladesh', 'কোচিং সেন্টার ম্যানেজমেন্ট সফটওয়্যার, বাংলায়'), $raw('Batches, leads, fees, share of teachers, OMR and profit of each batch. 14 days free.', 'ব্যাচ, লিড, ফি, শিক্ষকের ভাগ, ফোনে OMR ও প্রতি ব্যাচের লাভ। ১৪ দিন ফ্রি।')]),
    ],
];
