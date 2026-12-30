// Tab dan detail tetap berfungsi tanpa JavaScript.
document.querySelectorAll('[data-kode]').forEach((tombol) => {
    tombol.hidden = false;
    tombol.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(tombol.dataset.kode);
            tombol.textContent = 'Nomor tersalin ✓';
            setTimeout(() => (tombol.textContent = 'Salin nomor'), 1800);
        } catch {
            window.prompt('Salin nomor pesanan ini', tombol.dataset.kode);
        }
    });
});

const tab = document.querySelector('[aria-current="page"]');
if (tab) {
    const bar = tab.parentElement;
    bar.scrollLeft = tab.offsetLeft - bar.offsetLeft - (bar.clientWidth - tab.offsetWidth) / 2;
}
