// Tampilkan atau sembunyikan kata sandi pada kolom yang dipilih.
document.querySelectorAll('.toggle-password').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));

    button.addEventListener('click', () => {
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(tampil));
        button.querySelector('i').className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});
