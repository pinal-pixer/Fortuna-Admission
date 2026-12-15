/**
 * YouTube facade — see inc/youtube-facade.php.
 * Loads the real YouTube iframe only on demand and unloads it when the
 * Spectra modal it lives in is closed (stops playback).
 */
(function () {
	'use strict';

	var FACADE = '.fa-yt-facade';

	function load(btn) {
		var id = btn.getAttribute('data-yt-id');
		if (!id || !btn.parentNode) return;

		var params = 'autoplay=1&rel=0&playsinline=1';
		var start = btn.getAttribute('data-yt-start');
		if (start) params += '&start=' + parseInt(start, 10);

		var iframe = document.createElement('iframe');
		iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?' + params;
		iframe.title = btn.getAttribute('data-yt-title') || 'YouTube video';
		iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		iframe.setAttribute('allowfullscreen', '');
		iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
		iframe.className = 'fa-yt-iframe';
		iframe.faFacade = btn;

		btn.parentNode.replaceChild(iframe, btn);
	}

	function unload(iframe) {
		if (iframe.faFacade && iframe.parentNode) {
			iframe.parentNode.replaceChild(iframe.faFacade, iframe);
		}
	}

	// Direct click on the thumbnail.
	document.addEventListener('click', function (e) {
		var btn = e.target && e.target.closest ? e.target.closest(FACADE) : null;
		if (btn) {
			e.preventDefault();
			load(btn);
		}
	});

	// Spectra modal: load when opened, unload when closed.
	function sync(popup) {
		if (popup.classList.contains('active')) {
			var btn = popup.querySelector(FACADE);
			if (btn) load(btn);
		} else {
			var frames = popup.querySelectorAll('iframe.fa-yt-iframe');
			for (var i = 0; i < frames.length; i++) unload(frames[i]);
		}
	}

	var popups = document.querySelectorAll('.uagb-modal-popup');
	for (var i = 0; i < popups.length; i++) {
		(function (popup) {
			if (!popup.querySelector(FACADE)) return;
			new MutationObserver(function () { sync(popup); })
				.observe(popup, { attributes: true, attributeFilter: ['class'] });
			// In case the modal was opened before this script ran.
			if (popup.classList.contains('active')) sync(popup);
		})(popups[i]);
	}
})();
