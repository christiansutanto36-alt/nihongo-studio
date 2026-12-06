// tombol ganti tema (terang/gelap). pilihan disimpan di localStorage
(function () {
    var tombol = document.getElementById('btn-tema');
    if (!tombol) return;
    var root = document.documentElement;

    // ikon nunjukin tema yg bakal dipilih kalau diklik
    function ikon() {
        var gelap = root.getAttribute('data-bs-theme') === 'dark';
        tombol.textContent = gelap ? '☀' : '☾';
        tombol.title = gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap';
    }
    ikon();

    tombol.addEventListener('click', function () {
        var baru = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', baru);
        localStorage.setItem('tema', baru);
        ikon();
    });
})();
