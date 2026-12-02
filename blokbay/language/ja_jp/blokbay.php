<?php

// Blokbay Crypto Payment Gateway for Blesta (ja_jp).
$lang['Blokbay.pay'] = '暗号資産で支払う';
$lang['Blokbay.intro'] = 'ご自身のウォレットから USDC、USDT、ETH、BTC または SOL でお支払いください。通貨は次のページで選択します。';
$lang['Blokbay.unsupported'] = '%1$s の請求書では暗号資産での支払いはご利用いただけません。対応通貨：%2$s。';
$lang['Blokbay.failed'] = '暗号資産での支払いを開始できませんでした。数分後にもう一度お試しください。';
$lang['Blokbay.paid'] = 'この請求書は支払い済みです。';
$lang['Blokbay.invoice'] = '請求書 %1$s';
$lang['Blokbay.expired'] = 'この支払いリンクの有効期限が切れました。請求書をもう一度開いてください。';
$lang['Blokbay.pending'] = 'お支払いを確認しています。数分以内に請求書が支払い済みになります。';
$lang['Blokbay.name'] = 'Blokbay Crypto Payments';
$lang['Blokbay.description'] = '請求書で USDC、USDT、ETH、BTC、SOL を受け付けます。資金はご自身のウォレットに直接届き、Blokbay が保管することはありません。1 回の支払いにつき一律 1%、アカウント開設に書類は不要です。';
$lang['Blokbay.secret_key'] = 'シークレットキー (sk_live_...)';
$lang['Blokbay.webhook_secret'] = 'Webhook 署名シークレット (whsec_...)';
$lang['Blokbay.public_key'] = '公開キー (pk_live_...、任意)';
$lang['Blokbay.api_url'] = 'API アドレス（空欄のまま）';
$lang['Blokbay.webhook_title'] = 'Webhook URL';
$lang['Blokbay.webhook_note'] = 'Blokbay ダッシュボードの「サイトからの支払い」で、この URL を Webhook に設定し、署名シークレットをここに貼り付けてください。';
$lang['Blokbay.err_secret'] = 'sk_live_ で始まるシークレットキーを入力してください。';
$lang['Blokbay.err_whsec'] = 'whsec_ で始まる Webhook 署名シークレットを入力してください。';
