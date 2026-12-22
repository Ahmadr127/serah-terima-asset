# TASK SSO — serah-terima-asset

> Dibuat: 2026-12-22. Audit kode lokal (`C:\programming\serah-terima-asset`).
> Acuan integrasi: `main-sso/resources/views/sso/integration-guide.blade.php` (K1–K12, §8).
> Tujuan: mengganti ketergantungan master user/departemen eksternal (`db_user`) dengan tabel lokal sederhana yang konsisten untuk SSO main-sso.

## Status Singkat
- [x] Struktur tabel SSO-ready disiapkan (`departments`, kolom `sso_id/sso_sync_version/department_id` di `users`).
- [x] Logic SSO disiapkan: config `services.sso`, route `/auth/sso/redirect|callback`, `SsoAuthController`, `SsoSyncCommand`, scheduler.
- [x] Logic `db_user` lama dihapus dari runtime (auth/controller/service/route/console config) — user & departemen akan diambil dari SSO.
- [ ] Belum dites end-to-end dengan main-sso (butuh .env client + migrate + jalankan sync).

## Hasil Analisa Implementasi Saat Ini

### 1. Skema / migrasi user & departemen
- `users` awal normal (`0001_01_01_000000_create_users_table.php`), lalu berevolusi menjadi **access profile lokal** (bukan master identitas):
  - tambah: `role_id`, `username`, `nik` (lalu identitas dihapus), `organization_unit_id` (lalu dihapus), `db_user_id` (unique), `is_active`, `must_change_password`, `failed_attempts`, `locked_until`, `last_login_at`, `password_changed_at`, `deleted_at`.
  - `2026_12_10_000001_slim_users_table_to_access_profiles.php` menghapus `name, nik, email, email_verified_at, organization_unit_id` dari `users` (identity diambil live dari `db_user`).
- `organization_units` awal punya `type_id/parent_id/head_id`; lalu di-drop & dibuat ulang sebagai **mirror `db_user.units`** (`2026_12_10_000002_convert_organization_units_to_db_user_mirror.php`) dengan kolom: `db_user_unit_id, kode_unit, nama_unit, deskripsi_unit, status_unit, synced_at`.
- `organization_types` dibuat lalu di-drop (`2026_12_10_000003_drop_organization_types_table.php`).
- Tidak ada tabel `employees`.

### 2. Model / auth / source of truth
- `app/Models/User.php`: access profile lokal; identitas (`name/email/nik/unit_name`) diambil live dari `db_user` lewat `DbUserService::find(db_user_id)` (cache per request). Bukan master user.
- `app/Models/OrganizationUnit.php`: mirror/cache `db_user.units` (bukan master).
- Auth: `AuthController` + `app/Services/Auth/DbUserAuthenticator.php` memverifikasi password ke `db_user`, auto-provision profil lokal, sinkron username/hash lokal sebagai fallback, lockout lokal.
- Koneksi/config: `config/database.php` koneksi `db_user` (`DB_USER_*`), `config/services.php` `services.db_user` (`DB_USER_AUTH`, default role, auto provision, admin usernames).
- Route: `/login` session; manajemen `/users` hanya role/status profil lokal; `/directory-users` CRUD ke master `db_user`; `/units` read-only dari `db_user`.

### 3. Pemakaian user/departemen di data bisnis (risiko replace)
- FK lokal nyata ke `users.id`:
  - `users.role_id -> roles.id` (nullOnDelete)
  - `handover_signatures.created_by -> users.id` (nullOnDelete)
  - `handover_officers.created_by -> users.id` (nullOnDelete)
  - `activity_logs.causer_*` polymorphic ke User lokal (tanpa FK DB)
  - `sessions.user_id` tanpa FK
- Referensi **ID eksternal db_user** (tanpa FK DB, snapshot data disimpan):
  - `users.db_user_id` (unique, nullable) = link ke `db_user.users.id`
  - `organization_units.db_user_unit_id` = link ke `db_user.units.id`
  - `assets.pic_user_id` (db_user id) + `pic_name/pic_nip/unit_name` snapshot
  - `handover_signatures.signer_user_id` (db_user id) + snapshot signer
  - `handover_officers.db_user_id` (db_user id) + snapshot
- Departemen bisnis tidak pakai FK ke `organization_units`; asset menyimpan `unit_name` snapshot.

## Keputusan / Kondisi "Sudah Dapat Hapus?"
**Belum dapat dihapus langsung.** Yang bisa dihapus/diganti hanya setelah migrasi bertahap karena:
1. Identitas user lokal saat ini tidak lengkap (kolom nama/nik/email/unit sudah di-drop).
2. Auth & direktori bergantung ke `db_user` (koneksi, password verify, CRUD directory, sync units).
3. Data bisnis menyimpan ID `db_user` (PIC/signer/officer) — perlu strategi mapping ID.
4. `created_by`/causer masih menunjuk ke profil lokal `users.id`.

## Target Skema Sederhana (konsisten SSO)
### Tabel `departments` (master lokal sederhana)
- `id` bigint PK
- `code` string unique nullable (kode unit SSO/legacy)
- `name` string
- `is_active` boolean default true
- timestamps
- (opsional) `sso_organization_unit_id` / metadata sinkron bila dibutuhkan

### Tabel `users` (master lokal untuk SSO)
- `id` bigint PK
- `name` string
- `nik` string nullable (index; unique bila kebijakan memungkinkan)
- `username` string unique
- `email` string unique nullable (sesuai kebijakan)
- `password` string hashed nullable
- `role_id` FK roles nullOnDelete (role lokal, **tidak** disinkronkan dari SSO / K1)
- `department_id` FK departments nullOnDelete
- `sso_id` bigint/string unique nullable (index unique)
- `sso_sync_version` bigint/unsigned nullable
- `is_active` boolean default true
- `must_change_password` boolean default false
- `failed_attempts` int default 0
- `locked_until` timestamp nullable
- `last_login_at` timestamp nullable
- `password_changed_at` timestamp nullable
- `remember_token`
- `deleted_at` (soft deletes, sesuai §8 guide)
- timestamps

> Catatan: pertahankan `roles`/`permissions` lokal. Mapping role dari SSO hanya default untuk user baru (K1).

## Rencana Kerja Bertahap

### Fase A — Inventarisasi & backup
- [ ] Backup DB aplikasi + DB `db_user` (read-only source) sebelum perubahan.
- [ ] Catat jumlah user/profil, mapping `db_user_id -> user lokal`, dan referensi `pic_user_id/signer_user_id/officer_user_id`.
- [ ] Freeze/konfirmasi fitur Directory User (CRUD ke db_user) akan dipindah ke SSO/master lokal.

### Fase B — Bentuk master lokal
- [x] (Scaffolding non-breaking 2026-12-22) Tambah migrasi `departments` sederhana + kolom nullable `name, nik, email, department_id, sso_id, sso_sync_version` di `users`; tambah model `App\Models\Department`; `User` model sekarang prefer kolom lokal lalu fallback ke db_user.
- [ ] Migrasi data: isi identitas user lokal dari `db_user` (berdasarkan `db_user_id`/username) dan isi `department_id` dari mapping unit.
- [ ] Isi `sso_id` saat integrasi SSO aktif (jangan pakai `db_user_id` sebagai `sso_id` SSO kecuali dipetakan eksplisit).
- [ ] Setelah data terisi, putuskan penghapusan ketergantungan `db_user_id`/mirror `organization_units`.

### Fase C — Auth SSO (ganti db_user auth)
- [ ] Tambah flow SSO main-sso (redirect/callback + `/api/sso-login` bila perlu) mengikuti guide.
- [ ] Mapping login: `sso_id -> nik -> email -> username`; jangan timpa role lokal user lama (K1).
- [ ] Auto-provision user baru dengan role default lokal + status aktif.
- [ ] Pertahankan fallback admin lokal darurat (opsional, dikontrol env) sampai SSO stabil.
- [ ] Hapus ketergantungan login ke `DB_USER_AUTH/DbUserAuthenticator` setelah stabil.

### Fase D — Lepas db_user untuk direktori/departemen
- [ ] Ganti `DirectoryUserController/DbUserService` (db_user) menjadi manajemen user/departemen lokal (atau read-only dari SSO).
- [ ] Ganti `db-user:sync-units`/mirror `organization_units` dengan sinkron departemen dari SSO (atau master lokal).
- [ ] Putuskan strategi `assets.pic_user_id` & handover `signer_user_id/officer_user_id`: mapping ke `users.id` lokal baru atau simpan `sso_id`/snapshot saja (tanpa FK silang db_user).

### Fase E — Cleanup (setelah stabil)
- [ ] Hapus kolom `db_user_id`/`db_user_unit_id` setelah semua referensi termigrasi.
- [ ] Hapus config/koneksi `db_user`, service `DbUserService/DbUserAuthenticator`, route directory yang menulis ke db_user.
- [ ] Hapus tabel mirror `organization_units` lama jika sudah diganti `departments`.
- [ ] Update seeder/admin default agar tidak bergantung db_user.

## Risiko Utama
- Kehilangan mapping identitas PIC/signer/officer (ID db_user) ke user lokal/SSO.
- Login gagal massal jika `DB_USER_AUTH` dimatikan sebelum SSO + data user lokal lengkap.
- Duplikasi user saat migrasi (`username/email/nik/sso_id`) — perlu guard unique + soft-delete restore (§8).
- Halaman directory/units saat ini menulis ke sistem eksternal; butuh keputusan product (master pindah ke SSO atau tetap lokal).

## Definition of Done
- [ ] Login via SSO main-sso berhasil (web; API opsional).
- [ ] Tabel `users` & `departments` lokal sederhana terisi dan jadi sumber data aplikasi.
- [ ] Tidak ada query runtime ke koneksi `db_user`.
- [ ] Role lokal tidak ditimpa SSO (K1); user baru dapat default role.
- [ ] Referensi PIC/handover/audit tetap valid setelah migrasi.
- [ ] Test auth + CRUD user/departemen + alur handover/asset lolos.
