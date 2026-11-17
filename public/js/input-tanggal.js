// Perilaku komponen <x-input-tanggal> (resources/views/components/input-tanggal.blade.php).
// Dimuat di layouts/app.blade.php. Memakai event delegation pada document, jadi berlaku untuk
// semua kolom tanggal di halaman tanpa perlu dipasang satu per satu.

// "2026-11-16" -> "16/11/2026". Teks lain (kosong) -> null.
function formatTanggal(nilai) {
    const bagian = /^(\d{4})-(\d{2})-(\d{2})$/.exec(nilai || '');
    return bagian ? bagian[3] + '/' + bagian[2] + '/' + bagian[1] : null;
}

// Menyamakan teks tombol dengan nilai input asli. Dipanggil setiap nilai berubah, dan boleh dipanggil
// dari skrip halaman setelah mengubah input.value sendiri (misalnya mengembalikan nilai setelah Clear).
function perbaruiTombolTanggal(input) {
    const tombol = input.closest('.input-tanggal').querySelector('.input-tanggal-tombol');
    const teks = formatTanggal(input.value) || tombol.dataset.kosong;
    tombol.querySelector('.input-tanggal-teks').textContent = teks;
    tombol.setAttribute('aria-label', tombol.dataset.label + ': ' + teks + '. Tekan untuk memilih tanggal');
}

// Klik tombol (Enter dan Spasi pada tombol juga memicu klik) -> buka kalender bawaan browser.
document.addEventListener('click', (event) => {
    const tombol = event.target.closest('.input-tanggal-tombol');
    if (!tombol) return;
    const input = tombol.closest('.input-tanggal').querySelector('.input-tanggal-asli');
    try {
        input.showPicker();
    } catch (galat) {
        // Browser tanpa showPicker (atau menolaknya): fokuskan dan klik input aslinya sebagai cadangan.
        input.focus();
        input.click();
    }
});

// Setelah tanggal dipilih atau dikosongkan (Clear), teks tombol langsung diperbarui.
['input', 'change'].forEach((jenis) => {
    document.addEventListener(jenis, (event) => {
        if (event.target.classList && event.target.classList.contains('input-tanggal-asli')) {
            perbaruiTombolTanggal(event.target);
        }
    });
});
