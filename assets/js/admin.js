/**
 * And Order WP - admin viselkedés.
 *
 * - Kártyák belépő animációja (a keyframes az admin.css-ben van).
 * - Színválasztó inicializálása a beállítási oldalon.
 * - A lebegő kosár élő előnézete.
 */
(function () {
	'use strict';

	function animateCards() {
		var cards = document.querySelectorAll('.and-order-card');

		Array.prototype.forEach.call(cards, function (card, index) {
			card.style.animationDelay = index * 45 + 'ms';
			card.classList.add('and-order-card-ready');
		});
	}

	function markActiveChoice(input) {
		var group = input.closest('.and-order-choice-group');

		if (!group) {
			return;
		}

		Array.prototype.forEach.call(group.querySelectorAll('.and-order-choice'), function (choice) {
			var radio = choice.querySelector('input[type="radio"]');
			choice.classList.toggle('is-active', !!radio && radio.checked);
		});
	}

	function applyPreview(key, value) {
		var preview = document.querySelector('.and-order-preview');

		if (!preview) {
			return;
		}

		var button = preview.querySelector('.and-order-preview-button');

		switch (key) {
			case 'fc_shape':
				preview.setAttribute('data-shape', value);
				break;
			case 'fc_icon':
				preview.setAttribute('data-icon', value);
				break;
			case 'fc_position':
				preview.setAttribute('data-position', value);
				break;
			case 'fc_layout':
				preview.setAttribute('data-layout', value);
				break;
			case 'fc_button_color':
				if (button) {
					button.style.background = value;
				}
				break;
			case 'fc_icon_color':
				if (button) {
					button.style.color = value;
				}
				break;
			default:
				break;
		}
	}

	function bindChoices() {
		var radios = document.querySelectorAll('.and-order-choice input[type="radio"]');

		Array.prototype.forEach.call(radios, function (radio) {
			radio.addEventListener('change', function () {
				markActiveChoice(radio);
				applyPreview(radio.getAttribute('data-preview-key'), radio.value);
			});
		});
	}

	function bindColorFields() {
		var fields = document.querySelectorAll('.and-order-color-field');

		if (!fields.length) {
			return;
		}

		// A wp-color-picker jQuery bővítmény; ha nem érhető el, marad a
		// natív szövegmező, ami továbbra is működőképes.
		if (window.jQuery && typeof window.jQuery.fn.wpColorPicker === 'function') {
			window.jQuery(fields).wpColorPicker({
				change: function (event, ui) {
					applyPreview(event.target.getAttribute('data-preview-key'), ui.color.toString());
				},
				clear: function (event) {
					applyPreview(event.target.getAttribute('data-preview-key'), '');
				}
			});

			return;
		}

		Array.prototype.forEach.call(fields, function (field) {
			field.addEventListener('input', function () {
				applyPreview(field.getAttribute('data-preview-key'), field.value);
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		animateCards();
		bindChoices();
		bindColorFields();
	});
}());
