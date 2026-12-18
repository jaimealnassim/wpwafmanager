/* WP WAF Manager: one-time newsletter invitation. Subscribe sends the email to the newsletter; the close button means "no thanks". */
(function () {
	var d = window.wpwafNewsletter || {};
	var box = document.getElementById('wpwaf-nl');
	if (!box) return;
	var form = document.getElementById('wpwaf-nl-form');
	var input = document.getElementById('wpwaf-nl-email');
	var btn = document.getElementById('wpwaf-nl-submit');
	var msg = document.getElementById('wpwaf-nl-msg');
	var close = document.getElementById('wpwaf-nl-close');

	function say(text, kind) {
		msg.textContent = text || '';
		msg.className = 'wpwaf-nl__msg' + (kind ? ' is-' + kind : '');
	}

	function post(action, extra) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', d.nonce || '');
		Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
		return fetch(d.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json().catch(function () { return { success: false }; }); });
	}

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var email = (input.value || '').trim();
		if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
			say(d.invalid, 'error');
			input.focus();
			return;
		}
		var label = btn.textContent;
		btn.disabled = true;
		btn.textContent = d.busy || label;
		say('');
		post('wpwaf_newsletter_subscribe', { email: email }).then(function (res) {
			if (res && res.success) {
				box.classList.add('is-done');
				say(res.data && res.data.message, 'done');
			} else {
				btn.disabled = false;
				btn.textContent = label;
				say((res && res.data && res.data.message) || d.failed, 'error');
			}
		}).catch(function () {
			btn.disabled = false;
			btn.textContent = label;
			say(d.failed, 'error');
		});
	});

	close.addEventListener('click', function () {
		box.style.display = 'none';
		if (!box.classList.contains('is-done')) {
			post('wpwaf_newsletter_dismiss');
		}
	});
})();
