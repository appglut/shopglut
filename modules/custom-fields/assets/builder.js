/* Custom Fields: the field groups in the Customize screen of a template. One list of groups; a click opens a group. */
(function ($) {
	'use strict';
	var B = window.sgcfBuilder, root = document.getElementById('sgcf-builder'), out = document.querySelector('.sgcf-data input[name]'), loaded = document.querySelector('.sgcf-loaded input[name]');
	if (!B || !root || !out) { return; }
	var T = B.i18n, all = B.groups, G = null, open = {}, tab = 'fields', previewTimer = 0, uid = 0;
	/* Kinds with a page in the demo; the others get a sample here. */
	var DEMO = ['product', 'post', 'term'];

	/** Make an element: h('div', {class: 'a', onclick: fn}, child, child). */
	function h(tag, atts) {
		var el = document.createElement(tag), i, add = function (c) {
			if (Array.isArray(c)) { c.forEach(add); } else if (c !== null && c !== undefined && c !== false) { el.appendChild(c.nodeType ? c : document.createTextNode(c)); }
		};
		Object.keys(atts || {}).forEach(function (k) {
			var v = atts[k];
			if (k.slice(0, 2) === 'on') { el.addEventListener(k.slice(2), v); } else if (k === 'value') { el.value = v; } else if (v === true) { el.setAttribute(k, ''); } else if (v !== false && v !== null && v !== undefined) { el.setAttribute(k, v); }
		});
		for (i = 2; i < arguments.length; i++) { add(arguments[i]); }
		return el;
	}
	function id() { return 'f' + Math.random().toString(36).slice(2, 8) + Date.now().toString(36).slice(-4); }
	function token() { return 'n' + (Date.now().toString(36) + Math.random().toString(36).slice(2, 8)).slice(0, 18); }
	/* The hidden input is part of the settings form: saving and the live demo read it. */
	function changed() { out.value = JSON.stringify(all); $(out).trigger('change'); clearTimeout(previewTimer); previewTimer = setTimeout(preview, 500); }
	function entries(o) { return Object.keys(o || {}).map(function (k) { return [k, o[k]]; }); }
	function select(list, value, change, atts) {
		var el = h('select', Object.assign({ onchange: function () { change(el.value); } }, atts || {}), list.map(function (o) { return h('option', { value: o[0], disabled: o[2] ? true : false, selected: String(o[0]) === String(value) }, o[1]); }));
		return el;
	}
	function row(label, control, help) {
		var input = control.matches && control.matches('input,select,textarea') ? control : null, n = 'sgcfb-' + (++uid);
		if (input) { input.id = n; }
		return h('div', { class: 'sgcfb-row' }, h(input ? 'label' : 'span', input ? { class: 'sgcfb-l', for: n } : { class: 'sgcfb-l' }, label), h('div', { class: 'sgcfb-c' }, control, help ? h('p', { class: 'description' }, help) : null));
	}
	function check(label, on, change) {
		var box = h('input', { type: 'checkbox', checked: on ? true : false, onchange: function () { change(box.checked); } });
		return h('label', { class: 'sgcfb-check' }, box, ' ', label);
	}
	function slug(text) {
		return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 60);
	}

	/** Type-to-search list of posts or terms; ids is changed in place. */
	function picker(kind, from, ids) {
		var chips = h('ul', { class: 'sgcfb-chips' }), found = h('div', { class: 'sgcfb-found', hidden: true }), timer, names = {};
		var input = h('input', { type: 'search', placeholder: T.search, 'aria-label': T.search, onfocus: function () { ask(input.value); }, oninput: function () { clearTimeout(timer); timer = setTimeout(function () { ask(input.value); }, 250); }, onkeydown: function (e) { if (e.key === 'Enter') { e.preventDefault(); var b = found.querySelector('button'); if (b) { b.click(); } } if (e.key === 'Escape') { found.hidden = true; } } });
		function get(args, then) {
			$.get(B.ajax, Object.assign({ action: 'sgcf_search', nonce: B.search, kind: kind, from: from }, args)).done(function (r) { then(r && r.success ? r.data : []); });
		}
		function draw() {
			chips.replaceChildren.apply(chips, ids.map(function (v, i) { return h('li', {}, names[v] || '#' + v, h('button', { type: 'button', 'aria-label': T.remove, onclick: function () { ids.splice(i, 1); draw(); changed(); } }, '×')); }));
		}
		function ask(q) {
			get({ q: q }, function (list) {
				list.forEach(function (o) { names[o[0]] = o[1]; });
				list = list.filter(function (o) { return ids.indexOf(String(o[0])) < 0; });
				found.replaceChildren.apply(found, list.length ? list.map(function (o) { return h('button', { type: 'button', onclick: function () { ids.push(String(o[0])); input.value = ''; found.hidden = true; draw(); changed(); } }, o[1]); }) : [h('p', {}, T.none)]);
				found.hidden = false;
			});
		}
		if (ids.length) { get({ ids: ids.join(',') }, function (list) { list.forEach(function (o) { names[o[0]] = o[1]; }); draw(); }); }
		draw();
		var el = h('div', { class: 'sgcfb-pick' }, chips, input, found);
		el.addEventListener('focusout', function (e) { if (!el.contains(e.relatedTarget)) { found.hidden = true; } });
		found.addEventListener('mousedown', function (e) { e.preventDefault(); });
		return el;
	}
	function checks(list, have, change) {
		return h('div', { class: 'sgcfb-checks' }, list.map(function (o) {
			return check(o[1], have.indexOf(o[0]) >= 0, function (on) { var i = have.indexOf(o[0]); if (on && i < 0) { have.push(o[0]); } if (!on && i >= 0) { have.splice(i, 1); } change(have); });
		}));
	}

	/* Fields ------------------------------------------------------------- */

	/** The control of one setting. */
	function setting(s, field) {
		var v = field[s.key], set = function (x) { field[s.key] = x; changed(); }, el;
		if (s.type === 'switch') { return row('', check(s.label, v, function (on) { set(on ? 1 : 0); }), s.help); }
		if (s.type === 'select') { return row(s.label, select(entries(s.options), v === undefined ? Object.keys(s.options)[0] : v, set), s.help); }
		if (s.type === 'icon') { return row(s.label, select([['', '—']].concat(entries(B.icons)), v || '', set), s.help); }
		if (s.type === 'taxonomy') { if (!v) { field[s.key] = 'product_cat'; } return row(s.label, select(entries(B.taxonomies), v || 'product_cat', set)); }
		if (s.type === 'post_types') { return row(s.label, checks(entries(B.postTypes), v || (field[s.key] = []), set)); }
		if (s.type === 'roles') { return row(s.label, checks((s.guest ? [['guest', s.guest]] : []).concat(entries(B.roles)), v || (field[s.key] = []), set), s.help); }
		if (s.type === 'field_group') { return row(s.label, select([['', '—']].concat(all.filter(function (g) { return g !== G && /^\d+$/.test(g.key); }).map(function (g) { return [g.key, g.name]; })), v || '', set), s.help); }
		if (s.type === 'choices') {
			el = h('textarea', { rows: 5, oninput: function () { set(el.value.split('\n').filter(function (l) { return l.trim(); }).map(function (l) { var p = l.split(' : '); return [p[0].trim(), (p.length > 1 ? p.slice(1).join(' : ') : p[0]).trim()]; })); } });
			el.value = (v || []).map(function (c) { return c[0] === c[1] ? c[0] : c[0] + ' : ' + c[1]; }).join('\n');
			return row(s.label, el, s.help);
		}
		if (s.type === 'html' || s.type === 'textarea') { el = h('textarea', { rows: 4, oninput: function () { set(el.value); } }); el.value = v || ''; return row(s.label, el, s.help); }
		if (s.type === 'sub') { return row(s.label, list(field.sub || (field.sub = []), [].concat(field._around || []))); }
		if (s.type === 'layouts') { return row(s.label, layouts(field)); }
		el = h('input', { type: s.type === 'number' ? 'number' : 'text', step: 'any', oninput: function () { set(el.value); } });
		el.value = v === undefined ? '' : v;
		return row(s.label, el, s.help);
	}
	function layouts(field) {
		var box = h('div', { class: 'sgcfb-layouts' });
		field.layouts = field.layouts || [];
		function draw() {
			box.replaceChildren.apply(box, field.layouts.map(function (l, i) {
				l.sub = l.sub || [];
				return h('div', { class: 'sgcfb-layout' }, h('div', { class: 'sgcfb-layout-h' },
					h('input', { type: 'text', value: l.label || '', placeholder: T.label, 'aria-label': T.layout, oninput: function (e) { l.label = e.target.value; if (!l._named) { l.name = slug(l.label); } changed(); } }),
					h('button', { type: 'button', class: 'button-link button-link-delete', onclick: function (e) { sure(e.target, function () { field.layouts.splice(i, 1); draw(); changed(); }); } }, T.remove)), list(l.sub, []));
			}).concat([h('button', { type: 'button', class: 'button', onclick: function () { field.layouts.push({ id: id(), label: '', name: '', sub: [] }); draw(); changed(); } }, '+ ' + T.layoutAdd)]));
		}
		field.layouts.forEach(function (l) { l._named = !!l.name; });
		draw();
		return box;
	}
	/** Remove needs a second click. */
	function sure(button, then) {
		if (button.dataset.sure) { then(); return; }
		var text = button.textContent;
		button.dataset.sure = '1'; button.textContent = T.removeAsk;
		setTimeout(function () { delete button.dataset.sure; button.textContent = text; }, 3000);
	}
	function conditions(field, around) {
		var box = h('div', { class: 'sgcfb-conds' });
		function options() { return around().filter(function (f) { return f !== field && !(B.types[f.type] || {}).layout && ['group', 'repeater', 'flexible', 'clone'].indexOf(f.type) < 0; }); }
		function draw() {
			var opts = options(), any = field.conditions || [];
			if (!opts.length) { box.replaceChildren(h('p', { class: 'description' }, T.condNone)); return; }
			var fresh = function () { return { field: opts[0].id, op: '==', value: '' }; };
			box.replaceChildren.apply(box, any.map(function (all, a) {
				return h('div', { class: 'sgcfb-any' }, a ? h('em', {}, T.or) : null, all.map(function (r, i) {
					var target = opts.filter(function (f) { return f.id === r.field; })[0] || opts[0], val = null;
					r.field = target.id;
					if (['empty', 'filled'].indexOf(r.op) < 0) {
						if (target.type === 'switch') { if (['0', '1'].indexOf(r.value) < 0) { r.value = '1'; } val = select([['1', target.on_text || 'Yes'], ['0', target.off_text || 'No']], r.value, function (v) { r.value = v; changed(); }); } else if (target.choices && target.choices.length && r.op !== 'contains') { if (!target.choices.some(function (c) { return c[0] === r.value; })) { r.value = target.choices[0][0]; } val = select(target.choices, r.value, function (v) { r.value = v; changed(); }); } else { val = h('input', { type: 'text', value: r.value, oninput: function (e) { r.value = e.target.value; changed(); } }); }
						val.setAttribute('aria-label', T.name);
					}
					return h('div', { class: 'sgcfb-cond' }, i ? h('em', {}, T.and) : null,
						select(opts.map(function (f) { return [f.id, f.label || f.name]; }), r.field, function (v) { r.field = v; r.value = ''; draw(); changed(); }, { 'aria-label': T.fields }),
						select(entries(T.ops), r.op, function (v) { r.op = v; draw(); changed(); }, { 'aria-label': T.cond }), val,
						h('button', { type: 'button', class: 'button-link', title: T.and, onclick: function () { all.push(fresh()); draw(); changed(); } }, '+ ' + T.and),
						h('button', { type: 'button', class: 'button-link button-link-delete', 'aria-label': T.remove, onclick: function () { all.splice(i, 1); if (!all.length) { any.splice(a, 1); } if (!any.length) { delete field.conditions; } draw(); changed(); } }, '×'));
				}));
			}).concat([h('button', { type: 'button', class: 'button', onclick: function () { (field.conditions = field.conditions || []).push([fresh()]); draw(); changed(); } }, '+ ' + (any.length ? T.orAdd : T.condAdd))]));
		}
		draw();
		return box;
	}
	/** Copies of fields with new IDs; conditions between them follow. */
	function clones(fields) {
		var ids = {}, copy = JSON.parse(JSON.stringify(fields));
		copy.forEach(function walk(f) { var n = id(); ids[f.id] = n; f.id = n; (f.sub || []).forEach(walk); (f.layouts || []).forEach(function (l) { l.id = id(); (l.sub || []).forEach(walk); }); });
		return JSON.parse(JSON.stringify(copy, function (k, v) { return k === 'field' && ids[v] ? ids[v] : v; }));
	}

	/** One field: a bar, and its settings when open. */
	function card(field, fields, draw) {
		var type = B.types[field.type], isOpen = open[field.id], named = !!field.name && field.name !== slug(field.label || '');
		var i = fields.indexOf(field);
		var title = h('strong', {}, field.label || T.noLabel), code = h('code', {}, field.name || '');
		function move(by) { fields.splice(i, 1); fields.splice(i + by, 0, field); draw(); changed(); }
		var bar = h('div', { class: 'sgcfb-bar' },
			h('span', { class: 'sgcfb-drag', 'aria-hidden': 'true' }, '⠿'),
			h('button', { type: 'button', class: 'sgcfb-open', 'aria-expanded': isOpen ? 'true' : 'false', onclick: function () { if (open[field.id]) { delete open[field.id]; } else { open[field.id] = 1; } draw(); } }, title, h('span', { class: 'sgcfb-type' }, type ? type.label : field.type), field.name ? code : null),
			h('span', { class: 'sgcfb-acts' },
				h('button', { type: 'button', class: 'button-link', disabled: i === 0, 'aria-label': T.up, title: T.up, onclick: function () { move(-1); } }, '↑'),
				h('button', { type: 'button', class: 'button-link', disabled: i === fields.length - 1, 'aria-label': T.down, title: T.down, onclick: function () { move(1); } }, '↓'),
				h('button', { type: 'button', class: 'button-link', onclick: function () { var c = clones([field])[0]; if (c.name) { c.name = unique(c.name, fields); } fields.splice(i + 1, 0, c); draw(); changed(); } }, T.copy),
				h('button', { type: 'button', class: 'button-link button-link-delete', onclick: function (e) { sure(e.target, function () { fields.splice(i, 1); draw(); changed(); }); } }, T.remove)));
		var el = h('div', { class: 'sgcfb-field' + (isOpen ? ' is-open' : ''), 'data-id': field.id }, bar);
		if (!isOpen) { return el; }
		if (!type) { el.appendChild(h('div', { class: 'sgcfb-body' }, h('p', {}, T.lost))); return el; }
		var nameInput = h('input', { type: 'text', value: field.name || '', spellcheck: 'false', oninput: function () { named = true; field.name = nameInput.value.replace(/[^A-Za-z0-9_-]/g, '_').replace(/^_+/, ''); code.textContent = field.name; changed(); }, onblur: function () { nameInput.value = field.name; } });
		var labelInput = h('input', { type: 'text', value: field.label || '', class: 'sgcfb-label', oninput: function () { field.label = labelInput.value; title.textContent = field.label || T.noLabel; if (!named && !type.layout) { field.name = unique(slug(field.label), fields.filter(function (f) { return f !== field; })); nameInput.value = field.name; code.textContent = field.name; } changed(); } });
		var same = entries(B.types).filter(function (t) { return !t[1].layout === !type.layout; }).map(function (t) { return [t[0], t[1].label]; });
		var body = h('div', { class: 'sgcfb-body' }, row(T.label, labelInput), type.layout ? null : row(T.name, nameInput, T.nameHelp), row(T.type, select(same, field.type, function (v) { field.type = v; draw(); changed(); })), type.settings.map(function (s) { return setting(s, field); }));
		if (!type.layout) {
			var more = h('details', { class: 'sgcfb-more', open: open[field.id] === 2 ? true : false, ontoggle: function () { open[field.id] = more.open ? 2 : 1; } }, h('summary', {}, T.more));
			B.common.forEach(function (s) {
				if (s.when && s.when.indexOf(G.on) < 0) { return; }
				if (s.not && s.not.indexOf(field.type) >= 0) { return; }
				if (s.only && s.only.indexOf(field.type) < 0) { return; }
				if (s.key === 'default' && ['group', 'repeater', 'flexible', 'clone', 'image', 'gallery', 'file', 'link', 'product', 'post', 'term', 'user'].indexOf(field.type) >= 0) { return; }
				if (s.top && fields !== G.fields) { return; }
				if (s.key === 'column' && (fields !== G.fields || ['product', 'post', 'term', 'order'].indexOf(G.on) < 0)) { return; }
				(['help', 'required', 'show'].indexOf(s.key) >= 0 ? body : more).appendChild(setting(s, field));
			});
			body.appendChild(more);
		}
		if (field.type !== 'tab' && field.type !== 'accordion') { body.appendChild(row(T.cond, conditions(field, function () { return fields; }))); }
		el.appendChild(body);
		return el;
	}
	function unique(name, fields) {
		var base = name, i = 2;
		while (name && fields.some(function (f) { return f.name === name; })) { name = base + '_' + (i++); }
		return name;
	}

	/** A sortable list of fields with an Add button. */
	function list(fields) {
		var items = h('div', { class: 'sgcfb-items' }), box = h('div', { class: 'sgcfb-list' });
		function draw() {
			var had = document.activeElement && items.contains(document.activeElement) && document.activeElement.closest('.sgcfb-field');
			had = had && had.dataset.id;
			items.replaceChildren.apply(items, fields.length ? fields.map(function (f) { return card(f, fields, draw); }) : [h('p', { class: 'sgcfb-empty' }, T.empty)]);
			if (had) { var again = items.querySelector('[data-id="' + had + '"] .sgcfb-open'); if (again) { again.focus(); } }
		}
		box.appendChild(items);
		box.appendChild(h('button', { type: 'button', class: 'button button-primary sgcfb-add', onclick: function (e) { choose(e.target, function (type) { var f = { id: id(), type: type, label: '', name: '' }; fields.push(f); open[f.id] = 1; draw(); changed(); var el = items.querySelector('[data-id="' + f.id + '"] .sgcfb-label'); if (el) { el.focus(); } }); } }, '+ ' + T.add));
		draw();
		$(items).sortable({ items: '> .sgcfb-field', handle: '> .sgcfb-bar > .sgcfb-drag', axis: 'y', tolerance: 'pointer', update: function () {
			var order = Array.prototype.map.call(items.children, function (n) { return n.dataset.id; });
			fields.sort(function (a, b) { return order.indexOf(a.id) - order.indexOf(b.id); });
			draw(); changed();
		} });
		return box;
	}

	/** The type picker. */
	function choose(from, done) {
		var dialog = h('dialog', { class: 'sgcfb-dialog', 'aria-label': T.choose });
		dialog.appendChild(h('div', { class: 'sgcfb-dialog-h' }, h('h2', {}, T.choose), h('button', { type: 'button', class: 'button', onclick: function () { dialog.close(); } }, T.close)));
		entries(B.sections).forEach(function (s) {
			var types = entries(B.types).filter(function (t) { return t[1].section === s[0]; }).map(function (t) { return h('button', { type: 'button', onclick: function () { dialog.close(); done(t[0]); } }, t[1].label); });
			if (s[0] === 'rows') { types = types.concat(entries(B.proTypes).map(function (t) { return h('button', { type: 'button', disabled: true }, t[1], h('small', {}, T.pro)); })); }
			if (types.length) { dialog.appendChild(h('div', { class: 'sgcfb-types' }, h('h3', {}, s[1]), h('div', {}, types))); }
		});
		dialog.addEventListener('close', function () { dialog.remove(); });
		dialog.addEventListener('click', function (e) { if (e.target === dialog) { dialog.close(); } });
		document.body.appendChild(dialog);
		dialog.showModal();
	}

	/* Where -------------------------------------------------------------- */

	function where() {
		var box = h('div', { class: 'sgcfb-panel' });
		function draw() {
			var kinds = entries(B.kinds).concat(entries(B.proKinds).map(function (k) { return [k[0], k[1] + ' (' + T.pro + ')', 1]; }));
			box.replaceChildren(row(T.on, select(kinds, G.on, function (v) { G.on = v; G.on_types = v === 'term' ? ['product_cat'] : []; G.rules = []; G.place = Object.keys(B.places[v] || { none: 1 })[0]; draw(); changed(); })));
			if (G.on === 'post') { box.appendChild(row(T.postTypes, checks(entries(B.postTypes), G.on_types, changed))); }
			if (G.on === 'term') { box.appendChild(row(T.taxonomies, checks(entries(B.taxonomies), G.on_types, changed))); }
			if (G.on === 'options') { box.appendChild(row(T.pages, entries(B.pages).length ? checks(entries(B.pages), G.on_types, changed) : h('p', {}, T.noPages))); }
			var params = entries(B.params).filter(function (p) { return p[1].kinds.indexOf(G.on) >= 0; });
			if (params.length) { box.appendChild(row(T.rules, rules(params))); }
			if (['term', 'user', 'options'].indexOf(G.on) >= 0) { box.appendChild(row(T.intro, h('input', { type: 'text', value: G.intro || '', oninput: function (e) { G.intro = e.target.value; changed(); } }))); }
			if (G.on === 'user') { box.appendChild(row('', check(T.account, G.account, function (on) { G.account = on ? 1 : 0; changed(); }))); }
			if (G.on === 'order') { box.appendChild(row('', check(T.emails, G.emails, function (on) { G.emails = on ? 1 : 0; changed(); }))); }
			if (['product', 'post', 'term'].indexOf(G.on) >= 0) { box.appendChild(row('', check(T.rest, G.rest, function (on) { G.rest = on ? 1 : 0; changed(); }))); }
		}
		draw();
		return box;
	}
	function rules(params) {
		var box = h('div', { class: 'sgcfb-conds' }), by = {};
		params.forEach(function (p) { by[p[0]] = p[1]; });
		function fresh() { return { param: params[0][0], op: params[0][1].type === 'number' ? '>' : 'is', value: [] }; }
		function draw() {
			box.replaceChildren.apply(box, (G.rules.length ? [] : [h('p', { class: 'description' }, T.rulesNone)]).concat(G.rules.map(function (all, a) {
				return h('div', { class: 'sgcfb-any' }, a ? h('em', {}, T.or) : null, all.map(function (r, i) {
					var p = by[r.param], value, ops;
					if (!p) { return h('p', {}, r.param); }
					ops = entries(T.ruleOps).filter(function (o) { return p.type === 'number' ? ['>', '<'].indexOf(o[0]) >= 0 : ['is', 'not'].indexOf(o[0]) >= 0; });
					if (p.type === 'number') { value = h('input', { type: 'number', step: 'any', value: r.value[0] || '', 'aria-label': p.label, oninput: function (e) { r.value = [e.target.value]; changed(); } }); } else if (p.type === 'select') { value = checks(entries(p.options), r.value, changed); } else { value = picker(p.type === 'terms' ? 'term' : 'post', p.taxonomy || p.post_type, r.value); }
					return h('div', { class: 'sgcfb-cond' }, i ? h('em', {}, T.and) : null,
						select(params.map(function (x) { return [x[0], x[1].label]; }), r.param, function (v) { r.param = v; r.value = []; r.op = by[v].type === 'number' ? '>' : 'is'; draw(); changed(); }, { 'aria-label': T.rules }),
						select(ops, r.op, function (v) { r.op = v; changed(); }, { 'aria-label': T.rules }), value,
						h('button', { type: 'button', class: 'button-link', onclick: function () { all.push(fresh()); draw(); changed(); } }, '+ ' + T.and),
						h('button', { type: 'button', class: 'button-link button-link-delete', 'aria-label': T.remove, onclick: function () { all.splice(i, 1); if (!all.length) { G.rules.splice(a, 1); } draw(); changed(); } }, '×'));
				}));
			})).concat([h('button', { type: 'button', class: 'button', onclick: function () { G.rules.push([fresh()]); draw(); changed(); } }, '+ ' + (G.rules.length ? T.orAdd : T.ruleAdd))]));
		}
		draw();
		return box;
	}

	/* On the site -------------------------------------------------------- */

	var stage = h('div', { class: 'sgcfb-stage' });
	function preview() {
		if (tab !== 'site' || !G || DEMO.indexOf(G.on) >= 0) { return; }
		if (!G.fields.length) { stage.replaceChildren(h('p', { class: 'description' }, T.previewNo)); return; }
		$.post(B.ajax, { action: 'sgcf_preview', nonce: B.nonce, data: JSON.stringify(G) }).done(function (r) { if (r && r.success) { stage.innerHTML = r.data || ''; if (!r.data) { stage.textContent = T.previewNo; } } });
	}
	function site() {
		var looks = [['', T.asTemplate]].concat(entries(B.looks)).concat(entries(B.proLooks).map(function (l) { return [l[0], l[1] + ' (' + T.pro + ')', 1]; }));
		var places = entries(B.places[G.on] || {}), name = G.slug || (/^\d+$/.test(G.key) ? G.key : ''), code = [], sub = h('div', {});
		var box = h('div', { class: 'sgcfb-panel' });
		if (places.length) { box.appendChild(row(T.place, select(places, G.place, function (v) { G.place = v; changed(); group(); root.querySelector('.sgcfb-panel select').focus(); }), G.place === 'spec' ? T.specHelp : '')); }
		/* rows of WooCommerce's own table have no look or heading */
		if (G.place !== 'spec') { box.appendChild(row(T.look, select(looks, G.look, function (v) { G.look = v; changed(); }))); }
		if (G.place !== 'spec') { box.appendChild(row(T.title, h('input', { type: 'text', value: G.title || '', oninput: function (e) { G.title = e.target.value; changed(); } }), T.titleHelp)); }
		function cards() { sub.replaceChildren.apply(sub, G.card ? [row(T.cardLook, select(looks, G.card_look, function (v) { G.card_look = v; changed(); }))] : []); }
		if (G.on === 'product') { box.appendChild(row('', check(T.card, G.card, function (on) { G.card = on ? 1 : 0; cards(); changed(); }))); cards(); box.appendChild(sub); }
		var from = G.on === 'options' ? ' from="options"' : '';
		if (name) { code.push(h('code', {}, '[shopglut_custom_fields group="' + name + '"' + from + ']')); }
		G.fields.slice(0, 30).forEach(function (f) { if (f.name && f.show !== 'no') { code.push(h('code', {}, '[shopglut_field name="' + f.name + '"' + from + ']')); } });
		if (DEMO.indexOf(G.on) < 0) { box.appendChild(row(T.preview, stage)); }
		box.appendChild(row(T.code, h('div', { class: 'sgcfb-codes' }, code), name ? T.codeHelp : T.codeSave));
		setTimeout(preview, 0);
		return box;
	}

	/* One group --------------------------------------------------------- */

	function group() {
		var tabs = [['fields', T.fields, function () { return list(G.fields); }], ['where', T.where, where], ['site', T.site, site]], panel = h('div', { role: 'tabpanel' });
		var name = h('input', { type: 'text', value: G.name, oninput: function () { G.name = name.value; changed(); } });
		var nav = h('div', { class: 'sgcfb-tabs', role: 'tablist' }, tabs.map(function (t) {
			return h('button', { type: 'button', role: 'tab', 'aria-selected': t[0] === tab ? 'true' : 'false', onclick: function () { tab = t[0]; group(); root.querySelector('[role=tab][aria-selected=true]').focus(); } }, t[1]);
		}));
		panel.appendChild(tabs.filter(function (t) { return t[0] === tab; })[0][2]());
		root.replaceChildren(h('button', { type: 'button', class: 'sgcfb-back', onclick: function () { var was = G; G = null; groups(); focusRow(was); } }, '\u2039 ' + T.back), row(T.groupName, name, T.groupHelp), nav, panel);
	}
	function edit(g, part) {
		G = g;
		tab = part || 'fields';
		group();
	}

	/* All groups --------------------------------------------------------- */

	function focusRow(g) {
		var button = root.querySelector('.sgcfb-group[data-key="' + g.key + '"] .sgcfb-open');
		if (button) { button.focus(); }
	}
	/** Add a group: empty, a starter or a copy. */
	function add(name, data, after, show) {
		var g = Object.assign(JSON.parse(JSON.stringify(data)), { key: token(), slug: '', name: name, show: show });
		delete g.id;
		g.fields = clones(g.fields || []);
		all.splice(after === undefined ? all.length : after + 1, 0, g);
		return g;
	}
	function groupRow(g, i) {
		var place = (B.places[g.on] || {})[g.place] || '', kind = B.kinds[g.on] || (B.proKinds[g.on] ? B.proKinds[g.on] + ' (' + T.pro + ')' : g.on);
		function move(by) { all.splice(i, 1); all.splice(i + by, 0, g); groups(); focusRow(g); changed(); }
		return h('div', { class: 'sgcfb-group' + (g.show ? '' : ' is-off'), 'data-key': g.key },
			h('div', { class: 'sgcfb-bar' },
				h('span', { class: 'sgcfb-drag', 'aria-hidden': 'true' }, '\u283F'),
				h('button', { type: 'button', class: 'sgcfb-open', onclick: function () { edit(g); } }, h('strong', {}, g.name || T.groupNew), g.show ? null : h('span', { class: 'sgcfb-tag' }, T.hidden), h('span', { class: 'sgcfb-type' }, [T.fields + ': ' + g.fields.length, kind, place].filter(Boolean).join(' \u00b7 '))),
				h('span', { class: 'sgcfb-arrow', 'aria-hidden': 'true' }, '\u203A')),
			h('div', { class: 'sgcfb-acts' },
				check(T.show, g.show, function (on) { g.show = on ? 1 : 0; groups(); focusRow(g); changed(); }),
				h('button', { type: 'button', class: 'button-link', disabled: i === 0, 'aria-label': T.up, title: T.up, onclick: function () { move(-1); } }, '\u2191'),
				h('button', { type: 'button', class: 'button-link', disabled: i === all.length - 1, 'aria-label': T.down, title: T.down, onclick: function () { move(1); } }, '\u2193'),
				/* A copy has the same field names, so it is hidden until they are looked at. */
				h('button', { type: 'button', class: 'button-link', onclick: function () { var c = add(T.copyOf.replace('%s', g.name || T.groupNew), g, i, 0); groups(); focusRow(c); changed(); } }, T.copy),
				/^\d+$/.test(g.key) ? h('a', { href: B.export + '&group=' + g.key }, T.export) : null,
				h('button', { type: 'button', class: 'button-link button-link-delete', onclick: function (e) { sure(e.target, function () { all.splice(i, 1); groups(); changed(); }); } }, T.remove)));
	}
	function groups() {
		var items = h('div', { class: 'sgcfb-groups' }, all.length ? all.map(groupRow) : h('p', { class: 'sgcfb-empty' }, T.noGroups));
		root.replaceChildren(
			h('p', { class: 'sgcfb-about' }, T.about), items,
			h('button', { type: 'button', class: 'button button-primary sgcfb-add', onclick: function () { edit(add(T.groupNew, B.fresh, undefined, 1)); changed(); root.querySelector('.sgcfb-c input').select(); } }, '+ ' + T.groupAdd),
			h('div', { class: 'sgcfb-starters' }, h('span', {}, T.start), B.starters.map(function (s) { return h('button', { type: 'button', title: s.about, onclick: function () { edit(add(s.name, s.data, undefined, 1)); changed(); } }, s.name); })));
		$(items).sortable({ items: '> .sgcfb-group', handle: '> .sgcfb-bar > .sgcfb-drag', axis: 'y', tolerance: 'pointer', update: function () {
			var order = Array.prototype.map.call(items.children, function (n) { return n.dataset.key; });
			all.sort(function (a, b) { return order.indexOf(a.key) - order.indexOf(b.key); });
			groups(); changed();
		} });
	}

	groups();
	out.value = JSON.stringify(all);
	/* What was saved can be removed later; groups this page never had are left alone by the server. */
	$(root).closest('.agf-app').on('agf:saved', function () {
		var keys = loaded.value.split(',').filter(Boolean);
		all.forEach(function (g) { if (keys.indexOf(g.key) < 0) { keys.push(g.key); } });
		loaded.value = keys.join(',');
	});
})(jQuery);
