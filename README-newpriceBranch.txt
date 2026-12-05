# $49.99 PayPal Sandbox Test Copy

This branch is a copy of the final sandbox test package, with the purchase price changed to $49.99 and PayPal capture validation added to check the amount/currency against the configured price.

## Before uploading
1. Configure DB and PayPal Sandbox credentials in api/config.php.
2. Confirm PAYPAL_MODE remains sandbox.
3. Upload the branch-root files into the test folder after preserving the old folder by renaming it.
4. Test only with a PayPal Sandbox buyer account.

The public app URL/folder path is intentionally unchanged. No live-payment configuration is enabled.
