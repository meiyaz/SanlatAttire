<?php
require __DIR__ . '/app/bootstrap.php';
if (empty($_SESSION['asked'])) {
    redirect('./');
}
shop_top('Order request sent – Sanlat Attire');
?>
<div class="empty">
    <h1>We’ve got your request</h1>
    <p>Send it on WhatsApp too and you’ll get a quicker reply. The message is already written for you.</p>
    <pre class="msg"><?= e($_SESSION['asked']) ?></pre>
    <a class="btn" href="<?= e(whatsapp(setting('whatsapp'), $_SESSION['asked'])) ?>">Open WhatsApp</a>
    <a class="plain" href="./#shop">Back to the shop</a>
</div>
<?php shop_end();
