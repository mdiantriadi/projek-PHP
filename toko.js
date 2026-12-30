// ==========================================
// 807 GARAGE
// JAVASCRIPT TOKO ONLINE
// ==========================================

document.addEventListener('DOMContentLoaded', function () {
    // ======================================
    // 1. MENGAMBIL ELEMEN HTML
    // ======================================

    const grid = document.getElementById('grid');

    const pencarian = document.getElementById('cari');

    const kategori = document.getElementById('kategori');

    const urutan = document.getElementById('urut');

    const stok = document.getElementById('stok');

    const reset = document.getElementById('reset');

    const jumlah = document.getElementById('jumlah');

    const kosong = document.getElementById('kosong');

    const koleksi = document.getElementById('koleksi');

    const dialog = document.querySelector('dialog');

    const isiDetail = document.getElementById('isi');

    const formPencarian = document.querySelector('nav form');

    // ======================================
    // 2. FORMAT MATA UANG RUPIAH
    // ======================================

    function formatRupiah(angka) {
        return 'Rp' + Number(angka).toLocaleString('id-ID');
    }

    // ======================================
    // 3. KONFIRMASI HAPUS PRODUK
    // ======================================

    document.querySelectorAll('.tas-hapus').forEach(function (tombol) {
        tombol.addEventListener('click', function (event) {
            const setuju = confirm('Hapus produk ini dari keranjang?');

            if (!setuju) {
                event.preventDefault();
            }
        });
    });

    // ======================================
    // 4. KONFIRMASI KOSONGKAN KERANJANG
    // ======================================

    document.querySelectorAll('.form-kosongkan').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const setuju = confirm('Apakah kamu yakin ingin mengosongkan keranjang?');

            if (!setuju) {
                event.preventDefault();
            }
        });
    });

    // ======================================
    // 5. MEMERIKSA KETERSEDIAAN PRODUK
    // ======================================

    if (!grid) {
        return;
    }

    // ======================================
    // 6. MENGAMBIL SELURUH PRODUK
    // ======================================

    const daftarProduk = Array.from(grid.querySelectorAll('article'));

    // ======================================
    // 7. FUNGSI FILTER PRODUK
    // ======================================

    function tampilkanProduk() {
        // Mengambil kata kunci pencarian

        const kataKunci = pencarian.value.toLowerCase().trim().split(/\s+/);

        // Mengambil pilihan filter

        const kategoriDipilih = kategori.value;

        const urutanHarga = Number(urutan.value);

        const hanyaTersedia = stok.checked;

        // Menyaring produk

        const hasilFilter = daftarProduk.filter(function (produk) {
            const informasi = produk.querySelector('.info');

            const teksProduk = (informasi.textContent + ' ' + produk.dataset.kode)
                .toLowerCase()
                .replace(/\s+/g, ' ')
                .trim();

            const kategoriProduk = produk.dataset.kategori;

            const stokProduk = Number(produk.dataset.stok);

            // Filter pencarian

            const cocokPencarian = kataKunci.every(function (kata) {
                return teksProduk.includes(kata);
            });

            // Filter kategori

            const cocokKategori = kategoriDipilih === '' || kategoriProduk === kategoriDipilih;

            // Filter stok

            const cocokStok = !hanyaTersedia || stokProduk > 0;

            // Menggabungkan seluruh filter

            const tampil = cocokPencarian && cocokKategori && cocokStok;

            produk.hidden = !tampil;

            return tampil;
        });

        // ==================================
        // 8. PENGURUTAN HARGA
        // ==================================

        if (urutanHarga === 1) {
            // Harga terendah

            hasilFilter.sort(function (a, b) {
                return Number(a.dataset.harga) - Number(b.dataset.harga);
            });
        } else if (urutanHarga === -1) {
            // Harga tertinggi

            hasilFilter.sort(function (a, b) {
                return Number(b.dataset.harga) - Number(a.dataset.harga);
            });
        }

        // Memperbarui urutan produk

        hasilFilter.forEach(function (produk) {
            grid.appendChild(produk);
        });

        // Menampilkan jumlah produk

        jumlah.textContent = hasilFilter.length + ' Produk';

        // Menampilkan informasi produk kosong

        kosong.hidden = hasilFilter.length > 0;
    }

    // ======================================
    // 9. EVENT PENCARIAN DAN FILTER
    // ======================================

    pencarian.addEventListener('input', tampilkanProduk);

    kategori.addEventListener('change', tampilkanProduk);

    urutan.addEventListener('change', tampilkanProduk);

    stok.addEventListener('change', tampilkanProduk);

    // ======================================
    // 10. TOMBOL PENCARIAN
    // ======================================

    formPencarian.addEventListener(
        'submit',

        function (event) {
            event.preventDefault();

            tampilkanProduk();

            koleksi.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        },
    );

    // ======================================
    // 11. RESET FILTER
    // ======================================

    reset.addEventListener('click', function () {
        pencarian.value = '';

        kategori.value = '';

        urutan.value = '0';

        stok.checked = false;

        tampilkanProduk();
    });

    // ======================================
    // 12. FUNGSI JUMLAH PEMBELIAN
    // ======================================

    function aktifkanJumlahPembelian(produk) {
        const formBeli = isiDetail.querySelector('.beli');

        // Jika belum login atau stok habis

        if (!formBeli) {
            return;
        }

        // Mengambil input jumlah

        const inputQty = formBeli.querySelector('input[name="qty"]');

        // Mengambil harga produk

        const hargaProduk = Number(produk.dataset.harga);

        // Mengambil output subtotal

        const outputSubtotal = formBeli.querySelector('output');

        // Tombol tambah dan kurang

        const tombolQty = formBeli.querySelectorAll('[data-step]');

        const tombolSimpan = formBeli.querySelector('button[type="submit"]');

        // ==================================
        // MENGHITUNG SUBTOTAL
        // ==================================

        function hitungSubtotal() {
            const qty = Number(inputQty.value);

            const subtotal = hargaProduk * qty;

            if (inputQty.validity.valid) {
                outputSubtotal.textContent = formatRupiah(subtotal);

                tombolSimpan.disabled = false;
            } else {
                outputSubtotal.textContent = 'Periksa jumlah';

                tombolSimpan.disabled = true;
            }

            // Memeriksa batas jumlah pembelian

            tombolQty.forEach(function (tombol) {
                if (tombol.dataset.step === '-1') {
                    tombol.disabled = qty <= Number(inputQty.min);
                } else {
                    tombol.disabled = qty >= Number(inputQty.max);
                }
            });
        }

        // ==================================
        // EVENT TOMBOL TAMBAH DAN KURANG
        // ==================================

        tombolQty.forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                if (tombol.dataset.step === '1') {
                    inputQty.stepUp();
                } else {
                    inputQty.stepDown();
                }

                hitungSubtotal();
            });
        });

        // Event input manual

        inputQty.addEventListener('input', hitungSubtotal);

        // Mencegah klik simpan berulang

        formBeli.addEventListener('submit', function () {
            tombolSimpan.disabled = true;

            tombolSimpan.textContent = 'Menambahkan...';
        });

        // Menghitung subtotal awal

        hitungSubtotal();
    }

    // ======================================
    // 13. MEMBUKA DETAIL PRODUK
    // ======================================

    function bukaDetailProduk(produk) {
        // Mengambil elemen produk

        const fotoProduk = produk.querySelector('.foto');

        const informasiProduk = produk.querySelector('.info');

        const templateProduk = produk.querySelector('template');

        if (!fotoProduk || !informasiProduk || !templateProduk) {
            return;
        }

        // Menyalin informasi produk

        const salinanFoto = fotoProduk.cloneNode(true);

        const salinanInformasi = informasiProduk.cloneNode(true);

        const salinanDetail = templateProduk.content.cloneNode(true);

        // Mengambil stok

        const jumlahStok = Number(produk.dataset.stok);

        // Mengambil badge stok

        const statusStok = salinanFoto.querySelector('span');

        // ==================================
        // STATUS KETERSEDIAAN STOK
        // ==================================

        if (statusStok) {
            if (jumlahStok <= 0) {
                statusStok.textContent = 'Stok Habis';

                salinanFoto.classList.add('habis');
            } else if (jumlahStok <= 5) {
                statusStok.textContent = 'Sisa ' + jumlahStok + ' Pasang';

                salinanFoto.classList.add('menipis');
            } else {
                statusStok.textContent = jumlahStok + ' Pasang Tersedia';
            }
        }

        // ==================================
        // MEMASUKKAN DATA KE MODAL
        // ==================================

        isiDetail.replaceChildren(
            salinanFoto,

            salinanInformasi,

            salinanDetail,
        );

        // Mengaktifkan fitur jumlah pembelian

        aktifkanJumlahPembelian(produk);

        // Membuka modal

        dialog.showModal();

        dialog.scrollTop = 0;

        document.body.style.overflow = 'hidden';
    }

    // ======================================
    // 14. EVENT KLIK PRODUK
    // ======================================

    daftarProduk.forEach(function (produk) {
        produk.addEventListener('click', function () {
            bukaDetailProduk(produk);
        });
    });

    // ======================================
    // 15. MENUTUP MODAL DARI LUAR
    // ======================================

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            const posisi = dialog.getBoundingClientRect();

            const klikDiLuar =
                event.clientX < posisi.left ||
                event.clientX > posisi.right ||
                event.clientY < posisi.top ||
                event.clientY > posisi.bottom;

            if (klikDiLuar) {
                dialog.close();
            }
        }
    });

    // ======================================
    // 16. EVENT MODAL DITUTUP
    // ======================================

    dialog.addEventListener('close', function () {
        document.body.style.overflow = '';

        isiDetail.replaceChildren();
    });

    // ======================================
    // 17. MENAMPILKAN PRODUK PERTAMA KALI
    // ======================================

    tampilkanProduk();
});
