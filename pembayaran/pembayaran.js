const input = document.querySelector('[name="bukti"]');
const preview = document.querySelector('#preview');
let url;

if (input) {
    input.addEventListener('change', () => {
        if (url) URL.revokeObjectURL(url);
        preview.hidden = true;
        input.setCustomValidity('');
        const file = input.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2097152) {
            input.setCustomValidity('Pilih JPG atau PNG maksimal 2 MB.');
            input.reportValidity();
            return;
        }
        url = URL.createObjectURL(file);
        preview.src = url;
        preview.hidden = false;
    });
}

// Membuat contoh lokal tanpa rekening, QR, atau data pribadi.
if (input && typeof DataTransfer === 'function') {
    const contoh = document.createElement('button');
    contoh.type = 'button';
    contoh.textContent = 'Gunakan gambar contoh';
    input.parentElement.after(contoh);
    contoh.addEventListener('click', () => {
        const canvas = document.createElement('canvas');
        canvas.width = 800;
        canvas.height = 360;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#141821';
        ctx.fillRect(0, 0, 800, 360);
        ctx.fillStyle = '#ffd43b';
        ctx.font = 'bold 34px sans-serif';
        ctx.fillText('807 GARAGE / SIMULASI', 44, 80);
        ctx.fillStyle = 'white';
        ctx.font = '26px sans-serif';
        ctx.fillText(document.querySelector('.gelap strong').textContent, 44, 148);
        ctx.fillText(document.querySelector('.gelap h2').textContent, 44, 204);
        ctx.fillStyle = '#ffd43b';
        ctx.fillText('CONTOH TUGAS KULIAH - TIDAK SAH', 44, 302);
        canvas.toBlob((blob) => {
            const data = new DataTransfer();
            data.items.add(new File([blob], 'contoh.png', { type: 'image/png' }));
            input.files = data.files;
            input.dispatchEvent(new Event('change'));
        });
    });
}

document.querySelectorAll('form[data-pastikan]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.pastikan)) event.preventDefault();
    });
});

document.querySelector('#cetak')?.addEventListener('click', () => window.print());

const cari = document.querySelector('#cari');
const status807 = document.querySelector('#filter807');

function filterPesanan() {
    const kata = cari.value.trim().toLowerCase();
    let jumlah = 0;
    document.querySelectorAll('[data-pesanan]').forEach((baris) => {
        const cocok = baris.textContent.toLowerCase().includes(kata);
        const status = baris.querySelector('.status807').textContent;
        baris.hidden = !cocok || !status.includes(status807.value);
        if (!baris.hidden) jumlah++;
    });
    document.querySelector('#jumlah807').textContent = jumlah + ' pesanan ditemukan';
}

cari?.addEventListener('input', filterPesanan);
status807?.addEventListener('change', filterPesanan);
