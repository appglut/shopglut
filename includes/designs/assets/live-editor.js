/* ShopGlut product design editor: settings on the left, a live demo of the product page on the right. */
(function ($) {
	'use strict';
	$(function () {
		var data = window.shopglutLive;
		var wrap = document.querySelector('.sg-panel-wrap');
		var app = wrap && wrap.querySelector('.agf-app');
		if (!data || !app || !window.AppGlut) { return; }
		var t = data.i18n;
		var form = app.querySelector('.agf-form');
		var store = window.localStorage;
		var SIZES = { desktop: 1366, tablet: 820, phone: 390 };

		function el(tag, attrs, text) {
			var node = document.createElement(tag);
			Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
			if (text) { node.textContent = text; }
			return node;
		}
		function recall(key, fallback) { try { return store.getItem('sg-live-' + key) || fallback; } catch (e) { return fallback; } }
		function keep(key, value) { try { store.setItem('sg-live-' + key, value); } catch (e) { /* private mode */ } }

		/* layout */
		var split = el('div', { 'class': 'sg-live' });
		var left = el('div', { 'class': 'sg-live-settings' });
		var right = el('div', { 'class': 'sg-live-preview' });
		var bar = el('div', { 'class': 'sg-live-bar' });
		var stage = el('div', { 'class': 'sg-live-stage' });
		while (wrap.firstChild) { left.appendChild(wrap.firstChild); }
		split.appendChild(left);
		split.appendChild(right);
		right.appendChild(bar);
		right.appendChild(stage);
		wrap.appendChild(split);
		document.body.classList.add('sg-live-on');

		accordion();

		/* one header row: the panel of a section opens under its title, so there is no side menu */
		function accordion() {
			var nav = app.querySelector('.agf-nav');
			if (!nav) { return; }
			function parent(link) { return link.parentNode.classList.contains('agf-has-children') && !link.closest('.agf-nav-sub'); }
			function linkOf(id) { return nav.querySelector('.agf-nav-link[data-nav-id="' + id + '"]'); }
			Array.prototype.forEach.call(app.querySelectorAll('.agf-panel'), function (section) {
				var link = linkOf(section.getAttribute('data-section'));
				if (link && !parent(link)) { link.parentNode.appendChild(section); }
			});
			function mark() {
				Array.prototype.forEach.call(nav.querySelectorAll('.agf-nav-link'), function (link) {
					var section = link.parentNode.querySelector(':scope > .agf-panel');
					var open = parent(link) ? link.parentNode.classList.contains('agf-open') : !!section && !section.hidden;
					link.setAttribute('aria-expanded', open ? 'true' : 'false');
				});
			}
			/* before the panel's own handler: a group only opens its list, and an open section closes again */
			nav.addEventListener('click', function (e) {
				var link = e.target.closest('.agf-nav-link');
				if (!link) { return; }
				var section = link.parentNode.querySelector(':scope > .agf-panel');
				if (parent(link)) {
					e.preventDefault();
					e.stopPropagation();
					link.parentNode.classList.toggle('agf-open');
				} else if (section && !section.hidden && !app.classList.contains('agf-searching')) {
					e.preventDefault();
					e.stopPropagation();
					section.hidden = true;
					link.classList.remove('agf-active');
				} else {
					window.setTimeout(function () {
						var top = link.getBoundingClientRect().top - left.getBoundingClientRect().top;
						var head = app.querySelector('.agf-header');
						left.scrollTop += top - (head ? head.offsetHeight : 0) - 4;
					}, 0);
				}
				window.setTimeout(mark, 0);
			}, true);
			window.setTimeout(mark, 0);
		}

		/* the page below the one header row fills the window */
		function measure() { split.style.setProperty('--sg-live-top', Math.round(split.getBoundingClientRect().top + window.scrollY) + 'px'); }
		var root = document.getElementById('shopglut-root');
		if (root && window.ResizeObserver) { new window.ResizeObserver(measure).observe(root); }
		measure();

		var toggle = el('button', { type: 'button', 'class': 'sg-live-btn sg-live-toggle', 'aria-pressed': 'false' });
		var pick = el('select', { 'class': 'sg-live-product', 'aria-label': t.product });
		data.products.forEach(function (p) { pick.appendChild(el('option', { value: p.url }, p.name)); });
		var sizes = el('div', { 'class': 'sg-live-sizes', role: 'group' });
		Object.keys(SIZES).forEach(function (key) { sizes.appendChild(el('button', { type: 'button', 'class': 'sg-live-btn', 'data-size': key }, t[key])); });
		var reload = el('button', { type: 'button', 'class': 'sg-live-btn' }, t.reload);
		var status = el('span', { 'class': 'sg-live-status', role: 'status' });
		var save = el('button', { type: 'button', 'class': 'sg-live-btn sg-live-save' }, t.save);
		[toggle, pick, sizes, reload, status, save].forEach(function (n) { bar.appendChild(n); });

		if (!data.products.length) {
			stage.appendChild(el('p', { 'class': 'sg-live-empty' }, t.empty));
			return;
		}
		var screen = el('div', { 'class': 'sg-live-screen' });
		var frame = el('iframe', { title: t.title });
		screen.appendChild(frame);
		stage.appendChild(screen);

		/* the device width is real; it is scaled down when the column is narrower */
		var size = SIZES[recall('size', 'desktop')] ? recall('size', 'desktop') : 'desktop';
		function fit() {
			var room = stage.clientWidth - 24;
			var tall = stage.clientHeight - 24;
			if (room < 50) { return; }
			var width = SIZES[size];
			if (size === 'desktop') { width = Math.max(width, room); }
			var scale = Math.min(1, room / width);
			frame.style.width = width + 'px';
			frame.style.height = Math.round(tall / scale) + 'px';
			frame.style.transform = 'scale(' + scale + ')';
			screen.style.width = Math.round(width * scale) + 'px';
			screen.style.height = tall + 'px';
			Array.prototype.forEach.call(sizes.children, function (b) { b.classList.toggle('on', b.getAttribute('data-size') === size); });
		}
		sizes.addEventListener('click', function (e) {
			var b = e.target.closest('[data-size]');
			if (!b) { return; }
			size = b.getAttribute('data-size');
			keep('size', size);
			fit();
		});
		if (window.ResizeObserver) { new window.ResizeObserver(fit).observe(stage); } else { window.addEventListener('resize', fit); }

		/* hide / show the settings */
		function panel(hidden) {
			split.classList.toggle('is-wide', hidden);
			toggle.textContent = (hidden ? '» ' + t.show : '« ' + t.hide);
			toggle.setAttribute('aria-pressed', hidden ? 'true' : 'false');
			keep('hidden', hidden ? '1' : '0');
			fit();
		}
		toggle.addEventListener('click', function () { panel(!split.classList.contains('is-wide')); });
		panel(recall('hidden', '0') === '1');

		/* loading, keeping the place on the page */
		var scroll = 0;
		var opened = -1; /* where the demo itself went; a page still there follows its part when that moves */
		function load(url) {
			screen.classList.add('is-loading');
			try { scroll = url ? 0 : frame.contentWindow.scrollY; } catch (e) { scroll = 0; }
			if (Math.abs(scroll - opened) < 2) { scroll = 0; }
			/* before the demo page has opened there is nothing to reload yet */
			if (!url) { try { if (frame.contentWindow.location.href === 'about:blank') { url = pick.value; } } catch (e) { url = pick.value; } }
			if (url) { frame.src = url; return; }
			/* the browser would go back to the old place after ours was set */
			try { frame.contentWindow.history.scrollRestoration = 'manual'; frame.contentWindow.location.reload(); } catch (e) { frame.src = pick.value; }
		}
		frame.addEventListener('load', function () {
			screen.classList.remove('is-loading');
			try {
				var part = !scroll && data.focus && frame.contentDocument.querySelector(data.focus);
				if (part) { scroll = Math.max(0, part.getBoundingClientRect().top + frame.contentWindow.scrollY - 140); }
				frame.contentWindow.scrollTo({ top: scroll, behavior: 'instant' });
				opened = part ? frame.contentWindow.scrollY : -1;
			} catch (e) { /* not our page */ }
		});

		/* follow the settings: every change is sent as a draft, then the demo reloads */
		var saved = JSON.stringify(window.AppGlut.serialize($(form)));
		var shown = saved;
		var pending = saved;
		var busy = false;
		function say(text) { status.textContent = text; }
		function send(values) {
			busy = true;
			say(t.updating);
			return $.post(data.ajax, { action: 'shopglut_live_draft', unique: app.getAttribute('data-unique'), nonce: app.getAttribute('data-nonce'), data: values })
				.done(function (res) {
					if (!res || !res.success) { say(t.error); return; }
					shown = values;
					load();
					say(values === saved ? t.current : t.unsaved);
				})
				.fail(function () { say(t.error); })
				.always(function () { busy = false; });
		}
		/* Fields change in many ways (pickers, sortables, repeaters), so the form itself is compared. */
		window.setInterval(function () {
			var now = JSON.stringify(window.AppGlut.serialize($(form)));
			var settled = now === pending;
			pending = now;
			if (settled && now !== shown && !busy) { send(now); }
		}, 600);

		/* the first load starts from what the form shows, never from an old draft */
		busy = true;
		$.post(data.ajax, { action: 'shopglut_live_draft', unique: app.getAttribute('data-unique'), nonce: app.getAttribute('data-nonce'), data: saved })
			.always(function () { busy = false; load(pick.value); say(t.current); });

		pick.addEventListener('change', function () { load(pick.value); });
		reload.addEventListener('click', function () { load(); });
		save.addEventListener('click', function () {
			var button = app.querySelector('.agf-save');
			if (button) { button.click(); }
		});
		$(document).ajaxSuccess(function (e, xhr, settings) {
			if (typeof settings.data === 'string' && settings.data.indexOf('action=appglut_save') !== -1 && xhr.responseJSON && xhr.responseJSON.success) {
				saved = JSON.stringify(window.AppGlut.serialize($(form)));
				say(t.current);
			}
		});
	});
}(window.jQuery));
