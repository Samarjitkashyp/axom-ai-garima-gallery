=== Axom AI Garima Gallery ===
Contributors: samarjitkashyps
Tags: image gallery, photo gallery, masonry gallery, slider gallery, lightbox
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.1.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Responsive WordPress image gallery plugin with Grid, Masonry & Slider layouts, built-in Lightbox, custom database tables, Classic Editor & Gutenberg support.

== Description ==

**Axom AI Garima Gallery** is a lightweight, fast, and secure WordPress image gallery plugin built with clean architecture and zero bloat.

= Key Features =

* **Dedicated Custom Database Tables**: Creates `wp_axom_garima_galleries` and `wp_axom_garima_gallery_items` on activation for clean, fast queries.
* **Three Responsive Layouts**:
  * **Grid**: Configurable desktop, tablet, and mobile columns with custom gap and hover effects.
  * **Masonry**: True left-to-right CSS Grid masonry layout that adapts automatically on resize and lazy-load.
  * **Slider / Carousel**: Smooth horizontal slider with infinite loop wrap-around, custom width, clamped height (`Default 400px` or `Custom 200px-600px`), and customizable arrow colors.
* **AJAX Admin Management**: Instant search, layout filter pills (`All`, `Grid`, `Masonry`, `Slider`), pagination, cover thumbnails, and 1-click shortcode copying.
* **Drag & Drop Builder**: Multi-select images from the WordPress Media Library, reorder via drag and drop, and edit Title, Alt Text, and Caption in a sleek modal.
* **Built-in Vanilla JS Lightbox**: Lightweight, zero-jQuery lightbox with keyboard navigation (`Esc`, `Left`, `Right`), captions, and counter.
* **Classic Editor & Gutenberg Support**: Includes an **Add Garima Gallery** button in Classic Editor and a native **Axom AI Garima Gallery** Gutenberg block.
* **Dedicated Settings Page**: Global defaults, lightbox options, native lazy loading, custom CSS, and optional uninstall data cleanup.

== Installation ==

1. Upload the `axom-ai-garima-gallery` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Garima Gallery -> New Gallery** to create your first gallery.
4. Embed any gallery using the `[axom_garima_gallery id="1"]` shortcode, Classic Editor button, or Gutenberg block.

== Frequently Asked Questions ==

= Does this plugin support both Classic Editor and Gutenberg? =
Yes. It adds an **Add Garima Gallery** button above the Classic Editor and registers a native **Axom AI Garima Gallery** block in Gutenberg.

= Where is gallery data stored? =
Gallery metadata and image items are stored in two dedicated custom tables (`wp_axom_garima_galleries` and `wp_axom_garima_gallery_items`) created on activation.

= Can I remove database tables when deleting the plugin? =
Yes. Enable **Delete Data on Uninstall** under **Garima Gallery -> Settings** before deleting the plugin.

== Screenshots ==

1. All Galleries AJAX management table with search, layout filters, and pagination.
2. Create / Edit Gallery drag-and-drop builder and Layout & Display controls.
3. Gallery Settings page with global defaults, lightbox options, and custom CSS.

== Changelog ==

= 1.1.3 =
* Fixed drag-and-drop sorting on Gallery Images grid.
* Added WordPress.org compliant readme.txt and Plugin Check security hardening.

= 1.1.0 =
* Added Pro feature preview indicators and hooks for add-on extensibility.

= 1.0.0 =
* Initial release with Grid, Masonry, and Slider layouts, built-in Lightbox, custom DB tables, Classic Editor, Gutenberg block, and Settings page.
