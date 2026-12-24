# Entity Relationship Diagram
## Fitur Pengajuan Sewa Motor

### Tabel users
| Kolom | Tipe | Aturan |
|---|---|---|
| id | BIGINT | Primary Key |
| name | VARCHAR | Not Null |
| email | VARCHAR | Unique, Not Null |
| password | VARCHAR | Not Null |
| role | ENUM | admin, user; default user |

### Tabel motors
| Kolom | Tipe | Aturan |
|---|---|---|
| id | BIGINT | Primary Key |
| name | VARCHAR | Not Null |
| brand | VARCHAR | Not Null |
| plate_number | VARCHAR | Unique, Not Null |
| price_per_day | UNSIGNED INTEGER | Not Null |
| status | ENUM | available, rented |

### Tabel rental_requests
| Kolom | Tipe | Aturan |
|---|---|---|
| id | BIGINT | Primary Key |
| user_id | BIGINT | Foreign Key ke users.id, Not Null |
| motor_id | BIGINT | Foreign Key ke motors.id, Not Null |
| start_date | DATE | Not Null |
| end_date | DATE | Not Null |
| status | ENUM | pending, approved, rejected; default pending |
| created_at | TIMESTAMP | Nullable |
| updated_at | TIMESTAMP | Nullable |

### Relasi
- Satu user dapat memiliki banyak rental_requests (1:N).
- Satu motor dapat memiliki banyak rental_requests (1:N).
- Setiap rental_request dimiliki oleh satu user dan satu motor.
- Kolom role pada users membedakan hak akses admin dan user.

### Aturan database
- users.email dan motors.plate_number bersifat unik.
- rental_requests.user_id memiliki foreign key ke users.id.
- rental_requests.motor_id memiliki foreign key ke motors.id.
- Foreign key menggunakan aturan penghapusan sesuai migration database.
- Indeks gabungan dibuat pada kolom user_id dan status.
- Foreign key user_id dan motor_id menggunakan restrictOnDelete().
- Kolom user_id, motor_id, start_date, end_date, dan status wajib diisi.
- Role dibatasi menjadi admin atau user, dengan nilai default user.
- Status motor dibatasi menjadi available atau rented.
- Status pengajuan dibatasi menjadi pending, approved, atau rejected.

### Aturan bisnis aplikasi
- Setiap user hanya boleh memiliki maksimal 3 pengajuan berstatus pending.
- Pengajuan hanya dapat dibuat apabila motor berstatus available.
- Pengajuan baru tidak langsung mengubah status motor.
- Persetujuan admin mengubah status pengajuan menjadi approved dan motor menjadi rented.
- Penolakan admin mengubah status pengajuan menjadi rejected tanpa mengubah status motor.
- Pengajuan hanya dapat diproses apabila statusnya masih pending.
- User hanya dapat melihat pengajuan miliknya, sedangkan admin dapat melihat seluruh pengajuan.
- Aturan yang melibatkan beberapa baris data dan perubahan status dijalankan melalui backend menggunakan transaksi database.
