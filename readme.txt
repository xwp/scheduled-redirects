=== Scheduled Redirects ===
Contributors: xwp
Tags: redirects, schedule, redirection, cache, wpvip, automation
Requires at least: 6.5
Tested up to: 6.7
Requires PHP: 8.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Schedule activation and deactivation of Redirection Plugin redirects with automatic WPVIP cache purging.

== Description ==

Scheduled Redirects is a companion plugin for the [Redirection Plugin](https://wordpress.org/plugins/redirection/) that adds the ability to schedule when redirects should be activated and deactivated. Perfect for time-sensitive campaigns, seasonal promotions, or temporary redirects.

Built by [XWP](https://xwp.co) for WordPress VIP environments.

= Key Features =

* **Scheduled Activation** - Set a future date/time for redirects to automatically enable
* **Scheduled Deactivation** - Set an end date/time for redirects to automatically disable
* **Automatic Cache Purging** - WPVIP edge cache is automatically purged when redirect status changes
* **Reliable Scheduling** - Uses Action Scheduler for dependable background processing
* **Simple Interface** - Clean admin UI under Tools menu with search and filtering
* **Create New Redirects** - Add new redirects with schedules directly from the plugin
* **Status Indicators** - Visual badges showing Active, Inactive, Scheduled, On Schedule, and Expired states

= Use Cases =

* **Seasonal Campaigns** - Schedule redirects for holiday promotions that automatically start and end
* **Product Launches** - Set up redirects to go live exactly when a product launches
* **Temporary Redirects** - Create time-limited redirects that automatically expire
* **Content Migrations** - Schedule URL changes to coincide with content updates
* **A/B Testing** - Rotate landing pages on a schedule

= How It Works =

1. The plugin adds scheduling fields to each redirect in the Redirection Plugin
2. When you set a start date, the redirect is disabled until that time
3. Action Scheduler triggers the activation at the scheduled time
4. When the end date arrives, the redirect is automatically disabled
5. WPVIP cache is purged automatically to ensure changes take effect immediately

= Requirements =

* WordPress 6.5 or higher
* PHP 8.4 or higher
* [Redirection Plugin](https://wordpress.org/plugins/redirection/) (must be active)
* Action Scheduler 3.8+ (bundled via Composer)

= WPVIP Compatibility =

This plugin is fully compatible with WordPress VIP environments:

* Automatically purges WPVIP edge cache when redirects change status
* Regenerates `.htaccess` for Apache-based redirect modules
* Uses VIP-approved coding standards and practices

= Developer Features =

* **Filterable Per-Page Count** - Use `scheduled_redirects_per_page` filter to customize pagination
* **Action Hooks** - Hook into `scheduled_redirects_enabled` and `scheduled_redirects_disabled` for custom integrations
* **Cache URL Filter** - Modify URLs to purge with `scheduled_redirects_purge_urls` filter
* **Centralized DateTime Handling** - Consistent timezone handling across all components

== Installation ==

= Automatic Installation =

1. Go to Plugins > Add New in your WordPress admin
2. Search for "Scheduled Redirects"
3. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin ZIP file
2. Go to Plugins > Add New > Upload Plugin
3. Upload the ZIP file and click "Install Now"
4. Activate the plugin

= Requirements Check =

After activation, the plugin will check for required dependencies:

* If the Redirection Plugin is not active, you'll see an admin notice
* If Action Scheduler is not available, scheduling features will be disabled with a notice

== Frequently Asked Questions ==

= Does this work with the free Redirection plugin? =

Yes! This plugin is designed to work with the free Redirection plugin available on WordPress.org.

= What happens if I delete a redirect that has a schedule? =

The schedule will be automatically removed and any pending scheduled events will be cleared.

= Does this purge WPVIP cache? =

Yes! When a redirect is activated or deactivated (manually or via schedule), the plugin automatically purges the WPVIP edge cache for that URL. This ensures visitors immediately see the updated redirect behavior.

= What if I'm not on WPVIP? =

The plugin works perfectly on non-WPVIP environments. The WPVIP cache purging simply won't run if the WPVIP functions aren't available. All other features work normally.

= What timezone does the plugin use? =

The plugin uses your WordPress site's configured timezone (Settings > General > Timezone). All scheduled times are displayed and processed in this timezone.

= How do I know if Action Scheduler is working? =

Go to Tools > Scheduled Actions in your WordPress admin. You should see pending actions for `scheduled_redirects_enable` and `scheduled_redirects_disable` for any redirects you've scheduled.

= Can I change how many redirects are shown per page? =

Yes! Add this to your theme's functions.php or a custom plugin:

`add_filter( 'scheduled_redirects_per_page', function() { return 50; } );`

== Screenshots ==

1. Main admin interface showing redirect list with schedule columns
2. Setting a scheduled start and end date for a redirect
3. Status badges showing different redirect states
4. Creating a new redirect with a schedule

== Changelog ==

= 1.0.0 =
* Initial release
* Schedule redirect activation with start dates/times
* Schedule redirect deactivation with end dates/times
* WPVIP edge cache purging integration
* Action Scheduler integration for reliable background processing
* Admin interface under Tools > Scheduled Redirects
* Search and filter functionality
* Create new redirects with schedules
* Status badges (Active, Inactive, Scheduled, On Schedule, Expired)
* Filterable items per page via `scheduled_redirects_per_page`

== Upgrade Notice ==

= 1.0.0 =
Initial release. Requires Redirection Plugin and Action Scheduler.

== Privacy Policy ==

Scheduled Redirects does not collect, store, or transmit any personal data. All schedule data is stored locally in your WordPress database.


== Credits ==

Developed by [XWP](https://xwp.co) for WordPress VIP environments.

This plugin integrates with:
* [Redirection Plugin](https://wordpress.org/plugins/redirection/) by John Godley
* [Action Scheduler](https://actionscheduler.org/) by Automattic
