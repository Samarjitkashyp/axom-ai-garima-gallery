(function ($) {
	'use strict';

	var mediaFrame = null;
	var activeEditCard = null;
	var activeEditorId = null;

	function escapeAttr(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');
	}

	function toggleEmptyState() {
		var count = $('#axom-items-container .axom-item-card').length;
		$('#axom-items-count').text(count);
		if (count > 0) {
			$('#axom-no-items-msg').hide();
		} else {
			$('#axom-no-items-msg').show();
		}
	}

	function showNotice(type, msg) {
		var $notice = $('#axom-garima-notice');
		$notice
			.removeClass('notice-success notice-error')
			.addClass(type === 'success' ? 'notice-success' : 'notice-error')
			.find('p')
			.text(msg);
		$notice.fadeIn();
	}

	$(document).ready(function () {
		// Sortable drag & drop.
		if ($.fn.sortable && $('#axom-items-container').length) {
			$('#axom-items-container').sortable({
				items: '> .axom-item-card',
				placeholder: 'axom-item-placeholder',
				tolerance: 'pointer',
				cursor: 'grabbing',
				helper: 'clone',
				forcePlaceholderSize: true,
				cancel: '.axom-item-overlay, button',
				opacity: 0.9,
				start: function (e, ui) {
					ui.placeholder.css({
						width: ui.item.outerWidth(),
						height: ui.item.outerHeight()
					});
					ui.helper.css({
						width: ui.item.outerWidth(),
						height: ui.item.outerHeight()
					});
				}
			});
		}

		// Add images via WordPress Media Library.
		$(document).on('click', '#axom-add-images-btn', function (e) {
			e.preventDefault();

			if (mediaFrame) {
				mediaFrame.open();
				return;
			}

			mediaFrame = wp.media({
				title: AxomGarimaAdmin.mediaTitle,
				button: { text: AxomGarimaAdmin.mediaButton },
				multiple: true,
				library: { type: 'image' }
			});

			mediaFrame.on('select', function () {
				var selection = mediaFrame.state().get('selection');
				selection.each(function (attachment) {
					var data = attachment.toJSON();
					var thumb = (data.sizes && data.sizes.medium) ? data.sizes.medium.url : data.url;
					var title = data.title || '';
					var caption = data.caption || '';
					var alt = data.alt || '';

					var html =
						'<div class="axom-item-card" ' +
						'data-attachment-id="' + escapeAttr(data.id) + '" ' +
						'data-title="' + escapeAttr(title) + '" ' +
						'data-caption="' + escapeAttr(caption) + '" ' +
						'data-alt="' + escapeAttr(alt) + '" ' +
						'data-link="">' +
						'<img src="' + escapeAttr(thumb) + '" alt="" />' +
						'<span class="axom-drag-handle" title="Drag to reorder"><span class="dashicons dashicons-move"></span></span>' +
						'<div class="axom-item-overlay">' +
						'<button type="button" class="axom-item-edit" title="Edit Details"><span class="dashicons dashicons-edit"></span></button>' +
						'<button type="button" class="axom-item-remove" title="Remove"><span class="dashicons dashicons-trash"></span></button>' +
						'</div>' +
						(title ? '<div class="axom-item-label">' + escapeAttr(title) + '</div>' : '') +
						'</div>';

					$('#axom-items-container').append(html);
				});
				toggleEmptyState();
			});

			mediaFrame.open();
		});

		// Remove single image.
		$(document).on('click', '.axom-item-remove', function () {
			$(this).closest('.axom-item-card').fadeOut(180, function () {
				$(this).remove();
				toggleEmptyState();
			});
		});

		// Clear all images.
		$(document).on('click', '#axom-clear-images-btn', function () {
			if ($('#axom-items-container .axom-item-card').length === 0) {
				return;
			}
			if (window.confirm(AxomGarimaAdmin.confirmClear)) {
				$('#axom-items-container').empty();
				toggleEmptyState();
			}
		});

		// Open image metadata modal.
		$(document).on('click', '.axom-item-edit', function () {
			activeEditCard = $(this).closest('.axom-item-card');
			var thumb = activeEditCard.find('img').attr('src') || '';
			$('#axom-modal-thumb').attr('src', thumb).toggle(!!thumb);
			$('#axom-modal-title').val(activeEditCard.attr('data-title') || '');
			$('#axom-modal-alt').val(activeEditCard.attr('data-alt') || '');
			$('#axom-modal-caption').val(activeEditCard.attr('data-caption') || '');
			$('#axom-item-modal').addClass('is-open');
		});

		// Apply metadata changes.
		$(document).on('click', '#axom-modal-apply', function () {
			if (!activeEditCard) {
				return;
			}
			var title = $('#axom-modal-title').val();
			activeEditCard.attr('data-title', title);
			activeEditCard.attr('data-alt', $('#axom-modal-alt').val());
			activeEditCard.attr('data-caption', $('#axom-modal-caption').val());

			activeEditCard.find('.axom-item-label').remove();
			if (title) {
				activeEditCard.append('<div class="axom-item-label">' + escapeAttr(title) + '</div>');
			}
			$('#axom-item-modal').removeClass('is-open');
			activeEditCard = null;
		});

		// Close any modal (button, backdrop, or Escape key).
		$(document).on('click', '.axom-modal-close', function () {
			$(this).closest('.axom-modal').removeClass('is-open');
			activeEditCard = null;
		});

		$(document).on('click', '.axom-modal', function (e) {
			if ($(e.target).hasClass('axom-modal')) {
				$(this).removeClass('is-open');
				activeEditCard = null;
			}
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape') {
				$('.axom-modal.is-open').removeClass('is-open');
				activeEditCard = null;
			}
		});

		// Locked Pro Feature Modal trigger.
		$(document).on('click', '.axom-pro-trigger', function (e) {
			e.preventDefault();
			var featureName = $(this).attr('data-feature') || 'This feature';
			$('#axom-pro-feature-name').text(featureName);
			$('#axom-pro-modal').addClass('is-open');
		});

		// Save gallery via AJAX.
		$('#axom-garima-builder-form').on('submit', function (e) {
			e.preventDefault();

			var $btn = $('#axom-save-gallery-btn');
			$btn.prop('disabled', true).text(AxomGarimaAdmin.savingText);

			var items = [];
			$('#axom-items-container .axom-item-card').each(function () {
				var $card = $(this);
				items.push({
					attachment_id: $card.attr('data-attachment-id'),
					title: $card.attr('data-title') || '',
					caption: $card.attr('data-caption') || '',
					alt_text: $card.attr('data-alt') || '',
					custom_link: $card.attr('data-link') || ''
				});
			});

			var hMode = $('#axom-slider-height-mode').val() || 'default';
			var hVal = parseInt($('#axom-slider-height').val(), 10);
			if (isNaN(hVal)) hVal = 400;
			hVal = Math.min(600, Math.max(200, hVal));

			var galleryData = {
				id: $('#axom-gallery-id').val(),
				title: $('#axom-gallery-title').val(),
				layout: $('#axom-layout').val(),
				columns_desktop: $('#axom-col-desktop').val(),
				columns_tablet: $('#axom-col-tablet').val(),
				columns_mobile: $('#axom-col-mobile').val(),
				gap: $('#axom-gap').val(),
				image_size: $('#axom-image-size').val(),
				hover_effect: $('#axom-hover-effect').val(),
				enable_lightbox: $('input[name="enable_lightbox"]').is(':checked') ? 1 : 0,
				show_caption: $('input[name="show_caption"]').is(':checked') ? 1 : 0,
				settings: {
					slider_width: $('#axom-slider-width').val() || '100%',
					slider_height_mode: hMode,
					slider_height: (hMode === 'custom') ? hVal : 400,
					slider_arrow_color: $('#axom-slider-arrow-color').val() || '#ffffff',
					slider_arrow_bg: $('#axom-slider-arrow-bg').val() || '#111827',
					aspect_ratio: $('#axom-aspect-ratio').val() || 'original',
					border_radius: $('#axom-border-radius').val() || 8,
					hover_overlay_color: $('#axom-hover-overlay-color').val() || '#0f172a',
					slider_autoplay: $('#axom-slider-autoplay').val() || 'off',
					filter_tabs: $('#axom-filter-tabs').is(':checked') ? 1 : 0,
					load_more: $('#axom-load-more').is(':checked') ? 1 : 0
				}
			};

			$.post(AxomGarimaAdmin.ajaxUrl, {
				action: 'axom_garima_save_gallery',
				nonce: AxomGarimaAdmin.saveNonce,
				gallery: galleryData,
				items: JSON.stringify(items)
			}).done(function (res) {
				if (res.success) {
					showNotice('success', res.data.message);
					if (!galleryData.id && res.data.editUrl) {
						window.location.href = res.data.editUrl;
					}
				} else {
					showNotice('error', (res.data && res.data.message) ? res.data.message : AxomGarimaAdmin.errorText);
				}
			}).fail(function () {
				showNotice('error', AxomGarimaAdmin.errorText);
			}).always(function () {
				$btn.prop('disabled', false).text(AxomGarimaAdmin.saveText);
			});
		});

		// Delete gallery from list table (AJAX + refresh table).
		$(document).on('click', '.axom-delete-gallery', function () {
			if (!window.confirm(AxomGarimaAdmin.confirmDelete)) {
				return;
			}
			var $btn = $(this);
			var id = $btn.data('id');

			$btn.prop('disabled', true);
			$.post(AxomGarimaAdmin.ajaxUrl, {
				action: 'axom_garima_delete_gallery',
				nonce: AxomGarimaAdmin.deleteNonce,
				id: id
			}).done(function (res) {
				if (res.success) {
					fetchGalleriesTable();
				} else {
					window.alert((res.data && res.data.message) ? res.data.message : AxomGarimaAdmin.errorText);
					$btn.prop('disabled', false);
				}
			}).fail(function () {
				window.alert(AxomGarimaAdmin.errorText);
				$btn.prop('disabled', false);
			});
		});

		// Copy shortcode button.
		$(document).on('click', '.axom-copy-btn', function () {
			var $btn = $(this);
			var text = $btn.attr('data-copy');
			var orig = $btn.text();

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text);
			} else {
				var $temp = $('<textarea>');
				$('body').append($temp);
				$temp.val(text).select();
				document.execCommand('copy');
				$temp.remove();
			}

			$btn.text(AxomGarimaAdmin.copiedText);
			setTimeout(function () {
				$btn.text(orig);
			}, 1500);
		});

		// Visual layout picker cards.
		$(document).on('click', '.axom-layout-opt', function () {
			var layout = $(this).attr('data-layout');
			$('.axom-layout-opt').removeClass('is-active');
			$(this).addClass('is-active');
			$('#axom-layout').val(layout);
			if (layout === 'slider') {
				$('.axom-slider-options').slideDown(150);
			} else {
				$('.axom-slider-options').slideUp(150);
			}
		});

		// Slider Height Mode toggle (Default 400px vs Custom 200-600px).
		$(document).on('change', '#axom-slider-height-mode', function () {
			if ($(this).val() === 'custom') {
				$('.axom-slider-custom-height-wrap').slideDown(150);
			} else {
				$('.axom-slider-custom-height-wrap').slideUp(150);
			}
		});

		$(document).on('input change', '.axom-color-input', function () {
			$(this).closest('.axom-color-box').find('.axom-color-hex').text($(this).val());
		});

		$(document).on('blur', '#axom-slider-height', function () {
			var v = parseInt($(this).val(), 10);
			if (isNaN(v)) v = 400;
			$(this).val(Math.min(600, Math.max(200, v)));
		});

		// Enhance select.axom-input into sleek custom dropdowns.
		$('select.axom-input').each(function () {
			var $select = $(this);
			if ($select.data('axom-enhanced')) {
				return;
			}
			$select.data('axom-enhanced', true).hide();

			var maxWidth = $select.css('max-width');
			var $wrap = $('<div class="axom-dropdown"></div>');
			if (maxWidth && maxWidth !== 'none') {
				$wrap.css('max-width', maxWidth);
			}

			var selectedText = $select.find('option:selected').text().trim();
			var $trigger = $(
				'<button type="button" class="axom-dropdown-trigger">' +
				'<span class="axom-dropdown-label"></span>' +
				'<svg class="axom-dropdown-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>' +
				'</button>'
			);
			$trigger.find('.axom-dropdown-label').text(selectedText);

			var $menu = $('<div class="axom-dropdown-menu"></div>');
			$select.find('option').each(function () {
				var $opt = $(this);
				var val = $opt.val();
				var text = $opt.text().trim();
				var isSel = $opt.is(':selected');
				var $item = $(
					'<div class="axom-dropdown-item' + (isSel ? ' is-selected' : '') + '">' +
					'<span class="axom-dropdown-item-text"></span>' +
					'<svg class="axom-dropdown-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>' +
					'</div>'
				);
				$item.attr('data-value', val);
				$item.find('.axom-dropdown-item-text').text(text);
				$menu.append($item);
			});

			$wrap.append($trigger).append($menu);
			$select.after($wrap);
		});

		$(document).on('click', '.axom-dropdown-trigger', function (e) {
			e.stopPropagation();
			var $dd = $(this).closest('.axom-dropdown');
			var wasOpen = $dd.hasClass('is-open');
			$('.axom-dropdown').removeClass('is-open');
			if (!wasOpen) {
				$dd.addClass('is-open');
			}
		});

		$(document).on('click', '.axom-dropdown-item', function (e) {
			e.stopPropagation();
			var $item = $(this);
			var $dd = $item.closest('.axom-dropdown');
			var $select = $dd.prev('select.axom-input');
			var val = $item.attr('data-value');
			var text = $item.find('.axom-dropdown-item-text').text();

			$select.val(val).trigger('change');
			$dd.find('.axom-dropdown-label').text(text);
			$dd.find('.axom-dropdown-item').removeClass('is-selected');
			$item.addClass('is-selected');
			$dd.removeClass('is-open');
		});

		$(document).on('click', function () {
			$('.axom-dropdown').removeClass('is-open');
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape') {
				$('.axom-dropdown').removeClass('is-open');
			}
		});

		// AJAX Table: Search, Layout Filter, and Pagination.
		var tableState = { search: '', layout: '', page: 1 };
		var searchTimer = null;

		function fetchGalleriesTable() {
			if (!$('#axom-galleries-tbody').length) {
				return;
			}
			$('.axom-table-spinner').addClass('is-active');
			$.post(AxomGarimaAdmin.ajaxUrl, {
				action: 'axom_garima_fetch_galleries',
				nonce: AxomGarimaAdmin.fetchNonce,
				search: tableState.search,
				layout: tableState.layout,
				page: tableState.page
			}).done(function (res) {
				if (res.success && res.data) {
					$('#axom-galleries-tbody').html(res.data.rows);
					$('#axom-table-pagination').html(res.data.pagination);
					$('#axom-stat-galleries').text(res.data.total_galleries);
					$('#axom-stat-images').text(res.data.total_images);
				}
			}).always(function () {
				$('.axom-table-spinner').removeClass('is-active');
			});
		}

		$(document).on('input', '#axom-gallery-search', function () {
			tableState.search = $(this).val().trim();
			tableState.page = 1;
			clearTimeout(searchTimer);
			searchTimer = setTimeout(fetchGalleriesTable, 250);
		});

		$(document).on('click', '.axom-filter-pill', function () {
			$('.axom-filter-pill').removeClass('is-active');
			$(this).addClass('is-active');
			tableState.layout = $(this).attr('data-layout') || '';
			tableState.page = 1;
			fetchGalleriesTable();
		});

		$(document).on('click', '.axom-page-btn', function () {
			if ($(this).is(':disabled')) {
				return;
			}
			tableState.page = parseInt($(this).attr('data-page'), 10) || 1;
			fetchGalleriesTable();
		});

		// Classic Editor: Open Insert Gallery modal.
		$(document).on('click', '.axom-classic-insert-btn', function () {
			activeEditorId = $(this).data('editor') || 'content';
			$('#axom-classic-modal').addClass('is-open');
		});

		// Classic Editor: Insert shortcode into editor.
		$(document).on('click', '#axom-classic-insert-confirm', function () {
			var galleryId = $('#axom-classic-gallery-select').val();
			if (!galleryId) {
				return;
			}
			var shortcode = '[axom_garima_gallery id="' + galleryId + '"]';
			if (typeof window.send_to_editor === 'function') {
				window.send_to_editor(shortcode);
			} else if (activeEditorId && $('#' + activeEditorId).length) {
				var $ta = $('#' + activeEditorId);
				$ta.val($ta.val() + '\n' + shortcode);
			}
			$('#axom-classic-modal').removeClass('is-open');
		});
	});
})(jQuery);
