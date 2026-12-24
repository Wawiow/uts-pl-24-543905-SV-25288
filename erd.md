# Entity Relationship Diagram
## Fitur Pengajuan Sewa Motor

### Tabel users
| Kolom | Tipe | Aturan |
|---|---|---|
| id | BIGINT | Primary Key |
| name | VARCHAR | Not Null |
| email | VARCHAR | Unique, Not Null |
| password | VARCHAR | Not Null |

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

### Aturan database
- user_id memiliki foreign key ke users.id.
- motor_id memiliki foreign key ke motors.id.
- Foreign key menggunakan restrict on delete agar data user atau motor yang memiliki pengajuan tidak terhapus.
- Kolom user_id, motor_id, start_date, end_date, dan status wajib diisi.
- Status pengajuan dibatasi menjadi pending, approved, atau rejected.
- Indeks dibuat pada user_id dan status untuk membantu pencarian pengajuan berdasarkan pengguna dan status.

### Aturan bisnis aplikasi
Setiap pengguna hanya boleh memiliki maksimal 3 pengajuan dengan status pending. Aturan ini diperiksa pada backend karena melibatkan penghitungan beberapa baris data, bukan sekadar constraint satu kolom.
