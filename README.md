# Blokbay Crypto Payment Gateway for Blesta – USDT, USDC, Bitcoin, ETH, SOL

> **Decentralized crypto payment gateway** by [Blokbay](https://blokbay.com/crypto-payment-gateway): non-custodial, each payment is settled on the blockchain and goes straight to your own wallet, never to a Blokbay wallet. The 1% fee is withheld in the same transaction.

**Page, setup guide and FAQ:** [https://blokbay.com/crypto-payment-gateway/blesta](https://blokbay.com/crypto-payment-gateway/blesta) · **Download:** [latest release](https://github.com/blokbay/blesta-crypto-payments/releases/latest)

**Blokbay Crypto Payment Gateway for Blesta** is a non-merchant gateway that lets hosting, VPS, VPN and domain businesses running [Blesta](https://www.blesta.com) accept crypto payments on invoices. Clients pay in USDT, USDC, Bitcoin (BTC), Ethereum (ETH) or Solana (SOL) from their own wallet, and the money lands directly in your wallet: Blokbay never holds it. The fee is a fixed 1% per payment, and you open the account with an email and a wallet, with no documents to upload.

![Blokbay](assets/blokbay-icon-256.png)

## Why use it

- **Immediate settlement in your wallet.** A smart contract splits each payment at the moment the client pays: you receive 99%, with no payout to wait for.
- **Non-custodial.** Funds never pass through a Blokbay account.
- **No documents to open an account.** An email and the wallet that receives the money are enough. You remain responsible for your own obligations towards your clients.
- **1% fixed per payment.** No monthly fee.
- **Pay several invoices at once.** The invoices chosen by the client are sent with the payment and the amount is applied to each of them.

## Facts

| | |
|---|---|
| Gateway type | Blesta non-merchant gateway (`components/gateways/nonmerchant/blokbay`) |
| Coins | USDT, USDC, ETH, BTC, SOL |
| Currencies | USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD, AED |
| Fee | 1% per payment, taken by the contract; you receive 99% |
| Custody | None |
| Setup | "Connect with Blokbay" in one click from the settings page (PKCE in the browser), or keys pasted by hand |
| Payment confirmation | Signed webhook (HMAC-SHA256) on `callback/gw/<company id>/blokbay/`, payment read again from the Blokbay API, Blokbay payment id as transaction id |
| Languages | en_us, it_it, fr_fr, de_de, es_es, pt_br, ru_ru, zh_cn, ja_jp, hi_in, ko_kr, tr_tr, id_id, ar_sa, vi_vn, pl_pl |
| Tested with | A simulated Blesta environment (local harness of the Blesta classes used); a test on a live installation is in progress |
| License | MIT |
| Version | 1.1.0 |

## Installation

1. Download `blokbay-blesta-<version>.zip`.
2. Extract it into `components/gateways/nonmerchant/` of your Blesta installation, so that `components/gateways/nonmerchant/blokbay/blokbay.php` exists.
3. In the admin area open **Settings > Payment Gateways > Available**, install **Blokbay Crypto Payments**, fill in the settings and select the accepted currencies.

## Configuration

### Connect with Blokbay in one click (recommended)

Open the gateway settings (**Settings > Payment Gateways > Installed > Blokbay Crypto Payments**). In the Blokbay box:

- **Connect with Blokbay**: sign in to Blokbay (or create your account with an email, Google, Apple or GitHub), confirm the wallet where you want to be paid and you come back to the same page. The secret key, the public key and the webhook signing secret are written into the gateway fields and saved for you (with the settings form), and the webhook URL is set on your Blokbay account. Nothing to copy.
- **Or start with just a wallet**: enter the wallet address where you want to be paid and your email. Payments work right away; Blokbay creates your account and emails you the link to the dashboard.

How it works: a Blesta payment gateway has no admin action of its own, so the connection runs in your browser on the gateway settings page. A random state and a PKCE verifier stay in the session storage of that browser tab; only the SHA-256 of the verifier goes to Blokbay. Blokbay sends you back to the same page with a one-time code (valid 5 minutes), the page checks the state and exchanges the code with `POST /api/v1/connect/token`. Blokbay answers that request only from the exact address (origin) of your Blesta site. The keys are then saved by Blesta itself with your admin session and its CSRF token, and they are never shown on the page. If Blokbay cannot be reached, the box is hidden and the manual keys below still work.

### Manual setup (advanced settings)

In your Blokbay dashboard, section **Payments from your site**:

1. Copy the **secret key** (`sk_live_...`).
2. Set the **webhook URL** to the address shown on the Blesta settings page, for example `https://billing.example.com/callback/gw/1/blokbay/`.
3. Copy the **webhook signing secret** (`whsec_...`).
4. Optional: the **public key** (`pk_live_...`); webhooks from any other Blokbay account are then refused.

Leave **API address** empty. Blesta stores the secret key and the signing secret encrypted.

## How it works

1. The client chooses **Blokbay Crypto Payments** on the payment page. `buildProcess()` creates the payment with `POST /api/v1/payments` (amount and currency, reference `blesta:<site>:<client id>:<currency>:<invoice>=<amount>,...`, `Idempotency-Key`) and shows the **Pay with crypto** button.
2. The client pays from their wallet. Blokbay sends a signed `payment.paid` webhook to `callback/gw/<company id>/blokbay/`. `validate()` checks the `Blokbay-Signature` header, reads the payment again with `GET /api/v1/payments/<id>`, checks reference and currency and returns the transaction (status `approved`, transaction id = Blokbay payment id, invoices from the reference).
3. The client comes back to Blesta with `?blokbay_payment=<id>`: `success()` runs the same check, so the invoice is paid even if the webhook is late. Both paths return the same transaction id, so the payment is recorded once.

Wrong signatures answer 401 and an unreachable API answers 503, so Blokbay delivers the webhook again later.

## Frequently asked questions

**How do I accept crypto payments in Blesta?**
Install this gateway, paste your Blokbay keys and set the callback URL as the webhook in your Blokbay dashboard. Clients can then pay invoices in USDT, USDC, BTC, ETH or SOL.

**Does Blokbay hold the money?**
No. The payment goes through the Blokbay contract, which keeps 1% and sends 99% to your wallet in the same transaction.

**Do I need to send documents?**
No, the account is opened with an email and your wallet.

**What if a client pays many invoices at once?**
The invoice list travels in the payment reference (up to 100 characters). If the list is longer, the payment is recorded as client credit and Blesta applies it to open invoices according to your settings.

## Limits

- One-time payments only (no recurring subscriptions, no refunds or voids from Blesta).
- Tested with a simulated Blesta environment: a local harness that reproduces the Blesta classes used by the gateway (NonmerchantGateway, Loader, Language, View, Input, Configure) and the recording of transactions by transaction id. A test on a live Blesta installation is in progress.

## Links

- Blesta module page: https://blokbay.com/crypto-payment-gateway/blesta
- Blokbay crypto payment gateway: https://blokbay.com/crypto-payment-gateway
- API reference: https://blokbay.com/docs/api
- Support: mail@blokbay.com

## License

MIT. See [LICENSE](LICENSE).
