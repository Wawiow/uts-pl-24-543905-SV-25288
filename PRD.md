# Product Requirement Document
## Fitur Pengajuan Sewa Motor

### 1. Masalah
Saat ini aplikasi Rental Motor hanya menyediakan pengelolaan data motor. Pengguna belum dapat mengajukan penyewaan motor melalui aplikasi. Fitur ini menambahkan proses pengajuan sewa agar permintaan penyewaan dapat tercatat.

### 2. Penggunanya siapa
Pengguna aplikasi yang sudah login dan ingin mengajukan penyewaan motor yang tersedia.

### 3. Out of scope
- Pembayaran biaya sewa.
- Persetujuan atau penolakan pengajuan oleh admin.
- Pengembalian motor.
- Perhitungan denda keterlambatan.
- Pembatalan pengajuan.

### 4. Acceptance criteria
1. Pengguna yang sudah login dapat mengajukan sewa motor dengan mengisi motor, tanggal mulai, dan tanggal selesai. Pengajuan berhasil disimpan dengan status `pending` dan mengembalikan HTTP 201.
2. Pengguna yang sudah memiliki 3 pengajuan berstatus `pending` tidak dapat membuat pengajuan keempat. Sistem mengembalikan HTTP 422.
3. Pengguna tidak dapat mengajukan motor yang statusnya bukan `available`. Sistem mengembalikan HTTP 422.
4. Tanggal mulai tidak boleh sebelum tanggal hari ini dan tanggal selesai tidak boleh lebih awal daripada tanggal mulai. Jika tidak sesuai, sistem mengembalikan HTTP 422.
5. Pengguna yang belum login tidak dapat melihat atau membuat pengajuan sewa. Sistem mengembalikan HTTP 401.
6. Pengguna hanya dapat melihat daftar pengajuan sewa miliknya sendiri.
