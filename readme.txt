=== Trustie ===
Contributors: tracksies
Tags: reviews, testimonials, woocommerce reviews, google reviews, star ratings, product reviews, customer reviews, review plugin, social proof, schema markup
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reviews, testimonials, and Google Business reviews for WordPress & WooCommerce. Self-hosted. Free forever. Your data stays yours.

== Description ==

**Trustie brings reviews, testimonials, and Google Business reviews to any WordPress site.**

Use it standalone for testimonials and Google reviews — no WooCommerce needed. Or pair it with WooCommerce for product reviews, star ratings, and automated review request emails. Everything stored in your database, on your server.

Trustie is the free foundation of the [Tracksies](https://tracksies.com) plugin family — and it's a proper plugin, not a free-tier trap. No feature limits. No "upgrade to unlock." No monthly fees. Just reviews that work.

**Switching from Judge.me?** Trustie is the self-hosted, flat-priced replacement. Your reviews, your database, your control. [Learn more about migrating](https://tracksies.com/migrate)

= Works Without WooCommerce =

* **Google Reviews** — Display your Google Business reviews with star ratings, author names, and schema markup for rich results
* **Testimonials** — Collect testimonials through a customisable form. Display in grid, list, masonry, or slider layouts
* **Floating Widget** — A slide-out panel showing your latest reviews from all sources on every page
* **Reviews Page** — A dedicated /reviews/ page with tabs, filtering, and pagination. Works automatically
* **Visual Designer** — Customise colours, star styles, and branding from Trustie > Designer. Detects colours from your active theme

= With WooCommerce =

Everything above, plus:

* **Product Reviews** — Replace WooCommerce's default reviews with better-looking cards, star summaries, and rating breakdowns
* **Star Ratings** — Display average ratings anywhere with shortcodes. Lightweight loop stars for product archives
* **Review Request Emails** — Automatically email customers after purchase asking for a review
* **Convert Comments to Reviews** — Turn existing WordPress product comments into star-rated reviews
* **Sync Product Ratings** — Recalculate averages and counts across all products

= Import Tools =

* **Import Testimonials** — Auto-detects and imports from Strong Testimonials, Easy Testimonials, and Starter Templates
* **Convert Product Comments** — One-click conversion from product comments to proper star-rated reviews

= Accessibility =

Trustie is built with accessibility in mind: keyboard navigation, visible focus indicators, screen reader announcements for form submissions and content loading, and descriptive labels on interactive controls. We test against WCAG guidelines and actively work to improve accessibility with every update.

= Shortcodes =

**Google Reviews (no WooCommerce needed)**

* `[trustie_google_reviews]` — Display your Google Business reviews with aggregate rating and schema markup

**Testimonials (no WooCommerce needed)**

* `[trustie_testimonials]` — Display testimonials in grid, list, or masonry layout
* `[trustie_testimonial_form]` — Customer testimonial submission form
* `[trustie_testimonial_slider]` — Auto-advancing testimonial carousel
* `[trustie_testimonial_grid]` — Grid layout wrapper

**Product Reviews (WooCommerce required)**

* `[trustie_reviews]` — Reviews for a specific product with optional form and summary
* `[trustie_all_reviews]` — Reviews from all products in a grid
* `[trustie_reviews_page]` — Full reviews page with pagination
* `[trustie_review_form]` — Standalone review submission form
* `[trustie_rating]` — Average star rating for a product
* `[trustie_rating_badge]` — Compact rating badge (stars + count)
* `[trustie_loop_stars]` — Lightweight stars for product archives

Every shortcode accepts optional attributes for customisation. See the [shortcode reference](https://docs.tracksies.com/docs/trustie-free/using-trustie/shortcode-reference/) for full details.

= Part of the Tracksies Family =

Trustie is the free starting point. When you're ready for more, the rest of the family is here:

* **Trustie Pro** — Photo reviews, Q&A, custom forms, multi-step email sequences, import from Judge.me/Yotpo/Stamped, Google Merchant feed
* **Tracksies HQ** — Customer intelligence, order management, priority rules, returns, branded emails and PDF invoices
* **Packsie** — Warehouse dashboard and staff management
* **Perkie** — Loyalty points, VIP tiers, referrals
* **Squizzie** — Analytics, Google integrations, branded PDF reports
* **Pipesie** — CRM and pipeline for service businesses

Every Tracksie connects to every other Tracksie. Your review data flows into customer profiles, informs loyalty tiers, feeds analytics — automatically.

Visit [tracksies.com](https://tracksies.com) to meet the family.

= Documentation =

Full documentation is available at [docs.tracksies.com](https://docs.tracksies.com/docs/trustie-free/).

== Installation ==

1. Upload the `trustie` folder to `/wp-content/plugins/` or install directly from the WordPress plugin directory
2. Activate the plugin through the Plugins menu in WordPress
3. Go to **Trustie > Settings** to configure your preferences
4. For Google Reviews: add your API key and Place ID in **Settings > Google Reviews**
5. Use shortcodes to display reviews and testimonials on any page or post

For detailed setup instructions, see the [installation guide](https://docs.tracksies.com/docs/trustie-free/getting-started/installation/).

== Frequently Asked Questions ==

= Does this work without WooCommerce? =

Yes. Trustie works on any WordPress site. You get testimonials, Google Reviews, the floating widget, the reviews page, and the visual designer — no WooCommerce required. WooCommerce adds product reviews, star ratings, and review request emails.

= How do I show Google reviews? =

Add your Google API key and Place ID in Trustie > Settings > Google Reviews, then use the `[trustie_google_reviews]` shortcode on any page. Full setup guide: [Connecting Google Reviews](https://docs.tracksies.com/docs/trustie-free/using-trustie/google-reviews/)

= Can I customise the colours and styling? =

Yes — Trustie has a built-in visual Designer (Trustie > Designer) where you can set brand colours, star styles, border radius, shadows, and more. It detects colours from your active theme automatically. [Designer guide](https://docs.tracksies.com/docs/trustie-free/using-trustie/customization/)

= Does this replace WooCommerce's built-in reviews? =

Trustie enhances them. It uses WooCommerce's native review system but gives you better-looking review cards, star summaries, rating breakdowns, and display shortcodes. Your existing reviews keep working.

= Can testimonials be auto-approved? =

Yes. Set a star rating threshold in settings — testimonials at or above that rating publish automatically. Below it, they go to moderation.

= Does Trustie help with SEO? =

Yes. Google Reviews output JSON-LD LocalBusiness and AggregateRating schema automatically. Testimonials output Review schema. WooCommerce product reviews use standard WooCommerce schema. All of this helps search engines display rich results with star ratings.

= Is the testimonial form spam-protected? =

Yes. Trustie includes honeypot spam protection on the testimonial submission form. You can also require a minimum star rating and moderate submissions manually.

= Can I import testimonials from another plugin? =

Yes. Trustie auto-detects Strong Testimonials, Easy Testimonials, and Starter Templates and offers one-click import. You can keep or remove the originals. [Import tools guide](https://docs.tracksies.com/docs/trustie-free/using-trustie/import-tools/)

= How do I convert product comments to reviews? =

Go to Trustie > Settings > Import. If you have existing WordPress comments on WooCommerce products, Trustie can convert them to proper star-rated reviews with a configurable default rating. One click.

= How do review request emails work? =

When a WooCommerce order is marked complete, Trustie can automatically send an email asking the customer to leave a review. You set the delay (days after order), customise the email content with placeholders, and Trustie handles the rest. [Email setup guide](https://docs.tracksies.com/docs/trustie-free/using-trustie/review-emails/)

= What happens if I upgrade to Trustie Pro? =

All your existing settings, reviews, and testimonials stay exactly as they are. Pro adds features on top — photo reviews, Q&A, custom forms, multi-step email sequences, advanced moderation, and import from Judge.me, Yotpo, and Stamped. If you ever deactivate Pro, everything gracefully falls back to Free. [See what Pro adds](https://docs.tracksies.com/docs/trustie-free/upgrade/trustie-pro/)

= Where is my data stored? =

In your WordPress database. On your server. Trustie is fully self-hosted — no external servers, no API calls to our infrastructure, no data leaving your site. If you uninstall Trustie, your reviews and testimonials remain in your database.

= Is Trustie accessible? =

We've built Trustie with accessibility as a priority — keyboard navigation, visible focus indicators, screen reader announcements, and descriptive aria-labels throughout. We test against WCAG 2.1 AA guidelines and actively work to improve accessibility with every update. If you find something we've missed, please let us know.

== Screenshots ==

1. Product reviews with aggregate star rating, rating breakdown, and review cards with verified purchase badges
2. Visual Designer — customise brand colours, star styles, and UI appearance with live preview
3. Floating review widget showing reviews from all sources with tabs for Products and Google
4. Review submission form with star rating selector and the floating widget alongside
5. Reviews page with tabs for All Reviews, Product Reviews, Testimonials, and Google Reviews
6. Settings page — testimonial configuration, form settings, shortcode reference sidebar
7. Feature toggles — enable or disable individual Trustie features from the Settings panel
8. Debug logging — built-in diagnostic log with colour-coded entries for troubleshooting
9. Product page star rating display on a WooCommerce product

== Changelog ==

= 1.0.5 =
* Fix: All CSS/JS now loaded via wp_enqueue_style/wp_enqueue_script — zero inline style/script tags
* Fix: All output properly escaped with wp_kses_post/esc_attr/esc_html — zero phpcs suppressions
* Fix: POST data sanitized before json_decode and regex processing
* Fix: File paths use plugin_dir_path() instead of WP_PLUGIN_DIR
* Fix: Appsero SDK restructured into includes/vendor/trustie-appsero/

= 1.0.4 =
* Fix: Reviews page performance — batch meta/product queries (800+ queries to ~10)
* Fix: Floating widget CSS/fonts not loading on non-product pages
* New: Reviews page transient caching with 5-minute TTL, auto-invalidated on review changes
* New: Lightweight widget-only CSS enqueue — saves ~30KB on non-review pages

= 1.0.3 =
* New: Unified email system — review request emails use Brand Hub wrap_document()
* New: All WooCommerce emails automatically styled with Brand Hub colours

= 1.0.2 =
* Fix: Designer Interface tab cleaned up (UI Style only)
* New: Emails tab in Designer for header/footer and social link settings

= 1.0.1 =
* Fix: Review request cron now queries shipped orders when HQ is active
* Fix: Prevent double-scheduling when both Trustie and HQ set review request due dates

= 1.0.0 =
* Initial release
* Product review shortcodes (rating, reviews, review form)
* Testimonial collection and display with customizable star colors
* Google Reviews shortcode with JSON-LD schema markup
* Floating reviews widget showing reviews from all sources
* Standalone /reviews/ page (works without WooCommerce)
* Review request emails after WooCommerce orders
* Visual Designer for customizing colors and branding
* WCAG 2.1 AA accessibility compliance

== Upgrade Notice ==

= 1.0.5 =
Security and compliance improvements. All output escaping and file operations updated to WordPress best practices.

= 1.0.0 =
Welcome to Trustie! Reviews, testimonials, and Google Business reviews for WordPress — free, self-hosted, and yours.

== Privacy ==

Trustie uses the Appsero SDK for optional, opt-in diagnostic data collection. This helps us troubleshoot issues and improve the plugin.

* **Tracking is disabled by default.** Data is only collected after you explicitly allow it via the admin notice on activation.
* **What is collected (when opted in):** Active theme and PHP version.
* **When:** Once per week via a scheduled event, only if opted in.
* **You can opt out at any time** from the admin notice or plugin settings.

[Appsero Terms of Service](https://appsero.com/terms) | [Appsero Privacy Policy](https://appsero.com/privacy)

== External Services ==

This plugin connects to the following external services:

= Google Places API =

Trustie uses the Google Places API to retrieve your Google Business reviews for display on your site.

* **What data is sent:** Your Google API key and Place ID (both configured by you in plugin settings)
* **When:** When a page containing the `[trustie_google_reviews]` shortcode is loaded, or when you test the connection from Settings > Google Reviews. Results are cached for 24 hours to minimise requests
* **No visitor data is sent to Google** — only your business credentials are used to fetch your own reviews

[Google Terms of Service](https://policies.google.com/terms) | [Google Privacy Policy](https://policies.google.com/privacy)

= Appsero =

Trustie uses the Appsero SDK for optional, opt-in diagnostic data collection.

* **Tracking is disabled by default.** Data is only collected after you explicitly allow it via the admin notice shown on plugin activation
* **What data is sent (when opted in):** Site URL, admin email, WordPress version, PHP version, server environment details, active plugin/theme information, and plugin version
* **When:** Once per week via a scheduled event, only if you have opted in
* **You can opt out at any time** from the admin notice or plugin settings

[Appsero Terms of Service](https://appsero.com/terms-conditions/) | [Appsero Privacy Policy](https://appsero.com/privacy-policy/)

= icanhazip.com (Cloudflare) =

When you opt in to Appsero diagnostic tracking (see above), Trustie uses [icanhazip.com](https://icanhazip.com/) to determine your server's public IP address for environment diagnostics. This service is operated by [Cloudflare, Inc.](https://www.cloudflare.com/).

* **What data is sent:** A simple HTTP GET request with no payload
* **When:** Only when you have opted into Appsero tracking. Not called if tracking is disabled (the default)
* **What is returned:** Your server's public IP address, which is included in the Appsero diagnostic data

[Cloudflare Terms of Use](https://www.cloudflare.com/terms/) | [Cloudflare Privacy Policy](https://www.cloudflare.com/privacypolicy/)
