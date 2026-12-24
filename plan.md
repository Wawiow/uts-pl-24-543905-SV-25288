# Implementation Plan
## Fitur Pengajuan Sewa Motor

Setiap langkah dikerjakan dan diselesaikan dalam satu commit tersendiri.

| No. | Langkah | Commit | Kriteria selesai |
|---|---|---|---|
| 1 | Membuat PRD, ERD, kontrak API, dan rencana implementasi. | `docs: add rental request feature specification` | Dokumen kebutuhan dan rancangan fitur tersedia. |
| 2 | Menulis feature test untuk acceptance criteria sebelum implementasi fitur. | `test: add rental request acceptance tests` | Tes menunjukkan kegagalan sebelum implementasi. |
| 3 | Membuat migration dan model RentalRequest beserta relasinya. | `feat: add rental request data model` | Migration berhasil dan struktur tabel sesuai ERD. |
| 4 | Membuat endpoint API untuk melihat dan membuat pengajuan sewa. | `feat: add rental request API` | Acceptance test pengajuan sewa berhasil. |
| 5 | Menambahkan role admin/user, middleware admin, serta fitur persetujuan dan penolakan pengajuan. | `feat: add admin rental request approval` | Admin dapat mengelola pengajuan dan user tidak dapat mengakses fitur admin. |
| 6 | Mengembangkan dashboard Vue berdasarkan role dan mengintegrasikan aplikasi dengan Docker Compose. | `feat: add role-based rental dashboard` | Dashboard admin dan user berjalan sesuai hak akses melalui Docker Compose. |

## Urutan pengerjaan
Pengembangan dilakukan secara bertahap. Setiap tahap memiliki commit tersendiri menggunakan format Conventional Commits. Pengujian dilakukan untuk memastikan fitur berjalan sesuai acceptance criteria.
