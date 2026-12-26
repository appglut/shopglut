/* Custom Fields: open gallery pictures large on the page. */
(function () {
	'use strict';
	document.addEventListener('click', function (e) {
		var link = e.target.closest('.sgcf-gallery a');
		if (!link || e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement) { return; }
		e.preventDefault();
		var links = Array.prototype.slice.call(link.parentElement.querySelectorAll('a')), at = links.indexOf(link);
		var box = document.createElement('dialog'), img = document.createElement('img'), close = document.createElement('button');
		box.className = 'sgcf-zoom';
		close.type = 'button'; close.textContent = '×'; close.setAttribute('aria-label', 'Close');
		function show(i) { at = (i + links.length) % links.length; img.src = links[at].href; img.alt = (links[at].querySelector('img') || {}).alt || ''; }
		box.append(img, close);
		box.addEventListener('click', function (ev) { if (ev.target === img && links.length > 1) { show(at + 1); } else { box.close(); } });
		box.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowRight') { show(at + 1); } if (ev.key === 'ArrowLeft') { show(at - 1); } });
		box.addEventListener('close', function () { box.remove(); link.focus(); });
		document.body.append(box);
		show(at);
		box.showModal();
	});
})();
