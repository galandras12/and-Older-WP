/**
 * And Order WP - lebegő kosár.
 *
 * Minden kosárművelet a WooCommerce `wc-ajax` végpontjain keresztül fut, és a
 * válasz a natív `woocommerce_add_to_cart_fragments` fragmenteket adja vissza,
 * így a téma fejlécében lévő mini kosár és a többi kosár widget is frissül.
 */
(function ($) {
	'use strict';

	var config = window.andOrderFloatingCart || {};
	var TRANSITION_MS = 420;

	var root = null;
	var panel = null;
	var backdrop = null;
	var toggle = null;
	var closeTimer = null;
	var lastFocused = null;
	var refreshed = false;

	/* ------------------------------------------------------------ Segédek */

	function getNonce() {
		var field = root ? root.querySelector('.and-fc-nonce') : null;

		return field && field.value ? field.value : config.nonce || '';
	}

	function setNonce(value) {
		if (!value) {
			return;
		}

		config.nonce = value;

		var field = root ? root.querySelector('.and-fc-nonce') : null;

		if (field) {
			field.value = value;
		}
	}

	function setBusy(state) {
		if (root) {
			root.classList.toggle('is-busy', !!state);
		}
	}

	function showError(message) {
		if (!panel) {
			return;
		}

		var existing = panel.querySelector('.and-fc-error');

		if (existing) {
			existing.parentNode.removeChild(existing);
		}

		var node = document.createElement('p');
		node.className = 'and-fc-error';
		node.setAttribute('role', 'alert');
		node.textContent = message || (config.i18n && config.i18n.error) || '';

		var inner = panel.querySelector('.and-fc-inner');

		if (inner) {
			panel.insertBefore(node, inner);
		} else {
			panel.appendChild(node);
		}

		window.setTimeout(function () {
			if (node.parentNode) {
				node.parentNode.removeChild(node);
			}
		}, 5000);
	}

	function applyFragments(fragments) {
		if (!fragments) {
			return;
		}

		$.each(fragments, function (key, value) {
			try {
				$(key).replaceWith(value);
			} catch (e) {
				// Egy hibás szelektor ne akassza meg a többi fragment cseréjét.
			}
		});

		$(document.body).trigger('and_order_wp_cart_updated', [fragments]);
	}

	/* -------------------------------------------------------- Nyitás/zárás */

	function isOpen() {
		return !!root && root.classList.contains('is-open');
	}

	function open() {
		if (!root || !panel || isOpen()) {
			return;
		}

		window.clearTimeout(closeTimer);
		lastFocused = document.activeElement;

		panel.hidden = false;
		if (backdrop) {
			backdrop.hidden = false;
		}

		// Kényszerített újrarajzolás, hogy a `hidden` levétele után az
		// átmenet valóban lefusson.
		void panel.offsetWidth;

		root.classList.add('is-open');
		document.body.classList.add('and-fc-locked');

		if (toggle) {
			toggle.setAttribute('aria-expanded', 'true');
		}

		var closeButton = panel.querySelector('.and-fc-close');

		if (closeButton) {
			closeButton.focus();
		}

		// Első megnyitáskor friss kosarat kérünk a szervertől, hogy egy
		// teljes oldalas gyorsítótárból kiszolgált jelölés se legyen elavult.
		if (!refreshed) {
			refreshed = true;
			request(config.endpoints && config.endpoints.getCart, {}, { notifyWoo: false });
		}
	}

	function close() {
		if (!root || !panel || !isOpen()) {
			return;
		}

		root.classList.remove('is-open');
		document.body.classList.remove('and-fc-locked');

		if (toggle) {
			toggle.setAttribute('aria-expanded', 'false');
		}

		closeTimer = window.setTimeout(function () {
			panel.hidden = true;

			if (backdrop) {
				backdrop.hidden = true;
			}
		}, TRANSITION_MS);

		if (lastFocused && typeof lastFocused.focus === 'function') {
			lastFocused.focus();
		} else if (toggle) {
			toggle.focus();
		}
	}

	function trapFocus(event) {
		if (!isOpen() || 'Tab' !== event.key) {
			return;
		}

		var focusable = panel.querySelectorAll(
			'a[href], button:not([disabled]), input:not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])'
		);

		if (!focusable.length) {
			return;
		}

		var first = focusable[0];
		var last = focusable[focusable.length - 1];

		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}

	/* ------------------------------------------------------ Kosárműveletek */

	/**
	 * Kérés a WooCommerce wc-ajax végpontra. Elavult nonce esetén egyszer
	 * újrapróbálkozik a válaszban kapott friss nonce-szal - ez teszi
	 * gyorsítótár-baráttá a panelt.
	 */
	function request(url, data, options) {
		if (!url) {
			return;
		}

		var settings = $.extend({ notifyWoo: true, isRetry: false }, options);

		setBusy(true);

		return $.ajax({
			type: 'POST',
			url: url,
			data: $.extend({ nonce: getNonce() }, data)
		}).done(function (response) {
			if (response && response.nonce) {
				setNonce(response.nonce);
			}

			if (response && response.error) {
				if ('invalid_nonce' === response.code && !settings.isRetry) {
					request(url, data, $.extend({}, settings, { isRetry: true }));

					return;
				}

				showError(response.message);

				return;
			}

			applyFragments(response && response.fragments);

			// Írási művelet után a WooCommerce saját fragment-gyorsítótárát is
			// frissíttetjük, hogy a téma fejlécében lévő mini kosár és a többi
			// kosár widget se maradjon el.
			if (settings.notifyWoo) {
				$(document.body).trigger('wc_fragment_refresh');
			}
		}).fail(function () {
			showError();
		}).always(function () {
			setBusy(false);
		});
	}

	function changeQuantity(item, step) {
		var valueNode = item.querySelector('.and-fc-qty-value');
		var current = valueNode ? parseInt(valueNode.textContent, 10) : 0;

		if (isNaN(current)) {
			current = 0;
		}

		var next = current + step;

		if (next < 0) {
			next = 0;
		}

		request(config.endpoints && config.endpoints.setQty, {
			cart_item_key: item.getAttribute('data-key'),
			quantity: next
		});
	}

	function removeItem(item) {
		request(config.endpoints && config.endpoints.removeItem, {
			cart_item_key: item.getAttribute('data-key')
		});
	}

	/* ------------------------------ Tartalék AJAX „Kosárba teszem" kezelő */

	/**
	 * Ha a WooCommerce `wc-add-to-cart` szkriptje nem töltődött be (a sablon
	 * vagy egy optimalizáló eltávolította), akkor mi vesszük át a
	 * terméklistákon lévő gombok kezelését.
	 */
	function bindAddToCartFallback() {
		if (!config.nativeAjax || typeof window.wc_add_to_cart_params !== 'undefined') {
			return;
		}

		// A `:not(.wc-interactive)` szűrő a WooCommerce saját szkriptjét követi:
		// a blokk termékgombokat az Interactivity API kezeli, azokba nem nyúlunk
		// bele. (Ha a blokk-kompatibilitás be van kapcsolva, a szerver már
		// levette róluk ezt az osztályt, tehát ide is beleesnek.)
		$(document.body).on('click', '.add_to_cart_button.ajax_add_to_cart:not(.wc-interactive)', function (event) {
			var $button = $(this);
			var productId = $button.attr('data-product_id');

			if (!productId) {
				return;
			}

			event.preventDefault();

			$button.removeClass('added').addClass('loading');

			$.ajax({
				type: 'POST',
				url: config.endpoints && config.endpoints.addToCart,
				data: {
					product_id: productId,
					quantity: $button.attr('data-quantity') || 1
				}
			}).done(function (response) {
				if (!response || response.error) {
					if (response && response.product_url) {
						window.location = response.product_url;

						return;
					}

					showError(response && response.message);

					return;
				}

				applyFragments(response.fragments);
				$button.addClass('added');

				$(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);
			}).fail(function () {
				showError();
			}).always(function () {
				$button.removeClass('loading');
			});
		});
	}

	/* ----------------------------------------------------------- Bekötés */

	function cacheNodes() {
		root = document.querySelector('.and-fc');
		panel = root ? root.querySelector('.and-fc-panel') : null;
		backdrop = root ? root.querySelector('.and-fc-backdrop') : null;
		toggle = root ? root.querySelector('.and-fc-toggle') : null;
	}

	function bindEvents() {
		// Delegált események: a panel belső tartalmát a fragmentek lecserélik,
		// ezért közvetlen kötés helyett a dokumentumon figyelünk.
		$(document).on('click', '.and-fc-toggle', function (event) {
			event.preventDefault();
			isOpen() ? close() : open();
		});

		$(document).on('click', '.and-fc-close, .and-fc-backdrop, .and-fc-continue', function (event) {
			event.preventDefault();
			close();
		});

		$(document).on('click', '.and-fc-qty-btn', function (event) {
			event.preventDefault();

			var item = this.closest('.and-fc-item');

			if (item) {
				changeQuantity(item, parseInt(this.getAttribute('data-step'), 10) || 0);
			}
		});

		$(document).on('click', '.and-fc-remove', function (event) {
			event.preventDefault();

			var item = this.closest('.and-fc-item');

			if (item) {
				removeItem(item);
			}
		});

		document.addEventListener('keydown', function (event) {
			if ('Escape' === event.key && isOpen()) {
				close();
			}

			trapFocus(event);
		});

		// A WooCommerce fragmentcseréi után a DOM-hivatkozásaink elavulhatnak.
		$(document.body).on('added_to_cart wc_fragments_refreshed wc_fragments_loaded', function () {
			cacheNodes();
		});
	}

	$(function () {
		cacheNodes();

		if (!root) {
			return;
		}

		bindEvents();
		bindAddToCartFallback();
	});
}(window.jQuery));
