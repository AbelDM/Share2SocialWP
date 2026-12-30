/**
 * Classic Editor (TinyMCE) button for inserting [s2swp_quote] shortcodes.
 */
(function () {
	'use strict';

	if (!window.tinymce) return;

	window.tinymce.PluginManager.add('s2swp_quote', function (editor) {
		editor.addButton('s2swp_quote', {
			text: 'Click to Tweet',
			tooltip: 'Insertar cita compartible Share2SocialWP',
			onclick: function () {
				const selected = editor.selection.getContent({ format: 'text' }) || '';
				editor.windowManager.open({
					title: 'Share2SocialWP — Click to Tweet',
					body: [
						{
							type: 'textbox',
							name: 'text',
							label: 'Cita',
							multiline: true,
							minWidth: 360,
							minHeight: 70,
							value: selected,
						},
						{
							type: 'listbox',
							name: 'style',
							label: 'Estilo',
							values: [
								{ text: 'Moderno', value: 'modern' },
								{ text: 'Minimalista', value: 'minimal' },
								{ text: 'Oscuro', value: 'dark' },
								{ text: 'Acento Editorial', value: 'accent' },
							],
						},
					],
					onsubmit: function (e) {
						const safeText = String(e.data.text || '').replace(/"/g, '&quot;');
						if (!safeText.trim()) return;
						editor.insertContent('[s2swp_quote text="' + safeText + '" style="' + e.data.style + '"]');
					},
				});
			},
		});
	});
})();
