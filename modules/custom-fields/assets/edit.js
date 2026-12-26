/* Custom Fields: filling in the fields on product, post, category and account screens. */
(function ($) {
	'use strict';
	var S = window.sgFields || {}, n = Date.now();

	function all(el, q) { return Array.prototype.slice.call(el.querySelectorAll(q)); }

	/** The value of a field from its inputs, as a list of texts. */
	function read(field) {
		var out = [];
		all(field, 'input,select,textarea').forEach(function (i) {
			if (!i.name || i.closest('.sgcf-field') !== field) { return; }
			if ((i.type === 'checkbox' || i.type === 'radio') && !i.checked) { return; }
			if (i.tagName === 'SELECT' && i.multiple) { all(i, 'option:checked').forEach(function (o) { out.push(o.value); }); return; }
			if (i.type === 'hidden' && !i.closest('.sgcf-media,.sgcf-pick li')) { return; }
			out.push(i.classList.contains('sgcf-editor') && window.tinymce && window.tinymce.get(i.id) ? window.tinymce.get(i.id).getContent() : i.value);
		});
		return out.filter(function (v) { return v !== ''; });
	}
	/** The field a condition names: beside this one, else further out. */
	function find(field, id) {
		var box = field.parentElement;
		while (box) {
			var hit = all(box, '.sgcf-field').filter(function (f) { return f.dataset.id === id && f !== field; })[0];
			if (hit) { return hit; }
			if (box.classList.contains('sgcf-form')) { return null; }
			box = box.parentElement;
		}
		return null;
	}
	function holds(field) {
		return JSON.parse(field.dataset.cond).some(function (rules) {
			return rules.every(function (r) {
				var other = find(field, r.field), list = other && !other.closest('.sgcf-off') ? read(other) : [], first = list[0] || '';
				if (other && other.dataset.type === 'switch' && !list.length) { list = ['0']; first = ''; }
				switch (r.op) {
					case '!=': return list.indexOf(r.value) < 0;
					case 'contains': return r.value !== '' && list.join('\n').toLowerCase().indexOf(r.value.toLowerCase()) >= 0;
					case '>': return first !== '' && parseFloat(first) > parseFloat(r.value);
					case '<': return first !== '' && parseFloat(first) < parseFloat(r.value);
					case 'empty': return !list.length || (list.length === 1 && list[0] === '0');
					case 'filled': return !!list.length && !(list.length === 1 && list[0] === '0');
				}
				return list.indexOf(r.value) >= 0 || ((r.value === '' || r.value === '0') && first === '');
			});
		});
	}
	/** Product type, categories and other choices on the screen; null when a rule cannot be seen there. */
	function have(param) {
		var type;
		if (param === 'product_type') {
			type = document.getElementById('product-type');
			return type ? [type.value].concat((document.getElementById('_virtual') || {}).checked ? ['virtual'] : [], (document.getElementById('_downloadable') || {}).checked ? ['downloadable'] : []) : null;
		}
		if (param.indexOf('tax:') === 0) {
			var box = document.getElementById(param.slice(4) + 'checklist');
			return box ? all(box, 'input:checked').map(function (i) { return i.value; }) : null;
		}
		if (param === 'template') { type = document.getElementById('page_template'); return type ? [type.value] : null; }
		return null;
	}
	function belongs(form) {
		var rules = JSON.parse(form.dataset.rules || '[[]]');
		return !rules.length || rules.some(function (list) {
			return list.every(function (r) {
				var now = have(r.param), hit;
				if (now === null) { return r.now; }
				hit = now.some(function (v) { return r.value.indexOf(String(v)) >= 0; });
				return r.op === 'not' ? !hit : hit;
			});
		});
	}

	/** Show and hide groups and fields. Hidden inputs are switched off, so they are not sent and keep their value. */
	function refresh() {
		all(document, '.sgcf-form').forEach(function (form) {
			var on = belongs(form), box = form.closest('.postbox') || form.closest('tr.form-field') || form.closest('div.form-field') || form;
			form.classList.toggle('sgcf-off', !on);
			box.classList.toggle('sgcf-away', !on);
			for (var pass = 0; pass < 3; pass++) {
				all(form, '.sgcf-field[data-cond]').forEach(function (f) { f.classList.toggle('sgcf-off', !holds(f)); });
			}
			all(form, 'input,select,textarea').forEach(function (i) {
				var off = !!i.closest('.sgcf-off');
				if (off && !i.disabled) { i.disabled = true; i.dataset.sgcfOff = '1'; }
				if (!off && i.dataset.sgcfOff) { i.disabled = false; delete i.dataset.sgcfOff; }
			});
		});
		lock();
	}

	/** Text editors, once they can be seen. */
	function editors() {
		if (!window.wp || !wp.editor || !wp.editor.initialize) { return; }
		all(document, 'textarea.sgcf-editor').forEach(function (t) {
			if (t.dataset.ready || !t.offsetParent) { return; }
			t.dataset.ready = '1';
			wp.editor.initialize(t.id, { tinymce: { wpautop: true, toolbar1: 'formatselect,bold,italic,bullist,numlist,link,blockquote,undo,redo', setup: function (ed) { ed.on('change', function () { ed.save(); refresh(); }); } }, quicktags: true, mediaButtons: false });
		});
	}

	/** What is wrong with a field, or ''. */
	function problem(field) {
		if (field.closest('.sgcf-off') || field.closest('template')) { return ''; }
		var bad = all(field, 'input,select,textarea').filter(function (i) { return i.closest('.sgcf-field') === field && !i.disabled && i.type !== 'hidden' && i.willValidate && !i.checkValidity(); })[0];
		if (bad) { return bad.validationMessage || S.invalid; }
		if (field.dataset.required && ['group', 'repeater', 'flexible'].indexOf(field.dataset.type) < 0 && !read(field).length) { return S.required; }
		if (field.dataset.required && ['repeater', 'flexible'].indexOf(field.dataset.type) >= 0 && !field.querySelector('.sgcf-row')) { return S.required; }
		return '';
	}
	function tell(field, text) {
		var p = all(field, '.sgcf-error').filter(function (e) { return e.parentElement === field; })[0];
		if (p) { p.textContent = text; p.hidden = !text; }
		field.classList.toggle('sgcf-bad', !!text);
	}
	function validate(root) {
		var first = null;
		all(root, '.sgcf-field').forEach(function (f) { var text = problem(f); tell(f, text); if (text && !first) { first = f; } });
		if (first) {
			var panel = first.closest('[role=tabpanel]'), acc = first.closest('details'), box = first.closest('.postbox'), focus;
			if (panel && panel.hidden) { panel.parentElement.querySelectorAll('[role=tab]')[Array.prototype.indexOf.call(panel.parentElement.querySelectorAll(':scope > [role=tabpanel]'), panel)].click(); }
			if (acc) { acc.open = true; }
			if (box) { box.classList.remove('closed'); }
			first.scrollIntoView({ block: 'center' });
			focus = first.querySelector('input:not([type=hidden]),select,textarea,button');
			if (focus) { focus.focus({ preventScroll: true }); }
		}
		return !first;
	}
	/** The block editor has no submit to stop: publishing waits until the fields are right. */
	function lock() {
		var editor = document.body.classList.contains('block-editor-page') && window.wp && wp.data && wp.data.dispatch('core/editor');
		if (!editor || !editor.lockPostSaving) { return; }
		var bad = all(document, '.sgcf-form .sgcf-field').some(function (f) { return problem(f); });
		if (bad) { editor.lockPostSaving('sgcf'); } else { editor.unlockPostSaving('sgcf'); }
	}

	/* Rows ---------------------------------------------------------------- */

	function limits(rows) {
		var count = rows.querySelector(':scope > .sgcf-row-list').children.length, max = +rows.dataset.max, min = +rows.dataset.min;
		all(rows, ':scope > .sgcf-add-line > .sgcf-add').forEach(function (b) { b.disabled = max > 0 && count >= max; });
		all(rows, ':scope > .sgcf-row-list > .sgcf-row > .sgcf-row-tools > .sgcf-del').forEach(function (b) { b.disabled = min > 0 && count <= min; });
	}
	function sleep(row) { all(row, 'textarea.sgcf-editor').forEach(function (t) { if (t.dataset.ready) { wp.editor.remove(t.id); delete t.dataset.ready; } }); }

	/* Pictures and files --------------------------------------------------- */

	function media(box) {
		var kind = box.dataset.kind, many = kind === 'gallery', input = box.querySelector('input[type=hidden]'), list = box.querySelector('ul');
		var frame = wp.media({ multiple: many ? 'add' : false, library: kind === 'file' ? {} : { type: 'image' } });
		frame.on('select', function () {
			var ids = many ? input.value.split(',').filter(Boolean) : [], max = +box.dataset.max;
			if (!many) { list.replaceChildren(); }
			frame.state().get('selection').each(function (a) {
				a = a.toJSON();
				if (ids.indexOf(String(a.id)) >= 0 || (max && ids.length >= max)) { return; }
				ids.push(String(a.id));
				var li = document.createElement('li'), pic;
				li.dataset.id = a.id;
				if (a.type === 'image' && kind !== 'file') { pic = document.createElement('img'); pic.src = ((a.sizes || {}).thumbnail || a).url; pic.alt = a.alt || a.title; } else { pic = document.createElement('span'); pic.textContent = a.filename; }
				li.append(pic, x());
				list.append(li);
			});
			input.value = ids.join(',');
			$(input).trigger('change');
		});
		frame.open();
	}
	function x() { var b = document.createElement('button'); b.type = 'button'; b.className = 'sgcf-x'; b.setAttribute('aria-label', S.remove); b.textContent = '×'; return b; }
	function gallery(ul) {
		if (ul.dataset.sort || !$.fn.sortable) { return; }
		ul.dataset.sort = '1';
		$(ul).sortable({ update: function () { store(ul); } });
	}
	function store(ul) { var i = ul.parentElement.querySelector('input[type=hidden]'); i.value = all(ul, 'li').map(function (l) { return l.dataset.id; }).join(','); $(i).trigger('change'); }

	/* Search pickers ------------------------------------------------------- */

	var timer;
	function search(input) {
		var box = input.closest('.sgcf-pick'), found = box.querySelector('.sgcf-found');
		$.get(S.ajax, { action: 'sgcf_search', nonce: S.nonce, kind: box.dataset.kind, from: box.dataset.from, q: input.value }).done(function (r) {
			var have = all(box, 'li input').map(function (i) { return i.value; }), list = (r && r.success ? r.data : []).filter(function (o) { return have.indexOf(String(o[0])) < 0; });
			found.replaceChildren.apply(found, list.length ? list.map(function (o) { var b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'option'); b.dataset.id = o[0]; b.textContent = o[1]; return b; }) : [document.createTextNode(S.none)]);
			found.hidden = false;
		});
	}
	function pick(button) {
		var box = button.closest('.sgcf-pick'), li = document.createElement('li'), i = document.createElement('input'), s = document.createElement('span'), ul = box.querySelector('ul');
		i.type = 'hidden'; i.name = box.dataset.name; i.value = button.dataset.id; s.textContent = button.textContent;
		li.append(i, s, x());
		if (!box.dataset.multi) { ul.replaceChildren(); }
		ul.append(li);
		box.querySelector('.sgcf-found').hidden = true;
		box.querySelector('input[type=search]').value = '';
		refresh();
	}

	/* Events --------------------------------------------------------------- */

	document.addEventListener('click', function (e) {
		var b = e.target.closest('button'), rows, row, html, list;
		if (!b || !b.closest('.sgcf-form')) { return; }
		if (b.classList.contains('sgcf-add')) {
			rows = b.closest('.sgcf-rows');
			html = b.nextElementSibling.innerHTML.split(rows.dataset.token).join('n' + (n++));
			row = document.createElement('div');
			row.innerHTML = html;
			row = row.firstElementChild;
			rows.querySelector(':scope > .sgcf-row-list').append(row);
			limits(rows); start();
			$(row).trigger('change');
			var first = row.querySelector('input:not([type=hidden]),select,textarea');
			if (first) { first.focus(); }
		} else if (b.matches('.sgcf-up,.sgcf-down,.sgcf-del')) {
			row = b.closest('.sgcf-row'); rows = row.closest('.sgcf-rows'); list = row.parentElement;
			sleep(row);
			if (b.classList.contains('sgcf-del')) { row.remove(); } else if (b.classList.contains('sgcf-up') && row.previousElementSibling) { list.insertBefore(row, row.previousElementSibling); b.focus(); } else if (b.classList.contains('sgcf-down') && row.nextElementSibling) { list.insertBefore(row.nextElementSibling, row); b.focus(); }
			limits(rows); start();
			$(rows.querySelector('input[type=hidden]')).trigger('change');
		} else if (b.classList.contains('sgcf-choose')) {
			media(b.closest('.sgcf-media'));
		} else if (b.classList.contains('sgcf-x')) {
			list = b.closest('ul'); b.closest('li').remove();
			if (list.closest('.sgcf-media')) { store(list); }
			refresh();
			$(list.closest('.sgcf-form').querySelector('input')).trigger('change');
		} else if (b.closest('.sgcf-found')) {
			pick(b);
		} else if (b.getAttribute('role') === 'tab') {
			list = b.parentElement;
			all(list, '[role=tab]').forEach(function (t, i) {
				var on = t === b;
				t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1;
				all(list.parentElement, ':scope > [role=tabpanel]')[i].hidden = !on;
			});
			editors();
		}
	});
	document.addEventListener('keydown', function (e) {
		if (e.target.getAttribute && e.target.getAttribute('role') === 'tab' && e.target.closest('.sgcf-tabs') && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
			var to = e.key === 'ArrowRight' ? e.target.nextElementSibling : e.target.previousElementSibling;
			if (to) { to.focus(); to.click(); }
		}
		if (e.target.matches && e.target.matches('.sgcf-pick input[type=search]')) {
			var found = e.target.closest('.sgcf-pick').querySelector('.sgcf-found');
			if (e.key === 'Enter') { e.preventDefault(); var b = found.querySelector('button'); if (b && !found.hidden) { pick(b); } }
			if (e.key === 'Escape') { found.hidden = true; }
		}
	});
	document.addEventListener('input', function (e) {
		var t = e.target;
		if (!t.closest || !t.closest('.sgcf-form')) { return; }
		if (t.matches('.sgcf-pick input[type=search]')) { clearTimeout(timer); timer = setTimeout(function () { search(t); }, 250); return; }
		if (t.type === 'range' && t.nextElementSibling) { t.nextElementSibling.textContent = t.value; }
		if (t.closest('.sgcf-color-in')) { all(t.closest('.sgcf-color-in'), 'input').forEach(function (i) { if (i !== t && (t.type === 'color' || /^#[0-9a-f]{6}$/i.test(t.value))) { i.value = t.value; } }); }
		refresh();
		var f = t.closest('.sgcf-field');
		if (f && f.classList.contains('sgcf-bad')) { tell(f, problem(f)); }
	});
	document.addEventListener('focusin', function (e) { if (e.target.matches && e.target.matches('.sgcf-pick input[type=search]')) { search(e.target); } });
	document.addEventListener('focusout', function (e) { var p = e.target.closest && e.target.closest('.sgcf-pick'); if (p && !p.contains(e.relatedTarget)) { p.querySelector('.sgcf-found').hidden = true; } });
	document.addEventListener('mousedown', function (e) { if (e.target.closest && e.target.closest('.sgcf-found')) { e.preventDefault(); } });
	document.addEventListener('change', refresh);
	document.addEventListener('toggle', function (e) { if (e.target.matches && e.target.matches('.sgcf-acc')) { editors(); } }, true);

	document.addEventListener('submit', function (e) {
		var form = e.target, save = e.submitter && /save-post|post-preview/.test(e.submitter.id);
		if (!form.querySelector('.sgcf-form') || save) { return; }
		if (window.tinymce) { window.tinymce.triggerSave(); }
		if (!validate(form)) { e.preventDefault(); e.stopImmediatePropagation(); $('#publishing-action .spinner,#major-publishing-actions .spinner').removeClass('is-active'); $('#publish').removeClass('disabled button-disabled'); }
	}, true);

	function start() {
		all(document, '.sgcf-form .sgcf-rows').forEach(limits);
		all(document, '.sgcf-media[data-kind=gallery] ul').forEach(gallery);
		refresh(); editors();
	}
	$(function () {
		start();
		$(document.body).on('woocommerce_variations_loaded woocommerce_variations_added', start);
		$(document).on('postbox-toggled', editors);
		// The product type select and virtual boxes change through jQuery.
		$(document).on('change', '#product-type,#_virtual,#_downloadable,.categorychecklist input', refresh);
		// "Add new category" clears its own inputs only.
		$(document).ajaxComplete(function (e, xhr, o) { if (o && typeof o.data === 'string' && o.data.indexOf('action=add-tag') >= 0) { all(document, '#addtag .sgcf-media ul,#addtag .sgcf-pick ul').forEach(function (u) { u.replaceChildren(); if (u.closest('.sgcf-media')) { store(u); } }); } });
	});
	window.sgFieldsStart = start;
})(jQuery);
