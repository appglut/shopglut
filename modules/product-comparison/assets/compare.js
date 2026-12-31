/* Product Comparison: the list lives in this browser (and with the account of a signed in customer). */
(function () {
	'use strict';
	var cfg = window.shopglutCompare;
	if (!cfg) { return; }
	var KEY = 'shopglut_compare', ITEMS = 'shopglut_compare_items', OWNER = 'shopglut_compare_user';
	var bar, dialog, box, content, finder, opener, memory = [], known = {}, timer;

	function get(key, fallback) {
		try { var v = JSON.parse(window.localStorage.getItem(key)); return null === v ? fallback : v; } catch (e) { return fallback; }
	}
	function set(key, value) {
		try { window.localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* private mode */ }
	}
	function read() {
		var v = get(KEY, memory);
		return Array.isArray(v) ? v.map(Number).filter(Boolean).slice(0, cfg.max) : [];
	}
	function store(ids) {
		if (!cfg.save) { return; }
		var data = new FormData();
		data.append('nonce', cfg.nonce);
		data.append('ids', ids.join(','));
		window.fetch(cfg.save, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true });
	}
	function write(ids) {
		memory = ids;
		set(KEY, ids);
		store(ids);
		paint();
		page();
	}
	function remember(item) {
		known = get(ITEMS, known);
		known[item.id] = { name: item.name, img: item.img, cats: item.cats };
		set(ITEMS, known);
	}
	function fromButton(b) {
		return { id: Number(b.getAttribute('data-compare')), name: b.getAttribute('data-name') || '', img: b.getAttribute('data-img') || '', cats: b.getAttribute('data-cats') || '' };
	}

	/* With "same category" on, a product must share a category with those already chosen. */
	function fits(item, ids) {
		if (!cfg.sameCat || !ids.length) { return true; }
		var first = (get(ITEMS, known)[ids[0]] || {}).cats;
		if (!first || !item.cats) { return true; }
		var mine = item.cats.split(',');
		return first.split(',').some(function (c) { return mine.indexOf(c) > -1; });
	}

	function add(item) {
		var ids = read();
		if (ids.indexOf(item.id) > -1) { return true; }
		if (ids.length >= cfg.max) { say(cfg.i18n.full.replace('%d', cfg.max)); return false; }
		if (!fits(item, ids)) { say(cfg.i18n.other); return false; }
		remember(item);
		ids.push(item.id);
		write(ids);
		return true;
	}

	function el(cls, html) {
		var node = document.createElement('div');
		node.className = cls + ' ' + cls + '-' + cfg.design.replace('cmp-', '');
		node.innerHTML = html;
		node.hidden = true;
		if (cfg.style) { node.style.cssText = cfg.style; }
		if (cfg.accent) { node.style.setProperty('--acc', cfg.accent); }
		document.body.appendChild(node);
		return node;
	}

	function paint() {
		var ids = read(), items = get(ITEMS, known), thumbs = bar.querySelector('.sgcmp-thumbs');
		Array.prototype.forEach.call(document.querySelectorAll('[data-compare]'), function (b) {
			var on = ids.indexOf(Number(b.getAttribute('data-compare'))) > -1;
			b.setAttribute('aria-pressed', on);
			b.textContent = on ? cfg.i18n.added : cfg.i18n.add;
		});
		Array.prototype.forEach.call(document.querySelectorAll('[data-sgcmp-count]'), function (n) { n.textContent = ids.length; });
		thumbs.textContent = '';
		ids.forEach(function (id) {
			var item = items[id];
			if (!item || !item.img) { return; }
			var b = document.createElement('button'), img = document.createElement('img');
			b.type = 'button';
			b.setAttribute('data-drop', id);
			b.setAttribute('aria-label', cfg.i18n.remove + ' ' + item.name);
			b.title = item.name;
			img.src = item.img;
			img.alt = '';
			b.appendChild(img);
			thumbs.appendChild(b);
		});
		bar.hidden = !ids.length || !!document.querySelector('[data-sgcmp-page]');
		bar.querySelector('span[role]').textContent = cfg.i18n.count.replace('%d', ids.length);
	}

	function say(text) {
		bar.hidden = false;
		bar.querySelector('span[role]').textContent = text;
		window.setTimeout(paint, 2500);
	}

	function close() {
		dialog.hidden = true;
		document.documentElement.style.overflow = '';
		if (opener && opener.focus) { opener.focus(); }
	}

	function load(target, empty) {
		if (window.shopglutCompareDemo) { target.innerHTML = window.shopglutCompareDemo; return; }
		var ids = read();
		if (!ids.length) { target.textContent = empty; return; }
		window.fetch(cfg.url + (cfg.url.indexOf('?') > -1 ? '&' : '?') + 'ids=' + ids.join(','), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (r) {
				if (!r.success) { throw new Error(); }
				r.data.items.forEach(remember);
				target.innerHTML = r.data.html;
				paint();
			})
			.catch(function () { target.textContent = cfg.i18n.error; });
	}

	/* A comparison page without a fixed list shows the visitor's own. */
	function page() {
		var target = document.querySelector('[data-sgcmp-page]');
		if (!target) { return; }
		var results = target.querySelector('.sgcmp-results');
		if (!results) {
			target.textContent = '';
			if (cfg.search) { target.appendChild(searchBox()); }
			results = document.createElement('div');
			results.className = 'sgcmp-results';
			target.appendChild(results);
		}
		load(results, cfg.i18n.empty);
	}

	function open() {
		if (cfg.toPage && cfg.page) {
			window.location.href = cfg.page + (cfg.page.indexOf('?') > -1 ? '&' : '?') + (read().length ? 'sg_compare=' + read().join(',') : '');
			return;
		}
		dialog.hidden = false;
		document.documentElement.style.overflow = 'hidden';
		content.textContent = '…';
		box.querySelector('.sgcmp-close').focus();
		load(content, cfg.i18n.empty);
	}

	function searchBox() {
		var wrap = document.createElement('div'), input = document.createElement('input'), list = document.createElement('div');
		wrap.className = 'sgcmp-find';
		input.type = 'search';
		input.placeholder = cfg.i18n.search;
		input.setAttribute('aria-label', cfg.i18n.search);
		list.className = 'sgcmp-found';
		wrap.appendChild(input);
		wrap.appendChild(list);
		input.addEventListener('input', function () {
			window.clearTimeout(timer);
			var q = input.value.trim();
			if (q.length < 2) { list.textContent = ''; return; }
			timer = window.setTimeout(function () {
				window.fetch(cfg.search + (cfg.search.indexOf('?') > -1 ? '&' : '?') + 'q=' + encodeURIComponent(q), { credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (r) {
						if (input.value.trim() !== q) { return; }
						list.textContent = r.data.length ? '' : cfg.i18n.nothing;
						r.data.forEach(function (item) {
							var b = document.createElement('button'), img = document.createElement('img'), name = document.createElement('b');
							b.type = 'button';
							img.src = item.img;
							img.alt = '';
							name.textContent = item.name;
							b.appendChild(img);
							b.appendChild(name);
							b.addEventListener('click', function (e) {
								e.stopPropagation();
								if (add(item)) {
									input.value = '';
									list.textContent = '';
									if (!dialog.hidden) { load(content, cfg.i18n.empty); }
								}
							});
							list.appendChild(b);
						});
					});
			}, 300);
		});
		return wrap;
	}

	bar = el('sgcmp-bar', '<span class="sgcmp-thumbs"></span><span role="status"></span><button type="button" data-open></button><button type="button" data-clear></button>');
	bar.querySelector('[data-open]').textContent = cfg.i18n.open;
	bar.querySelector('[data-clear]').textContent = cfg.i18n.clear;
	dialog = el('sgcmp', '<div class="sgcmp-box" role="dialog" aria-modal="true"><button type="button" class="sgcmp-close">×</button><div></div></div>');
	box = dialog.firstChild;
	content = box.lastChild;
	if (cfg.skin) { box.className += ' ' + cfg.skin; }
	if (cfg.search) { finder = searchBox(); box.insertBefore(finder, content); }
	box.setAttribute('aria-label', cfg.i18n.open);
	box.firstChild.setAttribute('aria-label', cfg.i18n.close);

	function change(ids) {
		write(ids);
		if (!dialog.hidden) {
			if (ids.length) { load(content, cfg.i18n.empty); } else { close(); }
		}
	}

	document.addEventListener('click', function (e) {
		var t = e.target.closest('[data-compare]'), id, ids = read(), at;
		if (t) {
			e.preventDefault();
			id = Number(t.getAttribute('data-compare'));
			at = ids.indexOf(id);
			if (at > -1) { ids.splice(at, 1); write(ids); } else if (add(fromButton(t)) && cfg.autoOpen && read().length === 2) { opener = t; open(); }
		} else if (e.target.closest('.sgcmp-bar [data-open], [data-sgcmp-open]')) {
			e.preventDefault();
			opener = e.target; open();
		} else if (e.target.closest('.sgcmp-bar [data-clear]')) {
			write([]);
		} else if ((t = e.target.closest('[data-drop], .sgcmp [data-remove], [data-sgcmp-page] [data-remove]'))) {
			id = Number(t.getAttribute('data-drop') || t.getAttribute('data-remove'));
			change(ids.filter(function (x) { return x !== id; }));
		} else if ((t = e.target.closest('[data-move]'))) {
			at = ids.indexOf(Number(t.getAttribute('data-id')));
			var to = at + Number(t.getAttribute('data-move'));
			if (at > -1 && to > -1 && to < ids.length) {
				ids.splice(to, 0, ids.splice(at, 1)[0]);
				change(ids);
			}
		} else if (e.target === dialog || e.target.closest('.sgcmp-close')) {
			close();
		}
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !dialog.hidden) { close(); } });
	window.addEventListener('storage', paint);

	/* A signed in customer gets the list saved with the account; signing out leaves nothing behind. */
	var owner = get(OWNER, 0);
	if (cfg.user && owner !== cfg.user) {
		var merged = cfg.saved.slice();
		(owner ? [] : read()).forEach(function (x) { if (merged.indexOf(x) < 0) { merged.push(x); } });
		set(KEY, merged.slice(0, cfg.max));
		set(OWNER, cfg.user);
		store(merged.slice(0, cfg.max));
	} else if (!cfg.user && owner) {
		set(KEY, []);
		set(OWNER, 0);
	} else if (cfg.user && cfg.saved.join() !== read().join()) {
		/* Changed on another device. */
		set(KEY, cfg.saved);
	}
	paint();
	page();
	if (window.shopglutCompareDemo) {
		dialog.hidden = false;
		load(content, '');
	}
}());
