<?php

// Blokbay Crypto Payment Gateway for Blesta (en_us).
$lang['Blokbay.pay'] = 'Pay with crypto';
$lang['Blokbay.intro'] = 'Pay in USDC, USDT, ETH, BTC or SOL from your own wallet. You choose the coin on the next page.';
$lang['Blokbay.unsupported'] = 'Crypto payment is not available for invoices in %1$s. Accepted currencies: %2$s.';
$lang['Blokbay.failed'] = 'The crypto payment could not be started. Please try again in a few minutes.';
$lang['Blokbay.paid'] = 'This invoice is already paid.';
$lang['Blokbay.invoice'] = 'Invoice %1$s';
$lang['Blokbay.expired'] = 'This payment link has expired. Please open the invoice again.';
$lang['Blokbay.pending'] = 'Your payment is being confirmed. The invoice will be marked as paid in a few minutes.';
$lang['Blokbay.name'] = 'Blokbay Crypto Payments';
$lang['Blokbay.description'] = 'Accept USDC, USDT, ETH, BTC and SOL on invoices. Funds go straight to your own wallet and Blokbay never holds them. 1% fixed per payment, no documents to open an account.';
$lang['Blokbay.secret_key'] = 'Secret key (sk_live_...)';
$lang['Blokbay.webhook_secret'] = 'Webhook signing secret (whsec_...)';
$lang['Blokbay.public_key'] = 'Public key (pk_live_..., optional)';
$lang['Blokbay.api_url'] = 'API address (leave empty)';
$lang['Blokbay.webhook_title'] = 'Webhook URL';
$lang['Blokbay.webhook_note'] = 'In your Blokbay dashboard, section "Payments from your site", set this URL as the webhook and copy the signing secret here.';
$lang['Blokbay.err_secret'] = 'Enter the secret key that starts with sk_live_.';
$lang['Blokbay.err_whsec'] = 'Enter the webhook signing secret that starts with whsec_.';
