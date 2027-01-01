# Online tools

A tool can be a separate app on GeckoX's cloud. Customers use their geckox.net account, buy on geckox.net, and the License Panel keeps the term. The first one is Tender Match Engine (`geckox-tender`, app in `ariflinkon/Tender-Match-Engine`, served at `/tender`). The second is Construction Management (`geckox-sitelog`, called GeckoX Site Log before; app in `ariflinkon/Construction-Daily-Log`, served at `/construction-management`, product page `/construction-management-software`; the old addresses `/sitelog` and `/construction-daily-log` lead there), which also has phone and desktop apps. Both of these are listed under **Products**, Cloud software; the **Tools** menu is for small tools. The first small tool there is Construction Estimate Pack (`geckox-estimate`, app in `ariflinkon/Construction-Estimate-Pack`, served at `/estimate`, product page `/construction-estimate`). GeckoX Landlord & Rent Manager (`geckox-rent`, app in `ariflinkon/Landlord-Rent-Manager`, served at `/rent`, product page `/landlord-rent-manager`) is again under Products. GeckoX Jewellery Shop Manager (`geckox-jewel`, app in `ariflinkon/Jewellery-Shop-Manager`, served at `/jewel`, product page `/jewellery-shop-software`) is under Products too, with a 14-day trial of Pro. Travel & Umrah (`geckox-travel`, app in `ariflinkon/Travel-and-Umrah-Agency-Software`, served at `/travel`, product page `/travel-umrah`) is under Products as well, with a 7-day trial of Pro. Pharmacy Counter (`geckox-pharmacy`, app in `ariflinkon/pharmacy-pos-erp`, served at `/pharmacy`, product page `/pharmacy-software`) is under Products too, with a 7-day trial of Pro. Its page links to a demo shop that opens without signing in (`/pharmacy/demo`, on when `DEMO_OPEN=true` there), and it may not send any message through this website. Diagnostic & Clinic (`geckox-diag`, app in `ariflinkon/diagnostic-clinic-erp`, served at `/diagnostic`, product page `/diagnostic-clinic-software`) is under Products too, with a 14-day trial of everything. Its page links to a demo centre that opens without signing in (`/diagnostic/demo`), and it may not send any message through this website. Grocery & General Store POS (`geckox-mudi`, app in `ariflinkon/Grocery-General-Store-POS-SaaS`, served at `/grocery`, product page `/grocery-shop-software`) is under Products as well, with a 14-day trial of its General store package. It has its own admin at `/grocery/admin`, and it may not send any message through this website either. Farm (`geckox-farm`, app in `ariflinkon/poultry-dairy-erp`, served at `/farm`, product page `/poultry-dairy-farm-software`) is under Products too, with a 14-day trial of the phone app and the web together, and phone apps. Of all messages only the owner's own reports by e-mail may leave through this website. Vehicle Owner Manager (`geckox-gari`, app in `ariflinkon/vehicle-owner-management`, served at `/gari`, product page `/vehicle-owner-software`) is under Products too: owners of auto-rickshaws, trucks and rental cars, four packages by the number of vehicles, a 14-day trial of Pro and a package `free` for one vehicle. Dorji & Tailors (`geckox-dorji`, app in `ariflinkon/dorji-desk-mobile`, served at `/dorji`, product page `/tailor-software`) is under Products too: tailor shops and boutiques, the packages `mobile`, `web` and `both`, a 14-day trial of both, and an Android app that works without internet. Mobile Shop Manager (`geckox-gadget`, app in `ariflinkon/mobile-electronics-pos`, served at `/gadget`, product page `/mobile-shop-software`) is under Products too: mobile, electronics, used-phone and repair shops, with packages `mobile`, `web` and `both` and a 14-day trial of `both`. Restaurant & Fast Food (`geckox-resto`, app in `ariflinkon/restaurant-fastfood-management`, served at `/resto`, product page `/restaurant-software`) is under Products too: restaurants, fast food, cafes, food carts and cloud kitchens, with the same three packages and a 14-day trial of `both`. School, Madrasa & Coaching (`geckox-academy`, app in `ariflinkon/Multi-Institution-Academic-ERP`, served at `/academy`, product page `/school-madrasa-coaching-software`) is under Products too, with four more pages for advertising: `/kindergarten-software`, `/school-management-software`, `/madrasa-management-software` and `/coaching-management-software`.

## Adding a tool

1. License Panel: a cloud product with its plans (a migration such as `2026_12_22_013_tender_product_and_plans`).
2. Here: an entry in `config/tools.php` under the same product code, and a product with that license code: in **Cloud software** with its niche (Admin, Catalog, Product niches) for a full product, in **Online tools** for a small one. The trial plan has `is_trial` and price 0. Its **License kind** (`license_kind`) is `subscription`: customers then read "subscription" everywhere instead of "license" (`Product::isSubscription()`, `App\Support\Wording`). A new customer-facing text that says "license" goes through `Wording::for()`.
3. A shared secret in both `.env` files (here `TENDER_TOOL_SECRET`). Without it the sign-in, the preview and the admin link stay off.

4. The words on the shared pages (open, try free, trial, how it is delivered, upgrade) are the same for every tool: `shared` in `lang/bn/tools.php` and `lang/en/tools.php`. Add an entry under the product code only for what must differ. Read them with `OnlineTools::text()`.
5. A video that shows how to use it: `video` in `config/tools.php`. It stands on the product page, the customer's licence and the paid order. A tool may show the same file in its own panel, as Construction Estimate Pack does with `/videos/estimate-guide.mp4`.
6. In the tool: the two setup calls and the `/login` rules under **Opening a tool** below. Do not build a first page of its own.

The product page address must not be the folder the tool is served from: `public_html/tender` hides anything at `/tender`, so the product is at `/tenders`.

## Opening a tool

Every tool opens the same way, and the page for the first setup is here, not in the tool. Every "Open" button leads to `GET /tools/{code}/start` (`OnlineTools::openUrl()`):

1. The customer signs in, if needed.
2. This website asks the tool: `POST {tool}/site/setup`.
3. Set up already: on to `{tool}/login?as={user id}`. No running package: a page that leads to the packages. Otherwise the setup page: the company name, filled in from the account, and then what the tool asks for.
4. The answers go to `POST {tool}/site/setup/save`, and the customer goes on to `{tool}/login?as={user id}`.

Both calls are signed (below) and carry `user` and `access` as in the answer of `session`, and `locale` (`bn` or `en`), the language for labels and errors.

`site/setup` answers `{"ready": true}`, or `{"ready": false, "member": false, "fields": […]}`. `ready` is true when the customer owns a company there, or is in somebody else's and has bought nothing. `member` is true when they are in somebody else's company, so the page offers to open that one. Ask for as little as the first useful page needs, three fields at most. A field:

| Key | Meaning |
|---|---|
| `name`, `label` | required; `company` is taken |
| `type` | `text`, `choice` (one of `options`) or `choices` (one or more; above 20 options it gets a search and "choose all") |
| `hint`, `value`, `max` | optional: help text, first answer, longest text |
| `optional` | `true` on a `text` field that may stay empty; without it the page asks for an answer |
| `options` | list of `{"value", "label", "find"}`; `find` is optional extra text for the search |

Next to `fields`, `missing` is optional: the words shown at an answer left empty, instead of the browser's own.

`site/setup/save` also has `answers` (`company` and the fields). It creates the company and answers `{"ok": true}`, also when the company was there already, so sending twice does no harm. It has 40 seconds. A wrong answer is `422 {"errors": {"answers.project": ["…"]}}`. A tool that answers `site/setup` with 404 is opened straight away.

The tool's part:

- `GET /login?as=…`: when somebody else is still signed in there, sign them out and start the sign-in again.
- Somebody without a company goes to `GET /tools/{code}/start` here. The page they asked for stays in the tool's session, and `/login` leads back to it.

## Sign-in

1. The tool keeps a random `state` in the visitor's session and sends them to `GET /tools/{code}/open?state=…` (`&area=admin` for its admin).
2. After signing in here they return to `{tool}/sso?code=…&state=…`. The code works once, for 60 seconds.
3. The tool checks `state` and calls `POST /api/tools/{code}/session` with `{"code": "…"}`. The answer holds `area`, `user` and `access`.
4. Later, `POST /api/tools/{code}/access` with `{"user": 12}` re-reads the access. The answer also says in `admin` whether the account is still an administrator here.
5. Signing out of the tool leads to `GET /tools/{code}/close?time=…&signature=…`, which ends the session here too. The signature is made as below with the path `close/{user id}` and an empty body.

`access` is `null` (never bought), or `{license, plan, trial, starts_at, ends_at, active, plan_name, status, grace_until, entitlements}`. `status` is `active`, `grace`, `expired`, `suspended` or `revoked`. `entitlements` is what the plan allows, as set in the License Panel; `null` when the panel has not told us, and a missing key means not allowed. A running paid licence comes before a trial, and the bigger plan before the smaller.

Two switches in `config/tools.php` change what a tool hears. `'paid_ends_trial' => true`: the first paid licence ends the trial, so a suspended customer does not go on with the rest of it. `'visitor_locale' => true`: `user.locale` is the language the visitor reads this website in; without it, it is the site's default.

`GET /tools/{code}/plans` leads to the customer's licence (renew, upgrade), or to the packages.

## Signed calls

Headers `X-GX-Timestamp` (within 60 seconds) and `X-GX-Signature`:

```
hex HMAC-SHA256(secret, direction + "\n" + path + "\n" + timestamp + "\n" + sha256hex(body))
```

`direction` is `tool-to-site` for calls to this website and `site-to-tool` for calls to the tool. `path` starts with `/` and leaves out the folder the app is served from.

This website calls the tool for the free preview: `POST {tool}/site/tenders` and `POST {tool}/site/tenders/{id}`. Answers are kept for 5 minutes; if the tool is silent, the last good answer is shown for up to a day.

## Letterhead

One form for every tool: **My account, Business details** (`/account/business`). A tool with `'branding' => true` reads it with `POST /api/tools/{code}/branding` and `{"user": 12}`:

`{"ok": true, "branding": {name, name_en, address, address_en, phone, email, website, licence_no, hajj_licence_no, umrah_licence_no, signatory, logo, signature}}`

Texts are `null` when empty. `logo` and `signature` are `data:image/png;base64,…` or `data:image/jpeg;base64,…`, at most 1 MB each, or `null`. After a change the tool gets `site/access-changed`.

## Two steps and other devices

Customers can switch on a second step under **My account, Security** (`/account/security`): a code from an authenticator app, or one of ten codes for a lost phone. It is asked once per session, whichever way they signed in, so it also stands before every tool. `user.two_factor` in the answer of `session` says whether it is on. Staff accounts use the sign-in of the admin panel.

"Sign out other devices" ends the other sessions here and calls `POST {tool}/site/sign-out` with `{"user": 12}` for every tool with `'sign_out' => true`. The tool ends all its sessions of that person.

## Phone and desktop apps

Only for a tool with `'apps' => true` in `config/tools.php`. The tool's server calls these for the licence owner; the Hub checks that the licence belongs to that customer and that tool, then asks the License Panel (`docs/store-api.md` there, section 6.1).

| Call | Body | Answer |
|---|---|---|
| `POST /api/tools/{code}/devices` | `user`, `license`, `device_id`, `public_key`, `platform`, `name`, `app_version` | `device`, `devices` |
| `POST /api/tools/{code}/devices/sign-out` | `user`, `license`, `device` (number) | `devices` |
| `POST /api/tools/{code}/devices/release` | `user`, `license`, `device` (number) | `devices`, `releases_left` |
| `POST /api/tools/{code}/releases` | `{}` | `releases`: per platform `version`, `build`, `min_build`, `notes`, `sha256`, `size`, `url`, `published_at` |

A refusal keeps the panel's status and `error.code`, such as `PLATFORM_NOT_ALLOWED` or `DEVICE_LIMIT_REACHED` with its counts. A licence server that does not answer gives `503 NETWORK`.

Builds are published in Admin, Catalog, Construction Site Management System, App releases. The public address is `GET /downloads/{code}/{platform}`: the newest published build, from private storage or as a link to a store.

## A tool with a look of its own

A tool with `face` in `config/tools.php` has its own name, logo and colours (`App\Services\ToolFace`). The first one is Travel & Umrah; Factory Production & Wages (`geckox-karkhana`) has one too and changes it in its own admin. These places wear it: the first setup and the sign-in pages when the visitor came from the tool; the mails for a new account, confirming an address, resetting a password, a paid order and an unfinished one. Links in those mails carry `tool=…`, because they are often opened in another browser. In My account its logo and name stand beside the licence.

The shop keeps GeckoX's look for every product: the product page, checkout and order of such a tool have the same main menu, logo, colours and footer as all others. So do My account and invoices.

`POST {tool}/site/face` answers `{"name", "name_en", "pictures": {light, dark, icon, favicon, mail}, "colours": {main, accent, deep, ground, ink}}`. It may add `title` and `title_en` (the title of the browser, `null` for the name) and `pictures.mark`, a plain mark in the chosen colours for when there is no icon. A picture is an address that changes with its content, or `null` for the plain name. `mail` is a PNG, because mail programs show no SVG. The answer is kept for a minute; a silent tool keeps its last one, and before the first the values in `config/tools.php` count. Mails in this look use the built-in texts, not a template from Outreach, because GeckoX's name and colours are written into those.

The plain icon of a tool is `public/images/tools/{code}.svg`. The live server links only `build`, `css`, `fonts`, `images`, `js` and `videos` of `public`, and a folder `public/tools` would hide the page `/tools`.

Three pages in Admin, Catalog, the product, for a tool that lists them under `admin`:

- **Branding** (`branding`, `branding/save`, `branding/back`): the names, the font inside the tool (`font`: `store`, or one of the `fonts` that the tool lists), the main colour (`main`, only for a tool that answers it; the tool refuses one on which white letters cannot be read), a logo for a light and a dark background, the small icon and the favicon, as PNG or SVG up to 2 MB, with a preview and a way back to the one before. The tool checks the files and cleans an SVG. More fields appear only for a tool whose answer has them: `title` and `title_en`; `themes` (`[{name, main, accent}]`, chosen with one click) and the supporting colour `accent`; `fonts_en` and `font_en`, English letters apart from the Bangla ones; `pictures.app`, the app icon for phones as a PNG of 512 pixels, drawn by the browser from the icon; and `mark`, the address of the plain mark with `{main}` and `{accent}` in it, for the preview; `font_files` (`{bn: {key: address}, en: …}`) shows the chosen fonts in the preview. Where the page differs for one tool, such as a menu on top, stands in `branding_page` in `config/tools.php`. Every tool answers these now. Saving a new name also renames the product, and every save empties the page cache, so everybody sees it at once.
- **Channel control** (`channels`, `channels/save`): automatic WhatsApp, SMS, e-mail and "Share on WhatsApp", each off, in test or on, by package and with a number a month. The accounts at the SMS company and at Meta belong to the tool; a key is written, never shown, and does not go into the audit log. A tool may add `extras` (`voice`: booking by voice, `forecast`: busy days), each off or on by package, with `carriers.ai` for the key of the AI account; the page shows them only for a tool that reports them, and sends `extras` back with the rest.
  A tool whose messages leave from this website and that has `'channels_here' => true` (rent, jewel) is not asked: this website keeps its channels (`App\Services\ToolChannels`) and `/messages` refuses with `CHANNEL_OFF` or, when the number of the month is reached, `MONTH_LIMIT`. Until something is saved all stay open.
- **Message report** (`channel-report`, asks `report`): messages, SMS parts and the estimated cost by customer, channel and month.

## Fonts of this website in a tool

A tool with `'fonts' => true` in `config/tools.php` uses the fonts picked in Admin, Theme & colours (`App\Services\ToolFonts`). `POST {tool}/site/fonts` tells it:

`{"text": ["Outfit", "Noto Sans Bengali"], "heads": ["Outfit", "Baloo Da 2"], "faces": [{"family", "weight", "range", "file"}]}`

English stands before Bangla. A `file` is a path such as `/fonts/gx/….woff2` on this website, so the tool must run on the same domain. It is sent after every save of that page and every hour (`geckox:tool-fonts`), because old files are deleted when the fonts change. The tool checks each part before it writes a style sheet, and has a font of its own for when nothing came. An administrator can give the tool another font on its Branding page.

## Messages through GeckoX

Only for a tool with `'messages' => true` in `config/tools.php`, or a list of the channels it may use, such as `['email']` for Travel & Umrah. The others are refused with `CHANNEL_OFF`. Its customers' bills, receipts and reminders go out through this website's own phones, WhatsApp numbers and mail service, as service notices. Tenants of a customer have no account here, so each text must begin with the name of the house or the owner. The tool must also work without this: the senders are few and may be off.

`POST /api/tools/{code}/messages` with `user`, `license` and up to 50 `messages`:

| Key | Meaning |
|---|---|
| `id` | UUID made by the tool. An id that was accepted is never sent again; the answer tells its state |
| `channel` | `sms`, `whatsapp` or `email` |
| `to` | phone number or e-mail address |
| `subject` | e-mail only |
| `body` | text, up to 1,500 letters |
| `code` | optional, `true` for a one-time code that the reader just asked for (a status page of the tool's customer). It goes first, is dropped after 10 minutes, and also reaches somebody who replied STOP. Sign-in here never uses it |

The licence must be running (or in its extra days) and belong to this customer and this tool, otherwise `404`. The answer lists each `id` with `state` and `reason`. `POST /api/tools/{code}/messages/status` with `user` and up to 200 `ids` gives the same list later; ids that this customer did not send are left out.

`state` is `queued`, `sent`, `delivered`, `failed` or `refused`. A refused message was not sent and may be asked for again with the same id. Reasons: `BAD_ADDRESS`, `CHANNEL_OFF`, `OPTED_OUT` (the number replied STOP), `LICENSE_LIMIT`, `TOOL_LIMIT`, `NOT_ACCEPTED`, `ID_TAKEN`; for a failure `NOT_ON_WHATSAPP`, `NOT_SENT`, `MAIL`, `UNCERTAIN` or `REMOVED`.

Limits per day, changed in Admin, Catalog, the product, Settings: 100 for one licence, and for the whole tool half of what the active phones or numbers may send, so order and renewal notices always have room. E-mail has its own number (300). The e-mails of a tool with `'branding' => true` carry the name of the business, and an answer goes to its address. `geckox:tool-mail` sends waiting e-mails every minute and empties their text afterwards.

## A tool with its own price table

With `'prices' => true`, the prices are kept in the tool's admin and nowhere else. `geckox:tool-prices` (every ten minutes) reads `POST {tool}/site/plans` and writes the packages of the product here: `{"rows": [{"package", "workersUpTo", "termMonths", "price"}]}`, price in paisa. The licence plan is `{package}-{workersUpTo}` and must exist under that code in the License Panel. A row that is gone is hidden, never deleted; an unreadable or empty answer changes nothing. Texts of a package are written once and can be edited here.

When a customer with a running paid licence picks another package, the order form asks `POST {tool}/site/quote` with `user`, `package`, `workersUpTo` and `termMonths`. `{"kind": "upgrade", "pay": …}` is charged, and the License Panel changes the plan and keeps the end date (order line `change_plan`). For anything smaller the form says to wait for the end of the term. If the tool does not answer, nothing is sold rather than the full price charged. Coupons do not count on such a change.

GeckoX's product for this is `geckox-karkhana` (app in `ariflinkon/factory-production-wage-management`, product page `/factory-production-wages`): wages and production of small factories, sold under its own name.

## Push to the tool

With `'push' => true`, this website calls `POST {tool}/site/access-changed` with `{"user": 12}` after a License Panel event or an order changed a licence. It waits 3 seconds and ignores a failure, because the tool also asks by itself every 15 minutes. The tool should only note that its answer is old, and ask again later.

## Administration of Construction Management

Admin, Catalog, Construction Site Management System (administrators only): numbers and health, customers, AI log, app releases and settings. The pages keep no copy: each asks the tool with `POST {tool}/site/admin/{action}` (`App\Services\ToolAdmin`). If the tool is silent they say so and show no numbers. Every change needs a reason and is written to `tool_audits` before the tool is asked: `sent` means that no answer came, then `ok` or `refused`. Logs of a customer can be read only while that customer allows it.

The product itself is listed under Products as cloud software. Settings holds the packages that may use the voice and photo AI (none at the start) and the switch for drafts from typed notes. After giving a package the AI, write it in that package in Catalog, Products: the page takes its words from there.

## Administration of GeckoX Landlord & Rent Manager

Catalog, the product: Overview (the tool sends its own cards), Customers (package, units and last use, never a tenant) and Settings (rent rules by area, tax figures, message limits, the reading assistant). Changes work as above. The rules and tax figures are kept in the tool with the date they start; the message limits are kept here in the settings group `tools`.

## Administration of GeckoX Jewellery Shop Manager

Catalog, the product: Overview (the tool sends its own cards), Customers (package, pieces, staff, branches and last use, never a customer, price or weight of a shop), **Rates**, **Rules** and Settings (messages, the assistant, the legal lock). Changes work as above.

- **Rates** (`App\Filament\Resources\Software\Pages\GoldRates`) is the rate desk. A notice of BAJUS is entered once, with the price of a gram, its start time in Dhaka and its source. The form shows the change against the last rate, and every shop has the notice within a minute. A notice is never changed, only cancelled and entered again. If the tool has an automatic source, what it announced waits in the form as a proposal. It calls `site/admin/rates`, `rates/save` and `rates/cancel`.
- **Rules** (`GoldRules`) are VAT, the minimum making charge and the deductions for old gold, each with a start and a source. A change is a new rule. "Confirm" takes away the mark "check this" that shops see beside a rule from the press.
- **The legal lock** in Settings belongs to the pledge ledger and the gold saving scheme. It needs the name of a lawyer and the date of a written opinion. Leave it closed without one.

## Administration of Farm

It has the table of prices of Diagnostic & Clinic and these of its own, each switched on in `config/tools.php`:

- `combined`: a package that holds others (`both` holds `mobile` and `web`). The table of prices refuses a price that is not higher than each alone, and warns when it is not lower than the two together.
- `free_plan`: the plan without a price that a switch below the table puts on offer.
- `lists` in `admin`: breed standards, vaccine plans, medicines with their withdrawal, nutrients, market prices, warnings of disease and services nearby. A list names its source, and nothing reaches a farm before it is approved here with the name of who approved it; for lists about health that must be a qualified person. An approved list is not edited: a correction is a new version, and a list can be withdrawn. The tool answers `site/admin/lists`, `lists/one`, `lists/save`, `lists/approve` and `lists/withdraw`.
- `plan_change`: the sizes of the packages, small to large. A customer whose paid term runs can then take a package that holds everything of the old one at once (`App\Services\PlanChange`). They pay the difference between the two prices for the days that are left, rounded up to a whole taka; the end date stays and no coupon applies. The order carries `change_license_id`, and the License Panel gets `change_plan` instead of a new licence. A smaller package can be bought when the term has ended. Giving the money of such an order back does not suspend the licence; its package is set back by hand in the License Panel.

## Administration of Vehicle Owner Manager

The same pages as Farm. `list_readers` names who reads the lists with a source (Farm: farmers, here: owners). Its lists are the rules, fees, papers and roads of the registration of e-rickshaws; what came with the product is shown to owners as "not verified" until it is approved here. `free_plan` is on offer from the start; it does not end a running trial and stands behind it.

## Administration of Dorji & Tailors

The pages every tool has, with prices. `font_labels` in `branding_page` renames the two fonts on Branding: here they are one for text and one for headings. Settings holds the number of the support and the discount for a referral.

`referral` in `config/tools.php` lets the tool call `POST /api/tools/{tool}/referral` with `{from, friend, percent}` (account ids; the number in the config is the most it may give). It answers `{coupons: {from, friend}}`: two coupons that only these accounts can use, once, for this product, within a year. The same two always get the same codes.

## Administration of Mobile Shop Manager

The same pages as Vehicle Owner Manager, and:

- **Settings** (`settings_form` is `gadget`) holds what changes outside the product: the number, text, portal, guide, statuses and export columns of NEIR, the de-registration steps, the connection with BTRC, the texts of the deed of a used phone and of the instalment contract, the phone-lock service (off and hidden from the start) and the Google keys of the second backup. An emptied field goes back to what the product started with. Keys are never sent back; the page only says whether there is one, and the audit log keeps no key.
- **Settings** (`settings_form` is `resto`) holds the WhatsApp of the support, the help video, the days of warning before a package ends, the discount for a referral and the VAT a new restaurant begins with.
- **Phone reports** (`phone-reports` in `admin`): stolen phones that shops reported, with the GD number and its copy, and objections against them. Shops see only the IMEI, the day and "reported", and only after a yes here. The tool answers `site/admin/reports`, `reports/copy`, `reports/decide` and `reports/objection`.
- **Look**: `font` is for the text and `font_en` for the headings (`font_labels` in `branding_page`).
- Its list is service centres of the brands. It begins empty.

## Administration of Garage & Parts Manager

The same pages as Vehicle Owner Manager with prices, and:

- **Ready list** (`ready-list` in `admin`): the models, parts and works that every garage can choose from, with a sample retail price, its range and its month. Items can be added, changed, hidden, merged, sorted, and brought in or out as CSV. A garage that took an item holds its own copy, so a change here never touches its names, prices or stock. Names that garages added themselves wait below for a yes; they come without a price, a stock or the name of the garage. The tool answers `site/admin/catalog`, `catalog/save`, `catalog/merge`, `catalog/export`, `catalog/import` and `catalog/decide`. `php artisan garage:catalog` on its server adds what is new in the files and leaves alone what was changed here.
- **Settings** (`settings_form` is `garage`) holds the kinds of business on offer, the VAT rates, title, note and limit, the notes beside sample prices, oil records and waste, the notice to users, the support, and the Google keys of the second backup. An emptied field goes back to what the product started with.
- **Look**: `font` is for the text and `font_en` for the headings.

## Administration of SajGhor

For cosmetics shops, wholesalers, Facebook sellers and importers. The same pages as Vehicle Owner Manager with prices, and:

- **Ready list and warnings** (`cosmetics-list` in `admin`): the products every shop can choose from, with kind, brand, name and size and never a price or a barcode, and the products an agency has warned of or banned. A warning needs the agency, the day and the address of its notice. Items can be added, changed, hidden, merged, and brought in or out as CSV. A shop holds its own copy of a product; a new warning reaches every shop within minutes and stops the sale of what matches. Names that shops added themselves wait below for a yes; they come without a price, a stock or the name of the shop. The tool answers `site/admin/catalog`, `catalog/save`, `catalog/merge`, `catalog/export`, `catalog/import` and `catalog/decide`. `php artisan cosmetics:catalog` on its server adds what is new in the files and leaves alone what was changed here.
- **Settings** (`settings_form` is `cosmetics`) holds the kinds of business on offer, the VAT rates, title and note, the note beside banned products, the notice to users, the support, and the Google keys of the second backup. An emptied field goes back to what the product started with.
- **Look**: `font` is for the text and `font_en` for the headings.
- Customers of a shop and buying prices never reach these pages.

## Administration of KrishiGhor

For fertilizer dealers, card-holding retailers, and seed and pesticide shops. The same pages as Vehicle Owner Manager with prices, and:

- **Lists** (`lists` in `admin`, `list_readers` is Shopkeepers): government prices of fertilizer, banned ingredients, what must not lie in one godown, ready products, crops, the fertilizer guide, seed rates, papers of a shop, the form of the office report, numbers that change, emergency phones and news. A list is pasted from Excel or a CSV file, has a source and a day from which it counts, and nobody sees it before it is approved with the name of who compared it. A version is never changed: old bills keep their price. `php artisan agri:lists` on its server adds the first versions and leaves alone what is there.
- **Settings** (`settings_form` is `agri`) holds the kinds of business on offer, the switches of features, the notes, the notice to users and the support.
- **Look**: `font` is for the text and `font_en` for the headings.
- Names of farmers and buying prices never reach these pages.

## Administration of Rice Mill Manager

For auto and husking rice mills, chatals, mills that work for a fee, paddy arots and rice wholesalers. The same pages as KrishiGhor, and:

- **Lists** (`list_readers` is Millers): government prices of a season with the last day, stock limits for each kind of mill, the quality scale of the food godown, the rule for bags, varieties, papers of a mill, the form of the fortnightly report, the weekly self-check and news. Each version has a source and a day from which it counts, and is marked "check this" in every mill until somebody has approved it with the name of who compared it. No mill is told that it passed a stock limit that nobody approved. `php artisan mill:lists` on its server adds the first versions and leaves alone what is there.
- **Settings** (`settings_form` is `mill`) holds the kinds of business on offer, the switches of features, the notes, VAT rates, the notice to users, the support, and the Google client for backups to the Drive of a mill.
- Names of farmers, NIDs, costs and profit of a mill never reach these pages.

## Administration of Diagnostic & Clinic

Besides the pages every tool has (Look, Ways to write, Customers, Settings) it has two of its own, switched on by the words `price-table` and `country-rules` in `admin` of `config/tools.php`:

- **Prices** is one table: package and size down, 1, 6 and 12 months across. No price is written in code. An empty price takes that package off sale, so all of them are off sale until somebody fills the table. A change counts from the next purchase or renewal. Any tool can have this page.
- **Rules** holds who signs a report, referral fees, samples taken at home and the highest prices, each with the day it starts, its source and what the centres read. The tool keeps every rule; a rule is never changed, only followed by a new one, so old reports and bills keep the rule of their time.
- **Settings** has the support phone, the tests and machine lists that all centres can pick from, and the source and approver of every formula. It has no place for a normal range: every centre sets its own.
- **Look for support**, in Customers, opens only while the owner of a centre allows it (24 hours). The tool answers with set-up, bills without names and errors. It never sends a patient, a result or a report.

To sell a machine link, more branches, automatic messages or the reading of handwritten request slips by themselves, make a plan with that option in the License Panel (Plans) and a package with its code here.

## Administration of School, Madrasa & Coaching

The same pages as Restaurant & Fast Food, and:

- **Settings** (`settings_form` is `academy`) also switches each of the four kinds (kindergarten, school, madrasa, coaching) on or off for new customers, and holds the texts and numbers of the government's rules on readmission fees, teachers in coaching centres and extra classes.
- **Packages** are `kind-place-size`, such as `school-both-m`. `choose` in `config/tools.php` lets the page show one kind and one size at a time.
- **Several licences** (`many`): one owner can run several institutes, each with a package of its own. The answers of `session`, `access` and the first setup then also hold `licenses`, a list with the same fields as `access`. The tool opens the packages page with `?license=LIC…` for the package of one institute, or `?new_license=1` for one more.
- The four pages for advertising are under Pages. They are drafts until the product is switched on: publish them in the same step.
