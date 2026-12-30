const kurir = document.querySelector('[name="kurir"]');

if (kurir) {
    const subtotal = Number(document.querySelector('#subtotal').dataset.nilai);
    const rupiah = (nilai) => 'Rp' + nilai.toLocaleString('id-ID');

    function hitungTotal() {
        const kode = document.querySelector('[name="voucher"]').value.trim().toUpperCase();
        const diskon = kode === 'GARAGE10' ? Math.min(100000, Math.floor(subtotal / 10)) : 0;
        document.querySelector('#diskon').textContent = rupiah(diskon);
        const biaya = Number(kurir.selectedOptions[0].dataset.biaya);
        document.querySelector('#ongkir').textContent = rupiah(biaya);
        document.querySelector('#total').textContent = rupiah(subtotal + biaya - diskon);
    }

    document.querySelector('[name="voucher"]').addEventListener('input', hitungTotal);
    document.querySelector('#alamat-pilihan')?.addEventListener('change', (event) => {
        if (!event.target.value) return;
        const alamat = JSON.parse(event.target.value);
        for (const nama of [
            'penerima',
            'no_hp_penerima',
            'alamat_lengkap',
            'kode_pos',
            'kelurahan',
            'kecamatan',
            'kota_kabupaten',
            'provinsi',
        ]) {
            kurir.form.elements[nama].value = alamat[nama] || '';
        }
    });
    kurir.addEventListener('change', hitungTotal);
    hitungTotal();

    const tombol = kurir.form.querySelector('button');
    kurir.form.addEventListener('submit', () => {
        tombol.disabled = true;
        tombol.textContent = 'Menyimpan pesanan…';
    });

    window.addEventListener('pageshow', () => {
        tombol.disabled = false;
        tombol.textContent = 'Buat pesanan →';
        hitungTotal();
    });
}
