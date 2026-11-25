<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Post;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    protected function t(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    public function run(): void
    {
        $faqs = [
            ['general', 'What is the difference between GeckoX Studio and GeckoX Technology?', 'GeckoX স্টুডিও আর GeckoX টেকনোলজির পার্থক্য কী?',
                'Studio runs your marketing: ads on Meta, Google and TikTok, content and strategy. Technology builds software: websites, apps, custom systems and our own subscription products. You can hire one or both; when it is both, one person coordinates.',
                'স্টুডিও আপনার মার্কেটিং চালায়: মেটা, গুগল ও টিকটকে অ্যাড, কনটেন্ট আর স্ট্র্যাটেজি। টেকনোলজি সফটওয়্যার বানায়: ওয়েবসাইট, অ্যাপ, কাস্টম সিস্টেম আর আমাদের নিজস্ব সাবস্ক্রিপশন প্রোডাক্ট। একটা বা দুটোই নিতে পারেন; দুটো নিলে একজনই সমন্বয় করবেন।'],
            ['general', 'Do you work with clients outside Bangladesh?', 'বাংলাদেশের বাইরের ক্লায়েন্টদের সাথে কাজ করেন?',
                'Yes. We work in English, invoice in USD on request and keep meetings within your working hours.',
                'হ্যাঁ। আমরা ইংরেজিতে কাজ করি, চাইলে USD-তে ইনভয়েস দিই আর আপনার অফিস সময়ের মধ্যেই মিটিং রাখি।'],
            ['general', 'How do we start?', 'কীভাবে শুরু করব?',
                'Book a free 30-minute call or send a message. We reply within one business day with questions, then a written plan and a fixed quote.',
                'ফ্রি ৩০ মিনিটের কল বুক করুন বা মেসেজ পাঠান। এক কর্মদিবসের মধ্যে কিছু প্রশ্নসহ উত্তর দেব, তারপর লিখিত প্ল্যান আর নির্দিষ্ট কোটেশন।'],
            ['billing', 'How do I receive my license key?', 'লাইসেন্স কী কীভাবে পাব?',
                'Right after payment, on the order page and by email. Online payments are instant; manual bKash or Nagad payments are verified within a few working hours.',
                'পেমেন্টের সাথে সাথেই, অর্ডার পেজে আর ইমেইলে। অনলাইন পেমেন্টে তাৎক্ষণিক; ম্যানুয়াল বিকাশ বা নগদ পেমেন্ট কয়েক কর্মঘণ্টার মধ্যে যাচাই করা হয়।'],
            ['billing', 'Which payment methods do you accept?', 'কোন কোন পদ্ধতিতে পেমেন্ট করা যায়?',
                'bKash, Nagad, Rocket, Visa, Mastercard, Amex and internet banking through EPS, or a manual bKash/Nagad transfer.',
                'EPS-এর মাধ্যমে বিকাশ, নগদ, রকেট, ভিসা, মাস্টারকার্ড, অ্যামেক্স আর ইন্টারনেট ব্যাংকিং, অথবা ম্যানুয়াল বিকাশ/নগদ ট্রান্সফার।'],
            ['billing', 'How do renewals work?', 'রিনিউ কীভাবে করব?',
                'Log in to your account and press Renew on the order. Your existing key keeps working and its end date moves forward.',
                'অ্যাকাউন্টে লগইন করে অর্ডারের পাশে Renew চাপুন। আগের কী-ই চলবে, শুধু মেয়াদ বাড়বে।'],
            ['billing', 'Can I move my license to a new computer?', 'নতুন কম্পিউটারে লাইসেন্স সরাতে পারব?',
                'Yes. Deactivate it from the app or ask support, and activate it on the new device.',
                'হ্যাঁ। অ্যাপ থেকে ডিঅ্যাক্টিভেট করুন বা সাপোর্টকে বলুন, তারপর নতুন ডিভাইসে অ্যাক্টিভেট করুন।'],
        ];
        foreach ($faqs as $i => [$group, $qEn, $qBn, $aEn, $aBn]) {
            Faq::updateOrCreate(['question->en' => $qEn], ['group' => $group, 'question' => $this->t($qEn, $qBn), 'answer' => $this->t($aEn, $aBn), 'sort' => $i]);
        }

        $ads = Category::updateOrCreate(['slug' => 'advertising'], ['name' => $this->t('Advertising', 'বিজ্ঞাপন'), 'type' => 'post', 'sort' => 1]);
        Category::updateOrCreate(['slug' => 'software'], ['name' => $this->t('Software', 'সফটওয়্যার'), 'type' => 'post', 'sort' => 2]);

        Post::updateOrCreate(['slug' => 'meta-pixel-and-conversions-api'], [
            'category_id' => $ads->id, 'status' => 'published', 'published_at' => now()->subDays(3), 'tags' => ['meta-ads', 'tracking'],
            'title' => $this->t('Why your Meta ads need both the Pixel and the Conversions API', 'মেটা অ্যাডে কেন পিক্সেল আর কনভার্সন API দুটোই লাগে'),
            'excerpt' => $this->t('Browsers block more tracking every year. Sending the same event from your server fills the gap, as long as you de-duplicate it.', 'ব্রাউজার প্রতি বছর আরও বেশি ট্র্যাকিং ব্লক করছে। একই ইভেন্ট সার্ভার থেকেও পাঠালে ফাঁকটা পূরণ হয়, যদি ডুপ্লিকেট ঠিকমতো সামলানো যায়।'),
            'body' => $this->t(
                '<p>If you only use the Meta Pixel, some of your sales never reach Ads Manager. Ad blockers, Safari and in-app browsers drop a share of browser events, and the algorithm optimises on whatever it can see.</p><h2>What the Conversions API adds</h2><p>The Conversions API sends the same event from your server. It is not blocked by the browser, and it can include details the browser does not have, such as a hashed phone number from the order form.</p><h2>The part people get wrong</h2><p>Send the event twice and Meta counts it twice, unless both copies carry the same <code>event_id</code>. On this website every Lead and Purchase is fired from the browser and the server with one shared ID, so it is counted once.</p><ul><li>Use the same event name on both sides.</li><li>Pass the same event ID.</li><li>Check Events Manager → Test events before going live.</li></ul>',
                '<p>শুধু মেটা পিক্সেল ব্যবহার করলে আপনার কিছু বিক্রি কখনো অ্যাডস ম্যানেজারে পৌঁছায় না। অ্যাড ব্লকার, সাফারি আর অ্যাপের ভেতরের ব্রাউজার কিছু ইভেন্ট হারিয়ে ফেলে, আর অ্যালগরিদম যা দেখে তার ওপরই অপ্টিমাইজ করে।</p><h2>কনভার্সন API কী যোগ করে</h2><p>কনভার্সন API একই ইভেন্ট আপনার সার্ভার থেকে পাঠায়। ব্রাউজার এটা ব্লক করতে পারে না, আর অর্ডার ফর্মের ফোন নম্বরের মতো তথ্য (হ্যাশ করে) এতে যোগ করা যায়।</p><h2>যেখানে বেশিরভাগ ভুল হয়</h2><p>একই ইভেন্ট দুবার পাঠালে মেটা দুবারই গোনে, যদি না দুটোতেই একই <code>event_id</code> থাকে। এই ওয়েবসাইটে প্রতিটি Lead আর Purchase ব্রাউজার ও সার্ভার দুদিক থেকে একই আইডি দিয়ে যায়, তাই একবারই গোনা হয়।</p><ul><li>দুদিকে একই ইভেন্টের নাম দিন।</li><li>একই ইভেন্ট আইডি পাঠান।</li><li>লাইভে যাওয়ার আগে Events Manager → Test events-এ যাচাই করুন।</li></ul>'),
        ]);
    }
}
