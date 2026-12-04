# Product Requirements Document: Sistem Ujian CBT

**Status:** Draft untuk validasi kebutuhan  
**Produk:** Sistem ujian Computer-Based Test (CBT)  
**Dokumen ini mencakup:** Kebutuhan produk dan ruang lingkup MVP; belum mencakup desain teknis terperinci.

## 1. Ringkasan

Sistem CBT memungkinkan admin menyiapkan ujian, peserta, paket soal beserta kunci jawaban, durasi, dan penugasan peserta. Peserta hanya dapat melihat dan mengerjakan ujian yang secara eksplisit ditugaskan kepadanya. Sistem menyimpan jawaban, membatasi pengerjaan sesuai aturan ujian, dan menghitung nilai otomatis untuk soal yang dapat dinilai otomatis.

## 2. Masalah dan tujuan

Pengelolaan ujian secara manual menyulitkan pengaturan soal, penjadwalan, penentuan peserta, dan rekap hasil. Produk ini menyediakan satu alur terpusat dari persiapan ujian hingga hasil.

### Tujuan

- Admin dapat mengelola peserta dan menyiapkan paket soal.
- Admin dapat membuat ujian dengan waktu, durasi, paket soal, dan peserta yang dituju.
- Peserta hanya dapat mengakses ujian yang ditugaskan kepadanya dan sedang memenuhi syarat untuk dikerjakan.
- Jawaban peserta tersimpan dan hasil soal pilihan ganda dapat dihitung otomatis.
- Admin dapat melihat status pengerjaan dan hasil peserta.

### Bukan tujuan MVP

- Pengawasan ujian melalui kamera, mikrofon, atau pemantauan layar.
- Integrasi dengan sistem sekolah, LMS, atau identitas eksternal.
- Penilaian otomatis untuk esai.
- Aplikasi native untuk desktop atau perangkat seluler.

## 3. Pengguna dan hak akses

### Admin

- Mengelola data peserta.
- Membuat dan mengelola bank soal serta paket soal.
- Mengatur ujian, jadwal, durasi, dan aturan pengerjaan.
- Menetapkan peserta ke ujian.
- Memantau pengerjaan dan melihat hasil.

### Peserta

- Melihat daftar ujian yang ditugaskan kepadanya.
- Memulai ujian yang memenuhi jadwal dan aturan percobaannya.
- Menjawab, mengubah jawaban sebelum ujian dikumpulkan atau waktu habis, dan mengumpulkan ujian.
- Melihat hasil hanya jika kebijakan ujian mengizinkannya.

Hak akses admin dan peserta harus dipisahkan. Menyembunyikan ujian di antarmuka saja tidak cukup; server harus memeriksa hak akses pada setiap permintaan.

## 4. Ruang lingkup MVP

### 4.1 Peserta

- Admin dapat menambah, mengubah, menonaktifkan, mencari, dan melihat peserta.
- Peserta memiliki identitas akun yang dapat digunakan untuk masuk.
- Peserta yang dinonaktifkan tidak dapat memulai ujian baru.
- Admin dapat menetapkan peserta secara individual atau melalui kelompok. Dukungan kelompok/kelas bergantung pada keputusan di bagian 10.

### 4.2 Bank soal dan paket soal

- Admin dapat membuat, mengubah, melihat, dan menghapus atau mengarsipkan soal.
- MVP mendukung soal pilihan ganda dengan satu jawaban benar.
- Soal memiliki teks pertanyaan, pilihan jawaban, penanda jawaban benar, dan bobot nilai.
- Admin dapat mengelompokkan soal ke dalam paket soal.
- Paket soal dapat dipilih saat membuat ujian.
- Perubahan soal atau paket tidak boleh mengubah jawaban maupun nilai dari percobaan peserta yang sudah dimulai atau selesai.

### 4.3 Pengaturan ujian

Admin dapat mengatur:

- Nama dan instruksi ujian.
- Paket soal yang digunakan.
- Tanggal/waktu mulai dan berakhirnya periode ujian.
- Durasi pengerjaan sejak peserta memulai.
- Peserta yang ditugaskan.
- Jumlah percobaan yang diperbolehkan.
- Kebijakan pengacakan soal dan pilihan jawaban, jika diaktifkan.
- Kebijakan kapan hasil/nilai boleh dilihat peserta.
- Status ujian: draft, terjadwal/aktif, atau selesai/ditutup.

Ujian tidak dapat dimulai sebelum seluruh pengaturan wajib valid. Ujian yang sudah memiliki percobaan tidak boleh kehilangan riwayatnya ketika admin mengubah konfigurasi.

### 4.4 Penugasan peserta

- Admin dapat menugaskan satu atau lebih peserta ke ujian.
- Peserta hanya dapat melihat dan mengakses ujian yang penugasannya aktif.
- Peserta yang tidak ditugaskan tidak dapat memulai ujian meskipun mengetahui tautan atau ID ujian.
- Admin dapat menambah atau mencabut penugasan. Pencabutan tidak menghapus riwayat percobaan yang sudah ada.
- Sistem mencegah penugasan ganda untuk peserta dan ujian yang sama.

### 4.5 Pengerjaan ujian

- Sebelum memulai, peserta melihat informasi ujian, jadwal, durasi, dan aturan percobaan.
- Saat mulai, sistem membuat percobaan dan mencatat waktu mulai serta waktu berakhir yang ditetapkan server.
- Sisa waktu ditampilkan kepada peserta; waktu server adalah sumber kebenaran.
- Jawaban disimpan selama pengerjaan, sehingga navigasi antarsoal atau gangguan koneksi sementara tidak langsung menghapus jawaban yang telah tersimpan.
- Peserta dapat berpindah soal dan mengubah jawaban selama percobaan masih berlangsung.
- Peserta dapat mengumpulkan ujian sebelum waktu habis.
- Saat waktu habis, percobaan ditutup dan jawaban terakhir yang sudah tersimpan dinilai.
- Pengiriman ganda tidak boleh membuat percobaan atau nilai ganda.

### 4.6 Penilaian dan hasil

- Sistem menilai jawaban pilihan ganda berdasarkan kunci jawaban dan bobot soal.
- Sistem mencatat nilai, waktu mulai, waktu pengumpulan/selesai, dan status percobaan.
- Admin dapat melihat daftar peserta yang ditugaskan, status pengerjaan, dan nilai.
- Peserta hanya dapat melihat hasil miliknya sendiri.
- Hasil peserta ditampilkan sesuai kebijakan yang diatur admin.
- Peserta dapat melihat riwayat percobaan ujian miliknya sendiri.
- Pembahasan dan kunci jawaban pada riwayat hanya ditampilkan setelah hasil ujian diizinkan untuk dilihat.

## 5. Alur utama

### Alur admin

1. Membuat atau memastikan data peserta tersedia.
2. Membuat soal dan menetapkan jawaban benar serta bobotnya.
3. Mengelompokkan soal menjadi paket soal.
4. Membuat ujian, memilih paket, mengatur jadwal dan durasi.
5. Menetapkan peserta atau kelompok peserta.
6. Memeriksa konfigurasi dan mengaktifkan/menjadwalkan ujian.
7. Memantau status pengerjaan dan meninjau hasil.

### Alur peserta

1. Masuk ke aplikasi.
2. Melihat ujian yang ditugaskan kepadanya beserta status dan jadwal.
3. Membuka ujian yang sedang tersedia dan masih memiliki percobaan.
4. Memulai, membaca soal, dan menyimpan jawaban.
5. Mengumpulkan ujian atau menyelesaikannya saat waktu habis.
6. Melihat riwayat percobaan dan nilai jika kebijakan ujian mengizinkan.
7. Membuka pembahasan soal setelah hasil ujian diizinkan untuk dilihat.

## 6. Aturan bisnis inti

1. Penugasan peserta ke ujian wajib diperiksa di server untuk daftar ujian, detail ujian, mulai, simpan jawaban, pengumpulan, dan hasil.
2. Percobaan hanya dapat dimulai dalam periode ujian yang berlaku dan jika kuota percobaan belum habis.
3. Batas waktu percobaan ditentukan server dari waktu mulai ditambah durasi ujian; perubahan jam pada perangkat peserta tidak memperpanjang waktu.
4. Percobaan yang sudah dikumpulkan atau kedaluwarsa tidak dapat diubah.
5. Setiap peserta hanya dapat mengakses jawaban, percobaan, dan hasil miliknya, kecuali admin berwenang.
6. Kunci jawaban, pembahasan, dan informasi penilaian tidak dikirim ke antarmuka peserta sebelum hasil boleh ditampilkan.
7. Riwayat percobaan harus tetap dapat ditinjau admin walaupun soal, paket, peserta, atau ujian kemudian diarsipkan.
8. Soal dan pilihan yang tampil pada suatu percobaan harus konsisten selama peserta mengerjakan, sekalipun konfigurasi sumber berubah.

## 7. Kebutuhan nonfungsional

- **Keamanan:** validasi dan otorisasi dilakukan di server; kunci jawaban tidak terekspos sebelum waktunya.
- **Integritas data:** penyimpanan jawaban dan pengumpulan harus aman dari duplikasi serta konflik permintaan berulang.
- **Keandalan:** jawaban yang telah berhasil disimpan tetap tersedia setelah peserta memuat ulang halaman atau mengalami gangguan sementara.
- **Keterlacakan:** perubahan penting pada ujian, penugasan, kunci jawaban, dan hasil dapat ditelusuri oleh admin.
- **Kegunaan:** tampilan pengerjaan jelas, responsif, menunjukkan status penyimpanan dan sisa waktu.
- **Privasi:** peserta tidak dapat mengakses data peserta lain.

## 8. Kriteria penerimaan MVP

- Admin dapat membuat paket soal dan menambahkan soal pilihan ganda dengan kunci jawaban serta bobot.
- Admin dapat membuat ujian dengan jadwal, durasi, paket soal, dan peserta yang ditugaskan.
- Peserta yang ditugaskan dapat memulai ujian dalam periode yang diizinkan.
- Peserta yang tidak ditugaskan menerima penolakan akses pada server, termasuk jika membuka URL langsung.
- Jawaban yang telah tersimpan tetap ada setelah halaman dimuat ulang.
- Peserta dapat mengumpulkan ujian; setelah waktu habis, percobaan ditutup tanpa tindakan tambahan dari peserta.
- Sistem menghitung nilai sesuai kunci jawaban dan bobot soal.
- Peserta hanya dapat melihat percobaan dan hasil miliknya sendiri.
- Admin dapat melihat status dan hasil peserta yang ditugaskan.
- Kunci jawaban tidak tersedia pada data yang dikirim ke peserta selama ujian.

## 9. Metrik keberhasilan

- Persentase ujian yang berhasil disiapkan dan dijalankan tanpa bantuan teknis.
- Persentase jawaban peserta yang berhasil tersimpan selama sesi ujian.
- Jumlah kasus akses ujian tanpa penugasan yang berhasil dicegah.
- Waktu yang dibutuhkan admin untuk menyiapkan ujian dan meninjau hasil.

Target angka ditetapkan setelah jumlah pengguna dan kondisi operasional diketahui.

## 10. Asumsi dan keputusan yang perlu dikonfirmasi

Untuk draft ini diasumsikan:

- MVP hanya mendukung pilihan ganda satu jawaban benar.
- Penugasan dapat dilakukan langsung ke peserta; konsep kelas/rombel belum ditentukan.
- Jadwal ujian memiliki waktu mulai dan akhir, sedangkan durasi peserta dihitung sejak mulai.
- Hasil otomatis mencakup nilai pilihan ganda; kebijakan publikasi hasil ditentukan per ujian.
- Satu peserta tidak boleh mengerjakan lebih dari satu percobaan secara bersamaan pada ujian yang sama.

Sebelum implementasi, konfirmasikan:

1. Apakah peserta dikelompokkan berdasarkan kelas, sekolah, program, atau kelompok lain?
2. Apakah paket soal dipakai apa adanya atau sistem harus memilih sejumlah soal secara acak dari paket?
3. Apakah tipe soal selain pilihan ganda (misalnya esai atau multi-jawaban) wajib masuk versi pertama?
4. Berapa jumlah percobaan default, dan apakah admin dapat memberi percobaan ulang khusus kepada peserta?
5. Apa yang harus terjadi jika koneksi terputus: boleh melanjutkan selama waktu berjalan, atau ada kebijakan tambahan?
6. Kapan peserta boleh melihat nilai dan pembahasan: langsung, setelah jadwal ujian berakhir, setelah admin mengumumkan, atau tidak sama sekali?
7. Apakah peserta boleh kembali ke soal sebelumnya dan mengubah jawaban?
8. Apakah diperlukan impor peserta/soal dari Excel atau format lain pada MVP?
9. Apakah admin perlu mengunduh hasil, misalnya CSV/Excel?

## 11. Di luar cakupan keputusan saat ini

Pengawasan anti-kecurangan, proktor, browser terkunci, analitik lanjutan, dan integrasi eksternal belum dianggap bagian dari MVP sampai dikonfirmasi.
