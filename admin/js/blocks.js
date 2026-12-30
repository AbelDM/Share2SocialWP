/**
 * Share2SocialWP — Native Gutenberg Blocks (Zero-build Vanilla JS)
 */
(function (blocks, element, blockEditor, components, serverSideRender) {
	'use strict';

	const el = element.createElement;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, TextControl, TextareaControl, SelectControl, ToggleControl } = components;
	const ServerSideRender = serverSideRender;
	const cfg = window.s2swpBlocksData || { templates: ['flat'], defaults: {} };

	const tplOptions = [{ label: 'Usar global', value: '' }].concat(
		(cfg.templates || []).map((t) => ({ label: t.charAt(0).toUpperCase() + t.slice(1), value: t }))
	);

	// 1. Share Buttons Block
	blocks.registerBlockType('share2socialwp/share-buttons', {
		title: 'Share2SocialWP — Botones Sociales',
		icon: 'share',
		category: 'widgets',
		keywords: ['social', 'share', 'compartir', 'share2socialwp'],
		edit: function (props) {
			const attrs = props.attributes;
			const blockProps = useBlockProps();

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Configuración de Botones', initialOpen: true },
						el(TextControl, {
							label: 'Redes (separadas por coma)',
							help: 'Ej: facebook,x,whatsapp,telegram,linkedin,copy',
							value: attrs.networks,
							onChange: (val) => props.setAttributes({ networks: val }),
						}),
						el(SelectControl, {
							label: 'Plantilla CSS',
							value: attrs.style,
							options: tplOptions,
							onChange: (val) => props.setAttributes({ style: val }),
						}),
						el(SelectControl, {
							label: 'Tamaño',
							value: attrs.size,
							options: [
								{ label: 'Usar global', value: '' },
								{ label: 'Pequeño (S)', value: 'sm' },
								{ label: 'Mediano (M)', value: 'md' },
								{ label: 'Grande (L)', value: 'lg' },
								{ label: 'Extra Grande (XL)', value: 'xl' },
							],
							onChange: (val) => props.setAttributes({ size: val }),
						}),
						el(SelectControl, {
							label: 'Alineación',
							value: attrs.align,
							options: [
								{ label: 'Usar global', value: '' },
								{ label: 'Izquierda', value: 'left' },
								{ label: 'Centro', value: 'center' },
								{ label: 'Derecha', value: 'right' },
								{ label: 'Ancho completo', value: 'stretch' },
							],
							onChange: (val) => props.setAttributes({ align: val }),
						}),
						el(ToggleControl, {
							label: 'Mostrar contadores',
							checked: !!attrs.counters,
							onChange: (val) => props.setAttributes({ counters: val }),
						}),
						el(ToggleControl, {
							label: 'Mostrar etiquetas',
							checked: !!attrs.labels,
							onChange: (val) => props.setAttributes({ labels: val }),
						})
					)
				),
				el(
					'div',
					blockProps,
					el(ServerSideRender, {
						block: 'share2socialwp/share-buttons',
						attributes: attrs,
					})
				)
			);
		},
		save: function () {
			return null;
		},
	});

	// 2. Click to Tweet / Share Quote Block
	blocks.registerBlockType('share2socialwp/click-to-tweet', {
		title: 'Share2SocialWP — Click to Tweet',
		icon: 'format-quote',
		category: 'widgets',
		keywords: ['quote', 'tweet', 'cita', 'share2socialwp'],
		edit: function (props) {
			const attrs = props.attributes;
			const blockProps = useBlockProps();

			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Opciones de Cita Compartible', initialOpen: true },
						el(TextareaControl, {
							label: 'Texto de la cita',
							value: attrs.text,
							onChange: (val) => props.setAttributes({ text: val }),
						}),
						el(SelectControl, {
							label: 'Estilo visual',
							value: attrs.style,
							options: [
								{ label: 'Moderno', value: 'modern' },
								{ label: 'Minimalista', value: 'minimal' },
								{ label: 'Oscuro', value: 'dark' },
								{ label: 'Acento Editorial', value: 'accent' },
							],
							onChange: (val) => props.setAttributes({ style: val }),
						}),
						el(TextControl, {
							label: 'Texto del botón CTA',
							value: attrs.cta,
							onChange: (val) => props.setAttributes({ cta: val }),
						})
					)
				),
				el(
					'div',
					blockProps,
					el(ServerSideRender, {
						block: 'share2socialwp/click-to-tweet',
						attributes: attrs,
					})
				)
			);
		},
		save: function () {
			return null;
		},
	});
})(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender
);
