<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/** Gives each main page its own search title and description. Only fills what an admin has not written yet. */
return new class extends Migration
{
    public function up(): void
    {
        $copy = [
            'studio' => [
                ['en' => 'Performance marketing: Meta, Google and TikTok ads', 'bn' => 'পারফরম্যান্স মার্কেটিং: Meta, Google ও TikTok বিজ্ঞাপন'],
                ['en' => 'GeckoX Studio plans, runs and measures Meta, Google and TikTok ad campaigns for businesses in Bangladesh, with server-side tracking so every sale is counted.',
                    'bn' => 'GeckoX স্টুডিও বাংলাদেশের ব্যবসার জন্য Meta, Google ও TikTok বিজ্ঞাপন পরিকল্পনা, পরিচালনা ও পরিমাপ করে। সার্ভার-সাইড ট্র্যাকিংয়ের কারণে প্রতিটি বিক্রি হিসাবে আসে।'],
            ],
            'technology' => [
                ['en' => 'Websites, apps and business software', 'bn' => 'ওয়েবসাইট, অ্যাপ ও ব্যবসার সফটওয়্যার'],
                ['en' => 'GeckoX Technology builds fast websites, mobile apps and ready-to-use software for shops, pharmacies, schools and growing companies in Bangladesh.',
                    'bn' => 'GeckoX টেকনোলজি দোকান, ফার্মেসি, স্কুল ও বেড়ে ওঠা প্রতিষ্ঠানের জন্য দ্রুত ওয়েবসাইট, মোবাইল অ্যাপ ও তৈরি সফটওয়্যার বানায়।'],
            ],
            'pricing' => [
                ['en' => 'Pricing for ads, websites and software', 'bn' => 'বিজ্ঞাপন, ওয়েবসাইট ও সফটওয়্যারের দাম'],
                ['en' => 'Clear starting prices for ad management, websites and GeckoX software. Pay with bKash, Nagad, cards or bank transfer through EPS.',
                    'bn' => 'বিজ্ঞাপন পরিচালনা, ওয়েবসাইট ও GeckoX সফটওয়্যারের স্পষ্ট শুরুর দাম। bKash, Nagad, কার্ড বা ব্যাংকের মাধ্যমে EPS দিয়ে পরিশোধ করুন।'],
            ],
            'about' => [
                ['en' => 'About us: marketing and technology in Mymensingh', 'bn' => 'আমাদের সম্পর্কে: ময়মনসিংহের মার্কেটিং ও টেকনোলজি প্রতিষ্ঠান'],
                ['en' => 'GeckoX is a registered company in Mymensingh, Bangladesh, with two teams: Studio for performance marketing and Technology for websites, apps and software.',
                    'bn' => 'GeckoX ময়মনসিংহের একটি নিবন্ধিত প্রতিষ্ঠান। এর দুটি দল: পারফরম্যান্স মার্কেটিংয়ের জন্য স্টুডিও, আর ওয়েবসাইট, অ্যাপ ও সফটওয়্যারের জন্য টেকনোলজি।'],
            ],
            'contact' => [
                ['en' => 'Contact us: call, WhatsApp or visit', 'bn' => 'যোগাযোগ: ফোন, হোয়াটসঅ্যাপ বা সরাসরি অফিসে'],
                ['en' => 'Talk to GeckoX about ads, a website or software. Call or WhatsApp us, send an e-mail, or visit our office in Gohalikandi, Mymensingh.',
                    'bn' => 'বিজ্ঞাপন, ওয়েবসাইট বা সফটওয়্যার নিয়ে GeckoX-এর সাথে কথা বলুন। ফোন বা হোয়াটসঅ্যাপ করুন, ইমেইল পাঠান, অথবা গোহালিকান্দি, ময়মনসিংহে আমাদের অফিসে আসুন।'],
            ],
            'faq' => [
                null,
                ['en' => 'Answers about our services, payments, software licenses, renewals and support, in one place.',
                    'bn' => 'আমাদের সেবা, পেমেন্ট, সফটওয়্যার লাইসেন্স, রিনিউ ও সাপোর্ট নিয়ে প্রশ্নের উত্তর, এক জায়গায়।'],
            ],
            'studio/pricing' => [
                ['en' => 'Ad management pricing', 'bn' => 'বিজ্ঞাপন পরিচালনার দাম'],
                ['en' => 'Monthly packages for Meta, Google and TikTok ad management, what each one includes, and how billing works.',
                    'bn' => 'Meta, Google ও TikTok বিজ্ঞাপন পরিচালনার মাসিক প্যাকেজ, প্রতিটিতে কী থাকে, আর বিল কীভাবে হয়।'],
            ],
            'technology/pricing' => [
                ['en' => 'Website and software pricing', 'bn' => 'ওয়েবসাইট ও সফটওয়্যারের দাম'],
                ['en' => 'Starting prices for websites, apps and GeckoX software licenses, with renewal prices and the support that comes with each.',
                    'bn' => 'ওয়েবসাইট, অ্যাপ ও GeckoX সফটওয়্যার লাইসেন্সের শুরুর দাম, রিনিউয়ের দাম এবং প্রতিটির সাথে কী সাপোর্ট থাকে।'],
            ],
            'get-a-quote' => [
                null,
                ['en' => 'Tell us what you need and get a fixed price with the scope written down, so you know exactly what you pay for.',
                    'bn' => 'কী দরকার জানান, কাজের পরিধি লিখে নির্দিষ্ট দাম পাবেন। কীসের জন্য টাকা দিচ্ছেন তা আগেই পরিষ্কার থাকবে।'],
            ],
            'cost-calculator' => [
                ['en' => 'Website and marketing cost calculator', 'bn' => 'ওয়েবসাইট ও মার্কেটিং খরচের হিসাব'],
                ['en' => 'Estimate what a website, app or ad campaign will cost before you talk to us, then ask for a fixed quote.',
                    'bn' => 'আমাদের সাথে কথা বলার আগেই ওয়েবসাইট, অ্যাপ বা বিজ্ঞাপনের আনুমানিক খরচ দেখে নিন, তারপর নির্দিষ্ট দাম চেয়ে নিন।'],
            ],
            'privacy-policy' => [null, ['en' => 'How GeckoX collects, uses and protects your personal information.', 'bn' => 'GeckoX কীভাবে আপনার ব্যক্তিগত তথ্য সংগ্রহ, ব্যবহার ও সুরক্ষিত রাখে।']],
            'terms' => [null, ['en' => 'The terms that apply when you use the GeckoX website, buy our software or hire our services.', 'bn' => 'GeckoX ওয়েবসাইট ব্যবহার, সফটওয়্যার কেনা বা সেবা নেওয়ার ক্ষেত্রে প্রযোজ্য শর্তাবলি।']],
            'refund-policy' => [null, ['en' => 'When and how GeckoX refunds payments for software and services.', 'bn' => 'সফটওয়্যার ও সেবার পেমেন্ট GeckoX কখন ও কীভাবে ফেরত দেয়।']],
        ];

        foreach ($copy as $slug => [$title, $description]) {
            $page = Page::where('slug', $slug)->first();
            if (! $page) {
                continue;
            }
            $seo = (array) $page->seo;
            if ($title && empty(array_filter((array) ($seo['title'] ?? [])))) {
                $seo['title'] = $title;
            }
            if (empty(array_filter((array) ($seo['description'] ?? [])))) {
                $seo['description'] = $description;
            }
            $page->forceFill(['seo' => $seo])->saveQuietly();
        }
    }

    public function down(): void {}
};
