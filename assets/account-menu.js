/**
 * Account menu: a menu button following the WAI-ARIA menu button pattern.
 * Enter, Space or Arrow Down opens it on the first item, Arrow Up on the last. In the menu, the arrow keys,
 * Home and End move between items; Escape closes it and returns to the button; Tab or a click outside closes it.
 */
(() => {
	const menus = document.querySelectorAll('.bopal-account');
	const close = (root, focusButton) => {
		const button = root.querySelector('.bopal-account__button');
		if (button.getAttribute('aria-expanded') !== 'true') return;
		button.setAttribute('aria-expanded', 'false');
		root.querySelector('.bopal-account__panel').hidden = true;
		root.classList.remove('is-open');
		if (focusButton) button.focus();
	};
	const open = (root, at) => {
		menus.forEach((other) => other !== root && close(other));
		root.querySelector('.bopal-account__button').setAttribute('aria-expanded', 'true');
		root.querySelector('.bopal-account__panel').hidden = false;
		root.classList.add('is-open');
		const items = [...root.querySelectorAll('[role="menuitem"]')];
		if (at !== undefined && items.length) items[at < 0 ? items.length - 1 : at].focus();
	};
	menus.forEach((root) => {
		const button = root.querySelector('.bopal-account__button');
		const items = () => [...root.querySelectorAll('[role="menuitem"]')];
		button.addEventListener('click', (e) => {
			if (button.getAttribute('aria-expanded') === 'true') close(root);
			// A keyboard "click" (Enter, Space) puts focus on the first item; a pointer click just opens it.
			else open(root, e.detail === 0 ? 0 : undefined);
		});
		button.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				open(root, e.key === 'ArrowDown' ? 0 : -1);
			}
		});
		root.querySelector('[role="menu"]').addEventListener('keydown', (e) => {
			const list = items();
			const i = list.indexOf(document.activeElement);
			const go = (n) => { e.preventDefault(); list[(n + list.length) % list.length].focus(); };
			switch (e.key) {
				case 'ArrowDown': go(i + 1); break;
				case 'ArrowUp': go(i - 1); break;
				case 'Home': go(0); break;
				case 'End': go(list.length - 1); break;
				case 'Tab': close(root); break;
				default:
					// Type-ahead: jump to the next item starting with the typed letter.
					if (e.key.length === 1 && /\S/.test(e.key)) {
						const k = e.key.toLowerCase();
						const next = [...list.slice(i + 1), ...list.slice(0, i + 1)].find((a) => a.textContent.trim().toLowerCase().startsWith(k));
						if (next) { e.preventDefault(); next.focus(); }
					}
			}
		});
		root.addEventListener('focusout', (e) => { if (e.relatedTarget && !root.contains(e.relatedTarget)) close(root); });
	});
	document.addEventListener('pointerdown', (e) => menus.forEach((root) => !root.contains(e.target) && close(root)));
	// Escape closes an open menu from anywhere, returning focus to its button when focus was in it.
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape') menus.forEach((root) => close(root, root.contains(document.activeElement))); });
})();
