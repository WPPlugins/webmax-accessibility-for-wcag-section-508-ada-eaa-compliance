=== WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA ===
Contributors: webmaxco
Tags: accessibility, accessibility-toolbar, toolbar, ada, wcag
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an accessibility toolbar to WordPress. Visitors adjust text size, spacing, contrast and font. Free plan for one site, no card needed.

== Description ==

The WebMax Accessibility Toolbar adds an accessibility button to your WordPress site. Visitors can open it to change text size, spacing and contrast, switch to a readable font, or adjust line height and letter spacing. These changes happen in the visitor's own browser and don't edit your theme, content or code. It helps visitors. It doesn't replace fixing your site. The plugin screens call it the WebMax Accessibility Toolbar.

To set it up, activate the plugin, enter an email and password, and turn the toolbar on. The Free plan is the full toolbar for one site, up to 1,000 page views a month, no card needed.

Want a first look at your site? WebMax's own free scanner at https://webmax.co/audit finds common accessibility issues on one page. It's a free, automated, partial check of one public page. It won't catch everything a person would, and it isn't a full audit.

This is the official WordPress plugin from WebMax (webmax.co).

[youtube https://www.youtube.com/watch?v=UCGsNswk8DM]

**What this plugin does**

* Opens a one-step Free setup screen when you activate the plugin
* Loads the WebMax Accessibility Toolbar on your public pages when your account is connected
* Lets you customize toolbar colors, position, language, statement link, and trigger options
* Syncs those settings with your WebMax account
* Shows your plan, your page views used this month, and lets you start checkout on WebMax
* Displays an accessibility statement generated for your site
* Includes a dashboard with plan and usage status, plus automated check results for your home page (scanned with the widget turned off). Some issues can only be found by a manual review.

You can turn on one-click changes for six common issues: a missing page language, icon-only buttons and links with no name, vague "Read more" links, images with no alt text, low-contrast text set in inline styles, and a missing keyboard focus outline. Alt text is copied from text already on the page (a figure caption, link label, or image title), so please check it. If a change can't tell what an item is for, it leaves that item alone. Each one starts off. You can preview a change, switch it off, and see a change log. Nothing stored on your site is edited; the changes are added as each page is sent. These changes don't replace a person reviewing and fixing your site.

**External service**

This plugin is a client for the WebMax accessibility service. All of the service calls below go to WebMax's own service. The plugin does not call third-party products. Widget CSS and JavaScript ship inside the plugin (`public/css/`, `public/js/`) and are not loaded from remote CDNs. The plugin calls WebMax over HTTPS only for account/API operations (service calls):

* API and account: `https://webmax.co/api/v1/`
* Widget initialization: `https://webmax.co/api/initWidget` (proxied through this site’s REST route when serving the front-end widget)

A WebMax account is required. Data sent may include your site URL/domain, account email, authentication token, widget customization settings, subscription/billing requests, and (when you run an automated check) scan requests for your site URL.

Creating an account, signing in, connecting the plugin, saving settings, managing billing, and running automated checks are user-initiated actions from the WordPress admin. When you click Create Free Account & Turn On Toolbar, your email and password are sent to WebMax over HTTPS to create or sign in to your account.

Nothing is sent to WebMax before you connect your account: the plugin does not load plans, usage or the widget until then. After you connect, each page view on your site loads the widget through this site's REST route, which calls `https://webmax.co/api/initWidget`; WebMax counts that call as one page view for your plan. The plugin's own status checks use `initWidget?check=1`, which WebMax does not count. The dashboard reads your plan and usage from `https://webmax.co/api/v1/sites/{app id}/dashboard`.

The plugin does not add promotional “Powered by” credits or external marketing links on the public site unless you turn on the optional “Powered by WebMax” link yourself (Settings; off by default).

The free scanner at https://webmax.co/audit is WebMax's own page. This plugin does not load or call that scanner by itself; the link above is for a check you can run in your browser.

One-click changes run on your site. They do not call WebMax's servers. The preview button loads your own home page once.

* Terms of Service: https://webmax.co/pages/term-and-conditions
* Privacy Policy: https://webmax.co/pages/privacy-and-cookies-policy

**Plans**

A WebMax account is required to turn on the toolbar.

* Free: The full WebMax Accessibility Toolbar on every page of your 1 site, up to 1,000 page views a month. No card needed.
* Starter: Everything in Free, plus up to 100k page views a month, 1 site per paid widget (add more anytime), a short code snippet for other websites, and email support.
* Business: Everything in Starter, plus up to 1M page views a month (10 times Starter's limit), 1 site per paid widget (add more anytime), a short code snippet for other websites, and email support.
* Pro: Everything in Business, plus up to 5M page views a month and up to 2 hours a month of simple fixes by our team. Unused time doesn't carry over.

Every paid plan works on every page of your site. Yearly plans: cancel within 30 days of purchase for a full refund. After 30 days, yearly plans aren't refunded. Monthly plans: cancel anytime; the current month isn't refunded.

Current details and prices are at [webmax.co/pricing-plans](https://webmax.co/pricing-plans).

**About WebMax**

WebMax makes website accessibility tools for small businesses. Start with our free scan of one public page, with no sign-up. It's a free, automated, partial check of one page. It won't catch everything a person would, and it isn't a full audit. Then add the WebMax Accessibility Toolbar to every page of your site. Visitors get an accessibility button that helps them adjust how they use a page. It helps visitors. It doesn't replace fixing your site. When you need more, our team can help fix the issues we find.

== Installation ==

1. In your WordPress admin, go to Plugins → Add Plugin.
2. Search for "WebMax Accessibility", then click Install Now and Activate.
3. WordPress opens the WebMax setup screen. (If it doesn't, click WebMax in the sidebar, then Plan & Subscription.)
4. Enter your email and choose a password, then click Create Free Account & Turn On Toolbar. Already have a WebMax account? Click Sign in.
5. When you see "Your toolbar is live" and the badge says "Toolbar is on," click View your site. To change colors, position or language, open the Customize Toolbar tab and save.

Or upload the plugin folder from the WordPress.org listing to `/wp-content/plugins/`, activate it, then follow steps 3–5.

== Frequently Asked Questions ==

= How do I add an accessibility toolbar to my WordPress site? =

Install the WebMax Accessibility Toolbar from Plugins > Add Plugin in your WordPress admin, activate it, enter your email and a password, and click Create Free Account & Turn On Toolbar. When you see "Your toolbar is live", the toolbar is on your site.

= What can visitors change with the toolbar? =

Visitors can change text size, content scaling, line height, letter spacing and text alignment, switch to a readable font, highlight titles and links, and choose dark, light or high contrast. These changes happen in the visitor's own browser.

= Is there a free plan? =

Yes. The Free plan is the full toolbar for one site, up to 1,000 page views a month, with no card needed. The count starts again on the 1st (UTC). You can pick a plan any time.

= Does an accessibility toolbar make my website accessible? =

No. It helps visitors. It doesn't replace fixing your site. If you want help with that work, our team can help fix the issues we find.

= How can I check my site's accessibility? =

Try the free WebMax scan at https://webmax.co/audit. It's a free, automated, partial check of one public page. It won't catch everything a person would, and it isn't a full audit.

= Do I need a WebMax account? =

Yes. The toolbar needs a WebMax account. The Free plan needs only an email and a password, and you can create an account or sign in from the setup screen.

= Why is the toolbar not showing on my site? =

The toolbar loads only after a WebMax account is connected. Check that the badge says "Toolbar is on".

= Does deactivating the plugin delete my settings? =

No. Deactivation keeps your settings. Deleting the plugin removes stored options from WordPress.

= Are passwords stored in WordPress? =

No. Login and registration send credentials to WebMax over HTTPS. WordPress only stores the returned account token and site identifiers.

= Is this plugin translation-ready? =

Yes. Strings use the `webmax-accessibility-for-wcag-section-508-ada-eaa-compliance` text domain.

== Screenshots ==

1. Set up the free WebMax Accessibility Toolbar: enter your email and password, then click one button.
2. "Your toolbar is live": the toolbar is on, with a View your site button.
3. The toolbar open on a sample site: font size, readable font, line height, letter spacing and contrast for visitors.
4. The Customize Toolbar tab: color, header text, language and position, with a live preview.
5. The Connect Now notice in the WordPress dashboard. You can dismiss it.

== Development / Source ==

The WordPress plugin PHP, admin assets, and styles are GPL-2.0-or-later (see `LICENSE`).

The front-end accessibility widget ships as a production Webpack build in `public/js/main.js` (`mode: production`, `devtool: false`, no `eval()` / eval source maps).

Human-readable TypeScript source, Webpack config, and package.json are in `widget-src/`. Build steps are in `widget-src/README.md` and `public/js/README.md`.

Third-party libraries bundled in `public/js/main.js` (@popperjs/core, axios) are attributed in `licenses.txt`.

== Changelog ==

= 1.3.0 =
* Adds One-click changes (all six start switched off, with a home-page preview, undo by switching off, and a change log):
  * Page language when <html> has no lang attribute
  * Names for icon-only buttons and links when their purpose is clear
  * Clearer names for vague "Read more" / "Learn more" / "Click here" links
  * Alt text copied from text already on the page (figure caption, link label, or image title) for images with no alt attribute; please check it
  * Contrast adjustments for low-contrast text where both text and background colors are set in inline styles
  * Keyboard focus outline style for Tab navigation, without changing layout or overriding existing focus styles
* Nothing stored on your site is edited; changes are added as each page is sent. Common page caches are cleared when switches are saved.
* These changes help with some common issues. They don't replace fixing your site.
* Adds a "Get started in 3 steps" box to the Dashboard tab: create your free account, customize the toolbar, view your site. It can be hidden once all three steps are done.
* Adds a dismissible notice on the plugin's settings page after a connected site has used the plugin for 14 days, asking if the administrator would leave an honest WordPress.org review. The notice can be dismissed or snoozed and does not change plugin features.
* Updates the Plan & Subscription tab to match webmax.co/pricing-plans: removes the retired Trial Plan / Start Trial card, adds the "Two months free" yearly billing note, and adds a Compare features table.

= 1.1.0 =
* One-step Free setup: activating the plugin opens a setup screen where you enter an email and password to turn the toolbar on.
* Free plan: the full toolbar for one site, up to 1,000 page views a month, no card needed. The dashboard shows your page views used this month, with a calm notice at about 80% and at 100% (dismissible for the month).
* Adds a dismissible "Connect Now" notice in the WordPress dashboard until you connect.
* Plugin screens now say "WebMax Accessibility Toolbar", with a "Toolbar is on / off" badge and a "Customize Toolbar" tab.
* No call to WebMax for plans until your account is connected.
* The plugin's own status checks are no longer counted as page views.
* Optional "Powered by WebMax" link, off by default.
* Readme: added the Free plan, page-view limits and the free scanner line.

= 1.0.1 =
* This plugin's widget no longer adds placeholder alt text or labels to your pages, and keeps existing ones.
* The widget no longer changes roles, link targets, headings or background-image sections on your pages.
* The widget no longer marks a page as English when the page doesn't declare a language. Your theme's language setting is left as it is.
* The button that opens the widget is now named "Accessibility options" and reports whether the panel is open. The close button is named "Close accessibility options". Widget icons are marked as decorative.
* Renamed the accessibility profiles so each name describes the settings it turns on. Keyboard Navigation is unchanged.
* Dashboard: shows automated check results for your home page, scanned with the widget turned off, with a note that some issues can only be found by a manual review. The with-widget results and the comparison figures are removed.
* The widget now uses the visitor's system fonts and no longer loads fonts from Google Fonts.
* Removed unused keyboard shortcut code from the widget.
* Renamed the plugin to "WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA". The plugin slug, folder and settings are unchanged.
* Readme: added plan prices.
* The dashboard badge now says "Accessibility widget is on" or "Accessibility widget is off".

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.3.0 =
Adds six optional One-click changes (all six start switched off, with a preview, undo, and change log). They don't replace fixing your site. Also updates the Plan & Subscription tab to match webmax.co/pricing-plans.

= 1.1.0 =
Adds one-step Free setup and a Free plan (1,000 page views a month). Status checks no longer count as page views.

= 1.0.1 =
This plugin's widget no longer adds placeholder text or labels to your pages, profile names are clearer, and the dashboard shows page-only automated check results.

= 1.0.0 =
Initial release
