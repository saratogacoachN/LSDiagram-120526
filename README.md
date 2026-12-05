# Our Stories Across Generations — final Sandbox testing branch

Branch: `test/final-sandbox-purchase`

This is the separate testing copy for upload to `/offlinePWA-final-test/`. It is not production and is not approved for release.

## Before upload
1. Download this branch ZIP and extract it.
2. On the server, edit only `api/config.php` and enter the existing database username/password and PayPal Sandbox client ID/secret. Keep `PAYPAL_MODE` set to `sandbox` and `APP_SLUG` set to `diagrams`. Do not commit real credentials to GitHub.
3. Upload the complete extracted folder contents to `/offlinePWA-final-test/` only. Do not upload this branch to `/offlinePWA/` or `/offlinePWA-trial/`.

## Existing WordPress buy page
Use the existing page: https://selfhelpprojects.com/blog/buy-genogram-app/

Keep the page layout and these element IDs: `paypal-button-container`, `payment-result`, `serial-display`, and `serial-number`.

Replace the old PayPal SDK script tag and old `buy.js` script tag with this one script tag:

```html
<script src="https://selfhelpprojects.com/offlinePWA-final-test/buy.js" defer></script>
```

The new script obtains the Sandbox Client ID from `api/paypal-client-config.php`, loads the PayPal Sandbox SDK, and sends capture requests to this branch's `api/capture.php`. The public endpoint returns only the client ID, not the PayPal secret or database password. Remove the old PayPal SDK tag to avoid loading two SDKs.

## Test sequence
1. Make a Sandbox purchase on the existing WordPress buy page using a PayPal Sandbox buyer account.
2. Copy the serial displayed after payment.
3. Open the trial app in Edge, install it, then activate it with that serial.
4. In phpMyAdmin, open `pwa_simple` → `purchases`, locate the new serial, and confirm `status = downloaded` and `download_count = 1`.

## Database and isolation
The test app uses the existing `pwa_simple` database and `purchases` table. It does not delete existing rows. Browser storage and service-worker caches use test-specific names. License validation and payment capture run from this test folder. Purchase email/install links point to the test folder.

`buy-test.php` is retained as a fallback standalone Sandbox checkout page; the intended checkout is the existing WordPress page.

## Important
- This branch is for supervised Sandbox testing, not public release.
- `Guide.pdf` is a temporary copy and will need replacement after the guide rewrite.
- Keep credentials out of GitHub. Rotate any Sandbox credentials previously committed to repository history before release.
- Payment/security hardening can be completed later before public release.
