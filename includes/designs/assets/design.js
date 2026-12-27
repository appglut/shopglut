/* ShopGlut page designs: gallery, tabs, countdown, drawers, checkout wizard, load more. No dependencies. */
(function () {
	'use strict';
	function all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function one(sel, root) { return (root || document).querySelector(sel); }

	function start(page) {
		if (page.sgdReady) { return; }
		page.sgdReady = true;
		/* gallery thumbnails */
		var stage = one('[data-stage] img', page);
		var stageLink = one('[data-stage] a', page);
		function show(src, full) {
			if (!stage || !src) { return; }
			stage.removeAttribute('srcset');
			stage.src = src;
			if (stageLink && full) { stageLink.href = full; }
		}
		page.addEventListener('click', function (event) {
			var t = event.target.closest('[data-thumb],[data-tab],[data-drawer],[data-mobile-filters],[data-sticky-buy],.woocommerce-review-link');
			if (!t || !page.contains(t)) { return; }
			if (t.hasAttribute('data-thumb')) {
				all('[data-thumb]', page).forEach(function (b) { b.classList.toggle('on', b === t); });
				show(t.getAttribute('data-thumb'), t.getAttribute('data-full'));
			} else if (t.hasAttribute('data-tab')) {
				var box = t.closest('[data-tabs]');
				all(':scope>.th>[data-tab]', box).forEach(function (b) { b.classList.toggle('on', b === t); b.setAttribute('aria-selected', b === t); });
				all(':scope>.tb>[data-pane]', box).forEach(function (p) { p.classList.toggle('on', p.getAttribute('data-pane') === t.getAttribute('data-tab')); });
			} else if (t.hasAttribute('data-drawer')) {
				var drawer = one('.drawer', page);
				if (drawer) { drawer.hidden = !drawer.hidden; t.setAttribute('aria-expanded', !drawer.hidden); }
			} else if (t.hasAttribute('data-mobile-filters')) {
				var side = one('.sfilters', page);
				if (side) { t.setAttribute('aria-expanded', side.classList.toggle('is-open')); }
			} else if (t.hasAttribute('data-sticky-buy')) {
				var button = one('.single_add_to_cart_button', page);
				if (!button) { return; }
				if (button.classList.contains('disabled') || button.disabled) { button.scrollIntoView({ behavior: 'smooth', block: 'center' }); } else { button.click(); }
			} else {
				var head = one('[data-key="reviews"]', page);
				var pane = one('#tab-reviews', page);
				if (head) { head.click(); }
				if (pane) { event.preventDefault(); if (pane.tagName === 'DETAILS') { pane.open = true; } pane.scrollIntoView({ behavior: 'smooth' }); }
			}
		});

		/* an address of a tab (#tab-…) or of something inside one (#comment-12, #reviews) opens that tab, like WooCommerce's own tabs */
		function openHash() {
			var id = window.location.hash.slice(1);
			var target = id ? document.getElementById(id) : null;
			var pane = target && target.closest('[id^="tab-"]');
			if (!pane || !page.contains(pane)) { return; }
			if (pane.tagName === 'DETAILS') {
				pane.open = true;
			} else if (pane.hasAttribute('data-pane')) {
				var head = one(':scope>.th>[data-tab="' + pane.getAttribute('data-pane') + '"]', pane.closest('[data-tabs]'));
				if (head) { head.click(); }
			}
			(target === pane ? pane.closest('[data-tabs]') || pane : target).scrollIntoView({ block: 'start' });
		}
		openHash();
		window.addEventListener('hashchange', openHash);

		/* the chosen variation's photo */
		if (window.jQuery && stage) {
			var original = { src: stage.getAttribute('src'), srcset: stage.getAttribute('srcset'), full: stageLink && stageLink.href };
			window.jQuery(page).on('found_variation', 'form.variations_form', function (e, v) {
				if (v && v.image && v.image.src) { show(v.image.src, v.image.full_src); }
			}).on('reset_data', 'form.variations_form', function () {
				show(original.src, original.full);
				if (original.srcset) { stage.setAttribute('srcset', original.srcset); }
			});
		}

		/* sale countdown, from the sale's real end date */
		all('.countdown[data-end]', page).forEach(function (box) {
			var end = parseInt(box.getAttribute('data-end'), 10);
			function tick() {
				var s = Math.max(0, Math.floor(end - Date.now() / 1000));
				var v = { days: Math.floor(s / 86400), hrs: Math.floor(s % 86400 / 3600), min: Math.floor(s % 3600 / 60), sec: s % 60 };
				all('[data-cd]', box).forEach(function (el) { el.textContent = ('0' + v[el.getAttribute('data-cd')]).slice(-2); });
				if (!s) { box.hidden = true; clearInterval(timer); }
			}
			var timer = setInterval(tick, 1000);
			tick();
		});

		/* sticky buy bar once the main button is out of view */
		var bar = one('.sgd-sticky', page);
		var main = one('.single_add_to_cart_button', page);
		if (bar && main) {
			/* measured on scroll: an observer says nothing when a jump passes the button in one go */
			var place = function () { bar.hidden = main.getBoundingClientRect().bottom > 0; };
			window.addEventListener('scroll', place, { passive: true });
			window.addEventListener('resize', place);
			place();
		}

		/* load more products */
		var pager = one('[data-more]', page);
		if (pager && window.fetch && window.DOMParser) { loadMore(page, pager); }

		/* sign in / register as tabs */
		if (page.classList.contains('sgd-auth-centre-tabs')) { authTabs(page); }

		/* checkout in steps */
		if (page.classList.contains('sgd-layout-wizard') && one('form.checkout', page)) { wizard(page); }
	}

	function loadMore(page, pager) {
		var button = one('[data-load]', pager);
		var busy = false;
		function nextUrl() { var a = one('.woocommerce-pagination a.next', pager); return a ? a.href : ''; }
		function selector() { return one('.sgd-listing tbody', page) || one('.sgd-listing>div', page); }
		if (!nextUrl()) { return; }
		pager.classList.add('is-ajax');
		button.hidden = false;
		function load() {
			var url = nextUrl();
			if (busy || !url) { return; }
			busy = true;
			button.disabled = true;
			fetch(url, { credentials: 'same-origin' }).then(function (r) {
				if (!r.ok) { throw new Error(r.status); }
				return r.text();
			}).then(function (html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var from = doc.querySelector('.sg-design .sgd-listing tbody') || doc.querySelector('.sg-design .sgd-listing>div');
				var to = selector();
				if (from && to) { Array.prototype.slice.call(from.children).forEach(function (el) { to.appendChild(document.importNode(el, true)); }); }
				var links = doc.querySelector('.sg-design .woocommerce-pagination');
				var mine = one('.woocommerce-pagination', pager);
				if (links && mine) { mine.innerHTML = links.innerHTML; }
				busy = false;
				button.disabled = false;
				if (!nextUrl()) { button.hidden = true; }
			}).catch(function () { window.location.href = url; });
		}
		button.addEventListener('click', load);
		if (pager.getAttribute('data-more') === 'infinite' && 'IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) { if (entries[0].isIntersecting) { load(); } }, { rootMargin: '300px' }).observe(button);
		}
	}

	function authTabs(page) {
		var cols = all('.sgd-auth .u-columns>div', page);
		if (cols.length < 2) { return; }
		var nav = document.createElement('div');
		nav.className = 'sgd-authtabs';
		cols.forEach(function (col, i) {
			var title = one('h2', col);
			var b = document.createElement('button');
			b.type = 'button';
			b.textContent = title ? title.textContent : String(i + 1);
			if (title) { title.hidden = true; }
			b.addEventListener('click', function () { pick(i); });
			nav.appendChild(b);
		});
		var holder = cols[0].parentNode;
		holder.parentNode.insertBefore(nav, holder);
		function pick(i) {
			cols.forEach(function (c, k) { c.classList.toggle('sgd-tab-off', k !== i); });
			all('button', nav).forEach(function (b, k) { b.classList.toggle('on', k === i); });
		}
		pick(window.location.hash === '#register' ? 1 : 0);
	}

	/* Steps only hide and show: the form, its validation and WooCommerce's scripts are unchanged. */
	function wizard(page) {
		var form = one('form.checkout', page);
		var steps = [
			{ name: 'billing', els: all('#customer_details>.col-1', form) },
			{ name: 'extra', els: all('#customer_details>.col-2', form) },
			{ name: 'review', els: all('#order_review_heading,#order_review', form) }
		].filter(function (s) { return s.els.length && s.els.some(function (el) { return el.textContent.trim() || el.querySelector('input,select,textarea'); }); });
		if (steps.length < 2) { return; }
		var labels = { billing: '1', extra: '2', review: String(steps.length) };
		steps.forEach(function (s) { var h = s.els[0].querySelector('h3') || s.els[0]; labels[s.name] = h.textContent.trim().split('\n')[0].slice(0, 40); });
		var tabs = document.createElement('ol');
		tabs.className = 'sgd-wizard-tabs';
		steps.forEach(function (s) { var li = document.createElement('li'); li.textContent = labels[s.name]; tabs.appendChild(li); });
		form.parentNode.insertBefore(tabs, form);
		var nav = document.createElement('div');
		nav.className = 'sgd-wizard-nav';
		var words = (window.shopglutDesign || {});
		nav.innerHTML = '<button type="button" class="btn ghost" data-back></button><button type="button" class="btn" data-next></button>';
		nav.firstChild.textContent = words.back || '← Back';
		nav.lastChild.textContent = words.next || 'Continue →';
		form.parentNode.appendChild(nav);
		var at = 0;
		function pick(i) {
			at = Math.max(0, Math.min(steps.length - 1, i));
			steps.forEach(function (s, k) { s.els.forEach(function (el) { el.classList.toggle('sgd-wizard-off', k !== at); }); });
			var details = one('#customer_details', form);
			if (details) { details.classList.toggle('sgd-wizard-off', steps[at].name === 'review'); }
			all('li', tabs).forEach(function (li, k) { li.classList.toggle('on', k === at); });
			nav.firstChild.hidden = at === 0;
			nav.lastChild.hidden = at === steps.length - 1;
		}
		function valid() {
			return steps[at].els.every(function (el) {
				return all('.validate-required', el).every(function (row) {
					if (row.offsetParent === null) { return true; }
					var field = row.querySelector('input,select,textarea');
					var ok = !field || (field.type === 'checkbox' ? field.checked : field.value.trim() !== '');
					row.classList.toggle('woocommerce-invalid', !ok);
					if (!ok) { field.focus(); }
					return ok;
				});
			});
		}
		nav.lastChild.addEventListener('click', function () { if (valid()) { pick(at + 1); tabs.scrollIntoView({ block: 'nearest' }); } });
		nav.firstChild.addEventListener('click', function () { pick(at - 1); });
		pick(0);
	}

	function startAll() { all('.sg-design').forEach(start); }
	startAll();
	/* the Shop Filters module replaces the page's list, and the design with it */
	document.addEventListener('shopglut:filtered', startAll);

	/* WooCommerce redraws only the items and totals after a change; the blocks around them follow the cart too. */
	if (window.jQuery && document.querySelector('.sg-design .sgd-cart')) {
		var asked = 0;
		window.jQuery(document.body).on('updated_wc_div wc_cart_emptied', function () {
			var mine = ++asked;
			/* without this WooCommerce forgets the removed product, and Undo has nothing to put back */
			var url = new URL(window.location.href);
			url.searchParams.set('removed_item', '1');
			fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
				if (mine !== asked) { return; }
				var fresh = new DOMParser().parseFromString(html, 'text/html');
				var page = document.querySelector('.sg-design:has(.sgd-cart)'), from = fresh.querySelector('.sg-design:has(.sgd-cart)');
				if (!page || !from) { return; }
				['.sgd-before', '.sgd-saved', '.sgd-cross'].forEach(function (name) {
					var old = page.querySelector(name), now = from.querySelector(name);
					if (old && now) {
						if (old.innerHTML !== now.innerHTML) { old.replaceWith(now); }
					} else if (old) {
						old.remove();
					} else if (now) {
						if (name === '.sgd-before') { page.querySelector('.sgd-cart').prepend(now); } else { (page.querySelector('.sgd-saved') || page.querySelector('.sgd-cart')).after(now); }
					}
				});
			}).catch(function () {});
		});
	}
}());
