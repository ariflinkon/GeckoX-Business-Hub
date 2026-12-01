<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Starter segments and automations (automations stay off until switched on in Admin → Marketing).
    public function up(): void
    {
        $now = now();
        $j = fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE);

        if (! DB::table('segments')->exists()) {
            DB::table('segments')->insert([
                ['name' => 'Everyone who agreed to get offers', 'rules' => $j(['consent' => 'opted_in']), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Customers (news about what they bought)', 'rules' => $j(['consent' => 'customers', 'bought' => 'yes']), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Subscribers who have not bought yet', 'rules' => $j(['consent' => 'opted_in', 'bought' => 'no']), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Customers quiet for 6 months', 'rules' => $j(['consent' => 'customers', 'no_order_days' => 180]), 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('automations')->exists()) {
            return;
        }
        $row = fn (string $name, string $trigger, int $days, array $subject, array $body) => [
            'name' => $name, 'trigger' => $trigger, 'delay_days' => $days, 'channel' => 'email', 'is_active' => false,
            'subject' => $j($subject), 'body' => $j($body), 'sms_text' => null, 'created_at' => $now, 'updated_at' => $now,
        ];

        DB::table('automations')->insert([
            $row('Welcome', 'welcome', 0,
                ['en' => 'Welcome to GeckoX', 'bn' => 'GeckoX-এ স্বাগতম'],
                [
                    'en' => '<p>Hi {name},</p><p>Thanks for joining. We build business software for Bangladesh: cloud apps, desktop software, mobile apps and Excel tools, plus design and development services.</p><p>From now on you will hear from us when a product gets a useful update or when there is an offer worth knowing about. Not more than that.</p><p><a href="/products">See the software</a></p><p>Questions? Just reply to this e-mail; a person reads every reply.</p>',
                    'bn' => '<p>{name}, স্বাগতম!</p><p>যোগ দেওয়ার জন্য ধন্যবাদ। আমরা বাংলাদেশের ব্যবসার জন্য সফটওয়্যার বানাই: ক্লাউড অ্যাপ, ডেস্কটপ সফটওয়্যার, মোবাইল অ্যাপ ও Excel টুল, সাথে ডিজাইন ও ডেভেলপমেন্ট সার্ভিস।</p><p>কোনো প্রোডাক্টে কাজের আপডেট এলে বা জানার মতো অফার থাকলে তবেই আমরা ইমেইল করব, এর বেশি না।</p><p><a href="/products">সফটওয়্যারগুলো দেখুন</a></p><p>কোনো প্রশ্ন থাকলে এই ইমেইলের উত্তর দিন, প্রতিটা উত্তর একজন মানুষ পড়েন।</p>',
                ]),
            $row('Three days after a purchase', 'after_purchase', 3,
                ['en' => 'Is everything working?', 'bn' => 'সব ঠিকঠাক চলছে তো?'],
                [
                    'en' => '<p>Hi {name},</p><p>A few days ago you bought from us, so we wanted to check: is the software installed and working the way you need?</p><p>Your licence key, downloads and invoices are always in your account. From there you can also move the licence to another computer.</p><p><a href="/account">Open my account</a></p><p>If anything is unclear, reply to this e-mail and we will help you set it up.</p>',
                    'bn' => '<p>{name}, কেমন আছেন?</p><p>কয়েক দিন আগে আপনি আমাদের কাছ থেকে কিনেছেন, তাই জানতে চাইছি: সফটওয়্যারটা ইনস্টল হয়েছে আর আপনার কাজমতো চলছে তো?</p><p>লাইসেন্স কী, ডাউনলোড আর ইনভয়েস সবসময় আপনার অ্যাকাউন্টে থাকে। সেখান থেকে লাইসেন্স অন্য কম্পিউটারেও সরাতে পারবেন।</p><p><a href="/account">আমার অ্যাকাউন্ট খুলুন</a></p><p>কোথাও আটকে গেলে এই ইমেইলের উত্তর দিন, আমরা সেটআপ করে দেব।</p>',
                ]),
            $row('Win back after 6 months', 'win_back', 180,
                ['en' => 'What is new since your last order', 'bn' => 'আপনার শেষ অর্ডারের পর যা নতুন এসেছে'],
                [
                    'en' => '<p>Hi {name},</p><p>It has been a while since your last order, and our software has moved on since then: new features, fixes and a few new products.</p><p><a href="/products">See what is new</a></p><p>If something did not work out last time, tell us by replying. We would rather fix it than lose you.</p>',
                    'bn' => '<p>{name}, অনেক দিন হলো!</p><p>আপনার শেষ অর্ডারের পর আমাদের সফটওয়্যারে অনেক কিছু বদলেছে: নতুন ফিচার, ঠিক করা সমস্যা আর কয়েকটা নতুন প্রোডাক্ট।</p><p><a href="/products">নতুন কী এসেছে দেখুন</a></p><p>আগেরবার কিছু ঠিকমতো না চললে এই ইমেইলের উত্তরে জানান। আপনাকে হারানোর চেয়ে সমস্যাটা ঠিক করাই আমাদের কাছে ভালো।</p>',
                ]),
        ]);
    }

    public function down(): void
    {
        // Starter rows may have been edited; leave them.
    }
};
