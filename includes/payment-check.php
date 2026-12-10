<?php if ($o['status'] === 'pending_payment'): ?>
<form id="payment-check" method="post" action="/actions/check-payment.php" class="my-3">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
    <button class="btn btn-outline-dark">Periksa pembayaran</button>
    <p id="payment-status-message" class="small text-muted mt-2" role="status"></p>
</form>
<script src="/assets/js/payment-status.js" defer></script>
<?php endif; ?>
