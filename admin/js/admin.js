/**
 * Share2SocialWP — Zero-Reload SaaS Admin App (Vanilla ES6, Zero External Deps)
 * Features: Live Preview, Drag & Drop Network Reordering, 7 Tabs,
 * Cookieless HTML5 Canvas Charts (7/30/90d), AJAX Save & GitHub Updater.
 */
(() => {
	'use strict';

	const boot = window.s2swpAdmin;
	const root = document.getElementById('s2swp-admin-app');
	if (!boot || !root) return;

	const state = {
		tab: (window.location.hash || '#networks').replace('#', '') || 'networks',
		settings: structuredClone(boot.settings),
		dirty: false,
		previewDarkStage: false,
		netSearch: '',
		analyticsDays: 30,
		analyticsData: null,
		updaterStatus: '',
		updaterInfoUrl: boot.updaterInfoUrl || '',
	};

	const TABS = [
		{ id: 'networks', label: 'Redes y Orden' },
		{ id: 'positions', label: 'Ubicaciones' },
		{ id: 'styles', label: 'Estilos' },
		{ id: 'counters', label: 'Contadores' },
		{ id: 'tools', label: 'Herramientas' },
		{ id: 'analytics', label: 'Analítica Cookieless' },
		{ id: 'settings', label: 'Ajustes y Actualizaciones' },
	];

	const esc = (str) =>
		String(str ?? '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');

	const markDirty = () => {
		state.dirty = true;
		const badge = root.querySelector('.s2swp-unsaved');
		if (badge) badge.classList.add('is-dirty');
		renderLivePreview();
	};

	const showToast = (msg) => {
		let toast = document.querySelector('.s2swp-admin-toast');
		if (!toast) {
			toast = document.createElement('div');
			toast.className = 's2swp-admin-toast';
			document.body.appendChild(toast);
		}
		toast.textContent = msg;
		toast.classList.add('is-visible');
		clearTimeout(toast._t);
		toast._t = setTimeout(() => toast.classList.remove('is-visible'), 2800);
	};

	const ajaxPost = async (action, nonce, extra = {}) => {
		const body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', nonce);
		Object.entries(extra).forEach(([k, v]) => body.append(k, v));
		const res = await fetch(boot.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		});
		return res.json();
	};

	/* ======================================================================
	   Real-Time Live Preview Renderer (uses exact public/css/share2socialwp.css)
	   ====================================================================== */
	const renderLivePreview = () => {
		const stage = root.querySelector('#s2swp-preview-stage');
		const container = root.querySelector('.s2swp-live-preview');
		if (!stage || !container) return;

		// Show sticky Live Preview on Networks & Styles tabs.
		const showPreview = state.tab === 'networks' || state.tab === 'styles';
		container.style.display = showPreview ? 'block' : 'none';
		if (!showPreview) return;

		container.classList.toggle('is-dark-stage', state.previewDarkStage);

		const s = state.settings;
		const nets = Array.isArray(s.networks) ? s.networks : [];
		const styleVars = [
			`--s2swp-radius:${Number(s.border_radius ?? 8)}px`,
			`--s2swp-gap:${Number(s.button_gap ?? 8)}px`,
		];
		if (s.custom_bg_color) styleVars.push(`--s2swp-global-bg:${s.custom_bg_color}`);
		if (s.custom_text_color) styleVars.push(`--s2swp-global-fg:${s.custom_text_color}`);

		const themeAttr = state.previewDarkStage ? 'dark' : s.dark_mode || 'auto';
		const classes = [
			's2swp-bar',
			`s2swp-tpl-${s.template || 'flat'}`,
			`s2swp-size-${s.size || 'md'}`,
			`s2swp-align-${s.align || 'left'}`,
			s.show_labels ? 's2swp-has-labels' : 's2swp-icons-only',
		].join(' ');

		let totalHtml = '';
		if (s.counters_enabled && s.show_total_counter) {
			const totalLabel = (s.total_counter_label || 'COMPARTIR EN').trim() || 'COMPARTIR EN';
			totalHtml = `<div class="s2swp-total"><span class="s2swp-total-num">128</span><span class="s2swp-total-label">${esc(totalLabel)}</span></div>`;
		}

		const sampleCounts = [48, 32, 27, 14, 7, 5, 3];
		let btnsHtml = '';
		nets.forEach((slug, idx) => {
			const net = boot.networks[slug];
			if (!net) return;
			const brand = (s.network_colors && s.network_colors[slug]) || net.color || '#334155';
			const labelHtml = s.show_labels ? `<span class="s2swp-btn-label">${esc(net.label)}</span>` : '';
			const cntHtml =
				s.counters_enabled && s.show_button_counters
					? `<span class="s2swp-btn-count">${sampleCounts[idx % sampleCounts.length]}</span>`
					: '';
			btnsHtml += `
				<a href="javascript:void(0)" class="s2swp-btn s2swp-net-${esc(slug)}" style="--s2swp-brand:${esc(brand)}">
					<span class="s2swp-btn-icon"><svg class="s2swp-icon" viewBox="0 0 24 24" fill="currentColor">${net.svg}</svg></span>
					${labelHtml}
					${cntHtml}
				</a>`;
		});

		if (s.more_button_enabled) {
			btnsHtml += `
				<button type="button" class="s2swp-btn s2swp-btn-more" aria-label="Más redes">
					<span class="s2swp-btn-icon"><svg class="s2swp-icon" viewBox="0 0 24 24" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg></span>
				</button>`;
		}

		stage.innerHTML = `<div class="${classes}" data-theme="${esc(themeAttr)}" style="${esc(styleVars.join(';'))}">${totalHtml}<div class="s2swp-list">${btnsHtml}</div></div>`;
	};

	/* ======================================================================
	   Helper Builders
	   ====================================================================== */
	const switchRow = (path, label, desc, checked) => `
		<div class="s2swp-field">
			<div><label>${esc(label)}</label>${desc ? `<small>${esc(desc)}</small>` : ''}</div>
			<label class="s2swp-switch">
				<input type="checkbox" data-bind="${esc(path)}" ${checked ? 'checked' : ''} />
				<span class="s2swp-switch-slider"></span>
			</label>
		</div>`;

	const renderDndList = () => {
		const s = state.settings;
		const nets = s.networks || [];
		if (!nets.length) {
			return `<p class="s2swp-card-desc">Selecciona al menos una red desde el catálogo derecho.</p>`;
		}
		return nets
			.map((slug) => {
				const net = boot.networks[slug];
				if (!net) return '';
				const color = (s.network_colors && s.network_colors[slug]) || net.color;
				return `
				<div class="s2swp-dnd-item" draggable="true" data-dnd-slug="${esc(slug)}">
					<span class="s2swp-dnd-handle" title="Arrastrar para reordenar">⋮⋮</span>
					<span class="s2swp-net-dot" style="background:${esc(color)}">
						<svg viewBox="0 0 24 24" fill="currentColor">${net.svg}</svg>
					</span>
					<span class="s2swp-dnd-name">${esc(net.label)}</span>
					<input type="color" class="s2swp-color-mini" data-net-color="${esc(slug)}" value="${esc(color)}" title="Color personalizado" />
					<button type="button" class="s2swp-dnd-remove" data-remove-net="${esc(slug)}" title="Quitar">&times;</button>
				</div>`;
			})
			.join('');
	};

	const renderNetworkPicker = () => {
		const active = new Set(state.settings.networks || []);
		const q = state.netSearch.trim().toLowerCase();
		return Object.values(boot.networks)
			.filter((n) => n.slug !== 'web_share')
			.filter((n) => !q || n.label.toLowerCase().includes(q) || n.slug.includes(q))
			.map(
				(n) => `
				<button type="button" class="s2swp-net-chip ${active.has(n.slug) ? 'is-selected' : ''}" data-toggle-net="${esc(n.slug)}">
					<span class="s2swp-net-dot" style="width:22px;height:22px;background:${esc(n.color)}">
						<svg viewBox="0 0 24 24" fill="currentColor">${n.svg}</svg>
					</span>
					<span>${esc(n.label)}</span>
				</button>`
			)
			.join('');
	};

	/* ======================================================================
	   Main App Shell Render
	   ====================================================================== */
	const renderApp = () => {
		const s = state.settings;
		const p = s.positions || {};

		root.innerHTML = `
			<header class="s2swp-header">
				<div class="s2swp-brand">
					<img src="${esc(boot.iconUrl)}" alt="Share2SocialWP" />
					<div>
						<h1>Share2SocialWP</h1>
						<div class="s2swp-brand-meta">
							<span class="s2swp-badge">v${esc(boot.version)}</span>
							<span class="s2swp-badge s2swp-badge-green">Zero-JS &amp; Cookieless</span>
							<span>por Abel Daza</span>
						</div>
					</div>
				</div>
				<div class="s2swp-header-actions">
					<span class="s2swp-unsaved ${state.dirty ? 'is-dirty' : ''}">● Cambios sin guardar</span>
					<button type="button" class="s2swp-a-btn s2swp-a-btn-primary" id="s2swp-save-btn">Guardar cambios</button>
				</div>
			</header>

			<nav class="s2swp-tabs" role="tablist">
				${TABS.map(
					(t) => `<button type="button" class="s2swp-tab-btn ${state.tab === t.id ? 'is-active' : ''}" data-tab="${t.id}">${esc(t.label)}</button>`
				).join('')}
			</nav>

			<section class="s2swp-live-preview">
				<div class="s2swp-preview-head">
					<span class="s2swp-preview-title"><span class="s2swp-live-dot"></span> Vista Previa en Vivo (Tiempo Real)</span>
					<button type="button" class="s2swp-a-btn" id="s2swp-toggle-stage" style="padding:5px 10px;font-size:12px;">
						${state.previewDarkStage ? '☀ Fondo Claro' : '🌙 Probar Modo Oscuro'}
					</button>
				</div>
				<div id="s2swp-preview-stage" class="s2swp-preview-stage"></div>
			</section>

			<!-- TAB 1: REDES Y ORDEN -->
			<section class="s2swp-panel ${state.tab === 'networks' ? 'is-active' : ''}" data-panel="networks">
				<div class="s2swp-grid">
					<div class="s2swp-card">
						<h2>Redes Activas (Arrastra para reordenar)</h2>
						<p class="s2swp-card-desc">Usa Drag &amp; Drop para definir el orden exacto o personaliza el color individual de cada red.</p>
						<div id="s2swp-dnd-list" class="s2swp-dnd-list">${renderDndList()}</div>
						<hr style="margin:18px 0;border:0;border-top:1px solid #f1f5f9;" />
						${switchRow('more_button_enabled', 'Botón "Más redes" (+)', 'Permite abrir el catálogo completo de 40+ redes.', s.more_button_enabled)}
						<div class="s2swp-field">
							<label>Modo de "Más redes"</label>
							<select class="s2swp-select" data-bind="more_button_mode" style="max-width:180px;">
								<option value="modal" ${s.more_button_mode === 'modal' ? 'selected' : ''}>Modal limpio</option>
								<option value="inline" ${s.more_button_mode === 'inline' ? 'selected' : ''}>Despliegue inline</option>
							</select>
						</div>
					</div>
					<div class="s2swp-card">
						<h2>Catálogo de Redes Sociales (40+)</h2>
						<p class="s2swp-card-desc">Haz clic en cualquier red para añadirla o quitarla de tu barra.</p>
						<input type="search" id="s2swp-net-search" class="s2swp-input" placeholder="Buscar red (ej. Bluesky, Threads, Telegram...)" value="${esc(state.netSearch)}" style="max-width:100%;margin-bottom:12px;" />
						<div id="s2swp-net-picker" class="s2swp-net-picker">${renderNetworkPicker()}</div>
					</div>
				</div>
			</section>

			<!-- TAB 2: UBICACIONES -->
			<section class="s2swp-panel ${state.tab === 'positions' ? 'is-active' : ''}" data-panel="positions">
				<div class="s2swp-grid">
					<div class="s2swp-card">
						<h2>Ubicaciones Estáticas y Contenido</h2>
						<p class="s2swp-card-desc">Botones en flujo natural (compatibles con modo Zero-JS).</p>
						${switchRow('positions.above_content', 'Arriba del contenido', 'Muestra los botones antes del primer párrafo.', p.above_content)}
						${switchRow('positions.below_content', 'Abajo del contenido', 'Muestra los botones al finalizar el artículo.', p.below_content)}
						${switchRow('positions.in_excerpt', 'Dentro de extractos', 'Barra compacta en listados y archivos.', p.in_excerpt)}
						${switchRow('positions.on_image', 'Compartir sobre imágenes (Pin It / Hover)', 'Botón flotante al pasar el cursor sobre imágenes del post.', p.on_image)}
						${switchRow('positions.woocommerce', 'WooCommerce (Ficha de producto)', 'Muestra botones en páginas de producto.', p.woocommerce)}
						<div class="s2swp-field">
							<label>Hook de WooCommerce</label>
							<select class="s2swp-select" data-bind="woocommerce_hook">
								<option value="woocommerce_after_add_to_cart_button" ${s.woocommerce_hook === 'woocommerce_after_add_to_cart_button' ? 'selected' : ''}>Debajo de "Añadir al carrito"</option>
								<option value="woocommerce_after_add_to_cart_form" ${s.woocommerce_hook === 'woocommerce_after_add_to_cart_form' ? 'selected' : ''}>Después del formulario de carrito</option>
								<option value="woocommerce_share" ${s.woocommerce_hook === 'woocommerce_share' ? 'selected' : ''}>Hook nativo woocommerce_share</option>
								<option value="woocommerce_single_product_summary" ${s.woocommerce_hook === 'woocommerce_single_product_summary' ? 'selected' : ''}>Resumen del producto</option>
							</select>
						</div>
					</div>
					<div class="s2swp-card">
						<h2>Flotantes, Móvil (Web Share API) y Especiales</h2>
						<p class="s2swp-card-desc">Maximiza la visibilidad sin perjudicar Core Web Vitals.</p>
						${switchRow('positions.floating_bar', 'Barra lateral flotante', 'Fija a la izquierda o derecha de la pantalla.', p.floating_bar)}
						<div class="s2swp-field">
							<label>Lado de la barra flotante</label>
							<select class="s2swp-select" data-bind="floating_side" style="max-width:160px;">
								<option value="left" ${s.floating_side === 'left' ? 'selected' : ''}>Izquierda</option>
								<option value="right" ${s.floating_side === 'right' ? 'selected' : ''}>Derecha</option>
							</select>
						</div>
						${switchRow('floating_hide_mobile', 'Ocultar barra lateral en móviles', 'Evita solapamiento con contenido en pantallas ≤768px.', s.floating_hide_mobile)}
						${switchRow('floating_hide_footer', 'Ocultar al llegar al footer', 'Usa IntersectionObserver sin impacto en scroll.', s.floating_hide_footer)}
						${switchRow('positions.mobile_bar', 'Barra inferior fija para Mobile', 'Exclusiva para smartphones con CTA de WhatsApp.', p.mobile_bar)}
						${switchRow('mobile_use_web_share', 'Web Share API nativa (Android/iOS)', 'Invoca navigator.share() del sistema operativo.', s.mobile_use_web_share)}
						${switchRow('mobile_whatsapp_cta', 'Botón WhatsApp destacado en móvil', 'CTA principal de alta conversión en la barra inferior.', s.mobile_whatsapp_cta)}
						${switchRow('positions.floating_fab', 'Botón flotante circular (FAB)', 'Botón desplegable en esquina inferior derecha.', p.floating_fab)}
						${switchRow('positions.fly_in', 'Fly-in al hacer scroll (45%)', 'Tarjeta discreta al avanzar en la lectura.', p.fly_in)}
						${switchRow('positions.exit_popup', 'Pop-up por Exit Intent', 'Aparece 1 vez por sesión al detectar intención de salida.', p.exit_popup)}
					</div>
				</div>
				<div class="s2swp-card">
					<h2>Tipos de Contenido (Post Types)</h2>
					<p class="s2swp-card-desc">Elige en qué tipos de publicaciones se inyectan automáticamente las ubicaciones.</p>
					<div style="display:flex;flex-wrap:wrap;gap:12px;">
						${boot.postTypes
							.map(
								(pt) => `
							<label style="display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border:1px solid #e2e8f0;border-radius:9px;font-size:13px;font-weight:600;">
								<input type="checkbox" data-post-type="${esc(pt.slug)}" ${(s.post_types || []).includes(pt.slug) ? 'checked' : ''} />
								${esc(pt.label)}
							</label>`
							)
							.join('')}
					</div>
				</div>
			</section>

			<!-- TAB 3: ESTILOS -->
			<section class="s2swp-panel ${state.tab === 'styles' ? 'is-active' : ''}" data-panel="styles">
				<div class="s2swp-card">
					<h2>Plantillas CSS Modernas (16 Diseños)</h2>
					<p class="s2swp-card-desc">Haz clic en cualquier plantilla para previsualizarla al instante arriba.</p>
					<div class="s2swp-tpl-grid">
						${boot.templates
							.map(
								(tpl) => `<button type="button" class="s2swp-tpl-card ${s.template === tpl ? 'is-active' : ''}" data-template="${esc(tpl)}">${esc(tpl)}</button>`
							)
							.join('')}
					</div>
				</div>
				<div class="s2swp-grid" style="margin-top:18px;">
					<div class="s2swp-card">
						<h2>Tamaño, Alineación y Modo Oscuro</h2>
						<div class="s2swp-field">
							<label>Tamaño de botones</label>
							<select class="s2swp-select" data-bind="size" style="max-width:180px;">
								<option value="sm" ${s.size === 'sm' ? 'selected' : ''}>Pequeño (S)</option>
								<option value="md" ${s.size === 'md' ? 'selected' : ''}>Mediano (M)</option>
								<option value="lg" ${s.size === 'lg' ? 'selected' : ''}>Grande (L)</option>
								<option value="xl" ${s.size === 'xl' ? 'selected' : ''}>Extra Grande (XL)</option>
							</select>
						</div>
						<div class="s2swp-field">
							<label>Alineación</label>
							<select class="s2swp-select" data-bind="align" style="max-width:200px;">
								<option value="left" ${s.align === 'left' ? 'selected' : ''}>Izquierda</option>
								<option value="center" ${s.align === 'center' ? 'selected' : ''}>Centro</option>
								<option value="right" ${s.align === 'right' ? 'selected' : ''}>Derecha</option>
								<option value="stretch" ${s.align === 'stretch' ? 'selected' : ''}>Ancho completo justificado</option>
							</select>
						</div>
						<div class="s2swp-field">
							<label>Modo Oscuro</label>
							<select class="s2swp-select" data-bind="dark_mode" style="max-width:200px;">
								<option value="auto" ${s.dark_mode === 'auto' ? 'selected' : ''}>Automático (prefers-color-scheme)</option>
								<option value="light" ${s.dark_mode === 'light' ? 'selected' : ''}>Siempre Claro</option>
								<option value="dark" ${s.dark_mode === 'dark' ? 'selected' : ''}>Siempre Oscuro</option>
							</select>
						</div>
						${switchRow('show_labels', 'Mostrar nombres de red', 'Desactívalo para botones solo con ícono SVG.', s.show_labels)}
					</div>
					<div class="s2swp-card">
						<h2>Colores Globales y Geometría</h2>
						<div class="s2swp-field">
							<div><label>Radio de borde (<span id="s2swp-radius-val">${Number(s.border_radius ?? 8)}</span>px)</label></div>
							<input type="range" min="0" max="32" value="${Number(s.border_radius ?? 8)}" data-bind="border_radius" />
						</div>
						<div class="s2swp-field">
							<div><label>Espaciado entre botones (<span id="s2swp-gap-val">${Number(s.button_gap ?? 8)}</span>px)</label></div>
							<input type="range" min="0" max="24" value="${Number(s.button_gap ?? 8)}" data-bind="button_gap" />
						</div>
						<div class="s2swp-field">
							<div><label>Color de fondo global (opcional)</label><small>Déjalo vacío para respetar el color oficial de cada red.</small></div>
							<div style="display:flex;gap:6px;align-items:center;">
								<input type="color" value="${esc(s.custom_bg_color || '#0f172a')}" data-color-picker="custom_bg_color" />
								<button type="button" class="s2swp-a-btn" data-clear-color="custom_bg_color" style="padding:5px 9px;font-size:11px;">Limpiar</button>
							</div>
						</div>
						<div class="s2swp-field">
							<div><label>Color de texto/ícono global (opcional)</label></div>
							<div style="display:flex;gap:6px;align-items:center;">
								<input type="color" value="${esc(s.custom_text_color || '#ffffff')}" data-color-picker="custom_text_color" />
								<button type="button" class="s2swp-a-btn" data-clear-color="custom_text_color" style="padding:5px 9px;font-size:11px;">Limpiar</button>
							</div>
						</div>
					</div>
				</div>
			</section>

			<!-- TAB 4: CONTADORES -->
			<section class="s2swp-panel ${state.tab === 'counters' ? 'is-active' : ''}" data-panel="counters">
				<div class="s2swp-grid">
					<div class="s2swp-card">
						<h2>Sistema Híbrido de Contadores</h2>
						<p class="s2swp-card-desc">Conteo First-Party local en SQL + sincronización opcional vía API/WP-Cron.</p>
						${switchRow('counters_enabled', 'Activar contadores sociales', 'Almacena clics reales en la tabla s2swp_counters.', s.counters_enabled)}
						${switchRow('show_total_counter', 'Mostrar contador total', 'Insignia de suma total junto a los botones.', s.show_total_counter)}
						<div class="s2swp-field">
							<div><label>Texto del contador total</label><small>Por defecto: COMPARTIR EN (actualiza el Live Preview).</small></div>
							<input type="text" class="s2swp-input" style="max-width:200px;" data-bind="total_counter_label" value="${esc(s.total_counter_label || 'COMPARTIR EN')}" placeholder="COMPARTIR EN" />
						</div>
						${switchRow('show_button_counters', 'Mostrar contador individual por botón', 'Número de compartidos dentro de cada red.', s.show_button_counters)}
						<div class="s2swp-field">
							<div><label>Mínimo para mostrar contador</label><small>Oculta los números hasta superar este umbral.</small></div>
							<input type="number" min="0" class="s2swp-input" style="max-width:120px;" data-bind="min_count_display" value="${Number(s.min_count_display ?? 0)}" />
						</div>
						<div class="s2swp-field">
							<div><label>Caché de sincronización API (segundos)</label></div>
							<input type="number" min="300" max="86400" class="s2swp-input" style="max-width:120px;" data-bind="counter_cache_ttl" value="${Number(s.counter_cache_ttl ?? 3600)}" />
						</div>
					</div>
					<div class="s2swp-card">
						<h2>Share Recovery y Sincronización API</h2>
						<p class="s2swp-card-desc">Recupera conteos tras migrar a HTTPS o conecta APIs externas de forma cifrada.</p>
						${switchRow('share_recovery', 'Activar Share Recovery', 'Suma los conteos históricos de URLs previas.', s.share_recovery)}
						${switchRow('recovery_http_to_https', 'Recuperar de http:// a https://', 'Combina automáticamente la versión HTTP anterior.', s.recovery_http_to_https)}
						${switchRow('api_sync_enabled', 'Sincronización automática vía WP-Cron', 'Consulta Pinterest, Reddit y Facebook Graph en segundo plano.', s.api_sync_enabled)}
						<div class="s2swp-field s2swp-field-stack">
							<label>Facebook Graph API Token (cifrado con OpenSSL AES-256)</label>
							<input type="password" class="s2swp-input" data-bind="api_fb_token" value="${esc(s.api_fb_token || '')}" placeholder="Opcional: pega tu token de Graph API" autocomplete="off" />
						</div>
					</div>
				</div>
			</section>

			<!-- TAB 5: HERRAMIENTAS / CONVERSIÓN -->
			<section class="s2swp-panel ${state.tab === 'tools' ? 'is-active' : ''}" data-panel="tools">
				<div class="s2swp-grid">
					<div class="s2swp-card">
						<h2>Highlight to Share &amp; Click to Tweet</h2>
						${switchRow('highlight_to_share', 'Highlight to Share (Citación Contextual)', 'Muestra micro-menú flotante (X, WhatsApp, Copiar) al subrayar texto.', s.highlight_to_share)}
						<div class="s2swp-field">
							<label>Estilo por defecto de Click to Tweet</label>
							<select class="s2swp-select" data-bind="click_to_tweet_style" style="max-width:180px;">
								<option value="modern" ${s.click_to_tweet_style === 'modern' ? 'selected' : ''}>Moderno</option>
								<option value="minimal" ${s.click_to_tweet_style === 'minimal' ? 'selected' : ''}>Minimalista</option>
								<option value="dark" ${s.click_to_tweet_style === 'dark' ? 'selected' : ''}>Oscuro</option>
								<option value="accent" ${s.click_to_tweet_style === 'accent' ? 'selected' : ''}>Acento Editorial</option>
							</select>
						</div>
						<hr style="margin:14px 0;border:0;border-top:1px solid #f1f5f9;" />
						<h2 style="margin-top:8px;">After Share Actions &amp; Leads</h2>
						${switchRow('after_share_enabled', 'Activar acción tras compartir', 'Muestra un panel de conversión después de compartir.', s.after_share_enabled)}
						<div class="s2swp-field">
							<label>Tipo de acción pos-compartir</label>
							<select class="s2swp-select" data-bind="after_share_type" style="max-width:180px;">
								<option value="message" ${s.after_share_type === 'message' ? 'selected' : ''}>Mensaje de agradecimiento</option>
								<option value="coupon" ${s.after_share_type === 'coupon' ? 'selected' : ''}>Cupón de descuento</option>
								<option value="subscribe" ${s.after_share_type === 'subscribe' ? 'selected' : ''}>Formulario de suscripción</option>
							</select>
						</div>
						<div class="s2swp-field s2swp-field-stack">
							<label>Título del panel pos-compartir</label>
							<input type="text" class="s2swp-input" data-bind="after_share_title" value="${esc(s.after_share_title || '')}" placeholder="¡Gracias por compartir!" />
						</div>
						<div class="s2swp-field s2swp-field-stack">
							<label>Mensaje / Descripción</label>
							<textarea rows="2" class="s2swp-textarea" data-bind="after_share_message" placeholder="Suscríbete o usa tu código de descuento...">${esc(s.after_share_message || '')}</textarea>
						</div>
						<div class="s2swp-field s2swp-field-stack">
							<label>Código de cupón (si elegiste Cupón)</label>
							<input type="text" class="s2swp-input" data-bind="after_share_coupon" value="${esc(s.after_share_coupon || '')}" placeholder="GRACIAS15" />
						</div>
						<div style="margin-top:14px;">
							<a href="${esc(boot.exportLeadsUrl)}" class="s2swp-a-btn">⬇ Exportar Leads en CSV</a>
						</div>
					</div>
					<div class="s2swp-card">
						<h2>Optimización Social (Open Graph y Acortador)</h2>
						${switchRow('og_tags_enabled', 'Generar etiquetas Open Graph &amp; Twitter Cards', 'Desactívalo si ya usas Yoast SEO, Rank Math o SEOPress.', s.og_tags_enabled)}
						<div class="s2swp-field s2swp-field-stack">
							<label>Usuario de X / Twitter (@via)</label>
							<input type="text" class="s2swp-input" data-bind="twitter_handle" value="${esc(s.twitter_handle || '')}" placeholder="tuusuario (sin @)" />
						</div>
						<div class="s2swp-field">
							<label>Acortador de enlaces</label>
							<select class="s2swp-select" data-bind="short_url_provider" style="max-width:190px;">
								<option value="none" ${s.short_url_provider === 'none' ? 'selected' : ''}>Ninguno (URL canónica)</option>
								<option value="wp_shortlink" ${s.short_url_provider === 'wp_shortlink' ? 'selected' : ''}>WordPress Shortlink (?p=ID)</option>
								<option value="bitly" ${s.short_url_provider === 'bitly' ? 'selected' : ''}>Bitly API</option>
							</select>
						</div>
						<div class="s2swp-field s2swp-field-stack">
							<label>Bitly Access Token (cifrado AES-256)</label>
							<input type="password" class="s2swp-input" data-bind="bitly_token" value="${esc(s.bitly_token || '')}" placeholder="Opcional" autocomplete="off" />
						</div>
						<div class="s2swp-field s2swp-field-stack">
							<label>Selector CSS de zona para Imprimir / Exportar PDF (opcional)</label>
							<input type="text" class="s2swp-input" data-bind="print_selector" value="${esc(s.print_selector || '')}" placeholder="Automático (.entry-content / article)" />
							<small>Imprime y exporta a PDF únicamente el artículo/contenido, omitiendo cabeceras, menús, barras laterales y footer.</small>
						</div>
						<hr style="margin:18px 0;border:0;border-top:1px solid #f1f5f9;" />
						<h2>Shortcodes disponibles</h2>
						<p class="s2swp-card-desc" style="margin-bottom:8px;">Usa estos shortcodes en cualquier entrada, página o constructor:</p>
						<code style="display:block;padding:8px 10px;border-radius:8px;margin-bottom:6px;">[share2socialwp networks="facebook,x,whatsapp" style="pill" size="md" counters="true"]</code>
						<code style="display:block;padding:8px 10px;border-radius:8px;margin-bottom:6px;">[s2swp_quote text="Cita compartible aquí" style="modern"]</code>
						<code style="display:block;padding:8px 10px;border-radius:8px;">[s2swp_followers facebook="1200" x="850" instagram="2400"]</code>
					</div>
				</div>
			</section>

			<!-- TAB 6: ANALÍTICA COOKIELESS -->
			<section class="s2swp-panel ${state.tab === 'analytics' ? 'is-active' : ''}" data-panel="analytics">
				<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
					<div>
						<h2 style="margin:0;font-size:18px;">Analítica Interna Cookieless (GDPR)</h2>
						<p class="s2swp-card-desc" style="margin:2px 0 0;">Contadores agregados sin cookies ni direcciones IP.</p>
					</div>
					<div class="s2swp-period-group">
						${[7, 30, 90]
							.map(
								(d) => `<button type="button" class="s2swp-a-btn ${state.analyticsDays === d ? 's2swp-a-btn-primary' : ''}" data-period="${d}">Últimos ${d} días</button>`
							)
							.join('')}
					</div>
				</div>
				<div id="s2swp-analytics-mount">
					<div class="s2swp-card"><p class="s2swp-card-desc">Cargando analítica...</p></div>
				</div>
			</section>

			<!-- TAB 7: AJUSTES Y ACTUALIZACIONES -->
			<section class="s2swp-panel ${state.tab === 'settings' ? 'is-active' : ''}" data-panel="settings">
				<div class="s2swp-grid">
					<div class="s2swp-card">
						<h2>Rendimiento, Privacidad y Base de Datos</h2>
						${switchRow('zero_js_mode', 'Modo Zero-JS por defecto', 'Solo carga JS en defer si hay funciones interactivas activas.', s.zero_js_mode)}
						${switchRow('analytics_enabled', 'Analítica interna cookieless', 'Registra clics agregados por fecha, post, red y dispositivo.', s.analytics_enabled)}
						<div class="s2swp-field">
							<label>Retención de analítica (días)</label>
							<input type="number" min="7" max="1825" class="s2swp-input" style="max-width:120px;" data-bind="analytics_retention" value="${Number(s.analytics_retention ?? 365)}" />
						</div>
						${switchRow('delete_data_uninstall', 'Eliminar datos al desinstalar', 'Borra tablas SQL y opciones solo si desinstalas el plugin.', s.delete_data_uninstall)}
						<div style="margin-top:14px;font-size:12px;color:#475569;">
							<strong>Tablas SQL:</strong>
							${Object.entries(boot.dbStatus || {})
								.map(([k, ok]) => `<span class="s2swp-badge ${ok ? 's2swp-badge-green' : ''}" style="margin-left:6px;">s2swp_${esc(k)}: ${ok ? 'OK' : 'Pendiente'}</span>`)
								.join('')}
						</div>
						<div style="margin-top:18px;">
							<button type="button" class="s2swp-a-btn s2swp-a-btn-danger" id="s2swp-reset-btn">Restaurar valores por defecto</button>
						</div>
					</div>
					<div class="s2swp-card">
						<h2>Actualizaciones Automáticas (GitHub)</h2>
						<p class="s2swp-card-desc">Consulta <code>info.json</code> desde GitHub con caché de 12 horas en transient.</p>
						<div class="s2swp-field s2swp-field-stack">
							<label>Usuario de GitHub (repositorio wp-plugins-updates)</label>
							<input type="text" class="s2swp-input" data-bind="updater_github_user" value="${esc(s.updater_github_user || 'AbelDM')}" />
							<small>URL: <code id="s2swp-updater-url">${esc(state.updaterInfoUrl)}</code></small>
						</div>
						<div style="margin-top:14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
							<button type="button" class="s2swp-a-btn s2swp-a-btn-primary" id="s2swp-check-updates-btn">Buscar actualizaciones</button>
							<span id="s2swp-updater-msg" style="font-size:13px;font-weight:600;">${esc(state.updaterStatus)}</span>
						</div>
						<hr style="margin:20px 0;border:0;border-top:1px solid #f1f5f9;" />
						<h2>Soporte y Autor</h2>
						<p class="s2swp-card-desc" style="margin-bottom:10px;">
							Desarrollado por <strong>Abel Daza</strong> — Share2SocialWP v${esc(boot.version)}.
						</p>
						<a href="https://wa.me/51994447715" target="_blank" rel="noopener noreferrer" class="s2swp-a-btn">
							💬 Soporte vía WhatsApp (+51 994447715)
						</a>
					</div>
				</div>
			</section>
		`;

		bindEvents();
		renderLivePreview();
		if (state.tab === 'analytics') {
			loadAnalytics(state.analyticsDays);
		}
	};

	/* ======================================================================
	   Cookieless Analytics Rendering + Native HiDPI Canvas Charts
	   ====================================================================== */
	const loadAnalytics = async (days) => {
		state.analyticsDays = days;
		const mount = root.querySelector('#s2swp-analytics-mount');
		if (!mount) return;
		mount.innerHTML = `<div class="s2swp-card"><p class="s2swp-card-desc">Cargando datos...</p></div>`;

		try {
			const res = await ajaxPost('s2swp_get_analytics', boot.nonces.analytics, { days: String(days) });
			if (!res || !res.success) {
				mount.innerHTML = `<div class="s2swp-card"><p class="s2swp-card-desc">Error al cargar analítica.</p></div>`;
				return;
			}
			state.analyticsData = res.data;
			renderAnalyticsView(res.data);
		} catch (_) {
			mount.innerHTML = `<div class="s2swp-card"><p class="s2swp-card-desc">Error de conexión.</p></div>`;
		}
	};

	const renderAnalyticsView = (d) => {
		const mount = root.querySelector('#s2swp-analytics-mount');
		if (!mount) return;

		const totalDev = (d.devices.desktop || 0) + (d.devices.mobile || 0) + (d.devices.tablet || 0);
		const pct = (v) => (totalDev > 0 ? Math.round((v / totalDev) * 100) : 0);

		mount.innerHTML = `
			<div class="s2swp-kpi-row">
				<div class="s2swp-kpi"><div class="s2swp-kpi-label">Total Shares (${d.days}d)</div><div class="s2swp-kpi-value">${d.total_clicks}</div></div>
				<div class="s2swp-kpi"><div class="s2swp-kpi-label">Shares Hoy</div><div class="s2swp-kpi-value">${d.today_clicks}</div></div>
				<div class="s2swp-kpi"><div class="s2swp-kpi-label">Contenidos Activos</div><div class="s2swp-kpi-value">${d.active_posts}</div></div>
				<div class="s2swp-kpi"><div class="s2swp-kpi-label">Leads Capturados</div><div class="s2swp-kpi-value">${d.total_leads}</div></div>
			</div>
			<div class="s2swp-grid">
				<div class="s2swp-card">
					<h2>Tendencia Diaria (${d.days} días)</h2>
					<div class="s2swp-chart-box"><canvas id="s2swp-chart-timeline"></canvas></div>
				</div>
				<div class="s2swp-card">
					<h2>Top Redes Sociales</h2>
					<div class="s2swp-chart-box"><canvas id="s2swp-chart-networks"></canvas></div>
				</div>
			</div>
			<div class="s2swp-grid" style="margin-top:18px;">
				<div class="s2swp-card">
					<h2>Top 10 Contenidos Más Compartidos</h2>
					${
						d.top_posts.length
							? `<table class="s2swp-table">
								<thead><tr><th>Contenido</th><th style="text-align:right;">Shares</th></tr></thead>
								<tbody>
									${d.top_posts
										.map(
											(p) => `<tr><td><a href="${esc(p.url)}" target="_blank" rel="noopener noreferrer">${esc(p.title)}</a></td><td style="text-align:right;font-weight:700;">${p.clicks}</td></tr>`
										)
										.join('')}
								</tbody>
							</table>`
							: `<p class="s2swp-card-desc">${esc(boot.i18n.noData)}</p>`
					}
				</div>
				<div class="s2swp-card">
					<h2>Distribución por Dispositivo</h2>
					<div class="s2swp-field"><span>🖥 Escritorio</span><strong>${d.devices.desktop} (${pct(d.devices.desktop)}%)</strong></div>
					<div class="s2swp-field"><span>📱 Móvil</span><strong>${d.devices.mobile} (${pct(d.devices.mobile)}%)</strong></div>
					<div class="s2swp-field"><span>📲 Tablet</span><strong>${d.devices.tablet} (${pct(d.devices.tablet)}%)</strong></div>
				</div>
			</div>
		`;

		drawTimelineChart(document.getElementById('s2swp-chart-timeline'), d.timeline || []);
		drawNetworksChart(document.getElementById('s2swp-chart-networks'), d.top_networks || []);
	};

	const setupCanvas = (canvas) => {
		if (!canvas) return null;
		const dpr = window.devicePixelRatio || 1;
		const rect = canvas.getBoundingClientRect();
		const w = Math.max(260, rect.width || 480);
		const h = Math.max(200, rect.height || 240);
		canvas.width = w * dpr;
		canvas.height = h * dpr;
		const ctx = canvas.getContext('2d');
		ctx.scale(dpr, dpr);
		return { ctx, w, h };
	};

	const drawTimelineChart = (canvas, points) => {
		const c = setupCanvas(canvas);
		if (!c) return;
		const { ctx, w, h } = c;
		const pad = { top: 20, right: 16, bottom: 28, left: 36 };
		const plotW = w - pad.left - pad.right;
		const plotH = h - pad.top - pad.bottom;
		const maxVal = Math.max(1, ...points.map((p) => p.clicks));

		// Grid lines.
		ctx.strokeStyle = '#e2e8f0';
		ctx.lineWidth = 1;
		ctx.fillStyle = '#64748b';
		ctx.font = '11px -apple-system, sans-serif';
		for (let i = 0; i <= 4; i++) {
			const y = pad.top + (plotH / 4) * i;
			ctx.beginPath();
			ctx.moveTo(pad.left, y);
			ctx.lineTo(w - pad.right, y);
			ctx.stroke();
			const val = Math.round(maxVal - (maxVal / 4) * i);
			ctx.fillText(String(val), 4, y + 4);
		}

		if (!points.length) return;

		const stepX = points.length > 1 ? plotW / (points.length - 1) : plotW;
		const coords = points.map((p, idx) => ({
			x: pad.left + idx * stepX,
			y: pad.top + plotH - (p.clicks / maxVal) * plotH,
			label: p.label,
		}));

		// Area fill.
		const grad = ctx.createLinearGradient(0, pad.top, 0, pad.top + plotH);
		grad.addColorStop(0, 'rgba(37, 99, 235, 0.24)');
		grad.addColorStop(1, 'rgba(37, 99, 235, 0.0)');
		ctx.beginPath();
		ctx.moveTo(coords[0].x, pad.top + plotH);
		coords.forEach((pt) => ctx.lineTo(pt.x, pt.y));
		ctx.lineTo(coords[coords.length - 1].x, pad.top + plotH);
		ctx.closePath();
		ctx.fillStyle = grad;
		ctx.fill();

		// Line stroke.
		ctx.beginPath();
		coords.forEach((pt, idx) => (idx === 0 ? ctx.moveTo(pt.x, pt.y) : ctx.lineTo(pt.x, pt.y)));
		ctx.strokeStyle = '#2563eb';
		ctx.lineWidth = 2.2;
		ctx.stroke();

		// X-axis labels (up to 6 evenly spaced).
		ctx.fillStyle = '#64748b';
		const labelStep = Math.max(1, Math.floor(coords.length / 6));
		coords.forEach((pt, idx) => {
			if (idx % labelStep === 0 || idx === coords.length - 1) {
				ctx.fillText(pt.label, Math.max(pad.left, pt.x - 14), h - 8);
			}
		});
	};

	const drawNetworksChart = (canvas, items) => {
		const c = setupCanvas(canvas);
		if (!c) return;
		const { ctx, w, h } = c;

		if (!items.length) {
			ctx.fillStyle = '#94a3b8';
			ctx.font = '13px -apple-system, sans-serif';
			ctx.fillText(boot.i18n.noData, 16, h / 2);
			return;
		}

		const top = items.slice(0, 7);
		const maxVal = Math.max(1, ...top.map((i) => i.clicks));
		const rowH = Math.min(34, (h - 16) / top.length);
		const labelW = 96;
		const barMaxW = w - labelW - 48;

		ctx.font = '12px -apple-system, sans-serif';
		top.forEach((item, idx) => {
			const y = 10 + idx * rowH;
			ctx.fillStyle = '#334155';
			ctx.fillText(item.label.slice(0, 12), 4, y + 15);

			const bw = Math.max(6, (item.clicks / maxVal) * barMaxW);
			ctx.fillStyle = item.color || '#2563eb';
			ctx.beginPath();
			ctx.roundRect ? ctx.roundRect(labelW, y + 3, bw, 18, 6) : ctx.rect(labelW, y + 3, bw, 18);
			ctx.fill();

			ctx.fillStyle = '#0f172a';
			ctx.fillText(String(item.clicks), labelW + bw + 8, y + 16);
		});
	};

	/* ======================================================================
	   Event Binding (Tabs, Inputs, Drag & Drop, Save, Reset, Updater)
	   ====================================================================== */
	const setByPath = (obj, path, value) => {
		const parts = path.split('.');
		let cur = obj;
		for (let i = 0; i < parts.length - 1; i++) {
			if (typeof cur[parts[i]] !== 'object' || cur[parts[i]] === null) cur[parts[i]] = {};
			cur = cur[parts[i]];
		}
		cur[parts[parts.length - 1]] = value;
	};

	const bindDndEvents = () => {
		const list = root.querySelector('#s2swp-dnd-list');
		if (!list) return;
		let dragSlug = null;

		list.querySelectorAll('.s2swp-dnd-item').forEach((item) => {
			item.addEventListener('dragstart', () => {
				dragSlug = item.dataset.dndSlug;
				item.classList.add('is-dragging');
			});
			item.addEventListener('dragend', () => {
				item.classList.remove('is-dragging');
				list.querySelectorAll('.is-over').forEach((el) => el.classList.remove('is-over'));
			});
			item.addEventListener('dragover', (e) => {
				e.preventDefault();
				item.classList.add('is-over');
			});
			item.addEventListener('dragleave', () => item.classList.remove('is-over'));
			item.addEventListener('drop', (e) => {
				e.preventDefault();
				item.classList.remove('is-over');
				const targetSlug = item.dataset.dndSlug;
				if (!dragSlug || dragSlug === targetSlug) return;
				const arr = [...(state.settings.networks || [])];
				const from = arr.indexOf(dragSlug);
				const to = arr.indexOf(targetSlug);
				if (from < 0 || to < 0) return;
				arr.splice(from, 1);
				arr.splice(to, 0, dragSlug);
				state.settings.networks = arr;
				list.innerHTML = renderDndList();
				bindDndEvents();
				markDirty();
			});
		});

		list.querySelectorAll('[data-remove-net]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const slug = btn.dataset.removeNet;
				state.settings.networks = (state.settings.networks || []).filter((n) => n !== slug);
				list.innerHTML = renderDndList();
				const picker = root.querySelector('#s2swp-net-picker');
				if (picker) picker.innerHTML = renderNetworkPicker();
				bindDndEvents();
				bindNetworkPicker();
				markDirty();
			});
		});

		list.querySelectorAll('[data-net-color]').forEach((input) => {
			input.addEventListener('input', () => {
				const slug = input.dataset.netColor;
				if (!state.settings.network_colors || Array.isArray(state.settings.network_colors)) {
					state.settings.network_colors = {};
				}
				state.settings.network_colors[slug] = input.value;
				const dot = input.closest('.s2swp-dnd-item')?.querySelector('.s2swp-net-dot');
				if (dot) dot.style.background = input.value;
				markDirty();
			});
		});
	};

	const bindNetworkPicker = () => {
		root.querySelectorAll('[data-toggle-net]').forEach((chip) => {
			chip.addEventListener('click', () => {
				const slug = chip.dataset.toggleNet;
				const arr = [...(state.settings.networks || [])];
				const idx = arr.indexOf(slug);
				if (idx >= 0) {
					arr.splice(idx, 1);
				} else {
					arr.push(slug);
				}
				state.settings.networks = arr;
				const list = root.querySelector('#s2swp-dnd-list');
				if (list) list.innerHTML = renderDndList();
				const picker = root.querySelector('#s2swp-net-picker');
				if (picker) picker.innerHTML = renderNetworkPicker();
				bindDndEvents();
				bindNetworkPicker();
				markDirty();
			});
		});
	};

	const bindEvents = () => {
		// Tab navigation (zero reload).
		root.querySelectorAll('[data-tab]').forEach((btn) => {
			btn.addEventListener('click', () => {
				state.tab = btn.dataset.tab;
				window.location.hash = state.tab;
				root.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('is-active', b.dataset.tab === state.tab));
				root.querySelectorAll('[data-panel]').forEach((p) => p.classList.toggle('is-active', p.dataset.panel === state.tab));
				renderLivePreview();
				if (state.tab === 'analytics') {
					loadAnalytics(state.analyticsDays);
				}
			});
		});

		// Preview light/dark stage toggle.
		root.querySelector('#s2swp-toggle-stage')?.addEventListener('click', (e) => {
			state.previewDarkStage = !state.previewDarkStage;
			e.currentTarget.textContent = state.previewDarkStage ? '☀ Fondo Claro' : '🌙 Probar Modo Oscuro';
			renderLivePreview();
		});

		// Generic bound inputs & checkboxes.
		root.querySelectorAll('[data-bind]').forEach((el) => {
			const evt = el.type === 'range' || el.type === 'text' || el.type === 'number' || el.tagName === 'TEXTAREA' ? 'input' : 'change';
			el.addEventListener(evt, () => {
				let val;
				if (el.type === 'checkbox') val = el.checked;
				else if (el.type === 'number' || el.type === 'range') val = Number(el.value);
				else val = el.value;
				setByPath(state.settings, el.dataset.bind, val);
				if (el.dataset.bind === 'border_radius') {
					const out = root.querySelector('#s2swp-radius-val');
					if (out) out.textContent = String(val);
				}
				if (el.dataset.bind === 'button_gap') {
					const out = root.querySelector('#s2swp-gap-val');
					if (out) out.textContent = String(val);
				}
				markDirty();
			});
		});

		// Color pickers & clear buttons.
		root.querySelectorAll('[data-color-picker]').forEach((picker) => {
			picker.addEventListener('input', () => {
				state.settings[picker.dataset.colorPicker] = picker.value;
				markDirty();
			});
		});
		root.querySelectorAll('[data-clear-color]').forEach((btn) => {
			btn.addEventListener('click', () => {
				state.settings[btn.dataset.clearColor] = '';
				markDirty();
			});
		});

		// Template visual cards.
		root.querySelectorAll('[data-template]').forEach((card) => {
			card.addEventListener('click', () => {
				state.settings.template = card.dataset.template;
				root.querySelectorAll('[data-template]').forEach((c) => c.classList.toggle('is-active', c === card));
				markDirty();
			});
		});

		// Post types checkboxes.
		root.querySelectorAll('[data-post-type]').forEach((cb) => {
			cb.addEventListener('change', () => {
				const selected = [];
				root.querySelectorAll('[data-post-type]:checked').forEach((c) => selected.push(c.dataset.postType));
				state.settings.post_types = selected;
				markDirty();
			});
		});

		// Network search.
		root.querySelector('#s2swp-net-search')?.addEventListener('input', (e) => {
			state.netSearch = e.target.value;
			const picker = root.querySelector('#s2swp-net-picker');
			if (picker) picker.innerHTML = renderNetworkPicker();
			bindNetworkPicker();
		});

		// Analytics period switcher (7 / 30 / 90 days).
		root.querySelectorAll('[data-period]').forEach((btn) => {
			btn.addEventListener('click', () => {
				const days = Number(btn.dataset.period);
				root.querySelectorAll('[data-period]').forEach((b) => b.classList.toggle('s2swp-a-btn-primary', b === btn));
				loadAnalytics(days);
			});
		});

		// AJAX Save button.
		root.querySelector('#s2swp-save-btn')?.addEventListener('click', async (e) => {
			const btn = e.currentTarget;
			btn.disabled = true;
			try {
				const res = await ajaxPost('s2swp_save_settings', boot.nonces.save, {
					settings: JSON.stringify(state.settings),
				});
				if (res && res.success) {
					state.settings = res.data.settings;
					state.dirty = false;
					root.querySelector('.s2swp-unsaved')?.classList.remove('is-dirty');
					if (res.data.updaterInfoUrl) {
						state.updaterInfoUrl = res.data.updaterInfoUrl;
						const urlEl = root.querySelector('#s2swp-updater-url');
						if (urlEl) urlEl.textContent = state.updaterInfoUrl;
					}
					showToast(res.data.message || boot.i18n.saved);
				} else {
					showToast((res && res.data && res.data.message) || boot.i18n.saveError);
				}
			} catch (_) {
				showToast(boot.i18n.saveError);
			} finally {
				btn.disabled = false;
			}
		});

		// AJAX Reset button.
		root.querySelector('#s2swp-reset-btn')?.addEventListener('click', async () => {
			if (!window.confirm(boot.i18n.resetConfirm)) return;
			const res = await ajaxPost('s2swp_reset_settings', boot.nonces.reset);
			if (res && res.success) {
				state.settings = res.data.settings;
				state.dirty = false;
				renderApp();
				showToast(boot.i18n.resetDone);
			}
		});

		// GitHub Updater immediate check button.
		root.querySelector('#s2swp-check-updates-btn')?.addEventListener('click', async (e) => {
			const btn = e.currentTarget;
			const msgEl = root.querySelector('#s2swp-updater-msg');
			btn.disabled = true;
			if (msgEl) msgEl.textContent = boot.i18n.checkingUpdate;
			try {
				const res = await ajaxPost('s2swp_check_updates', boot.nonces.updates);
				const message = (res && res.data && res.data.message) || 'Error';
				state.updaterStatus = message;
				if (msgEl) msgEl.textContent = message;
			} catch (_) {
				if (msgEl) msgEl.textContent = 'Error de conexión con GitHub.';
			} finally {
				btn.disabled = false;
			}
		});

		bindDndEvents();
		bindNetworkPicker();
	};

	renderApp();
})();
