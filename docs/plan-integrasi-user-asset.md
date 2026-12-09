# Plan Integrasi User & Aset (mengikuti pola `asset_it`)

Tanggal: 2026-12-09  
Target project: `c:\programming\serah-terima-asset`  
Referensi implementasi: `c:\programming\asset_it`

## 1. Tujuan

Menyamakan cara `serah-terima-asset` memakai **user** dan **aset** dengan pola yang sudah dipakai `asset_it`:

- **User / identitas pegawai** = sumber kebenaran dari database `db_user` (sistem-user). Aplikasi tidak mengelola master pegawai sendiri.
- **Aset** = sumber kebenaran dari API `assets_rs` (`ASSETS_API_*`). Aplikasi hanya menyimpan snapshot/profil lokal seperlunya untuk relasi fitur serah terima.
- **Akun login aplikasi** tetap lokal (`users`/role/permission) untuk otorisasi, tetapi kredensial login mengikuti `db_user` (pola D15 `asset_it`).

Ini meniadakan duplikasi master data: pegawai tidak diinput ulang, aset tidak diinput ulang.

## 2. Kondisi `serah-terima-asset` saat ini (hasil inspeksi)

- Laravel 12 (`composer.json`: `laravel/framework:^12.0`, PHP `^8.2`).
- DB default: `pgsql` database `starter` (`.env` / `.env.example`).
- Belum ada koneksi `db_user` di `config/database.php`.
- Belum ada konfigurasi `assets_api` di `config/services.php`.
- Belum ada `.env` key `ASSETS_*` / `DB_USER_*`.
- Auth masih lokal penuh: `AuthController@login` mencari `App\Models\User` lokal lalu `Hash::check` terhadap password lokal (`app/Http/Controllers/AuthController.php`).
- Model/domain yang ada: `User`, `Role`, `Permission`, `OrganizationUnit/Type`, `ActivityLog` (belum ada modul aset/serah terima).
- Belum ada service integrasi (`DbUserService`, `AssetsApiClient`, `InventoryService`).

Artinya integrasi ini adalah pekerjaan **greenfield** di project ini (belum ada kode integrasi yang bentrok), tetapi harus menjaga auth/role/permission yang sudah jalan.

## 3. Pola acuan dari `asset_it` (yang akan diadaptasi)

### 3.1 User / `db_user`
File acuan:
- `asset_it/config/database.php` -> koneksi `db_user` (pgsql, env `DB_USER_*`).
- `asset_it/config/services.php` -> tidak ada user service khusus; konfigurasi user ada di env (`DB_USER_AUTH`, `DB_USER_DEFAULT_ROLE`, `DB_USER_AUTO_PROVISION`).
- `asset_it/app/Services/Integration/DbUserService.php` -> baca `units`/`users` dari `db_user` via `DB::connection('db_user')`, `findForLogin()` (username/email), `verifyPassword()` (bcrypt/MD5 legacy), CRUD user db_user + sinkronisasi role lokal.
- `asset_it/app/Services/Auth/DbUserAuthenticator.php` (dipakai AuthController asset_it) -> autentikasi ke `db_user`, auto-provision profil lokal (`users` lokal) + role default.
- `asset_it/app/Services/Integration/UserDirectoryService.php` -> direktori user untuk UI manajemen.
- `asset_it/app/Http/Controllers/AuthController.php` -> mode `DB_USER_AUTH=true` pakai `DbUserAuthenticator`, fallback lokal.
- `asset_it/database/migrations/2025_01_01_000000_create_users_table.php` (dan migrasi penyesuaian) -> `users` lokal menyimpan profil/role app, kolom pengait `db_user` (`username` unik, `db_user_id`/pemetaan sesuai implementasi final asset_it), password lokal boleh kosong/null saat auth db_user.

Catatan penting (sesuai catatan asset_it): `db_user` adalah **database eksternal**; `DbUserService` hanya *membaca/menulis lewat koneksi* — **jangan** membuat migrasi yang mengubah skema `db_user`.

### 3.2 Aset / `assets_rs`
File acuan:
- `asset_it/config/services.php` -> blok `assets_api` (`url`, `username`, `password`, `timeout`, `web_url`, `writes_enabled`, `asset_type`, `asset_type_name`, `sync_users`).
- `asset_it/app/Services/Integration/AssetsApiClient.php` -> HTTP Basic Auth ke `assets_rs` (`/assets`, `/assets/tipe/{tipe}`, `/assets/{id}`, options, CRUD aset, sync users). Normalisasi error via `AssetsApiException`.
- `asset_it/app/Services/Integration/InventoryService.php` -> facade integrasi: cache option, `listAssets()`/`findExternal()`, mapping payload API -> model lokal `Asset` (`mapApiAsset()`), `openByExternalId()`/`ensureLocalProfile()`, refresh snapshot, guard write (`ASSETS_API_WRITES`).
- `asset_it/app/Models/Asset.php` + migrasi `create_assets_table` -> tabel lokal `assets` sebagai **snapshot/profil PM lokal** (punya `external_id`, `asset_code`, `pic_*`, `api_payload`, `source_updated_at`, atribut PM lokal). Unik per (`external_id`, `asset_type`).
- `asset_it/.env.example` -> daftar env `ASSETS_*` lengkap.

Catatan penting: master aset tetap di `assets_rs`; tabel `assets` lokal adalah cache/snapshot + penampung field lokal modul (bukan master).

## 4. Rencana implementasi (bertahap)

### Fase 0 — Keputusan & prasyarat (wajib disepakati sebelum coding)
1. **Mode login**: ikut pola asset_it (`DB_USER_AUTH=true`, auto-provision user lokal + default role). Tentukan `DB_USER_DEFAULT_ROLE` untuk serah-terima-asset (mis. `STAFF`/role yang sudah ada).
2. **Hak akses**: petakan role/permission project ini ke perilaku baru (siapa boleh kelola master user db_user, siapa hanya baca). Gunakan permission yang sudah ada (`manage_users` dll) atau tambah permission baru secara eksplisit.
3. **Cakupan aset**: tipe aset yang dipakai (`ASSETS_API_ASSET_TYPE` / `ASSET_TYPE_NAME`) dan apakah fitur butuh write ke `assets_rs` (`ASSETS_API_WRITES`). Default aman: read-only dulu (`ASSETS_API_WRITES=false`) kecuali fitur serah terima memang butuh tulis.
4. **Sumber db_user yang sama**: konfirmasi credential/host/db name `db_user` (umumnya sama dengan asset_it: host 127.0.0.1, db `db_user`, pgsql).
5. **Strategi data user lokal existing**: project sudah punya tabel `users` lokal. Tentukan migrasi pemetaan (tambah `db_user_id`/`username` unik, samakan perilaku dengan asset_it) tanpa merusak user admin yang ada.

**Output fase 0:** keputusan tertulis (bisa ditambah ke dokumen ini).

### Fase 1 — Fondasi konfigurasi & koneksi
1. Tambah koneksi `db_user` di `config/database.php` (copy pola asset_it, env `DB_USER_HOST/PORT/NAME/USER/PASSWORD`).
2. Tambah blok `assets_api` di `config/services.php` (copy pola asset_it).
3. Lengkapi `.env.example` (dan `.env` lokal) dengan `DB_USER_*`, `DB_USER_AUTH`, `DB_USER_DEFAULT_ROLE`, `DB_USER_AUTO_PROVISION`, `ASSETS_API_*`.
4. Tambah `config` untuk toggle auth db_user bila perlu (atau pakai `env()` terpusat seperti asset_it; ikuti gaya project ini secara konsisten).

**Acceptance:** `php artisan config:clear` sukses; `DB::connection('db_user')->getPdo()` bisa dites manual; config `services.assets_api` terbaca.

### Fase 2 — Integrasi User (`db_user`)
1. Buat `app/Services/Integration/DbUserService.php` (adaptasi dari asset_it). Minimal method: `connection()`, `isAvailable()`, `units()`, `allUsers()`, `list()`, `find()`, `findForLogin()`, `verifyPassword()`, `create/update/delete/changePassword()` sesuai kebutuhan.
2. Buat `app/Services/Auth/DbUserAuthenticator.php` (atau padanan) untuk: cari user di db_user, verifikasi password, cari/buat profil `User` lokal, sinkron role default.
3. Sesuaikan migrasi/model `users` lokal:
   - tambah kolom pemetaan ke db_user (`db_user_id` nullable unik / `username` yang dipakai asset_it) + index;
   - pastikan kolom yang dibutuhkan (`name`, `username`, `email`, `password` nullable bila login murni db_user, `role_id`/relasi role) konsisten.
4. Ubah `AuthController@login` agar:
   - jika `DB_USER_AUTH` aktif: coba `DbUserAuthenticator`; jika db_user unavailable, fallback lokal yang aman (sesuai keputusan);
   - tetap mendukung login username/email.
   - logout tetap sama.
5. (Opsional, tapi direkomendasikan) Sesuaikan manajemen user/role UI agar sumber user adalah db_user (pola `UserDirectoryService` + `DirectoryUserController`/`UserController` asset_it), bukan CRUD user lokal bebas.
6. Seed/command admin darurat: pastikan ada 1 akun lokal admin yang bisa dipakai saat db_user down (pola asset_it).

**Acceptance:** login dengan akun `db_user` berhasil; user lokal ter-provision dengan role default; fallback/admin lokal berfungsi saat db_user mati (sesuai keputusan); tidak ada perubahan skema pada database `db_user`.

### Fase 3 — Integrasi Aset (`assets_rs`)
1. Buat `app/Services/Integration/AssetsApiException.php` dan `AssetsApiClient.php` (adaptasi asset_it).
2. Buat `app/Services/Integration/InventoryService.php` (adaptasi asset_it). Minimal untuk kebutuhan serah-terima:
   - `listAssets()` / pencarian aset dari API;
   - `findExternal()` + `openByExternalId()` untuk ambil detail & simpan snapshot lokal;
   - `mapApiAsset()` / normalisasi field (kode, nama, pic, lokasi, kondisi, status, unit);
   - cache option (`options()`) seperlunya.
3. Buat model + migrasi tabel snapshot lokal `assets` (mengacu skema asset_it: `external_id`, `asset_code`, `asset_name`, `pic_user_id/pic_name/pic_nip`, `unit_name/location_label/condition_label/asset_status/brand/model/serial_number`, `api_payload` json, `source_updated_at`, timestamps, soft delete; unique `external_id`).
4. Buat endpoint/controller read-only untuk memilih/melihat aset (mis. pencarian aset untuk form serah terima) — *tanpa* menghidupkan fitur serah terima yang tadi dihapus di asset_it; fokus integrasi datanya dulu.
5. Tangani error dengan ramah (timeout/API down) seperti asset_it (`AssetsApiException`, pesan 502/503).

**Acceptance:** bisa mencari aset dari `assets_rs`, membuka detail aset by external id, snapshot tersimpan di tabel `assets` lokal; tidak ada tulis ke `assets_rs` saat mode read-only.

### Fase 4 — Wiring ke fitur serah-terima-asset
1. Tentukan entitas serah terima project ini (tabel/flow) memakai referensi user db_user (id/name snapshot) + referensi aset lokal (`asset_id`/`external_id`).
2. Di form serah terima: dropdown PIC/user ambil dari `DbUserService::allUsers()`/`list()`; pemilih aset ambil dari `InventoryService`.
3. Simpan snapshot nama/kode aset & nama/NIP PIC saat transaksi (agar histori tetap terbaca walau sumber berubah) — pola yang sama dipakai asset_it (`pic_name` snapshot, `api_payload`/field snapshot).
4. Tambah authorization (`permission`) untuk aksi buat/lihat/cetak serah terima.

**Acceptance:** membuat dokumen serah terima memakai user db_user + aset assets_rs nyata; histori tetap tampil walau API/db_user sementara tidak tersedia (karena snapshot lokal).

### Fase 5 — Hardening, test, dan operasional
1. Logging/error handling untuk koneksi db_user dan assets_rs (jangan bocorkan kredensial).
2. Cache seperlunya (list user/options) dengan TTL pendek seperti asset_it; sediakan tombol/command clear cache jika dipakai.
3. Test fitur:
   - unit/feature untuk authenticator db_user (login sukses/gagal/auto-provision/fallback);
   - feature untuk `InventoryService` dengan HTTP fake (`Http::fake`) ke endpoint assets_rs;
   - feature halaman serah terima (render, validasi, simpan snapshot).
4. Dokumentasikan env final di `.env.example` dan README/docs operasi.
5. Verifikasi: `php artisan test` (yang relevan), `php artisan route:list`, `php artisan config:clear`, smoke test login + pencarian aset.

## 5. Pemetaan file yang akan dibuat/diubah (perkiraan)

**Baru (adaptasi dari asset_it):**
- `app/Services/Integration/DbUserService.php`
- `app/Services/Integration/AssetsApiClient.php`
- `app/Services/Integration/AssetsApiException.php`
- `app/Services/Integration/InventoryService.php`
- `app/Services/Auth/DbUserAuthenticator.php` (nama boleh mengikuti gaya project)
- `app/Models/Asset.php` (snapshot lokal)
- migrasi `create_assets_table` (snapshot) + migrasi penyesuaian `users` untuk pemetaan db_user
- controller/view untuk pencarian/pemilihan aset (sesuai kebutuhan UI)

**Baru (Fase 6–8, sudah terealisasi):**
- `app/Http/Controllers/UnitDirectoryController.php` (halaman `/units` berpaginasi)
- `app/Models/HandoverSignature.php` (TTD pemberi)
- `app/Services/HandoverSignatureService.php` (decode PNG → storage privat + baris tabel)
- `database/migrations/2026_12_10_000006_drop_inspection_module.php` (hapus modul pemeriksaan)
- `database/migrations/2026_12_10_000007_create_handover_signatures_table.php`
- view `roles/create.blade.php`, `roles/edit.blade.php`; panel TTD di
  `asset-handovers/create.blade.php` + kartu TTD di `asset-handovers/show.blade.php`

**Dihapus (Fase 8 — modul pemeriksaan dibatalkan):**
- `InspectionItemTypeController`, `InspectionTemplateController`, `Requests/Inspection/*`,
  model `Inspection*`/`AssetInspection*`, `Services/Inspection/*`,
  `InspectionTemplateSeeder`, view `inspection-*` + `asset-handovers/partials/inspection`

**Diubah:**
- `config/database.php` (koneksi `db_user`)
- `config/services.php` (`assets_api`)
- `.env.example` / `.env`
- `app/Http/Controllers/AuthController.php` (login db_user)
- `app/Models/User.php` (fillable/casts/relasi sesuai pemetaan db_user)
- `app/Http/Controllers/RoleController.php` (CRUD role biasa, `togglePermission()` dihapus)
- `app/Http/Controllers/AssetHandoverController.php` (simpan TTD pemberi, tanpa field
  Lokasi & checklist, paginator dari `meta` API)
- `routes/web.php` (route `asset-handovers.signature`), `config/menu.php` (menu pemeriksaan
  dihapus), permission seeder (7 permission)

**Jangan diubah:** skema/database `db_user`; data master `assets_rs` (kecuali fase yang memang menyepakati write).

## 6. Risiko & mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| `db_user` down | user tidak bisa login | fallback admin lokal + pesan error jelas; `isAvailable()` check |
| `assets_rs` down/timeout | aset tidak bisa dicari | timeout pendek, error ramah, pakai snapshot lokal yang sudah ada |
| Perbedaan skema `users` lokal existing | migrasi/login rusak | audit kolom `users` existing dulu; migrasi additive + backward compatible |
| Password hash db_user non-bcrypt (legacy MD5) | login gagal | tiru `verifyPassword()` asset_it (bcrypt/MD5 legacy) |
| Role default salah | user ter-provision dengan akses keliru | set `DB_USER_DEFAULT_ROLE` eksplisit; review permission |
| Overwrite data master | data assets_rs rusak | default `ASSETS_API_WRITES=false`, guard di `InventoryService` |
| Ketergantungan network lokal | lambat | cache option/user list TTL pendek, batasi field yang diambil |

## 7. Definisi selesai (DoD)

- [x] Login bisa memakai akun `db_user` (username/email) dan auto-provision profil lokal.
- [x] Ada fallback/admin lokal yang teruji saat `db_user` tidak tersedia (sesuai keputusan).
- [x] Koneksi `db_user` terkonfigurasi dan hanya dipakai read/write sesuai kebutuhan auth; tidak ada migrasi ke DB `db_user`.
- [x] Aset bisa dicari dari `assets_rs` dan disimpan sebagai snapshot lokal (`external_id`).
- [x] Form/flow serah terima memakai user db_user + aset assets_rs (snapshot tersimpan).
- [x] `.env.example` terdokumentasi lengkap.
- [x] Test integrasi utama lulus; smoke test manual login + cari aset lulus.
- [x] `/roles` berupa CRUD form biasa (checkbox `permissions[]` + tombol submit), tanpa
  matriks/modal/AJAX toggle.
- [x] Semua halaman daftar memakai komponen `x-table` berpaginasi (`per_page` dinamis
  5/10/25/50/100 + info “Menampilkan x–y dari n data”).
- [x] Form serah terima memakai TTD pemberi di tablet (PNG di storage + tabel lokal),
  Unit PIC penerima terisi otomatis read-only, dan tanpa field Lokasi.
- [x] Modul pemeriksaan (checklist kondisi) dihapus total: 5 tabel, controller, model,
  service, seeder, view, 1 menu, dan permission `manage_inspection_templates`.

### Catatan implementasi (final)

- Akses aset **semua tipe**: `ASSETS_API_ASSET_TYPE` dikosongkan → `InventoryService`
  memakai `GET /api/assets` (semua tipe, ±3.800 aset), bukan `/api/assets/tipe/komputer`.
  Isi `ASSETS_API_ASSET_TYPE=komputer` bila ingin dibatasi satu tipe lagi.
- Menu final: **Aset** (Data Aset, Serah Terima Aset), **Data Master**
  (Pengguna (db_user), Unit (db_user)), **Pengaturan** (Akses Pengguna, Roles), **Laporan** (Audit Log).
- Permission baru: `view_assets`, `view_directory`, `manage_handovers`.
- Akun db_user `admin` otomatis mendapat role **admin** lewat `DB_USER_ADMIN_USERNAMES=admin`;
  akun lain memakai `DB_USER_DEFAULT_ROLE` (default `user`).

### User & unit: hanya dari db_user (tanpa duplikasi)

Keputusan akhir: **tidak ada tabel user/unit master di aplikasi ini.** Yang ada hanya
profil akses dan mirror unit, keduanya turunan dari db_user.

| Tabel lokal | Peran | Kolom |
|---|---|---|
| `users` | **profil akses** (bukan master user) | `db_user_id` (unik), `username`, `password`, `role_id`, `is_active`, kolom keamanan |
| `organization_units` | **mirror** `db_user.units` | `db_user_unit_id` (unik), `kode_unit`, `nama_unit`, `deskripsi_unit`, `status_unit`, `synced_at` |
| `organization_types` | **dihapus** | db_user.units tidak punya konsep tipe/level |

- Identitas user (`name`, `nik`, `email`, `unit_name`) **tidak disimpan**; dibaca live dari
  db_user lewat accessor `User::getNameAttribute()` / `getNikAttribute()` / `getEmailAttribute()` /
  `getUnitNameAttribute()` (`directoryProfile()`).
- `username` sengaja disimpan sebagai **satu-satunya kolom identitas**: kunci login fallback
  darurat saat db_user tidak dapat dihubungi. `password` lokal adalah salinan hash untuk
  keperluan darurat yang sama — bukan sumber kebenaran kredensial.
- Halaman unit: hanya **satu**, yaitu `/units` (read-only, live dari `db_user.units`).
  Mirror `organization_units` dipakai internal (`DbUserService::syncUnits()`), tanpa menu sendiri.
  Sinkronisasi manual: `php artisan db-user:sync-units` (juga terjadwal tiap jam via
  `routes/console.php`). Aman dijalankan berulang; baris yang sudah tidak ada di db_user dihapus.
- Halaman **Akses Pengguna** (`/users`) hanya mengatur **role** & **status aktif**.
  Tidak ada create/delete user dan tidak ada penyuntingan identitas/password.
- Registrasi mandiri (`/register`) dihapus: akun hanya dibuat di db_user, profil akses
  dibuat otomatis saat login pertama (`DB_USER_AUTO_PROVISION=true`).
- Permission `manage_organization_types` & `manage_organization_units` dihapus;
  `manage_users` kini berarti "Atur Akses Pengguna".
- Verifikasi: `php artisan migrate` (3 migrasi baru) + `syncUnits()` → 55 unit mirror,
  3 profil akses, semua halaman utama 200 OK, `/register`, `/organization-types`,
  `/organization-units` → 404.

## 7A. Fase 6 — Role CRUD biasa (tanpa matriks/modal)

**Masalah:** `/roles` sebelumnya berupa matriks permission + modal Alpine + endpoint
`roles.permissions.toggle`. Sulit dipakai, tidak ada tombol submit, dan permission
tidak bisa diatur sekaligus saat membuat role.

**Keputusan:** ubah menjadi CRUD form biasa.

| Aspek | Sebelum | Sesudah |
|---|---|---|
| Daftar role | matriks permission × role | tabel role (pakai `x-table` berpaginasi) |
| Tambah/Edit | modal Alpine | halaman `roles.create` / `roles.edit` (form + tombol submit) |
| Permission | tombol toggle per sel (AJAX) | checkbox `permissions[]` di dalam form |
| Route | `POST roles/{role}/permissions/{permission}/toggle` | dihapus; cukup `Route::resource('roles')` |
| Aksi baris | ikon kecil di header kolom | tombol **Edit** & **Hapus** per baris |

Rincian implementasi:

1. `RoleController::index()` tidak lagi mengirim `permissions` (tidak dipakai view baru);
   `create()`/`edit()` mengirim permission urut `display_name` dan `edit()` memuat
   relasi `permissions`.
2. `RoleController::togglePermission()` dan route-nya **dihapus**.
3. `roles/index.blade.php`: stats + `x-table` dengan kolom Role, Deskripsi, Pengguna,
   Permission (ringkas 3 + “+n lain”), Status, Aksi.
4. `roles/create.blade.php` & `roles/edit.blade.php`: `x-card` + `x-input`, select status,
   checkbox permission dengan tombol “Pilih semua”/“Kosongkan”, footer berisi
   **Batal** + **Simpan** (`type="submit"`).
5. `RoleService::createRole()` / `updateRole()` sudah mendukung `permissions[]`
   (attach / sync) sehingga tidak perlu perubahan service.

**Acceptance:** tambah role baru beserta permission lewat satu form submit; edit role
mengubah permission secara penuh (sync, termasuk mengosongkan); hapus role yang masih
dipakai user ditolak dengan pesan error; tidak ada lagi request AJAX toggle.

## 7B. Fase 7 — Semua tabel memakai komponen `x-table` berpaginasi

**Komponen yang sudah ada:** `resources/views/components/table.blade.php`
(`columns`, `pagination`, `empty`, `perPage`, `perPageOptions`). Komponen ini menampilkan
pemilih **per_page dinamis** (5/10/25/50/100) dan `$pagination->links()`.

**Aturan:** setiap daftar data harus memakai komponen ini; tidak ada `<table>` manual
untuk daftar (tabel di dalam detail/JSON audit log tetap boleh, karena bukan daftar
berpaginasi).

| Halaman | Sumber data | Perubahan |
|---|---|---|
| `/roles` | Eloquent paginator | `x-table` (selesai) |
| `/users` | Eloquent paginator | ganti `<table>` manual + `links()` jadi `x-table` |
| `/units` | `db_user.units` (Collection) | controller membuat `LengthAwarePaginator` manual (slice + `per_page`) lalu `x-table` |
| `/assets` | `InventoryService::list()` (paginator API/lokal) | ganti tabel manual jadi `x-table` |
| `/asset-handovers` | API assets_rs (`data` + `meta`) | bentuk `LengthAwarePaginator` dari `meta` lalu `x-table` |
| `/directory-users` | `DbUserService::list()` (paginator) | ganti tabel manual jadi `x-table` |

Catatan teknis:

- `x-table` menerima objek paginator apa pun; untuk sumber non-Eloquent
  (`db_user`, API) controller wajib membuat `LengthAwarePaginator` dengan
  `path` + `query` agar link paginasi mempertahankan filter.
- `per_page` divalidasi ke daftar `[5,10,25,50,100]` agar konsisten dengan komponen.
- Filter/pencarian tetap di luar komponen (form GET biasa) supaya sederhana dan
  bisa di-bookmark.

**Acceptance:** semua halaman daftar punya pemilih jumlah baris per halaman yang
berfungsi, nomor halaman, dan info “Menampilkan x–y dari n data”; tidak ada lagi
tabel daftar manual.

## 7C. Fase 8 — Tanda tangan pemberi, Unit auto-fill, dan pembatalan modul pemeriksaan

### Keputusan (disetujui user)

1. **Modul pemeriksaan dihapus total.** Tidak ada lagi checklist kondisi saat serah terima.
2. **TTD hanya pemberi** (PIC lama), digambar di tablet pada form serah terima.
3. **TTD disimpan sebagai berkas PNG** di storage lokal + baris tabel lokal yang ditautkan
   ke `handover_external_id`. `assets_rs` tidak diubah (API-nya tidak punya field TTD).
4. **Input Unit auto-fill read-only** dari unit PIC penerima (`db_user.users.unit_id`).
5. **Field Lokasi dihapus** dari form pengajuan serah terima.

### 7C.1 Penghapusan modul pemeriksaan

Migrasi `2026_12_10_000006_drop_inspection_module.php` men-drop 5 tabel
(`asset_inspection_items`, `asset_inspections`, `inspection_template_items`,
`inspection_templates`, `inspection_item_types`) dan menghapus permission
`manage_inspection_templates` (baris `role_permission` ikut terhapus via
`ON DELETE CASCADE`). `down()` membangun ulang struktur tabel (tanpa data isi) agar
migrasi tetap bisa di-rollback.

Yang dihapus dari kode:

| Bagian | File |
|---|---|
| Controller | `InspectionItemTypeController`, `InspectionTemplateController` |
| Form Request | `app/Http/Requests/Inspection/*` |
| Model | `AssetInspection`, `AssetInspectionItem`, `InspectionItemType`, `InspectionTemplate`, `InspectionTemplateItem` |
| Service | `app/Services/Inspection/*` (resolver + service) |
| Seeder | `InspectionTemplateSeeder` (juga dilepas dari `DatabaseSeeder`) |
| View | `inspection-templates/*`, `inspection-item-types/*`, `asset-handovers/partials/inspection.blade.php` |
| Route | resource `inspection-templates` & `inspection-item-types` |
| Menu | item **Template Pemeriksaan** di `config/menu.php` |
| Permission | `manage_inspection_templates` (`RolePermissionSeeder` + DB) |
| Form & detail | checklist pemeriksaan di `asset-handovers/create` dan kartu **Hasil Pemeriksaan Kondisi** di `asset-handovers/show` |

Menu sidebar final (8 link, tanpa dropdown): **Dashboard** | **Data Aset**, **Serah Terima
Aset** | **Pengguna**, **Unit** | **Akses Pengguna**, **Roles** | **Audit Log**.
Permission aktif tinggal **7**: `view_activity_logs`, `manage_handovers`, `manage_roles`,
`view_dashboard`, `manage_users`, `view_assets`, `view_directory`.

### 7C.2 Skema tanda tangan

Migrasi `2026_12_10_000007_create_handover_signatures_table.php`:

| Kolom | Keterangan |
|---|---|
| `handover_external_id` (unik) | id dokumen serah terima di `assets_rs` |
| `asset_external_id` | id aset di `assets_rs` |
| `signer_role` | `pemberi` (satu-satunya peran saat ini) |
| `signer_user_id` | id user di **db_user** (bukan FK lintas database) |
| `signer_name`, `signer_nip`, `signer_unit` | snapshot pemberi dari respons `assets_rs` (`from`) |
| `file_path` | path relatif di disk privat `local` (`signatures/serah-terima/...png`) |
| `mime_type`, `file_size` | metadata berkas |
| `signed_at` | waktu penandatanganan |
| `created_by` | profil akses lokal yang menyimpan (bukan penanda tangan) |

Komponen kode:

- `app/Models/HandoverSignature.php` — konstanta `ROLE_GIVER`, `DISK = 'local'`,
  `fileExists()`, `signedAtLabel()`.
- `app/Services/HandoverSignatureService.php` — `save()` (decode data URL PNG → validasi
  header PNG + batas 1 MB → tulis berkas → simpan baris; berkas lama dihapus saat
  penandatanganan ulang), `findByHandover()`, `forget()`, `isFilled()`.
- `AssetHandoverController::signature()` + route `asset-handovers.signature` — menyajikan
  PNG dari disk privat hanya untuk user terautentikasi.

### 7C.3 Alur pemakaian

1. Petugas membuka **Buat Serah Terima**, memilih aset, lalu memilih **PIC Penerima**.
2. Field **Unit PIC Penerima** terisi otomatis (read-only) dari `data-unit`/`data-unit-code`
   pada `<option>` PIC penerima — sumbernya `db_user.users.unit_id` → `units.nama_unit`.
3. Pemberi menandatangani di kanvas tablet (pointer events, `touch-action: none`, skala
   koordinat mengikuti ukuran tampilan). Tombol **Hapus** mengosongkan kanvas.
4. Submit: kanvas di-encode `canvas.toDataURL('image/png')` ke hidden input
   `signature_data`; form tidak terkirim bila kanvas masih kosong (validasi klien) dan
   server juga menolak (`signature_data` required).
5. `AssetHandoverController::store()` membuat handover di `assets_rs` **lebih dulu**, lalu
   menyimpan TTD. Bila penyimpanan TTD gagal, dokumen tetap ada dan pengguna mendapat
   `session('warning')` — tidak ada rollback lintas sistem.
6. Halaman **Detail Serah Terima** menampilkan kartu **Tanda Tangan Pemberi** (nama, NIP,
   unit, waktu, path berkas, dan gambar PNG).

Field **Lokasi** dihapus dari form; payload ke `assets_rs` mengirim `location_id = null`
sehingga lokasi mengikuti master aset di `assets_rs`. Field **Kondisi** & **Status Aset**
tetap ada (opsional).

**Acceptance terverifikasi:** form tanpa field Lokasi & tanpa checklist; unit terisi
otomatis (333 `<option>` membawa `data-unit`); submit tanpa TTD ditolak dengan pesan
“Tanda tangan pemberi wajib diisi.” dan tidak ada baris tersimpan; submit dengan TTD
menghasilkan baris `handover_signatures` + berkas PNG; halaman detail & endpoint
`/asset-handovers/{id}/signature` mengembalikan `image/png`; penandatanganan ulang
menimpa berkas lama tanpa menambah baris; data non-PNG ditolak.

## 8. Referensi cepat (file asset_it untuk ditiru)

- `app/Services/Integration/DbUserService.php`
- `app/Services/Integration/AssetsApiClient.php`
- `app/Services/Integration/AssetsApiException.php`
- `app/Services/Integration/InventoryService.php`
- `app/Services/Auth/DbUserAuthenticator.php`
- `app/Http/Controllers/AuthController.php`
- `app/Http/Controllers/DirectoryUserController.php` / `app/Services/Integration/UserDirectoryService.php`
- `app/Models/Asset.php` + `database/migrations/2025_01_01_000200_create_assets_table.php`
- `config/database.php` (blok `db_user`)
- `config/services.php` (blok `assets_api`)
- `.env.example` (blok `DB_USER_*` dan `ASSETS_API_*`)
- `docs/rewrite/03-KEPUTUSAN-FITUR.md` (D12/D13/D15 sebagai konteks keputusan)

## 9. Catatan operasional (Fase 6–8)

Perintah yang perlu dijalankan saat deploy/refresh:

```bash
php artisan migrate                 # termasuk 2026_12_10_000006_drop_inspection_module
                                    # dan 2026_12_10_000007_create_handover_signatures_table
php artisan db:seed --class=RolePermissionSeeder      # 7 permission (tanpa manage_inspection_templates)
php artisan db-user:sync-units      # sinkron mirror organization_units dari db_user.units
```

`DatabaseSeeder` hanya memanggil `RolePermissionSeeder` (seeder template pemeriksaan sudah
dihapus), jadi `php artisan migrate:fresh --seed` di DB kosong menghasilkan 7 permission,
2 role, 1 profil akses admin, tabel `handover_signatures`, dan **tanpa** tabel `inspection_*`
(sudah diuji di DB sementara `starter_smoke4`).

Hal yang **tidak** berubah pada sistem lain:

- `db_user`: tidak ada migrasi/tabel baru; hanya dibaca (users, units) + dipakai untuk auth.
- `assets_rs`: tidak ada kolom/tabel baru. TTD dan metadata-nya disimpan di DB
  `serah-terima-asset` dan ditautkan lewat `handover_external_id`.

Batasan yang disadari:

- TTD **hanya pemberi**. Bila nanti perlu penerima/mengetahui, tinggal tambah baris dengan
  `signer_role` lain (kolom sudah disiapkan) dan longgarkan unique `handover_external_id`.
- Berkas TTD disimpan di disk privat (`storage/app/private/signatures/serah-terima`), tidak
  bisa diakses publik. Backup folder ini bersama database; bila berkas hilang, halaman detail
  menampilkan peringatan "Berkas tanda tangan tidak ditemukan di storage".
- Lokasi tidak lagi diinput di form; `location_id` dikirim `null` sehingga `assets_rs`
  memakai lokasi master aset. Bila suatu saat perlu memilih lokasi lagi, kembalikan select
  `location_id` + entri `locations` dari `handoverOptions()`.
