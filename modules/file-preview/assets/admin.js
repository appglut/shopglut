/* ShopGlut — File Preview box on the product edit screen. */
(function ($) {
  'use strict';

  var cfg = window.sgFilePreviewAdmin || { extensions: {}, i18n: {} };
  var $box = $('#sg-file-preview');
  if (!$box.length) return;

  var $rows = $box.find('.sgfp-mb-rows');
  var tmpl = $('#tmpl-sgfp-row').html();
  var counter = Date.now();

  function refresh() {
    $box.find('.sgfp-mb-empty').prop('hidden', $rows.children().length > 0);
  }

  // Only the input of the chosen source carries the [ref] name, so one value is posted.
  function applySource($row) {
    var source = $row.find('.sgfp-source').val();
    var base = $row.find('.sgfp-source').attr('name').replace(/\[source\]$/, '');
    $row.attr('data-source', source);
    $row.find('.sgfp-ref').each(function () {
      var $el = $(this);
      $el.attr('name', $el.data('for') === source ? base + '[ref]' : '');
    });
  }

  function addRow(source, ref) {
    var $row = $(tmpl.replace(/__i__/g, String(counter++)));
    $rows.append($row);
    if (source) $row.find('.sgfp-source').val(source);
    if (ref) $row.find('.sgfp-ref[data-for="' + (source || 'download') + '"]').val(ref);
    applySource($row);
    refresh();
    return $row;
  }

  $box.on('click', '.sgfp-mb-add', function () {
    var $row = addRow();
    if ($row.find('.sgfp-source').val() === 'media') $row.find('.sgfp-choose').trigger('click');
  });

  $box.on('click', '.sgfp-mb-add-downloads', function () {
    var used = {};
    $rows.find('.sgfp-mb-row[data-source="download"] select.sgfp-ref').each(function () { used[$(this).val()] = true; });
    $(tmpl).find('select.sgfp-ref[data-for="download"] option').each(function () {
      var id = $(this).attr('value');
      if (!used[id]) addRow('download', id);
    });
  });

  $box.on('change', '.sgfp-source', function () { applySource($(this).closest('.sgfp-mb-row')); });

  $box.on('click', '.sgfp-remove', function () {
    $(this).closest('.sgfp-mb-row').remove();
    refresh();
  });

  $box.on('click', '.sgfp-choose', function (e) {
    e.preventDefault();
    var $row = $(this).closest('.sgfp-mb-row');
    var frame = wp.media({ title: cfg.i18n.choose, button: { text: cfg.i18n.use }, multiple: false });
    frame.on('select', function () {
      var att = frame.state().get('selection').first().toJSON();
      var ext = String(att.filename || att.url || '').split('?')[0].split('.').pop().toLowerCase();
      $row.find('.sgfp-ref[data-for="media"]').val(att.id);
      $row.find('.sgfp-media-name').text(att.filename || att.title || '');
      $row.find('.sgfp-row-notice.sgfp-js').remove();
      if (!cfg.extensions[ext]) {
        $row.find('.sgfp-col-file').append($('<p class="sgfp-row-notice sgfp-js">').text(cfg.i18n.unsupported));
      }
    });
    frame.open();
  });

  $rows.sortable({ handle: '.sgfp-handle', axis: 'y', placeholder: 'sgfp-sort-placeholder', forcePlaceholderSize: true });
  $rows.children().each(function () { applySource($(this)); });
  refresh();
})(jQuery);
