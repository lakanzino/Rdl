/**
 * کشوی منوی موبایل: باز/بسته‌شدن نرم، Esc، قفل اسکرول و فوکوس.
 */
(function () {
	'use strict';

	var burger = document.getElementById('dlc-burger');
	var drawer = document.getElementById('dlc-drawer');
	if (!burger || !drawer) {
		return;
	}

	var panel = drawer.querySelector('.dlc-drawer__panel');
	var body = document.body;
	var lastFocus = null;
	var closeTimer = null;

	function isOpen() {
		return drawer.hasAttribute('data-open');
	}

	function open() {
		window.clearTimeout(closeTimer);
		lastFocus = document.activeElement;
		drawer.hidden = false;
		// یک فریم صبر می‌کنیم تا transition از حالت بسته شروع شود.
		window.requestAnimationFrame(function () {
			drawer.setAttribute('data-open', '');
			body.classList.add('dlc-drawer-open');
			burger.setAttribute('aria-expanded', 'true');
			burger.classList.add('is-open');
			if (panel) {
				var first = panel.querySelector('.dlc-drawer__link');
				if (first) {
					first.focus({ preventScroll: true });
				}
			}
		});
	}

	function close() {
		if (!isOpen()) {
			return;
		}
		drawer.removeAttribute('data-open');
		body.classList.remove('dlc-drawer-open');
		burger.setAttribute('aria-expanded', 'false');
		burger.classList.remove('is-open');

		closeTimer = window.setTimeout(function () {
			drawer.hidden = true;
		}, 420); // هم‌زمان با مدت انیمیشن CSS

		if (lastFocus && typeof lastFocus.focus === 'function') {
			lastFocus.focus({ preventScroll: true });
		}
	}

	burger.addEventListener('click', function () {
		if (isOpen()) {
			close();
		} else {
			open();
		}
	});

	drawer.addEventListener('click', function (event) {
		if (event.target.closest('[data-dlc-close]')) {
			close();
		}
	});

	document.addEventListener('keydown', function (event) {
		if (!isOpen()) {
			return;
		}
		if (event.key === 'Escape') {
			close();
			return;
		}
		// تله‌ی فوکوس داخل پنل
		if (event.key === 'Tab' && panel) {
			var items = panel.querySelectorAll('a[href], button:not([disabled])');
			if (!items.length) {
				return;
			}
			var first = items[0];
			var last = items[items.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	// اگر صفحه بزرگ شد (چرخش گوشی/تبلت)، کشو بسته شود.
	window.addEventListener('resize', function () {
		if (window.innerWidth > 921 && isOpen()) {
			close();
		}
	});
})();
