const paymentCheck = document.getElementById('payment-check');
if (paymentCheck) {
    const button = paymentCheck.querySelector('button');
    const message = document.getElementById('payment-status-message');
    let checking = false;
    let attempts = 0;
    async function checkPayment() {
        if (checking) return;
        checking = true;
        button.disabled = true;
        message.textContent = 'Memeriksa pembayaran…';
        try {
            const response = await fetch(paymentCheck.action, {
                method: 'POST', body: new FormData(paymentCheck),
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (response.ok && result.status !== 'pending_payment') {
                window.location.reload();
                return;
            }
            message.textContent = result.message || 'Status belum dapat diperiksa.';
        } catch (error) {
            message.textContent = 'Koneksi terputus. Tekan Periksa pembayaran untuk mencoba lagi.';
        } finally {
            checking = false;
            button.disabled = false;
        }
        attempts += 1;
        if (attempts < 12) setTimeout(checkPayment, 10000);
    }
    paymentCheck.addEventListener('submit', event => {
        event.preventDefault();
        checkPayment();
    });
    checkPayment();
}