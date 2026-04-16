=== JetX Booking - Google Calendar & Meet Integration ===
Contributors: jetxmedia
Author: JetX Media
Author URI: https://jetxmedia.com/
Plugin URI: https://jetxmedia.com/jetx-booking
Donate link: https://jetxmedia.com/
Tags: booking, appointments, scheduling, google calendar, google meet
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 6.9
Stable tag: 1.0.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

A lightweight custom booking system for WordPress that integrates seamlessly with Google Calendar and Google Meet.

== Description ==

JetX Booking is a custom-built WordPress plugin that provides a simple yet powerful appointment booking system. It allows your customers to book appointments directly from your website, which are automatically synchronized with your Google Calendar and include Google Meet video conferencing links.

**Key Features:**

- Easy-to-use booking form with customer information collection
- Automatic Google Calendar event creation for each booking
- Google Meet video conferencing links automatically generated for each appointment
- Admin settings page for Google API configuration
- Nonce-protected AJAX booking submission for enhanced security
- Comprehensive input sanitization and output escaping
- Mobile-responsive booking form
- Email notifications via WordPress (integrates with your site's email settings)

**Use Cases:**

JetX Booking is ideal for consultants, coaches, service providers, and small businesses that need a straightforward way to manage online appointments without the complexity of enterprise-level booking systems.

== Installation ==

1. Download the plugin zip file
2. Go to your WordPress admin dashboard
3. Navigate to Plugins > Add New
4. Click "Upload Plugin" and select the jetx-booking.zip file
5. Click "Install Now" and then "Activate"
6. Go to JetX Booking in the admin menu to configure your Google API credentials
7. Add the shortcode `[jetx_booking_form]` to any page or post where you want the booking form to appear

**Important:** This plugin requires Composer dependencies to be installed on your server. After uploading the plugin, connect via SSH and run `composer install` in the plugin directory.

== Configuration ==

1. Create a Google Cloud project at https://console.cloud.google.com/
2. Enable the Google Calendar API
3. Create an OAuth 2.0 Client ID (Web application type)
4. Add your site URL as an authorized redirect URI: `https://yourdomain.com/wp-admin/admin.php?page=jetx-booking`
5. Copy your Client ID and Client Secret
6. Go to JetX Booking settings in your WordPress admin
7. Enter your Client ID and Client Secret
8. Click "Authorize with Google" and follow the prompts
9. Add the email address you're authorizing as a "Test User" in your Google Cloud Console OAuth consent screen

== Frequently Asked Questions ==

= How do I add the booking form to my website? =

Simply add the shortcode `[jetx_booking_form]` to any page or post where you want the booking form to appear.

= What information do customers need to provide? =

Customers provide their name, email address, select a service type (Consultation or Strategy Session), choose a date and time, and submit the form. The booking is then created in your Google Calendar and a confirmation email is sent to the customer.

= Can I customize the booking form? =

Yes, you can customize the form's appearance by adding CSS to your theme. The form uses standard HTML elements with IDs and classes that can be targeted with CSS.

= What happens if Google authorization fails? =

If authorization fails, you'll see an error message in the WordPress admin. Check that your Client ID and Client Secret are correct, and that your email address is added as a test user in your Google Cloud Console.

= Is this plugin secure? =

Yes, the plugin implements WordPress security best practices including nonce verification, input sanitization, output escaping, and capability checks. All user input is validated and sanitized before processing.

== Changelog ==

= 1.0.1 =
* Added namespace support for better WordPress.org compatibility
* Enhanced security with improved nonce verification
* Added comprehensive input validation and sanitization
* Improved error handling and logging
* Updated documentation and readme.txt

= 1.0.0 =
* Initial release
* Google Calendar integration
* Google Meet video conferencing support
* Basic booking form with AJAX submission
* Admin settings page for Google API configuration

== Support ==

For support, questions, or feature requests, please visit https://jetxmedia.com/ or contact support@jetxmedia.com.

== Privacy ==

This plugin stores Google OAuth tokens and user booking information in your WordPress database. No data is sent to third parties except Google (for calendar and meet integration) and your configured email service for notifications.

== Disclaimer ==

This plugin is provided as-is. While we strive to maintain compatibility with the latest WordPress versions, we recommend testing on a staging environment before deploying to production.
