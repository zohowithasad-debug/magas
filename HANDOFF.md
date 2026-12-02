# MAGAS rebuild: handoff

Read this first, then run `php artisan test` (148 tests, all passing at the time of writing; the count can change as tests are added).

## What this is
A local rebuild of **https://beta.magas.services/** (a B2B marketplace for India and the GCC) in a fresh Laravel project. The client would not give us the source code or server access, so everything was rebuilt from the public site. The live site is already Laravel, with Blade, jQuery and Bootstrap 4. This rebuild keeps **the same page structure and URLs** (so search ranking survives) with a modern design.

The goal is to finish locally, have the client review it, then deploy.

## Run it
- Laravel 13.45, PHP 8.5, SQLite locally. Served by **Laravel Herd** at **http://magas.test**. Do not start a dev server by hand.
- Tools live in `~/Library/Application Support/Herd/bin` (`php`, `composer`, `herd`). Homebrew PHP does not work on this machine.
- Frontend: Tailwind 3 and Alpine, built with Vite. After changing CSS or JS run `npm run build`.
- Reset the demo data: `php artisan migrate:fresh --seed`. This also logs everyone out.
- Logins are in `.env` (names only here, never put the values in a document): `TEST_USER_EMAIL` / `TEST_USER_PASSWORD` for a normal user, `ADMIN_EMAIL` / `ADMIN_PASSWORD` for the admin.
- Mail goes to `storage/logs/laravel.log` (`MAIL_MAILER=log`). Google sign-in needs `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, which are empty.

## Rules for working here
- `CLAUDE.md` and `AGENTS.md` (Laravel Boost) apply: use `php artisan make:` commands, add or update tests for behaviour changes, ask before adding any dependency, and create documentation files only when asked.
- **Every change needs a test and a real look in the browser.** Many bugs below were caught only by looking.
- Do not invent claims. Copy comes from the live site. Numbers on pages must come from the database. If something is unknown (a currency, a price, a logo), flag it for the client.

## Where things are
- **Copy and data from the live site:** `resources/content/site.json`, read through `config/content.php`. It holds the FAQ, plans, products, service pages, About text, downloads list, slides, footer, and more. Edit the JSON, not the Blade views.
- **Menu and page lists:** `config/magas.php`.
- **Public pages:** `PageController` (home, services), `AdController` (listings and detail), `OpportunityController`, `BlogController`, `ContentController` (About, FAQ, Advertise, solutions, downloads), `NetworkController`, `ServicePackageController`.
- **Logged-in area:** `Dashboard/*` (overview with charts, listings, enquiries inbox, saved), `BillingController`, `ProfileController`.
- **Admin** (role `admin`, Spatie permission): `Admin/AdReviewController` (approve or reject listings), `Admin/LeadAdminController` (all enquiries, CSV export), `Admin/OrderAdminController`.
- **Payments:** `app/Payments` (a `Gateway` interface plus a local-only `TestGateway`), `app/Services/OrderFulfilment` (the one place that turns a payment into a plan or paid listing; safe to run twice). Prices live in the `products` table.
- **UI building blocks:** `resources/views/components/ui/*` (button, card, badge, field, icon, monogram, bar-chart, donut, section-header and others). Design tokens are in `tailwind.config.js` and `resources/css/app.css`.
- **Layouts:** `layouts/public.blade.php` (site), `layouts/app.blade.php` plus `layouts/sidebar.blade.php` (dashboard and admin), `layouts/guest.blade.php` (login).
- **Tests:** `tests/Feature` (`MagasFlowsTest`, `PaymentsTest`, `DashboardTest`, `FaqNetworkTest`).

## Design decisions
- **Look:** the brand blue `#465acd` (taken from the live site's action buttons; the client asked for blue as the primary, not pink) is for actions and key states only. Ink (a plum-black) and a cool paper background carry the pages. IBM Plex Sans with Plex Sans Condensed headlines (chosen because Plex also has Arabic and Devanagari). Fonts are self-hosted. Cards lift with a hard ink shadow, not a soft blur. One easing curve everywhere: `cubic-bezier(0.23, 1, 0.32, 1)`.
- **Structure is copied from the live site** page by page (home order, listing template, detail page, service pages, FAQ, contact, login). Compare with the live page before changing a page's structure.
- **Home page: the client wants the live skeleton exactly, with a modern look.** Order: slider, about strip (headline, paragraph, 4-field search only), "Pick a product to advertise" (one row of 8 compact tiles), "Procure premium services" (tabs), Latest in SMEs (carousel with arrows), Featured PRO's (Premium row, then Standard row), opportunities and classifieds, Insights, Recent Blogs, Elite Network, newsletter. Section titles are centred with a short underline. Every row has its Post button on top and a centred "View more" underneath. Do not add eyebrow pills, stat tiles, avatar rows or video pills; an earlier version had them and the client rejected them. The modern styling lives inside the cards, buttons and motion. Tests in `MagasFlowsTest` lock this structure.
- **Scrolltide** (scrolltide.co) was used for ideas only: sidebar dashboard, one highlighted card per row, hand-drawn charts, eyebrow pills. Its dark/cinematic look, gradient words and countdown banner were deliberately not used.
- **Dashboard and payments** were built from what the live public pages promise. The logged-in side of the live site was never visible to us.
- **Assets taken from the live site, with the user's approval:** the MAGAS logo files and five service banners (`public/images`). Document downloads could not be fetched, so the Downloads page shows "Request this document" until files are placed in `public/downloads/<slug>.<ext>` (slugs are in `site.json` under `downloads`).

## Traps that already bit us (check these first when something looks wrong)
1. **Tailwind drops classes that are built dynamically** (for example `'badge-'.$tone`). Write classes out in full, or add them to the `safelist` in `tailwind.config.js`.
2. **A Blade directive glued to a letter is not recognised** (`review@if`). Put a space before it. It breaks the whole page.
3. **`range(1, 0)` counts down** to `[1, 0]` in PHP. Use a `for` loop when the count can be zero.
4. **`sr-only` text inside a scrolling table widens the whole page** on phones unless the scrolling wrapper is `relative`. A test guards this.
5. **Grid children with long text need `min-w-0`**, or they stretch the page on phones.
6. Tests that look for an email in the page can fail randomly now that the sidebar shows the user's email. Use distinctive addresses.
7. The browser pane delays animation frames while hidden. If a page looks "one step behind", take a screenshot to force a render before concluding there is a bug.
8. `User` has a `$fillable` list. Plan fields are set only through `OrderFulfilment` (with `forceFill`), on purpose, so no form can grant a plan.

## Not finished yet
- **Admin screen for the Network directory.** Members live in the `network_members` table and can only be edited in the database. Clients are seeded from names read off the live page; logos are missing; Partners is empty.
- **Admin pages** still use the older look. Restyle them to match the dashboard.
- **Real payment provider and tax.** Only the local test gateway exists. Provider, VAT or GST, refunds, PDF invoices and auto-renewal are undecided. Opportunity, Whitepaper and Package listings are switched off (`products.active = false`) until their submission flows exist.
- **Real mail service and sender address** (currently `hello@example.com`, logged to a file).
- Image uploads, KYC, push notifications, the chatbot, the Media and PR page, Terms of use text, listing ratings and reviews, the map on listing pages.
- **Profile and settings pages** are restyled but not reviewed.
- Seed data is fake (Faker). It will be replaced by the client's database export.

## Questions for the client
1. A **database export** (SQL). It decides how much of the migration is easy.
2. Which **payment provider**, and what tax applies in each country.
3. **Currency for opportunity investment ranges.** Pages show "Invest 40k to 1.2M" with no currency.
4. The Elite Network is "$999 yearly" on the live home page but "$499 from, per 3 months" on the Advertise page. Are both right?
5. The live advertising solutions say "10% Off" but the prices are 9% to 14% lower. Keep the label?
6. The "Competition Analysis" document is listed publicly on the live site. Keep it public?
7. Logos and files: Network client logos, the downloads, a share-preview image, and the missing slider banners.
8. Confirm the claims copied from the live site, such as "10,000+ daily impressions" and "ISO-certified".

## Suggested next steps
1. Build the admin screen for the Network directory.
2. Restyle the admin screens to match the dashboard.
3. Send the client the questions above.
4. Once the database export arrives, import it and replace the seed data.
