const gallery = document.querySelector('.pd-gallery');
gallery?.addEventListener('click', event => {
    const selected = event.target.closest('button[data-photo]');
    if (!selected) return;
    document.getElementById('pd-main-photo').src = selected.dataset.photo;
    for (const button of gallery.querySelectorAll('button')) {
        button.setAttribute('aria-pressed', String(button === selected));
    }
});
