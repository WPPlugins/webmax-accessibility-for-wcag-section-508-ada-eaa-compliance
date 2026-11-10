=== WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA ===
Contributors: webmaxco
Tags: accessibility, wcag, ada, section-508, eaa
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a WebMax accessibility widget so visitors can adjust text, contrast, and navigation for WCAG, Section 508, ADA, and EAA needs.

== Description ==

This plugin connects your WordPress site to the [WebMax](https://webmax.co/) accessibility service and loads an accessibility widget on your front end after you connect an account.

This is the official WordPress plugin from WebMax (webmax.co).

**What this plugin does**

* Loads the WebMax accessibility widget on your public pages when your account is connected
* Lets you customize widget colors, position, language, statement link, and trigger options
* Syncs those settings with your WebMax account
* Shows plan/subscription status and lets you start checkout on WebMax
* Displays an accessibility statement generated for your site
* Includes a dashboard with plan and usage status, plus an automated check score for your home page (scanned with the widget turned off). Some issues can only be found by a manual review.

**External service**

This plugin is a client for the WebMax accessibility service. Widget CSS and JavaScript ship inside the plugin (`public/css/`, `public/js/`) and are not loaded from remote CDNs. The plugin calls WebMax over HTTPS only for account/API operations (service calls):

* API and account: `https://webmax.co/api/v1/`
* Widget initialization: `https://webmax.co/api/initWidget` (proxied through this site’s REST route when serving the front-end widget)

A WebMax account is required. Data sent may include your site URL/domain, account email, authentication token, widget customization settings, subscription/billing requests, and (when you run an automated check) scan requests for your site URL.

Creating an account, connecting the plugin, saving settings, managing billing, and running automated checks are user-initiated actions from the WordPress admin.

The plugin does not add promotional “Powered by” credits or external marketing links on the public site.

* Terms of Service: https://webmax.co/pages/term-and-conditions
* Privacy Policy: https://webmax.co/pages/privacy-and-cookies-policy

**Plans and free trial**

A WebMax account is required to turn on the widget. Paid plans are Starter ($19 a month), Business ($49 a month) and Pro ($99 a month). The Plan & Subscription tab and [webmax.co/pricing-plans](https://webmax.co/pricing-plans) list what each plan includes.

Try it free for 30 days: up to 1,000 page views a month, no card needed, and you're never charged automatically.

After activation, go to **WebMax → Accessibility Controls**, connect your account under **Plan & Subscription**, then customize the widget.

== Installation ==

1. Upload the `webmax-accessibility-for-wcag-section-508-ada-eaa-compliance` folder to `/wp-content/plugins/`
2. Activate the plugin through the Plugins screen in WordPress
3. Go to WebMax → Accessibility Controls
4. Connect your WebMax account under Plan & Subscription
5. Customize the widget and save your changes

== Frequently Asked Questions ==

= Do I need a WebMax account? =

Yes. The widget and cloud settings require a WebMax account. You can register or log in from the Plan & Subscription tab.

= Why is the widget not showing on my site? =

The front-end widget loads only after a WebMax account is connected and the site has an active app ID. Confirm the status badge shows that accessibility is on.

= Does deactivating the plugin delete my settings? =

No. Deactivation keeps your settings. Deleting the plugin removes stored options from WordPress.

= Are passwords stored in WordPress? =

No. Login and registration send credentials to WebMax over HTTPS. WordPress only stores the returned account token and site identifiers.

= Does this plugin guarantee legal compliance? =

No. The plugin provides an accessibility widget and related tools. It does not provide legal advice and does not guarantee ADA, WCAG, or other regulatory compliance.

= Is this plugin translation-ready? =

Yes. Strings use the `webmax-accessibility-for-wcag-section-508-ada-eaa-compliance` text domain.

== Screenshots ==

1. Dashboard with status, usage, and automated check score (sample values)
2. Widget customization with live preview
3. The widget panel open on a blog post, with Dark Contrast turned on
4. Accessibility profiles in the widget panel
5. Plan & Subscription tab with plan options

== Development / Source ==

The WordPress plugin PHP, admin assets, and styles are GPL-2.0-or-later (see `LICENSE`).

The front-end accessibility widget ships as a production Webpack build in `public/js/main.js` (`mode: production`, `devtool: false`, no `eval()` / eval source maps).

Human-readable TypeScript source, Webpack config, and package.json are in `widget-src/`. Build steps are in `widget-src/README.md` and `public/js/README.md`.

Third-party libraries bundled in `public/js/main.js` (@popperjs/core, axios) are attributed in `licenses.txt`.

== Changelog ==

= 1.0.1 =
* This plugin's widget no longer adds placeholder alt text or labels to your pages, and keeps existing ones.
* The widget no longer changes roles, link targets, headings or background-image sections on your pages.
* The widget no longer marks a page as English when the page doesn't declare a language. Your theme's language setting is left as it is.
* The button that opens the widget is now named "Accessibility options" and reports whether the panel is open. The close button is named "Close accessibility options". Widget icons are marked as decorative.
* Renamed the accessibility profiles so each name describes the settings it turns on. Keyboard Navigation is unchanged.
* Dashboard: shows one automated check score for your home page, scanned with the widget turned off, with a note that some issues can only be found by a manual review. The with-widget score and the comparison figures are removed.
* The widget now uses the visitor's system fonts and no longer loads fonts from Google Fonts.
* Removed unused keyboard shortcut code from the widget.
* Renamed the plugin to "WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA". The plugin slug, folder and settings are unchanged.
* Readme: added plan prices and the free trial.
* The dashboard badge now says "Accessibility widget is on" or "Accessibility widget is off".

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.1 =
This plugin's widget no longer adds placeholder text or labels to your pages, profile names are clearer, and the dashboard shows a page-only automated check score.

= 1.0.0 =
Initial release
