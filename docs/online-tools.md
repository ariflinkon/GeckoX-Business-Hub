# Online tools

A tool can be a separate app on GeckoX's cloud. Customers use their geckox.net account, buy on geckox.net, and the License Panel keeps the term. The first one is Tender Match Engine (`geckox-tender`, app in `ariflinkon/Tender-Match-Engine`, served at `/tender`). The second is GeckoX Site Log (`geckox-sitelog`, app in `ariflinkon/Construction-Daily-Log`, served at `/sitelog`, product page `/construction-daily-log`), which also has phone and desktop apps. Both of these are listed under **Products**, Cloud software; the **Tools** menu is for small tools. The first small tool there is Construction Estimate Pack (`geckox-estimate`, app in `ariflinkon/Construction-Estimate-Pack`, served at `/estimate`, product page `/construction-estimate`). GeckoX Travel (`geckox-travel`, app in `ariflinkon/Travel-and-Umrah-Agency-Software`, served at `/travel`, product page `/travel-umrah`) is under **Products** too.

## Adding a tool

1. License Panel: a cloud product with its plans (a migration such as `2026_12_22_013_tender_product_and_plans`).
2. Here: an entry in `config/tools.php` under the same product code, and a product with that license code: in **Cloud software** with its niche (Admin, Catalog, Product niches) for a full product, in **Online tools** for a small one. The trial plan has `is_trial` and price 0.
3. A shared secret in both `.env` files (here `TENDER_TOOL_SECRET`). Without it the sign-in, the preview and the admin link stay off.

4. The words on the shared pages (open, try free, trial, how it is delivered, upgrade) are the same for every tool: `shared` in `lang/bn/tools.php` and `lang/en/tools.php`. Add an entry under the product code only for what must differ. Read them with `OnlineTools::text()`.
5. In the tool: the two setup calls and the `/login` rules under **Opening a tool** below. Do not build a first page of its own.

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
| `options` | list of `{"value", "label", "find"}`; `find` is optional extra text for the search |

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

## Messages

A tool with `'messages' => true` sends service messages of its customers through this website's WhatsApp, SMS and e-mail. They leave from GeckoX's own numbers, share the limits of Outreach Hub, Settings, and count as service notices, so quiet hours do not hold them back.

| Call | Body | Answer |
|---|---|---|
| `POST /api/tools/{code}/messages` | `user`, `id` (the tool's own number of the message), `channel` (`whatsapp`, `sms`, `email`), `to`, `text`, `subject` for e-mail, `code: true` for a one-time code | `{"ok": true, "status": "handed", "error": null}` |
| `POST /api/tools/{code}/messages/status` | `user`, `ids` (up to 200) | `messages`: `status` and `error` by id |

`status` is `handed` (waiting here), `sent` or `failed`. `error` is `channel_off`, `bad_number`, `opted_out` or what the phone said. The same `id` is never sent twice. `422` with `no_plan`: the customer has no running package. Somebody who answered STOP gets nothing but a code they asked for. A code goes first in the queue and is dropped after 10 minutes. The codes are for customers of the tool's customer (a status page); sign-in here never uses SMS.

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

Builds are published in Admin, Catalog, Site Log, App releases. The public address is `GET /downloads/{code}/{platform}`: the newest published build, from private storage or as a link to a store.

## Push to the tool

With `'push' => true`, this website calls `POST {tool}/site/access-changed` with `{"user": 12}` after a License Panel event or an order changed a licence. It waits 3 seconds and ignores a failure, because the tool also asks by itself every 15 minutes. The tool should only note that its answer is old, and ask again later.

## Administration of GeckoX Site Log

Admin, Catalog, Site Log (administrators only): numbers and health, customers, AI log, app releases and settings. The pages keep no copy: each asks the tool with `POST {tool}/site/admin/{action}` (`App\Services\ToolAdmin`). If the tool is silent they say so and show no numbers. Every change needs a reason and is written to `tool_audits` before the tool is asked: `sent` means that no answer came, then `ok` or `refused`. Logs of a customer can be read only while that customer allows it.

The product itself is listed under Products as cloud software. Settings holds the packages that may use the voice and photo AI (none at the start) and the switch for drafts from typed notes. After giving a package the AI, write it in that package in Catalog, Products: the page takes its words from there.
