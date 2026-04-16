# JetX Booking WordPress Plugin

## Overview
This is a custom-built WordPress plugin for jetxmedia.com that provides a booking system integrated with Google Calendar and Google Meet.

## Features
*   **Google Calendar Integration**: Automatically creates events in your primary Google Calendar.
*   **Google Meet Integration**: Generates a unique Google Meet link for every booking.
*   **Front-end Booking Form**: Simple shortcode `[jetx_booking_form]` to display the booking form.
*   **Admin Settings**: Easy configuration for Google API credentials.

## Installation
1.  Upload the `jetx-booking` folder to your `/wp-content/plugins/` directory.
2.  **Important**: After uploading, navigate to the `jetx-booking` directory on your server via SSH/SFTP and run `composer install` to install the necessary Google API client libraries. If you don't have Composer installed, you'll need to install it first.
3.  Activate the plugin through the 'Plugins' menu in WordPress.
4.  Go to 'JetX Booking' in the admin sidebar.
5.  Enter your Google Client ID and Client Secret (obtained from Google Cloud Console).
6.  Click 'Authorize with Google' to connect your account.
7.  Add the shortcode `[jetx_booking_form]` to any page or post where you want the booking form to appear.

## Technical Notes
*   The plugin uses the Google Client Library for PHP.
*   Ensure your server has PHP 7.4+ and the `curl` extension enabled.
