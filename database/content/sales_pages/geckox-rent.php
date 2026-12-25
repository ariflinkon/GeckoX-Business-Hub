<?php

return [
    'name' => ['House Rent Management System', 'বাড়ি ভাড়া ম্যানেজমেন্ট সিস্টেম'],
    'tagline' => ['Who has paid, who has not, how much cash the caretaker holds. See it all on your phone, wherever you are.', 'কে ভাড়া দিয়েছে, কার বাকি, কেয়ারটেকারের হাতে কত টাকা। যেখানেই থাকুন, সব দেখুন নিজের ফোনে।'],
    'problem' => [
        'heading' => ['The building is yours. Is the account in your hands?', 'বাড়ি আপনার। হিসাবটাও কি আপনার হাতে?'],
        'before' => ['With khata and caretaker', 'খাতা আর কেয়ারটেকারের ভরসায়'],
        'problems' => [
            ['The caretaker has taken the rent, but when will you get it?', 'কেয়ারটেকার ভাড়া তুলেছে, কিন্তু আপনার হাতে আসবে কবে?'],
            ['Every month the bills for rent, power, gas and water are made by hand', 'প্রতি মাসে ভাড়া, বিদ্যুৎ, গ্যাস, পানির বিল হাতে বানাতে হয়'],
            ['Nobody remembers how much was due from last month', 'গত মাসের কত বাকি ছিল, কারও মনে নেই'],
            ['The tenant says "I paid", and there is no receipt', 'ভাড়াটিয়া বলে "দিয়ে দিয়েছি", অথচ রসিদ নেই'],
            ['At tax time you search through a year of papers', 'ট্যাক্সের সময় সারা বছরের কাগজ খুঁজতে হয়'],
        ],
        'solutions' => [
            ['You see how much cash is with the caretaker, and since when', 'কেয়ারটেকারের হাতে কত টাকা, কবে থেকে, আপনি দেখতে পান'],
            ['All bills of the building in one click', 'এক ক্লিকে পুরো বাড়ির সব বিল'],
            ['Old dues come forward into the new bill by themselves', 'পুরোনো বাকি নিজে থেকেই নতুন বিলে যোগ হয়'],
            ['The receipt goes to the tenant at once', 'টাকা নিলেই ভাড়াটিয়ার কাছে রসিদ'],
            ['The tax file from July to June is ready to print', 'জুলাই থেকে জুনের ট্যাক্স ফাইল ছাপার জন্য তৈরি'],
        ],
    ],
    'show' => [
        ['cash', ['Cash is no longer lost on the way', 'মাঝপথে টাকার হিসাব আর হারাবে না'], ['The money stays in the caretaker\'s name until it is handed over and you confirm. Everybody knows who holds how much.', 'টাকা বুঝিয়ে দিয়ে আপনি নিশ্চিত না করা পর্যন্ত সেটা কেয়ারটেকারের নামেই থাকে। কার হাতে কত, সবার কাছে পরিষ্কার।'], [
            ['The caretaker works with a link and a PIN, no account needed', 'কেয়ারটেকার লিংক আর PIN দিয়েই কাজ করেন, অ্যাকাউন্ট লাগে না'],
            ['A caretaker never sees your profit or bank balance', 'আপনার লাভ বা ব্যাংকের টাকা কেয়ারটেকার দেখেন না'],
        ]],
        ['floors', ['The whole building at a glance', 'পুরো বাড়ি এক নজরে'], ['Floor by floor: which flat has paid, which has dues, which is empty.', 'তলা ধরে দেখুন কোন ফ্ল্যাট ভাড়া দিয়েছে, কার বাকি, কোনটা খালি।'], []],
        ['tax', ['Tax time without a headache', 'ট্যাক্সের সময় আর দুশ্চিন্তা নয়'], ['Rent by month, costs and holding tax in one PDF and Excel. Hand it to your tax lawyer.', 'মাস ধরে ভাড়া, খরচ ও হোল্ডিং ট্যাক্স এক PDF ও Excel-এ। সরাসরি আপনার আয়কর আইনজীবীর হাতে দিন।'], []],
    ],
    'middle' => ['rent_sample'],
    'features' => ['From the first of the month to the tax file', 'মাসের প্রথম দিন থেকে ট্যাক্স ফাইল পর্যন্ত'],
    'gallery' => [
        ['bills', 'The bills of the month', 'মাসের সব বিল'],
        ['dues', 'Who owes how much, and since when', 'কার কত বাকি, কবে থেকে'],
        ['final', 'The last account when a tenant leaves: deposit and dues settled', 'ভাড়াটিয়া চলে গেলে শেষ হিসাব: জামানত ও বাকি সমন্বয়'],
    ],
    'invented' => ['Real screens, with an invented building', 'আসল স্ক্রিন, বানানো বাড়ি'],
    'steps' => [
        ['home-modern', ['Add your building', 'বাড়ির তথ্য দিন'], ['Floors, units and tenants, by hand or from Excel.', 'তলা, ইউনিট ও ভাড়াটিয়া, হাতে লিখে বা Excel থেকে।']],
        ['document-text', ['Make the bills', 'বিল বানান'], ['One click for all units.', 'এক ক্লিকে সব ইউনিটের বিল।']],
        ['banknotes', ['Take the rent', 'ভাড়া নিন'], ['The receipt goes out and the account is up to date.', 'রসিদ চলে যায়, হিসাবও সাথে সাথে মেলে।']],
    ],
    'pricing' => ['Pick a package by the number of units', 'ইউনিটের সংখ্যা দেখে প্যাকেজ নিন', 'For one house, for several, or for a rent collection business.', 'নিজের একটি বাড়ি, কয়েকটি বাড়ি, নাকি ভাড়া তোলার ব্যবসা, সবার জন্য আলাদা প্যাকেজ।'],
    'cta' => ['Make next month\'s bills here', 'আগামী মাসের বিল এখানেই বানিয়ে দেখুন', 'Put in one building and see the difference in 14 days.', 'একটি বাড়ির তথ্য দিন, ১৪ দিনেই তফাতটা নিজে দেখুন।'],
];
