/* Custom Fields: a block for a group and one for a single field. */
(function (wp, D) {
	var el = wp.element.createElement, C = wp.components, __ = wp.i18n.__;
	function edit(name, controls, ready) {
		return function (p) {
			var atts = Object.assign({}, p.attributes);
			if (!atts.objectId && p.context && p.context.postId) { atts.objectId = String(p.context.postId); }
			return el('div', wp.blockEditor.useBlockProps(),
				el(wp.blockEditor.InspectorControls, null, el(C.PanelBody, { title: __('Custom fields', 'shopglut') }, controls(p),
					el(C.TextControl, { label: __('Product or post ID (empty: this one)', 'shopglut'), value: p.attributes.objectId, onChange: function (v) { p.setAttributes({ objectId: v }); }, __nextHasNoMarginBottom: true }))),
				ready(p) ? el(C.Disabled, null, el(wp.serverSideRender, { block: name, attributes: atts, EmptyResponsePlaceholder: function () { return el('p', null, __('Nothing filled in yet.', 'shopglut')); } })) : el(C.Placeholder, { label: __('Custom field', 'shopglut') }, controls(p)));
		};
	}
	function pick(p, key, label, options) {
		return el(C.SelectControl, { key: key, label: label, value: p.attributes[key], options: options, onChange: function (v) { var c = {}; c[key] = v; p.setAttributes(c); }, __nextHasNoMarginBottom: true });
	}
	wp.blocks.registerBlockType('shopglut/custom-fields', {
		apiVersion: 3, title: __('Custom fields', 'shopglut'), icon: 'list-view', category: 'widgets', usesContext: ['postId'],
		attributes: { group: { type: 'string', default: '' }, look: { type: 'string', default: '' }, objectId: { type: 'string', default: '' } },
		edit: edit('shopglut/custom-fields', function (p) { return [pick(p, 'group', __('Group', 'shopglut'), D.groups), pick(p, 'look', __('Look', 'shopglut'), D.looks)]; }, function () { return true; }),
		save: function () { return null; }
	});
	wp.blocks.registerBlockType('shopglut/custom-field', {
		apiVersion: 3, title: __('Custom field', 'shopglut'), icon: 'tag', category: 'widgets', usesContext: ['postId'],
		attributes: { name: { type: 'string', default: '' }, label: { type: 'boolean', default: false }, objectId: { type: 'string', default: '' } },
		edit: edit('shopglut/custom-field', function (p) { return [pick(p, 'name', __('Field', 'shopglut'), D.fields), el(C.ToggleControl, { key: 'label', label: __('Show the label', 'shopglut'), checked: p.attributes.label, onChange: function (v) { p.setAttributes({ label: v }); }, __nextHasNoMarginBottom: true })]; }, function (p) { return !!p.attributes.name; }),
		save: function () { return null; }
	});
})(window.wp, window.sgFieldBlocks || { groups: [], fields: [], looks: [] });
