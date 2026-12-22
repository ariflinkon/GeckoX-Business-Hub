# Online tools

A tool in the **Tools** menu can be a separate app on GeckoX's cloud. Customers use their geckox.net account, buy on geckox.net, and the License Panel keeps the term. The first one is Tender Match Engine (`geckox-tender`, app in `ariflinkon/Tender-Match-Engine`, served at `/tender`).

## Adding a tool

1. License Panel: a cloud product with its plans (a migration such as `2026_12_22_013_tender_product_and_plans`).
2. Here: an entry in `config/tools.php` under the same product code, and a product in the category **Online tools** with that license code. The trial plan has `is_trial` and price 0.
3. A shared secret in both `.env` files (here `TENDER_TOOL_SECRET`). Without it the sign-in, the preview and the admin link stay off.

The product page address must not be the folder the tool is served from: `public_html/tender` hides anything at `/tender`, so the product is at `/tenders`.

## Sign-in

1. The tool keeps a random `state` in the visitor's session and sends them to `GET /tools/{code}/open?state=…` (`&area=admin` for its admin).
2. After signing in here they return to `{tool}/sso?code=…&state=…`. The code works once, for 60 seconds.
3. The tool checks `state` and calls `POST /api/tools/{code}/session` with `{"code": "…"}`. The answer holds `area`, `user` and `access`.
4. Later, `POST /api/tools/{code}/access` with `{"user": 12}` re-reads the access. The answer also says in `admin` whether the account is still an administrator here.
5. Signing out of the tool leads to `GET /tools/{code}/close?time=…&signature=…`, which ends the session here too. The signature is made as below with the path `close/{user id}` and an empty body.

`access` is `null` (never bought), or `{license, plan, trial, starts_at, ends_at, active}`. A running paid licence comes before a trial, and the bigger plan before the smaller.

`GET /tools/{code}/plans` leads to the customer's licence (renew, upgrade), or to the packages.

## Signed calls

Headers `X-GX-Timestamp` (within 60 seconds) and `X-GX-Signature`:

```
hex HMAC-SHA256(secret, direction + "\n" + path + "\n" + timestamp + "\n" + sha256hex(body))
```

`direction` is `tool-to-site` for calls to this website and `site-to-tool` for calls to the tool. `path` starts with `/` and leaves out the folder the app is served from.

This website calls the tool for the free preview: `POST {tool}/site/tenders` and `POST {tool}/site/tenders/{id}`. Answers are kept for 5 minutes; if the tool is silent, the last good answer is shown for up to a day.
