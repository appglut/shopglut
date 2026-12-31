/* Quick View dialog. */
(function ($) {
	'use strict';
	var cfg = window.shopglutQuickView;
	if (!cfg) { return; }
	var dialog, box, content, opener, request = 0, current = 0, pushed = false;

	/* The product's card, when the popup is to open inside the page under its row. */
	function card() {
		return cfg.inline && opener ? opener.closest('li.product, article.product, li.wc-block-product') : null;
	}
	/* The last card on the same line as this one. */
	function rowEnd(item) {
		var end = item, next = item.nextElementSibling;
		while (next && Math.abs(next.offsetTop - item.offsetTop) < 5) { end = next; next = next.nextElementSibling; }
		return end;
	}
	function place() {
		var item = card();
		if (!cfg.inline) { return; }
		if (!dialog.hidden) { return; }
		if (item) {
			var tag = item.tagName.toLowerCase();
			if (dialog.tagName.toLowerCase() !== tag) {
				var swap = document.createElement(tag);
				swap.className = dialog.className;
				swap.setAttribute('style', dialog.getAttribute('style') || '');
				swap.hidden = true;
				swap.appendChild(box);
				listen(swap);
				dialog.remove();
				dialog = swap;
			}
			dialog.classList.add('sgqv-inline');
			rowEnd(item).after(dialog);
		} else {
			dialog.classList.remove('sgqv-inline');
			document.body.appendChild(dialog);
		}
	}

	function build() {
		dialog = document.createElement('div');
		dialog.className = 'sgqv sgqv-' + cfg.design.replace('qv-', '');
		dialog.hidden = true;
		dialog.innerHTML = '<div class="sgqv-box" role="dialog" aria-modal="true" aria-labelledby="sgqv-title"><button type="button" class="sgqv-close">×</button><div class="sgqv-content" style="display:contents"></div></div>';
		if (cfg.accent) { dialog.style.setProperty('--acc', cfg.accent); }
		if (cfg.on) { dialog.style.setProperty('--on', cfg.on); }
		if (cfg.effect) { dialog.className += ' sgqv-fx-' + cfg.effect; }
		box = dialog.firstChild;
		content = box.lastChild;
		box.firstChild.setAttribute('aria-label', cfg.close);
		document.body.appendChild(dialog);
		listen(dialog);
		document.addEventListener('keydown', function (e) {
			if (dialog.hidden) { return; }
			if (e.key === 'Escape') { close(); return; }
			if (cfg.arrows && (e.key === 'ArrowLeft' || e.key === 'ArrowRight') && !/INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) { step(e.key === 'ArrowLeft' ? -1 : 1); return; }
			if (e.key !== 'Tab' || dialog.classList.contains('sgqv-inline')) { return; }
			var items = Array.prototype.filter.call(box.querySelectorAll('a[href],button,input,select,textarea'), function (el) { return !el.disabled && el.offsetParent !== null; });
			if (!items.length) { return; }
			var first = items[0], last = items[items.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); } else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		});
	}

	function listen(node) {
		node.addEventListener('click', function (e) {
			if ((e.target === node && cfg.outside) || e.target.closest('.sgqv-close')) { close(); return; }
			var arrow = e.target.closest('[data-qv-step]');
			if (arrow) { step(+arrow.getAttribute('data-qv-step')); return; }
			var thumb = e.target.closest('[data-qv-thumb]');
			if (thumb) { setPhoto(thumb.getAttribute('data-qv-thumb')); }
		});
	}

	function setPhoto(src) {
		var img = box.querySelector('.sgqv-photo img');
		if (img && src) { img.removeAttribute('srcset'); img.src = src; }
	}

	function close(fromHistory) {
		if (!dialog || dialog.hidden) { return; }
		if (pushed) {
			pushed = false;
			if (fromHistory !== true) { window.history.back(); }
		}
		dialog.hidden = true;
		content.innerHTML = '';
		request++;
		document.documentElement.style.overflow = '';
		current = 0;
		if (opener) { opener.focus(); }
		$(document.body).trigger('shopglut_quick_view_closed');
	}

	/* the products that have a button on this page, in page order */
	function ids() {
		return Array.from(new Set(Array.from(document.querySelectorAll('[data-quick-view]'), function (x) { return +x.getAttribute('data-quick-view'); })));
	}
	function step(by) {
		var list = ids(), at = list.indexOf(current);
		if (list.length > 1 && at > -1) { open(list[(at + by + list.length) % list.length]); }
	}
	function arrows() {
		if (!cfg.arrows || ids().length < 2 || ids().indexOf(current) < 0) { return; }
		[[-1, '\u2039', cfg.prev], [1, '\u203a', cfg.next]].forEach(function (a) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'sgqv-arrow sgqv-arrow' + (a[0] < 0 ? '-prev' : '-next');
			b.setAttribute('data-qv-step', a[0]);
			b.setAttribute('aria-label', a[2]);
			b.textContent = a[1];
			content.appendChild(b);
		});
	}

	function open(id) {
		if (!dialog) { build(); }
		var mine = ++request;
		current = +id;
		content.innerHTML = '<div class="sgqv-loading" role="status"></div>';
		content.firstChild.textContent = cfg.loading || '…';
		place();
		dialog.hidden = false;
		var inline = dialog.classList.contains('sgqv-inline');
		document.documentElement.style.overflow = inline ? '' : 'hidden';
		if (cfg.history) {
			var address = new URL(window.location.href);
			address.searchParams.set('quick-view', current);
			window.history[pushed ? 'replaceState' : 'pushState']({ sgqv: current }, '', address);
			pushed = true;
		}
		/* the demo beside the Customize screen must not take the focus from the settings */
		if (!cfg.demo) { box.firstChild.focus({ preventScroll: true }); }
		if (inline) { dialog.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
		$.getJSON(cfg.url, { product_id: id }).done(function (r) {
			if (mine !== request) { return; }
			if (!r || !r.success) { fail(); return; }
			content.innerHTML = r.data.html;
			arrows();
			zoom();
			if (dialog.classList.contains('sgqv-inline')) { dialog.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
			$(document.body).trigger('shopglut_quick_view_open', [content, current]);
			var $form = $(content).find('form.variations_form');
			if ($form.length && $.fn.wc_variation_form) {
				$form.wc_variation_form();
				var original = $(content).find('.sgqv-photo img').attr('src');
				$form.on('found_variation', function (e, v) { if (v.image && v.image.src) { setPhoto(v.image.src); } }).on('reset_data', function () { setPhoto(original); });
				$form.trigger('check_variations');
				$(document.body).trigger('shopglut_quick_view_loaded', [$form]);
			}
		}).fail(function () { if (mine === request) { fail(); } });
	}

	function zoom() {
		var photo = cfg.zoom && content.querySelector('.sgqv-photo');
		if (!photo) { return; }
		photo.classList.add('sgqv-zoom');
		photo.addEventListener('mousemove', function (e) {
			var r = photo.getBoundingClientRect(), img = photo.querySelector('img');
			if (img) { img.style.transformOrigin = (e.clientX - r.left) / r.width * 100 + '% ' + (e.clientY - r.top) / r.height * 100 + '%'; }
		});
	}

	/* The browser's Back button closes the popup. */
	window.addEventListener('popstate', function () {
		if (pushed && dialog && !dialog.hidden) { close(true); }
	});

	function fail() {
		var p = document.createElement('p');
		p.className = 'sgqv-loading';
		p.textContent = cfg.error;
		content.innerHTML = '';
		content.appendChild(p);
	}

	/* add to cart without leaving the page (simple and variable products; others submit as usual) */
	$(document).on('submit', '.sgqv form.cart', function (e) {
		var $form = $(this);
		if ($form.hasClass('grouped_form') || !$form.closest('.sgqv').length) { return; }
		var id = $form.find('[name=add-to-cart]').val() || $form.find('button[name=add-to-cart]').val();
		var files = $form.find('input[type=file]').filter(function () { return this.value; }).length;
		if (!id || files) { return; }
		e.preventDefault();
		/* every field of the form, without "add-to-cart", which would add a second time */
		var data = $form.serializeArray().filter(function (f) { return f.name !== 'add-to-cart' && f.name !== 'product_id'; });
		data.push({ name: 'sg_product', value: id });
		var $button = $form.find('.single_add_to_cart_button').prop('disabled', true);
		function note(text) {
			$form.find('.sgqv-note').remove();
			$('<p class="sgqv-note" role="status">').text(text).appendTo($form);
		}
		if (cfg.demo) { note(cfg.added); $button.prop('disabled', false); return; }
		$.post(cfg.add, data).done(function (r) {
			if (!r || r.error) { note((r && r.message) || cfg.error); return; }
			$(document.body).trigger('added_to_cart', [r.fragments, r.cart_hash, $button]);
			if (cfg.after === 'close') { close(); return; }
			if (cfg.after === 'cart' || cfg.after === 'checkout') { window.location.href = cfg[cfg.after]; return; }
			note(cfg.added);
		}).fail(function () { note(cfg.error); }).always(function () { $button.prop('disabled', false); });
	});

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-quick-view]');
		if (!b || (!cfg.mobile && window.innerWidth <= 700)) { return; }
		e.preventDefault();
		e.stopPropagation();
		/* a second product while one is open inside the page moves it there */
		if (cfg.inline && dialog && !dialog.hidden) { close(); pushed = false; }
		opener = b;
		open(b.getAttribute('data-quick-view'));
	});

	/* For themes and other scripts. */
	window.shopglutQuickViewOpen = function (id) { opener = null; open(id); };
	window.shopglutQuickViewClose = function () { close(); };
}(window.jQuery));
