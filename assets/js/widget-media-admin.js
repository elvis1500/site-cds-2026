/* CDS 5.6.0 — Seletor de mídia nativo do WordPress para todos os widgets (widgets.php e Personalizar) */
(function ($) {
  'use strict';

  function updatePreview($wrap, url) {
    var $prev = $wrap.find('.cds-wmedia-preview');
    var $clear = $wrap.find('.cds-wmedia-clear');
    if (url) {
      $prev.html('<img src="' + url.replace(/"/g, '&quot;') + '" alt="" style="max-width:100%;max-height:72px;border-radius:6px;display:block;object-fit:cover;">').show();
      $clear.show();
    } else {
      $prev.empty().hide();
      $clear.hide();
    }
  }

  $(document).on('click', '.cds-wmedia-pick', function (e) {
    e.preventDefault();
    if (typeof wp === 'undefined' || !wp.media) {
      return;
    }
    var $btn = $(this);
    var $wrap = $btn.closest('.cds-wmedia-field');
    var $input = $wrap.find('.cds-wmedia-url');
    var title = $btn.data('title') || 'Selecionar imagem';

    var frame = wp.media({
      title: title,
      button: { text: 'Usar esta imagem' },
      library: { type: 'image' },
      multiple: false
    });

    frame.on('select', function () {
      var att = frame.state().get('selection').first();
      if (!att) return;
      var data = att.toJSON();
      var url = data.url || '';
      $input.val(url).trigger('change').trigger('input');
      updatePreview($wrap, url);
    });

    frame.open();
  });

  $(document).on('click', '.cds-wmedia-clear', function (e) {
    e.preventDefault();
    var $wrap = $(this).closest('.cds-wmedia-field');
    var $input = $wrap.find('.cds-wmedia-url');
    $input.val('').trigger('change').trigger('input');
    updatePreview($wrap, '');
  });

  $(document).on('change input', '.cds-wmedia-url', function () {
    var $input = $(this);
    updatePreview($input.closest('.cds-wmedia-field'), $.trim($input.val()));
  });
})(jQuery);
