# Implementation Plan
## Fitur Pengajuan Sewa Motor

Setiap langkah dikerjakan dan diselesaikan dalam satu commit tersendiri.

| No. | Langkah | Commit | Kriteria selesai |
|---|---|---|---|
| 1 | Membuat PRD, ERD, kontrak API, dan rencana implementasi. | `docs: add rental request feature specification` | Empat dokumen tersedia dan saling sesuai. |
| 2 | Menulis feature test untuk acceptance criteria sebelum implementasi fitur. | `test: add rental request acceptance tests` | Tes berhasil dijalankan dan menunjukkan kegagalan sebelum kode fitur dibuat. |
| 3 | Membuat migration dan model RentalRequest beserta relasinya. | `feat: add rental request data model` | Migration berhasil dijalankan dan struktur tabel sesuai ERD. |
| 4 | Membuat endpoint API untuk melihat dan membuat pengajuan sewa. | `feat: add rental request API` | Tes yang sebelumnya merah menjadi hijau tanpa mengubah tes. |
| 5 | Menambahkan antarmuka pengajuan sewa pada Vue dan menguji aplikasi melalui Docker Compose. | `feat: add rental request frontend` | Pengguna dapat mengajukan sewa melalui frontend dan data tersimpan di database. |

## Urutan pengerjaan
Langkah harus dilakukan secara berurutan. Setiap langkah memiliki satu commit agar riwayat Git dapat dibandingkan dengan rencana implementasi.
