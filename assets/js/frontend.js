(function () {
	'use strict';

	var overlay = null;
	var lbImg = null;
	var lbMeta = null;
	var lbCounter = null;
	var currentGroup = [];
	var currentIndex = 0;

	function buildLightbox() {
		if (overlay) {
			return;
		}
		overlay = document.createElement('div');
		overlay.className = 'axom-lightbox-overlay';
		overlay.innerHTML =
			'<span class="axom-lightbox-counter"></span>' +
			'<button type="button" class="axom-lightbox-close" aria-label="Close">&times;</button>' +
			'<button type="button" class="axom-lightbox-prev" aria-label="Previous">&#10094;</button>' +
			'<figure class="axom-lightbox-figure">' +
			'  <img src="" alt="" />' +
			'  <figcaption class="axom-lightbox-meta"></figcaption>' +
			'</figure>' +
			'<button type="button" class="axom-lightbox-next" aria-label="Next">&#10095;</button>';

		document.body.appendChild(overlay);
		lbImg = overlay.querySelector('img');
		lbMeta = overlay.querySelector('.axom-lightbox-meta');
		lbCounter = overlay.querySelector('.axom-lightbox-counter');

		overlay.querySelector('.axom-lightbox-close').addEventListener('click', closeLightbox);
		overlay.querySelector('.axom-lightbox-prev').addEventListener('click', function () { showSlide(currentIndex - 1); });
		overlay.querySelector('.axom-lightbox-next').addEventListener('click', function () { showSlide(currentIndex + 1); });

		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) {
				closeLightbox();
			}
		});

		document.addEventListener('keydown', function (e) {
			if (!overlay.classList.contains('is-open')) {
				return;
			}
			if (e.key === 'Escape') closeLightbox();
			if (e.key === 'ArrowLeft') showSlide(currentIndex - 1);
			if (e.key === 'ArrowRight') showSlide(currentIndex + 1);
		});
	}

	function showSlide(index) {
		if (!currentGroup.length) {
			return;
		}
		if (index < 0) index = currentGroup.length - 1;
		if (index >= currentGroup.length) index = 0;
		currentIndex = index;

		var item = currentGroup[currentIndex];
		lbImg.src = item.href;
		lbImg.alt = item.getAttribute('data-title') || '';

		var cfg = window.AxomGarimaConfig || { showCaption: 1, showCounter: 1 };
		if (cfg.showCaption) {
			var title = item.getAttribute('data-title') || '';
			var caption = item.getAttribute('data-caption') || '';
			lbMeta.textContent = [title, caption].filter(Boolean).join(' — ');
			lbMeta.style.display = lbMeta.textContent ? 'block' : 'none';
		} else {
			lbMeta.style.display = 'none';
		}

		if (cfg.showCounter) {
			lbCounter.textContent = (currentIndex + 1) + ' / ' + currentGroup.length;
			lbCounter.style.display = 'block';
		} else {
			lbCounter.style.display = 'none';
		}
	}

	function closeLightbox() {
		if (overlay) {
			overlay.classList.remove('is-open');
		}
	}

	function initGalleries() {
		// Lightbox triggers
		document.querySelectorAll('.axom-garima-gallery[data-lightbox="1"]').forEach(function (gallery) {
			var triggers = Array.prototype.slice.call(gallery.querySelectorAll('.axom-lightbox-trigger'));
			triggers.forEach(function (trigger, idx) {
				trigger.addEventListener('click', function (e) {
					e.preventDefault();
					buildLightbox();
					currentGroup = triggers;
					showSlide(idx);
					overlay.classList.add('is-open');
				});
			});
		});

		// Slider navigation with infinite loop wrap-around
		document.querySelectorAll('.axom-layout-slider').forEach(function (slider) {
			var track = slider.querySelector('.axom-slider-track');
			var prev = slider.querySelector('.axom-slider-prev');
			var next = slider.querySelector('.axom-slider-next');
			if (!track || !prev || !next) {
				return;
			}

			function getStep() {
				var firstItem = track.querySelector('.axom-garima-item');
				if (firstItem) {
					var gap = parseFloat(window.getComputedStyle(track).columnGap || window.getComputedStyle(track).gap) || 16;
					return firstItem.getBoundingClientRect().width + gap;
				}
				return track.clientWidth * 0.8;
			}

			prev.addEventListener('click', function () {
				var items = track.querySelectorAll('.axom-garima-item');
				var maxScroll = track.scrollWidth - track.clientWidth;
				if (maxScroll <= 5 && items.length > 1) {
					track.insertBefore(items[items.length - 1], items[0]);
					return;
				}
				if (track.scrollLeft <= 15) {
					track.scrollTo({ left: maxScroll, behavior: 'smooth' });
				} else {
					track.scrollTo({ left: Math.max(0, track.scrollLeft - getStep()), behavior: 'smooth' });
				}
			});

			next.addEventListener('click', function () {
				var items = track.querySelectorAll('.axom-garima-item');
				var maxScroll = track.scrollWidth - track.clientWidth;
				if (maxScroll <= 5 && items.length > 1) {
					track.appendChild(items[0]);
					return;
				}
				if ((maxScroll - track.scrollLeft) <= 15) {
					track.scrollTo({ left: 0, behavior: 'smooth' });
				} else {
					track.scrollTo({ left: Math.min(maxScroll, track.scrollLeft + getStep()), behavior: 'smooth' });
				}
			});
		});

		// True Left-to-Right Masonry Layout
		function layoutMasonry(masonry) {
			var gap = parseFloat(window.getComputedStyle(masonry).columnGap) || 16;
			masonry.querySelectorAll('.axom-garima-item').forEach(function (item) {
				item.style.gridRowEnd = 'auto';
				var contentHeight = item.getBoundingClientRect().height;
				var rowSpan = Math.ceil(contentHeight + gap);
				item.style.gridRowEnd = 'span ' + rowSpan;
			});
		}

		var masonryGalleries = document.querySelectorAll('.axom-layout-masonry');
		if (masonryGalleries.length) {
			masonryGalleries.forEach(function (masonry) {
				layoutMasonry(masonry);
				masonry.querySelectorAll('img').forEach(function (img) {
					if (!img.complete) {
						img.addEventListener('load', function () {
							layoutMasonry(masonry);
						});
					}
				});
			});

			window.addEventListener('resize', function () {
				masonryGalleries.forEach(layoutMasonry);
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initGalleries);
	} else {
		initGalleries();
	}
})();
