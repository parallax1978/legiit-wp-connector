=== Legiit WP Connector ===
Contributors: legiit
Tags: gutenberg, saas, api, content-management, safe-edit
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WordPress site to Legiit Dashboard for safe, scoped editing of Gutenberg "Safe Edit Zones."

== Description ==

Legiit WP Connector allows the Legiit Dashboard SaaS (https://legiitdashboard.com) to remotely and safely edit content inside special Gutenberg blocks called "Safe Edit Zones." Only zone content can be modified — no other page content is ever touched.

**Features:**

* Gutenberg block with 9 zone types (headlines, CTAs, FAQs, testimonials, etc.)
* Secure pairing-code + scoped-token authentication
* Draft preview via clone posts for reliable cross-environment previews
* One-click publish and rollback
* Full audit logging of every change
* CORS locked to legiitdashboard.com
* Rate-limited write endpoints (60/min per token)

== Installation ==

1. Download the plugin ZIP file.
2. In WordPress Admin, go to Plugins → Add New → Upload Plugin.
3. Upload the ZIP and click Install Now.
4. Activate the plugin.
5. Go to Settings → Legiit Connector to generate a pairing code.

== Frequently Asked Questions ==

= Does this work with Elementor or Divi? =

No. This plugin is designed exclusively for the Gutenberg block editor.

= How do I connect my Legiit Dashboard? =

Generate a pairing code from Settings → Legiit Connector, then enter it in your Legiit Dashboard.

= Is my content safe? =

Yes. The plugin only modifies content inside Legiit Zone blocks. All other content is untouched. Every change creates a revision for easy rollback.

== Changelog ==

= 1.0.0 =
* Initial release.
