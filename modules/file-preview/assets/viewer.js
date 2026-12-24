/*!
 * ShopGlut file viewer.
 *
 * Public API (window.shopglutFileViewer), used by add-ons:
 *   registerRenderer(name, fn)  fn({ el, file, product, response, viewer }) → cleanup fn | Promise<cleanup fn> | void
 *   on(event, cb)               events: 'response' (response), 'mount' ({ el, file, viewer, response }), 'unmount', 'open', 'close'
 *   open(productId, fileKey)    open the popup
 *   fetchProduct(productId, force)  Promise of the AJAX response { product, files, … }; force skips the cache
 * Add-ons that load first can queue: (window.shopglutFileViewerReady = window.shopglutFileViewerReady || []).push(fn)
 */
(function () {
  'use strict';

  var cfg = window.sgFilePreview || {};
  var t = cfg.i18n || {};
  var renderers = {};
  var waiting = {};
  var listeners = {};
  var cache = {};

  function on(event, cb) { (listeners[event] = listeners[event] || []).push(cb); }
  function emit(event, data) {
    (listeners[event] || []).forEach(function (cb) {
      try { cb(data); } catch (e) { console.error('[ShopGlut files] ' + event + ' listener failed', e); } // eslint-disable-line no-console
    });
  }

  function registerRenderer(name, fn) {
    renderers[name] = fn;
    (waiting[name] || []).forEach(function (resolve) { resolve(fn); });
    delete waiting[name];
  }

  /** A renderer, waiting briefly for add-on scripts that register late. */
  function getRenderer(name, ms) {
    if (renderers[name]) return Promise.resolve(renderers[name]);
    return new Promise(function (resolve) {
      (waiting[name] = waiting[name] || []).push(resolve);
      setTimeout(function () { resolve(renderers[name] || null); }, ms || 4000);
    });
  }

  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'class') node.className = attrs[k];
      else if (k === 'text') node.textContent = attrs[k];
      else if (k === 'html') node.innerHTML = attrs[k];
      else if (k.indexOf('on') === 0 && typeof attrs[k] === 'function') node.addEventListener(k.slice(2), attrs[k]);
      else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) node.setAttribute(k, attrs[k] === true ? '' : attrs[k]);
    });
    (children || []).forEach(function (c) { if (c) node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return node;
  }

  var ICONS = {
    close: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M18.3 5.7a1 1 0 0 0-1.4 0L12 10.6 7.1 5.7a1 1 0 0 0-1.4 1.4l4.9 4.9-4.9 4.9a1 1 0 1 0 1.4 1.4l4.9-4.9 4.9 4.9a1 1 0 0 0 1.4-1.4L13.4 12l4.9-4.9a1 1 0 0 0 0-1.4z"/></svg>',
    full: '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M4 9V5a1 1 0 0 1 1-1h4v2H6v3H4zm11-5h4a1 1 0 0 1 1 1v4h-2V6h-3V4zM6 15v3h3v2H5a1 1 0 0 1-1-1v-4h2zm12 0h2v4a1 1 0 0 1-1 1h-4v-2h3v-3z"/></svg>',
    open: '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M14 3h7v7h-2V6.4l-9.3 9.3-1.4-1.4L17.6 5H14V3zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg>',
    reload: '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M17.7 6.3A8 8 0 1 0 20 12h-2a6 6 0 1 1-1.8-4.3L13 11h7V4l-2.3 2.3z"/></svg>',
    prev: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M15.4 7.4 14 6l-6 6 6 6 1.4-1.4L10.8 12z"/></svg>',
    next: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M8.6 16.6 10 18l6-6-6-6-1.4 1.4 4.6 4.6z"/></svg>',
  };

  function iconButton(name, label, onclick, extraClass) {
    return el('button', { type: 'button', class: 'sgfp-tool ' + (extraClass || ''), 'aria-label': label, title: label, html: ICONS[name] || '', onclick: onclick });
  }

  /** Files and product data, fetched once per product per page view (force: fetch again, e.g. for fresh signed links). */
  function fetchProduct(productId, force) {
    if (force) delete cache[productId];
    if (!cache[productId]) {
      var body = new URLSearchParams({ action: 'shopglut_preview_files', product_id: String(productId) });
      cache[productId] = fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (!json || !json.success) throw new Error((json && json.data && json.data.message) || 'error');
          emit('response', json.data);
          return json.data;
        })
        .catch(function (e) { delete cache[productId]; throw e; });
    }
    return cache[productId];
  }

  /* ── Built-in renderers ───────────────────────────────────────────── */

  registerRenderer('google', function (ctx) {
    if (cfg.sitePublic === 'no') {
      // Google's viewer downloads the file itself, so it cannot reach a local / private site.
      ctx.el.innerHTML = '';
      ctx.viewer.setLoading(false);
      ctx.el.appendChild(el('div', { class: 'sgfp-notice' }, [
        el('p', { text: t.notPublic || '' }),
        ctx.file.open_url ? el('a', { class: 'sgfp-btn sgfp-btn-button', href: ctx.file.open_url, target: '_blank', rel: 'noopener', text: t.download || 'Open' }) : null,
      ]));
      return;
    }
    var src = ctx.file.service === 'microsoft' && ctx.file.group !== 'pdf'
      ? 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(ctx.file.url)
      : 'https://docs.google.com/gview?embedded=true&url=' + encodeURIComponent(ctx.file.url);
    var frame;
    function load() {
      ctx.viewer.setLoading(true);
      ctx.el.innerHTML = '';
      frame = el('iframe', { class: 'sgfp-frame', src: src + (src.indexOf('officeapps') > -1 ? '' : '&_=' + Date.now()), title: ctx.file.label, allow: 'fullscreen', referrerpolicy: 'no-referrer' });
      frame.addEventListener('load', function () { ctx.viewer.setLoading(false); });
      ctx.el.appendChild(frame);
      ctx.viewer.watchSlow(load);
    }
    ctx.viewer.addTool(iconButton('reload', t.reload || 'Reload', load));
    load();
  });

  // PDFs: the browser's own viewer, no third party and works on localhost.
  registerRenderer('native', function (ctx) {
    var frame;
    function load() {
      ctx.viewer.setLoading(true);
      ctx.el.innerHTML = '';
      frame = el('iframe', { class: 'sgfp-frame', src: ctx.file.url + (ctx.file.url.indexOf('#') < 0 ? '#toolbar=0&navpanes=0' : ''), title: ctx.file.label });
      frame.addEventListener('load', function () { ctx.viewer.setLoading(false); });
      ctx.el.appendChild(frame);
      ctx.viewer.watchSlow(load);
    }
    ctx.viewer.addTool(iconButton('reload', t.reload || 'Reload', load));
    load();
  });

  /* ── PDF with a page limit ── */

  // The browser's own PDF viewer cannot stop after a page, so limited previews are drawn with the
  // bundled PDF.js (loaded only when such a preview is opened).
  var pdfLib = null;
  function loadPdfLib() {
    if (!pdfLib) {
      var dir = cfg.vendorUrl + 'pdfjs/';
      var ver = '?ver=' + (cfg.pdfVer || '1');
      pdfLib = import(dir + 'pdf.min.js' + ver).then(function (lib) {
        lib.GlobalWorkerOptions.workerSrc = dir + 'pdf.worker.min.js' + ver;
        return lib;
      }).catch(function (e) { pdfLib = null; throw e; });
    }
    return pdfLib;
  }

  registerRenderer('pdfpages', function (ctx) {
    var task = null;
    var watcher = null;
    var sizer = null;
    var closed = false;

    function cleanup() {
      closed = true;
      if (watcher) watcher.disconnect();
      if (sizer) sizer.disconnect();
      if (task) task.destroy();
    }

    ctx.viewer.setLoading(true);
    var data = fetch(ctx.file.url, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error('http ' + r.status);
      return r.arrayBuffer();
    });

    return Promise.all([loadPdfLib(), data]).then(function (loaded) {
      if (!ctx.viewer.alive()) return cleanup;
      task = loaded[0].getDocument({ data: loaded[1], isEvalSupported: false, enableXfa: false, useWasm: false, wasmUrl: cfg.vendorUrl + 'pdfjs/' });
      return task.promise.then(function (pdf) {
        var total = pdf.numPages;
        var shown = Math.min(ctx.file.limit || total, total);
        return pdf.getPage(1).then(function (first) {
          if (closed || !ctx.viewer.alive()) return cleanup;
          var size = first.getViewport({ scale: 1 });
          var boxes = [];
          ctx.el.classList.add('sgfp-pdf');
          ctx.el.setAttribute('tabindex', '0');

          function draw(box) {
            if (box.sgfpDrawn) return;
            box.sgfpDrawn = true;
            pdf.getPage(box.sgfpPage).then(function (page) {
              if (closed) return null;
              var base = page.getViewport({ scale: 1 });
              var ratio = Math.min(window.devicePixelRatio || 1, 2);
              var view = page.getViewport({ scale: ((box.clientWidth || 600) / base.width) * ratio });
              var canvas = document.createElement('canvas');
              canvas.width = Math.floor(view.width);
              canvas.height = Math.floor(view.height);
              canvas.setAttribute('role', 'img');
              canvas.setAttribute('aria-label', String(box.sgfpPage));
              box.style.aspectRatio = base.width + ' / ' + base.height;
              return page.render({ canvasContext: canvas.getContext('2d'), viewport: view, canvas: canvas }).promise.then(function () {
                box.innerHTML = '';
                box.appendChild(canvas);
              });
            }).catch(function (e) {
              box.sgfpDrawn = false;
              if (!closed) console.error('[ShopGlut files] PDF page ' + box.sgfpPage, e); // eslint-disable-line no-console
            });
          }

          for (var n = 1; n <= shown; n++) {
            var box = el('div', { class: 'sgfp-pdf-page' });
            box.sgfpPage = n;
            box.style.aspectRatio = size.width + ' / ' + size.height;
            ctx.el.appendChild(box);
            boxes.push(box);
          }

          watcher = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) draw(entry.target); });
          }, { root: ctx.el, rootMargin: '400px 0px' });
          var watch = function () { boxes.forEach(function (b) { watcher.unobserve(b); watcher.observe(b); }); };
          watch();

          // Draw again when the pages get clearly wider (full screen, rotated phone), so they stay sharp.
          var width = boxes[0].clientWidth;
          if (window.ResizeObserver) {
            sizer = new ResizeObserver(function () {
              if (boxes[0].clientWidth > width + 60) {
                width = boxes[0].clientWidth;
                boxes.forEach(function (b) { b.sgfpDrawn = false; });
                watch();
              }
            });
            sizer.observe(boxes[0]);
          }

          if (shown < total) {
            ctx.viewer.after.appendChild(el('p', { class: 'sgfp-pdf-note', text: (t.firstPages || '%1$d / %2$d').replace('%1$d', shown).replace('%2$d', total) }));
          }
          ctx.viewer.setLoading(false);
          return cleanup;
        });
      });
    });
  });

  /* ── Local renderers: the browser reads the file itself (no third-party service) ── */

  var scripts = {};
  function loadScript(name) {
    if (!scripts[name]) {
      scripts[name] = new Promise(function (resolve, reject) {
        var s = document.createElement('script');
        s.src = cfg.vendorUrl + name + '?ver=' + (cfg.vendorVer || '1');
        s.onload = resolve;
        s.onerror = function () { delete scripts[name]; reject(new Error('script')); };
        document.head.appendChild(s);
      });
    }
    return scripts[name];
  }

  function fetchFile(ctx, type) {
    return fetch(ctx.file.url, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error('http ' + r.status);
      return type === 'text' ? r.text() : r.arrayBuffer();
    });
  }

  /** HTML made from a document, without scripts, handlers or unsafe links (parsed where nothing runs). */
  function clean(html) {
    var doc = document.implementation.createHTMLDocument('');
    doc.body.innerHTML = html;
    Array.prototype.forEach.call(doc.body.querySelectorAll('script,style,iframe,object,embed,form,link,meta'), function (n) { n.remove(); });
    Array.prototype.forEach.call(doc.body.querySelectorAll('*'), function (n) {
      Array.prototype.slice.call(n.attributes).forEach(function (a) {
        if (/^on/i.test(a.name) || a.name === 'id' || (/^(href|src|xlink:href)$/i.test(a.name) && !/^(https?:|mailto:|tel:|#|data:image\/(png|jpe?g|gif|webp|bmp);)/i.test(a.value.trim()))) n.removeAttribute(a.name);
      });
      if (n.tagName === 'A') { n.target = '_blank'; n.rel = 'noopener nofollow'; }
    });
    var out = document.createDocumentFragment();
    while (doc.body.firstChild) out.appendChild(document.importNode(doc.body.removeChild(doc.body.firstChild), true));
    return out;
  }

  function localRenderer(prepare) {
    return function (ctx) {
      ctx.viewer.setLoading(true);
      var box = el('div', { class: 'sgfp-local' });
      prepare(ctx, box).then(function () {
        if (!ctx.viewer.alive()) return;
        ctx.el.innerHTML = '';
        ctx.el.appendChild(box);
        ctx.viewer.setLoading(false);
      }).catch(function (e) {
        console.error('[ShopGlut files] local preview failed', e); // eslint-disable-line no-console
        ctx.viewer.showError();
      });
    };
  }

  registerRenderer('localdoc', localRenderer(function (ctx, box) {
    return Promise.all([loadScript('mammoth.browser.min.js'), fetchFile(ctx)]).then(function (r) {
      return window.mammoth.convertToHtml({ arrayBuffer: r[1] });
    }).then(function (res) {
      box.className = 'sgfp-local sgfp-local-doc';
      box.appendChild(clean(res.value));
    });
  }));

  registerRenderer('localsheet', localRenderer(function (ctx, box) {
    var isCsv = ctx.file.ext === 'csv';
    return Promise.all([loadScript('xlsx.full.min.js'), fetchFile(ctx, isCsv ? 'text' : '')]).then(function (r) {
      var wb = isCsv ? window.XLSX.read(r[1], { type: 'string' }) : window.XLSX.read(r[1], { type: 'array' });
      box.className = 'sgfp-local sgfp-local-sheet';
      var panes = [];
      var tabs = el('div', { class: 'sgfp-sheet-tabs' });
      wb.SheetNames.forEach(function (name, i) {
        var pane = el('div', { class: 'sgfp-sheet-pane' }, [clean(window.XLSX.utils.sheet_to_html(wb.Sheets[name], { header: '', footer: '', editable: false }))]);
        pane.hidden = i !== 0;
        panes.push(pane);
        if (wb.SheetNames.length > 1) {
          tabs.appendChild(el('button', { type: 'button', class: 'sgfp-sheet-tab' + (i === 0 ? ' is-active' : ''), text: name, onclick: function () {
            panes.forEach(function (p, j) { p.hidden = j !== i; });
            Array.prototype.forEach.call(tabs.children, function (b, j) { b.classList.toggle('is-active', j === i); });
          } }));
        }
      });
      if (wb.SheetNames.length > 1) box.appendChild(tabs);
      panes.forEach(function (p) { box.appendChild(p); });
    });
  }));

  registerRenderer('localtext', localRenderer(function (ctx, box) {
    return fetchFile(ctx, 'text').then(function (text) {
      box.className = 'sgfp-local sgfp-local-text';
      box.appendChild(el('pre', { text: text }));
    });
  }));

  registerRenderer('image', function (ctx) {
    ctx.viewer.setLoading(true);
    var img = el('img', { class: 'sgfp-image', src: ctx.file.url, alt: ctx.file.label, draggable: 'false' });
    img.addEventListener('load', function () { ctx.viewer.setLoading(false); });
    img.addEventListener('error', function () { ctx.viewer.showError(); });
    img.addEventListener('click', function () { ctx.el.classList.toggle('sgfp-zoomed'); });
    ctx.el.classList.add('sgfp-image-wrap');
    ctx.el.appendChild(img);
  });

  function media(tag) {
    return function (ctx) {
      var node = el(tag, { class: 'sgfp-media sgfp-' + tag, src: ctx.file.url, controls: true, preload: 'metadata', controlslist: 'nodownload', playsinline: true });
      node.addEventListener('error', function () { ctx.viewer.showError(); });
      ctx.el.classList.add('sgfp-media-wrap');
      ctx.el.appendChild(node);
      return function () { try { node.pause(); node.removeAttribute('src'); node.load(); } catch (e) { /* ignore */ } };
    };
  }
  registerRenderer('video', media('video'));
  registerRenderer('audio', media('audio'));

  /* ── Viewer (toolbar + canvas), used inline and in the popup ───────── */

  function Viewer(host, opts) {
    this.host = host;
    this.opts = opts || {};
    this.cleanup = null;
    this.token = 0;
    this.slowTimer = null;
    this.root = el('div', { class: 'sgfp-viewer' });
    this.title = el('div', { class: 'sgfp-title' });
    this.tools = el('div', { class: 'sgfp-tools' });
    this.toolbar = el('div', { class: 'sgfp-toolbar' }, [this.title, this.tools]);
    this.canvas = el('div', { class: 'sgfp-canvas' });
    this.overlay = el('div', { class: 'sgfp-overlay', hidden: true });
    this.after = el('div', { class: 'sgfp-after' });
    this.body = el('div', { class: 'sgfp-body' }, [this.canvas, this.overlay]);
    this.root.appendChild(this.toolbar);
    this.root.appendChild(this.body);
    this.root.appendChild(this.after);
    host.appendChild(this.root);
  }

  Viewer.prototype.setLoading = function (on) {
    clearTimeout(this.slowTimer);
    if (!on) { this.overlay.hidden = true; this.overlay.innerHTML = ''; return; }
    this.overlay.hidden = false;
    this.overlay.innerHTML = '';
    this.overlay.appendChild(el('div', { class: 'sgfp-spinner', 'aria-hidden': 'true' }));
    this.overlay.appendChild(el('p', { text: t.loading || 'Loading…', role: 'status' }));
  };

  /** After the timeout, offer a reload while the file is still loading. */
  Viewer.prototype.watchSlow = function (reload) {
    var self = this;
    clearTimeout(this.slowTimer);
    this.slowTimer = setTimeout(function () {
      if (self.overlay.hidden) return;
      self.overlay.appendChild(el('p', { class: 'sgfp-slow', text: t.slow || '' }));
      self.overlay.appendChild(el('button', { type: 'button', class: 'sgfp-btn sgfp-btn-button', text: t.reload || 'Reload', onclick: reload }));
    }, (cfg.timeout || 12) * 1000);
  };

  Viewer.prototype.showError = function (message) {
    clearTimeout(this.slowTimer);
    this.overlay.hidden = false;
    this.overlay.innerHTML = '';
    this.overlay.appendChild(el('p', { class: 'sgfp-error', text: message || t.error || 'Error' }));
    if (this.file && this.file.open_url && cfg.showOpenLink === 'yes') {
      this.overlay.appendChild(el('a', { class: 'sgfp-btn sgfp-btn-button', href: this.file.open_url, target: '_blank', rel: 'noopener', text: t.open || 'Open' }));
    }
  };

  Viewer.prototype.addTool = function (node, prepend) {
    if (prepend) this.tools.insertBefore(node, this.tools.firstChild); else this.tools.appendChild(node);
    return node;
  };

  Viewer.prototype.unmount = function () {
    clearTimeout(this.slowTimer);
    if (typeof this.cleanup === 'function') { try { this.cleanup(); } catch (e) { /* ignore */ } }
    this.cleanup = null;
    if (this.file) emit('unmount', { file: this.file, viewer: this });
    this.canvas.innerHTML = '';
    this.canvas.className = 'sgfp-canvas';
    this.tools.innerHTML = '';
    // A fresh notes area per file: a late renderer may still hold the old (detached) one.
    var after = el('div', { class: 'sgfp-after' });
    this.root.replaceChild(after, this.after);
    this.after = after;
    this.setLoading(false);
  };

  Viewer.prototype.show = function (file, response) {
    var self = this;
    var token = ++this.token;
    this.unmount();
    this.file = file;
    this.response = response;
    this.root.setAttribute('data-renderer', file.renderer);
    this.root.setAttribute('data-group', file.group);
    this.title.textContent = file.label;

    if (file.open_url && cfg.showOpenLink === 'yes') {
      this.addTool(el('a', { class: 'sgfp-tool', href: file.open_url, target: '_blank', rel: 'noopener', 'aria-label': t.open, title: t.open, html: ICONS.open }));
    }
    if (this.root.requestFullscreen) {
      this.addTool(iconButton('full', t.fullscreen || 'Full screen', function () {
        if (document.fullscreenElement) document.exitFullscreen(); else self.root.requestFullscreen().catch(function () {});
      }));
    }
    (this.opts.tools || []).forEach(function (node) { self.addTool(node); });

    var host = el('div', { class: 'sgfp-render' });
    this.canvas.appendChild(host);
    this.setLoading(true);

    // A renderer gets a viewer scoped to this file: once another file is shown, its calls do nothing,
    // so a slow renderer that finishes late cannot touch the new file's toolbar, overlay or notes.
    var alive = function () { return token === self.token; };
    var guard = function (fn) { return function () { if (alive()) return fn.apply(self, arguments); return undefined; }; };
    var scoped = {
      root: this.root,
      canvas: this.canvas,
      tools: this.tools,
      after: this.after,
      file: file,
      response: response,
      alive: alive,
      setLoading: guard(this.setLoading),
      watchSlow: guard(this.watchSlow),
      showError: guard(this.showError),
      addTool: function (node, prepend) { return alive() ? self.addTool(node, prepend) : node; },
    };

    getRenderer(file.renderer).then(function (fn) {
      if (token !== self.token) return;
      if (!fn) { self.showError(t.unsupported); return; }
      self.setLoading(false);
      var ctx = { el: host, file: file, product: response.product, response: response, viewer: scoped, config: cfg };
      try {
        var result = fn(ctx);
        Promise.resolve(result).then(function (cleanup) {
          if (token !== self.token) { if (typeof cleanup === 'function') cleanup(); return; }
          self.cleanup = cleanup;
        }).catch(function (e) {
          console.error('[ShopGlut files] renderer "' + file.renderer + '" failed', e); // eslint-disable-line no-console
          if (token === self.token) self.showError();
        });
      } catch (e) {
        console.error('[ShopGlut files] renderer "' + file.renderer + '" failed', e); // eslint-disable-line no-console
        self.showError();
      }
      emit('mount', { el: host, file: file, viewer: self, response: response });
    });
  };

  /* ── Popup ────────────────────────────────────────────────────────── */

  var modal = null;

  function buildModal() {
    var list = el('ul', { class: 'sgfp-modal-files', role: 'list' });
    var stage = el('div', { class: 'sgfp-modal-stage' });
    var heading = el('h2', { class: 'sgfp-modal-title', id: 'sgfp-modal-title' });
    var closeBtn = iconButton('close', t.close || 'Close', closeModal, 'sgfp-modal-close');
    var prev = iconButton('prev', t.previous || 'Previous', function () { step(-1); }, 'sgfp-prev');
    var next = iconButton('next', t.next || 'Next', function () { step(1); }, 'sgfp-next');
    var dialog = el('div', { class: 'sgfp-dialog', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'sgfp-modal-title', tabindex: '-1' }, [
      el('div', { class: 'sgfp-modal-head' }, [heading, el('div', { class: 'sgfp-modal-nav' }, [prev, next]), closeBtn]),
      el('div', { class: 'sgfp-modal-main' }, [el('aside', { class: 'sgfp-modal-side', 'aria-label': t.files || 'Files' }, [list]), stage]),
    ]);
    var root = el('div', { class: 'sgfp sgfp-modal', hidden: true }, [el('div', { class: 'sgfp-backdrop', onclick: closeModal }), dialog]);
    document.body.appendChild(root);
    modal = { root: root, dialog: dialog, list: list, heading: heading, prev: prev, next: next, viewer: new Viewer(stage), files: [], index: 0, response: null, lastFocus: null };

    root.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closeModal(); }
      else if (e.key === 'ArrowRight' && e.target === dialog) step(1);
      else if (e.key === 'ArrowLeft' && e.target === dialog) step(-1);
      else if (e.key === 'Tab') trapFocus(e, dialog);
    });
    return modal;
  }

  function trapFocus(e, container) {
    var nodes = Array.prototype.filter.call(container.querySelectorAll('a[href],button:not([disabled]),iframe,input,select,textarea,[tabindex]:not([tabindex="-1"])'), function (n) { return n.offsetParent !== null; });
    if (!nodes.length) return;
    var first = nodes[0];
    var last = nodes[nodes.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  function selectInModal(index) {
    var m = modal;
    if (!m.files[index]) return;
    m.index = index;
    Array.prototype.forEach.call(m.list.children, function (li, i) {
      var b = li.firstChild;
      b.setAttribute('aria-current', i === index ? 'true' : 'false');
    });
    m.prev.disabled = index === 0;
    m.next.disabled = index === m.files.length - 1;
    m.viewer.show(m.files[index], m.response);
  }

  function step(dir) {
    if (modal) selectInModal(Math.min(modal.files.length - 1, Math.max(0, modal.index + dir)));
  }

  function fileButton(file) {
    return el('button', { type: 'button', class: 'sgfp-modal-file', 'data-group': file.group }, [
      el('span', { class: 'sgfp-chip sgfp-chip-' + file.group, text: (file.ext || '').toUpperCase().slice(0, 4) }),
      el('span', { class: 'sgfp-modal-file-label', text: file.label }),
    ]);
  }

  function open(productId, key, from) {
    var m = modal || buildModal();
    // The popup sits outside the page design: it takes the accent color of the button that opened it.
    var accent = from ? getComputedStyle(from).getPropertyValue('--sgfp-accent').trim() : '';
    if (accent) m.root.style.setProperty('--sgfp-accent', accent); else m.root.style.removeProperty('--sgfp-accent');
    m.lastFocus = document.activeElement;
    m.root.hidden = false;
    m.root.classList.add('sgfp-loading');
    document.documentElement.classList.add('sgfp-modal-open');
    m.heading.textContent = '';
    m.list.innerHTML = '';
    m.viewer.unmount();
    m.viewer.setLoading(true);
    m.dialog.focus();
    emit('open', { productId: productId });

    return fetchProduct(productId).then(function (response) {
      m.root.classList.remove('sgfp-loading');
      m.response = response;
      m.files = response.files || [];
      m.heading.textContent = response.product ? response.product.name : '';
      m.root.classList.toggle('sgfp-single', m.files.length < 2);
      if (!m.files.length) { m.viewer.showError(t.noFiles); return; }
      m.files.forEach(function (file, i) {
        var b = fileButton(file);
        b.addEventListener('click', function () { selectInModal(i); });
        m.list.appendChild(el('li', {}, [b]));
      });
      var index = 0;
      m.files.forEach(function (f, i) { if (f.key === key) index = i; });
      selectInModal(index);
    }).catch(function () {
      m.root.classList.remove('sgfp-loading');
      m.viewer.showError();
    });
  }

  function closeModal() {
    if (!modal || modal.root.hidden) return;
    if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    modal.viewer.unmount();
    modal.viewer.file = null;
    modal.root.hidden = true;
    document.documentElement.classList.remove('sgfp-modal-open');
    emit('close', {});
    if (modal.lastFocus && modal.lastFocus.focus) modal.lastFocus.focus();
  }

  /* ── Inline sections ──────────────────────────────────────────────── */

  /** Buttons that open an item in a section: file list buttons, or gallery thumbnails. */
  function sectionItems(section) {
    return section.querySelectorAll('.sgfp-file, .sgfp-thumb');
  }

  /** A product image in the gallery, shown without asking the server. */
  function imageItem(btn) {
    var src = btn.getAttribute('data-src');
    return { key: btn.getAttribute('data-key'), label: btn.getAttribute('data-label') || '', ext: (src.split('?')[0].split('.').pop() || '').toLowerCase(), group: 'image', renderer: 'image', url: src, open_url: btn.getAttribute('data-zoom') || src, size: '' };
  }

  function sectionOpen(section, key) {
    var productId = section.getAttribute('data-sgfp-product');
    if (section.getAttribute('data-mode') !== 'inline') { open(productId, key, section); return; }
    var stage = section.querySelector('.sgfp-stage');
    if (!stage) return;
    stage.hidden = false;
    if (!section._sgfpViewer) {
      section._sgfpViewer = new Viewer(stage);
      if (section.classList.contains('sgfp-gallery')) galleryNav(section, stage);
    }
    var viewer = section._sgfpViewer;
    var btn = null;
    Array.prototype.forEach.call(sectionItems(section), function (b) {
      var on = b.getAttribute('data-key') === key;
      if (on) btn = b;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    if (section._sgfpUpdate) section._sgfpUpdate();
    if (btn && section.classList.contains('sgfp-gallery')) galleryInfo(section, btn);
    if (btn && btn.scrollIntoView && section.classList.contains('sgfp-gallery') && section._sgfpTouched) btn.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    if (btn && btn.hasAttribute('data-src')) {
      var pid = parseInt(productId, 10);
      viewer.show(imageItem(btn), { product: { id: pid }, files: [] });
      section._sgfpOpenUrl = btn.getAttribute('data-zoom') || btn.getAttribute('data-src');
      return;
    }
    viewer.setLoading(true);
    fetchProduct(productId).then(function (response) {
      var file = null;
      (response.files || []).forEach(function (f) { if (f.key === key) file = f; });
      if (!file) { viewer.showError(t.noFiles); return; }
      section._sgfpOpenUrl = file.open_url || '';
      viewer.show(file, response);
    }).catch(function () { viewer.showError(); });
  }

  /** Caption, progress bar and action buttons of a gallery (the templates choose which to show). */
  function galleryInfo(section, btn) {
    var items = Array.prototype.slice.call(sectionItems(section));
    var idx = items.indexOf(btn);
    var title = section.querySelector('.sgfp-g-title');
    var meta = section.querySelector('.sgfp-g-meta');
    var bar = section.querySelector('.sgfp-g-progress i');
    if (title) title.textContent = btn.getAttribute('data-label') || btn.getAttribute('title') || '';
    if (meta) meta.textContent = (btn.getAttribute('data-meta') || '') + (items.length > 1 ? '  ·  ' + (idx + 1) + ' / ' + items.length : '');
    if (bar) bar.style.width = (items.length ? ((idx + 1) / items.length) * 100 : 0) + '%';
    section._sgfpOpenUrl = btn.getAttribute('data-zoom') || '';
  }

  /** Previous / next arrows over the gallery viewer. */
  function galleryNav(section, stage) {
    var step = function (dir) {
      var items = Array.prototype.slice.call(sectionItems(section));
      var cur = items.findIndex(function (b) { return b.getAttribute('aria-pressed') === 'true'; });
      var next = items[(cur + dir + items.length) % items.length];
      section._sgfpTouched = true;
      if (next) sectionOpen(section, next.getAttribute('data-key'));
    };
    if (sectionItems(section).length < 2) return;
    // Counter and dots (shown by the slider templates).
    var count = el('span', { class: 'sgfp-gallery-count' });
    var dots = el('div', { class: 'sgfp-gallery-dots' });
    Array.prototype.forEach.call(sectionItems(section), function (b) {
      dots.appendChild(el('button', { type: 'button', class: 'sgfp-dot', 'data-key': b.getAttribute('data-key'), 'aria-label': b.getAttribute('data-label') || b.getAttribute('title') || '', onclick: function () { section._sgfpTouched = true; sectionOpen(section, b.getAttribute('data-key')); } }));
    });
    section._sgfpUpdate = function () {
      var items = Array.prototype.slice.call(sectionItems(section));
      var cur = items.findIndex(function (b) { return b.getAttribute('aria-pressed') === 'true'; });
      count.textContent = (cur + 1) + ' / ' + items.length;
      Array.prototype.forEach.call(dots.children, function (d, i) { d.classList.toggle('is-active', i === cur); });
    };
    stage.appendChild(count);
    stage.appendChild(dots);
    stage.appendChild(el('div', { class: 'sgfp-gallery-nav' }, [
      iconButton('prev', t.previous || 'Previous', function () { step(-1); }, 'sgfp-gallery-prev'),
      iconButton('next', t.next || 'Next', function () { step(1); }, 'sgfp-gallery-next'),
    ]));
    section.addEventListener('keydown', function (e) {
      if (e.target.closest('.sgfp-thumbs') && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) { e.preventDefault(); step(e.key === 'ArrowRight' ? 1 : -1); }
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-sgfp-open="modal"]');
    if (btn) {
      e.preventDefault();
      e.stopPropagation();
      open(btn.getAttribute('data-sgfp-product'), btn.getAttribute('data-sgfp-file') || '', btn);
      return;
    }
    var act = e.target.closest && e.target.closest('.sgfp-g-act');
    if (act) {
      var gsec = act.closest('.sgfp-gallery');
      if (act.getAttribute('data-act') === 'full') {
        var root = gsec._sgfpViewer && gsec._sgfpViewer.root;
        if (root && root.requestFullscreen) root.requestFullscreen().catch(function () {});
      } else if (gsec._sgfpOpenUrl) {
        window.open(gsec._sgfpOpenUrl, '_blank', 'noopener');
      }
      return;
    }
    var file = e.target.closest && e.target.closest('.sgfp-section .sgfp-file, .sgfp-section .sgfp-thumb');
    if (file) {
      e.preventDefault();
      var sec = file.closest('.sgfp-section');
      sec._sgfpTouched = true;
      sectionOpen(sec, file.getAttribute('data-key'));
    }
  }, true);

  /** Fetch the file list ahead of the click: on hover / focus of a preview button. */
  var asked = {};
  function prefetch(e) {
    var btn = e.target.closest && e.target.closest('[data-sgfp-open="modal"], .sgfp-section');
    var id = btn && btn.getAttribute('data-sgfp-product');
    if (!id || asked[id]) return;
    asked[id] = true; // Once, also when it fails.
    fetchProduct(id).catch(function () {});
  }
  document.addEventListener('pointerover', prefetch, { passive: true });
  document.addEventListener('focusin', prefetch);

  /** Inline sections open their first file when they first become visible (e.g. when the tab is shown). */
  function autoOpen() {
    var sections = document.querySelectorAll('.sgfp-section[data-mode="inline"]');
    if (!sections.length) return;
    // The file list is small: fetch it while the page is idle so the tab opens fast.
    var warm = function () { Array.prototype.forEach.call(sections, function (s) { fetchProduct(s.getAttribute('data-sgfp-product')).catch(function () {}); }); };
    if (window.requestIdleCallback) window.requestIdleCallback(warm, { timeout: 3000 }); else setTimeout(warm, 1500);
    var first = function (section) {
      if (section._sgfpAuto) return;
      section._sgfpAuto = true;
      var b = section.querySelector('.sgfp-file, .sgfp-thumb');
      if (b) sectionOpen(section, b.getAttribute('data-key'));
    };
    if (!('IntersectionObserver' in window)) { Array.prototype.forEach.call(sections, first); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { io.unobserve(entry.target); first(entry.target); }
      });
    }, { rootMargin: '200px' });
    Array.prototype.forEach.call(sections, function (s) { io.observe(s); });
  }

  // A chosen variation shows its picture in the gallery that replaces the product pictures.
  if (window.jQuery) {
    window.jQuery(document).on('found_variation', 'form.variations_form', function (e, variation) {
      var page = e.target.closest('.product') || document;
      var section = page.querySelector('.sgfp-gallery');
      if (!section || !variation.image_id) return;
      var btn = section.querySelector('[data-key="img-' + parseInt(variation.image_id, 10) + '"]');
      if (btn) { sectionOpen(section, btn.getAttribute('data-key')); return; }
      var img = variation.image || {};
      if (!img.src || !section._sgfpViewer) return;
      Array.prototype.forEach.call(sectionItems(section), function (b) { b.setAttribute('aria-pressed', 'false'); });
      section._sgfpViewer.show({ key: '', label: img.alt || '', ext: '', group: 'image', renderer: 'image', url: img.src, open_url: img.full_src || img.src }, { product: {}, files: [] });
    });
  }

  var api = {
    apiVersion: cfg.apiVersion || 1,
    config: cfg,
    registerRenderer: registerRenderer,
    getRenderer: getRenderer,
    renderers: renderers,
    on: on,
    emit: emit,
    open: open,
    close: closeModal,
    fetchProduct: fetchProduct,
    Viewer: Viewer,
    el: el,
    iconButton: iconButton,
    icons: ICONS,
  };
  window.shopglutFileViewer = api;

  var queue = window.shopglutFileViewerReady || [];
  window.shopglutFileViewerReady = { push: function (fn) { try { fn(api); } catch (e) { console.error(e); } } }; // eslint-disable-line no-console
  queue.forEach(function (fn) { window.shopglutFileViewerReady.push(fn); });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', autoOpen); else autoOpen();
})();
