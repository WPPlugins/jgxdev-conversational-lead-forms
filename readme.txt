=== JGXDev Conversational Lead Forms ===
Contributors: jgxdev
Tags: contact form, lead generation, conversational form, webhook, elementor
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Conversational, one-question-at-a-time lead forms with email notifications, a submissions inbox and configurable webhooks.

== Description ==

JGXDev Conversational Lead Forms turns your contact forms into friendly conversations: visitors answer one question at a time, with keyboard shortcuts, smooth transitions and a progress bar.

**Features**

* Unlimited forms with a visual builder: short and long text, email, phone, number, dropdown, single and multiple choice cards, yes/no, date and consent questions.
* Optional welcome screen.
* After submitting, show a message without reloading the page or redirect to any URL.
* Admin notification and client confirmation emails with placeholders such as `{name}` or `{all_fields}`.
* Submissions inbox with search, filters, detail view and CSV export.
* Resend the admin email or the webhook for any submission.
* Webhook per form: choose which fields are sent, optional HMAC signature, automatic retries.
* Embed with the `[jgxlead id="123"]` shortcode or the "Lead Forms" widget for Elementor.
* Spam protection with a honeypot, a signed time trap and rate limiting. No external services.
* Privacy tools integration: personal data export and erasure.

== Installation ==

1. Upload the `jgxdev-conversational-lead-forms` folder to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate the plugin.
3. Go to **Lead Forms > Add New Form**, build your questions and publish.
4. Copy the shortcode from the "Embed" box, or add the "Lead Forms" widget in Elementor.

== Frequently Asked Questions ==

= Does it require Elementor? =

No. Elementor is optional; the shortcode works in any editor or theme.

= Emails are not arriving. =

This plugin uses `wp_mail()`. If your server cannot send email, install an SMTP plugin. The delivery status of every email is shown in the submissions list.

= How do I verify the webhook signature? =

If you set a signing secret, every request carries an `X-JGXLead-Signature` header with the value `sha256=` followed by the HMAC-SHA256 of the raw request body using your secret.

== External services ==

This plugin does not contact any external service by default. If you enable the webhook option on a form, each new submission (only the fields you select) is sent as a JSON POST request to the URL you enter. That service is chosen and configured by you; please review its terms and privacy policy.

== Screenshots ==

1. Conversational form on the front end.
2. Form builder.
3. Webhook settings.
4. Submission details with resend actions.

== Changelog ==

= 1.0.0 =
* Initial release.
