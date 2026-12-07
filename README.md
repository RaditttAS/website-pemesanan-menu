# Website Pemesanan Menu Restoran


Aplikasi pemesanan menu restoran berbasis **website mobile-only** yang membantu pelanggan memesan makanan, minuman, dan snack melalui QR Code pada meja. Sistem juga menyediakan halaman operasional untuk Admin Dapur dan Admin Keuangan agar pemrosesan pesanan, pengelolaan menu, pencatatan pembayaran, penutupan sesi meja, serta pemantauan penjualan dapat dilakukan secara terstruktur.

Aplikasi dibangun menggunakan **Laravel 12**, **PHP 8.2 atau lebih baru**, dan **MySQL**. Antarmuka diakses melalui peramban ponsel; aplikasi ini bukan aplikasi native Android/iOS dan tidak menyediakan versi desktop terpisah.

> **Catatan dokumentasi:** README ini menggabungkan kebutuhan pada SKPL Website Pemesanan Menu Restoran (Revisi C) dan rancangan teknis pada DPPL Website Pemesanan Menu Restoran Final dengan kondisi kode yang tersedia di repository. Ketentuan SKPL/DPPL yang masih berupa target atau fitur opsional ditandai secara khusus agar tidak disalahartikan sebagai hasil pengujian atau fitur yang sudah tersedia.

---

## Daftar Isi

1. [Latar Belakang](#latar-belakang)
2. [Tujuan dan Ruang Lingkup](#tujuan-dan-ruang-lingkup)
3. [Teknologi dan Lingkungan](#teknologi-dan-lingkungan)
4. [Jenis Pengguna dan Hak Akses](#jenis-pengguna-dan-hak-akses)
5. [Fitur dan Kebutuhan Fungsional](#fitur-dan-kebutuhan-fungsional)
6. [Alur Operasional Sistem](#alur-operasional-sistem)
7. [Aturan Bisnis Penting](#aturan-bisnis-penting)
8. [Arsitektur Aplikasi](#arsitektur-aplikasi)
9. [Rancangan Basis Data](#rancangan-basis-data)
10. [Struktur Repository](#struktur-repository)
11. [Kebutuhan Non-Fungsional](#kebutuhan-non-fungsional)
12. [Persiapan dan Instalasi](#persiapan-dan-instalasi)
13. [Konfigurasi QR Code untuk Perangkat Ponsel](#konfigurasi-qr-code-untuk-perangkat-ponsel)
14. [Halaman dan Alamat Akses](#halaman-dan-alamat-akses)
15. [Data Awal dan Akun Staf](#data-awal-dan-akun-staf)
16. [Batasan dan Fitur di Luar Lingkup](#batasan-dan-fitur-di-luar-lingkup)
17. [Catatan Kesesuaian Dokumen dan Repository](#catatan-kesesuaian-dokumen-dan-repository)
18. [Pengujian](#pengujian)
19. [Dokumen Acuan](#dokumen-acuan)

---

## Latar Belakang

Pada proses pemesanan restoran yang masih dilakukan secara manual, pesanan biasanya dicatat oleh staf kemudian diteruskan ke bagian dapur. Cara tersebut dapat menyebabkan proses pemesanan menjadi lebih lambat, kesalahan pencatatan dan perhitungan, pesanan tertukar antarmeja, serta koordinasi antara bagian pelayanan dan dapur yang kurang terstruktur. Rekapitulasi penjualan juga menjadi lebih sulit ketika data transaksi tersebar pada catatan yang berbeda.

Website Pemesanan Menu Restoran dirancang untuk membantu mengatasi permasalahan tersebut melalui satu aplikasi yang menghubungkan proses pemesanan pelanggan, pengerjaan pesanan di dapur, dan pencatatan transaksi oleh bagian keuangan. Setiap meja memiliki QR Code tersendiri sehingga pesanan dapat dikaitkan dengan meja dan sesi kunjungan yang tepat.

Dengan sistem ini, pelanggan dapat melihat menu dan mengirim pesanan dari ponsel, Admin Dapur dapat memantau serta memperbarui status pesanan, sedangkan Admin Keuangan dapat mengelola data restoran, mencatat pembayaran, menutup sesi meja, dan melihat ringkasan penjualan.

## Tujuan dan Ruang Lingkup

Tujuan utama pengembangan aplikasi adalah:

- Menyediakan proses pemesanan menu melalui QR Code meja tanpa mengharuskan pelanggan membuat akun.
- Menghubungkan pesanan pelanggan dengan meja dan sesi meja secara konsisten.
- Membantu dapur menerima pesanan serta memperbarui status pengerjaannya.
- Menyediakan pengelolaan kategori, menu, harga, meja, dan QR Code.
- Membantu pencatatan pembayaran dan penutupan sesi meja.
- Menyediakan ringkasan transaksi dan pendapatan untuk mendukung pemantauan penjualan.
- Mengurangi risiko kesalahan pencatatan, perhitungan, dan pertukaran pesanan antarmeja.

Sistem ditujukan untuk **satu restoran dengan satu cabang**. Seluruh pengguna mengakses sistem menggunakan smartphone dan peramban seluler. Pelanggan tidak melakukan registrasi maupun login, sedangkan staf harus login dengan akun sesuai perannya.

## Teknologi dan Lingkungan

### Teknologi utama

| Komponen | Teknologi atau ketentuan |
|---|---|
| Bahasa pemrograman sisi server | PHP 8.2 atau lebih baru |
| Kerangka kerja aplikasi | Laravel 12 |
| Pola arsitektur | Model–View–Controller (MVC) |
| Basis data | MySQL, dengan InnoDB dan karakter utf8mb4 |
| ORM | Laravel Eloquent |
| Templating antarmuka | Blade |
| Pengelolaan aset frontend | Vite |
| CSS frontend | Tailwind CSS 4 dan CSS aplikasi |
| Pembangkit QR Code | Endroid QR Code 5 |
| Peladen demonstrasi | Apache melalui XAMPP atau Laravel development server |
| Peramban utama pengujian | Google Chrome Mobile |
| Peramban tambahan pengujian | Mozilla Firefox Mobile |

Versi PHP, Laravel, dan paket PHP mengikuti batas versi pada berkas Composer repository. Paket frontend dikelola melalui npm. MySQL digunakan sebagai basis data sesuai rancangan SKPL dan DPPL.

### Lingkungan demonstrasi yang direncanakan

Lingkungan demonstrasi menggunakan komputer atau laptop Windows sebagai peladen aplikasi dan minimal satu smartphone sebagai perangkat pengguna. Smartphone tambahan dapat digunakan untuk memperagakan peran pelanggan, Admin Dapur, dan Admin Keuangan secara bersamaan.

Pada demonstrasi lokal, smartphone dan komputer peladen harus terhubung melalui jaringan yang memungkinkan keduanya saling berkomunikasi. URL pada QR Code harus menggunakan alamat yang dapat dijangkau dari smartphone, bukan alamat localhost.

---

## Jenis Pengguna dan Hak Akses

Sistem mempunyai tiga jenis pengguna. Dua di antaranya merupakan akun staf yang menggunakan autentikasi.

| Pengguna | Cara mengakses | Tanggung jawab dan hak akses |
|---|---|---|
| **Pelanggan** | Memindai QR Code pada meja; tanpa akun dan tanpa login | Melihat menu, memilih kategori, mengatur keranjang, mengirim pesanan, menambah pesanan selama sesi aktif, serta memantau status pesanan. |
| **Admin Dapur** | Login staf | Melihat daftar dan detail pesanan masuk, memperbarui status pesanan, menolak atau membatalkan pesanan dengan alasan, serta menandai menu habis atau tersedia kembali. |
| **Admin Keuangan** | Login staf | Mengelola kategori, menu, harga, meja, dan QR Code; melihat tagihan; mencatat pembayaran QRIS atau Tunai; menutup sesi meja; serta melihat dashboard dan laporan penjualan. |

Hanya terdapat dua peran staf, yaitu **Admin Dapur** dan **Admin Keuangan**. Tidak ada peran Owner, kasir, atau pelayan yang dibuat sebagai peran sistem terpisah. Pembayaran tetap dilakukan di luar website; Admin Keuangan bertanggung jawab mencatat pembayaran tersebut ke dalam sistem.

## Fitur dan Kebutuhan Fungsional

Kebutuhan fungsional pada SKPL diberi kode FR-01 sampai FR-19. Prioritasnya menggunakan metode MoSCoW: Must (wajib), Should (sebaiknya tersedia), Could (opsional), dan Won't (tidak dikerjakan pada lingkup ini).

### A. Pemesanan oleh pelanggan

| Kode | Fitur | Penjelasan | Prioritas |
|---|---|---|---|
| FR-01 | Akses melalui QR Code meja | Pelanggan membuka halaman pemesanan melalui QR Code unik yang terpasang pada meja. QR Code meja nonaktif tidak dapat digunakan untuk memesan. | Must |
| FR-02 | Daftar menu | Sistem menampilkan makanan, minuman, dan snack berdasarkan kategori, beserta harga dan ketersediaannya. Menu habis tetap terlihat, tetapi tidak dapat ditambahkan ke keranjang. Menu atau kategori nonaktif disembunyikan. | Must |
| FR-03 | Keranjang | Pelanggan dapat menambahkan menu, mengatur jumlah, dan menghapus item. Jumlah harus berupa bilangan bulat positif. Keranjang bersifat sementara dan bukan data pesanan permanen. | Must |
| FR-04 | Pengiriman pesanan | Pesanan disimpan setelah pelanggan mengirim keranjang yang valid. Subtotal dan total dihitung oleh server. Harga satuan pada saat pesanan dikirim disimpan sebagai harga historis. | Must |
| FR-05 | Penambahan pesanan | Pelanggan dapat mengirim pesanan tambahan selama sesi meja masih aktif. Sesi tidak ditutup otomatis berdasarkan waktu. | Must |
| FR-06 | Pemantauan status | Pelanggan dapat melihat status Menunggu, Diproses, Selesai, Ditolak, atau Dibatalkan. Jika pesanan ditolak atau dibatalkan, alasan yang dicatat ditampilkan. Perubahan status diperbarui pada halaman tanpa pelanggan harus memuat ulang secara manual. | Must |

### B. Autentikasi dan pengelolaan pesanan dapur

| Kode | Fitur | Penjelasan | Prioritas |
|---|---|---|---|
| FR-07 | Login, logout, dan hak akses | Admin Dapur dan Admin Keuangan menggunakan mekanisme login staf yang sama, tetapi hanya dapat mengakses halaman sesuai peran masing-masing. Pelanggan tidak memerlukan login. | Must |
| FR-08 | Daftar pesanan masuk | Admin Dapur melihat pesanan masuk beserta menu, jumlah, waktu pemesanan, dan nomor meja. Daftar diperbarui otomatis melalui polling berkala dengan target interval lima detik. | Must |
| FR-09 | Perubahan status pesanan | Admin Dapur dapat memajukan status melalui urutan Menunggu → Diproses → Selesai. | Must |
| FR-14 | Ketersediaan menu | Admin Dapur dapat menandai menu sebagai habis dan mengubahnya kembali menjadi tersedia. Pesanan yang sudah berhasil dikirim sebelum perubahan ketersediaan tidak terpengaruh. | Must |
| FR-15 | Penolakan atau pembatalan pesanan | Pesanan Menunggu dapat ditolak dan pesanan Diproses dapat dibatalkan. Alasan wajib diisi dan disampaikan kepada pelanggan. | Should |

### C. Pengelolaan data dan transaksi oleh Admin Keuangan

| Kode | Fitur | Penjelasan | Prioritas |
|---|---|---|---|
| FR-10 | Pengelolaan kategori dan menu | Admin Keuangan dapat menambah dan mengubah kategori, menu, serta harga; mengaktifkan atau menonaktifkan kategori dan menu; dan mengatur ketersediaan data menu sesuai aturan sistem. Nama menu harus unik dalam kategori yang sama dan harga harus lebih dari Rp0. | Must |
| FR-11 | Pengelolaan meja dan QR Code | Admin Keuangan dapat mengelola meja serta membuat QR Code unik dan permanen untuk masing-masing meja. Meja yang masih mempunyai sesi aktif tidak dapat dinonaktifkan. | Must |
| FR-12 | Pembayaran dan penutupan sesi | Admin Keuangan melihat tagihan sesi meja, mencatat pembayaran QRIS atau Tunai, melihat kembalian bila ada, serta menutup sesi setelah seluruh syarat penutupan terpenuhi. | Must |
| FR-13 | Dashboard dan laporan periode | Sistem menyajikan pendapatan dan jumlah pesanan untuk periode harian, mingguan, dan bulanan. | Must |
| FR-16 | Grafik penjualan | Kebutuhan pendukung berupa visualisasi pendapatan penjualan per periode laporan. | Should |
| FR-17 | Rekap pembayaran | Sistem menyajikan rekap pembayaran menurut metode QRIS dan Tunai, serta perbandingan total transaksi dengan pembayaran yang diterima. | Should |

### D. Fitur opsional dan batas lingkup

| Kode | Fitur | Penjelasan | Prioritas |
|---|---|---|---|
| FR-18 | Fitur tambahan | Mencakup laporan menu terlaris, ekspor laporan dengan format CSV, dan pengelolaan akun staf melalui antarmuka web. Ketiganya bersifat tambahan dan tidak menjadi fungsi inti. | Could |
| FR-19 | Fitur di luar lingkup | Notifikasi di luar halaman, pembayaran online, akun pelanggan, manajemen stok bahan baku, pencetakan struk, dan pengelolaan multi-cabang tidak dikerjakan pada lingkup proyek ini. | Won't |

---

## Alur Operasional Sistem

Alur utama aplikasi menghubungkan tiga kelompok pengguna dari awal pemesanan hingga penutupan sesi meja.

1. Pelanggan memindai QR Code yang terpasang pada meja.
2. Sistem memvalidasi kode QR dan status aktif meja, kemudian menampilkan halaman menu.
3. Pelanggan memilih menu dan memasukkannya ke keranjang.
4. Pelanggan mengatur jumlah item dan mengirim pesanan.
5. Server memvalidasi kembali menu, kategori, ketersediaan, jumlah, dan isi keranjang. Jika valid, server menghitung total, menyimpan pesanan beserta detail dan harga satuan historis, serta menetapkan status awal Menunggu.
6. Jika belum terdapat sesi aktif, sistem membuat sesi meja secara otomatis bersamaan dengan penyimpanan pesanan valid pertama.
7. Pesanan muncul pada halaman Admin Dapur. Daftar pesanan diperbarui secara berkala melalui HTTP polling.
8. Admin Dapur melihat detail pesanan dan memperbarui status sesuai alur pengerjaan. Jika perlu, Admin Dapur dapat menolak pesanan Menunggu atau membatalkan pesanan Diproses dengan alasan.
9. Selama sesi meja masih aktif, pelanggan dapat mengirim pesanan tambahan. Setiap pengiriman keranjang menjadi satu pesanan tersendiri dalam sesi yang sama.
10. Admin Keuangan membuka halaman tagihan untuk melihat pesanan yang termasuk dalam tagihan sesi.
11. Pelanggan membayar di luar website, yaitu secara tunai langsung di kasir restoran atau melalui QRIS.
12. Admin Keuangan mencatat metode dan jumlah pembayaran setelah pembayaran diterima atau diverifikasi.
13. Sistem menentukan status Lunas berdasarkan kecukupan jumlah pembayaran terhadap tagihan sesi.
14. Admin Keuangan menutup sesi ketika pembayaran telah Lunas dan tidak ada pesanan yang masih Menunggu atau Diproses.

Setelah sesi ditutup, pelanggan tidak dapat mengirim pesanan tambahan pada sesi tersebut. Untuk kunjungan berikutnya, pelanggan memindai QR Code meja kembali dan sistem membuat sesi baru saat pesanan valid pertama berhasil dikirim.

## Aturan Bisnis Penting

### QR Code dan sesi meja

- Setiap meja mempunyai satu QR Code unik dan permanen.
- QR Code yang sama digunakan kembali untuk sesi meja berikutnya.
- Memindai QR Code atau sekadar membuka halaman menu tidak membuat sesi meja.
- Sesi meja dibuat ketika pesanan valid pertama berhasil dikirim.
- Sesi meja tidak mempunyai batas waktu kedaluwarsa otomatis.
- Sesi hanya dapat ditutup secara manual oleh Admin Keuangan.
- QR Code untuk meja nonaktif tidak dapat digunakan untuk pemesanan.
- Meja yang masih mempunyai sesi aktif tidak dapat dinonaktifkan.

### Menu dan keranjang

- Kategori atau menu nonaktif tidak ditampilkan sebagai pilihan pemesanan pelanggan.
- Menu yang berstatus habis tetap ditampilkan, tetapi tombol pemesanannya tidak dapat digunakan.
- Menu baru hanya dapat dipesan jika kategori dan menu aktif serta menu tersedia.
- Jumlah pesanan merupakan bilangan bulat positif.
- Keranjang harus mempunyai setidaknya satu item valid sebelum pesanan dikirim.
- Perubahan harga menu hanya memengaruhi pesanan berikutnya. Pesanan yang telah tersimpan mempertahankan harga satuan historisnya.
- Total pesanan dihitung di sisi server dan tidak diterima dari nilai total yang dikirim pelanggan.

### Status pesanan dan perhitungan tagihan

Alur status normal adalah:

**Menunggu → Diproses → Selesai**

Status pengecualian hanya dapat terjadi pada tahap yang ditetapkan:

- **Ditolak:** pesanan yang masih Menunggu ditolak oleh Admin Dapur dan harus disertai alasan.
- **Dibatalkan:** pesanan yang sudah Diproses dibatalkan oleh Admin Dapur dan harus disertai alasan.
- Pesanan Selesai merupakan pesanan yang telah selesai dikerjakan dan tetap dihitung ke dalam tagihan sesi.
- Pesanan Ditolak dan Dibatalkan tidak dimasukkan ke dalam tagihan sesi.
- Alasan penolakan atau pembatalan wajib diisi dengan panjang maksimal 255 karakter sesuai rancangan.

### Pembayaran dan penutupan sesi

- Website tidak memproses pembayaran secara online; sistem hanya mencatat pembayaran yang dilakukan di luar website.
- Metode pembayaran yang didukung hanya **QRIS** dan **Tunai**.
- Pembayaran QRIS diverifikasi Admin Keuangan sebelum dicatat.
- Pembayaran Tunai dilakukan langsung di kasir restoran.
- Jumlah diterima harus lebih dari Rp0.
- Status Lunas hanya diberikan ketika jumlah diterima mencukupi tagihan sesi.
- Pembayaran QRIS harus sama dengan total tagihan. Pembayaran Tunai dapat lebih besar daripada tagihan; kelebihannya dihitung sebagai kembalian.
- Satu sesi meja mempunyai satu catatan pembayaran. Sistem tidak dirancang untuk pembayaran cicilan atau beberapa pembayaran independen pada satu sesi.
- Sesi hanya dapat ditutup jika pembayaran Lunas dan seluruh pesanan yang masih berlaku telah mencapai status Selesai.
- Setelah sesi ditutup, pesanan tambahan pada sesi tersebut tidak diperbolehkan.

### Perhitungan dashboard dan laporan

- Pendapatan dihitung dari pembayaran yang tercatat berstatus Lunas.
- Jumlah pesanan dihitung dari pesanan berstatus Menunggu, Diproses, dan Selesai.
- Pesanan Ditolak dan Dibatalkan tidak dihitung sebagai transaksi yang berlaku pada ringkasan tersebut.
- Periode mingguan dimulai pada hari Senin dan berakhir pada hari Minggu.
- Periode bulanan mengikuti bulan kalender.

---

## Arsitektur Aplikasi

Aplikasi dirancang menggunakan pola **Model–View–Controller (MVC)** pada Laravel. Peramban ponsel mengirim permintaan HTTP ke aplikasi Laravel, kemudian permintaan diproses melalui route, middleware, controller, service, model Eloquent, dan view Blade sesuai kebutuhan. Model mengakses basis data MySQL untuk membaca atau menyimpan data.

Gambaran alur arsitektur:

~~~text
Smartphone / Mobile Browser
          |
          | HTTP Request
          v
     Laravel Routes
          |
          v
      Middleware
  (Authentication, Role,
    Staff Session Timeout)
          |
          v
      Controller
          |
          v
    Service / Business Logic
          |
          v
      Eloquent Models
          |
          v
       MySQL Database
          |
          v
     Blade Views / JSON
          |
          v
   Smartphone / Mobile Browser
~~~

### Lapisan utama

| Lapisan | Tanggung jawab |
|---|---|
| Routes | Menentukan alamat dan metode HTTP yang tersedia untuk pelanggan, Admin Dapur, dan Admin Keuangan. |
| Middleware | Memeriksa autentikasi, peran staf, dan masa berlaku sesi login staf sebelum pengguna mengakses halaman terlindungi. |
| Controllers | Menerima permintaan pengguna, menjalankan validasi yang diperlukan, memanggil service, dan menentukan respons halaman atau data. |
| Services | Menampung aturan proses yang digunakan bersama, seperti validasi dan penyimpanan pesanan, sesi meja, tagihan, pembayaran, QR Code, dan laporan. |
| Models | Merepresentasikan tabel basis data dan relasi antardata menggunakan Eloquent. |
| Views | Menampilkan antarmuka responsif melalui Blade untuk pelanggan dan staf. |
| Database | Menyimpan kategori, menu, meja, sesi meja, pesanan, rincian pesanan, pembayaran, dan akun staf. |

### Pemisahan modul

- **Modul Pelanggan:** halaman sambutan meja, daftar menu, keranjang, pengiriman pesanan, konfirmasi pesanan, dan status pesanan.
- **Modul Dapur:** daftar dan detail pesanan, pembaruan status, penolakan atau pembatalan dengan alasan, dan pengaturan ketersediaan menu.
- **Modul Keuangan:** pengelolaan kategori, menu, meja, QR Code, tagihan, pembayaran, penutupan sesi, dashboard, dan laporan.
- **Modul Autentikasi:** login, logout, pemeriksaan peran, serta batas waktu sesi staf.
- **Modul Bersama:** model, relasi, service, format Rupiah, konfigurasi aplikasi, migrasi, dan seeder.

Pembaruan otomatis pada daftar pesanan dapur dan halaman status pelanggan menggunakan **HTTP polling**. Browser meminta data terbaru secara berkala; rancangan menetapkan interval polling lima detik dan tidak mensyaratkan infrastruktur real-time pihak ketiga.

## Rancangan Basis Data

Sistem menggunakan delapan tabel utama. Model data konseptual pada DPPL memuat delapan entitas, 35 atribut, dan delapan relasi. Setelah transformasi ke model fisik, terdapat 43 kolom pada delapan tabel, termasuk kolom-kolom foreign key.

| No. | Tabel | Fungsi utama | Keterkaitan utama |
|---|---|---|---|
| 1 | **kategori** | Menyimpan kelompok menu, nama kategori, dan status aktif. | Satu kategori mempunyai banyak menu. |
| 2 | **menu** | Menyimpan nama menu, kategori, harga, status aktif, dan status ketersediaan. | Setiap menu berada pada satu kategori dan dapat muncul pada banyak detail pesanan. |
| 3 | **meja** | Menyimpan nomor meja, kode QR unik, dan status aktif. | Satu meja dapat mempunyai banyak sesi meja dari waktu ke waktu. |
| 4 | **sesi_meja** | Mencatat satu rentang kunjungan/pemesanan pada meja, termasuk status dan waktu buka/tutup. | Satu sesi dimiliki satu meja, mempunyai satu atau lebih pesanan, dan paling banyak satu catatan pembayaran. |
| 5 | **pesanan** | Menyimpan waktu pemesanan, status, alasan penolakan/pembatalan, dan total pesanan. | Setiap pesanan berada pada satu sesi dan mempunyai satu atau lebih detail pesanan. |
| 6 | **detail_pesanan** | Menyimpan item menu, jumlah, dan harga satuan saat pesanan dibuat. | Setiap detail mengacu pada satu pesanan dan satu menu. |
| 7 | **pembayaran** | Menyimpan metode pembayaran, jumlah diterima, status Lunas, waktu pembayaran, dan staf pencatat. | Satu sesi mempunyai paling banyak satu catatan pembayaran. |
| 8 | **pengguna** | Menyimpan akun staf, username, hash kata sandi, peran, dan status aktif. | Pengguna dapat tercatat sebagai staf pencatat pembayaran atau staf pengubah status pesanan. |

### Relasi Eloquent

Relasi antarmodel yang digunakan dalam rancangan dan kode aplikasi meliputi:

- Kategori memiliki banyak Menu; Menu dimiliki satu Kategori.
- Menu memiliki banyak DetailPesanan.
- Meja memiliki banyak SesiMeja; SesiMeja dimiliki satu Meja.
- SesiMeja memiliki banyak Pesanan dan paling banyak satu Pembayaran.
- Pesanan dimiliki satu SesiMeja serta memiliki banyak DetailPesanan.
- DetailPesanan dimiliki satu Pesanan dan mengacu pada satu Menu.
- Pembayaran dimiliki satu SesiMeja dan mencatat satu Pengguna sebagai pencatat.
- Pengguna dapat mempunyai banyak catatan Pembayaran dan banyak Pesanan sebagai staf yang melakukan perubahan status.

### Integritas dan batasan data

Basis data menggunakan primary key, foreign key, unique constraint, dan check constraint sesuai rancangan. Beberapa aturan penting yang dijaga antara lain:

- Nama kategori tidak boleh duplikat.
- Nama menu harus unik dalam kategori yang sama.
- Harga menu dan harga satuan historis harus lebih dari Rp0.
- Jumlah pada detail pesanan harus berupa bilangan bulat positif.
- Status pesanan dibatasi pada Menunggu, Diproses, Selesai, Ditolak, dan Dibatalkan.
- Metode pembayaran dibatasi pada QRIS dan Tunai.
- Nilai jumlah diterima harus lebih dari Rp0.
- Status aktif dan ketersediaan menggunakan nilai boolean 0 atau 1.
- Alasan wajib disimpan untuk pesanan Ditolak atau Dibatalkan.
- Harga historis pada detail pesanan tidak berubah ketika harga menu diperbarui.

Pelanggan dan keranjang tidak dibuat sebagai tabel tersendiri. Pelanggan tidak memiliki akun, sedangkan keranjang hanya berupa data sementara pada sesi aplikasi dan baru menjadi data permanen ketika pesanan berhasil dikirim. Sistem juga tidak menggunakan tabel audit log atau tabel riwayat perubahan status terpisah.

## Struktur Repository

Struktur direktori penting dalam repository:

~~~text
website-pemesanan-menu/
├── app/
│   ├── Exceptions/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   ├── Dapur/
│   │   │   ├── Keuangan/
│   │   │   └── Pelanggan/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Services/
│   └── Support/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   └── views/
│       ├── auth/
│       ├── dapur/
│       ├── keuangan/
│       ├── layouts/
│       └── pelanggan/
├── routes/
│   └── web.php
├── tests/
├── .env.example
├── composer.json
├── package.json
└── README.md
~~~

Ringkasan direktori:

| Direktori atau berkas | Kegunaan |
|---|---|
| app/Http/Controllers | Controller autentikasi, pelanggan, dapur, dan keuangan. |
| app/Http/Middleware | Middleware pemeriksaan peran dan batas waktu sesi staf. |
| app/Http/Requests | Kelas Form Request untuk validasi data yang digunakan pada fitur aplikasi. |
| app/Models | Model Eloquent untuk delapan tabel utama dan autentikasi pengguna. |
| app/Services | Logika proses pesanan, keranjang, sesi meja, tagihan, pembayaran, QR Code, dan laporan. |
| app/Support | Fungsi pendukung, termasuk format Rupiah dan periode laporan. |
| database/migrations | Definisi struktur delapan tabel dan constraint basis data. |
| database/seeders | Pembuatan akun awal serta data contoh. |
| resources/views | Tampilan Blade pelanggan, dapur, keuangan, autentikasi, dan layout staf/pelanggan. |
| routes/web.php | Definisi rute untuk halaman pelanggan dan halaman staf. |
| config | Konfigurasi aplikasi, termasuk konfigurasi kredensial akun seeder. |
| tests | Lokasi pengujian aplikasi. |

## Kebutuhan Non-Fungsional

Kebutuhan non-fungsional menjelaskan mutu dan batasan yang ditetapkan pada SKPL. Angka berikut merupakan **target penerimaan proyek**, bukan pernyataan bahwa semua target telah dibuktikan melalui pengujian.

| Kode | Aspek | Target atau ketentuan |
|---|---|---|
| NFR-01 | Usability | Pelanggan dapat menyelesaikan pemesanan tanpa bantuan dalam waktu paling lama dua menit, dihitung sejak halaman menu terbuka setelah QR Code dipindai sampai konfirmasi pesanan tampil. Pengujian melibatkan minimal tiga pelanggan. |
| NFR-02 | Performance | Halaman biasa, menu, keranjang, administrasi, dan transaksi biasa ditargetkan merespons paling lama lima detik. Dashboard dan laporan ditargetkan paling lama sepuluh detik. Interval polling ditargetkan lima detik dan perubahan status tampil pada halaman pelanggan paling lama sepuluh detik. Target uji minimal tiga pengguna bersamaan. |
| NFR-03 | Security | Kata sandi staf minimal delapan karakter dan disimpan dalam bentuk hash. Permintaan yang mengubah data dilindungi CSRF. Validasi dilakukan di server, akses dibatasi berdasarkan peran, lima percobaan login gagal dalam satu menit menyebabkan pembatasan selama lima menit, dan sesi login staf berakhir setelah 30 menit tanpa aktivitas. Pesan login gagal tidak mengungkap bagian kredensial yang salah. |
| NFR-04 | Reliability dan Availability | Alur utama harus berjalan tanpa error fatal selama demonstrasi. Ketersediaan bergantung pada server aplikasi, Apache, MySQL, dan jaringan yang aktif. Cadangan basis data dilakukan manual melalui phpMyAdmin dan setidaknya satu uji pemulihan direncanakan sebelum pengumpulan akhir. |
| NFR-05 | Maintainability | Kode menggunakan struktur MVC Laravel, penamaan kelas PascalCase, metode/variabel camelCase, dan tabel/kolom basis data snake_case. |
| NFR-06 | Compatibility | Website berjalan pada peramban seluler, dengan Google Chrome Mobile sebagai peramban utama dan Mozilla Firefox Mobile sebagai tambahan, pada smartphone Android atau iOS yang mendukung peramban tersebut. |
| NFR-07 | Data Integrity | Relasi data dijaga menggunakan foreign key. Harga satuan historis disimpan pada detail pesanan, sedangkan total pesanan dihitung oleh server dan tidak dapat dimanipulasi pelanggan. Data transaksi dan stempel waktunya dipertahankan. |

### Kondisi pengujian yang direncanakan

- Lingkungan utama: Windows, Apache melalui XAMPP, Laravel, dan MySQL.
- Perangkat pengguna: smartphone dengan peramban seluler dan jaringan yang stabil.
- Pengguna bersamaan minimal untuk skenario uji: satu pelanggan, satu Admin Dapur, dan satu Admin Keuangan.
- Peserta demonstrasi yang direncanakan: tiga pelanggan, satu Admin Dapur, dan satu Admin Keuangan.
- Data contoh awal pada dokumen SKPL: sepuluh meja; angka tersebut bukan batas maksimum sistem.
- Perkiraan perencanaan volume: 10–15 pesanan per hari atau sekitar 300–450 pesanan per bulan. Angka tersebut merupakan perkiraan perencanaan, bukan statistik produksi.

---

## Persiapan dan Instalasi

Langkah berikut ditujukan untuk lingkungan pengembangan lokal Windows. Pastikan layanan MySQL aktif sebelum menjalankan migrasi.

### 1. Persyaratan perangkat lunak

Siapkan perangkat lunak berikut:

- Git.
- PHP 8.2 atau lebih baru beserta ekstensi yang dibutuhkan Laravel.
- Composer.
- MySQL 8.0 atau versi yang mendukung fitur basis data pada migrasi.
- Node.js dan npm.
- XAMPP dapat digunakan untuk menyediakan Apache dan layanan MySQL pada lingkungan Windows.

### 2. Clone repository

~~~bash
git clone https://github.com/RaditttAS/website-pemesanan-menu.git
cd website-pemesanan-menu
~~~

### 3. Instal dependensi PHP

~~~bash
composer install
~~~

### 4. Siapkan file environment

Salin berkas contoh environment.

PowerShell:

~~~powershell
Copy-Item .env.example .env
~~~

Command Prompt:

~~~bat
copy .env.example .env
~~~

### 5. Buat basis data MySQL

Buat basis data baru, misalnya dengan nama:

~~~sql
CREATE DATABASE website_pemesanan_menu
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
~~~

Sesuaikan bagian koneksi basis data pada file .env. Contoh konfigurasi lokal:

~~~env
APP_NAME="Website Pemesanan Menu Restoran"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=website_pemesanan_menu
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=30
CACHE_STORE=file

SEED_ADMIN_DAPUR_USERNAME=admin_dapur
SEED_ADMIN_DAPUR_PASSWORD=ganti_dengan_password_aman
SEED_ADMIN_KEUANGAN_USERNAME=admin_keuangan
SEED_ADMIN_KEUANGAN_PASSWORD=ganti_dengan_password_aman
~~~

Sesuaikan host, port, nama basis data, username, dan password dengan konfigurasi MySQL lokal. Nilai username serta password contoh di atas harus diganti dengan kredensial lokal yang aman. Jangan mengunggah file .env atau kredensial asli ke repository.

Untuk pengujian yang menggunakan smartphone, nilai APP_URL perlu diganti dengan alamat IP komputer peladen yang dapat dijangkau dari smartphone. Petunjuknya tersedia pada bagian [Konfigurasi QR Code untuk Perangkat Ponsel](#konfigurasi-qr-code-untuk-perangkat-ponsel).

### 6. Buat application key dan bersihkan cache konfigurasi

~~~bash
php artisan key:generate
php artisan config:clear
~~~

### 7. Jalankan migrasi dan seeder

~~~bash
php artisan migrate --seed
~~~

Perintah tersebut membuat struktur tabel dan menjalankan DatabaseSeeder. Seeder membuat akun awal Admin Dapur serta Admin Keuangan, kemudian mengisi data contoh kategori, menu, dan meja.

> **Peringatan:** perintah php artisan migrate:fresh --seed akan menghapus seluruh tabel dan data yang ada sebelum membuatnya kembali. Gunakan hanya pada basis data pengembangan yang memang boleh di-reset.

### 8. Instal dependensi frontend

~~~bash
npm install
npm run build
~~~

Jika sedang mengembangkan aset frontend dan membutuhkan Vite dalam mode development, jalankan npm run dev pada terminal terpisah.

### 9. Jalankan aplikasi

Untuk development server Laravel:

~~~bash
php artisan serve --host=0.0.0.0
~~~

Secara lokal aplikasi dapat dibuka melalui alamat:

~~~text
http://127.0.0.1:8000
~~~

Jika menggunakan Apache dari XAMPP, arahkan DocumentRoot virtual host ke direktori public proyek Laravel, bukan ke direktori root repository. Pastikan konfigurasi Apache dan PHP sesuai dengan kebutuhan Laravel.

---

## Konfigurasi QR Code untuk Perangkat Ponsel

QR Code meja berisi alamat halaman pemesanan untuk meja tertentu. Oleh karena itu, alamat yang dibentuk aplikasi harus dapat diakses dari perangkat yang memindai QR Code.

Untuk demonstrasi menggunakan Laravel development server:

1. Hubungkan komputer peladen dan smartphone ke jaringan lokal yang sama.
2. Jalankan ipconfig pada komputer Windows untuk mengetahui alamat IPv4 komputer, misalnya 192.168.1.10.
3. Atur APP_URL pada .env menjadi alamat yang dapat dijangkau smartphone, misalnya:

   ~~~env
   APP_URL=http://192.168.1.10:8000
   ~~~

4. Bersihkan cache konfigurasi dengan php artisan config:clear.
5. Jalankan server dengan php artisan serve --host=0.0.0.0.
6. Pastikan firewall Windows mengizinkan koneksi ke port yang digunakan.
7. Buka alamat tersebut dari smartphone dan uji QR Code meja.

**Jangan menggunakan localhost atau 127.0.0.1 pada QR Code yang akan dipindai smartphone lain.** Alamat tersebut akan mengarah ke smartphone yang memindainya, bukan ke komputer peladen.

QR Code untuk meja dibuat berdasarkan token unik dan dipertahankan untuk penggunaan sesi-sesi berikutnya. QR Code dapat dilihat dan diunduh melalui halaman pengelolaan meja oleh Admin Keuangan.

## Halaman dan Alamat Akses

Rute aplikasi dikelompokkan berdasarkan jenis pengguna.

| Pengguna | Alamat atau pola rute | Keterangan |
|---|---|---|
| Pelanggan | /meja/{kode_qr} | Halaman awal/menu berdasarkan QR Code meja. |
| Pelanggan | /meja/{kode_qr}/menu | Daftar menu. |
| Pelanggan | /meja/{kode_qr}/keranjang | Melihat dan mengubah keranjang. |
| Pelanggan | /meja/{kode_qr}/pesanan | Mengirim pesanan. |
| Pelanggan | /meja/{kode_qr}/status | Memantau status pesanan pada sesi meja. |
| Staf | /login | Halaman login Admin Dapur dan Admin Keuangan. |
| Admin Dapur | /dapur/pesanan | Daftar pesanan masuk dan filter status. |
| Admin Dapur | /dapur/pesanan/{id_pesanan} | Detail pesanan. |
| Admin Dapur | /dapur/menu-habis | Pengelolaan ketersediaan menu. |
| Admin Keuangan | /keuangan/dashboard | Dashboard ringkasan penjualan. |
| Admin Keuangan | /keuangan/kategori | Pengelolaan kategori. |
| Admin Keuangan | /keuangan/menu | Pengelolaan menu dan harga. |
| Admin Keuangan | /keuangan/meja | Pengelolaan meja dan QR Code. |
| Admin Keuangan | /keuangan/tagihan | Daftar sesi dan tagihan meja. |
| Admin Keuangan | /keuangan/laporan | Ringkasan laporan penjualan. |

Rute pelanggan menggunakan kode QR meja. Rute Admin Dapur dan Admin Keuangan dilindungi middleware autentikasi, batas waktu sesi staf, dan pemeriksaan peran.

---

## Data Awal dan Akun Staf

Akun staf awal dibuat menggunakan PenggunaSeeder. Username dan password dibaca dari konfigurasi environment, bukan dituliskan sebagai kredensial tetap pada source code.

Variabel environment yang harus diisi:

| Variabel | Kegunaan |
|---|---|
| SEED_ADMIN_DAPUR_USERNAME | Username akun Admin Dapur. |
| SEED_ADMIN_DAPUR_PASSWORD | Password awal Admin Dapur. |
| SEED_ADMIN_KEUANGAN_USERNAME | Username akun Admin Keuangan. |
| SEED_ADMIN_KEUANGAN_PASSWORD | Password awal Admin Keuangan. |

Ketentuan akun awal:

- Terdapat satu akun Admin Dapur dan satu akun Admin Keuangan yang dibuat melalui seeder.
- Username kedua akun harus berbeda.
- Password harus memiliki panjang minimal delapan karakter.
- Password disimpan dalam bentuk hash melalui mekanisme hashing Laravel.
- Kredensial aktual ditentukan masing-masing pengembang atau administrator pada environment lokal dan tidak boleh dimasukkan ke source control.

DataContohSeeder menyediakan data awal untuk demonstrasi. **Kondisi seeder pada repository saat ini** membuat tiga kategori contoh (Makanan, Minuman, Snack), delapan menu contoh pada setiap kategori (24 menu), dan sepuluh meja dengan kode QR unik. Jumlah tersebut merupakan isi seeder aktual, bukan batas maksimum data yang dapat dikelola aplikasi.

---

## Batasan dan Fitur di Luar Lingkup

Sesuai ruang lingkup SKPL, hal-hal berikut tidak termasuk dalam pengembangan sistem:

- Aplikasi native Android atau iOS.
- Antarmuka desktop terpisah.
- Registrasi dan akun pelanggan.
- Integrasi payment gateway atau pemrosesan pembayaran online.
- Notifikasi eksternal di luar halaman aplikasi.
- Manajemen stok bahan baku.
- Pencetakan struk.
- Pengelolaan beberapa cabang restoran dalam satu sistem.
- Peran staf terpisah seperti Owner, kasir, atau pelayan.

Aplikasi hanya mencatat pembayaran QRIS atau Tunai yang dilakukan di luar website. Ketersediaan sistem juga bergantung pada server aplikasi, Apache, MySQL, serta jaringan yang menghubungkan perangkat pengguna dengan server.

## Catatan Kesesuaian Dokumen dan Repository

Bagian ini membedakan ketentuan rancangan dengan kondisi kode yang dapat diperiksa pada repository.

1. **Fitur opsional FR-18:** SKPL menetapkan laporan menu terlaris, ekspor CSV, dan pengelolaan akun staf melalui halaman web sebagai fitur Could (opsional). Rute dan tampilan yang tersedia saat ini belum menunjukkan implementasi menu terlaris, ekspor CSV, atau halaman pengelolaan akun staf. Akun awal tetap disediakan melalui seeder.
2. **Grafik pendapatan FR-16:** SKPL menetapkan grafik pendapatan per periode sebagai kebutuhan Should. Dashboard dan laporan pada repository saat ini menampilkan metrik pendapatan, jumlah pesanan, total transaksi, selisih, jumlah pembayaran, serta proporsi pembayaran QRIS dan Tunai. Tampilan yang diperiksa saat ini belum menampilkan grafik pendapatan per periode sebagaimana deskripsi FR-16.
3. **Jumlah data contoh:** DPPL merencanakan data contoh lima kategori, 20 menu, dan sepuluh meja. Seeder repository saat ini menghasilkan tiga kategori, 24 menu, dan sepuluh meja. Perbedaan ini dicantumkan agar jumlah data rancangan tidak tertukar dengan jumlah data yang dibuat oleh seeder aktual.
4. **Target non-fungsional:** angka waktu respons, interval polling, keamanan, dan target pengujian pada bagian NFR merupakan kriteria penerimaan SKPL. Keberhasilan memenuhi target perlu dibuktikan melalui pengujian dan dicatat dalam hasil pengujian tersendiri.

README ini tidak mengubah prioritas kebutuhan pada SKPL. FR-01 sampai FR-14 merupakan kebutuhan Must, FR-15 sampai FR-17 Should, FR-18 Could, dan FR-19 Won't.

## Pengujian

Pengujian aplikasi dapat dijalankan menggunakan perintah Laravel:

~~~bash
php artisan test
~~~

Pengujian manual sebaiknya mencakup alur utama berikut:

- Memindai QR Code meja aktif dan menolak QR Code meja nonaktif.
- Melihat menu aktif, menu habis, serta kategori yang dinonaktifkan.
- Menambahkan menu, mengubah jumlah, menghapus item, dan mengirim keranjang kosong untuk memastikan validasi.
- Memastikan sesi meja baru dibuat hanya ketika pesanan valid pertama berhasil dikirim.
- Memastikan harga historis dan total pesanan disimpan berdasarkan perhitungan server.
- Memeriksa transisi status Menunggu → Diproses → Selesai.
- Memeriksa penolakan atau pembatalan beserta alasan wajib dan dampaknya pada tagihan.
- Memeriksa polling daftar pesanan dapur dan status pelanggan.
- Memeriksa pembatasan akses Admin Dapur dan Admin Keuangan.
- Memeriksa pembayaran QRIS, pembayaran Tunai, kembalian, status Lunas, dan syarat penutupan sesi.
- Memeriksa dashboard dan laporan pada periode harian, mingguan, dan bulanan.
- Memeriksa konsistensi relasi foreign key serta data harga historis.

Target pengujian non-fungsional tidak dianggap tercapai hanya karena aplikasi dapat dijalankan. Waktu respons, penggunaan beberapa pengguna bersamaan, kompatibilitas peramban, keamanan, serta pemulihan cadangan perlu diuji dan hasil aktualnya dicatat terpisah.

## Dokumen Acuan

Penyusunan deskripsi dan batasan sistem pada README ini mengacu pada dua dokumen utama proyek:

1. **Spesifikasi Kebutuhan Perangkat Lunak (SKPL) – Website Pemesanan Menu Restoran, Revisi C.** Menjadi acuan utama untuk tujuan, ruang lingkup, aktor, kebutuhan fungsional FR-01 sampai FR-19, kebutuhan non-fungsional NFR-01 sampai NFR-07, prioritas, dan aturan bisnis sistem.
2. **Deskripsi Perancangan Perangkat Lunak (DPPL) – Website Pemesanan Menu Restoran Final.** Menjadi acuan untuk lingkungan implementasi, arsitektur Laravel, model data dan relasi, rancangan proses, struktur modul, rute, model Eloquent, migrasi, seeder, serta rancangan teknis lainnya.

Apabila terdapat perbedaan antara kebutuhan dan rancangan, SKPL digunakan sebagai acuan kebutuhan sistem, sedangkan DPPL menjelaskan pendekatan perancangan teknis untuk memenuhi kebutuhan tersebut.

---

**Repository:** [RaditttAS/website-pemesanan-menu](https://github.com/RaditttAS/website-pemesanan-menu)  
**Framework:** Laravel 12  
**Jenis aplikasi:** Website pemesanan menu restoran berbasis mobile browser
