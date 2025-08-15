# Groundworx GTM – Simple Insert for Google Tag Manager

[Website](https://groundworx.dev) • [Plugin Repo](https://github.com/groundworx-dev/groundworx-gtm) • [License: GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html)  
[![Support on Ko-fi](https://img.shields.io/badge/Ko--fi-Support%20Groundworx-ff5f5f?logo=ko-fi&logoColor=white&style=flat-square)](https://ko-fi.com/groundworx)

---

Cleanly inject Google Tag Manager (GTM) into your site using WordPress-native hooks.  
No bloat, no tracking for selected user roles, and theme support detection included.

---

## Description

Groundworx GTM is a lightweight plugin that cleanly adds Google Tag Manager (GTM) to your WordPress site.

It uses core WordPress hooks like `wp_head` and `wp_body_open`, ensuring compatibility and avoiding messy theme edits.

### Features
- Injects GTM scripts in the proper locations (`<head>` and after `<body>`)
- Option to disable tracking for logged-in users, by user role
- No ads, no tracking — just works

---

## External services

This plugin relies on the following third-party service:

**Google Tag Manager (GTM)**  
- **Purpose:** Load your GTM container so you can manage analytics/marketing tags from GTM.  
- **When it runs:** Only when a valid GTM Container ID (e.g., `GTM-XXXXXXX`) is saved in the plugin settings and output is enabled.  
- **What is sent and where:** The plugin outputs the standard GTM bootstrap script and a `<noscript>` iframe. The visitor’s browser then requests:  
  - `https://www.googletagmanager.com/gtm.js`  
  - `https://www.googletagmanager.com/ns.html`  
  These requests send standard browser metadata (IP address, user agent, referrer, page URL) to Google to serve these files.  
- **Scope:** Front-end pages only. The plugin does not transmit admin data.  
- **Policies:**  
  - [Google Tag Manager Terms of Service](https://marketingplatform.google.com/about/analytics/terms/tag-manager/)  
  - [Google Privacy Policy](https://policies.google.com/privacy)  
- **Data stored by this plugin:** None. The plugin does not log, transmit, or store visitor data in WordPress.

---

## Installation

1. Upload the plugin folder to `/wp-content/plugins/` or install via **Plugins > Add New**
2. Activate the plugin
3. Go to **Settings > Groundworx GTM** and enter your GTM ID
4. Optionally choose user roles to exclude from GTM injection

---

## Frequently Asked Questions

### Will this track logged-in users?
No, not if you exclude their role from the settings panel.

### Where is the GTM code inserted?
- The `<script>` is injected in the `<head>` using `wp_head`.
- The `<noscript>` fallback is injected after `<body>` using `wp_body_open`.

### What if my theme doesn’t use `wp_body_open`?
You'll see an admin notice prompting you to update your theme.  
If your theme doesn’t support `wp_body_open`, you can manually add it by inserting:

```php
<?php wp_body_open(); ?>
```