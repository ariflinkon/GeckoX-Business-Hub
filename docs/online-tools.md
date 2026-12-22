# Online tools

A tool can be a separate app on GeckoX's cloud. Customers use their geckox.net account, buy on geckox.net, and the License Panel keeps the term. The first one is Tender Match Engine (`geckox-tender`, app in `ariflinkon/Tender-Match-Engine`, served at `/tender`). The second is GeckoX Site Log (`geckox-sitelog`, app in `ariflinkon/Construction-Daily-Log`, served at `/sitelog`, product page `/construction-daily-log`), which also has phone and desktop apps. Both are listed under **Products**, Cloud software; the **Tools** menu is for small tools.

## Adding a tool

1. License Panel: a cloud product with its plans (a migration such as `2026_12_22_013_tender_product_and_plans`).
2. Here: an entry in `config/tools.php` under the same product code, and a product with that license code: in **Cloud software** with its niche (Admin, Catalog, Product niches) for a full product, in **Online tools** for a small one. The trial plan has `is_trial` and price 0.
3. A shared secret in both `.env` files (here `TENDER_TOOL_SECRET`). Without it the sign-in, the preview and the admin link stay off.

4. The words on the shared pages (open, try free, trial, how it is delivered, upgrade): an entry under the product code in `lang/bn/tools.php` and `lang/en/tools.php`, read with `OnlineTools::text()`.

The product page address must not be the folder the tool is served from: `public_html/tender` hides anything at `/tender`, so the product is at `/tenders`.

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
