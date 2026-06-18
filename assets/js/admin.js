(function () {
	'use strict';

	function request(action, productId) {
		var formData = new FormData();
		formData.append('action', action);
		formData.append('nonce', wbpsAdmin.nonce);
		formData.append('product_id', productId);

		return fetch(wbpsAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		}).then(function (response) {
			return response.text().then(function (text) {
				var payload;

				try {
					payload = JSON.parse(text);
				} catch (error) {
					throw new Error(text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim() || wbpsAdmin.i18n.error);
				}

				if (!response.ok || !payload.success) {
					throw new Error(payload.data && payload.data.message ? payload.data.message : wbpsAdmin.i18n.error);
				}

				return payload.data;
			});
		});
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('.wbps-action');

		if (!button) {
			return;
		}

		var box = button.closest('.wbps-metabox');
		var result = box.querySelector('.wbps-result');
		var preview = box.querySelector('.wbps-preview');
		var action = button.getAttribute('data-action');
		var productId = box.getAttribute('data-product-id');
		var buttons = box.querySelectorAll('.wbps-action');

		buttons.forEach(function (item) {
			item.disabled = true;
		});

		result.className = 'wbps-result is-loading';
		result.textContent = action === 'wbps_send_product' ? wbpsAdmin.i18n.sending : wbpsAdmin.i18n.working;

		request(action, productId).then(function (data) {
			result.className = 'wbps-result is-success';
			result.textContent = data.message || '';

			if (data.preview && action === 'wbps_preview_product') {
				preview.value = data.preview;
			}
		}).catch(function (error) {
			result.className = 'wbps-result is-error';
			result.textContent = error.message;
		}).finally(function () {
			buttons.forEach(function (item) {
				if (!item.hasAttribute('data-disabled')) {
					item.disabled = false;
				}
			});
		});
	});
}());
