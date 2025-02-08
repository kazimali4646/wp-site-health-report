# WP Site Health Report

A short weekly email that tells you whether your WordPress site needs attention, so you don't have to log in to find out.

## The report includes

- WordPress version, and whether an update is available
- PHP version, flagged when it no longer gets security fixes, plus the memory limit
- Plugins: installed, inactive, and every pending update (from → to)
- Pending theme updates
- Disk usage, flagged at 90% (when the host allows the check)
- Database size
- Site Health critical and recommended issue counts
- Posts published this week and comments awaiting moderation

The subject line says how many items need attention, so you can spot problems from your inbox.

## Setup

1. Copy to `wp-content/plugins/wp-site-health-report` and activate
2. Under **Settings → Health Report**, set the recipients and choose weekly, monthly or off
3. Click **Send a test report now**

Reports go out on Mondays at 09:00 site time, using `wp_mail()`. If emails don't arrive, set up an SMTP plugin.

## Filters

```php
// Flag PHP versions older than 8.2 instead of 8.1
add_filter( 'wpshr_min_supported_php', fn() => '8.2' );
```

## Requirements

- Requires: WordPress 6.4+, PHP 7.4+
- Tested up to: WordPress 6.7

## License

GPL-2.0-or-later
