# Axom AI Garima Gallery

[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%20--%208.3-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%20or%20later-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Version](https://img.shields.io/badge/Version-1.1.3-1d4ed8.svg)](https://github.com/Samarjitkashyp/axom-ai-garima-gallery)

**Axom AI Garima Gallery** is a modern, lightweight, and security-first WordPress image gallery plugin engineered for speed, clean UX, and zero bloat. Built with dedicated custom database tables, AJAX-powered admin management, native Classic Editor & Gutenberg support, and a zero-dependency vanilla JavaScript frontend.

---

## Key Features

- **Dedicated Custom Database Architecture**: Automatically provisions `wp_axom_garima_galleries` and `wp_axom_garima_gallery_items` using `dbDelta()` on activation for fast, structured queries without cluttering `wp_posts` or `wp_postmeta`.
- **Three Responsive Layouts**:
  - **Grid**: Uniform responsive columns with configurable desktop, tablet, and mobile breakpoints.
  - **Masonry**: True left-to-right CSS Grid masonry layout with automatic resize & lazy-load recalculation.
  - **Slider / Carousel**: Smooth horizontal carousel with infinite loop wrap-around, custom width (`100%` default), clamped height (`Default 400px` or `Custom 200px–600px`), and dynamic arrow colors.
- **AJAX-Powered Admin Dashboard**: Live debounced search, layout filter pills (`All`, `Grid`, `Masonry`, `Slider`), pagination, cover thumbnail previews, and 1-click shortcode copying.
- **Drag & Drop Media Builder**: Multi-select from the WordPress Media Library, smooth drag-and-drop reordering, and an animated modal for editing image Title, Alt Text (SEO), and Caption.
- **Built-in Vanilla JS Lightbox**: Lightweight, zero-jQuery frontend lightbox with keyboard navigation (`Esc`, `Left`, `Right`), captions, and image counter.
- **Classic Editor & Gutenberg Ready**:
  - **Classic Editor**: *Add Garima Gallery* button with an instant shortcode picker modal.
  - **Gutenberg**: Native `axom-ai-garima-gallery/gallery` block with live server-side preview.
- **Dedicated Settings Page**: Configure global defaults, lightbox behavior, native lazy loading, custom CSS, and optional uninstall database cleanup.

---

## Installation

1. Download or clone this repository into your `wp-content/plugins/` directory:
   ```bash
   git clone https://github.com/Samarjitkashyp/axom-ai-garima-gallery.git
   ```
2. Navigate to **WordPress Admin → Plugins** and activate **Axom AI Garima Gallery**.
3. Go to **Garima Gallery → New Gallery** to create your first gallery.

---

## Usage

Embed any gallery anywhere using its shortcode:

```text
[axom_garima_gallery id="1"]
```

Or insert it visually via the **Add Garima Gallery** button in Classic Editor or the **Axom AI Garima Gallery** block in Gutenberg.

---

## Premium Add-on

Need advanced media workflows? Install **[Axom AI Garima Premium](https://github.com/Samarjitkashyp/axom-ai-garima-gallery-premium)** alongside this plugin to automatically unlock:

- **Video Galleries** (Direct MP4/WebM upload + YouTube & Vimeo inline playback with frosted-glass pulsing play button)
- **1-Click Clone / Duplicate Gallery**
- **JSON Export & Import** for gallery backups & migrations
- **SEO Alt-Text Checker**
- **Custom Aspect Ratio, Border Radius & Hover Overlay Color**
- **Slider Autoplay, Filter Tabs & AJAX Load More Pagination**
- **Right-Click Protection, Lightbox Zoom/Download/Swipe & Elementor Widget**

---

## Author & Links

- **Author**: Samarjit Kashyap ([Axom AI](https://aiaxom.co.in/))
- **GitHub**: [@Samarjitkashyp](https://github.com/Samarjitkashyp)
- **WordPress.org Profile**: [samarjitkashyps](https://profiles.wordpress.org/samarjitkashyps/)
- **License**: [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html)
