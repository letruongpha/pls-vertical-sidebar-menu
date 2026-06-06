(function () {
	'use strict';

	var root = document.getElementById('pls-vsm-root');
	if (!root) {
		return;
	}

	var sidebar = root.querySelector('.pls-vsm-sidebar');
	var sidebarToggle = root.querySelector('.pls-vsm-toggle');
	var toggleIcon = sidebarToggle ? sidebarToggle.querySelector('i') : null;
	var mobileFab = root.querySelector('.pls-vsm-mobile-fab');
	var mobilePanel = root.querySelector('.pls-vsm-mobile-panel');
	var mobileOverlay = root.querySelector('.pls-vsm-mobile-overlay');
	var mobileClose = root.querySelector('.pls-vsm-mobile-close');
	var body = document.body;
	var clockNodes = root.querySelectorAll('[data-pls-vsm-clock]');
	var lastFocusedElement = null;

	var STORAGE_KEY = 'pls_vsm_sidebar_collapsed';

	function readStoredCollapsed() {
		try {
			return window.localStorage.getItem(STORAGE_KEY);
		} catch (e) {
			return null;
		}
	}

	function writeStoredCollapsed(collapsed) {
		try {
			window.localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
		} catch (e) {
			/* storage unavailable — ignore */
		}
	}

	function resolveInitialExpanded() {
		var stored = readStoredCollapsed();
		if (stored === '1') { return false; }
		if (stored === '0') { return true; }
		var defaultCollapsed = root.getAttribute('data-default-collapsed') === '1';
		return !defaultCollapsed;
	}

	function setSidebarExpanded(expanded) {
		if (!sidebar || !sidebarToggle) {
			return;
		}

		sidebar.classList.toggle('is-expanded', expanded);
		sidebar.classList.toggle('is-collapsed', !expanded);
		sidebarToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		sidebarToggle.setAttribute(
			'aria-label',
			expanded ? sidebarToggle.dataset.collapseLabel : sidebarToggle.dataset.expandLabel
		);

		if (toggleIcon) {
			toggleIcon.className = expanded ? 'icon-angle-left' : 'icon-angle-right';
		}

		writeStoredCollapsed(!expanded);
	}

	function setMobileOpen(open) {
		if (!mobileFab || !mobilePanel || !mobileOverlay) {
			return;
		}

		if (open) {
			lastFocusedElement = document.activeElement;
		}

		body.classList.toggle('pls-vsm-mobile-open', open);
		mobileFab.setAttribute('aria-expanded', open ? 'true' : 'false');
		mobileOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
		mobilePanel.setAttribute('aria-hidden', open ? 'false' : 'true');

		if (open) {
			window.setTimeout(function () {
				if (mobileClose) {
					mobileClose.focus();
					return;
				}
				mobilePanel.focus();
			}, 20);
		} else if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
			lastFocusedElement.focus();
		}
	}

	if (sidebarToggle) {
		sidebarToggle.addEventListener('click', function () {
			setSidebarExpanded(!sidebar.classList.contains('is-expanded'));
		});
	}

	if (mobileFab) {
		mobileFab.addEventListener('click', function () {
			setMobileOpen(true);
		});
	}

	if (mobileOverlay) {
		mobileOverlay.addEventListener('click', function () {
			setMobileOpen(false);
		});
	}

	if (mobileClose) {
		mobileClose.addEventListener('click', function () {
			setMobileOpen(false);
		});
	}

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			var openToggle = root.querySelector('.pls-vsm-submenu-toggle[aria-expanded="true"]');
			if (openToggle) {
				openToggle.setAttribute('aria-expanded', 'false');
				var openLi = openToggle.closest('li');
				if (openLi) { openLi.classList.remove('pls-vsm-submenu-open'); }
				return;
			}
			setMobileOpen(false);
			return;
		}

		if (event.key !== 'Tab' || !body.classList.contains('pls-vsm-mobile-open') || !mobilePanel) {
			return;
		}

		var focusableElements = mobilePanel.querySelectorAll(
			'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
		);

		if (!focusableElements.length) {
			event.preventDefault();
			mobilePanel.focus();
			return;
		}

		var first = focusableElements[0];
		var last = focusableElements[focusableElements.length - 1];

		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	});

	function getTimezoneDate(nowUtc, offsetMinutes) {
		return new Date(nowUtc + offsetMinutes * 60000);
	}

	function formatTwoDigits(value) {
		return String(value).padStart(2, '0');
	}

	function getClockTimeString(dateObj) {
		return [
			formatTwoDigits(dateObj.getUTCHours()),
			formatTwoDigits(dateObj.getUTCMinutes()),
			formatTwoDigits(dateObj.getUTCSeconds())
		].join(':');
	}

	function updateClock() {
		if (!clockNodes.length) {
			return;
		}

		var offsetMinutes = 0;
		if (typeof window.PLSVerticalMenuData === 'object' && window.PLSVerticalMenuData !== null) {
			offsetMinutes = parseInt(window.PLSVerticalMenuData.timezoneOffsetMinutes, 10);
			if (Number.isNaN(offsetMinutes)) {
				offsetMinutes = 0;
			}
		}

		var now = new Date();
		var utcTimestamp = now.getTime() + now.getTimezoneOffset() * 60000;
		var wpDate = getTimezoneDate(utcTimestamp, offsetMinutes);
		var timeText = getClockTimeString(wpDate);

		clockNodes.forEach(function (node) {
			node.textContent = timeText;
		});
	}

	var submenuBehavior = root.getAttribute('data-submenu-behavior') === 'multiple' ? 'multiple' : 'single';
	var submenuToggles = root.querySelectorAll('.pls-vsm-submenu-toggle');

	function wireSubmenu(toggle) {
		var subId = toggle.getAttribute('data-pls-vsm-subid');
		var li = toggle.closest('li');
		var sub = li ? li.querySelector('.sub-menu') : null;
		if (sub && subId && !sub.id) {
			sub.id = subId;
		}

		function setOpen(open) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (li) {
				li.classList.toggle('pls-vsm-submenu-open', open);
			}
		}

		function toggleOpen() {
			var willOpen = toggle.getAttribute('aria-expanded') !== 'true';
			if (willOpen && submenuBehavior === 'single') {
				var parentList = li ? li.parentElement : null;
				submenuToggles.forEach(function (other) {
					if (other === toggle) {
						return;
					}
					var otherLi = other.closest('li');
					if (!otherLi || otherLi.parentElement !== parentList) {
						return;
					}
					other.setAttribute('aria-expanded', 'false');
					otherLi.classList.remove('pls-vsm-submenu-open');
				});
			}
			setOpen(willOpen);
		}

		toggle.addEventListener('click', function (event) {
			event.preventDefault();
			toggleOpen();
		});

		toggle.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				toggleOpen();
			}
		});
	}

	submenuToggles.forEach(wireSubmenu);

	setSidebarExpanded(resolveInitialExpanded());
	setMobileOpen(false);
	updateClock();
	window.setInterval(updateClock, 1000);
})();
