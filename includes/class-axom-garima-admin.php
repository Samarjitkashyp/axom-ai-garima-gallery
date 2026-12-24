<?php
/**
 * Admin UI & Classic Editor Integration for Axom AI Garima Gallery.
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Axom_Garima_Admin {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// AJAX endpoints for gallery builder & list table.
		add_action( 'wp_ajax_axom_garima_save_gallery', array( __CLASS__, 'ajax_save_gallery' ) );
		add_action( 'wp_ajax_axom_garima_delete_gallery', array( __CLASS__, 'ajax_delete_gallery' ) );
		add_action( 'wp_ajax_axom_garima_fetch_galleries', array( __CLASS__, 'ajax_fetch_galleries' ) );

		// Classic Editor button + modal.
		add_action( 'media_buttons', array( __CLASS__, 'add_classic_editor_button' ), 15 );
		add_action( 'admin_footer', array( __CLASS__, 'render_classic_editor_modal' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_pro_modal' ) );
	}

	/**
	 * Render Pro lock badge HTML.
	 *
	 * @return string
	 */
	public static function pro_badge() {
		if ( axom_garima_is_pro() ) {
			return '';
		}
		return '<span class="axom-pro-badge"><span class="dashicons dashicons-lock"></span>' . esc_html__( 'PRO', 'axom-ai-garima-gallery' ) . '</span>';
	}

	/**
	 * Register plugin admin menu and submenus.
	 */
	public static function register_menus() {
		add_menu_page(
			__( 'Axom AI Garima Gallery', 'axom-ai-garima-gallery' ),
			__( 'Garima Gallery', 'axom-ai-garima-gallery' ),
			'edit_posts',
			'axom-garima-gallery',
			array( __CLASS__, 'render_list_page' ),
			'dashicons-format-gallery',
			26
		);

		add_submenu_page(
			'axom-garima-gallery',
			__( 'All Galleries', 'axom-ai-garima-gallery' ),
			__( 'All Galleries', 'axom-ai-garima-gallery' ),
			'edit_posts',
			'axom-garima-gallery',
			array( __CLASS__, 'render_list_page' )
		);

		add_submenu_page(
			'axom-garima-gallery',
			__( 'Add New Gallery', 'axom-ai-garima-gallery' ),
			__( 'Add New Gallery', 'axom-ai-garima-gallery' ),
			'edit_posts',
			'axom-garima-gallery-edit',
			array( __CLASS__, 'render_edit_page' )
		);

		add_submenu_page(
			'axom-garima-gallery',
			__( 'Settings', 'axom-ai-garima-gallery' ),
			__( 'Settings', 'axom-ai-garima-gallery' ),
			'manage_options',
			'axom-garima-gallery-settings',
			array( 'Axom_Garima_Settings', 'render_page' )
		);
	}

	/**
	 * Enqueue admin scripts & styles.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		$is_plugin_page = ( false !== strpos( $hook, 'axom-garima-gallery' ) );
		$is_editor_page = in_array( $hook, array( 'post.php', 'post-new.php' ), true );

		if ( ! $is_plugin_page && ! $is_editor_page ) {
			return;
		}

		wp_enqueue_style(
			'axom-garima-admin',
			AXOM_GARIMA_URL . 'assets/css/admin.css',
			array(),
			AXOM_GARIMA_VERSION
		);

		if ( $is_plugin_page ) {
			wp_enqueue_media();
			wp_enqueue_script( 'jquery-ui-sortable' );
		}

		wp_enqueue_script(
			'axom-garima-admin',
			AXOM_GARIMA_URL . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			AXOM_GARIMA_VERSION,
			true
		);

		wp_localize_script(
			'axom-garima-admin',
			'AxomGarimaAdmin',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'saveNonce'       => wp_create_nonce( 'axom_garima_save_gallery' ),
				'deleteNonce'     => wp_create_nonce( 'axom_garima_delete_gallery' ),
				'fetchNonce'      => wp_create_nonce( 'axom_garima_fetch_galleries' ),
				'listUrl'         => admin_url( 'admin.php?page=axom-garima-gallery' ),
				'editUrl'         => admin_url( 'admin.php?page=axom-garima-gallery-edit' ),
				'mediaTitle'      => __( 'Select Images for Garima Gallery', 'axom-ai-garima-gallery' ),
				'mediaButton'     => __( 'Add to Gallery', 'axom-ai-garima-gallery' ),
				'confirmDelete'   => __( 'Are you sure you want to delete this gallery? This cannot be undone.', 'axom-ai-garima-gallery' ),
				'confirmClear'    => __( 'Remove all images from this gallery?', 'axom-ai-garima-gallery' ),
				'copiedText'      => __( 'Copied!', 'axom-ai-garima-gallery' ),
				'savingText'      => __( 'Saving...', 'axom-ai-garima-gallery' ),
				'saveText'        => __( 'Save Gallery', 'axom-ai-garima-gallery' ),
				'errorText'       => __( 'Something went wrong. Please try again.', 'axom-ai-garima-gallery' ),
			)
		);
	}

	/**
	 * Render All Galleries list page.
	 */
	public static function render_list_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'axom-ai-garima-gallery' ) );
		}

		$data      = Axom_Garima_DB::query_galleries( array( 'page' => 1, 'per_page' => 10 ) );
		$galleries = $data['items'];
		?>
		<div class="wrap axom-garima-wrap">
			<div class="axom-garima-header">
				<div>
					<h1><?php esc_html_e( 'Garima Gallery', 'axom-ai-garima-gallery' ); ?></h1>
					<p class="axom-subtitle"><?php esc_html_e( 'Create and manage responsive image galleries for Classic Editor, Gutenberg, and shortcodes.', 'axom-ai-garima-gallery' ); ?></p>
				</div>
				<div class="axom-header-actions">
					<?php if ( axom_garima_is_pro() ) : ?>
						<button type="button" id="axom-import-export-btn" class="button axom-btn-ghost">
							<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Import / Export', 'axom-ai-garima-gallery' ); ?>
						</button>
					<?php else : ?>
						<button type="button" class="button axom-btn-ghost axom-pro-btn axom-pro-trigger" data-feature="<?php esc_attr_e( 'JSON Import / Export', 'axom-ai-garima-gallery' ); ?>">
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Import / Export', 'axom-ai-garima-gallery' ); ?>
						</button>
					<?php endif; ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=axom-garima-gallery-settings' ) ); ?>" class="button axom-btn-ghost">
						<span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'Settings', 'axom-ai-garima-gallery' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=axom-garima-gallery-edit' ) ); ?>" class="button button-primary axom-btn-primary">
						<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'New Gallery', 'axom-ai-garima-gallery' ); ?>
					</a>
				</div>
			</div>

			<?php if ( 0 === $data['total_galleries'] ) : ?>
				<div class="axom-garima-empty-state axom-garima-card">
					<div class="axom-empty-icon">
						<span class="dashicons dashicons-format-gallery"></span>
					</div>
					<h2><?php esc_html_e( 'No Galleries Created Yet', 'axom-ai-garima-gallery' ); ?></h2>
					<p><?php esc_html_e( 'Build your first Grid, Masonry, or Slider gallery in just a few clicks.', 'axom-ai-garima-gallery' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=axom-garima-gallery-edit' ) ); ?>" class="button button-primary axom-btn-primary">
						<?php esc_html_e( 'Create First Gallery', 'axom-ai-garima-gallery' ); ?>
					</a>
				</div>
			<?php else : ?>
				<div class="axom-stats-row">
					<div class="axom-stat-card">
						<span class="axom-stat-label"><?php esc_html_e( 'Total Galleries', 'axom-ai-garima-gallery' ); ?></span>
						<strong class="axom-stat-value" id="axom-stat-galleries"><?php echo esc_html( $data['total_galleries'] ); ?></strong>
					</div>
					<div class="axom-stat-card">
						<span class="axom-stat-label"><?php esc_html_e( 'Total Images', 'axom-ai-garima-gallery' ); ?></span>
						<strong class="axom-stat-value" id="axom-stat-images"><?php echo esc_html( $data['total_images'] ); ?></strong>
					</div>
					<div class="axom-stat-card">
						<span class="axom-stat-label"><?php esc_html_e( 'Editor Support', 'axom-ai-garima-gallery' ); ?></span>
						<strong class="axom-stat-value axom-stat-text"><?php esc_html_e( 'Classic & Gutenberg', 'axom-ai-garima-gallery' ); ?></strong>
					</div>
				</div>

				<div class="axom-table-card" id="axom-ajax-table-card">
					<div class="axom-table-topbar">
						<div class="axom-filter-pills">
							<button type="button" class="axom-filter-pill is-active" data-layout=""><?php esc_html_e( 'All', 'axom-ai-garima-gallery' ); ?></button>
							<button type="button" class="axom-filter-pill" data-layout="grid"><?php esc_html_e( 'Grid', 'axom-ai-garima-gallery' ); ?></button>
							<button type="button" class="axom-filter-pill" data-layout="masonry"><?php esc_html_e( 'Masonry', 'axom-ai-garima-gallery' ); ?></button>
							<button type="button" class="axom-filter-pill" data-layout="slider"><?php esc_html_e( 'Slider', 'axom-ai-garima-gallery' ); ?></button>
						</div>
						<div class="axom-search-box">
							<span class="dashicons dashicons-search"></span>
							<input type="search" id="axom-gallery-search" placeholder="<?php esc_attr_e( 'Search galleries...', 'axom-ai-garima-gallery' ); ?>" />
							<span class="spinner axom-table-spinner"></span>
						</div>
					</div>

					<table class="axom-premium-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Gallery', 'axom-ai-garima-gallery' ); ?></th>
								<th style="width:120px;"><?php esc_html_e( 'Layout', 'axom-ai-garima-gallery' ); ?></th>
								<th style="width:100px;"><?php esc_html_e( 'Images', 'axom-ai-garima-gallery' ); ?></th>
								<th style="width:310px;"><?php esc_html_e( 'Shortcode', 'axom-ai-garima-gallery' ); ?></th>
								<th style="width:150px;text-align:right;"><?php esc_html_e( 'Actions', 'axom-ai-garima-gallery' ); ?></th>
							</tr>
						</thead>
						<tbody id="axom-galleries-tbody">
							<?php echo self::render_table_rows( $galleries ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</tbody>
					</table>

					<div class="axom-table-footer" id="axom-table-pagination">
						<?php echo self::render_pagination( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render table rows HTML for All Galleries (used on initial load & AJAX).
	 *
	 * @param array $galleries Gallery rows.
	 * @return string
	 */
	public static function render_table_rows( $galleries ) {
		ob_start();
		if ( empty( $galleries ) ) :
			?>
			<tr>
				<td colspan="5" class="axom-empty-row">
					<?php esc_html_e( 'No matching galleries found.', 'axom-ai-garima-gallery' ); ?>
				</td>
			</tr>
			<?php
		else :
			foreach ( $galleries as $gallery ) :
				$edit_url  = admin_url( 'admin.php?page=axom-garima-gallery-edit&id=' . absint( $gallery->id ) );
				$shortcode = '[axom_garima_gallery id="' . absint( $gallery->id ) . '"]';
				$cover_url = ! empty( $gallery->cover_attachment_id ) ? wp_get_attachment_image_url( $gallery->cover_attachment_id, 'thumbnail' ) : '';
				?>
				<tr data-gallery-id="<?php echo esc_attr( $gallery->id ); ?>">
					<td>
						<div class="axom-gallery-cell">
							<a href="<?php echo esc_url( $edit_url ); ?>" class="axom-thumb-box">
								<?php if ( $cover_url ) : ?>
									<img src="<?php echo esc_url( $cover_url ); ?>" alt="" />
								<?php else : ?>
									<span class="dashicons dashicons-format-image"></span>
								<?php endif; ?>
							</a>
							<div class="axom-gallery-meta">
								<a href="<?php echo esc_url( $edit_url ); ?>" class="axom-gallery-name">
									<?php echo esc_html( $gallery->title ); ?>
								</a>
								<span class="axom-gallery-id">ID #<?php echo esc_html( $gallery->id ); ?> &middot; <?php echo esc_html( $gallery->columns_desktop ); ?> <?php esc_html_e( 'cols', 'axom-ai-garima-gallery' ); ?></span>
							</div>
						</div>
					</td>
					<td>
						<span class="axom-badge axom-badge-<?php echo esc_attr( $gallery->layout ); ?>"><?php echo esc_html( ucfirst( $gallery->layout ) ); ?></span>
					</td>
					<td>
						<span class="axom-count-pill"><?php echo esc_html( $gallery->item_count ); ?></span>
					</td>
					<td>
						<div class="axom-shortcode-box">
							<code><?php echo esc_html( $shortcode ); ?></code>
							<button type="button" class="axom-copy-btn" data-copy="<?php echo esc_attr( $shortcode ); ?>">
								<?php esc_html_e( 'Copy', 'axom-ai-garima-gallery' ); ?>
							</button>
						</div>
					</td>
					<td style="text-align:right;">
						<div class="axom-row-actions">
							<?php if ( axom_garima_is_pro() ) : ?>
								<button type="button" class="button button-small axom-btn-ghost axom-clone-gallery" data-id="<?php echo esc_attr( $gallery->id ); ?>">
									<?php esc_html_e( 'Clone', 'axom-ai-garima-gallery' ); ?>
								</button>
							<?php else : ?>
								<button type="button" class="button button-small axom-pro-btn axom-pro-trigger" data-feature="<?php esc_attr_e( 'Duplicate Gallery', 'axom-ai-garima-gallery' ); ?>" title="<?php esc_attr_e( 'Pro Feature', 'axom-ai-garima-gallery' ); ?>">
									<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Clone', 'axom-ai-garima-gallery' ); ?>
								</button>
							<?php endif; ?>
							<a href="<?php echo esc_url( $edit_url ); ?>" class="button button-small axom-btn-ghost"><?php esc_html_e( 'Edit', 'axom-ai-garima-gallery' ); ?></a>
							<?php if ( current_user_can( 'delete_posts' ) ) : ?>
								<button type="button" class="button button-small axom-btn-danger axom-delete-gallery" data-id="<?php echo esc_attr( $gallery->id ); ?>">
									<?php esc_html_e( 'Delete', 'axom-ai-garima-gallery' ); ?>
								</button>
							<?php endif; ?>
						</div>
					</td>
				</tr>
				<?php
			endforeach;
		endif;
		return ob_get_clean();
	}

	/**
	 * Render pagination footer HTML for All Galleries.
	 *
	 * @param array $data Query result metadata.
	 * @return string
	 */
	public static function render_pagination( $data ) {
		$total       = (int) $data['total'];
		$page        = (int) $data['page'];
		$per_page    = (int) $data['per_page'];
		$total_pages = (int) $data['total_pages'];

		$start = $total > 0 ? ( ( $page - 1 ) * $per_page + 1 ) : 0;
		$end   = min( $total, $page * $per_page );

		ob_start();
		?>
		<span class="axom-pagination-info">
			<?php
			printf(
				/* translators: 1: start item, 2: end item, 3: total items */
				esc_html__( 'Showing %1$d–%2$d of %3$d galleries', 'axom-ai-garima-gallery' ),
				absint( $start ),
				absint( $end ),
				absint( $total )
			);
			?>
		</span>
		<?php if ( $total_pages > 1 ) : ?>
			<div class="axom-pagination-btns">
				<button type="button" class="axom-page-btn" data-page="<?php echo esc_attr( $page - 1 ); ?>" <?php disabled( $page <= 1 ); ?>>&lsaquo; <?php esc_html_e( 'Prev', 'axom-ai-garima-gallery' ); ?></button>
				<?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
					<button type="button" class="axom-page-btn <?php echo ( $i === $page ) ? 'is-active' : ''; ?>" data-page="<?php echo esc_attr( $i ); ?>"><?php echo esc_html( $i ); ?></button>
				<?php endfor; ?>
				<button type="button" class="axom-page-btn" data-page="<?php echo esc_attr( $page + 1 ); ?>" <?php disabled( $page >= $total_pages ); ?>><?php esc_html_e( 'Next', 'axom-ai-garima-gallery' ); ?> &rsaquo;</button>
			</div>
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}

	/**
	 * AJAX: Fetch filtered/paginated galleries for the admin table.
	 */
	public static function ajax_fetch_galleries() {
		check_ajax_referer( 'axom_garima_fetch_galleries', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'axom-ai-garima-gallery' ) ), 403 );
		}

		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$layout = isset( $_POST['layout'] ) ? sanitize_key( wp_unslash( $_POST['layout'] ) ) : '';
		$page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;

		$data = Axom_Garima_DB::query_galleries(
			array(
				'search'   => $search,
				'layout'   => $layout,
				'page'     => $page,
				'per_page' => 10,
			)
		);

		wp_send_json_success(
			array(
				'rows'            => self::render_table_rows( $data['items'] ),
				'pagination'      => self::render_pagination( $data ),
				'total_galleries' => $data['total_galleries'],
				'total_images'    => $data['total_images'],
			)
		);
	}

	/**
	 * Render Add / Edit Gallery builder page.
	 */
	public static function render_edit_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to edit galleries.', 'axom-ai-garima-gallery' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only gallery ID for loading the edit screen.
		$gallery_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$defaults   = Axom_Garima_Settings::get_all();
		$gallery    = $gallery_id ? Axom_Garima_DB::get_gallery( $gallery_id ) : null;
		$items      = $gallery_id ? Axom_Garima_DB::get_gallery_items( $gallery_id ) : array();

		$title           = $gallery ? $gallery->title : '';
		$layout          = $gallery ? $gallery->layout : $defaults['default_layout'];
		$columns_desktop = $gallery ? $gallery->columns_desktop : $defaults['default_columns'];
		$columns_tablet  = $gallery ? $gallery->columns_tablet : 2;
		$columns_mobile  = $gallery ? $gallery->columns_mobile : 1;
		$gap             = $gallery ? $gallery->gap : $defaults['default_gap'];
		$image_size      = $gallery ? $gallery->image_size : $defaults['default_image_size'];
		$enable_lightbox = $gallery ? $gallery->enable_lightbox : $defaults['enable_lightbox'];
		$show_caption    = $gallery ? $gallery->show_caption : 0;
		$hover_effect    = $gallery ? $gallery->hover_effect : 'zoom';
		$extra_settings  = ( $gallery && ! empty( $gallery->settings ) ) ? json_decode( $gallery->settings, true ) : array();
		if ( ! is_array( $extra_settings ) ) {
			$extra_settings = array();
		}
		$slider_width       = ! empty( $extra_settings['slider_width'] ) ? $extra_settings['slider_width'] : '100%';
		$slider_height_mode = ( isset( $extra_settings['slider_height_mode'] ) && 'custom' === $extra_settings['slider_height_mode'] ) ? 'custom' : 'default';
		$slider_height_num  = ! empty( $extra_settings['slider_height'] ) ? min( 600, max( 200, absint( $extra_settings['slider_height'] ) ) ) : 400;
		$slider_arrow_color = ! empty( $extra_settings['slider_arrow_color'] ) ? $extra_settings['slider_arrow_color'] : '#ffffff';
		$slider_arrow_bg    = ! empty( $extra_settings['slider_arrow_bg'] ) ? $extra_settings['slider_arrow_bg'] : '#111827';

		$image_sizes   = get_intermediate_image_sizes();
		$image_sizes[] = 'full';
		?>
		<div class="wrap axom-garima-wrap">
			<div class="axom-garima-header">
				<div>
					<h1><?php echo $gallery_id ? esc_html__( 'Edit Gallery', 'axom-ai-garima-gallery' ) : esc_html__( 'Create New Gallery', 'axom-ai-garima-gallery' ); ?></h1>
					<p class="axom-subtitle"><?php esc_html_e( 'Upload or select photos, arrange them via drag & drop, and customize your layout.', 'axom-ai-garima-gallery' ); ?></p>
				</div>
				<div class="axom-header-actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=axom-garima-gallery' ) ); ?>" class="button axom-btn-ghost">
						&larr; <?php esc_html_e( 'All Galleries', 'axom-ai-garima-gallery' ); ?>
					</a>
				</div>
			</div>

			<div id="axom-garima-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<form id="axom-garima-builder-form">
				<input type="hidden" name="gallery_id" id="axom-gallery-id" value="<?php echo esc_attr( $gallery_id ); ?>" />

				<div class="axom-builder-stack">
					<!-- Gallery Title -->
					<div class="axom-garima-card axom-title-card">
						<label for="axom-gallery-title" class="axom-field-label"><?php esc_html_e( 'Gallery Title', 'axom-ai-garima-gallery' ); ?></label>
						<input type="text" id="axom-gallery-title" name="title" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Annual Sports Day 2026', 'axom-ai-garima-gallery' ); ?>" class="axom-input axom-title-input" required />
					</div>

					<!-- Gallery Images -->
					<div class="axom-garima-card">
						<div class="axom-toolbar">
							<div>
								<h2>
									<?php esc_html_e( 'Gallery Images', 'axom-ai-garima-gallery' ); ?>
									<span class="axom-count-badge" id="axom-items-count"><?php echo esc_html( count( $items ) ); ?></span>
								</h2>
								<span class="axom-subtitle"><?php esc_html_e( 'Drag & drop to reorder. Hover any image to edit details or remove.', 'axom-ai-garima-gallery' ); ?></span>
							</div>
							<div class="axom-toolbar-actions">
								<button type="button" id="axom-add-images-btn" class="button button-primary axom-btn-primary">
									<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add Images', 'axom-ai-garima-gallery' ); ?>
								</button>
								<?php if ( axom_garima_is_pro() ) : ?>
									<button type="button" id="axom-add-video-btn" class="button axom-btn-ghost">
										<span class="dashicons dashicons-video-alt3"></span> <?php esc_html_e( 'Add Video', 'axom-ai-garima-gallery' ); ?>
									</button>
									<button type="button" id="axom-seo-check-btn" class="button axom-btn-ghost">
										<span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'SEO Check', 'axom-ai-garima-gallery' ); ?>
									</button>
								<?php else : ?>
									<button type="button" class="button axom-pro-btn axom-pro-trigger" data-feature="<?php esc_attr_e( 'Video Gallery (YouTube / Vimeo / MP4)', 'axom-ai-garima-gallery' ); ?>">
										<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Add Video', 'axom-ai-garima-gallery' ); ?>
									</button>
									<button type="button" class="button axom-pro-btn axom-pro-trigger" data-feature="<?php esc_attr_e( 'SEO Alt-Text Checker', 'axom-ai-garima-gallery' ); ?>">
										<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'SEO Check', 'axom-ai-garima-gallery' ); ?>
									</button>
								<?php endif; ?>
								<button type="button" id="axom-clear-images-btn" class="button axom-btn-ghost">
									<?php esc_html_e( 'Clear All', 'axom-ai-garima-gallery' ); ?>
								</button>
							</div>
						</div>

						<div id="axom-items-container" class="axom-items-grid">
							<?php if ( ! empty( $items ) ) :
								foreach ( $items as $item ) :
									$thumb = wp_get_attachment_image_url( $item->attachment_id, 'medium' );
									if ( ! $thumb ) {
										$thumb = wp_get_attachment_url( $item->attachment_id );
									}
									if ( ! $thumb ) {
										continue;
									}
									?>
									<div class="axom-item-card"
										data-attachment-id="<?php echo esc_attr( $item->attachment_id ); ?>"
										data-title="<?php echo esc_attr( $item->title ); ?>"
										data-caption="<?php echo esc_attr( $item->caption ); ?>"
										data-alt="<?php echo esc_attr( $item->alt_text ); ?>"
										data-link="<?php echo esc_attr( $item->custom_link ); ?>">
										<img src="<?php echo esc_url( $thumb ); ?>" alt="" />
										<span class="axom-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'axom-ai-garima-gallery' ); ?>"><span class="dashicons dashicons-move"></span></span>
										<div class="axom-item-overlay">
											<button type="button" class="axom-item-edit" title="<?php esc_attr_e( 'Edit Details', 'axom-ai-garima-gallery' ); ?>"><span class="dashicons dashicons-edit"></span></button>
											<button type="button" class="axom-item-remove" title="<?php esc_attr_e( 'Remove', 'axom-ai-garima-gallery' ); ?>"><span class="dashicons dashicons-trash"></span></button>
										</div>
										<?php if ( ! empty( $item->title ) ) : ?>
											<div class="axom-item-label"><?php echo esc_html( $item->title ); ?></div>
										<?php endif; ?>
									</div>
								<?php endforeach;
							endif; ?>
						</div>
						<div id="axom-no-items-msg" class="axom-no-items" <?php echo ! empty( $items ) ? 'style="display:none;"' : ''; ?>>
							<span class="dashicons dashicons-images-alt2"></span>
							<p><?php esc_html_e( 'No images added yet. Click "Add Images" to choose photos from the WordPress Media Library.', 'axom-ai-garima-gallery' ); ?></p>
						</div>
					</div>

					<!-- Full-Width Layout & Display -->
					<div class="axom-garima-card axom-display-card">
						<div class="axom-card-head">
							<h2><?php esc_html_e( 'Layout & Display', 'axom-ai-garima-gallery' ); ?></h2>
							<span class="axom-subtitle"><?php esc_html_e( 'Choose how your gallery looks on desktop, tablet, and mobile.', 'axom-ai-garima-gallery' ); ?></span>
						</div>

						<!-- Row 1: Layout Style -->
						<div class="axom-display-section">
							<label class="axom-field-label"><?php esc_html_e( 'Layout Style', 'axom-ai-garima-gallery' ); ?></label>
							<input type="hidden" id="axom-layout" name="layout" value="<?php echo esc_attr( $layout ); ?>" />
							<div class="axom-layout-picker axom-layout-picker-wide">
								<button type="button" class="axom-layout-opt <?php echo ( 'grid' === $layout ) ? 'is-active' : ''; ?>" data-layout="grid">
									<span class="dashicons dashicons-grid-view"></span>
									<div>
										<strong><?php esc_html_e( 'Grid', 'axom-ai-garima-gallery' ); ?></strong>
										<small><?php esc_html_e( 'Uniform rows & columns', 'axom-ai-garima-gallery' ); ?></small>
									</div>
								</button>
								<button type="button" class="axom-layout-opt <?php echo ( 'masonry' === $layout ) ? 'is-active' : ''; ?>" data-layout="masonry">
									<span class="dashicons dashicons-screenoptions"></span>
									<div>
										<strong><?php esc_html_e( 'Masonry', 'axom-ai-garima-gallery' ); ?></strong>
										<small><?php esc_html_e( 'Natural aspect ratio', 'axom-ai-garima-gallery' ); ?></small>
									</div>
								</button>
								<button type="button" class="axom-layout-opt <?php echo ( 'slider' === $layout ) ? 'is-active' : ''; ?>" data-layout="slider">
									<span class="dashicons dashicons-slides"></span>
									<div>
										<strong><?php esc_html_e( 'Slider', 'axom-ai-garima-gallery' ); ?></strong>
										<small><?php esc_html_e( 'Horizontal carousel', 'axom-ai-garima-gallery' ); ?></small>
									</div>
								</button>
							</div>
						</div>

						<!-- Row 2: Symmetrical Controls Row -->
						<div class="axom-display-section axom-controls-row">
							<div class="axom-sidebar-field">
								<label for="axom-col-desktop"><?php esc_html_e( 'Desktop Cols', 'axom-ai-garima-gallery' ); ?></label>
								<input type="number" id="axom-col-desktop" name="columns_desktop" min="1" max="6" value="<?php echo esc_attr( $columns_desktop ); ?>" class="axom-input" />
							</div>
							<div class="axom-sidebar-field">
								<label for="axom-col-tablet"><?php esc_html_e( 'Tablet Cols', 'axom-ai-garima-gallery' ); ?></label>
								<input type="number" id="axom-col-tablet" name="columns_tablet" min="1" max="4" value="<?php echo esc_attr( $columns_tablet ); ?>" class="axom-input" />
							</div>
							<div class="axom-sidebar-field">
								<label for="axom-col-mobile"><?php esc_html_e( 'Mobile Cols', 'axom-ai-garima-gallery' ); ?></label>
								<input type="number" id="axom-col-mobile" name="columns_mobile" min="1" max="2" value="<?php echo esc_attr( $columns_mobile ); ?>" class="axom-input" />
							</div>
							<div class="axom-sidebar-field">
								<label for="axom-gap"><?php esc_html_e( 'Gap (px)', 'axom-ai-garima-gallery' ); ?></label>
								<input type="number" id="axom-gap" name="gap" min="0" max="60" value="<?php echo esc_attr( $gap ); ?>" class="axom-input" />
							</div>
							<div class="axom-sidebar-field">
								<label for="axom-image-size"><?php esc_html_e( 'Image Size', 'axom-ai-garima-gallery' ); ?></label>
								<select id="axom-image-size" name="image_size" class="axom-input">
									<?php foreach ( array_unique( $image_sizes ) as $size ) : ?>
										<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $image_size, $size ); ?>>
											<?php echo esc_html( ucwords( str_replace( array( '-', '_' ), ' ', $size ) ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="axom-sidebar-field">
								<label for="axom-hover-effect"><?php esc_html_e( 'Hover Effect', 'axom-ai-garima-gallery' ); ?></label>
								<select id="axom-hover-effect" name="hover_effect" class="axom-input">
									<option value="zoom" <?php selected( $hover_effect, 'zoom' ); ?>><?php esc_html_e( 'Smooth Zoom', 'axom-ai-garima-gallery' ); ?></option>
									<option value="lift" <?php selected( $hover_effect, 'lift' ); ?>><?php esc_html_e( 'Card Lift', 'axom-ai-garima-gallery' ); ?></option>
									<option value="fade" <?php selected( $hover_effect, 'fade' ); ?>><?php esc_html_e( 'Soft Fade', 'axom-ai-garima-gallery' ); ?></option>
									<option value="none" <?php selected( $hover_effect, 'none' ); ?>><?php esc_html_e( 'None', 'axom-ai-garima-gallery' ); ?></option>
								</select>
							</div>
						</div>

						<!-- Slider-Only Dimensions & Arrows (Visible when Slider is selected) -->
						<div class="axom-display-section axom-slider-options" <?php echo ( 'slider' !== $layout ) ? 'style="display:none;"' : ''; ?>>
							<div class="axom-controls-row" style="grid-template-columns: repeat(5, minmax(0, 1fr));">
								<div class="axom-sidebar-field">
									<label for="axom-slider-width"><?php esc_html_e( 'Slider Width', 'axom-ai-garima-gallery' ); ?></label>
									<input type="text" id="axom-slider-width" name="slider_width" value="<?php echo esc_attr( $slider_width ); ?>" placeholder="100%" class="axom-input" />
								</div>
								<div class="axom-sidebar-field">
									<label for="axom-slider-height-mode"><?php esc_html_e( 'Slider Height', 'axom-ai-garima-gallery' ); ?></label>
									<select id="axom-slider-height-mode" name="slider_height_mode" class="axom-input">
										<option value="default" <?php selected( $slider_height_mode, 'default' ); ?>><?php esc_html_e( 'Default (400px)', 'axom-ai-garima-gallery' ); ?></option>
										<option value="custom" <?php selected( $slider_height_mode, 'custom' ); ?>><?php esc_html_e( 'Custom (200px - 600px)', 'axom-ai-garima-gallery' ); ?></option>
									</select>
								</div>
								<div class="axom-sidebar-field axom-slider-custom-height-wrap" <?php echo ( 'custom' !== $slider_height_mode ) ? 'style="display:none;"' : ''; ?>>
									<label for="axom-slider-height"><?php esc_html_e( 'Custom Height (px)', 'axom-ai-garima-gallery' ); ?></label>
									<input type="number" id="axom-slider-height" name="slider_height" min="200" max="600" value="<?php echo esc_attr( $slider_height_num ); ?>" class="axom-input" />
								</div>
								<div class="axom-sidebar-field">
									<label for="axom-slider-arrow-color"><?php esc_html_e( 'Arrow Color', 'axom-ai-garima-gallery' ); ?></label>
									<div class="axom-color-box">
										<input type="color" id="axom-slider-arrow-color" name="slider_arrow_color" value="<?php echo esc_attr( $slider_arrow_color ); ?>" class="axom-color-input" />
										<span class="axom-color-hex"><?php echo esc_html( $slider_arrow_color ); ?></span>
									</div>
								</div>
								<div class="axom-sidebar-field">
									<label for="axom-slider-arrow-bg"><?php esc_html_e( 'Arrow Background', 'axom-ai-garima-gallery' ); ?></label>
									<div class="axom-color-box">
										<input type="color" id="axom-slider-arrow-bg" name="slider_arrow_bg" value="<?php echo esc_attr( $slider_arrow_bg ); ?>" class="axom-color-input" />
										<span class="axom-color-hex"><?php echo esc_html( $slider_arrow_bg ); ?></span>
									</div>
								</div>
							</div>
						</div>

						<!-- Row 3: Feature Toggles -->
						<div class="axom-toggles-grid">
							<div class="axom-toggle-box">
								<div>
									<span class="axom-toggle-label"><?php esc_html_e( 'Enable Lightbox', 'axom-ai-garima-gallery' ); ?></span>
									<small class="axom-toggle-desc"><?php esc_html_e( 'Open full-size image popup on click', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<label class="axom-switch">
									<input type="checkbox" name="enable_lightbox" value="1" <?php checked( $enable_lightbox, 1 ); ?> />
									<span class="axom-slider-pill"></span>
								</label>
							</div>

							<div class="axom-toggle-box">
								<div>
									<span class="axom-toggle-label"><?php esc_html_e( 'Show Captions', 'axom-ai-garima-gallery' ); ?></span>
									<small class="axom-toggle-desc"><?php esc_html_e( 'Display image title & caption below photo', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<label class="axom-switch">
									<input type="checkbox" name="show_caption" value="1" <?php checked( $show_caption, 1 ); ?> />
									<span class="axom-slider-pill"></span>
								</label>
							</div>
						</div>

						<?php
						$is_pro             = axom_garima_is_pro();
						$pro_cls            = $is_pro ? '' : 'axom-pro-locked axom-pro-trigger';
						$aspect_ratio       = ! empty( $extra_settings['aspect_ratio'] ) ? $extra_settings['aspect_ratio'] : 'original';
						$border_radius      = isset( $extra_settings['border_radius'] ) ? absint( $extra_settings['border_radius'] ) : 8;
						$hover_overlay_color = ! empty( $extra_settings['hover_overlay_color'] ) ? $extra_settings['hover_overlay_color'] : '#0f172a';
						$slider_autoplay    = ! empty( $extra_settings['slider_autoplay'] ) ? $extra_settings['slider_autoplay'] : 'off';
						$filter_tabs        = ! empty( $extra_settings['filter_tabs'] ) ? 1 : 0;
						$load_more          = ! empty( $extra_settings['load_more'] ) ? 1 : 0;
						?>
						<!-- Pro Features (Unlocked when Axom AI Garima Premium is active) -->
						<div class="axom-pro-divider">
							<span><?php echo $is_pro ? esc_html__( 'Pro Display & Enhancement Options (Unlocked)', 'axom-ai-garima-gallery' ) : esc_html__( 'Pro Display & Enhancement Options', 'axom-ai-garima-gallery' ); ?></span>
						</div>

						<div class="axom-display-section axom-controls-row" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
							<div class="axom-sidebar-field <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Custom Image Aspect Ratio', 'axom-ai-garima-gallery' ); ?>">
								<label for="axom-aspect-ratio"><?php esc_html_e( 'Aspect Ratio', 'axom-ai-garima-gallery' ); ?> <?php echo self::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
								<select id="axom-aspect-ratio" name="aspect_ratio" class="axom-input" <?php disabled( ! $is_pro, true ); ?>>
									<option value="original" <?php selected( $aspect_ratio, 'original' ); ?>><?php esc_html_e( 'Original', 'axom-ai-garima-gallery' ); ?></option>
									<option value="1/1" <?php selected( $aspect_ratio, '1/1' ); ?>><?php esc_html_e( 'Square (1:1)', 'axom-ai-garima-gallery' ); ?></option>
									<option value="4/3" <?php selected( $aspect_ratio, '4/3' ); ?>><?php esc_html_e( 'Landscape (4:3)', 'axom-ai-garima-gallery' ); ?></option>
									<option value="16/9" <?php selected( $aspect_ratio, '16/9' ); ?>><?php esc_html_e( 'Widescreen (16:9)', 'axom-ai-garima-gallery' ); ?></option>
									<option value="3/4" <?php selected( $aspect_ratio, '3/4' ); ?>><?php esc_html_e( 'Portrait (3:4)', 'axom-ai-garima-gallery' ); ?></option>
								</select>
							</div>
							<div class="axom-sidebar-field <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Custom Border Radius', 'axom-ai-garima-gallery' ); ?>">
								<label for="axom-border-radius"><?php esc_html_e( 'Border Radius (px)', 'axom-ai-garima-gallery' ); ?> <?php echo self::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
								<input type="number" id="axom-border-radius" name="border_radius" min="0" max="50" value="<?php echo esc_attr( $border_radius ); ?>" class="axom-input" <?php disabled( ! $is_pro, true ); ?> />
							</div>
							<div class="axom-sidebar-field <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Hover Overlay Color', 'axom-ai-garima-gallery' ); ?>">
								<label for="axom-hover-overlay-color"><?php esc_html_e( 'Hover Overlay Color', 'axom-ai-garima-gallery' ); ?> <?php echo self::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
								<div class="axom-color-box">
									<input type="color" id="axom-hover-overlay-color" name="hover_overlay_color" value="<?php echo esc_attr( $hover_overlay_color ); ?>" class="axom-color-input" <?php disabled( ! $is_pro, true ); ?> />
									<span class="axom-color-hex"><?php echo esc_html( $hover_overlay_color ); ?></span>
								</div>
							</div>
							<div class="axom-sidebar-field <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Slider Autoplay & Speed', 'axom-ai-garima-gallery' ); ?>">
								<label for="axom-slider-autoplay"><?php esc_html_e( 'Slider Autoplay', 'axom-ai-garima-gallery' ); ?> <?php echo self::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
								<select id="axom-slider-autoplay" name="slider_autoplay" class="axom-input" <?php disabled( ! $is_pro, true ); ?>>
									<option value="off" <?php selected( $slider_autoplay, 'off' ); ?>><?php esc_html_e( 'Off', 'axom-ai-garima-gallery' ); ?></option>
									<option value="3000" <?php selected( $slider_autoplay, '3000' ); ?>><?php esc_html_e( 'On (3s)', 'axom-ai-garima-gallery' ); ?></option>
									<option value="5000" <?php selected( $slider_autoplay, '5000' ); ?>><?php esc_html_e( 'On (5s)', 'axom-ai-garima-gallery' ); ?></option>
								</select>
							</div>
						</div>

						<div class="axom-toggles-grid" style="border-top:none;padding-top:0;">
							<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Category / Album Filter Tabs', 'axom-ai-garima-gallery' ); ?>">
								<div>
									<span class="axom-toggle-label"><?php esc_html_e( 'Filter Tabs', 'axom-ai-garima-gallery' ); ?> <?php echo self::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<small class="axom-toggle-desc"><?php esc_html_e( 'Show category filter tabs above gallery', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<label class="axom-switch">
									<input type="checkbox" id="axom-filter-tabs" name="filter_tabs" value="1" <?php checked( $filter_tabs, 1 ); ?> <?php disabled( ! $is_pro, true ); ?> />
									<span class="axom-slider-pill"></span>
								</label>
							</div>

							<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'AJAX Load More Pagination', 'axom-ai-garima-gallery' ); ?>">
								<div>
									<span class="axom-toggle-label"><?php esc_html_e( 'Load More Pagination', 'axom-ai-garima-gallery' ); ?> <?php echo self::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<small class="axom-toggle-desc"><?php esc_html_e( 'Paginate large galleries with Load More button', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<label class="axom-switch">
									<input type="checkbox" id="axom-load-more" name="load_more" value="1" <?php checked( $load_more, 1 ); ?> <?php disabled( ! $is_pro, true ); ?> />
									<span class="axom-slider-pill"></span>
								</label>
							</div>
						</div>
					</div>

					<!-- Full-Width Publish & Shortcode Bar -->
					<div class="axom-garima-card axom-publish-bar">
						<div class="axom-publish-left">
							<?php if ( $gallery_id ) : ?>
								<span class="axom-field-label" style="margin-bottom:4px;"><?php esc_html_e( 'Embed Shortcode', 'axom-ai-garima-gallery' ); ?></span>
								<div class="axom-shortcode-box">
									<code>[axom_garima_gallery id="<?php echo esc_attr( $gallery_id ); ?>"]</code>
									<button type="button" class="axom-copy-btn" data-copy='[axom_garima_gallery id="<?php echo esc_attr( $gallery_id ); ?>"]'>
										<?php esc_html_e( 'Copy', 'axom-ai-garima-gallery' ); ?>
									</button>
								</div>
							<?php else : ?>
								<p class="axom-hint-text" style="margin:0;"><?php esc_html_e( 'Save this gallery to generate its embed shortcode.', 'axom-ai-garima-gallery' ); ?></p>
							<?php endif; ?>
						</div>
						<div class="axom-publish-right">
							<button type="submit" id="axom-save-gallery-btn" class="button button-primary axom-btn-primary axom-btn-save">
								<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Gallery', 'axom-ai-garima-gallery' ); ?>
							</button>
						</div>
					</div>
				</div>
			</form>

			<!-- Image Metadata Modal -->
			<div id="axom-item-modal" class="axom-modal">
				<div class="axom-modal-content">
					<div class="axom-modal-header">
						<div class="axom-modal-title-wrap">
							<img id="axom-modal-thumb" src="" alt="" class="axom-modal-thumb" />
							<div>
								<h3><?php esc_html_e( 'Edit Image Details', 'axom-ai-garima-gallery' ); ?></h3>
								<small class="axom-subtitle"><?php esc_html_e( 'Update title, alt text, caption, or custom link', 'axom-ai-garima-gallery' ); ?></small>
							</div>
						</div>
						<button type="button" class="axom-modal-close" aria-label="<?php esc_attr_e( 'Close', 'axom-ai-garima-gallery' ); ?>">&times;</button>
					</div>
					<div class="axom-modal-body">
						<div class="axom-sidebar-field">
							<label for="axom-modal-title"><?php esc_html_e( 'Title', 'axom-ai-garima-gallery' ); ?></label>
							<input type="text" id="axom-modal-title" class="axom-input" />
						</div>
						<div class="axom-sidebar-field">
							<label for="axom-modal-alt"><?php esc_html_e( 'Alt Text (SEO)', 'axom-ai-garima-gallery' ); ?></label>
							<input type="text" id="axom-modal-alt" class="axom-input" placeholder="<?php esc_attr_e( 'Describe this image for accessibility & SEO', 'axom-ai-garima-gallery' ); ?>" />
						</div>
						<div class="axom-sidebar-field">
							<label for="axom-modal-caption"><?php esc_html_e( 'Caption', 'axom-ai-garima-gallery' ); ?></label>
							<textarea id="axom-modal-caption" rows="3" class="axom-textarea" placeholder="<?php esc_attr_e( 'Optional caption...', 'axom-ai-garima-gallery' ); ?>"></textarea>
						</div>
					</div>
					<div class="axom-modal-footer">
						<button type="button" class="button axom-btn-ghost axom-modal-close"><?php esc_html_e( 'Cancel', 'axom-ai-garima-gallery' ); ?></button>
						<button type="button" id="axom-modal-apply" class="button button-primary axom-btn-primary"><?php esc_html_e( 'Apply Changes', 'axom-ai-garima-gallery' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: Save gallery and items to custom DB tables.
	 */
	public static function ajax_save_gallery() {
		check_ajax_referer( 'axom_garima_save_gallery', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'axom-ai-garima-gallery' ) ), 403 );
		}

		$raw_gallery = ( isset( $_POST['gallery'] ) && is_array( $_POST['gallery'] ) ) ? map_deep( wp_unslash( $_POST['gallery'] ), 'sanitize_text_field' ) : array();
		$raw_items   = isset( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per-field in Axom_Garima_DB::save_gallery().

		if ( ! is_array( $raw_gallery ) || empty( $raw_gallery['title'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a gallery title.', 'axom-ai-garima-gallery' ) ) );
		}

		$saved_id = Axom_Garima_DB::save_gallery( $raw_gallery, is_array( $raw_items ) ? $raw_items : array() );

		if ( ! $saved_id ) {
			wp_send_json_error( array( 'message' => __( 'Failed to save gallery to database.', 'axom-ai-garima-gallery' ) ) );
		}

		wp_send_json_success(
			array(
				'id'      => $saved_id,
				'message' => __( 'Gallery saved successfully!', 'axom-ai-garima-gallery' ),
				'editUrl' => admin_url( 'admin.php?page=axom-garima-gallery-edit&id=' . $saved_id ),
			)
		);
	}

	/**
	 * AJAX: Delete gallery from custom DB tables.
	 */
	public static function ajax_delete_gallery() {
		check_ajax_referer( 'axom_garima_delete_gallery', 'nonce' );

		if ( ! current_user_can( 'delete_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'axom-ai-garima-gallery' ) ), 403 );
		}

		$gallery_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $gallery_id || ! Axom_Garima_DB::delete_gallery( $gallery_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete gallery.', 'axom-ai-garima-gallery' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Gallery deleted.', 'axom-ai-garima-gallery' ) ) );
	}

	/**
	 * Classic Editor: Add "Add Garima Gallery" button above editor.
	 *
	 * @param string $editor_id Editor ID.
	 */
	public static function add_classic_editor_button( $editor_id ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		echo '<button type="button" class="button axom-classic-insert-btn" data-editor="' . esc_attr( $editor_id ) . '">
			<span class="dashicons dashicons-format-gallery" style="vertical-align:text-top;margin-right:4px;"></span>' .
			esc_html__( 'Add Garima Gallery', 'axom-ai-garima-gallery' ) .
		'</button>';
	}

	/**
	 * Classic Editor: Render gallery picker modal in admin footer.
	 */
	public static function render_classic_editor_modal() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			return;
		}

		$galleries = Axom_Garima_DB::get_galleries();
		?>
		<div id="axom-classic-modal" class="axom-modal">
			<div class="axom-modal-content">
				<div class="axom-modal-header">
					<h3><?php esc_html_e( 'Insert Axom AI Garima Gallery', 'axom-ai-garima-gallery' ); ?></h3>
					<button type="button" class="axom-modal-close">&times;</button>
				</div>
				<div class="axom-modal-body">
					<?php if ( empty( $galleries ) ) : ?>
						<p><?php esc_html_e( 'No galleries found. Please create one first under Garima Gallery > Add New Gallery.', 'axom-ai-garima-gallery' ); ?></p>
					<?php else : ?>
						<div class="axom-sidebar-field">
							<label for="axom-classic-gallery-select"><?php esc_html_e( 'Select Gallery', 'axom-ai-garima-gallery' ); ?></label>
							<select id="axom-classic-gallery-select" class="widefat axom-input">
								<?php foreach ( $galleries as $g ) : ?>
									<option value="<?php echo esc_attr( $g->id ); ?>">
										<?php echo esc_html( sprintf( '#%d — %s (%s, %d images)', $g->id, $g->title, ucfirst( $g->layout ), $g->item_count ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
				</div>
				<div class="axom-modal-footer">
					<button type="button" class="button axom-btn-ghost axom-modal-close"><?php esc_html_e( 'Cancel', 'axom-ai-garima-gallery' ); ?></button>
					<?php if ( ! empty( $galleries ) ) : ?>
						<button type="button" id="axom-classic-insert-confirm" class="button button-primary axom-btn-primary"><?php esc_html_e( 'Insert Gallery', 'axom-ai-garima-gallery' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Pro Feature Lock modal in admin footer.
	 */
	public static function render_pro_modal() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( $screen->id, 'axom-garima-gallery' ) ) {
			return;
		}
		?>
		<div id="axom-pro-modal" class="axom-modal">
			<div class="axom-modal-content" style="max-width:440px;text-align:center;">
				<div class="axom-modal-header">
					<h3><?php esc_html_e( 'Pro Feature', 'axom-ai-garima-gallery' ); ?></h3>
					<button type="button" class="axom-modal-close">&times;</button>
				</div>
				<div class="axom-modal-body" style="padding:28px 24px;">
					<div class="axom-pro-modal-icon">
						<span class="dashicons dashicons-lock"></span>
					</div>
					<h3 id="axom-pro-feature-name" style="margin:0 0 8px;font-size:17px;color:#0f172a;"></h3>
					<p style="margin:0;color:#64748b;font-size:13.5px;line-height:1.5;">
						<?php esc_html_e( 'This feature is available in Axom AI Garima Gallery Pro. Upgrade to unlock video galleries, filter tabs, zoom/download lightbox, watermarks, and more.', 'axom-ai-garima-gallery' ); ?>
					</p>
				</div>
				<div class="axom-modal-footer" style="justify-content:center;">
					<a href="https://github.com/Samarjitkashyp/axom-ai-garima-gallery-premium" target="_blank" rel="noopener noreferrer" class="button button-primary axom-btn-primary">
						<?php esc_html_e( 'Get Garima Premium', 'axom-ai-garima-gallery' ); ?>
					</a>
					<button type="button" class="button axom-btn-ghost axom-modal-close"><?php esc_html_e( 'Close', 'axom-ai-garima-gallery' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}
}
