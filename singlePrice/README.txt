Our Stories Across Generations — Single-Price Checkout Prepared Files
================================================================

PURPOSE
This folder is a prepared, centralized-price copy for future release setup.
The price is set to $49.99 USD. The existing final Sandbox testing files
outside this folder are not changed by this prepared set.

IMPORTANT
This set remains Sandbox-only. api/config.php rejects any mode other than
Sandbox. Do not commit real credentials. This set has not been deployed or
tested against PayPal Live. It is a prepared future replacement set, not a
production-ready live checkout.

FILES IN THIS FOLDER
---------------------
api/config.php
  Defines the single price source: PRODUCT_PRICE = '49.99' and
  PRODUCT_CURRENCY = 'USD'. When changing price later, edit only these
  configuration values (for code-managed pricing). Keep credentials private.

api/paypal-client-config.php
  Public configuration endpoint sends client ID, currency, and configured
  price to the checkout script. It does not expose server secrets.

buy.js
  Retrieves currency and price from that endpoint. The PayPal order amount
  is no longer hardcoded in JavaScript.

api/capture.php
  Retrieves the PayPal order before capture, checks the order amount and
  currency against the configured values, and checks the expected app
  purchase metadata. Only if those checks pass does it capture payment.
  It verifies the captured amount/currency again before writing a purchase
  record. The amount is checked using integer cents, not floating-point
  arithmetic. Existing serial-number, DB, and email flow is retained.

buy-test.php
  Displays the configured price rather than a hardcoded display amount.

HOW TO SUBSTITUTE THESE FILES LATER
----------------------------------
Do not substitute them now. Continue beta testing with your current files.

When the app is ready for release:
1. Confirm the final price. This prepared copy uses $49.99 USD.
2. Download this repository branch and unzip it, or use the files in this
   singlePrice folder as the prepared replacements.
3. On the server, replace the corresponding files in the checkout folder
   with the files from this singlePrice folder, preserving the subfolders:
   - api/config.php
   - api/paypal-client-config.php
   - api/capture.php
   - buy.js
   - buy-test.php (only if you use the standalone Sandbox page)
4. For api/config.php, retain the real hosting DB username/password and
   PayPal credentials from the server copy. Do not overwrite those with
   repository placeholders. This prepared version is Sandbox-only, so do
   not switch it to Live for release without the separate Live configuration
   and security review.
5. The existing WordPress buy page is outside the repository. Its visible
   price text/code snippet must also be updated to match the chosen price.
   This folder does not automatically edit that WordPress page.
6. Before public release, prepare/test the Live PayPal configuration,
   complete security review, and verify purchase, capture, serial email,
   activation, and database recording in a controlled release test.

PRICE CHANGE IN FUTURE
----------------------
To change the price in this prepared set, edit only PRODUCT_PRICE in
api/config.php (for example, change '49.99' to '59.99'). Keep
PRODUCT_CURRENCY aligned with the currency intended for checkout.
The checkout script, standalone Sandbox display, and server-side capture
validation obtain the price from this central setting.

CAUTION
-------
This folder is a reference/prepared set. It is intentionally separate from
the files currently being used for final Sandbox testing. Do not upload or
mix these files into the live or active test installation until you are
ready to apply the change and test it.
