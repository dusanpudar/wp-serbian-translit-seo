<div align="center">

<img src=".github/assets/logo.jpg" width="72" height="72" alt="CyrilLat SEO logo">

# CyrilLat SEO

**Serbian Cyrillic ↔ Latin script switcher and automatic ASCII SEO slug transliteration for WordPress.**

[![WordPress Plugin](https://img.shields.io/wordpress/plugin/v/cyrillat-seo?label=WordPress.org&color=c5f467&labelColor=17191c&style=flat-square)](https://wordpress.org/plugins/cyrillat-seo/)
[![CI](https://github.com/dusanpudar/wp-serbian-translit-seo/actions/workflows/ci.yml/badge.svg?style=flat-square)](https://github.com/dusanpudar/wp-serbian-translit-seo/actions/workflows/ci.yml)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-c5f467?labelColor=17191c&style=flat-square)
![WordPress 6.2+](https://img.shields.io/badge/WordPress-6.2%2B-f3f4f2?labelColor=17191c&style=flat-square)
![License: MIT](https://img.shields.io/badge/license-MIT-c5f467?labelColor=17191c&style=flat-square)

[WordPress.org Plugin Page](https://wordpress.org/plugins/cyrillat-seo/) · [Download ZIP (Latest Release)](https://github.com/dusanpudar/wp-serbian-translit-seo/releases/latest) · [Portfolio](https://pudar.me) · [Report Bug](https://github.com/dusanpudar/wp-serbian-translit-seo/issues)

</div>

---

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Previews](#previews)
- [Getting Started](#getting-started)
- [Project Structure](#project-structure)
- [License & Credits](#license--credits)

## Overview

`cyrillat-seo` is a lightweight WordPress plugin for Serbian-language websites that need clean ASCII permalinks (`đ → dj`, `č/ć → c`, `ž → z`, `š → s`) alongside an accessible Cyrillic ↔ Latin script toggle for visitors.

It avoids heavy DOM parsing dependencies by running a single-pass, tag-aware PHP transliterator that leaves HTML attributes, entities, `<script>`, `<style>`, `<code>`, and `<pre>` blocks untouched.

## Features

- **Automatic SEO URL slugs:** Hooks into `sanitize_title` and `sanitize_file_name` to convert Cyrillic and Latin diacritics into clean ASCII slugs (`Đorđe i Čačak` → `djordje-i-cacak`), with configurable `đ → dj` or `đ → d`.
- **Frontend Cyrillic ↔ Latin toggle:** Provides the `[cyrlat_script_toggle]` shortcode and an optional floating `Lat / Ћир` switcher backed by a `?pismo=lat|cir` query parameter and persistent cookie.
- **HTML-safe transliteration:** Preserves attributes, HTML entities, `<script>`, `<style>`, `<code>`, `<pre>`, `<textarea>`, and `<svg>` elements.
- **WP Admin settings & bulk tool:** Includes a `Settings → CyrilLat SEO` screen protected by `manage_options` capability checks and WordPress nonces, plus one-click bulk slug regeneration for existing posts and pages.
- **Zero external runtime dependencies:** Built purely with WordPress Core APIs, PHP 8.1+, and minimal vanilla CSS/JS.

## Tech Stack

- **Backend:** PHP `8.1+`, WordPress Plugin API (`sanitize_title`, `sanitize_file_name`, Settings API)
- **Frontend:** Vanilla JavaScript (`ES2022`), CSS3
- **Testing & CI:** Standalone PHP unit test suite (`tests/run-tests.php`), GitHub Actions (`php -l` + unit tests across PHP 8.1–8.3)

## Previews

<div align="center">
  <img src=".wordpress-org/banner-1544x500.png" width="900" alt="CyrilLat SEO WordPress.org banner">
  <br><br>
  <img src=".github/assets/preview.jpg" width="900" alt="CyrilLat SEO plugin preview showing Cyrillic to Latin toggle and SEO slug conversion">
</div>

## Getting Started

### Prerequisites

- WordPress `6.2+`
- PHP `8.1+`

### Installation

#### Option A: Upload ZIP in WordPress Admin (Recommended)

1. Download `cyrillat-seo.zip` from the [Latest Release](https://github.com/dusanpudar/wp-serbian-translit-seo/releases/latest).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**, select the `.zip`, and click **Install Now → Activate**.

#### Option B: Git Clone

1. Clone or copy this repository into your WordPress plugins directory:

```bash
git clone https://github.com/dusanpudar/wp-serbian-translit-seo.git wp-content/plugins/cyrillat-seo
```

2. Activate **CyrilLat SEO** in **Plugins → Installed Plugins** (or via WP-CLI):

```bash
wp plugin activate cyrillat-seo
```

3. Configure defaults under **Settings → CyrilLat SEO**, and optionally place `[cyrlat_script_toggle]` in a post, page, or block template.

### Running Tests

```bash
php tests/run-tests.php
```

## Project Structure

```text
cyrillat-seo/
├── assets/
│   ├── css/
│   │   ├── admin.css               Settings page layout
│   │   └── toggle.css              Frontend Lat / Ћир pill styling
│   └── js/
│       └── toggle.js               Cookie persistence on script switch
├── includes/
│   ├── class-admin-settings.php    Settings screen & nonce-protected bulk slug tool
│   ├── class-frontend-toggle.php   Content filters, shortcode, and floating toggle
│   ├── class-slug-handler.php      sanitize_title & sanitize_file_name hooks
│   └── class-transliterator.php    Pure PHP Cyrillic <-> Latin & SEO slug engine
├── tests/
│   └── run-tests.php               Unit tests for transliteration, HTML safety, and slugs
├── .github/workflows/ci.yml        PHP lint & unit tests across PHP 8.1–8.3
├── LICENSE
├── uninstall.php
└── cyrillat-seo.php
```

## License & Credits

Licensed under the [MIT License](./LICENSE).

Built with care.
