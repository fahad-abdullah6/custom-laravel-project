const gallery = document.querySelector('.pd-gallery');
gallery?.addEventListener('click', event => {
    const selected = event.target.closest('button[data-photo]');
    if (!selected) return;
    document.getElementById('pd-main-photo').src = selected.dataset.photo;
    for (const button of gallery.querySelectorAll('button')) {
        button.setAttribute('aria-pressed', String(button === selected));
    }
});

const quantity = document.getElementById('qty');
if (quantity) {
    const buttons = document.querySelectorAll('.pd-qty [data-step]');
    const total = document.getElementById('quantity-total');
    const currency = new Intl.NumberFormat('bn-BD', {style:'currency', currency:'BDT'});
    function refreshQuantity() {
        const value = quantity.valueAsNumber;
        total.textContent = quantity.validity.valid ? 'মোট ' + currency.format(value * Number(total.dataset.price) / 100) : '';
        for (const button of buttons) {
            button.disabled = Number(button.dataset.step) < 0 ? value <= Number(quantity.min) : value >= Number(quantity.max);
        }
    }
    for (const button of buttons) {
        button.hidden = false;
        button.addEventListener('click', () => {
            if (Number(button.dataset.step) > 0) quantity.stepUp();
            else quantity.stepDown();
            refreshQuantity();
        });
    }
    quantity.addEventListener('input', refreshQuantity);
    refreshQuantity();
}
