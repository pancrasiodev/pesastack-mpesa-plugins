(function () {
    'use strict';

    function initForms() {
        var forms = document.querySelectorAll('.pesastack-wp-form');
        forms.forEach(function (form) {
            if (form.dataset.psBound === '1') return;
            form.dataset.psBound = '1';

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                var wrapper = form.closest('.pesastack-wp-box');
                var statusBox = wrapper.querySelector('.pesastack-wp-status');
                var btn = form.querySelector('button[type="submit"]');
                var phoneInput = form.querySelector('input[name="phone"]');
                var amountInput = form.querySelector('input[name="amount"]');
                var refInput = form.querySelector('input[name="account_ref"]');
                var redirectUrl = form.dataset.redirectUrl || '';

                var phone = phoneInput ? phoneInput.value.trim() : '';
                var amount = amountInput ? amountInput.value.trim() : '';
                var accountRef = refInput ? refInput.value.trim() : 'Payment';

                if (!phone) {
                    showStatus(statusBox, 'error', 'Please enter your M-PESA phone number (e.g. 0712345678).');
                    return;
                }

                btn.disabled = true;
                var originalBtnText = btn.textContent;
                btn.textContent = 'Sending STK Push...';
                showStatus(statusBox, 'pending', 'Connecting to Safaricom M-PESA...');

                var body = new URLSearchParams();
                body.append('action', 'pesastack_wp_pay');
                body.append('nonce', (window.pesastack_wp_params && pesastack_wp_params.nonce) || '');
                body.append('phone', phone);
                body.append('amount', amount);
                body.append('account_ref', accountRef);

                fetch((window.pesastack_wp_params && pesastack_wp_params.ajax_url) || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && String(res.rescode) === '0' && res.checkout_id) {
                            showStatus(statusBox, 'pending', res.resmsg || 'Prompt sent! Enter your M-PESA PIN on your phone...');
                            pollStatus(res.checkout_id, statusBox, btn, originalBtnText, redirectUrl);
                        } else {
                            btn.disabled = false;
                            btn.textContent = originalBtnText;
                            showStatus(statusBox, 'error', (res && res.resmsg) || 'Unable to initiate M-PESA prompt.');
                        }
                    })
                    .catch(function () {
                        btn.disabled = false;
                        btn.textContent = originalBtnText;
                        showStatus(statusBox, 'error', 'Network error while contacting server. Please try again.');
                    });
            });
        });
    }

    function pollStatus(checkoutId, statusBox, btn, originalBtnText, redirectUrl) {
        var attempts = 0;
        var maxAttempts = 24; // ~72s

        var timer = setInterval(function () {
            attempts++;
            if (attempts > maxAttempts) {
                clearInterval(timer);
                btn.disabled = false;
                btn.textContent = originalBtnText;
                showStatus(statusBox, 'error', 'Payment confirmation timed out. If you completed the payment, check your M-PESA SMS.');
                return;
            }

            var body = new URLSearchParams();
            body.append('action', 'pesastack_wp_scan');
            body.append('nonce', (window.pesastack_wp_params && pesastack_wp_params.nonce) || '');
            body.append('checkout_id', checkoutId);

            fetch((window.pesastack_wp_params && pesastack_wp_params.ajax_url) || '/wp-admin/admin-ajax.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res) return;
                    if (res.status === 'completed' || String(res.rescode) === '0') {
                        clearInterval(timer);
                        btn.disabled = false;
                        btn.textContent = originalBtnText;
                        var receiptText = res.receipt ? (' Receipt: <strong>' + escapeHtml(res.receipt) + '</strong>') : '';
                        showStatus(statusBox, 'success', (res.resmsg || 'Payment confirmed!') + receiptText);
                        if (redirectUrl) {
                            setTimeout(function () { window.location.href = redirectUrl; }, 1500);
                        }
                    } else if (res.status === 'failed' || String(res.rescode) === '1') {
                        clearInterval(timer);
                        btn.disabled = false;
                        btn.textContent = originalBtnText;
                        showStatus(statusBox, 'error', res.resmsg || 'Transaction cancelled or failed.');
                    }
                })
                .catch(function () { /* keep polling */ });
        }, 3000);
    }

    function showStatus(el, type, html) {
        if (!el) return;
        el.style.display = 'block';
        el.className = 'pesastack-wp-status pesastack-wp-status-' + type;
        el.innerHTML = html;
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (s) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[s];
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initForms);
    } else {
        initForms();
    }
})();
