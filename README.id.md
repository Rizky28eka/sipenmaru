<div align="right">

[English](README.md) · **Bahasa Indonesia**

</div>

# Sipenmaru: penerimaan siswa baru dengan jalur zonasi, prestasi, dan afirmasi

[![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=flat-square&logo=laravel&logoColor=white)](#tech-stack)
[![Livewire](https://img.shields.io/badge/Livewire-4E56A6?style=flat-square&logo=livewire&logoColor=white)](#tech-stack)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)](#tech-stack)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=flat-square&logo=whatsapp&logoColor=white)](#tech-stack)

Sipenmaru mengelola penerimaan peserta didik baru (PPDB) satu sekolah: pendaftaran daring, verifikasi berkas, perhitungan jarak zonasi, perankingan per jalur dengan kuota, pengumuman, dan daftar ulang. Pendaftar mengisi data dan mengunggah berkas, panitia memverifikasi, sistem menghitung jarak dan peringkat per jalur terhadap kuota, hasil diumumkan pada waktu yang ditetapkan, dan yang diterima mendaftar ulang. Setiap langkah bisa dijelaskan dan dijalankan ulang, sehingga orang tua yang meragukan hasil bisa ditunjukkan bagaimana hasil itu didapat. Dibuat sebagai proyek skripsi lengkap dengan dokumentasinya.

**Bentuk produk:** aplikasi web (portal pendaftar dan panel panitia), dengan paket dokumentasi skripsi lengkap. Pendaftar umumnya memakai ponsel lewat jaringan seluler dan panitia memakai laptop di sekolah, jadi portal dirender di server dan ringan.

## Daftar isi

- [Latar belakang](#latar-belakang)
- [Peran dan hak akses](#peran-dan-hak-akses)
- [Fitur](#fitur)
- [Manfaat](#manfaat)
- [Referensi desain](#referensi-desain)
- [Arsitektur](#arsitektur)
- [Tech stack](#tech-stack)
- [Model data](#model-data)
- [Alur utama](#alur-utama)
- [Keamanan dan keandalan](#keamanan-dan-keandalan)
- [Pengujian](#pengujian)
- [Fase pengembangan](#fase-pengembangan)
- [Penyesuaian](#penyesuaian)
- [Status](#status)
- [Memulai](#memulai)
- [Penulis](#penulis)

## Latar belakang

Mahasiswa butuh aplikasi dengan algoritma yang bisa dijelaskan dan diuji. Panitia sekolah menghitung peringkat di spreadsheet: jarak ditaksir dengan mata, berkas menumpuk di obrolan dan folder, dan pendaftar sulit percaya hasilnya adil. Satu rumus yang keliru di satu sel bisa menggeser seorang anak dari kursinya, dan setelahnya tidak ada yang bisa menunjukkan bagaimana angka itu dihasilkan.

Seleksi bertahap per jalur dengan kuota, jarak geografis, dan aturan peringkat adalah persoalan algoritmik yang nyata. Hasil harus bisa diaudit dan diulang: masukan yang sama harus selalu menghasilkan peringkat yang sama, dan setiap koreksi harus meninggalkan jejak. Itu cocok untuk bab pengujian dan pembahasan skripsi, dan cocok untuk sekolah yang ingin mempertanggungjawabkan keputusannya.

## Peran dan hak akses

Satu pemesan per instalasi (satu sekolah), bukan multi-tenant. Peran adalah kontrol akses di dalam satu sekolah itu, ditegakkan di server. Menyembunyikan menu di antarmuka bukan kontrol akses. Data anak adalah data pribadi dan dibatasi hanya untuk peran yang membutuhkannya.

| Peran | Siapa | Boleh | Tidak boleh |
| --- | --- | --- | --- |
| **Admin** | Ketua panitia PPDB atau staf TI sekolah | Mengatur gelombang, jalur, kuota, bobot, berkas wajib, dan templat; mengelola pengguna; menjalankan dan mengunci peringkat; membuka pengumuman; mengoreksi data dengan alasan; mengekspor laporan; membaca log audit | Mengubah atau menghapus log audit, mengubah peringkat terkunci di tempat, melihat kata sandi |
| **Panitia** | Anggota panitia PPDB | Melihat semua pendaftaran, meninjau pratinjau peringkat, mengoreksi koordinat dan nilai dengan alasan, memutuskan kasus khusus (seri, pemindahan kuota) menurut aturan admin, mencetak laporan | Mengubah konfigurasi, mengelola pengguna, mengunci atau mengumumkan peringkat, menghapus pendaftaran |
| **Verifikator** | Staf yang memeriksa berkas | Melihat berkas dan data yang perlu untuk verifikasi di antriannya, menerima atau menolak berkas dengan alasan, meminta unggah ulang | Melihat data pendaftar lain yang tidak terkait, melihat posisi peringkat sebelum diumumkan, mengubah nilai atau koordinat |
| **Pendaftar** | Siswa atau orang tua | Membuat satu akun, mengisi dan menyimpan draf, mengunggah berkas, memilih jalur dalam masa pendaftaran, memeriksa status sendiri, mencetak bukti sendiri, daftar ulang bila diterima | Melihat pendaftar lain, mengubah data setelah dikirim tanpa panitia, melihat peringkat sebelum pengumuman |
| **Pengunjung publik** (tanpa login) | Siapa saja | Membaca jadwal dan persyaratan, memeriksa hasil dengan nomor pendaftaran dan tanggal lahir setelah pengumuman dibuka | Melihat daftar pendaftar, memeriksa hasil sebelum pengumuman, melihat berkas |

Tindakan sensitif (mengoreksi koordinat atau nilai, mengganti jalur setelah dikirim, mengunci peringkat, membuat ulang peringkat terkunci, membuka pengumuman, menggugurkan pendaftar setelah batas daftar ulang) wajib disertai alasan dan selalu ditulis ke log audit: siapa, apa, mengapa, dan kapan.

## Fitur

**Pendaftaran**
- Akun pendaftar dengan NISN dan verifikasi email atau telepon; satu pendaftaran aktif per pendaftar, dan NISN yang sudah dipakai akun lain ditolak dengan pesan jelas, tidak digabung diam-diam.
- Formulir bertahap (identitas, orang tua atau wali, alamat dan lokasi, riwayat sekolah, nilai, jalur, berkas) dengan simpan draf setiap langkah, sehingga koneksi putus tidak menghilangkan isian.
- Jalur dipilih sekali dan hanya boleh diganti selama masa pendaftaran; setiap pergantian dicatat dengan keterangan, dan pergantian setelah dikirim mengembalikan pendaftaran ke tahap verifikasi.
- Jadwal gelombang dan tenggat ditegakkan di server menurut zona waktu sekolah; pendaftaran atau unggahan setelah ditutup ditolak walau halamannya dibuka sebelumnya dan masih tampil.
- Deteksi duplikat: NISN yang sama, atau nama, tanggal lahir, dan nama ibu yang sama, memunculkan penanda untuk panitia, tanpa memblokir pendaftar.
- Nomor pendaftaran diterbitkan saat pengiriman dan tidak pernah dipakai ulang; bukti pendaftaran yang bisa dicetak memuat nomor itu.
- Pendaftar boleh mengundurkan diri sebelum penutupan; pendaftaran disimpan sebagai `dibatalkan` dan tidak memakai kursi kuota.

**Jalur zonasi dan perhitungan jarak**
- Lokasi rumah ditandai di peta dan dibandingkan dengan koordinat sekolah; jarak dihitung garis lurus (Haversine) dan disimpan bersama metodenya, koordinat yang dipakai, dan waktu perhitungan, sehingga angkanya bisa direproduksi.
- Peringkat berdasarkan jarak terdekat. Bila seri, urutan mengikuti rantai pemecah seri yang dikonfigurasi (misalnya usia lebih tua, lalu waktu daftar lebih awal), dan aturan yang memutuskan tiap seri disimpan.
- Koordinat di luar wilayah yang masuk akal, pin yang jatuh di laut atau jauh dari alamat, atau jarak yang berbeda tajam dari taksiran berdasarkan alamat ditandai untuk panitia. Panitia boleh mengoreksi dengan alasan tercatat; nilai aslinya tetap disimpan.
- Bukti domisili (kartu keluarga) wajib untuk jalur zonasi, dan pindah terlalu dekat sebelum pendaftaran (jumlah bulan yang dikonfigurasi) ditandai, sesuai aturan sekolah bila ada.
- Jarak yang dibulatkan untuk tampilan tidak pernah menggantikan nilai presisi yang disimpan dan dipakai untuk peringkat.

**Jalur prestasi**
- Skor dari rata-rata nilai rapor (semester yang dikonfigurasi) ditambah bobot sertifikat lomba menurut tingkat (sekolah, kabupaten, provinsi, nasional, internasional) dan juara, dengan semua bobot dari konfigurasi.
- Hanya sertifikat yang terverifikasi dihitung; panitia dapat membatasi jumlah sertifikat yang dihitung dan bobot maksimum per tingkat.
- Nilai rapor diisi pendaftar dan dicocokkan dengan pindaian rapor oleh verifikator; ketidakcocokan menjadi berkas ditolak dengan alasan, bukan suntingan diam-diam.
- Pemecah seri dikonfigurasi (misalnya rata-rata nilai lebih tinggi, lalu bobot sertifikat lebih tinggi, lalu waktu daftar).

**Jalur afirmasi**
- Bukti kepesertaan program bantuan atau kondisi khusus; daftar kondisi dan berkas wajib tiap kondisi berasal dari konfigurasi.
- Tiap kondisi punya pemeriksaan masa berlaku sendiri (misalnya kartu dengan tanggal kedaluwarsa); bukti yang kedaluwarsa ditolak.
- Peringkat di dalam jalur mengikuti aturan yang dikonfigurasi, misalnya pendaftaran terverifikasi paling awal, atau jarak sebagai pemecah seri.

**Jalur, kuota, dan pemindahan**
- Satu pendaftar hanya masuk satu jalur. Kuota per jalur ditetapkan admin, berupa jumlah atau persentase dari total kursi.
- Kuota yang tidak terisi dapat dipindah ke jalur lain menurut aturan dan urutan yang dikonfigurasi; pemindahan adalah peristiwa tercatat dengan angka sebelum dan sesudah, bukan suntingan kuota diam-diam.
- Pendaftar hanya melihat posisi dan status miliknya, dan publik hanya melihat hasil setelah pengumuman.

**Verifikasi berkas**
- Antrian verifikasi dengan status per berkas: menunggu, diterima, atau ditolak dengan alasan dari daftar ditambah teks bebas; pendaftar diberi tahu dan diminta mengunggah ulang hanya berkas yang ditolak.
- Batas ukuran dan jenis berkas, pemeriksaan tipe isi di server (bukan hanya ekstensi), kait pemindai virus lewat adaptor bila diaktifkan, dan normalisasi gambar untuk pratinjau.
- Pratinjau untuk verifikator di dalam panel; berkas tidak pernah bisa dijangkau lewat URL langsung.
- Verifikator mendapat pekerjaan lewat antrian, dan berkas yang diambil satu verifikator dikunci sebentar untuk yang lain, sehingga dua orang tidak memutuskan berkas yang sama.
- Setiap keputusan dicatat dengan pelaku dan waktu; berkas yang disengketakan bisa ditinjau kedua kali, dan keputusan akhir ada pada panitia.
- Pendaftaran menjadi `terverifikasi` hanya bila semua berkas wajib untuk jalurnya diterima.

**Peringkat, kuota, dan pengumuman**
- Peringkat dihitung ulang dengan satu perintah (atau satu tombol untuk admin) dan menghasilkan snapshot: masukan yang dipakai, versi konfigurasi, urutan, status tiap pendaftar, dan waktunya. Snapshot terkunci tidak bisa disunting; koreksi berarti membuat yang baru dengan keterangan.
- Status: diterima, cadangan (berurutan), dan tidak diterima. Seri yang tidak bisa dipecah aturan dikirim ke panitia untuk diputuskan secara eksplisit, dan keputusannya tercatat di snapshot.
- Pengumuman dibuka pada tanggal dan jam yang dikonfigurasi, tidak lebih awal, ditegakkan di server. Sebelum itu tidak ada endpoint yang mengembalikan hasil.
- Cek hasil publik dengan nomor pendaftaran dan tanggal lahir, dibatasi lajunya agar data tidak bisa ditebak; pasangan yang tidak dikenal mendapat jawaban yang sama dengan yang salah.
- Halaman hasil untuk pendaftar berisi status, jalur, posisi (bila sekolah ingin menampilkannya), dan langkah berikutnya.

**Daftar ulang**
- Pendaftar yang diterima wajib mendaftar ulang sebelum batas waktu dengan mengunggah berkas yang diminta sekolah untuk penerimaan.
- Yang melewati batas digugurkan oleh pekerjaan terjadwal pada detik yang tepat, dan kursinya diberikan ke cadangan berikutnya, yang mendapat batas lebih pendek. Rantai berlanjut sampai kuota penuh atau cadangan habis.
- Bukti daftar ulang dicetak sebagai PDF dengan kode verifikasi dan kode QR yang bisa diperiksa sekolah.
- Pendaftar yang menolak kursi dapat menyatakannya, yang langsung membebaskan kursi.

**Notifikasi**
- Email, serta tautan WhatsApp atau adaptor bila diaktifkan, untuk: verifikasi akun, berkas ditolak, pendaftaran terverifikasi, pengumuman dibuka, cadangan naik, dan pengingat tenggat.
- Setiap pesan masuk antrian dan dicoba ulang; saluran yang gagal tidak pernah menghentikan alur, dan pendaftar selalu bisa melihat informasi yang sama di portal.

**Laporan dan administrasi**
- Jumlah pendaftaran per gelombang dan jalur, kemajuan verifikasi, keterisian kuota, ekspor snapshot peringkat (CSV dan PDF), dan daftar anomali (koordinat, duplikat, berkas ditolak).
- Impor data acuan sekolah (zona, daftar sekolah) dari CSV dengan pratinjau dan validasi per baris.
- Cadangan dan log audit tak terubah yang bisa disaring menurut pengguna, tindakan, dan tanggal.

**Paket dokumentasi skripsi:** spesifikasi kebutuhan, ERD, kasus penggunaan, diagram alur seleksi, pembahasan algoritma jarak dan peringkat, dan kasus uji.

## Manfaat

**Untuk mahasiswa (penulis skripsi):** aplikasi dengan algoritma seleksi yang bisa dijelaskan dan diuji, dengan dokumentasi siap dipertahankan.

**Untuk pemesan:** peringkat yang adil dan bisa diaudit, berkas tertib, dan tanpa spreadsheet. Setiap keputusan bisa dijelaskan kepada orang tua.

**Untuk pendaftar:** status yang jelas di setiap langkah dan hasil yang bisa diperiksa sendiri, tanpa antre di sekolah.

## Referensi desain

Mengikuti `../../refrensi-design/web/landing-enerly-saas-nonprofit.png` untuk portal pendaftar. Yang tampak di gambar: latar putih lapang, bilah navigasi dengan tautan di tengah dan tombol pil oranye ("Register"), pil pengumuman kecil di atas judul, judul serif besar dua baris, paragraf pendek, tombol oranye besar dengan panah ("Schedule your demo today!"), deretan logo, dan gambar partikel berkabut di bagian bawah. Yang dipinjam: beranda portal dengan pengumuman jadwal gelombang, judul serif, satu tombol oranye "Daftar", dan deretan jalur sebagai pengganti logo. Panel panitia memakai tabel sederhana dengan aksen yang sama. Acuan gaya, bukan salinan.

## Arsitektur

```mermaid
flowchart LR
    A["Browser<br/>pendaftar, panitia"] --> B["Laravel + Livewire"] --> C[("MySQL")]
    B --> D["Mesin seleksi<br/>jarak, skor, peringkat, kuota"]
    B --> E["Antrian pekerjaan<br/>hitung ulang, email, tenggat"]
    B --> F["Penyimpanan berkas, DomPDF"]
    B --> G["Adaptor email / WhatsApp"]
    H["Leaflet / OSM di browser"] --> I["Koordinat rumah"] --> B
```

Mesin seleksi berupa kelas PHP biasa tanpa ketergantungan framework dalam perhitungannya, sehingga jarak, skor, dan peringkat bisa diuji unit dan dijelaskan sendiri-sendiri.

## Tech stack

Panitia memakai laptop di sekolah, sedangkan banyak pendaftar membukanya di ponsel lewat jaringan seluler. Lingkungan kampus dan hosting murah umumnya mendukung PHP dan MySQL, sehingga mudah dipasang dan dirawat.

| Lapisan | Teknologi | Alasan |
| --- | --- | --- |
| UI | Laravel Livewire dengan Blade | Interaksi dinamis (formulir bertahap, antrian langsung) tanpa SPA terpisah; ringan di ponsel. |
| Backend | Laravel (PHP) | Validasi, antrian pekerjaan, penjadwal, dan kebijakan akses bawaan; umum di kampus dan hosting murah. |
| Database | MySQL, satu database per pesanan | Tersedia luas di hosting murah; transaksi dan kunci baris untuk kuota dan peringkat. Bukan multi-tenant. |
| Peta | Leaflet dengan OpenStreetMap | Penandaan rumah tanpa kunci peta berbayar. |
| Berkas | Penyimpanan lokal privat di server | Beban kecil; berkas hanya disajikan lewat rute yang diotorisasi. |
| Antrian dan penjadwal | Antrian database dan penjadwal Laravel | Hitung ulang peringkat, email, dan pekerjaan tenggat tanpa layanan baru. |
| PDF | DomPDF | Bukti pendaftaran dan daftar ulang. |
| Integrasi | Email atau WhatsApp lewat adaptor | Bisa dimatikan lewat konfigurasi. |
| Tes | PHPUnit lewat Laravel, SQLite di memori untuk tes awal | Bisa diulang dan cepat di CI. |

## Model data

Applicant, Registration, Track, Wave, Document, Verification, Certificate, ReportGrade, Coordinate, Distance, Ranking, RankingSnapshot, Quota, QuotaTransfer, Announcement, Reregistration, Notification, User, Role, AuditLog.

## Alur utama

- **Pendaftaran:** `draf`, `dikirim`, `dalam verifikasi`, `terverifikasi` atau `ditolak` (unggah ulang kembali ke verifikasi), `diperingkat`, `diterima`, `cadangan` atau `tidak diterima`, `daftar ulang`, `terdaftar`; cabang `gugur` setelah batas waktu dan `dibatalkan` oleh pendaftar sebelum penutupan.
- **Berkas:** `menunggu`, `diterima` atau `ditolak` dengan alasan, lalu `diunggah ulang` kembali ke `menunggu`.
- **Peringkat:** `dihitung`, `ditinjau` panitia, `terkunci`, `diumumkan`; koreksi setelah terkunci membuat snapshot baru dengan keterangan.
- **Kenaikan cadangan:** kursi kosong (gugur, menolak), cadangan berikutnya diberi tahu dengan batas waktu, dan rantai berlanjut.
- **Pengumuman:** tertutup sampai waktu yang dikonfigurasi; pembukaannya sendiri adalah tindakan yang diaudit.

## Keamanan dan keandalan

- Data pribadi anak dan berkas dibatasi per peran dan diperiksa di server; berkas tidak bisa dijangkau lewat URL langsung.
- Tenggat dan kuota ditegakkan di server; peringkat terkunci tidak bisa diubah, hanya dibuat ulang dengan keterangan.
- Pembatasan laju pada cek hasil publik dan login agar data dan kata sandi tidak bisa ditebak.
- Unggahan divalidasi menurut tipe isi dan ukuran, disimpan di luar web root, dan diganti namanya.
- Kata sandi di-hash; sesi singkat dan bisa dicabut; akun admin bisa mewajibkan faktor kedua.
- Log audit hanya bisa ditambah: koreksi koordinat, nilai, jalur, dan status, penguncian peringkat, pengumuman.
- Hitung ulang peringkat idempoten dan berjalan dalam transaksi; kegagalan membiarkan snapshot sebelumnya utuh.
- Cadangan harian dengan retensi, dan pemulihan yang benar-benar diuji.

## Pengujian

- Tes unit untuk jarak Haversine (termasuk pasangan kota yang diketahui dan titik yang sama), skor prestasi dan bobot, dan setiap aturan pemecah seri.
- Peringkat dengan kuota, pemindahan kuota, rantai kenaikan cadangan, dan seri yang tidak bisa dipecah aturan.
- Tes konkurensi pendaftaran dan unggahan mendekati tenggat, dan dua verifikator yang mengambil berkas yang sama.
- Pengumuman tidak bisa dibuka lebih awal dan tidak mengembalikan apa pun sebelum waktunya.
- Tes akses antar peran untuk setiap peran terhadap setiap rute sensitif, dan akses berkas tanpa otorisasi.
- Berkas berbahaya dan terlalu besar, dan berkas yang ekstensinya tidak cocok dengan isinya.
- Mengulang peringkat dengan masukan yang sama menghasilkan snapshot yang sama.
- Kasus uji terdokumentasi untuk sidang.

## Fase pengembangan

1. Akun, formulir pendaftaran, simpan draf, dan unggah berkas.
2. Verifikasi berkas dan perhitungan jarak zonasi.
3. Jalur prestasi dan afirmasi, peringkat, kuota, dan pengumuman.
4. Daftar ulang, kenaikan cadangan, notifikasi, laporan, dan audit.

## Penyesuaian

Nama sekolah, logo, warna, koordinat sekolah, jalur dan kuota, bobot prestasi, aturan pemecah seri, jadwal gelombang, berkas wajib per jalur, alasan penolakan, templat notifikasi, dan templat bukti, lewat konfigurasi, bukan dengan mengubah kode inti.

## Status

Kerangka proyek sudah terpasang dan berhasil dibuild: aplikasi Laravel dengan Livewire (`backend/`), tes awal yang lulus, dan CI. Fitur belum diimplementasikan.

## Memulai

### Prasyarat

- PHP 8.4+ dan Composer
- SQLite (bawaan untuk pengembangan) atau MySQL 8.4+ (produksi)

### Pasang dan jalankan

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve          # http://127.0.0.1:8000  (cek kesehatan: /up)
```

Untuk MySQL, isi `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`, buat databasenya, lalu jalankan `php artisan migrate`.

### Tes

```bash
cd backend && php artisan test
```

### Penerapan

Jalankan aplikasi dengan PHP-FPM di belakang Nginx dan database MySQL. Kontainerisasi dibuat manual di VPS dan bukan bagian repositori ini.

## Penulis

**Rizky Eka Haryadi**  
[GitHub](https://github.com/Rizky28eka) · [LinkedIn](https://www.linkedin.com/in/rizky28eka/) · [Portfolio](https://heyeka.io)
