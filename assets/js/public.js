/**
 * Public EPK helpers: copy bios and trigger the browser print dialog.
 */
(function () {
	'use strict';

	function copyText(text, button) {
		var done = function () {
			var original = button.getAttribute('data-label') || button.textContent;
			button.setAttribute('data-label', original);
			button.textContent = (window.wpEpkPublic && window.wpEpkPublic.copied) || 'Copied';
			window.setTimeout(function () {
				button.textContent = original;
			}, 1600);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(function () {
				fallbackCopy(text, done);
			});
			return;
		}
		fallbackCopy(text, done);
	}

	function fallbackCopy(text, done) {
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.position = 'absolute';
		area.style.left = '-9999px';
		document.body.appendChild(area);
		area.select();
		try {
			document.execCommand('copy');
			done();
		} catch (e) {
			// Leave the button label unchanged if copying is unavailable.
		}
		document.body.removeChild(area);
	}

	document.addEventListener('click', function (event) {
		var copyBtn = event.target.closest('.epk-copy');
		if (copyBtn) {
			event.preventDefault();
			var target = document.getElementById(copyBtn.getAttribute('data-copy-target'));
			if (target) {
				copyText(target.innerText || target.textContent || '', copyBtn);
			}
			return;
		}

		var printBtn = event.target.closest('.epk-print');
		if (printBtn) {
			event.preventDefault();
			window.print();
		}
	});
})();
