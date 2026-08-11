/* The WordPress screen around the builder: one frame, and its address kept in this page's address. */
(function () {
	const frame = document.getElementById('ncanvas-frame');
	// The media window shows its search without a visible label (media.css).
	wp.media.view.Search.prototype.attributes.placeholder = wp.media.view.l10n.searchLabel;
	const open = (hash) => { frame.contentWindow.location.hash = hash || '#/web'; };

	// The appearance: the system's, until someone chooses.
	const dark = window.matchMedia('(prefers-color-scheme: dark)');
	const chosen = () => { try { return localStorage.getItem('ncanvas-theme'); } catch { return null; } };
	const paint = (theme) => {
		for (const page of [document, frame.contentDocument]) { page?.documentElement?.setAttribute('data-ncanvas-theme', theme); }
	};
	const follow = () => paint(chosen() ?? (dark.matches ? 'dark' : 'light'));
	dark.addEventListener('change', follow);
	window.addEventListener('storage', follow);
	follow();

	window.ncanvasFrame = {
		toggleTheme() {
			const theme = document.documentElement.dataset.ncanvasTheme === 'dark' ? 'light' : 'dark';
			try { localStorage.setItem('ncanvas-theme', theme); } catch { /* The choice lasts for this page. */ }
			paint(theme);
		},
		route(hash) {
			history.replaceState(history.state, '', hash);
			mark(hash);
		},
		// Builders and studios take the whole window, as the WordPress editor does.
		focus(on) { document.body.classList.toggle('ncanvas-focus', on); },
	};

	/** Marks the menu entry the open screen belongs to: the longest address it starts with. */
	function mark(hash) {
		const path = hash.replace(/^#/, '').split('?')[0];
		const links = [...document.querySelectorAll('#toplevel_page_ncanvas .wp-submenu a')];
		const route = (link) => link.hash.slice(1) || '/web/site';
		const best = links.filter((link) => path === route(link) || path.startsWith(route(link) + '/'))
			.sort((a, b) => route(b).length - route(a).length)[0];
		links.forEach((link) => {
			link.classList.toggle('current', link === best);
			link.parentElement.classList.toggle('current', link === best);
			if (link === best) { link.setAttribute('aria-current', 'page'); } else { link.removeAttribute('aria-current'); }
		});
	}

	document.getElementById('toplevel_page_ncanvas')?.addEventListener('click', (event) => {
		const link = event.target.closest('a');
		if (!link || event.ctrlKey || event.metaKey || event.shiftKey) { return; }
		event.preventDefault();
		open(link.hash || '#/web');
	});
	window.addEventListener('hashchange', () => open(location.hash));
	frame.src = frame.dataset.src + (location.hash || '#/web');
})();
