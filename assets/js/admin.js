/* Cloudflare WAF Manager v1.0.0 - Vanilla JS, no jQuery */
'use strict';

(function () {

	// ── State ──────────────────────────────────────────────────────────────────
	const WAF    = window.cfWAF || {};
	let settings = JSON.parse(JSON.stringify(WAF.settings || {}));
	let zones    = [];
	let accounts = WAF.accounts ? JSON.parse(JSON.stringify(WAF.accounts)) : [];
	let activeId = WAF.active_id || '';

	// ── DOM Utilities ──────────────────────────────────────────────────────────
	function qs(sel, ctx)  { return (ctx || document).querySelector(sel); }
	function qsa(sel, ctx) { return Array.from((ctx || document).querySelectorAll(sel)); }
	function on(el, evt, fn) { if (el) el.addEventListener(evt, fn); }

	function delegate(parent, evt, sel, fn) {
		on(parent, evt, function (e) {
			const t = e.target.closest(sel);
			if (t && parent.contains(t)) fn(e, t);
		});
	}

	function escHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	// ── AJAX ───────────────────────────────────────────────────────────────────
	function ajax(action, data, cb) {
		const fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', WAF.nonce);
		Object.keys(data).forEach(function (k) {
			if (Array.isArray(data[k])) {
				data[k].forEach(function (v) { fd.append(k + '[]', v); });
			} else {
				fd.append(k, data[k]);
			}
		});
		fetch(WAF.ajax_url, { method: 'POST', body: fd })
			.then(function (r) { return r.json(); })
			.then(cb)
			.catch(function (err) { cb({ success: false, data: { message: err.message } }); });
	}

	// ── Settings helpers ───────────────────────────────────────────────────────
	function getVal(obj, path) {
		return path.split('.').reduce(function (o, k) { return (o != null) ? o[k] : undefined; }, obj);
	}

	function setVal(obj, path, val) {
		const keys = path.split('.');
		let cur = obj;
		for (let i = 0; i < keys.length - 1; i++) {
			if (typeof cur[keys[i]] !== 'object' || cur[keys[i]] === null) cur[keys[i]] = {};
			cur = cur[keys[i]];
		}
		cur[keys[keys.length - 1]] = val;
	}

	// ── Toast ──────────────────────────────────────────────────────────────────
	function toast(msg, type, icon) {
		const el = document.createElement('div');
		el.className = 'cfwaf-toast cfwaf-toast-' + (type === 'error' ? 'error' : 'success');
		el.innerHTML = window.wpwafToastBody ? window.wpwafToastBody(msg, type !== 'error', icon) : escHtml(msg);
		document.body.appendChild(el);
		setTimeout(function () {
			el.style.opacity = '0';
			setTimeout(function () { el.remove(); }, 350);
		}, 3500);
	}

	// ── Sync UI → settings ─────────────────────────────────────────────────────
	function syncFromUI() {
		const cats = qsa('.cfwaf-cat-check:checked').map(function (el) { return el.value; });
		setVal(settings, 'rule1.verified_categories', cats);

		const ipTA = document.getElementById('cfwaf-allow-ips');
		if (ipTA) {
			const ips = ipTA.value.split('\n').map(function(s){ return s.trim(); }).filter(function(s){ return s !== ''; });
			setVal(settings, 'rule1.allow_ips', ips);
		}

		const uaTA = document.getElementById('cfwaf-allow-uas');
		if (uaTA) {
			const uas = uaTA.value.split('\n').map(function(s){ return s.trim(); }).filter(function(s){ return s !== ''; });
			setVal(settings, 'rule1.allow_user_agents', uas);
		}

		const curlTA = document.getElementById('cfwaf-curl-hosts');
		if (curlTA) {
			const hosts = curlTA.value.split(/[\s,]+/).map(function(s){ return s.trim(); }).filter(function(s){ return s !== ''; });
			setVal(settings, 'rule2.curl_host_exceptions', hosts);
		}

		const exprInputs = Array.from(document.querySelectorAll('.cfwaf-expr-input'));
		const exprs = exprInputs.map(function(el){ return el.value.trim(); }).filter(function(s){ return s !== ''; });
		setVal(settings, 'rule1.custom_expressions', exprs);

		qsa('[data-setting]').forEach(function (el) {
			const key = el.dataset.setting;
			if (el.type === 'checkbox') {
				setVal(settings, key, el.checked);
			} else if (el.type === 'radio' && el.checked) {
				setVal(settings, key, el.value);
			}
		});

		if (window._cfwafPickerGetValue) {
			setVal(settings, 'rule4.countries', window._cfwafPickerGetValue());
		}
	}

	// ── Sync settings → UI ─────────────────────────────────────────────────────
	function syncToUI() {
		const cats = getVal(settings, 'rule1.verified_categories') || [];
		qsa('.cfwaf-cat-check').forEach(function (el) {
			el.checked = cats.indexOf(el.value) !== -1;
		});

		const ipTA2 = document.getElementById('cfwaf-allow-ips');
		if (ipTA2) {
			const savedIPs = getVal(settings, 'rule1.allow_ips') || [];
			ipTA2.value = savedIPs.join('\n');
			updateIPCount();
		}

		const uaTA2 = document.getElementById('cfwaf-allow-uas');
		if (uaTA2) {
			const savedUAs = getVal(settings, 'rule1.allow_user_agents') || [];
			uaTA2.value = savedUAs.join('\n');
			updateUACount();
		}

		const curlTA2 = document.getElementById('cfwaf-curl-hosts');
		if (curlTA2) {
			const savedHosts = getVal(settings, 'rule2.curl_host_exceptions') || [];
			curlTA2.value = Array.isArray(savedHosts) ? savedHosts.join('\n') : '';
		}

		const savedExprs = getVal(settings, 'rule1.custom_expressions') || [];
		renderExpressionList(Array.isArray(savedExprs) ? savedExprs : []);

		qsa('[data-setting]').forEach(function (el) {
			const val = getVal(settings, el.dataset.setting);
			if (val === undefined) return;
			if (el.type === 'checkbox') {
				el.checked = Boolean(val);
			} else if (el.type === 'radio') {
				el.checked = (el.value === val);
			}
		});

		const savedCountries = getVal(settings, 'rule4.countries') || [];
		if (window._cfwafPickerSetValue) window._cfwafPickerSetValue(savedCountries);

		updateCountryPanel();
		updateRule3Badge();
		updateVpnState();
		updateRule1State();
		updateHostState();
		updateCurlState();
	}

	// ── UI state helpers ───────────────────────────────────────────────────────
	function updateCountryPanel() {
		const cb    = qs('#cfwaf-country-toggle');
		const panel = qs('#cfwaf-country-panel');
		if (!panel) return;
		const show = cb ? cb.checked : Boolean(getVal(settings, 'rule4.challenge_country'));
		panel.style.display = show ? '' : 'none';
	}

	function updateRule3Badge() {
		const badge = qs('#rule3-action-badge');
		if (!badge) return;
		const v = getVal(settings, 'rule3.action') || 'block';
		badge.textContent = (v === 'block') ? 'BLOCK' : 'CHALLENGE';
		badge.className   = 'cfwaf-action-badge ' + (v === 'block' ? 'cfwaf-badge-block' : 'cfwaf-badge-challenge');
	}

	// Rule 1: categories only count while "Allow every verified bot" is off.
	function updateRule1State() {
		const all  = Boolean(getVal(settings, 'rule1.include_client_bot'));
		const cats = getVal(settings, 'rule1.verified_categories') || [];
		qsa('.cfwaf-cat-check').forEach(function (el) {
			el.disabled = all;
			const card = el.closest('.cfwaf-cat-card');
			if (card) card.classList.toggle('is-disabled', all);
		});
		const hint = qs('#cfwaf-cat-hint');
		if (hint) hint.style.display = all ? '' : 'none';
		qsa('.cfwaf-covered-row').forEach(function (row) {
			const on    = all || cats.indexOf(row.dataset.cat) !== -1;
			const state = row.querySelector('.cfwaf-covered-state');
			row.classList.toggle('is-covered', on);
			if (state) state.innerHTML = on ? window.wpwafIconText('check', 'Covered') : 'Not covered';
		});
	}

	// Rule 3: the host list only counts while "Block Web Host ASNs" is on.
	function updateHostState() {
		const on = Boolean(getVal(settings, 'rule3.block_hosts'));
		qsa('.cfwaf-host-check').forEach(function (el) { el.disabled = !on; });
		const grid = qs('#cfwaf-host-grid');
		if (grid) grid.classList.toggle('is-disabled', !on);
	}

	// Rule 2: the curl hostname exceptions only count while curl blocking is on.
	function updateCurlState() {
		const on = Boolean(getVal(settings, 'rule2.block_curl'));
		const ta = qs('#cfwaf-curl-hosts');
		if (ta) ta.disabled = !on;
		const box = qs('.cfwaf-curl-hosts');
		if (box) box.classList.toggle('is-disabled', !on);
	}

	function updateVpnState() {
		const allOn = Boolean(getVal(settings, 'rule5.challenge_all_vpn'));
		qsa('.cfwaf-vpn-check').forEach(function (el) {
			el.disabled = allOn;
			el.checked  = allOn;
		});
		syncFromUI(); // re-sync so individual VPN settings reflect new checked state
	}

	// ── Tabs ───────────────────────────────────────────────────────────────────
	delegate(document, 'click', '.cfwaf-tab', function (e, tab) {
		qsa('.cfwaf-tab').forEach(function (t) { t.classList.remove('active'); });
		qsa('.cfwaf-tab-content').forEach(function (c) { c.classList.remove('active'); });
		tab.classList.add('active');
		const panel = qs('#cfwaf-tab-' + tab.dataset.tab);
		if (panel) panel.classList.add('active');
		if (tab.dataset.tab === 'expressions') refreshPreview();
	});

	// ── Rule accordion ─────────────────────────────────────────────────────────
	delegate(document, 'click', '.cfwaf-rule-header', function (e, header) {
		if (e.target.closest('.cfwaf-rule-controls')) return;
		const body = header.nextElementSibling;
		if (body && body.classList.contains('cfwaf-rule-body')) {
			body.classList.toggle('open');
		}
	});
	qsa('.cfwaf-rule-body').forEach(function (b) { b.classList.add('open'); });

	// ── Auth method toggle ─────────────────────────────────────────────────────
	delegate(document, 'click', '.cfwaf-auth-tab', function (e, btn) {
		qsa('.cfwaf-auth-tab').forEach(function (t) { t.classList.remove('active'); });
		btn.classList.add('active');
		const method = btn.dataset.method;
		['token', 'key'].forEach(function (m) {
			const p = qs('#cfwaf-auth-' + m);
			if (p) p.style.display = (m === method) ? '' : 'none';
		});
	});

	// ── Settings change handler ────────────────────────────────────────────────
	on(document, 'change', function (e) {
		const el = e.target;
		if (el.matches('[data-setting]')) {
			syncFromUI();
			const key = el.dataset.setting;
			if (key === 'rule4.challenge_country') updateCountryPanel();
			if (key === 'rule3.action')            updateRule3Badge();
			if (key === 'rule5.challenge_all_vpn') updateVpnState();
			if (key.indexOf('rule1.') === 0)       updateRule1State();
			if (key === 'rule3.block_hosts')       updateHostState();
			if (key === 'rule2.block_curl')        updateCurlState();
			if (key === 'rule2.block_wpcron') {
				const warn = qs('#cfwaf-wpcron-warning');
				if (warn) warn.style.display = el.checked ? '' : 'none';
			}
		} else if (el.matches('.cfwaf-cat-check')) {
			syncFromUI();
			updateRule1State();
		} else if (el.matches('.cfwaf-zone-check')) {
			const item = el.closest('.cfwaf-zone-item');
			if (item) item.classList.toggle('selected', el.checked);
			updateDeployBtn();
		}
	});

	// ── Expiry helpers ─────────────────────────────────────────────────────────
	function formatExpiryStatus(expiresAt) {
		if (!expiresAt) return 'Saved forever';
		const diff = expiresAt - Math.floor(Date.now() / 1000);
		if (diff <= 0) return 'Credentials expired';
		if (diff < 3600) return 'Expires in ' + Math.ceil(diff / 60) + ' min';
		if (diff < 86400) return 'Expires in ' + Math.ceil(diff / 3600) + 'h';
		return 'Expires in ~1 day';
	}

	function showExpiryStatus(id, expiresAt) {
		const el = qs('#' + id);
		if (el) el.textContent = formatExpiryStatus(expiresAt);
	}

	// ── Credentials: verify token ──────────────────────────────────────────────
	on(qs('#cfwaf-verify-token'), 'click', function () {
		const raw    = (qs('#cfwaf-api-token').value || '').trim();
		const token  = raw.indexOf('*') !== -1 ? '' : raw;
		const expiry = qs('#cfwaf-token-expiry') ? qs('#cfwaf-token-expiry').value : '0';
		const label  = qs('#cfwaf-account-label') ? qs('#cfwaf-account-label').value.trim() : '';
		const editId = qs('#cfwaf-editing-account-id') ? qs('#cfwaf-editing-account-id').value.trim() : '';
		const btn    = qs('#cfwaf-verify-token');
		btn.textContent = 'Verifying\u2026';
		btn.disabled = true;
		ajax('wpwaf_verify_credentials', {
			auth_method: 'token', api_token: token,
			expiry: expiry, label: label, account_id: editId
		}, function (res) {
			btn.textContent = 'Verify & Save';
			btn.disabled = false;
			if (res.success) {
				setConnected(res.data.message);
				WAF.has_creds  = true;
				WAF.expires_at = res.data.expires_at || 0;
				accounts = res.data.accounts || [];
				activeId = res.data.active_id || '';
				renderAccountsList();
				showExpiryStatus('cfwaf-token-expiry-status', WAF.expires_at);
				resetAccountForm();
				loadZones();
			} else {
				toast(((res.data && res.data.message) || 'Token invalid'), 'error');
				const badge = qs('#cfwaf-token-status');
				if (badge) { badge.textContent = 'Error'; badge.classList.remove('connected'); }
			}
		});
	});

	// ── Credentials: verify email + key ───────────────────────────────────────
	on(qs('#cfwaf-verify-key'), 'click', function () {
		const email  = (qs('#cfwaf-email') ? qs('#cfwaf-email').value : '').trim();
		const rawKey = (qs('#cfwaf-api-key') ? qs('#cfwaf-api-key').value : '').trim();
		const apiKey = rawKey.indexOf('*') !== -1 ? '' : rawKey;
		const expiry = qs('#cfwaf-key-expiry') ? qs('#cfwaf-key-expiry').value : '0';
		const label  = qs('#cfwaf-account-label') ? qs('#cfwaf-account-label').value.trim() : '';
		const editId = qs('#cfwaf-editing-account-id') ? qs('#cfwaf-editing-account-id').value.trim() : '';
		if (!email)  { toast('Please enter your Cloudflare account email.', 'error'); return; }
		if (!apiKey && rawKey.indexOf('*') === -1) { toast('Please enter your Global API Key.', 'error'); return; }
		const btn = qs('#cfwaf-verify-key');
		btn.textContent = 'Verifying\u2026';
		btn.disabled = true;
		ajax('wpwaf_verify_credentials', {
			auth_method: 'key', email: email, api_key: apiKey,
			expiry: expiry, label: label, account_id: editId
		}, function (res) {
			btn.textContent = 'Verify & Save';
			btn.disabled = false;
			if (res.success) {
				setConnected(res.data.message);
				WAF.has_creds  = true;
				WAF.expires_at = res.data.expires_at || 0;
				accounts = res.data.accounts || [];
				activeId = res.data.active_id || '';
				renderAccountsList();
				showExpiryStatus('cfwaf-key-expiry-status', WAF.expires_at);
				resetAccountForm();
				loadZones();
			} else {
				toast(((res.data && res.data.message) || 'Credentials invalid'), 'error');
			}
		});
	});

	function setConnected(msg) {
		const badge = qs('#cfwaf-token-status');
		if (badge) { badge.textContent = 'Connected'; badge.classList.add('connected'); }
		toast(msg);
	}

	// ── Zones ──────────────────────────────────────────────────────────────────
	function loadZones() {
		ajax('wpwaf_list_zones', {}, function (res) {
			if (res.success) {
				zones = res.data.zones || [];
				populateInspectDropdown();
			}
		});
	}

	function populateInspectDropdown() {
		const sel = qs('#cfwaf-zone-inspect');
		if (!sel) return;
		while (sel.options.length > 1) sel.remove(1);
		zones.forEach(function (z) {
			sel.add(new Option(z.name + ' [' + z.plan + ']', z.id));
		});
	}

	// ── Deploy panel ───────────────────────────────────────────────────────────
	on(qs('#cfwaf-toggle-deploy'), 'click', openDeployPanel);
	on(qs('#cfwaf-deploy-close'), 'click', function () {
		const p = qs('#cfwaf-deploy-panel');
		if (p) p.style.display = 'none';
	});

	function openDeployPanel() {
		syncFromUI();
		const panel     = qs('#cfwaf-deploy-panel');
		const loadingEl = qs('#cfwaf-deploy-loading');
		const readyEl   = qs('#cfwaf-deploy-ready');
		const noCredsEl = qs('#cfwaf-deploy-no-creds');
		const resultsEl = qs('#cfwaf-deploy-results');
		if (!panel) return;
		panel.style.display = '';
		panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
		[loadingEl, readyEl, noCredsEl].forEach(function (el) { if (el) el.style.display = 'none'; });
		if (resultsEl) resultsEl.innerHTML = '';

		if (!WAF.has_creds) { if (noCredsEl) noCredsEl.style.display = ''; return; }

		if (loadingEl) loadingEl.style.display = '';
		buildRulesSummary();

		if (zones.length > 0) {
			renderZones(zones);
		} else {
			ajax('wpwaf_list_zones', {}, function (res) {
				if (res.success) {
					zones = res.data.zones || [];
					populateInspectDropdown();
					renderZones(zones);
				} else if (loadingEl) {
					const msg         = (res.data && res.data.message) || 'Unknown error';
					const isAuthError = msg.indexOf('9103') !== -1 || msg.indexOf('10000') !== -1 || /auth|invalid.*token|unknown.*key/i.test(msg);
					loadingEl.innerHTML =
						'<div class="cfwaf-zone-load-error">' +
						'<strong>' + window.wpwafIcon('x') + ' Could not load zones.</strong><br>' +
						( isAuthError
							? 'Cloudflare rejected your credentials (<code>' + msg + '</code>). Your API token or API key &amp; email appear to be invalid or expired. Check the <strong>Accounts</strong> section at the top of this page and re-enter your credentials.'
							: 'Cloudflare returned an error: <code>' + msg + '</code>. Verify your credentials in the <strong>Accounts</strong> section above.' ) +
						'</div>';
				}
			});
		}
	}

	function buildRulesSummary() {
		const el = qs('#cfwaf-deploy-summary');
		if (!el) return;
		const rule3Action = getVal(settings, 'rule3.action') === 'block' ? 'Block' : 'Challenge';
		const rules = [
			{ key: 'rule1', label: 'Allow Good Bots',                                   action: 'Skip' },
			{ key: 'rule2', label: 'Block Aggressive Crawlers & WordPress Paths',       action: 'Block' },
			{ key: 'rule3', label: 'Block or Challenge Web Hosts / TOR & Exploit URIs', action: rule3Action },
			{ key: 'rule4', label: 'Challenge Large Providers / Country',               action: 'Challenge' },
			{ key: 'rule5', label: 'Challenge VPN Connections & wp-login',              action: 'Challenge' },
		];
		const enabled = rules.filter(function (r) { return getVal(settings, r.key + '.enabled'); });
		el.innerHTML = enabled.length
			? '<p>Rules to be deployed in order:</p><ul>' + enabled.map(function (r) {
				return '<li><strong>' + r.action + ':</strong> ' + r.label + '</li>';
			}).join('') + '</ul>'
			: '';
	}

	function renderZones(list) {
		const loadingEl = qs('#cfwaf-deploy-loading');
		const readyEl   = qs('#cfwaf-deploy-ready');
		const gridEl    = qs('#cfwaf-zones-grid');
		if (loadingEl) loadingEl.style.display = 'none';
		if (readyEl)   readyEl.style.display = '';
		if (!gridEl) return;
		gridEl.innerHTML = '';
		list.forEach(function (z) {
			const div = document.createElement('div');
			div.className = 'cfwaf-zone-item';
			const flare = (WAF.flares || {})[z.id];
			let flareBadge = '';
			if (flare) {
				const preset = (WAF.flare_presets || []).find(function(p){ return p.id === flare.flare_id; });
				const label  = flare.flare_id === 'custom' ? flare.custom_label : (preset ? preset.label : flare.flare_id);
				const color  = preset ? preset.color : '#9ca3af';
				flareBadge = '<span class="cfwaf-flare-badge" style="background:' + color + '22;color:' + color + ';border-color:' + color + '44">' + escHtml(label) + '</span>';
			}
			div.innerHTML =
				'<input type="checkbox" class="cfwaf-zone-check" value="' + escHtml(z.id) + '">' +
				'<div><div class="cfwaf-zone-name">' + escHtml(z.name) + flareBadge + '</div>' +
				'<div class="cfwaf-zone-plan">' + escHtml(z.plan) + '</div></div>';
			gridEl.appendChild(div);
		});
		updateDeployBtn();
	}

	delegate(document, 'click', '.cfwaf-zone-item', function (e, item) {
		if (e.target.type === 'checkbox') return;
		const cb = item.querySelector('input[type="checkbox"]');
		if (!cb) return;
		cb.checked = !cb.checked;
		item.classList.toggle('selected', cb.checked);
		updateDeployBtn();
	});

	on(qs('#cfwaf-select-all-zones'), 'change', function (e) {
		qsa('.cfwaf-zone-check').forEach(function (cb) {
			cb.checked = e.target.checked;
			const item = cb.closest('.cfwaf-zone-item');
			if (item) item.classList.toggle('selected', e.target.checked);
		});
		updateDeployBtn();
	});

	on(qs('#cfwaf-zone-search'), 'input', function (e) {
		const q = e.target.value.toLowerCase();
		qsa('.cfwaf-zone-item').forEach(function (item) {
			const name = (item.querySelector('.cfwaf-zone-name') || {}).textContent || '';
			item.style.display = name.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
		});
	});

	// ── Domain profiles ───────────────────────────────────────────────────────

	let activeDomainProfileId = WAF.active_domain_profile_id || 'default';

	function renderDomainProfileSelect() {
		const sel = qs('#cfwaf-domain-profile-select');
		if (!sel) return;
		sel.innerHTML = (WAF.domain_profiles || []).map(function (p) {
			return '<option value="' + p.id + '"' + (p.id === activeDomainProfileId ? ' selected' : '') + '>' + p.name + '</option>';
		}).join('');
		updateDomainDeleteBtn();
	}

	function updateDomainDeleteBtn() {
		const btn = qs('#cfwaf-domain-profile-delete');
		if (btn) btn.disabled = activeDomainProfileId === 'default';
	}

	function applyDomainProfile(zoneIds) {
		const idSet = new Set(zoneIds);
		qsa('.cfwaf-zone-check').forEach(function (cb) {
			const checked = idSet.has(cb.value);
			cb.checked = checked;
			const item = cb.closest('.cfwaf-zone-item');
			if (item) item.classList.toggle('selected', checked);
		});
		updateDeployBtn();
	}

	on(qs('#cfwaf-domain-profile-select'), 'change', function () {
		const id = this.value;
		activeDomainProfileId = id;
		const profile = (WAF.domain_profiles || []).find(function (p) { return p.id === id; });
		if (profile) applyDomainProfile(profile.zone_ids || []);
		updateDomainDeleteBtn();
		ajax('wpwaf_domain_profile_switch', { profile_id: id }, function () {});
	});

	on(qs('#cfwaf-domain-profile-save-current'), 'click', function () {
		const ids = qsa('.cfwaf-zone-check:checked').map(function (cb) { return cb.value; });
		const btn = qs('#cfwaf-domain-profile-save-current');
		if (btn) { btn.textContent = 'Saving\u2026'; btn.disabled = true; }
		ajax('wpwaf_domain_profile_save', { profile_id: activeDomainProfileId, zone_ids: JSON.stringify(ids) }, function (res) {
			if (btn) { btn.textContent = 'Save'; btn.disabled = false; }
			res.success ? toast('Domain profile saved') : toast(((res.data && res.data.message) || 'Could not save'), 'error');
		});
	});

	on(qs('#cfwaf-domain-profile-new'), 'click', function () {
		if ((WAF.domain_profiles || []).length >= 10) {
			toast('Maximum of 10 domain profiles reached', 'error'); return;
		}
		const name = prompt('Domain profile name:');
		if (!name || !name.trim()) return;
		const ids = qsa('.cfwaf-zone-check:checked').map(function (cb) { return cb.value; });
		ajax('wpwaf_domain_profile_create', { name: name.trim(), zone_ids: JSON.stringify(ids) }, function (res) {
			if (!res.success) { toast(((res.data && res.data.message) || 'Could not save profile'), 'error'); return; }
			WAF.domain_profiles   = res.data.domain_profiles;
			activeDomainProfileId = res.data.profile_id;
			renderDomainProfileSelect();
			toast('Domain profile \u201c' + name.trim() + '\u201d created');
		});
	});

	on(qs('#cfwaf-domain-profile-delete'), 'click', function () {
		if (activeDomainProfileId === 'default') return;
		const profile = (WAF.domain_profiles || []).find(function (p) { return p.id === activeDomainProfileId; });
		const name    = profile ? profile.name : activeDomainProfileId;
		if (!confirm('Delete domain profile \u201c' + name + '\u201d? This cannot be undone.')) return;
		ajax('wpwaf_domain_profile_delete', { profile_id: activeDomainProfileId }, function (res) {
			if (!res.success) { toast((res.data.message || 'Could not delete'), 'error'); return; }
			WAF.domain_profiles   = res.data.domain_profiles;
			activeDomainProfileId = res.data.active_domain_profile_id;
			renderDomainProfileSelect();
			// Clear zone selection when falling back to Default (empty)
			if (activeDomainProfileId === 'default') applyDomainProfile([]);
			toast('Domain profile deleted');
		});
	});

	// Populate domain profile select once zones are loaded
	const _origRenderZones = renderZones;
	renderZones = function (list) {
		_origRenderZones(list);
		renderDomainProfileSelect();
		// Apply active domain profile's zone selection on load
		const active = (WAF.domain_profiles || []).find(function (p) { return p.id === activeDomainProfileId; });
		if (active && active.zone_ids && active.zone_ids.length) applyDomainProfile(active.zone_ids);
	};

	function updateDeployBtn() {
		const n   = qsa('.cfwaf-zone-check:checked').length;
		const btn = qs('#cfwaf-confirm-deploy');
		if (!btn) return;
		btn.disabled = n === 0;
		btn.innerHTML = '<span class="dashicons dashicons-upload"></span> Deploy to ' + n + ' Zone' + (n !== 1 ? 's' : '');
		const pv = qs('#cfwaf-preview-deploy');
		if (pv) pv.disabled = n === 0;
	}

	on(qs('#cfwaf-confirm-deploy'), 'click', function () {
		const ids = qsa('.cfwaf-zone-check:checked').map(function (cb) { return cb.value; });
		if (!ids.length) return;
		const replaceAll = qs('#cfwaf-replace-all') && qs('#cfwaf-replace-all').checked;
		if (replaceAll && !window.confirm('Replace all custom rules in ' + ids.length + ' zone(s)? Custom rules you created in Cloudflare will be deleted and only the plugin\'s rules will remain. You can undo this deploy afterwards.')) return;
		const btn = qs('#cfwaf-confirm-deploy');
		btn.innerHTML = '<span class="dashicons dashicons-update"></span> Deploying…';
		btn.disabled  = true;
		ajax('wpwaf_deploy_rules', { zone_ids: ids, settings: JSON.stringify(settings), replace_all: replaceAll ? '1' : '0', zone_names: JSON.stringify(namesFor(ids)) }, function (res) {
			btn.disabled = false;
			updateDeployBtn();
			const resultsEl = qs('#cfwaf-deploy-results');
			if (!resultsEl) return;
			if (!res.success) {
				const msg = (res.data && res.data.message) ? res.data.message : 'Deploy failed.';
				resultsEl.innerHTML = '<div class="cfwaf-result-item fail">' + window.wpwafIconText('x', msg) + '</div>';
				toast(msg, 'error');
				return;
			}
			const results = (res.data && res.data.results) ? res.data.results : {};
			const okIds   = Object.keys(results).filter(function (zid) { return results[zid].success; });
			resultsEl.innerHTML = resultItems(results) + (okIds.length ? undoBar(okIds, 'deploy') : '');
			hidePreview();
			const sc = (res.data && res.data.success_count) || 0;
			const rc = (res.data && res.data.rule_count)    || 0;
			const fc = (res.data && res.data.fail_count)    || 0;
			if (sc > 0) toast('Deployed ' + rc + ' rules to ' + sc + ' zone(s)!');
			if (fc > 0) toast(fc + ' zone(s) failed. See the results below.', 'error');
			historyLoaded = false;
			recheck(okIds);
		});
	});

	/** Result lines for a deploy, update or undo: zone ID => {success, message}. */
	function resultItems(results) {
		return Object.keys(results).map(function (zid) {
			const r      = results[zid];
			const cls    = r.success ? 'ok' : 'fail';
			const icon   = window.wpwafIcon(r.success ? 'check' : 'x');
			const extra  = r.profile_name ? ' (' + escHtml(r.profile_name) + ')' : '';
			const detail = escHtml(r.message || (r.success ? 'Done.' : 'Unknown error'));
			return '<div class="cfwaf-result-item ' + cls + '">' + icon + ' <strong>' + escHtml(zoneName(zid)) + '</strong>' + extra + ': ' + detail + '</div>';
		}).join('');
	}

	function namesFor(ids) {
		const out = {};
		ids.forEach(function (zid) { out[zid] = zoneName(zid); });
		return out;
	}

	function zoneName(zid) {
		const z = zones.find(function (x) { return x.id === zid; });
		if (z) return z.name;
		if (checkResults[zid] && checkResults[zid].name) return checkResults[zid].name;
		return historyNames[zid] || zid;
	}

	function batchesOf(list) {
		const size = parseInt(WAF.check_batch, 10) || 10;
		const out  = [];
		for (let i = 0; i < list.length; i += size) out.push(list.slice(i, i + size));
		return out;
	}

	// ── Preview: what a deploy would change ───────────────────────────────────

	function hidePreview() {
		const el = qs('#cfwaf-preview');
		if (el) { el.hidden = true; el.innerHTML = ''; }
	}

	on(qs('#cfwaf-preview-deploy'), 'click', function () {
		const ids = qsa('.cfwaf-zone-check:checked').map(function (cb) { return cb.value; });
		const el  = qs('#cfwaf-preview');
		if (!ids.length || !el) return;
		const btn        = this;
		const replaceAll = qs('#cfwaf-replace-all') && qs('#cfwaf-replace-all').checked;
		const batches    = batchesOf(ids);
		const results    = [];
		btn.disabled     = true;
		el.hidden        = false;
		el.innerHTML     = '<p class="cfwaf-hint" role="status">Comparing the rules on ' + ids.length + ' site' + (ids.length !== 1 ? 's' : '') + '…</p>';
		(function next() {
			if (!batches.length) {
				btn.disabled = false;
				renderPreview(el, results);
				return;
			}
			const batch = batches.shift();
			ajax('wpwaf_preview_deploy', { zone_ids: batch, settings: JSON.stringify(settings), replace_all: replaceAll ? '1' : '0' }, function (res) {
				if (!res.success) {
					batch.forEach(function (zid) { results.push({ zone_id: zid, status: 'error', message: (res.data && res.data.message) || 'The preview failed.', changes: [] }); });
				} else {
					(res.data.results || []).forEach(function (r) { results.push(r); });
				}
				next();
			});
		})();
	});

	function renderPreview(el, results) {
		const changing = results.filter(function (r) { return r.status === 'changes'; });
		const same     = results.filter(function (r) { return r.status === 'same'; });
		const errors   = results.filter(function (r) { return r.status === 'error'; });
		let html = '<div class="cfwaf-preview__head"><strong>Preview: ' + changing.length + ' of ' + results.length + ' site' + (results.length !== 1 ? 's' : '') + ' would change</strong>' +
			'<button type="button" class="cfwaf-btn cfwaf-btn-sm" id="cfwaf-preview-close">Close</button></div>' +
			'<p class="cfwaf-hint">Nothing has been changed yet. This compares the settings on this screen with the rules on each site now.</p>';
		changing.forEach(function (r) {
			html += '<div class="cfwaf-preview__zone"><div class="cfwaf-preview__name">' + escHtml(zoneName(r.zone_id)) + '</div><ul class="cfwaf-preview__list">';
			(r.changes || []).forEach(function (c) {
				const kind = { add: 'added', remove: 'removed', change: 'changes' }[c.kind] || c.kind;
				html += '<li><strong>' + escHtml(c.rule) + '</strong> <span class="cfwaf-preview__kind cfwaf-preview__kind--' + escHtml(c.kind) + '">' + escHtml(kind) + '</span>';
				if (c.notes && c.notes.length) html += ' ' + escHtml(c.notes.join(' '));
				if ((c.added && c.added.length) || (c.removed && c.removed.length)) {
					html += '<ul class="cfwaf-preview__diff">';
					(c.added || []).forEach(function (t) { html += '<li class="plus"><span aria-hidden="true">+</span> <code>' + escHtml(t) + '</code></li>'; });
					(c.removed || []).forEach(function (t) { html += '<li class="minus"><span aria-hidden="true">&minus;</span> <code>' + escHtml(t) + '</code></li>'; });
					html += '</ul>';
				}
				html += '</li>';
			});
			if (r.others_removed) html += '<li><strong>Other custom rules</strong> <span class="cfwaf-preview__kind cfwaf-preview__kind--remove">removed</span> Replace all deletes ' + r.others_removed + ' custom rule' + (r.others_removed !== 1 ? 's' : '') + ' you made in Cloudflare.</li>';
			if (r.order_fix) html += '<li><strong>Order</strong> The plugin’s rules move back above your other custom rules, so Rule 1 runs first.</li>';
			html += '</ul></div>';
		});
		if (errors.length) {
			html += '<div class="cfwaf-preview__zone">' + errors.map(function (r) {
				return '<div class="cfwaf-result-item fail">' + window.wpwafIcon('x') + ' <strong>' + escHtml(zoneName(r.zone_id)) + '</strong>: ' + escHtml(r.message) + '</div>';
			}).join('') + '</div>';
		}
		if (same.length) {
			html += '<p class="cfwaf-preview__same">' + window.wpwafIcon('circle-check') + ' No change on ' + same.length + ' site' + (same.length !== 1 ? 's' : '') + ': ' + escHtml(same.map(function (r) { return zoneName(r.zone_id); }).join(', ')) + '.</p>';
		}
		el.innerHTML = html;
		el.hidden    = false;
		on(qs('#cfwaf-preview-close'), 'click', hidePreview);
		el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}

	// ── Undo ──────────────────────────────────────────────────────────────────

	function undoBar(ids, what) {
		return '<div class="cfwaf-undo-bar"><span>Need to roll back?</span> <button type="button" class="cfwaf-btn cfwaf-btn-sm cfwaf-undo-btn" data-ids="' + escHtml(ids.join(',')) + '" data-what="' + escHtml(what) + '">' +
			window.wpwafIcon('undo') + ' Undo this ' + escHtml(what) + '</button></div>';
	}

	/** Undoes the last deploy on zones, in batches. done(results) gets zone ID => result. */
	function runUndo(ids, force, done) {
		const batches = batchesOf(ids);
		const results = {};
		(function next() {
			if (!batches.length) { done(results); return; }
			const batch = batches.shift();
			ajax('wpwaf_undo_deploy', { zone_ids: batch, force: force ? '1' : '0', zone_names: JSON.stringify(namesFor(batch)) }, function (res) {
				if (res.success) {
					Object.assign(results, res.data.results || {});
				} else {
					batch.forEach(function (zid) { results[zid] = { success: false, message: (res.data && res.data.message) || 'Undo failed.' }; });
				}
				next();
			});
		})();
	}

	delegate(document, 'click', '.cfwaf-undo-btn', function (e, btn) {
		const ids  = (btn.dataset.ids || '').split(',').filter(Boolean);
		const what = btn.dataset.what || 'deploy';
		if (!ids.length) return;
		if (!window.confirm('Undo this ' + what + ' on ' + ids.length + ' site' + (ids.length !== 1 ? 's' : '') + '? Their rules go back to what they were before it.')) return;
		const target = btn.closest('.cfwaf-undo-bar') || btn.parentNode;
		btn.disabled = true;
		target.innerHTML = '<span role="status">Undoing…</span>';
		runUndo(ids, false, function (results) {
			const changed = Object.keys(results).filter(function (zid) { return results[zid].code === 'changed'; });
			const finish  = function () {
				const ok = Object.keys(results).filter(function (zid) { return results[zid].success; });
				target.outerHTML = '<div class="cfwaf-undo-results">' + resultItems(results) + '</div>';
				if (ok.length) toast('Undone on ' + ok.length + ' site' + (ok.length !== 1 ? 's' : ''));
				if (ok.length < Object.keys(results).length) toast('Some sites were not undone. See the results.', 'error');
				historyLoaded = false;
				if (qs('#cfwaf-tab-history.active')) loadHistory();
				recheck(ok);
			};
			if (changed.length && window.confirm(changed.length + ' site' + (changed.length !== 1 ? 's' : '') + ' changed after this ' + what + ' (in Cloudflare or from another site), so ' + (changed.length !== 1 ? 'they were' : 'it was') + ' not undone. Undo anyway and replace that change too?')) {
				runUndo(changed, true, function (forced) { Object.assign(results, forced); finish(); });
				return;
			}
			finish();
		});
	});

	// ── Rule check: which sites need a deploy ──────────────────────────────────
	// Compares each zone's rules with what every Rule Profile builds now
	// (WPWAF_Rule_Check), in batches, and marks each zone in the grid. With
	// "All accounts" it also checks the zones of every other connected account.

	const checkResults = {};
	let checkRunning   = false;
	let checkStale     = false;
	let checkFromDaily = '';
	const historyNames = {};
	let historyLoaded  = false;
	const RC = {
		current:  { label: 'Up to date',      icon: 'circle-check', order: 4 },
		outdated: { label: 'Out of date',     icon: 'alert',        order: 1 },
		changed:  { label: 'Changed',         icon: 'alert',        order: 0 },
		none:     { label: 'No rules',        icon: 'info',         order: 3 },
		error:    { label: 'Could not check', icon: 'x',            order: 2 },
	};

	// Results of the last daily check, until "Check sites" runs.
	if (WAF.last_check && WAF.last_check.time) {
		Object.keys(WAF.last_check.results || {}).forEach(function (zid) { checkResults[zid] = WAF.last_check.results[zid]; });
		checkFromDaily = WAF.last_check.when || fmtTime(WAF.last_check.time);
	}

	function checkScope() {
		const s = qs('#cfwaf-check-scope');
		return s ? s.value : 'account';
	}

	function inGrid(zid) {
		return zones.some(function (z) { return z.id === zid; });
	}

	function isOtherAccount(r) {
		return r.account && r.account !== WAF.active_id;
	}

	/** Zones whose results show: this account's, or every account's. */
	function visibleChecks() {
		return Object.keys(checkResults).filter(function (zid) {
			return checkScope() === 'all' || inGrid(zid);
		});
	}

	function rcPill(r) {
		const meta = RC[r.status] || RC.error;
		const text = meta.label + (r.profile && (r.status === 'current' || r.status === 'outdated' || r.status === 'changed') ? ' · ' + r.profile : '');
		return '<span class="cfwaf-rc-pill cfwaf-rc--' + escHtml(r.status) + '" title="' + escHtml(r.message) + '">' + window.wpwafIcon(meta.icon) + '<span>' + escHtml(text) + '</span></span>';
	}

	function paintZoneCheck(zid) {
		const cb = qsa('.cfwaf-zone-check').find(function (c) { return c.value === zid; });
		if (!cb || !cb.nextElementSibling) return;
		let slot = cb.nextElementSibling.querySelector('.cfwaf-zone-check-state');
		if (!slot) {
			slot = document.createElement('div');
			slot.className = 'cfwaf-zone-check-state';
			cb.nextElementSibling.appendChild(slot);
		}
		slot.innerHTML = checkResults[zid] ? rcPill(checkResults[zid]) : '';
	}

	function needsDeploy(r) {
		return r.status === 'outdated' || r.status === 'changed';
	}

	function activeProfileName() {
		const p = (WAF.profiles || []).find(function (x) { return x.id === activeProfileId; });
		return p ? p.name : 'Default';
	}

	function fmtTime(ts) {
		return new Date(ts * 1000).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
	}

	function renderCheckSummary() {
		const statusEl = qs('#cfwaf-check-status');
		const listEl   = qs('#cfwaf-check-list');
		const selBtn   = qs('#cfwaf-select-outdated');
		const updBtn   = qs('#cfwaf-update-sites');
		const ids      = visibleChecks();
		if (!statusEl || !listEl || !selBtn || !updBtn || checkRunning) return;
		if (!ids.length) {
			listEl.hidden = true;
			selBtn.hidden = true;
			updBtn.hidden = true;
			return;
		}

		const counts = { current: 0, outdated: 0, changed: 0, none: 0, error: 0 };
		ids.forEach(function (zid) { counts[checkResults[zid].status] = (counts[checkResults[zid].status] || 0) + 1; });
		const parts = [];
		if (counts.outdated) parts.push(counts.outdated + ' out of date');
		if (counts.changed)  parts.push(counts.changed + ' changed');
		if (counts.current)  parts.push(counts.current + ' up to date');
		if (counts.none)     parts.push(counts.none + ' without the plugin’s rules');
		if (counts.error)    parts.push(counts.error + ' could not be checked');
		statusEl.textContent = (checkStale ? 'A Rule Profile changed after this check. Check again. ' : '') +
			(checkFromDaily ? 'Daily check, ' + checkFromDaily + ': ' : 'Checked ') +
			ids.length + ' site' + (ids.length !== 1 ? 's' : '') + ': ' + parts.join(', ') + '.';

		// Sites that need attention, worst first.
		const rows = ids.filter(function (zid) { return checkResults[zid].status !== 'current'; })
			.sort(function (a, b) {
				return ((RC[checkResults[a].status] || RC.error).order - (RC[checkResults[b].status] || RC.error).order) || zoneName(a).localeCompare(zoneName(b));
			});
		listEl.hidden    = rows.length === 0;
		listEl.innerHTML = rows.map(function (zid) {
			const r      = checkResults[zid];
			const acct   = isOtherAccount(r) && r.account_label ? ' <span class="cfwaf-rc-acct">' + escHtml(r.account_label) + '</span>' : '';
			const differ = r.rules && r.rules.length ? ' Different from ' + escHtml(r.profile || 'the profile') + ': ' + escHtml(r.rules.join(', ')) + '.' : '';
			return '<div class="cfwaf-rc-row"><strong>' + escHtml(zoneName(zid)) + acct + '</strong>' + rcPill(r) +
				'<span class="cfwaf-rc-msg">' + escHtml(r.message) + differ + '</span></div>';
		}).join('');

		// Deploy uses the Rule Profile on this screen and this account, so offer the sites that need it.
		const want = ids.filter(function (zid) { return inGrid(zid) && needsDeploy(checkResults[zid]) && checkResults[zid].profile_id === activeProfileId; });
		selBtn.hidden      = false;
		selBtn.disabled    = want.length === 0;
		selBtn.dataset.ids = want.join(',');
		selBtn.textContent = want.length
			? 'Select ' + want.length + ' site' + (want.length !== 1 ? 's' : '') + ' that need ' + activeProfileName()
			: 'No sites need ' + activeProfileName();

		// Every site that needs a deploy and whose Rule Profile is known, each with its own.
		const upd = updatable();
		updBtn.hidden   = false;
		updBtn.disabled = upd.length === 0;
		updBtn.title    = 'Deploy each site with its own Rule Profile';
		updBtn.textContent = upd.length ? 'Update ' + upd.length + ' site' + (upd.length !== 1 ? 's' : '') : 'No sites to update';
	}

	function updatable() {
		return visibleChecks().filter(function (zid) {
			const r = checkResults[zid];
			return needsDeploy(r) && r.profile_known && r.profile_id;
		});
	}

	/** Checks zones: items are {id, account, account_label, name}; account '' is the active one. */
	function runCheck(items) {
		if (checkRunning || !items.length) return;
		const btn      = qs('#cfwaf-check-sites');
		const statusEl = qs('#cfwaf-check-status');
		const groups   = [];
		items.forEach(function (it) {
			const last = groups[groups.length - 1];
			if (last && last.account === (it.account || '') && last.items.length < (parseInt(WAF.check_batch, 10) || 10)) {
				last.items.push(it);
			} else {
				groups.push({ account: it.account || '', items: [it] });
			}
		});
		checkRunning   = true;
		checkFromDaily = '';
		if (btn) btn.disabled = true;
		let done = 0;
		(function next() {
			if (!groups.length) {
				checkRunning = false;
				checkStale   = false;
				if (btn) btn.disabled = false;
				renderCheckSummary();
				return;
			}
			const g = groups.shift();
			if (statusEl) statusEl.textContent = 'Checking ' + (done + 1) + '–' + (done + g.items.length) + ' of ' + items.length + ' sites…';
			const ids = g.items.map(function (it) { return it.id; });
			ajax('wpwaf_check_rules', { zone_ids: ids, account: g.account }, function (res) {
				const list = (res.success && res.data && res.data.results) || [];
				g.items.forEach(function (it) {
					const r = list.find(function (x) { return x.zone_id === it.id; }) ||
						{ zone_id: it.id, status: 'error', message: (res.data && res.data.message) || 'The check failed.', rules: [] };
					r.account       = it.account || WAF.active_id;
					r.account_label = it.account_label || '';
					r.name          = it.name || zoneName(it.id);
					checkResults[it.id] = r;
					paintZoneCheck(it.id);
				});
				done += g.items.length;
				next();
			});
		})();
	}

	/** Checks zones again after a deploy, update or undo, if they were checked. */
	function recheck(ids) {
		const items = ids.filter(function (zid) { return checkResults[zid]; }).map(function (zid) {
			const r = checkResults[zid];
			return { id: zid, account: r.account || '', account_label: r.account_label || '', name: r.name || '' };
		});
		if (items.length) runCheck(items);
	}

	on(qs('#cfwaf-check-sites'), 'click', function () {
		if (checkScope() !== 'all') {
			runCheck(zones.map(function (z) { return { id: z.id, account: WAF.active_id, account_label: '', name: z.name }; }));
			return;
		}
		const statusEl = qs('#cfwaf-check-status');
		const btn      = this;
		btn.disabled   = true;
		if (statusEl) statusEl.textContent = 'Listing the zones of every account…';
		ajax('wpwaf_check_accounts', {}, function (res) {
			btn.disabled = false;
			if (!res.success) {
				if (statusEl) statusEl.textContent = (res.data && res.data.message) || 'Could not list the accounts.';
				return;
			}
			const items = [];
			const failed = [];
			(res.data.accounts || []).forEach(function (a) {
				if (a.message) { failed.push(a.label + ': ' + a.message); return; }
				a.zones.forEach(function (z) { items.push({ id: z.id, account: a.id, account_label: a.label, name: z.name }); });
			});
			if (failed.length) toast('Not checked: ' + failed.join('; '), 'error');
			runCheck(items);
		});
	});

	on(qs('#cfwaf-check-scope'), 'change', renderCheckSummary);

	on(qs('#cfwaf-select-outdated'), 'click', function () {
		const want = new Set((this.dataset.ids || '').split(',').filter(Boolean));
		if (!want.size) return;
		applyDomainProfile(Array.from(want));
		toast(want.size + ' site' + (want.size !== 1 ? 's' : '') + ' selected');
	});

	// ── Update sites: each with its own Rule Profile ───────────────────────────

	on(qs('#cfwaf-update-sites'), 'click', function () {
		const el = qs('#cfwaf-update-confirm');
		if (!el) return;
		const ids     = updatable();
		const groups  = {};
		const changed = [];
		ids.forEach(function (zid) {
			const r   = checkResults[zid];
			const key = r.profile || r.profile_id;
			(groups[key] = groups[key] || []).push(zid);
			if (r.status === 'changed') changed.push(zid);
		});
		const unknown = visibleChecks().filter(function (zid) { return needsDeploy(checkResults[zid]) && !checkResults[zid].profile_known; });
		const label   = function (zid) {
			const r = checkResults[zid];
			return zoneName(zid) + (isOtherAccount(r) && r.account_label ? ' (' + r.account_label + ')' : '');
		};
		let html = '<p><strong>Deploy each site below with its own saved Rule Profile.</strong> Other custom rules on the sites are kept, and you can undo the update afterwards.</p><ul class="cfwaf-update__groups">';
		Object.keys(groups).sort().forEach(function (name) {
			html += '<li><strong>' + escHtml(name) + '</strong> (' + groups[name].length + '): ' + escHtml(groups[name].map(label).join(', ')) + '</li>';
		});
		html += '</ul>';
		if (changed.length) html += '<p class="cfwaf-update__warn">' + window.wpwafIcon('alert') + ' Edited after the last deploy, so updating replaces those edits: ' + escHtml(changed.map(label).join(', ')) + '.</p>';
		if (unknown.length) html += '<p class="cfwaf-hint">Not included, because no deploy from this site is recorded and their Rule Profile is unknown: ' + escHtml(unknown.map(label).join(', ')) + '. Select them in the grid and deploy them with the profile you want.</p>';
		html += '<div class="cfwaf-update__actions"><button type="button" class="cfwaf-btn cfwaf-btn-deploy" id="cfwaf-update-go">Update ' + ids.length + ' site' + (ids.length !== 1 ? 's' : '') + '</button> <button type="button" class="cfwaf-btn" id="cfwaf-update-cancel">Cancel</button></div>';
		el.innerHTML = html;
		el.hidden    = false;
		on(qs('#cfwaf-update-cancel'), 'click', function () { el.hidden = true; el.innerHTML = ''; });
		on(qs('#cfwaf-update-go'), 'click', function () { runUpdate(ids, el); });
	});

	function runUpdate(ids, el) {
		const run     = Date.now().toString(36);
		const groups  = [];
		const size    = parseInt(WAF.check_batch, 10) || 10;
		ids.forEach(function (zid) {
			const acct = checkResults[zid].account || WAF.active_id;
			const last = groups[groups.length - 1];
			if (last && last.account === acct && last.ids.length < size) last.ids.push(zid);
			else groups.push({ account: acct, ids: [zid] });
		});
		const results = {};
		let done = 0;
		el.innerHTML = '<p role="status" id="cfwaf-update-progress">Updating…</p>';
		(function next() {
			if (!groups.length) {
				const ok = Object.keys(results).filter(function (zid) { return results[zid].success; });
				el.innerHTML = '<div class="cfwaf-update__done"><strong>Update finished: ' + ok.length + ' of ' + ids.length + ' site' + (ids.length !== 1 ? 's' : '') + ' updated.</strong></div>' +
					resultItems(results) + (ok.length ? undoBar(ok, 'update') : '') +
					'<div class="cfwaf-update__actions"><button type="button" class="cfwaf-btn cfwaf-btn-sm" id="cfwaf-update-close">Close</button></div>';
				on(qs('#cfwaf-update-close'), 'click', function () { el.hidden = true; el.innerHTML = ''; });
				if (ok.length) toast('Updated ' + ok.length + ' site' + (ok.length !== 1 ? 's' : ''));
				if (ok.length < ids.length) toast((ids.length - ok.length) + ' site(s) failed. See the results.', 'error');
				historyLoaded = false;
				recheck(ok);
				return;
			}
			const g = groups.shift();
			const p = qs('#cfwaf-update-progress');
			if (p) p.textContent = 'Updating ' + (done + 1) + '–' + (done + g.ids.length) + ' of ' + ids.length + ' sites…';
			const items = g.ids.map(function (zid) { return { zone_id: zid, profile_id: checkResults[zid].profile_id }; });
			ajax('wpwaf_update_sites', { items: JSON.stringify(items), account: g.account === WAF.active_id ? '' : g.account, run: run, zone_names: JSON.stringify(namesFor(g.ids)) }, function (res) {
				if (res.success) {
					Object.assign(results, res.data.results || {});
				} else {
					g.ids.forEach(function (zid) { results[zid] = { success: false, message: (res.data && res.data.message) || 'Update failed.' }; });
				}
				done += g.ids.length;
				next();
			});
		})();
	}

	// Keep the marks when the zone grid is drawn again, and show the last check.
	const _renderZonesBeforeCheck = renderZones;
	renderZones = function (list) {
		_renderZonesBeforeCheck(list);
		Object.keys(checkResults).forEach(paintZoneCheck);
		renderCheckSummary();
	};

	// ── Deploy history ────────────────────────────────────────────────────────

	const ACTIONS = { deploy: 'Deploy', update: 'Update sites', undo: 'Undo' };

	function loadHistory() {
		const el = qs('#cfwaf-history-list');
		if (!el) return;
		el.innerHTML = '<p class="cfwaf-hint" role="status">Loading…</p>';
		ajax('wpwaf_deploy_history', {}, function (res) {
			if (!res.success) {
				el.innerHTML = '<p class="cfwaf-notice cfwaf-notice-error">' + escHtml((res.data && res.data.message) || 'Could not load the history.') + '</p>';
				return;
			}
			historyLoaded = true;
			const events = res.data.events || [];
			if (!events.length) {
				el.innerHTML = '<p class="cfwaf-hint">No deploys from this site yet.</p>';
				return;
			}
			el.innerHTML = events.map(function (e) {
				e.zones.forEach(function (z) { if (z.name) historyNames[z.zone_id] = z.name; });
				const failed   = e.zones.filter(function (z) { return !z.ok; }).length;
				const undoIds  = e.zones.filter(function (z) { return z.can_undo; }).map(function (z) { return z.zone_id; });
				const profiles = Array.from(new Set(e.zones.map(function (z) { return z.profile_name; }).filter(Boolean)));
				const meta     = [e.when || fmtTime(e.time), 'by ' + (e.user_name || 'unknown')];
				if (e.account_label) meta.push(e.account_label);
				if (profiles.length) meta.push(profiles.join(', '));
				if (e.replace_all) meta.push('Replace all');
				let html = '<div class="cfwaf-hist"><div class="cfwaf-hist__head"><div class="cfwaf-hist__what">' +
					'<span class="cfwaf-hist__action cfwaf-hist__action--' + escHtml(e.action) + '">' + escHtml(ACTIONS[e.action] || e.action) + '</span> ' +
					'<strong>' + e.zones.length + ' site' + (e.zones.length !== 1 ? 's' : '') + '</strong>' + (failed ? ' <span class="cfwaf-hist__failed">' + failed + ' failed</span>' : '') +
					'<div class="cfwaf-hist__meta">' + escHtml(meta.join(' · ')) + '</div></div>';
				if (undoIds.length) {
					html += '<button type="button" class="cfwaf-btn cfwaf-btn-sm cfwaf-undo-btn" data-ids="' + escHtml(undoIds.join(',')) + '" data-what="' + (e.action === 'update' ? 'update' : 'deploy') + '">' +
						window.wpwafIcon('undo') + ' Undo' + (undoIds.length < e.zones.length ? ' on ' + undoIds.length : '') + '</button>';
				}
				html += '</div><details class="cfwaf-hist__sites"><summary>Show sites</summary><ul>';
				e.zones.forEach(function (z) {
					html += '<li class="' + (z.ok ? 'ok' : 'fail') + '">' + window.wpwafIcon(z.ok ? 'check' : 'x') + ' <strong>' + escHtml(z.name || z.zone_id) + '</strong>' +
						(z.profile_name ? ' (' + escHtml(z.profile_name) + ')' : '') + ': ' + escHtml(z.message) +
						(z.undone ? ' <span class="cfwaf-hist__undone">Undone ' + escHtml(z.undone_text || fmtTime(z.undone)) + '</span>' : '') + '</li>';
				});
				return html + '</ul></details></div>';
			}).join('');
		});
	}

	delegate(document, 'click', '.cfwaf-tab[data-tab="history"]', function () {
		if (!historyLoaded) loadHistory();
	});
	on(qs('#cfwaf-history-refresh'), 'click', loadHistory);

	// ── Save / Reset settings ──────────────────────────────────────────────────
	// ── Profile management ────────────────────────────────────────────────────

	let activeProfileId = WAF.active_profile_id || 'default';

	function renderProfileSelect() {
		const sel = qs('#cfwaf-profile-select');
		if (!sel) return;
		sel.innerHTML = (WAF.profiles || []).map(function (p) {
			return '<option value="' + p.id + '"' + (p.id === activeProfileId ? ' selected' : '') + '>' + p.name + '</option>';
		}).join('');
		updateProfileDeleteBtn();
		updateSaveLabel();
	}

	function updateProfileDeleteBtn() {
		const btn = qs('#cfwaf-profile-delete');
		if (btn) btn.disabled = activeProfileId === 'default';
	}

	function updateSaveLabel() {
		const btn = qs('#cfwaf-save-settings');
		if (!btn) return;
		const profiles = WAF.profiles || [];
		const active   = profiles.find(function (p) { return p.id === activeProfileId; });
		const name     = active ? active.name : 'Default';
		btn.innerHTML  = '<span class="dashicons dashicons-saved"></span> Save: ' + name;
		renderCheckSummary(); // its select button names the active profile
	}

	on(qs('#cfwaf-profile-select'), 'change', function () {
		const id = this.value;
		if (id === activeProfileId) return;
		ajax('wpwaf_profile_switch', { profile_id: id }, function (res) {
			if (!res.success) { toast('Could not load profile', 'error'); return; }
			activeProfileId  = res.data.profile_id;
			settings         = res.data.settings;
			syncToUI();
			updateProfileDeleteBtn();
			updateSaveLabel();
			// Populate notes for the loaded profile
			const notesEl  = qs('#cfwaf-profile-notes');
			const profile   = (WAF.profiles || []).find(function (p) { return p.id === activeProfileId; });
			if (notesEl) notesEl.value = (profile && profile.notes) ? profile.notes : '';
			toast('Profile loaded');
		});
	});

	on(qs('#cfwaf-profile-new'), 'click', function () {
		if ((WAF.profiles || []).length >= 10) {
			toast('Maximum of 10 profiles reached', 'error'); return;
		}
		const name = prompt('Profile name:');
		if (!name || !name.trim()) return;
		syncFromUI();
		const notesEl = qs('#cfwaf-profile-notes');
		const notes   = notesEl ? notesEl.value : '';
		ajax('wpwaf_profile_create', { name: name.trim(), notes: notes, settings: JSON.stringify(settings) }, function (res) {
			if (!res.success) { toast((res.data.message || 'Could not create profile'), 'error'); return; }
			WAF.profiles    = res.data.profiles;
			activeProfileId = res.data.profile_id;
			renderProfileSelect();
			toast('Profile \u201c' + name.trim() + '\u201d created');
		});
	});

	on(qs('#cfwaf-profile-delete'), 'click', function () {
		if (activeProfileId === 'default') return;
		const profiles = WAF.profiles || [];
		const active   = profiles.find(function (p) { return p.id === activeProfileId; });
		const name     = active ? active.name : activeProfileId;
		if (!confirm('Delete profile \u201c' + name + '\u201d? This cannot be undone.')) return;
		ajax('wpwaf_profile_delete', { profile_id: activeProfileId }, function (res) {
			if (!res.success) { toast((res.data.message || 'Could not delete profile'), 'error'); return; }
			WAF.profiles    = res.data.profiles;
			activeProfileId = res.data.active_profile_id;
			renderProfileSelect();
			toast('Profile deleted');
		});
	});

	renderProfileSelect();

	// Populate notes for active profile on page load
	(function () {
		const notesEl = qs('#cfwaf-profile-notes');
		const profile  = (WAF.profiles || []).find(function (p) { return p.id === activeProfileId; });
		if (notesEl && profile && profile.notes) notesEl.value = profile.notes;
	})();

	// ── Save settings ─────────────────────────────────────────────────────────

	on(qs('#cfwaf-save-settings'), 'click', function () {
		syncFromUI();
		const btn      = qs('#cfwaf-save-settings');
		const notesEl  = qs('#cfwaf-profile-notes');
		const notes    = notesEl ? notesEl.value : '';
		btn.innerHTML  = '<span class="dashicons dashicons-update"></span> Saving\u2026';
		btn.disabled   = true;
		ajax('wpwaf_save_settings', { settings: JSON.stringify(settings), active_profile: activeProfileId, profile_notes: notes }, function (res) {
			btn.disabled  = false;
			updateSaveLabel();
			// Keep local profiles notes in sync
			if (res.success) {
				const profile = (WAF.profiles || []).find(function (p) { return p.id === activeProfileId; });
				if (profile) profile.notes = notes;
			}
			if (res.success && Object.keys(checkResults).length) { checkStale = true; renderCheckSummary(); }
			res.success ? toast('Settings saved!') : toast('Save failed', 'error');
		});
	});

	on(qs('#cfwaf-reset-settings'), 'click', function () {
		if (!confirm('Reset all WAF rule settings to defaults? This cannot be undone.')) return;
		settings = JSON.parse(JSON.stringify(WAF.defaults));
		syncToUI();
		toast('Settings reset to defaults.');
	});

	// ── Expression preview ─────────────────────────────────────────────────────
	on(qs('#cfwaf-refresh-preview'), 'click', refreshPreview);

	// Character count against Cloudflare's 4,096-character limit per expression.
	function exprLength(rule) {
		const limit = WAF.expression_limit || 4096;
		const len   = (rule.expression || '').length;
		const cls   = len >= limit ? 'is-over' : (len >= 3500 ? 'is-near' : '');
		let html = '<p class="cfwaf-expr-length ' + cls + '">' + len.toLocaleString('en-US') + ' / ' + limit.toLocaleString('en-US') + ' characters</p>';
		if (len >= limit) {
			html += '<p class="cfwaf-expr-length is-over">' + (rule.action === 'skip'
				? 'Too long to deploy. Turn off service IP lists in this order: Better Stack (verified anyway), then ManageWP, then ShortPixel. Or move IPs from Your server IPs to IP Access Rules.'
				: 'Too long to deploy. Turn off some options in this rule.') + '</p>';
		}
		return html;
	}

	function refreshPreview() {
		syncFromUI();
		const con = qs('#cfwaf-expressions-container');
		if (!con) return;
		con.innerHTML = '<div class="cfwaf-loading-state"><span class="cfwaf-spinner"></span> Building expressions\u2026</div>';
		ajax('wpwaf_preview_rules', { settings: JSON.stringify(settings) }, function (res) {
			con.innerHTML = '';
			if (!res.success) { con.innerHTML = '<p class="cfwaf-notice cfwaf-notice-error">Failed to generate expressions.</p>'; return; }
			const rules = (res.data && res.data.rules) ? res.data.rules : [];
			if (!rules.length) { con.innerHTML = '<p class="cfwaf-hint">No rules are currently enabled.</p>'; return; }
			rules.forEach(function (rule) {
				const cls = rule.action === 'skip' ? 'cfwaf-badge-skip' : rule.action === 'block' ? 'cfwaf-badge-block' : 'cfwaf-badge-challenge';
				const div = document.createElement('div');
				div.className = 'cfwaf-expr-block';
				div.innerHTML =
					'<div class="cfwaf-expr-header">' +
					'<h4>' + escHtml(rule.description) + ' <span class="cfwaf-action-badge ' + cls + '">' + rule.action.toUpperCase() + '</span></h4>' +
					'<button class="cfwaf-copy-btn" data-expr="' + escHtml(rule.expression) + '">Copy</button>' +
					'</div>' +
					'<div class="cfwaf-expr-body"><code>' + escHtml(rule.expression) + '</code></div>' +
					exprLength(rule);
				con.appendChild(div);
			});
		});
	}

	delegate(document, 'click', '.cfwaf-copy-btn', function (e, btn) {
		const expr = btn.dataset.expr;
		if (navigator.clipboard) {
			navigator.clipboard.writeText(expr).then(function () {
				btn.textContent = 'Copied!';
				setTimeout(function () { btn.textContent = 'Copy'; }, 2000);
			});
		} else {
			const ta = document.createElement('textarea');
			ta.value = expr;
			ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
			document.body.appendChild(ta);
			ta.select();
			document.execCommand('copy');
			ta.remove();
			btn.textContent = 'Copied!';
			setTimeout(function () { btn.textContent = 'Copy'; }, 2000);
		}
	});

	// ── Zone rules inspection ──────────────────────────────────────────────────
	on(qs('#cfwaf-inspect-zone'), 'click', function () {
		const zid = qs('#cfwaf-zone-inspect') ? qs('#cfwaf-zone-inspect').value : '';
		if (!zid) return;
		const out = qs('#cfwaf-zone-rules-output');
		if (!out) return;
		out.innerHTML = '<div class="cfwaf-loading-state"><span class="cfwaf-spinner"></span> Loading rules\u2026</div>';
		ajax('wpwaf_list_zone_rules', { zone_id: zid }, function (res) {
			out.innerHTML = '';
			if (!res.success) { out.innerHTML = '<p class="cfwaf-notice cfwaf-notice-error">' + escHtml((res.data && res.data.message) || 'Error loading rules.') + '</p>'; return; }
			const rules = (res.data && res.data.rules) ? res.data.rules : [];
			if (!rules.length) { out.innerHTML = '<p class="cfwaf-hint">No WAF custom rules found on this zone.</p>'; return; }
			rules.forEach(function (r) {
				const cls   = r.action === 'skip' ? 'cfwaf-badge-skip' : r.action === 'block' ? 'cfwaf-badge-block' : 'cfwaf-badge-challenge';
				const dot   = r.enabled ? '\u25cf' : '\u25cb';
				const color = r.enabled ? '#059669' : '#dc2626';
				const div   = document.createElement('div');
				div.className = 'cfwaf-zone-rule-item';
				div.innerHTML =
					'<h4>' + escHtml(r.description || 'Unnamed Rule') +
					' <span class="cfwaf-action-badge ' + cls + '">' + escHtml((r.action || '').toUpperCase()) + '</span>' +
					' <span style="font-size:11px;color:' + color + '">' + dot + (r.enabled ? ' Active' : ' Disabled') + '</span></h4>' +
					'<code style="font-size:11px;word-break:break-all;display:block;margin-top:4px">' + escHtml(r.expression || '') + '</code>';
				out.appendChild(div);
			});
		});
	});

	// ── Rule Details accordion ─────────────────────────────────────────────────
	delegate(document, 'click', '.cfwaf-detail-header', function (e, header) {
		const key  = header.dataset.detail;
		const body = qs('#cfwaf-detail-' + key);
		if (!body) return;
		const isOpen = body.classList.contains('open');
		body.classList.toggle('open', !isOpen);
		header.classList.toggle('open', !isOpen);
	});

	// ── Multi-account ──────────────────────────────────────────────────────────
	function renderAccountsList() {
		const list = qs('#cfwaf-accounts-list');
		if (!list) return;
		list.innerHTML = '';
		accounts.forEach(function (acc) {
			const isActive = acc.id === activeId;
			const method   = acc.auth_method === 'key' ? 'Email + Key' : 'API Token';
			const expTs    = acc.expires_at || 0;
			const expStr   = expTs > 0
				? ' · Expires ' + new Date(expTs * 1000).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
				: ' · Saved forever';
			const div = document.createElement('div');
			div.className = 'cfwaf-account-item' + (isActive ? ' active-account' : '');
			div.innerHTML =
				'<div>' +
				'<div class="cfwaf-account-item-name">' + escHtml(acc.label || 'Unnamed') + '</div>' +
				'<div class="cfwaf-account-item-meta">' + escHtml(method + expStr) + '</div>' +
				'</div>' +
				'<span class="cfwaf-account-badge' + (isActive ? ' active' : '') + '">' + (isActive ? 'Active' : 'Inactive') + '</span>' +
				'<div class="cfwaf-account-item-actions">' +
				(!isActive ? '<button type="button" class="cfwaf-btn-account-switch" data-account-id="' + escHtml(acc.id) + '">Switch</button>' : '') +
				'<button type="button" class="cfwaf-btn-account-edit" data-edit-id="' + escHtml(acc.id) + '">Edit</button>' +
				'<button type="button" class="cfwaf-btn-account-delete" data-account-id="' + escHtml(acc.id) + '">Remove</button>' +
				'</div>';
			list.appendChild(div);
		});
		const wrapper = list.parentElement;
		if (wrapper) wrapper.style.display = accounts.length ? '' : 'none';
		const title = qs('#cfwaf-form-title');
		if (title) title.textContent = accounts.length ? 'Add Another Account' : 'Connect Cloudflare Account';
	}

	delegate(document, 'click', '.cfwaf-btn-account-switch', function (e, btn) {
		const id = btn.dataset.accountId;
		if (!id) return;
		ajax('wpwaf_switch_account', { account_id: id }, function (res) {
			if (!res.success) return;
			accounts = res.data.accounts;
			activeId = res.data.active_id;
			renderAccountsList();
			setConnected('Switched to account');
			zones = [];
			loadZones();
		});
	});

	delegate(document, 'click', '.cfwaf-btn-account-delete', function (e, btn) {
		if (!confirm('Remove this account? This cannot be undone.')) return;
		const id = btn.dataset.accountId;
		ajax('wpwaf_delete_account', { account_id: id }, function (res) {
			if (!res.success) return;
			accounts = res.data.accounts;
			activeId = res.data.active_id;
			renderAccountsList();
			toast('Account removed');
			if (!accounts.length) {
				const badge = qs('#cfwaf-token-status');
				if (badge) { badge.textContent = 'Not Connected'; badge.classList.remove('connected'); }
			}
		});
	});

	delegate(document, 'click', '.cfwaf-btn-account-edit', function (e, btn) {
		const id  = btn.dataset.editId;
		const acc = accounts.find(function (a) { return a.id === id; });
		if (!acc) return;

		// Prefill label
		if (qs('#cfwaf-account-label'))      qs('#cfwaf-account-label').value = acc.label || '';
		if (qs('#cfwaf-editing-account-id')) qs('#cfwaf-editing-account-id').value = acc.id;

		// Prefill expiry selects - pick closest option
		var expiresAt = acc.expires_at || 0;
		var expiryVal = '0'; // forever
		if (expiresAt > 0) {
			var remaining = expiresAt - Math.floor(Date.now() / 1000);
			if (remaining <= 3600)      expiryVal = '3600';
			else if (remaining <= 28800) expiryVal = '28800';
			else                         expiryVal = '86400';
		}
		if (qs('#cfwaf-token-expiry')) qs('#cfwaf-token-expiry').value = expiryVal;
		if (qs('#cfwaf-key-expiry'))   qs('#cfwaf-key-expiry').value   = expiryVal;

		// Open panel and set auth method tab
		const details = qs('#cfwaf-add-account-details');
		if (details) details.open = true;
		if (qs('#cfwaf-form-title')) qs('#cfwaf-form-title').textContent = 'Edit Account';
		const method = acc.auth_method || 'token';
		qsa('.cfwaf-auth-tab').forEach(function (t) { t.classList.toggle('active', t.dataset.method === method); });
		if (qs('#cfwaf-auth-token')) qs('#cfwaf-auth-token').style.display = method === 'key' ? 'none' : '';
		if (qs('#cfwaf-auth-key'))   qs('#cfwaf-auth-key').style.display   = method === 'key' ? '' : 'none';

		// Show cancel buttons
		qsa('.cfwaf-btn-cancel-form').forEach(function(b) { b.style.display = ''; });
		// Scroll into view
		const card = qs('.cfwaf-card-token');
		if (card) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	});

	// ── Country grid picker ────────────────────────────────────────────────────
	function initCountryPicker() {
		const grid      = qs('#cfwaf-country-grid');
		const searchEl  = qs('#cfwaf-country-search');
		const selAllEl  = qs('#cfwaf-country-select-all');
		const clrAllEl  = qs('#cfwaf-country-clear-all');
		const countEl   = qs('#cfwaf-country-count');
		const emptyEl   = qs('#cfwaf-country-empty');
		if (!grid) return;

		// Region country codes
		var REGIONS = {
			'north-america': ['US','CA','MX'],
			'europe': ['AL','AD','AT','BY','BE','BA','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IS','IE','IT','LV','LI','LT','LU','MT','MD','MC','ME','MK','NL','NO','PL','PT','RO','RU','SM','RS','SK','SI','ES','SE','CH','UA','GB'],
			'asia': ['AF','AM','AZ','BH','BD','BT','BN','KH','CN','GE','HK','IN','ID','IR','IQ','IL','JP','JO','KZ','KW','KG','LA','LB','MY','MV','MN','MM','NP','KP','OM','PK','PH','QA','SA','SG','KR','LK','SY','TW','TJ','TH','TL','TR','TM','AE','UZ','VN','YE'],
			'oceania': ['AU','FJ','KI','MH','FM','NR','NZ','PW','PG','WS','SB','TO','TV','VU'],
			'latin-america': ['AR','BB','BZ','BO','BR','CL','CO','CR','CU','DM','DO','EC','SV','GD','GT','GY','HT','HN','JM','MX','NI','PA','PY','PE','KN','LC','VC','TT','UY','VE'],
			'mena': ['DZ','BH','EG','IR','IQ','JO','KW','LB','LY','MA','OM','PS','QA','SA','SY','TN','AE','YE'],
			'gcc': ['BH','KW','OM','QA','SA','AE'],
			'africa': ['DZ','AO','BJ','BW','BF','BI','CV','CM','CF','TD','KM','CG','DJ','EG','GQ','ER','SZ','ET','GA','GM','GH','GN','GW','KE','LS','LR','LY','MG','MW','ML','MR','MU','MA','MZ','NA','NE','NG','RW','ST','SN','SC','SL','SO','ZA','SS','SD','TZ','TG','TN','UG','ZM','ZW']
		};

		var selected = new Set(getVal(settings, 'rule4.countries') || []);

		function countryItems() { return qsa('.cfwaf-zone-item[data-cc]', grid); }

		function syncSettings() {
			setVal(settings, 'rule4.countries', Array.from(selected));
		}

		function updateCount() {
			var n = selected.size;
			if (countEl) countEl.textContent = n + ' selected';
			if (selAllEl) selAllEl.checked = (n > 0 && n === countryItems().filter(function(i){ return i.style.display !== 'none'; }).length);
		}

		function renderGrid() {
			countryItems().forEach(function(item) {
				var cc = item.dataset.cc;
				var cb = item.querySelector('.cfwaf-country-check');
				var isSelected = selected.has(cc);
				if (cb) cb.checked = isSelected;
				item.classList.toggle('selected', isSelected);
			});
			updateCount();
			// Sync region button active states
			qsa('.cfwaf-region-btn').forEach(function(b) {
				var rCodes = REGIONS[b.dataset.region] || [];
				b.classList.toggle('active', rCodes.length > 0 && rCodes.every(function(cc) { return selected.has(cc); }));
			});
		}

		function filterGrid(q) {
			var visible = 0;
			countryItems().forEach(function(item) {
				var name = (item.querySelector('.cfwaf-zone-name') || {}).textContent || '';
				var cc   = item.dataset.cc || '';
				var match = !q || name.toLowerCase().indexOf(q) !== -1 || cc.toLowerCase().indexOf(q) !== -1;
				item.style.display = match ? '' : 'none';
				if (match) visible++;
			});
			if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
		}

		// Click on card toggles country
		delegate(grid, 'click', '.cfwaf-zone-item[data-cc]', function(e, item) {
			if (e.target.type === 'checkbox') return; // let change handle it
			var cc = item.dataset.cc;
			if (!cc) return;
			selected.has(cc) ? selected.delete(cc) : selected.add(cc);
			item.classList.toggle('selected', selected.has(cc));
			var cb = item.querySelector('.cfwaf-country-check');
			if (cb) cb.checked = selected.has(cc);
			syncSettings(); updateCount();
		});

		on(grid, 'change', function(e) {
			if (!e.target.classList.contains('cfwaf-country-check')) return;
			var cc = e.target.value;
			e.target.checked ? selected.add(cc) : selected.delete(cc);
			var item = e.target.closest('.cfwaf-zone-item');
			if (item) item.classList.toggle('selected', e.target.checked);
			syncSettings(); updateCount();
		});

		// Search
		if (searchEl) on(searchEl, 'input', function() { filterGrid(searchEl.value.toLowerCase()); });

		// Select All / Clear All
		if (selAllEl) on(selAllEl, 'change', function() {
			countryItems().forEach(function(item) {
				if (item.style.display === 'none') return;
				var cc = item.dataset.cc;
				selAllEl.checked ? selected.add(cc) : selected.delete(cc);
				var cb = item.querySelector('.cfwaf-country-check');
				if (cb) cb.checked = selAllEl.checked;
				item.classList.toggle('selected', selAllEl.checked);
			});
			syncSettings(); updateCount();
		});

		if (clrAllEl) on(clrAllEl, 'click', function() {
			selected.clear();
			renderGrid();
			syncSettings();
		});

		// Region quick-picks - additive, multiple can be active at once
		delegate(document, 'click', '.cfwaf-region-btn', function(e, btn) {
			var region = btn.dataset.region;
			var codes  = REGIONS[region] || [];
			// If all countries in this region are currently selected → deselect them (toggle off)
			// Otherwise → add them all (toggle on), even if some were already selected
			var allAlreadyOn = codes.every(function(cc) { return selected.has(cc); });
			codes.forEach(function(cc) {
				allAlreadyOn ? selected.delete(cc) : selected.add(cc);
			});
			// Update this button's active state based on whether all its countries are now selected
			btn.classList.toggle('active', !allAlreadyOn);
			// Sync all region buttons to reflect current selection state
			qsa('.cfwaf-region-btn').forEach(function(b) {
				var rCodes = REGIONS[b.dataset.region] || [];
				b.classList.toggle('active', rCodes.length > 0 && rCodes.every(function(cc) { return selected.has(cc); }));
			});
			renderGrid(); syncSettings();
		});

		// Expose for syncToUI
		window._cfwafPickerSetValue = function(vals) {
			selected = new Set(vals || []);
			renderGrid(); syncSettings();
		};
		window._cfwafPickerGetValue = function() { return Array.from(selected); };

		renderGrid();
	}

	// ── Cancel form button ───────────────────────────────────────────────────
	function resetAccountForm() {
		if (qs('#cfwaf-editing-account-id'))  qs('#cfwaf-editing-account-id').value = '';
		if (qs('#cfwaf-account-label'))       qs('#cfwaf-account-label').value = '';
		if (qs('#cfwaf-api-token'))           qs('#cfwaf-api-token').value = '';
		if (qs('#cfwaf-email'))               qs('#cfwaf-email').value = '';
		if (qs('#cfwaf-api-key'))             qs('#cfwaf-api-key').value = '';
		if (qs('#cfwaf-form-title'))          qs('#cfwaf-form-title').textContent = accounts.length ? 'Add Another Account' : 'Connect Cloudflare Account';
		qsa('.cfwaf-btn-cancel-form').forEach(function(b) { b.style.display = 'none'; });
		const details = qs('#cfwaf-add-account-details');
		if (details) details.open = false;
	}
	delegate(document, 'click', '.cfwaf-btn-cancel-form', function() {
		resetAccountForm();
	});

	// ── IP allowlist textarea ─────────────────────────────────────────────────
	function updateIPCount() {
		const ta = document.getElementById('cfwaf-allow-ips');
		const countEl = document.getElementById('cfwaf-allow-ips-count');
		if (!ta || !countEl) return;
		const ips = ta.value.split('\n').map(function(s){ return s.trim(); }).filter(function(s){ return s !== ''; });
		countEl.textContent = ips.length ? ips.length + ' IP' + (ips.length !== 1 ? 's' : '') + ' allowlisted' : '';
	}
	on(document.getElementById('cfwaf-allow-ips'), 'input', function() {
		syncFromUI();
		updateIPCount();
	});

	// ── Custom UA allowlist textarea ──────────────────────────────────────────
	function updateUACount() {
		const ta = document.getElementById('cfwaf-allow-uas');
		const countEl = document.getElementById('cfwaf-allow-uas-count');
		if (!ta || !countEl) return;
		const uas = ta.value.split('\n').map(function(s){ return s.trim(); }).filter(function(s){ return s !== ''; });
		countEl.textContent = uas.length ? uas.length + ' user agent' + (uas.length !== 1 ? 's' : '') + ' allowlisted' : '';
	}
	on(document.getElementById('cfwaf-allow-uas'), 'input', function() {
		syncFromUI();
		updateUACount();
	});

	// ── Custom expressions repeater ───────────────────────────────────────────

	function makeExprRow(value) {
		const row = document.createElement('div');
		row.className = 'cfwaf-expr-row';
		const inp = document.createElement('input');
		inp.type = 'text';
		inp.className = 'cfwaf-input cfwaf-expr-input';
		inp.value = value || '';
		inp.placeholder = 'starts_with(http.request.uri.path, "/surecart/webhooks")';
		inp.spellcheck = false;
		inp.autocomplete = 'off';
		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'cfwaf-expr-remove';
		btn.title = 'Remove';
		btn.textContent = '\u00d7';
		btn.addEventListener('click', function() { row.remove(); syncFromUI(); });
		row.appendChild(inp);
		row.appendChild(btn);
		return row;
	}

	function renderExpressionList(exprs) {
		const list = qs('#cfwaf-expressions-list');
		if (!list) return;
		list.innerHTML = '';
		if (!exprs || exprs.length === 0) {
			list.appendChild(makeExprRow(''));
		} else {
			exprs.forEach(function(expr) { list.appendChild(makeExprRow(expr)); });
		}
	}

	on(qs('#cfwaf-expr-add'), 'click', function() {
		const list = qs('#cfwaf-expressions-list');
		if (list) {
			list.appendChild(makeExprRow(''));
			list.lastElementChild.querySelector('.cfwaf-expr-input').focus();
		}
	});

	// ── Export / import settings ──────────────────────────────────────────────
	on(qs('#cfwaf-export-settings'), 'click', function () {
		syncFromUI();
		const payload = {
			_meta: { plugin: 'WP WAF Manager', version: WAF.version || '', rules: WAF.rules_date || '', exported: new Date().toISOString() },
			settings: settings,
		};
		const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
		const url  = URL.createObjectURL(blob);
		const a    = document.createElement('a');
		a.href     = url;
		a.download = 'wpwaf-settings-' + new Date().toISOString().replace(/:/g, '-').replace(/\..*/, '') + '.json';
		document.body.appendChild(a);
		a.click();
		a.remove();
		URL.revokeObjectURL(url);
		toast('Settings exported');
	});

	on(qs('#cfwaf-import-file'), 'change', function (e) {
		const input = e.target;
		const file  = input.files && input.files[0];
		if (!file) return;
		const reader = new FileReader();
		reader.onload = function (ev) {
			// The server converts files from any version, ignores unknown keys and saves the result.
			ajax('wpwaf_import_settings', { file: String(ev.target.result || ''), active_profile: activeProfileId }, function (res) {
				input.value = '';
				if (!res.success) {
					toast('Import failed: ' + ((res.data && res.data.message) || 'unknown error'), 'error');
					return;
				}
				settings = res.data.settings;
				syncToUI();
				toast(res.data.message);
			});
		};
		reader.onerror = function () { input.value = ''; toast('Could not read that file.', 'error'); };
		reader.readAsText(file);
	});

	on(qs('#cfwaf-rules-moved-dismiss'), 'click', function () {
		const box = qs('#cfwaf-rules-moved');
		if (box) box.remove();
		ajax('wpwaf_dismiss_rules_notice', {}, function () {});
	});

	// ── Expose settings helpers for export/import IIFE ───────────────────────
	window._cfwafGetSettings = function() { return settings; };
	window._cfwafSetSettings = function(s) { settings = s; };
	// Also expose sync functions
	window._cfwafSyncFromUI = syncFromUI;
	window._cfwafSyncToUI  = syncToUI;

	// ── Boot
	if (WAF.has_creds) {
		const badge = qs('#cfwaf-token-status');
		if (badge) { badge.textContent = 'Connected'; badge.classList.add('connected'); }
		loadZones();
	}

	showExpiryStatus('cfwaf-token-expiry-status', WAF.expires_at || 0);
	showExpiryStatus('cfwaf-key-expiry-status',   WAF.expires_at || 0);

	syncToUI();
	updateCountryPanel();
	initCountryPicker();

	// Show wpcron warning on load if already enabled in saved settings
	const wpcronWarn = qs('#cfwaf-wpcron-warning');
	const wpcronChk  = qs('#cfwaf-block-wpcron');
	if (wpcronWarn && wpcronChk && wpcronChk.checked) wpcronWarn.style.display = '';

	updateSaveLabel();

})();
