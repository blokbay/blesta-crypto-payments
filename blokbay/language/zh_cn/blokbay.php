<?php

// Blokbay Crypto Payment Gateway for Blesta (zh_cn).
$lang['Blokbay.pay'] = '使用加密货币支付';
$lang['Blokbay.intro'] = '从您自己的钱包使用 USDC、USDT、ETH、BTC 或 SOL 支付。您将在下一页选择币种。';
$lang['Blokbay.unsupported'] = '%1$s 计价的账单不支持加密货币支付。支持的货币：%2$s。';
$lang['Blokbay.failed'] = '无法发起加密货币支付，请几分钟后重试。';
$lang['Blokbay.paid'] = '此账单已支付。';
$lang['Blokbay.invoice'] = '账单 %1$s';
$lang['Blokbay.expired'] = '此支付链接已过期，请重新打开账单。';
$lang['Blokbay.pending'] = '正在确认您的付款，账单将在几分钟内标记为已支付。';
$lang['Blokbay.name'] = 'Blokbay Crypto Payments';
$lang['Blokbay.description'] = '在账单上接受 USDC、USDT、ETH、BTC 和 SOL。资金直接进入您自己的钱包，Blokbay 从不保管资金。每笔固定 1%，开户无需提交任何文件。';
$lang['Blokbay.secret_key'] = '密钥 (sk_live_...)';
$lang['Blokbay.webhook_secret'] = 'Webhook 签名密钥 (whsec_...)';
$lang['Blokbay.public_key'] = '公钥 (pk_live_...，可选)';
$lang['Blokbay.api_url'] = 'API 地址（留空）';
$lang['Blokbay.webhook_title'] = 'Webhook 地址';
$lang['Blokbay.webhook_note'] = '在 Blokbay 控制台的“来自您网站的付款”中，将此地址设为 webhook，并将签名密钥复制到这里。';
$lang['Blokbay.err_secret'] = '请输入以 sk_live_ 开头的密钥。';
$lang['Blokbay.err_whsec'] = '请输入以 whsec_ 开头的 webhook 签名密钥。';
