// Isi otomatis form login saat memilih akun demo.
document.querySelectorAll('[data-demo-email]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = document.getElementById('login-form');
        form.querySelector('[name=email]').value = button.dataset.demoEmail;
        form.querySelector('[name=password]').value = 'password';
        form.requestSubmit();
    });
});

// Tampilkan nama file yang dipilih pada input lampiran.
document.querySelectorAll('input[type=file][data-file-list]').forEach((input) => {
    const target = document.getElementById(input.dataset.fileList);
    input.addEventListener('change', () => {
        target.textContent = [...input.files].map((file) => `${file.name} (${Math.ceil(file.size / 1024)} KB)`).join(', ');
    });
});

// Tombol yang butuh konfirmasi, misalnya menutup tiket.
document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
        if (!window.confirm(element.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
