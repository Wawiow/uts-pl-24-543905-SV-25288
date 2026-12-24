# Product Requirement Document
## Fitur Pengajuan Sewa Motor

### 1. Masalah
Aplikasi Rental Motor membutuhkan fitur pengajuan penyewaan agar user dapat mengajukan penggunaan motor yang tersedia. Pengajuan perlu dikelola oleh admin sehingga proses persetujuan dan penolakan dapat dilakukan melalui aplikasi.

### 2. Penggunanya siapa
User: melihat motor yang tersedia, membuat pengajuan sewa, dan melihat status pengajuan miliknya.

Admin: mengelola data motor, melihat seluruh pengajuan, serta menyetujui atau menolak pengajuan.

### 3. Out of scope
- Pembayaran biaya sewa.
- Pengembalian motor.
- Perhitungan denda keterlambatan.
- Pembatalan pengajuan oleh user.
- Pengelolaan pengembalian dan riwayat pembayaran.

### 4. Acceptance criteria
1. User yang sudah login dapat mengajukan sewa motor dengan mengisi motor, tanggal mulai, dan tanggal selesai. Pengajuan tersimpan dengan status pending dan mengembalikan HTTP 201.

2. User yang memiliki 3 pengajuan berstatus pending tidak dapat membuat pengajuan keempat. Sistem mengembalikan HTTP 422.

3. Pengajuan hanya dapat dibuat untuk motor dengan status available. Motor yang tidak tersedia menghasilkan HTTP 422.

4. Tanggal mulai tidak boleh sebelum hari ini dan tanggal selesai tidak boleh lebih awal daripada tanggal mulai. Data tidak valid menghasilkan HTTP 422.

5. User hanya dapat melihat pengajuan miliknya sendiri, sedangkan admin dapat melihat seluruh pengajuan.

6. Hanya admin yang dapat mengelola data motor serta menyetujui atau menolak pengajuan. User yang mencoba mengakses fitur admin menerima HTTP 403.

7. Admin hanya dapat memproses pengajuan berstatus pending. Pengajuan yang sudah diproses tidak dapat disetujui atau ditolak kembali.

8. Jika pengajuan disetujui, status pengajuan berubah menjadi approved dan status motor menjadi rented.

9. Jika pengajuan ditolak, status pengajuan berubah menjadi rejected dan status motor tetap seperti sebelumnya.

### 5. Aturan bisnis khusus

Setiap user hanya boleh memiliki maksimal 3 pengajuan berstatus pending. Pengajuan yang sudah disetujui atau ditolak tidak dihitung dalam batas tersebut. Pengajuan yang masih pending tidak langsung mengubah status motor menjadi rented; perubahan tersebut baru dilakukan ketika admin menyetujui pengajuan.