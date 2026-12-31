document.getElementById('lihatPassword').addEventListener('click', function () {
    const input = document.getElementById('passwordBaru');
    const tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    this.querySelector('i').className = 'fa-solid ' + (tampil ? 'fa-eye-slash' : 'fa-eye');
    this.title = tampil ? 'Sembunyikan password' : 'Tampilkan password';
    this.setAttribute('aria-label', this.title);
});
