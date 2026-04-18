=== Trustie ===
Contributors: tracksies
Tags: reviews, testimonials, google reviews, ratings, stars
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.1.16
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reviews, testimonials, and Google reviews for WordPress. Works with or without WooCommerce.

== Description ==

Trustie brings reviews, testimonials, and Google Business reviews to any WordPress site. Use it standalone for testimonials and Google reviews, or pair it with WooCommerce for product reviews, star ratings, and review request emails.

= Works Without WooCommerce =

* **Google Reviews** — Display your Google Business reviews with star ratings, author names, and a "View on Google" link. Outputs JSON-LD schema for search engine rich results.
* **Testimonials** — Collect customer testimonials through a customizable form. Display them in grid, list, masonry, or slider layouts. Auto-approve above a rating threshold or moderate manually.
* **Floating Widget** — A slide-out panel that shows your latest reviews from all sources on every page.
* **Reviews Page** — A dedicated `/reviews/` page with tabs, filtering, and pagination. Works automatically — no WooCommerce needed.
* **Visual Designer** — Customize colors, star styles, and branding from Trustie > Designer.

= With WooCommerce =

Everything above, plus:

* **Product Reviews** — Replace WooCommerce's default reviews with better-looking cards, star summaries, and rating breakdowns.
* **Star Ratings** — Display average ratings anywhere with shortcodes. Lightweight loop stars for product archives.
* **Review Request Emails** — Automatically email customers after purchase asking for a review.
* **Convert Comments to Reviews** — Turn existing WordPress product comments into star-rated WooCommerce reviews with a configurable default rating.
* **Sync Product Ratings** — Recalculate average ratings and review counts across all products.

= Import Tools =

* **Import Testimonials** — Automatically detects and imports testimonials from Strong Testimonials, Easy Testimonials, and Starter Templates. Originals can be kept or removed.
* **Convert Product Comments** — If you have product comments from before WooCommerce reviews were enabled, convert them to proper reviews with star ratings in one click.

= Accessibility =

Trustie meets WCAG 2.1 AA standards: keyboard navigation, visible focus indicators, screen reader announcements for form submissions and content loading, and descriptive labels on all interactive controls.

= Shortcodes =

**Google Reviews** (no WooCommerce needed)

`[trustie_google_reviews]` — Display your Google Business reviews with aggregate rating and schema markup. Requires a Google API key and Place ID (Settings > Google Reviews).

**Testimonials** (no WooCommerce needed)

`[trustie_testimonials]` — Display testimonials in grid, list, or masonry layout.
`[trustie_testimonial_form]` — Customer testimonial submission form.
`[trustie_testimonial_slider]` — Auto-advancing testimonial carousel.
`[trustie_testimonial_grid]` — Convenience grid layout wrapper.

**Product Reviews** (WooCommerce required)

`[trustie_reviews]` — Reviews for a specific product with optional form and summary.
`[trustie_all_reviews]` — Reviews from all products in a grid.
`[trustie_reviews_page]` — Full reviews page with pagination.
`[trustie_review_form]` — Standalone review submission form.
`[trustie_rating]` — Average star rating for a product.
`[trustie_rating_badge]` — Compact rating badge (stars + count in one line).
`[trustie_loop_stars]` — Lightweight stars optimized for product archives.

Every shortcode accepts optional attributes for customization. See the [shortcode reference](https://doc.tracksies.com/docs/trustie-free/shortcode-reference/) for full details.

= Premium Add-ons =

* **Trustie Pro** — Photo reviews, custom review forms, advanced filtering, enhanced widget controls.
* **Tracksies HQ** — Customer intelligence, order management, badges, email templates.

Visit [tracksies.com](https://tracksies.com) to learn more.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/trustie/` or install through the WordPress plugin screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. For Google reviews: Go to Trustie > Settings > Google Reviews and enter your API key and Place ID.
4. For testimonials: Add `[trustie_testimonials]` and `[trustie_testimonial_form]` to any page.
5. For product reviews: Ensure WooCommerce is installed and activated.
6. Customize colors and branding in Trustie > Designer.

== Frequently Asked Questions ==

= Does this work without WooCommerce? =

Yes. Google reviews, testimonials, the floating widget, and the reviews page all work without WooCommerce. Product review features (star ratings, review lists, review forms) require WooCommerce.

= How do I show Google reviews? =

1. Create a Google API key with the Places API enabled.
2. Find your Google Place ID.
3. Enter both in Trustie > Settings > Google Reviews.
4. Add `[trustie_google_reviews]` to any page.

Google's API returns up to 5 individual reviews, but the aggregate rating reflects all your Google reviews.

= Can I customize the colors? =

Yes. Go to Trustie > Designer to set colors for stars, buttons, cards, and accents. Colors are applied site-wide through CSS variables.

= Does this create its own review system? =

For product reviews: No. Trustie displays your existing WooCommerce reviews (stored in wp_comments). It does not create separate tables.

For testimonials: Yes. Trustie creates a Testimonials custom post type to store customer testimonials separately from product reviews.

= Can testimonials be auto-approved? =

Yes. Set an auto-approve threshold in Trustie > Settings. Testimonials at or above your threshold are published automatically. Lower-rated testimonials are held for manual review.

= Does Trustie help with SEO? =

Yes. Trustie outputs JSON-LD structured data (LocalBusiness, AggregateRating, Review schema) that Google uses for rich results in search. This is automatic — no configuration needed.

= Is the testimonial form spam-protected? =

The form uses WordPress nonces for security. For additional spam protection, we recommend a CAPTCHA plugin like hCaptcha or reCAPTCHA.

= Can I import testimonials from another plugin? =

Yes. Trustie detects testimonials from Strong Testimonials, Easy Testimonials, and Starter Templates automatically. Go to Trustie > Settings > Testimonials (or the Import tab) and click Import. You can choose to keep or remove the originals.

= How do I convert product comments to reviews? =

If you have WordPress comments on products from before WooCommerce reviews were enabled, go to Trustie > Settings > Product Reviews. The "Convert Comments to Reviews" section lets you assign a default star rating and convert them in one click. You can edit individual ratings afterwards.

= How do review request emails work? =

When WooCommerce is installed, Trustie can automatically email customers after a purchase asking them to leave a review. You can configure this in Trustie > Settings > Review Requests.

**Timing:** Emails are scheduled when an order reaches "Processing" status. The delay (how many days after purchase) is configurable in settings.

**Smart cancellation:** Review requests are automatically cancelled when:

* The order is cancelled or refunded
* The order payment fails
* The customer initiates a return for the order
* The customer submits a review (for any product on the order)
* The customer clicks the unsubscribe link in the email

This means customers will never receive a review request for an order that went wrong.

= What happens if I upgrade to Trustie Pro? =

Pro adds features on top of Free. When you activate Pro, Free is automatically deactivated. All your settings, reviews, and testimonials carry over — nothing is lost.

== Screenshots ==

1. Google reviews display with aggregate rating
2. Testimonial grid layout
3. Testimonial submission form
4. Floating reviews widget
5. Product review cards with star ratings
6. Visual Designer color customization

== Privacy Policy ==

Trustie uses [Appsero](https://appsero.com) SDK to collect some telemetry data upon user's confirmation. This helps us to troubleshoot problems faster & make product improvements.

Appsero SDK **does not gather any data by default.** The SDK only starts gathering basic telemetry data **when a user allows it via the admin notice**. We collect the data to ensure a great user experience for all our users.

Integrating Appsero SDK **DOES NOT IMMEDIATELY** start gathering data, **without confirmation from users in any case.**

Learn more about how [Appsero collects and uses this data](https://appsero.com/privacy-policy/).

== External Services ==

This plugin connects to the following external services:

= Google Places API =

Trustie uses the [Google Places API](https://developers.google.com/maps/documentation/places/web-service) to retrieve your Google Business reviews for display on your site.

* **What data is sent:** Your Google API key and Place ID (both configured by you in plugin settings).
* **When:** When a page containing the `[trustie_google_reviews]` shortcode is loaded, or when you test the connection from Settings > Google Reviews. Results are cached for 24 hours to minimize requests.
* **No visitor data is sent to Google** — only your business credentials are used to fetch your own reviews.
* [Google Terms of Service](https://cloud.google.com/maps-platform/terms)
* [Google Privacy Policy](https://policies.google.com/privacy)

= Appsero =

Trustie uses the [Appsero](https://appsero.com) SDK for optional, opt-in diagnostic data collection. This helps us troubleshoot issues and improve the plugin.

* **Tracking is disabled by default.** Data is only collected after you explicitly allow it via the admin notice shown on plugin activation.
* **What data is sent (when opted in):** Site URL, admin email, WordPress version, PHP version, server environment details, active plugin/theme information, and plugin version.
* **When:** Once per week via a scheduled event, only if you have opted in.
* **You can opt out at any time** from the admin notice or plugin settings.
* [Appsero Terms of Service](https://appsero.com/terms-conditions/)
* [Appsero Privacy Policy](https://appsero.com/privacy-policy/)

= icanhazip.com (Cloudflare) =

When you opt in to Appsero diagnostic tracking (see above), Trustie uses [icanhazip.com](https://icanhazip.com/) to determine your server's public IP address for environment diagnostics. This service is operated by [Cloudflare, Inc.](https://www.cloudflare.com/).

* **What data is sent:** A simple HTTP GET request with no payload.
* **When:** Only when you have opted into Appsero tracking. Not called if tracking is disabled (the default).
* **What is returned:** Your server's public IP address, which is included in the Appsero diagnostic data.
* [Cloudflare Terms of Use](https://www.cloudflare.com/terms/)
* [Cloudflare Privacy Policy](https://www.cloudflare.com/privacypolicy/)

== Changelog ==

= 1.1.16 =
* Fix: Floating widget review summary now renders "Based on N reviews" and the sources line on separate lines instead of collapsing inline
* Fix: Widget star colours respect Brand Hub variable with fallback
* Fix: Review request cron recovers cleanly from a stalled state
* Improvement: Review tile polish — uppercase labels, smaller scale indicator, 2-col grid for custom fields, slider rendering for scale fields
* Improvement: Custom form fields hidden on reviews-archive tiles (belong on product page only)
* Fix: Feature registration cleanup — removed ghost toggles and duplicates

= 1.1.15 =
* Fix: Testimonial shortcode now respects the columns layout setting (was defaulting to 3 instead of 2 on fresh installs)

= 1.1.14 =
* Fix: Removed dark mode styles from floating widget — widget now always renders with Brand Hub colours regardless of device theme
* Fix: Testimonial slider track no longer wraps cards incorrectly
* Fix: Slider navigation hover uses star colour variable instead of inline styles
* Fix: Removed inline slider CSS in favour of CSS variables from Brand Hub

= 1.1.13 =
* Improvement: Font override fields and CSS variable fallbacks

= 1.1.12 =
* Fix: Body font now correctly inherits theme font (CSS sync from Pro)
* Fix: Font capture reads from content text instead of document.body

= 1.1.11 =
* Fix: Google Reviews tab no longer shows on Reviews Page when API is not configured
* Fix: Floating widget tab star icon now matches text colour instead of forcing gold
* Fix: Display Name field shown for all reviewers (logged-in users can edit, pre-filled from profile)
* Improvement: Appsero tracking limited to environment data only — no personal info collected

= 1.1.10 =
* Fix: WordPress 6.7 translation loading notice — defer Appsero SDK init to init hook

= 1.1.1 =
* Sync: Shared features class v2.0.0 and settings template synced with Pro

= 1.1.0 =
* Major: Plugin-owned feature registration — Trustie Free now registers its own features independently

= 1.0.6 =
* Fix: Floating widget review count and source breakdown now use accurate DB totals
* Fix: Widget handles WP_Error from unconfigured Google Reviews without crashing

= 1.0.5 =
* Fix: Designer settings not saving — hidden logo width field blocked form submission (added novalidate)
* Fix: Google reviews CSS registered too early — moved to proper enqueue hooks

= 1.0.4 =
* Fix: Reviews page performance — batch meta/product queries (800+ queries → ~10)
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

= 1.0.0 =
Initial release of Trustie.
