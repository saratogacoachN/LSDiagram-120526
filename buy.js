/* Our Stories Across Generations — centralized-price Sandbox checkout.
   Price and currency are supplied by api/paypal-client-config.php (api/config.php). */
(function () {
  'use strict';
  var API_BASE = 'https://selfhelpprojects.com/offlinePWA-final-test/api/';
  var CAPTURE_URL = API_BASE + 'capture.php';
  var CLIENT_CONFIG_URL = API_BASE + 'paypal-client-config.php';
  var ORDER_REFERENCE_ID = 'diagrams-license';
  var ORDER_CUSTOM_ID = 'diagrams-serial-license';
  var ORDER_DESCRIPTION = 'Our Stories Across Generations - Lifetime License';

  function showError(message) {
    var resultDiv = document.getElementById('payment-result');
    if (resultDiv) { resultDiv.style.color = '#dc2626'; resultDiv.textContent = message; }
  }
  function startPayPal(clientId, currency, price) {
    var sdk = document.createElement('script');
    sdk.src = 'https://www.paypal.com/sdk/js?client-id=' + encodeURIComponent(clientId) + '&currency=' + encodeURIComponent(currency) + '&intent=capture';
    sdk.onload = function () {
      if (!window.paypal || !window.paypal.Buttons) { showError('PayPal could not be loaded. Please refresh and try again.'); return; }
      window.paypal.Buttons({
        style: { layout: 'vertical', color: 'blue', shape: 'rect', label: 'pay' },
        createOrder: function (data, actions) {
          return actions.order.create({ purchase_units: [{
            reference_id: ORDER_REFERENCE_ID, custom_id: ORDER_CUSTOM_ID, description: ORDER_DESCRIPTION,
            amount: { currency_code: currency, value: price }
          }]});
        },
        onApprove: function (data) {
          var resultDiv = document.getElementById('payment-result');
          if (resultDiv) { resultDiv.style.color = '#6b7280'; resultDiv.textContent = 'Processing payment...'; }
          return fetch(CAPTURE_URL, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ orderID: data.orderID }) })
            .then(function (response) { return response.text().then(function (raw) { var body = null; try { body = raw ? JSON.parse(raw) : null; } catch (parseError) { var detail = raw ? raw.replace(/\s+/g, ' ').slice(0, 500) : '(empty response body)'; throw new Error('Capture endpoint returned a non-JSON response (HTTP ' + response.status + '). Diagnostic details: ' + detail); } if (!body) { throw new Error('Capture endpoint returned an empty response (HTTP ' + response.status + ').'); } if (!response.ok) throw new Error(body.message || ('Payment capture failed (HTTP ' + response.status + ').')); return body; }); })
            .then(function (result) {
              if (!result.success) throw new Error(result.message || 'Payment failed. Please try again.');
              if (resultDiv) { resultDiv.style.color = '#16a34a'; resultDiv.textContent = result.message || 'Payment complete!'; }
              var serial = document.getElementById('serial-number');
              var display = document.getElementById('serial-display');
              if (serial) serial.textContent = result.serial;
              if (display) display.style.display = 'block';
              showInstallLink();
              addCopyButton(result.serial);
            })
            .catch(function (error) { showError(error.message || 'Error processing payment. Please contact admin@selfhelpprojects.com'); });
        },
        onError: function () { showError('PayPal encountered an error. Please try again.'); },
        onCancel: function () {
          var resultDiv = document.getElementById('payment-result');
          if (resultDiv) { resultDiv.style.color = '#6b7280'; resultDiv.textContent = 'Payment cancelled. You can try again anytime.'; }
        }
      }).render('#paypal-button-container');
    };
    sdk.onerror = function () { showError('PayPal could not be loaded. Please check your connection and try again.'); };
    document.head.appendChild(sdk);
  }
  function showInstallLink() {
    var install = document.getElementById('install-link');
    if (!install) {
      install = document.createElement('div');
      install.id = 'install-link';
      var display = document.getElementById('serial-display');
      if (display) display.appendChild(install);
    }
    if (!install) return;
    install.style.cssText = 'display:block;margin-top:18px;padding-top:14px;border-top:1px solid #d1d5db;text-align:center;';
    install.innerHTML = '<strong>Next step:</strong><p>Click the button below to open the app and install/activate your license.</p><a href="https://selfhelpprojects.com/offlinePWA-final-test/working-ecoMap-2.html" target="_self" style="display:inline-block;margin-top:10px;padding:12px 18px;background:#1769aa;color:#fff;text-decoration:none;border-radius:7px;font-weight:bold;cursor:pointer;">Open Our Stories Across Generations</a>';
  }
  function addCopyButton(serialText) {
    if (document.getElementById('copy-serial-btn')) return;
    var copyBtn = document.createElement('button');
    copyBtn.id = 'copy-serial-btn'; copyBtn.type = 'button'; copyBtn.textContent = 'Copy Serial Number';
    copyBtn.style.cssText = 'margin:12px auto 0;padding:8px 16px;background:#16a34a;color:#fff;border:0;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;display:block;';
    copyBtn.onclick = function () {
      function success() { copyBtn.textContent = 'Copied!'; copyBtn.style.background = '#15803d'; }
      function fallback() {
        var temp = document.createElement('textarea'); temp.value = serialText; document.body.appendChild(temp); temp.select();
        try { document.execCommand('copy'); success(); } catch (e) { copyBtn.textContent = 'Copy failed'; }
        document.body.removeChild(temp);
      }
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(serialText).then(success).catch(fallback); else fallback();
    };
    var serial = document.getElementById('serial-number');
    if (serial && serial.parentNode) serial.parentNode.insertBefore(copyBtn, serial.nextSibling);
  }
  function init() {
    if (!document.getElementById('paypal-button-container')) { showError('The purchase page is missing the PayPal button area. Please contact admin.'); return; }
    fetch(CLIENT_CONFIG_URL, { cache: 'no-store' })
      .then(function (response) { if (!response.ok) throw new Error('Purchase configuration could not be loaded.'); return response.json(); })
      .then(function (config) {
        if (!config.clientId) throw new Error('PayPal Sandbox Client ID is missing from api/config.php.');
        if (!config.price || !config.currency) throw new Error('Configured price or currency is missing.');
        startPayPal(config.clientId, config.currency, config.price);
      })
      .catch(function (error) { showError(error.message || 'Unable to prepare the purchase. Please contact admin.'); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
}());
