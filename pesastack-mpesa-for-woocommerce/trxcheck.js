/**
 * M-Pesa Checkout & Real-time Status Verification
 */
(function() {
    var pollTimer = null;
    var countdown = 60;
    var currentCheckoutId = '';

    function getSiteUrl() {
        return (window.woompesa_params && window.woompesa_params.ajax_url) 
            ? window.woompesa_params.ajax_url 
            : (window.location.protocol + "//" + window.location.host + "/");
    }

    function showStatus(type, message) {
        var box = document.getElementById("mpesa_status_box");
        var text = document.getElementById("mpesa_status_text");
        var spinner = document.getElementById("mpesa_spinner");
        if (!box) return;

        box.className = "mpesa-status-box " + type;
        box.style.display = "flex";
        if (text) text.innerHTML = message;
        if (spinner) {
            spinner.style.display = (type === "waiting") ? "block" : "none";
        }
    }

    // Expose pay function with unique woompesa_ prefix (with window.pay alias for compatibility)
    window.woompesa_pay = window.pay = function() {
        var payBtn = document.getElementById("pay_btn");
        var phoneInput = document.getElementById("mpesa_phone");
        var orderIdInput = document.getElementById("mpesa_order_id");
        var nonceInput = document.getElementById("mpesa_nonce");

        var phone = phoneInput ? phoneInput.value.trim() : "";
        var orderId = orderIdInput ? orderIdInput.value.trim() : "";
        var nonce = nonceInput ? nonceInput.value.trim() : "";

        if (payBtn) {
            payBtn.disabled = true;
            payBtn.innerHTML = "Sending Prompt...";
        }

        showStatus("waiting", "Initiating M-Pesa STK push prompt to your phone...");

        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
            if (this.readyState === 4) {
                if (this.status === 200) {
                    try {
                        var res = JSON.parse(this.responseText);
                        if (res.rescode === 0 || res.rescode === "0") {
                            currentCheckoutId = res.checkout_id || "";
                            var txidElem = document.getElementById("txid");
                            if (txidElem) txidElem.value = currentCheckoutId;

                            if (payBtn) payBtn.innerHTML = "Waiting for PIN...";
                            startPolling(orderId, currentCheckoutId, nonce);
                        } else {
                            if (payBtn) {
                                payBtn.disabled = false;
                                payBtn.innerHTML = "Pay with M-PESA";
                            }
                            showStatus("error", res.resmsg || "Unable to send M-Pesa prompt. Please check your phone number and try again.");
                        }
                    } catch (e) {
                        if (payBtn) {
                            payBtn.disabled = false;
                            payBtn.innerHTML = "Pay with M-PESA";
                        }
                        showStatus("error", "Unexpected server response. Please try again.");
                    }
                } else {
                    if (payBtn) {
                        payBtn.disabled = false;
                        payBtn.innerHTML = "Pay with M-PESA";
                    }
                    showStatus("error", "Network error connecting to payment gateway.");
                }
            }
        };

        var postUrl = getSiteUrl();
        var separator = postUrl.indexOf('?') !== -1 ? '&' : '?';
        xhttp.open("POST", postUrl + separator + "payment_action=1", true);
        xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        xhttp.send("order_id=" + encodeURIComponent(orderId) + "&phone=" + encodeURIComponent(phone) + "&nonce=" + encodeURIComponent(nonce) + "&type=STK");
    };

    function startPolling(orderId, checkoutId, nonce) {
        if (pollTimer) clearInterval(pollTimer);
        countdown = 60;

        pollTimer = setInterval(function() {
            countdown -= 3;
            if (countdown <= 0) {
                clearInterval(pollTimer);
                var payBtn = document.getElementById("pay_btn");
                if (payBtn) {
                    payBtn.disabled = false;
                    payBtn.innerHTML = "Check Status / Retry";
                }
                showStatus("waiting", "Prompt timed out. If you entered your PIN, please wait a moment or click Check Status.");
                return;
            }

            checkStatus(orderId, checkoutId, nonce);
        }, 3000);

        // Immediate first check
        checkStatus(orderId, checkoutId, nonce);
    }

    window.checkStatus = function(orderId, checkoutId, nonce) {
        if (!orderId) {
            var orderIdInput = document.getElementById("mpesa_order_id");
            orderId = orderIdInput ? orderIdInput.value.trim() : "";
        }
        if (!checkoutId) {
            var txidElem = document.getElementById("txid");
            checkoutId = txidElem ? txidElem.value.trim() : currentCheckoutId;
        }
        if (!nonce) {
            var nonceInput = document.getElementById("mpesa_nonce");
            nonce = nonceInput ? nonceInput.value.trim() : "";
        }

        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
            if (this.readyState === 4 && this.status === 200) {
                try {
                    var obj = JSON.parse(this.responseText);
                    if (obj.rescode === 0 || obj.rescode === "0") {
                        // Payment Confirmed!
                        if (pollTimer) clearInterval(pollTimer);
                        showStatus("success", "Payment confirmed. Redirecting to your order confirmation...");
                        var payBtn = document.getElementById("pay_btn");
                        if (payBtn) payBtn.style.display = "none";

                        setTimeout(function() {
                            window.location.href = obj.redirect_url || (window.location.protocol + "//" + window.location.host + "/");
                        }, 1200);
                    } else if (obj.rescode === 1 || obj.rescode === "1") {
                        // Payment Failed or Cancelled
                        if (pollTimer) clearInterval(pollTimer);
                        var payBtn2 = document.getElementById("pay_btn");
                        if (payBtn2) {
                            payBtn2.disabled = false;
                            payBtn2.innerHTML = "Try Again";
                        }
                        showStatus("error", obj.resmsg || "Transaction was cancelled or declined. Please try again.");
                    } else {
                        // Still pending (rescode === 2)
                        showStatus("waiting", "PIN prompt sent to phone. Enter PIN on your phone (" + Math.max(0, countdown) + "s remaining)...");
                    }
                } catch (e) {}
            }
        };

        var postUrl = getSiteUrl();
        var separator = postUrl.indexOf('?') !== -1 ? '&' : '?';
        xhttp.open("POST", postUrl + separator + "scanner_action=1", true);
        xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        xhttp.send("order_id=" + encodeURIComponent(orderId) + "&checkout_id=" + encodeURIComponent(checkoutId) + "&nonce=" + encodeURIComponent(nonce));
    };

    window.woompesa_check_status = window.checkStatus = window.x = function() {
        if (currentCheckoutId) {
            checkStatus(document.getElementById("mpesa_order_id")?.value, currentCheckoutId, document.getElementById("mpesa_nonce")?.value);
        }
    };

    // Auto-bind pay button if present
    document.addEventListener("DOMContentLoaded", function() {
        var payBtn = document.getElementById("pay_btn");
        if (payBtn && !payBtn.onclick) {
            payBtn.addEventListener("click", window.woompesa_pay);
        }
    });
})();