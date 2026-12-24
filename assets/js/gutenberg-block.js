(function (blocks, element, blockEditor, components, serverSideRender, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var Placeholder = components.Placeholder;
	var Button = components.Button;
	var ServerSideRender = serverSideRender;

	var galleryOptions = (window.AxomGarimaBlockData && window.AxomGarimaBlockData.galleries)
		? window.AxomGarimaBlockData.galleries
		: [{ label: __('— Select a Gallery —', 'axom-ai-garima-gallery'), value: 0 }];

	var createUrl = (window.AxomGarimaBlockData && window.AxomGarimaBlockData.createUrl)
		? window.AxomGarimaBlockData.createUrl
		: '#';

	blocks.registerBlockType('axom-ai-garima-gallery/gallery', {
		title: __('Axom AI Garima Gallery', 'axom-ai-garima-gallery'),
		description: __('Display a responsive Grid, Masonry, or Slider image gallery.', 'axom-ai-garima-gallery'),
		icon: 'format-gallery',
		category: 'media',
		keywords: ['gallery', 'images', 'garima', 'axom', 'lightbox'],
		attributes: {
			galleryId: {
				type: 'integer',
				default: 0
			}
		},

		edit: function (props) {
			var blockProps = useBlockProps();
			var galleryId = props.attributes.galleryId || 0;

			function onChangeGallery(newVal) {
				props.setAttributes({ galleryId: parseInt(newVal, 10) || 0 });
			}

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Gallery Selection', 'axom-ai-garima-gallery'), initialOpen: true },
						el(SelectControl, {
							label: __('Choose Gallery', 'axom-ai-garima-gallery'),
							value: galleryId,
							options: galleryOptions,
							onChange: onChangeGallery
						}),
						el(
							Button,
							{
								variant: 'secondary',
								href: createUrl,
								target: '_blank',
								style: { marginTop: '8px' }
							},
							__('Create / Manage Galleries', 'axom-ai-garima-gallery')
						)
					)
				),
				galleryId > 0
					? el(ServerSideRender, {
						block: 'axom-ai-garima-gallery/gallery',
						attributes: { galleryId: galleryId }
					})
					: el(
						Placeholder,
						{
							icon: 'format-gallery',
							label: __('Axom AI Garima Gallery', 'axom-ai-garima-gallery'),
							instructions: __('Select an existing gallery below or from the sidebar.', 'axom-ai-garima-gallery')
						},
						el(SelectControl, {
							value: galleryId,
							options: galleryOptions,
							onChange: onChangeGallery
						})
					)
			);
		},

		save: function () {
			return null; // Dynamic server-side rendered block.
		}
	});
})(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.i18n
);
