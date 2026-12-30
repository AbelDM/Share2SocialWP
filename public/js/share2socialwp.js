/**
 * Share2SocialWP — Lightweight Deferred Frontend Script (Vanilla ES6, Zero jQuery)
 * Loaded ONLY when interactive features are enabled (Zero-JS by default).
 * Cookieless: never writes cookies or collects PII.
 */
(() => {
	'use strict';

	const cfg = window.s2swpConfig || {};

	/**
	 * Detect coarse device category without cookies or fingerprinting.
	 * @returns {'mobile'|'tablet'|'desktop'}
	 */
	const getDevice = () => {
		const w = window.innerWidth || 1280;
		if (w <= 768) return 'mobile';
		if (w <= 1024) return 'tablet';
		return 'desktop';
	};

	/**
	 * Display a lightweight non-blocking toast notification.
	 * @param {string} message
	 */
	const showToast = (message) => {
		let toast = document.querySelector('.s2swp-toast');
		if (!toast) {
			toast = document.createElement('div');
			toast.className = 's2swp-toast';
			toast.setAttribute('role', 'status');
			toast.setAttribute('aria-live', 'polite');
			document.body.appendChild(toast);
		}
		toast.textContent = message;
		toast.classList.add('s2swp-toast-show');
		clearTimeout(toast._s2swpTimer);
		toast._s2swpTimer = setTimeout(() => {
			toast.classList.remove('s2swp-toast-show');
		}, 2600);
	};

	/**
	 * Copy text to clipboard with hardened fallback (works on HTTP, iOS & desktop).
	 * @param {string} text
	 * @returns {Promise<boolean>}
	 */
	const copyText = async (text) => {
		if (navigator.clipboard && window.isSecureContext) {
			try {
				await navigator.clipboard.writeText(text);
				return true;
			} catch (_) {
				// Fallback below.
			}
		}
		const area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.cssText = 'position:fixed;top:0;left:-9999px;width:2em;height:2em;opacity:0;';
		document.body.appendChild(area);
		area.focus();
		area.select();
		try {
			area.setSelectionRange(0, text.length);
		} catch (_) {}
		let ok = false;
		try {
			ok = document.execCommand('copy');
		} catch (_) {
			ok = false;
		}
		document.body.removeChild(area);
		return ok;
	};

	/**
	 * Send cookieless share tracking event and live-update DOM counters.
	 * @param {{postId: string, url: string, network: string, position: string}} payload
	 */
	const trackShare = (payload) => {
		if (!cfg.ajaxUrl || !cfg.nonce || (!cfg.trackAnalytics && !cfg.countersEnabled)) {
			return;
		}

		const body = new URLSearchParams();
		body.append('action', 's2swp_track_share');
		body.append('nonce', cfg.nonce);
		body.append('post_id', payload.postId || '0');
		body.append('url', payload.url || window.location.href);
		body.append('network', payload.network);
		body.append('position', payload.position || 'inline');
		body.append('device', getDevice());

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
			keepalive: true,
		})
			.then((r) => r.json())
			.then((res) => {
				if (!res || !res.success || !res.data) return;
				const { network, formatted_net, formatted_tot } = res.data;

				document
					.querySelectorAll(`[data-post-id="${payload.postId}"] [data-s2swp-count="${network}"]`)
					.forEach((el) => {
						el.textContent = formatted_net;
					});

				document
					.querySelectorAll(`[data-s2swp-total="${payload.postId}"]`)
					.forEach((el) => {
						el.textContent = formatted_tot;
					});

				// Dispatch custom event for Phase 4 After-Share Actions module.
				window.dispatchEvent(
					new CustomEvent('s2swp:shared', {
						detail: { ...payload, counts: res.data },
					})
				);
			})
			.catch(() => {});
	};

	/**
	 * Open centered desktop share popup window.
	 * @param {string} url
	 */
	const openSharePopup = (url) => {
		const w = 620;
		const h = 520;
		const left = Math.max(0, Math.round((window.screen.width - w) / 2));
		const top = Math.max(0, Math.round((window.screen.height - h) / 2));
		const win = window.open(
			url,
			's2swp_share',
			`width=${w},height=${h},left=${left},top=${top},noopener,noreferrer`
		);
		return Boolean(win);
	};

	/**
	 * Escape HTML text safely for isolated print/PDF document.
	 * @param {string} str
	 * @returns {string}
	 */
	const escHtml = (str) =>
		String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');

	/**
	 * Print or Export to PDF ONLY the article/content zone (never full site chrome).
	 * Uses synchronous @media print DOM isolation to preserve browser user-gesture,
	 * avoid CSP/iframe blocks, and render crisp vector PDFs on desktop & mobile.
	 * @param {'print'|'pdf'} mode
	 * @param {HTMLElement|null} triggerBar
	 */
	const printArticleZone = (mode, triggerBar) => {
		const customSel = (cfg.printSelector || '').trim();
		const candidates = [
			...(customSel ? [customSel] : []),
			'article .entry-content',
			'.entry-content',
			'.post-content',
			'.single-content',
			'.elementor-widget-theme-post-content',
			'.wp-block-post-content',
			'main article',
			'article',
			'main',
		];

		let sourceNode = null;
		for (const sel of candidates) {
			try {
				const found = document.querySelector(sel);
				if (found && found.innerText.trim().length > 20) {
					sourceNode = found;
					break;
				}
			} catch (_) {}
		}

		if (!sourceNode && triggerBar && triggerBar.parentElement) {
			sourceNode = triggerBar.parentElement;
		}
		if (!sourceNode) {
			window.print();
			return;
		}

		const titleEl = document.querySelector('h1.entry-title, article h1, main h1, h1');
		const articleTitle =
			(triggerBar && triggerBar.dataset.title) ||
			(titleEl && titleEl.textContent.trim()) ||
			document.title;
		const articleUrl = (triggerBar && triggerBar.dataset.url) || window.location.href;

		// Clone and strip share bars, widgets, navs, comments, forms, and scripts.
		const clone = sourceNode.cloneNode(true);
		const stripSelectors = [
			'.s2swp-bar',
			'.s2swp-floating-sidebar',
			'.s2swp-mobile-bar',
			'.s2swp-fab',
			'.s2swp-flyin',
			'.s2swp-modal',
			'.s2swp-highlight-bar',
			'.s2swp-subscribe-box',
			'.s2swp-img-overlay',
			'.s2swp-quote-footer',
			'script',
			'noscript',
			'style',
			'nav',
			'aside',
			'footer',
			'#comments',
			'.comments-area',
			'.sharedaddy',
			'.jp-relatedposts',
		];
		clone.querySelectorAll(stripSelectors.join(',')).forEach((el) => el.remove());

		const prevRoot = document.getElementById('s2swp-print-root');
		if (prevRoot) prevRoot.remove();

		// Ensure @media print isolation rules exist even if CSS cache is stale.
		if (!document.getElementById('s2swp-print-inline-css')) {
			const styleEl = document.createElement('style');
			styleEl.id = 's2swp-print-inline-css';
			styleEl.textContent =
				'.s2swp-print-root{display:none}' +
				'@media print{@page{margin:16mm 14mm}body.s2swp-printing-mode>*:not(#s2swp-print-root){display:none!important}' +
				'body.s2swp-printing-mode>#s2swp-print-root{display:block!important;color:#0f172a!important;background:#fff!important;line-height:1.65;font-size:11.5pt}' +
				'#s2swp-print-root img,#s2swp-print-root figure{max-width:100%!important;height:auto!important;page-break-inside:avoid}' +
				'#s2swp-print-root .s2swp-print-title{font-size:20pt;margin:0 0 12pt;padding-bottom:8pt;border-bottom:1px solid #cbd5e1}' +
				'#s2swp-print-root .s2swp-print-footer{margin-top:20pt;padding-top:8pt;border-top:1px solid #cbd5e1;font-size:9pt;color:#475569}}';
			document.head.appendChild(styleEl);
		}

		const printRoot = document.createElement('div');
		printRoot.id = 's2swp-print-root';
		printRoot.className = 's2swp-print-root';

		const hasTitleInside = Boolean(clone.querySelector('h1'));
		const titleMarkup = hasTitleInside ? '' : `<h1 class="s2swp-print-title">${escHtml(articleTitle)}</h1>`;
		const siteName = cfg.siteName || window.location.hostname;
		const sourceLabel = cfg.i18n?.sourceLabel || 'Fuente:';

		printRoot.innerHTML =
			`${titleMarkup}<div class="s2swp-print-body">${clone.innerHTML}</div>` +
			`<div class="s2swp-print-footer"><strong>${escHtml(siteName)}</strong> — ${escHtml(sourceLabel)} ${escHtml(articleUrl)}</div>`;

		const originalDocTitle = document.title;
		if (mode === 'pdf') {
			document.title = articleTitle;
			showToast(cfg.i18n?.pdfHint || 'Selecciona "Guardar como PDF" en la ventana de impresión');
		}

		document.body.appendChild(printRoot);
		document.body.classList.add('s2swp-printing-mode');

		let cleaned = false;
		const cleanup = () => {
			if (cleaned) return;
			cleaned = true;
			document.body.classList.remove('s2swp-printing-mode');
			if (printRoot.parentNode) printRoot.parentNode.removeChild(printRoot);
			document.title = originalDocTitle;
		};

		window.addEventListener('afterprint', cleanup, { once: true });

		// Trigger synchronously inside user click gesture so browsers never block it.
		window.print();

		// Long safety fallback cleanup if afterprint never fires on a mobile browser.
		setTimeout(cleanup, 60000);
	};

	/**
	 * Resolve network slug from data attribute or CSS class fallback.
	 * @param {Element} btn
	 * @returns {string}
	 */
	const resolveNetworkSlug = (btn) => {
		if (btn.dataset && btn.dataset.s2swpNetwork) return btn.dataset.s2swpNetwork;
		const match = (btn.className || '').match(/\bs2swp-net-([a-z0-9_-]+)/i);
		return match ? match[1].toLowerCase() : '';
	};

	/**
	 * Delegated click handler in CAPTURE phase so theme/builder stopPropagation()
	 * or smooth-scroll listeners can never hijack Share2SocialWP actions.
	 */
	document.addEventListener('click', async (event) => {
		const target = event.target instanceof Element ? event.target : event.target && event.target.parentElement;
		if (!target) return;

		// 1. Close modal triggers.
		const closeBtn = target.closest('[data-s2swp-close]');
		if (closeBtn) {
			const modal = closeBtn.closest('.s2swp-modal');
			if (modal) modal.hidden = true;
			return;
		}

		// 2. Dismiss Fly-in.
		const dismissFlyin = target.closest('[data-s2swp-dismiss="flyin"]');
		if (dismissFlyin) {
			const flyin = dismissFlyin.closest('.s2swp-flyin');
			if (flyin) {
				flyin.hidden = true;
				flyin.dataset.dismissed = '1';
			}
			return;
		}

		// 3. FAB toggle.
		const fabTrigger = target.closest('.s2swp-fab-trigger');
		if (fabTrigger) {
			const fab = fabTrigger.closest('.s2swp-fab');
			const panel = fab && fab.querySelector('.s2swp-fab-panel');
			if (panel) {
				const open = panel.hidden;
				panel.hidden = !open;
				fabTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
			}
			return;
		}

		// 4. More Networks trigger (modal or inline).
		const moreBtn = target.closest('[data-s2swp-more]');
		if (moreBtn) {
			event.preventDefault();
			const mode = moreBtn.dataset.s2swpMore;
			if (mode === 'inline') {
				const inlineWrap = moreBtn.nextElementSibling;
				if (inlineWrap && inlineWrap.classList.contains('s2swp-inline-more')) {
					const open = inlineWrap.hidden;
					inlineWrap.hidden = !open;
					moreBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
				}
			} else {
				const modal = document.getElementById('s2swp-more-modal');
				if (modal) modal.hidden = false;
			}
			return;
		}

		// 5. Mobile Native Web Share API (navigator.share).
		const webShareBtn = target.closest('[data-s2swp-webshare]');
		if (webShareBtn) {
			event.preventDefault();
			const bar = webShareBtn.closest('[data-position]');
			const shareUrl = webShareBtn.dataset.url || window.location.href;
			const shareTitle = webShareBtn.dataset.title || document.title;

			if (navigator.share) {
				try {
					await navigator.share({ title: shareTitle, text: shareTitle, url: shareUrl });
					trackShare({
						postId: bar ? bar.dataset.postId : '0',
						url: shareUrl,
						network: 'web_share',
						position: 'mobile_bar',
					});
					return;
				} catch (_) {
					return;
				}
			}

			// Graceful fallback if browser lacks Web Share API.
			const modal = document.getElementById('s2swp-more-modal');
			if (modal) {
				modal.hidden = false;
			} else {
				const copied = await copyText(shareUrl);
				if (copied) showToast(cfg.i18n?.copied || 'Enlace copiado');
			}
			return;
		}

		// 6. Standard & Action Share Buttons.
		const btn = target.closest('[data-s2swp-network], .s2swp-net-copy, .s2swp-net-print, .s2swp-net-pdf');
		if (!btn) return;

		const network = resolveNetworkSlug(btn);
		if (!network) return;
		const bar = btn.closest('[data-position], .s2swp-bar');
		const postId = (bar && bar.dataset.postId) || '0';
		const url = (btn.dataset && btn.dataset.s2swpUrl) || (bar && bar.dataset.url) || window.location.href;
		const position = (bar && bar.dataset.position) || 'inline';

		if (network === 'copy') {
			event.preventDefault();
			event.stopPropagation();
			const copyTarget = url || btn.getAttribute('href') || window.location.href;
			const ok = await copyText(copyTarget);
			showToast(ok ? (cfg.i18n?.copied || 'Enlace copiado al portapapeles') : (cfg.i18n?.copyError || 'No se pudo copiar'));
			trackShare({ postId, url: copyTarget, network, position });
			return;
		}

		if (network === 'print' || network === 'pdf') {
			event.preventDefault();
			event.stopPropagation();
			trackShare({ postId, url, network, position });
			printArticleZone(network, bar);
			return;
		}

		trackShare({ postId, url, network, position });

		// Progressive enhancement: centered popup on desktop for HTTP/HTTPS share URLs.
		const href = btn.getAttribute('href') || '';
		if (getDevice() === 'desktop' && /^https?:\/\//i.test(href) && btn.dataset.s2swpAction !== '1') {
			if (openSharePopup(href)) {
				event.preventDefault();
			}
		}
	}, true);

	// Close modals on Escape key.
	document.addEventListener('keydown', (event) => {
		if (event.key !== 'Escape') return;
		document.querySelectorAll('.s2swp-modal:not([hidden])').forEach((modal) => {
			modal.hidden = true;
		});
	});

	// Floating Sidebar: hide cleanly when footer enters viewport.
	const sidebar = document.querySelector('.s2swp-floating-sidebar[data-hide-footer="1"]');
	const footer = document.querySelector('footer, #colophon, .site-footer');
	if (sidebar && footer && 'IntersectionObserver' in window) {
		const observer = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					sidebar.classList.toggle('s2swp-is-hidden', entry.isIntersecting);
				});
			},
			{ threshold: 0.05 }
		);
		observer.observe(footer);
	}

	// Scroll-triggered Fly-In (shows once reader scrolls past 45% of page).
	const flyin = document.querySelector('.s2swp-flyin');
	if (flyin) {
		let shown = false;
		window.addEventListener(
			'scroll',
			() => {
				if (shown || flyin.dataset.dismissed === '1') return;
				const docH = document.documentElement.scrollHeight - window.innerHeight;
				if (docH > 200 && window.scrollY / docH >= 0.45) {
					flyin.hidden = false;
					shown = true;
				}
			},
			{ passive: true }
		);
	}

	// Exit-Intent Popup (once per tab session via sessionStorage — zero cookies).
	const exitPopup = document.getElementById('s2swp-exit-popup');
	if (exitPopup) {
		const key = 's2swp_exit_shown';
		const triggerExit = () => {
			try {
				if (sessionStorage.getItem(key)) return;
				sessionStorage.setItem(key, '1');
			} catch (_) {}
			exitPopup.hidden = false;
		};

		document.addEventListener('mouseleave', (event) => {
			if (event.clientY <= 4) {
				triggerExit();
			}
		});
	}

	/* ======================================================================
	   Phase 4: Highlight to Share (Contextual Text Citation)
	   ====================================================================== */
	const hlBar = document.getElementById('s2swp-highlight-bar');
	if (hlBar) {
		let selectedText = '';

		const hideHl = () => {
			hlBar.hidden = true;
			selectedText = '';
		};

		document.addEventListener('mouseup', (event) => {
			if (event.target.closest('#s2swp-highlight-bar')) return;
			const sel = window.getSelection();
			if (!sel || sel.isCollapsed) {
				hideHl();
				return;
			}
			const text = sel.toString().trim();
			if (text.length < 12 || text.length > 420) {
				hideHl();
				return;
			}
			const anchorNode = sel.anchorNode && sel.anchorNode.nodeType === 3 ? sel.anchorNode.parentElement : sel.anchorNode;
			if (anchorNode && !anchorNode.closest('article, .entry-content, .post-content, main')) {
				hideHl();
				return;
			}
			const range = sel.getRangeAt(0);
			const rect = range.getBoundingClientRect();
			if (!rect.width && !rect.height) {
				hideHl();
				return;
			}
			selectedText = text;
			hlBar.style.left = `${rect.left + rect.width / 2 + window.scrollX}px`;
			hlBar.style.top = `${Math.max(10, rect.top + window.scrollY - 10)}px`;
			hlBar.hidden = false;
		});

		document.addEventListener('mousedown', (event) => {
			if (!event.target.closest('#s2swp-highlight-bar')) {
				hideHl();
			}
		});

		hlBar.addEventListener('click', async (event) => {
			const btn = event.target.closest('[data-s2swp-hl]');
			if (!btn || !selectedText) return;
			const net = btn.dataset.s2swpHl;
			const url = hlBar.dataset.url || window.location.href;
			const via = hlBar.dataset.via ? `&via=${encodeURIComponent(hlBar.dataset.via)}` : '';
			const quote = `"${selectedText}"`;

			if (net === 'copy') {
				const ok = await copyText(`${quote} — ${url}`);
				showToast(ok ? (cfg.i18n?.quoteCopied || 'Cita copiada al portapapeles') : (cfg.i18n?.copyError || 'No se pudo copiar'));
			} else if (net === 'x') {
				const shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(quote)}&url=${encodeURIComponent(url)}${via}`;
				openSharePopup(shareUrl);
			} else if (net === 'whatsapp') {
				const shareUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(`${quote} ${url}`)}`;
				window.open(shareUrl, '_blank', 'noopener,noreferrer');
			}

			trackShare({
				postId: hlBar.dataset.postId || '0',
				url,
				network: net,
				position: 'highlight_to_share',
			});
			hideHl();
		});
	}

	/* ======================================================================
	   Phase 4: Share on Image (Pin It / Guardar & Compartir on Hover)
	   ====================================================================== */
	if (cfg.onImageEnabled) {
		const contentRoot = document.querySelector('.entry-content, .post-content, article');
		if (contentRoot) {
			contentRoot.querySelectorAll('img').forEach((img) => {
				if (img.closest('.s2swp-img-wrap, .s2swp-bar')) return;
				const src = img.currentSrc || img.src;
				if (!src) return;
				const applyWrap = () => {
					if (img.clientWidth < 220 || img.clientHeight < 160) return;
					const wrap = document.createElement('span');
					wrap.className = 's2swp-img-wrap';
					img.parentNode.insertBefore(wrap, img);
					wrap.appendChild(img);

					const pageUrl = encodeURIComponent(window.location.href);
					const imgUrl = encodeURIComponent(src);
					const desc = encodeURIComponent(img.alt || document.title);

					const overlay = document.createElement('span');
					overlay.className = 's2swp-img-overlay';
					overlay.innerHTML =
						`<a class="s2swp-img-pin" href="https://pinterest.com/pin/create/button/?url=${pageUrl}&media=${imgUrl}&description=${desc}" target="_blank" rel="noopener noreferrer nofollow" data-s2swp-network="pinterest">Pin It</a>` +
						`<a class="s2swp-img-share" href="https://www.facebook.com/sharer/sharer.php?u=${pageUrl}" target="_blank" rel="noopener noreferrer nofollow" data-s2swp-network="facebook">Compartir</a>`;
					wrap.appendChild(overlay);
				};
				if (img.complete) applyWrap();
				else img.addEventListener('load', applyWrap, { once: true });
			});
		}
	}

	/* ======================================================================
	   Phase 4: After Share Actions Modal, Coupon Copy & Lead Capture Form
	   ====================================================================== */
	const afterModal = document.getElementById('s2swp-after-share-modal');
	if (afterModal) {
		window.addEventListener('s2swp:shared', () => {
			setTimeout(() => {
				afterModal.hidden = false;
			}, 900);
		});
	}

	document.addEventListener('click', async (event) => {
		const copyCouponBtn = event.target.closest('[data-s2swp-copy-text]');
		if (!copyCouponBtn) return;
		const ok = await copyText(copyCouponBtn.dataset.s2swpCopyText || '');
		showToast(ok ? (cfg.i18n?.couponCopied || 'Cupón copiado') : (cfg.i18n?.copyError || 'No se pudo copiar'));
	});

	document.addEventListener('submit', async (event) => {
		const form = event.target.closest('.s2swp-lead-form');
		if (!form || !cfg.ajaxUrl || !cfg.nonce) return;
		event.preventDefault();

		const submitBtn = form.querySelector('.s2swp-lead-submit');
		const statusEl = form.querySelector('.s2swp-lead-status');
		const email = form.querySelector('input[name="email"]')?.value || '';
		const name = form.querySelector('input[name="name"]')?.value || '';

		if (submitBtn) submitBtn.disabled = true;
		if (statusEl) statusEl.textContent = cfg.i18n?.sending || 'Enviando...';

		try {
			const body = new URLSearchParams();
			body.append('action', 's2swp_subscribe');
			body.append('nonce', cfg.nonce);
			body.append('email', email);
			body.append('name', name);
			body.append('post_id', form.dataset.postId || '0');
			body.append('context', form.dataset.context || 'after_share');

			const res = await fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			});
			const json = await res.json();
			if (statusEl) {
				statusEl.textContent = (json && json.data && json.data.message) || 'Error';
			}
			if (json && json.success) {
				form.reset();
			}
		} catch (_) {
			if (statusEl) statusEl.textContent = 'Error de conexión.';
		} finally {
			if (submitBtn) submitBtn.disabled = false;
		}
	});
})();
