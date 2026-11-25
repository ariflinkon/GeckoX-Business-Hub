# ওয়েবসাইট ↔ লাইসেন্স ড্যাশবোর্ড সংযোগ

ওয়েবসাইট আর লাইসেন্স ড্যাশবোর্ড (license.geckox.net) আলাদা অ্যাপ, আলাদা ডাটাবেস। ওয়েবসাইট শুধু বিক্রি ও পেমেন্ট সামলায়, লাইসেন্স তৈরি ও যাচাই করে ড্যাশবোর্ড। দুটো যুক্ত থাকে ড্যাশবোর্ডের আগে থেকে থাকা signed shop API দিয়ে, তাই ড্যাশবোর্ডে নতুন কোনো API বানাতে হয়নি।

## কীভাবে কাজ করে

1. গ্রাহক পেমেন্ট করলে (EPS, অথবা অ্যাডমিন বিকাশ/নগদ যাচাই করলে) ওয়েবসাইট `POST https://license.geckox.net/api/v1/integrations/woocommerce`-এ `order.paid` পাঠায়।
2. রিকোয়েস্টে `X-GX-Timestamp` আর `X-GX-Signature` = `hex(HMAC-SHA256(secret, timestamp + "." + body))` থাকে। ড্যাশবোর্ড ৫ মিনিটের বেশি পুরোনো বা ভুল সিগনেচারের রিকোয়েস্ট ফিরিয়ে দেয়।
3. ড্যাশবোর্ড লাইসেন্স তৈরি করে কী ফেরত দেয়। ওয়েবসাইট কী অর্ডার পেজে দেখায় ও ইমেইলে পাঠায়।
4. একই অর্ডার দুবার গেলেও নতুন লাইসেন্স হয় না (অর্ডার নম্বর ধরে idempotent)।
5. রিফান্ড বা বাতিল করলে `order.refunded` / `order.cancelled` যায়, ড্যাশবোর্ড লাইসেন্স সাসপেন্ড করে।

## প্রতিটা প্ল্যানে কী লিখবেন (Products → Plans → License spec)

| Spec | মানে |
|---|---|
| `lifetime` | আজীবন লাইসেন্স |
| `term:1`, `term:3`, `term:6`, `term:12`, `term:24` | নির্দিষ্ট মাসের লাইসেন্স। মেয়াদ শুরু হয় সফটওয়্যার প্রথম অ্যাক্টিভেট করার দিন থেকে |
| `trial:MINUTES` | ট্রায়াল |
| `plan:starter`, `plan:business:12` | সাবস্ক্রিপশন প্রোডাক্টের প্ল্যান (Jobwork, Grocery)। এর জন্য নিচের প্যাচ লাগবে |

ফাঁকা রাখলে বিলিং পিরিয়ড থেকে নিজে ঠিক হয় (Monthly → `term:1`, Yearly → `term:12`, Lifetime → `lifetime`)। চেকআউটে গ্রাহক "রিনিউ" বাছলে `term:N` নিজে থেকে `renew:N` হয়ে যায়, ফলে নতুন কী না দিয়ে আগের লাইসেন্সের মেয়াদ বাড়ে।

Product-এর **License product code** ড্যাশবোর্ডের প্রোডাক্ট কোডের সাথে হুবহু মিলতে হবে (PSEM, OFGX, SAMITIPRO, INVENTPRO, geckox-jobwork, geckox-grocery)। Settings → License → "Test connection" চাপলে কোডগুলো ড্যাশবোর্ড থেকে এনে ড্রপডাউনে দেখায়।

## ড্যাশবোর্ড প্যাচ: `website-plan-subscriptions.patch`

ড্যাশবোর্ডের shop integration আগে শুধু `lifetime / term / renew / trial` বুঝত। Jobwork ও Grocery-র মতো প্ল্যানভিত্তিক সাবস্ক্রিপশন বিক্রির জন্য এই প্যাচ তিনটা জিনিস যোগ করে:

- `app/Shop.php`: `plan:CODE[:MONTHS]` spec। গ্রাহকের ওই প্রোডাক্টে আগে থেকে সাবস্ক্রিপশন থাকলে সেটা রিনিউ করে (প্ল্যান বদলালে প্ল্যানও বদলায়), না থাকলে নতুন লাইসেন্স ও সাবস্ক্রিপশন তৈরি করে। উত্তরে সাবস্ক্রিপশনের মেয়াদ শেষের তারিখ দেয়।
- `app/Shop.php`: প্রোডাক্ট কোড খোঁজা case-insensitive করা, যাতে `geckox-jobwork`-এর মতো ছোট হাতের কোডও মেলে।
- `app/Core.php`: `Db::tx` nested ট্রানজ্যাকশনে কাজ করে (আগে ভেতরের `beginTransaction` এরর দিত)।

ড্যাশবোর্ডের একটা কপিতে (SQLite, টেস্ট ডেটা) প্যাচ লাগিয়ে পরীক্ষা করা হয়েছে: PSEM-এর term ও lifetime লাইসেন্স, term রিনিউ, Jobwork `plan:starter` নতুন সাবস্ক্রিপশন, একই গ্রাহকের রিনিউ ও `plan:business`-এ আপগ্রেড, এবং রিফান্ডে সাসপেন্ড। সবগুলো সফল।

### লাগানোর নিয়ম

1. hPanel → File Manager থেকে ড্যাশবোর্ডের `app/Shop.php` আর `app/Core.php`-এর ব্যাকআপ নিন।
2. SSH থাকলে ড্যাশবোর্ড ফোল্ডারে:
   ```bash
   patch -p1 --dry-run < website-plan-subscriptions.patch   # আগে যাচাই
   patch -p1 < website-plan-subscriptions.patch
   ```
   SSH না থাকলে আমাকে বলুন, প্যাচ লাগানো পুরো দুটো ফাইল দিয়ে দেব।
3. ড্যাশবোর্ডে কোনো ডাটাবেস পরিবর্তন লাগে না।
4. সমস্যা হলে ব্যাকআপ ফাইল দুটো ফেরত বসালেই আগের অবস্থায় ফিরে যাবে।

---

**English:** The website calls the dashboard's existing signed shop endpoint (`order.paid`, `order.refunded`, `order.cancelled`) with an HMAC-SHA256 signature. Set each plan's license spec (`lifetime`, `term:N`, `trial:MIN`, or `plan:CODE[:MONTHS]`), and set each product's dashboard code. `website-plan-subscriptions.patch` adds `plan:` specs for subscription products, case-insensitive product codes and a re-entrant `Db::tx` to the dashboard. Back up `app/Shop.php` and `app/Core.php`, then apply it with `patch -p1`. It needs no database changes.
