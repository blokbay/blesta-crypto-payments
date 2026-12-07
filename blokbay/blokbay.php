<?php
/**
 * Blokbay Crypto Payment Gateway for Blesta (non-merchant gateway).
 *
 * Clients pay invoices in USDC, USDT, ETH, BTC or SOL on the Blokbay payment page; the funds go straight to the
 * merchant's own wallet (non-custodial, 1% fixed per payment).
 *  - buildProcess(): creates the payment with POST /api/v1/payments (amount and currency of the payment, invoices in
 *    the reference, Idempotency-Key) and shows the "Pay with crypto" button that opens the Blokbay payment page.
 *  - validate(): signed webhook on callback/gw/<company id>/blokbay/ (HMAC-SHA256, Blokbay-Signature header). The
 *    payment is read again from the API before it is returned to Blesta, with the Blokbay payment id as transaction id.
 *  - success(): the client is back with ?blokbay_payment=<id>; the same check runs.
 *
 * @package blesta
 * @subpackage blesta.components.gateways.nonmerchant.blokbay
 * @author  Blokbay <mail@blokbay.com>
 * @license MIT
 * @link    https://blokbay.com/docs/api
 */
class Blokbay extends NonmerchantGateway
{
    /** @var array Settings of this gateway */
    private $meta;

    public function __construct()
    {
        Loader::load(dirname(__FILE__) . DS . 'lib' . DS . 'BlokbayClient.php');
        Loader::load(dirname(__FILE__) . DS . 'lib' . DS . 'BlokbayConnect.php');
        // Language first, so the names in config.json resolve.
        Language::loadLang('blokbay', null, dirname(__FILE__) . DS . 'language' . DS);
        $this->loadConfig(dirname(__FILE__) . DS . 'config.json');
        Loader::loadComponents($this, ['Input']);
    }

    public function setMeta(?array $meta = null)
    {
        $this->meta = $meta;
    }

    public function setCurrency($currency)
    {
        $this->currency = $currency;
    }

    public function getSettings(?array $meta = null)
    {
        $this->view = $this->makeView('settings', 'default', str_replace(ROOTWEBDIR, '', dirname(__FILE__) . DS));
        Loader::loadHelpers($this, ['Form', 'Html']);
        $this->view->set('meta', $meta);
        $this->view->set('callback_url', $this->callbackUrl());
        $this->view->set('connect_box', $this->connectBox($meta));

        return $this->view->fetch();
    }

    /**
     * "Connect with Blokbay" box for the settings page. A Blesta gateway has no admin action of its own, so the connection runs in the
     * administrator's browser (Blokbay_BlestaConnect::browserBox): PKCE in JavaScript, return on the same settings page, keys written
     * into the fields of this form and saved with the normal Save button (Blesta session and CSRF token).
     */
    private function connectBox(?array $meta = null)
    {
        $core = new Blokbay_BlestaConnect('', (string) Configure::get('Blesta.language'));

        return $core->browserBox([
            'platform' => 'blesta',
            'fields' => ['secret_key' => 'secret_key', 'webhook_secret' => 'webhook_secret', 'public_key' => 'public_key', 'api_url' => 'api_url'],
            'webhook' => $this->callbackUrl(),
            'connected' => !empty($meta['secret_key']),
        ]);
    }

    public function editSettings(array $meta)
    {
        $rules = [
            'secret_key' => [
                'valid' => [
                    'rule' => ['matches', '/^sk_live_[a-zA-Z0-9]{16,}$/'],
                    'message' => Language::_('Blokbay.err_secret', true),
                ],
            ],
            'webhook_secret' => [
                'valid' => [
                    'rule' => ['matches', '/^whsec_[a-zA-Z0-9]{16,}$/'],
                    'message' => Language::_('Blokbay.err_whsec', true),
                ],
            ],
        ];
        $this->Input->setRules($rules);
        $this->Input->validates($meta);

        return $meta;
    }

    public function encryptableFields()
    {
        return ['secret_key', 'webhook_secret'];
    }

    /**
     * Creates the Blokbay payment and returns the "Pay with crypto" button.
     */
    public function buildProcess(array $contact_info, $amount, ?array $invoice_amounts = null, ?array $options = null)
    {
        $currency = strtoupper((string) ($this->currency ?? ''));
        if (!Blokbay_BlestaClient::supported($currency)) {
            return $this->message(Language::_('Blokbay.unsupported', true, $currency, implode(', ', array_keys(Blokbay_BlestaClient::CURRENCIES))));
        }
        $clientId = (int) ($contact_info['client_id'] ?? 0);
        $amount = Blokbay_BlestaClient::amount($amount, $currency);
        $returnUrl = (string) ($options['return_url'] ?? '');
        $data = [
            'amount' => $amount,
            'currency' => $currency,
            'reference' => $this->reference($clientId, (array) $invoice_amounts, $currency),
            'description' => mb_substr((string) ($options['description'] ?? Language::_('Blokbay.invoice', true, '')), 0, 200),
            'url_success' => $returnUrl,
            'url_cancel' => $returnUrl,
        ];
        $email = (string) ($contact_info['email'] ?? '');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $data['customer_email'] = $email;
        }
        // Same key for the same client, invoices, amount and day: a reload reuses the payment (valid 24 hours).
        $key = 'blesta-' . $this->siteTag() . '-' . substr(hash('sha256', $data['reference'] . '|' . $amount . '|' . $currency), 0, 24) . '-' . gmdate('Ymd');
        $res = $this->client()->createPayment($data, $key);
        $this->log((string) ($_SERVER['REQUEST_URI'] ?? ''), json_encode(['request' => $data]), 'input', true);
        $this->log((string) ($_SERVER['REQUEST_URI'] ?? ''), json_encode(['id' => $res['id'] ?? null, 'error' => $res['error'] ?? null, 'http' => $res['_code'] ?? 0]), 'output', !empty($res['id']));

        $url = is_string($res['url'] ?? null) ? $res['url'] : '';
        if (empty($res['id']) || !preg_match('#^https?://#i', $url)) {
            return $this->message(Language::_('Blokbay.failed', true));
        }

        $this->view = $this->makeView('process', 'default', str_replace(ROOTWEBDIR, '', dirname(__FILE__) . DS));
        Loader::loadHelpers($this, ['Form', 'Html']);
        $this->view->set('post_to', $url);

        return $this->view->fetch();
    }

    /**
     * Signed webhook from Blokbay (callback/gw/<company id>/blokbay/).
     */
    public function validate(array $get, array $post)
    {
        $raw = (string) file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_BLOKBAY_SIGNATURE'] ?? '');
        if (!Blokbay_BlestaClient::verifySignature($raw, $signature, (string) ($this->meta['webhook_secret'] ?? ''))) {
            $this->log((string) ($_SERVER['REQUEST_URI'] ?? ''), 'invalid signature', 'output', false);
            $this->respond(401);
            $this->Input->setErrors($this->getCommonError('invalid'));

            return;
        }
        $event = json_decode($raw, true);
        $pk = trim((string) ($this->meta['public_key'] ?? ''));
        if (!is_array($event) || !isset($event['type']) || ($pk !== '' && ($event['account'] ?? null) !== $pk)) {
            $this->respond(400);
            $this->Input->setErrors($this->getCommonError('invalid'));

            return;
        }
        if ($event['type'] !== 'payment.paid') {
            // ping, payment.expired: nothing to record.
            return;
        }
        $paymentId = (string) ($event['data']['id'] ?? '');
        $payment = Blokbay_BlestaClient::isPaymentId($paymentId) ? $this->client()->getPayment($paymentId) : [];
        if (($payment['id'] ?? null) !== $paymentId || !isset($payment['status'])) {
            // 503: Blokbay delivers the webhook again later.
            $this->respond(503);
            $this->Input->setErrors($this->getCommonError('general'));

            return;
        }
        $this->log((string) ($_SERVER['REQUEST_URI'] ?? ''), json_encode(['payment' => $paymentId, 'status' => $payment['status'], 'reference' => $payment['reference'] ?? null]), 'output', true);

        return $this->transaction($payment);
    }

    /**
     * The client is back from the Blokbay payment page (?blokbay_payment=<id>).
     */
    public function success(array $get, array $post)
    {
        $paymentId = (string) ($get['blokbay_payment'] ?? '');
        if (!Blokbay_BlestaClient::isPaymentId($paymentId)) {
            return;
        }
        $payment = $this->client()->getPayment($paymentId);
        if (($payment['id'] ?? null) !== $paymentId || !isset($payment['status'])) {
            return;
        }
        $result = $this->transaction($payment);
        if ($result === null || (isset($get['client_id']) && (int) $get['client_id'] !== (int) $result['client_id'])) {
            return;
        }

        return $result;
    }

    public function refund($reference_id, $transaction_id, $amount, $notes = null)
    {
        $this->Input->setErrors($this->getCommonError('unsupported'));
    }

    public function void($reference_id, $transaction_id, $notes = null)
    {
        $this->Input->setErrors($this->getCommonError('unsupported'));
    }

    /** Transaction data for Blesta from a Blokbay payment of this site, or null. */
    private function transaction(array $payment)
    {
        $ref = $this->parseReference((string) ($payment['reference'] ?? ''));
        $currency = strtoupper((string) ($payment['currency'] ?? ''));
        if ($ref === null || !Blokbay_BlestaClient::supported($currency) || $currency !== $ref['currency']
            || !preg_match('/^\d+(\.\d+)?$/', (string) ($payment['amount'] ?? ''))) {
            $this->log((string) ($_SERVER['REQUEST_URI'] ?? ''), json_encode(['ignored' => $payment['id'] ?? null, 'reference' => $payment['reference'] ?? null, 'currency' => $currency]), 'output', false);

            return null;
        }
        $statuses = ['paid' => 'approved', 'pending' => 'pending', 'expired' => 'declined'];

        return [
            'client_id' => $ref['client_id'],
            'amount' => (string) $payment['amount'],
            'currency' => $currency,
            'invoices' => $ref['invoices'],
            'status' => $statuses[(string) $payment['status']] ?? 'pending',
            'reference_id' => mb_substr(trim(($payment['coin'] ?? '') . ' ' . ($payment['network'] ?? '') . ' ' . ($payment['tx'] ?? '')), 0, 128) ?: null,
            'transaction_id' => (string) $payment['id'],
            'parent_transaction_id' => null,
        ];
    }

    private function client()
    {
        return new Blokbay_BlestaClient((string) ($this->meta['secret_key'] ?? ''), (string) ($this->meta['api_url'] ?? ''));
    }

    private function callbackUrl()
    {
        return Configure::get('Blesta.gw_callback_url') . Configure::get('Blesta.company_id') . '/blokbay/';
    }

    /** Short tag of this Blesta company, so payments of another site on the same Blokbay account are never applied here. */
    private function siteTag()
    {
        return substr(hash('sha256', strtolower((string) $this->callbackUrl())), 0, 8);
    }

    /**
     * Reference sent to Blokbay: blesta:<site>:<client id>:<currency>:<invoice id>=<amount>,...
     * When the invoice list does not fit in 100 characters it is left out and Blesta records the payment as credit.
     */
    private function reference($clientId, array $invoices, $currency)
    {
        $base = 'blesta:' . $this->siteTag() . ':' . (int) $clientId . ':' . $currency . ':';
        $parts = [];
        foreach ($invoices as $inv) {
            if (isset($inv['id'], $inv['amount'])) {
                $parts[] = (int) $inv['id'] . '=' . Blokbay_BlestaClient::amount($inv['amount'], $currency);
            }
        }
        $list = implode(',', $parts);

        return strlen($base . $list) <= 100 ? $base . $list : $base;
    }

    private function parseReference($reference)
    {
        if (!preg_match('/^blesta:([a-f0-9]{8}):([1-9]\d{0,18}):([A-Z]{3}):((?:[1-9]\d{0,18}=\d+(?:\.\d+)?)(?:,[1-9]\d{0,18}=\d+(?:\.\d+)?)*)?$/', $reference, $m)
            || !hash_equals($this->siteTag(), $m[1])) {
            return null;
        }
        $invoices = [];
        if (!empty($m[4])) {
            foreach (explode(',', $m[4]) as $pair) {
                [$id, $amount] = explode('=', $pair, 2);
                $invoices[] = ['id' => (int) $id, 'amount' => $amount];
            }
        }

        return ['client_id' => (int) $m[2], 'currency' => $m[3], 'invoices' => $invoices];
    }

    private function respond($code)
    {
        if (!headers_sent()) {
            http_response_code((int) $code);
        }
    }

    private function message($text)
    {
        return '<p class="blokbay-message">' . htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
    }
}
