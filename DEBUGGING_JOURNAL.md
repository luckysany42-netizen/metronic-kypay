# Jurnal Debugging OpenHands

**Periode:** Pengembangan aplikasi Flutter dan backend Laravel  
**Tanggal penyusunan:** 28 September 2026

Catatan ini merangkum kendala debugging yang relevan selama pengembangan OpenHands mobile dan backend. Setiap solusi ditulis singkat agar mudah dijadikan dokumentasi atau bahan laporan.

## Daftar Kendala dan Solusi
12. **Emulator tidak dapat mengakses localhost komputer.**
    Solusi: Pada Android emulator gunakan `10.0.2.2`, sedangkan perangkat fisik menggunakan alamat IP komputer dalam jaringan yang sama.

13. **Request API mendapat status 401 Unauthorized.**
    Solusi: Pastikan token dikirim pada header `Authorization: Bearer` dan token belum kedaluwarsa.

14. **Request API mendapat status 403 Forbidden.**
    Solusi: Periksa middleware, role, permission, dan akun yang digunakan agar memiliki hak akses endpoint tersebut.

15. **Request API mendapat status 404 Not Found.**
    Solusi: Cocokkan method HTTP dan path endpoint antara Flutter dan file route Laravel.

16. **Request API mendapat status 422 Validation Error.**
    Solusi: Baca detail error validasi dari respons, kemudian samakan nama field dan tipe data dengan aturan request Laravel.

17. **Request API mendapat status 500 Server Error.**
    Solusi: Periksa `storage/logs/laravel.log` dan telusuri exception dari controller, service, query, atau konfigurasi environment.

18. **CORS menghalangi akses dari client.**
    Solusi: Konfigurasikan origin dan method yang diizinkan pada middleware CORS, lalu bersihkan cache konfigurasi Laravel.

19. **Token login tidak tersimpan di aplikasi.**
    Solusi: Simpan token setelah login berhasil menggunakan storage yang sesuai dan pastikan key yang dipakai saat membaca sama.

20. **Token lama masih digunakan setelah logout.**
    Solusi: Hapus token lokal saat logout dan invalidasi token di backend bila mekanisme autentikasi mendukungnya.

21. **Laravel tidak membaca perubahan file `.env`.**
    Solusi: Jalankan `php artisan config:clear` atau `php artisan optimize:clear`, lalu periksa kembali nama variabel environment.

22. **Aplikasi Laravel gagal terhubung ke database.**
    Solusi: Periksa `DB_CONNECTION`, host, port, nama database, username, dan password pada `.env`.

23. **Migration gagal karena tabel atau kolom sudah ada.**
    Solusi: Periksa status migration, buat migration korektif, atau rollback migration terakhir secara hati-hati pada environment pengembangan.

24. **Query gagal karena nama kolom tidak sesuai.**
    Solusi: Bandingkan query, model, dan struktur migration; gunakan nama kolom yang benar dan jalankan migration terbaru.

25. **Relasi Eloquent menghasilkan data kosong.**
    Solusi: Pastikan foreign key, local key, nama relasi, dan data terkait sudah benar di model serta database.

26. **Mass assignment ditolak oleh Eloquent.**
    Solusi: Tambahkan field yang memang boleh diisi ke `$fillable` atau atur `$guarded` dengan pertimbangan keamanan.

27. **Data duplikat tersimpan di database.**
    Solusi: Tambahkan validasi aplikasi dan unique index database agar pencegahan tetap berjalan meskipun request datang bersamaan.

28. **Validasi backend tidak menampilkan pesan yang jelas.**
    Solusi: Gunakan Form Request atau aturan validasi terpusat dan kembalikan format error JSON yang konsisten.

29. **Response Laravel tidak konsisten antar endpoint.**
    Solusi: Standarkan struktur response, status code, format pesan, dan format data pada controller atau resource API.

30. **Data sensitif ikut terkirim dalam response.**
    Solusi: Gunakan API Resource, `$hidden`, atau DTO untuk membatasi field yang boleh dikembalikan kepada client.

31. **Upload gambar gagal di Laravel.**
    Solusi: Periksa validasi file, permission folder storage, konfigurasi disk, dan jalankan `php artisan storage:link` bila diperlukan.

32. **File upload berhasil tetapi URL gambar rusak.**
    Solusi: Pastikan disk penyimpanan dan `APP_URL` benar, lalu gunakan URL asset atau storage yang konsisten.

33. **Queue Laravel tidak memproses job.**
    Solusi: Pastikan `QUEUE_CONNECTION` benar, jalankan worker, dan periksa tabel `failed_jobs` serta log aplikasi.

34. **Email atau notifikasi tidak terkirim.**
    Solusi: Periksa konfigurasi mailer, kredensial SMTP, queue worker, dan log kegagalan pengiriman.

35. **Route Laravel tidak terdaftar sesuai harapan.**
    Solusi: Jalankan `php artisan route:list`, cek prefix dan middleware, lalu bersihkan route cache jika diperlukan.

36. **Perubahan frontend Laravel tidak terlihat di browser.**
    Solusi: Jalankan proses build atau dev server Vite, periksa `@vite`, dan bersihkan cache browser bila asset lama masih dimuat.

37. **Permission atau role Filament tidak bekerja.**
    Solusi: Periksa policy, gate, role user, dan cache permission; uji kembali menggunakan akun dengan role yang tepat.

38. **Pengujian gagal karena database test tidak siap.**
    Solusi: Periksa konfigurasi environment testing, gunakan database sementara, dan pastikan migration dijalankan sebelum test.

39. **Perilaku aplikasi berbeda antara emulator dan perangkat fisik.**
    Solusi: Uji jaringan, permission, ukuran layar, versi Android, serta konfigurasi URL secara terpisah pada kedua environment.

40. **Error sulit dilacak karena log tidak cukup informatif.**
    Solusi: Tambahkan logging terarah pada titik masuk request, service, dan response; hindari mencatat token atau data sensitif.

## Kesimpulan

Debugging dilakukan dengan mengikuti alur dari client, jaringan, endpoint, validasi, database, hingga environment. Pemeriksaan log, status code, dan konfigurasi secara berurutan membantu mempersempit sumber masalah tanpa mengubah banyak bagian sekaligus.