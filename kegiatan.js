document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // KONFIRMASI BUKA ABSENSI
    // ==========================================

    const tombolBukaAbsensi =
        document.querySelectorAll('.btn-buka-absensi');

    tombolBukaAbsensi.forEach(function (tombol) {

        tombol.addEventListener('click', function (event) {

            const konfirmasi = confirm(
                'Buka sesi absensi untuk kegiatan ini?'
            );

            if (!konfirmasi) {
                event.preventDefault();
            }

        });

    });


    // ==========================================
    // KONFIRMASI TUTUP ABSENSI
    // ==========================================

    const tombolTutupAbsensi =
        document.querySelectorAll('.btn-tutup-absensi');

    tombolTutupAbsensi.forEach(function (tombol) {

        tombol.addEventListener('click', function (event) {

            const konfirmasi = confirm(
                'Yakin ingin menutup sesi absensi kegiatan ini?'
            );

            if (!konfirmasi) {
                event.preventDefault();
            }

        });

    });


    // ==========================================
    // KONFIRMASI HAPUS KEGIATAN
    // ==========================================

    const tombolHapus =
        document.querySelectorAll('.btn-hapus-kegiatan');

    tombolHapus.forEach(function (tombol) {

        tombol.addEventListener('click', function (event) {

            const konfirmasi = confirm(
                'Yakin ingin menghapus kegiatan ini? Data absensi yang berkaitan dengan kegiatan ini juga mungkin terpengaruh.'
            );

            if (!konfirmasi) {
                event.preventDefault();
            }

        });

    });

});