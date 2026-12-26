# Changelog

All notable changes to this project are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-26

### Added

- Send a push: write a notification in the dashboard, choose the phones and send it right away, or send it as a TODO.
- Dashboard: blocks for Pushimo Desktop and the Chrome extension, a clearer order, and a phone that shows example notifications arriving one by one.
- Website Health Check: alerts when your app goes down and when it is back, and reminders before the SSL certificate and the domain name expire. Included in the paid website plans. The checks run on Pushimo, not on your server.
- Connect with the one-time code from your Pushimo dashboard (Sites & shops). The app gets its own API key and shows up in your Pushimo dashboard. Disconnecting deletes that key.

### Changed

- The app counts as one website of your Pushimo website plan, the same plans as for WordPress: 1 website and 1,000 notifications a month for free. An API key you paste is swapped for the app's own key. With `PUSHIMO_API_KEY` in `.env` nothing changes.

## [1.0.0] - 2026-12-22

### Added

- Dashboard at `/pushimo` with plan, usage, phones, latest notifications and a test push, in light and dark mode.
- Twelve built-in events, and your own events from `config/pushimo-dashboard.php`.
- Notification history with search and filters.
- Quiet hours, phones per group of events, and control over what alerts say.
- `php artisan pushimo-dashboard:install`.
- Laravel 10, 11, 12 and 13.
