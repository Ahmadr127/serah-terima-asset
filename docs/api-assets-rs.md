# API assets_rs — Dokumentasi Integrasi

Dokumen ini merinci **semua route API aset** yang tersedia di `assets_rs`, lengkap dengan
request, response, autentikasi, dan pemetaannya ke aplikasi **serah-terima-asset**.

| Item | Nilai |
|---|---|
| Sumber API | `C:\programming\assets_rs`, branch `v2`, commit `991fbaf` |
| Konsumen | `serah-terima-asset` (Laravel 12) |
| Client | `App\Services\Integration\AssetsApiClient` |
| Base URL | `ASSETS_API_URL` (lokal: `http://127.0.0.1:8081/api`) |
| Autentikasi | HTTP Basic Auth |
| Format | JSON (`Accept: application/json`) |
| Throttle | 120 request / menit |

> Catatan: worktree `assets_rs` saat ini berada di branch `importexcel` yang **tidak memiliki**
> `routes/api.php`. Dokumentasi ini diambil dari branch `v2` (commit `991fbaf`).

---

## 1. Arsitektur integrasi

```
Browser
  │
  ▼
serah-terima-asset (Laravel)
  ├─ AssetsApiClient ──────────────► assets_rs  /api/*        (sumber data aset & serah terima)
  ├─ DbUserService ───────────────► db_user    /users, units  (PIC, petugas, identitas user)
  └─ Tabel lokal
       ├─ assets              → snapshot aset (api_payload, external_id)
       ├─ handover_signatures → TTD QR (tidak ada di API)
       └─ handover_officers   → petugas serah terima (tidak ada di API)
```

Prinsip:

- **Aset & dokumen serah terima** = milik `assets_rs`. Aplikasi tidak menulis tabel aset.
- **Tanda tangan & petugas** = data lokal aplikasi, ditautkan lewat `handover_external_id`.
- **User/PIC/petugas** = `db_user` (bukan tabel `users` lokal).
- Bila API mati: daftar aset jatuh ke snapshot lokal; pembuatan serah terima **tidak bisa**.

---

## 2. Konfigurasi

`config/services.php`:

```php
'assets_api' => [
    'url'          => env('ASSETS_API_URL', 'http://127.0.0.1:8000/api'),
    'username'     => env('ASSETS_API_USERNAME', ''),
    'password'     => env('ASSETS_API_PASSWORD', ''),
    'timeout'      => ASSETS_API_TIMEOUT (ms) → dibulatkan ke detik, minimal 1,
    'web_url'      => env('ASSETS_WEB_URL', 'http://127.0.0.1:8000'),
    'writes_enabled' => env('ASSETS_API_WRITES', false),
    'sync_users'   => env('ASSETS_API_SYNC_USERS', false),
    'asset_type'   => env('ASSETS_API_ASSET_TYPE', ''),
    'asset_type_name' => env('ASSETS_API_ASSET_TYPE_NAME', 'Semua Aset'),
],
```

Contoh `.env` pengembangan:

```dotenv
ASSETS_API_URL=http://127.0.0.1:8081/api
ASSETS_API_USERNAME=admin
ASSETS_API_PASSWORD=********
ASSETS_API_TIMEOUT=10000
ASSETS_WEB_URL=http://127.0.0.1:8081
ASSETS_API_WRITES=true
ASSETS_API_SYNC_USERS=false
ASSETS_API_ASSET_TYPE=komputer
ASSETS_API_ASSET_TYPE_NAME="F/A PERALATAN KOMPUTER"
```

Karena `ASSETS_API_ASSET_TYPE=komputer`, aplikasi memakai endpoint **bertipe**:

- `GET /assets/tipe/komputer` (bukan `GET /assets`)
- `GET /assets/tipe/komputer/{id}` (bukan `GET /assets/{id}`)

Kosongkan `ASSETS_API_ASSET_TYPE` (atau isi `all`/`semua`) untuk memakai endpoint umum.

### Header setiap request

```http
Authorization: Basic <base64(username:password)>
Accept: application/json
```

Untuk unggah lampiran, client memakai `multipart/form-data` (bukan JSON).

---

## 3. Autentikasi & otorisasi

Middleware global: `throttle:120,1`, `auth.api.basic`.

- Tidak ada token/sesi. Setiap request membawa **HTTP Basic**.
- Kredensial diverifikasi lewat `AuthService::verify()` (jalur yang sama dengan login web).
- `WWW-Authenticate: Basic realm="assets-rs-api", charset="UTF-8"` dikirim pada 401.

### Permission per grup route

| Permission | Route |
|---|---|
| *(hanya login)* | `GET /me` |
| `manage_fixed_assets` | `GET/POST /assets`, `GET /master/options`, `GET /assets/tipe/*`, `GET/PUT/PATCH/DELETE /assets/{asset}`, `GET /handover-options` |
| `manage_asset_handovers` | `GET /handovers`, `GET /handovers/{id}`, `GET /handovers/{id}/attachment`, `GET /assets/{asset}/handovers`, `POST /assets/{asset}/handovers` |
| `manage_users` | `GET /users`, `GET /users/{id}`, `GET /units`, `POST /sync/users` |

> **Penting:** `GET /handover-options` berada di grup `manage_fixed_assets`, **bukan**
> `manage_asset_handovers`. User API yang hanya punya permission serah terima akan mendapat 403
> saat membuka form create/edit.

### Contoh 401

```http
HTTP/1.1 401 Unauthorized
WWW-Authenticate: Basic realm="assets-rs-api", charset="UTF-8"
Content-Type: application/json
```

```json
{
  "success": false,
  "message": "Kredensial API diperlukan (username dan password)."
}
```

Kredensial salah:

```json
{
  "success": false,
  "message": "Username atau password salah."
}
```

### Contoh 403

```json
{
  "success": false,
  "message": "Anda tidak memiliki izin: manage_asset_handovers."
}
```

### Contoh 429

```json
{
  "message": "Too Many Attempts."
}
```

Header `Retry-After` menunjukkan detik sampai boleh mencoba lagi.

---

## 4. Format response

### Sukses (200/201)

```json
{
  "success": true,
  "message": "Daftar aset",
  "data": []
}
```

### Sukses berpaginasi

```json
{
  "success": true,
  "message": "Daftar serah terima",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 42,
    "last_page": 3,
    "from": 1,
    "to": 15
  }
}
```

`meta` tambahan bisa muncul, misalnya `asset_type` pada endpoint bertipe.

### Gagal (dibuat aplikasi)

```json
{
  "success": false,
  "message": "Tipe aset \"x\" tidak ditemukan. Gunakan id, nama, slug, atau kata kunci yang unik.",
  "errors": {
    "field": ["Pesan validasi"]
  }
}
```

`errors` hanya muncul bila ada.

### Gagal validasi (422) — bawaan Laravel

`StoreAssetHandoverRequest` memakai `FormRequest`, sehingga bentuknya bawaan Laravel:

```json
{
  "message": "PIC baru tidak boleh sama dengan PIC lama.",
  "errors": {
    "to_user_id": ["PIC baru tidak boleh sama dengan PIC lama."]
  }
}
```

### Gagal 404 karena route model binding

Untuk `{asset}`/`{handover}` yang tidak ada, Laravel membalas:

```json
{
  "message": "No query results for model [App\\Models\\FixedAsset] 9999"
}
```

Bila `APP_DEBUG=false`, detail exception tidak disertakan. Endpoint yang memakai
`ApiResponse::error()` (mis. tipe tidak dikenal, lampiran hilang) tetap memakai envelope
`{success:false,message}`.

### Ringkasan status

| Status | Arti |
|---|---|
| 200 | Sukses |
| 201 | Dokumen serah terima dibuat |
| 401 | Kredensial kosong/salah |
| 403 | User tidak punya permission |
| 404 | Aset/handover/lampiran/tipe tidak ditemukan |
| 422 | Validasi gagal (termasuk PIC sama) |
| 429 | Throttle terlampaui |
| 5xx | Error server assets_rs |

---

## 5. Daftar lengkap route

Prefix otomatis Laravel: `/api`. Contoh `GET /assets` → `{ASSETS_API_URL}/assets`.

| # | Method | Path | Permission | Dipakai aplikasi? |
|---|---|---|---|---|
| 1 | GET | `/me` | login | Tidak |
| 2 | GET | `/assets` | `manage_fixed_assets` | Ya (bila tidak type-scoped) |
| 3 | POST | `/assets` | `manage_fixed_assets` | Tidak |
| 4 | GET | `/master/options` | `manage_fixed_assets` | Tidak |
| 5 | GET | `/assets/tipe/{tipe}` | `manage_fixed_assets` | **Ya** (env `komputer`) |
| 6 | GET | `/assets/tipe/{tipe}/{asset}` | `manage_fixed_assets` | **Ya** (env `komputer`) |
| 7 | GET | `/assets/{asset}` | `manage_fixed_assets` | Ya (bila tidak type-scoped) |
| 8 | PUT | `/assets/{asset}` | `manage_fixed_assets` | Tidak |
| 9 | PATCH | `/assets/{asset}` | `manage_fixed_assets` | Tidak |
| 10 | DELETE | `/assets/{asset}` | `manage_fixed_assets` | Tidak |
| 11 | GET | `/handover-options` | `manage_fixed_assets` | **Ya** |
| 12 | GET | `/handovers` | `manage_asset_handovers` | **Ya** |
| 13 | GET | `/handovers/{handover}` | `manage_asset_handovers` | **Ya** |
| 14 | GET | `/handovers/{handover}/attachment` | `manage_asset_handovers` | **Ya** |
| 15 | GET | `/assets/{asset}/handovers` | `manage_asset_handovers` | Tidak* |
| 16 | POST | `/assets/{asset}/handovers` | `manage_asset_handovers` | **Ya** |
| 17 | GET | `/users` | `manage_users` | Tidak |
| 18 | GET | `/users/{user}` | `manage_users` | Tidak |
| 19 | GET | `/units` | `manage_users` | Tidak |
| 20 | POST | `/sync/users` | `manage_users` | Tidak |

\* Method `listAssetHandovers()` sudah ada di `AssetsApiClient`, tetapi belum dipanggil UI.

`{asset}` dan `{handover}` dibatasi `whereNumber()`.

---

## 6. Endpoint yang dipakai aplikasi

### 6.1 `GET /assets`

Daftar semua aset (lintas tipe). Dipakai bila `ASSETS_API_ASSET_TYPE` kosong.

**Query parameter**

| Param | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `q` | string | tidak | Cari kode/nama/NIP/PIC (mengikuti `FixedAssetService`) |
| `asset_type_id` | int | tidak | Filter tipe |
| `status_id` | int | tidak | Filter status aset |
| `condition_id` | int | tidak | Filter kondisi |
| `date_from` | date | tidak | `efektif_mulai >=` |
| `date_to` | date | tidak | `efektif_mulai <=` |
| `pic_status` | string | tidak | Filter ada/tidak ada PIC |
| `pic_user_id` | int | tidak | Filter PIC |
| `unit_id` | int | tidak | Filter unit PIC |
| `location_id` | int | tidak | Filter lokasi |
| `page` | int | tidak | Default 1 |
| `per_page` | int | tidak | Default 15, dibatasi 1–100 |

**Contoh**

```http
GET {ASSETS_API_URL}/assets?q=monitor&status_id=1&per_page=15&page=1
```

**Response 200**

```json
{
  "success": true,
  "message": "Daftar aset",
  "data": [
    {
      "no": 1,
      "id": 3868,
      "kode": "FA20261209-0001",
      "kode_manual": "FAM-0001",
      "nama_asset": "Monitor Pasien 24 inch",
      "tipe": "F/A PERALATAN KOMPUTER",
      "lokasi": "IGD",
      "status": "Aktif",
      "kondisi": "Baik",
      "pic": "ADE FIRMANSYAH",
      "nilai_awal": 4500000,
      "efektif_mulai": "2026-01-15",
      "taksiran_umur": 5,
      "asset_number": "AST-0001",
      "serial_number": "SN-CONTOH-001",
      "brand": "Epson",
      "vendor": "Nama Vendor",
      "pic_user_id": 19,
      "pic_user": {
        "id": 19,
        "nama_lengkap": "ADE FIRMANSYAH",
        "nip": "20121789",
        "username": "ade",
        "unit_id": 4,
        "unit": "Gizi"
      },
      "umur": "10 bln",
      "status_id": 1,
      "condition_id": 1,
      "location_id": 1,
      "asset_type_id": 3,
      "created_at": "2026-12-09T10:22:28+07:00",
      "updated_at": "2026-12-10T16:47:59+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  }
}
```

`no` adalah nomor urut global yang berlanjut antar halaman.

---

### 6.2 `GET /assets/tipe/{tipe}`

Daftar aset satu tipe. `{tipe}` menerima **id, nama, slug, atau kata kunci unik**
(mis. `3`, `komputer`, `F/A PERALATAN KOMPUTER`).

**Query parameter**: sama dengan `GET /assets`, **tanpa** `asset_type_id`.

```http
GET {ASSETS_API_URL}/assets/tipe/komputer?q=monitor&page=1&per_page=15
```

**Response 200** — sama seperti `GET /assets`, dengan `meta.asset_type`:

```json
{
  "success": true,
  "message": "Daftar aset tipe F/A PERALATAN KOMPUTER",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 0,
    "last_page": 1,
    "from": null,
    "to": null,
    "asset_type": {
      "id": 3,
      "name": "F/A PERALATAN KOMPUTER"
    }
  }
}
```

**404 — tipe tidak ditemukan**

```json
{
  "success": false,
  "message": "Tipe aset \"x\" tidak ditemukan. Gunakan id, nama, slug, atau kata kunci yang unik."
}
```

---

### 6.3 `GET /assets/{asset}`

Detail satu aset. Dipakai bila tidak type-scoped.

```http
GET {ASSETS_API_URL}/assets/3868
```

**Response 200**

```json
{
  "success": true,
  "message": "Detail aset",
  "data": {
    "no": null,
    "id": 3868,
    "kode": "FA20261209-0001",
    "kode_manual": "FAM-0001",
    "nama_asset": "Monitor Pasien 24 inch",
    "tipe": "F/A PERALATAN KOMPUTER",
    "lokasi": "IGD",
    "status": "Aktif",
    "kondisi": "Baik",
    "pic": "ADE FIRMANSYAH",
    "nilai_awal": 4500000,
    "efektif_mulai": "2026-01-15",
    "taksiran_umur": 5,
    "asset_number": "AST-0001",
    "serial_number": "SN-CONTOH-001",
    "brand": "Epson",
    "vendor": "Nama Vendor",
    "pic_user_id": 19,
    "pic_user": {
      "id": 19,
      "nama_lengkap": "ADE FIRMANSYAH",
      "nip": "20121789",
      "unit": "Gizi"
    },
    "umur": "10 bln",
    "status_id": 1,
    "condition_id": 1,
    "location_id": 1,
    "asset_type_id": 3,
    "created_at": "2026-12-09T10:22:28+07:00",
    "updated_at": "2026-12-10T16:47:59+07:00",
    "deskripsi": "Contoh deskripsi aset",
    "po": "PO/2026/001",
    "harus_dicek_fisik": true,
    "handover_terakhir": {
      "id": 18,
      "document_number": "BAST/2026/0011",
      "handover_date": "2026-12-09T17:00:00.000000Z",
      "from_pic_name": null,
      "to_pic_name": "ADE FIRMANSYAH"
    }
  }
}
```

Perbedaan detail vs daftar:

- `no` selalu `null`.
- Ada `deskripsi`, `po`, `harus_dicek_fisik`.
- `pic_user` versi detail hanya `id`, `nama_lengkap`, `nip`, `unit` (tanpa `username`/`unit_id`).
- `handover_terakhir` adalah ringkasan dokumen terakhir (atau `null`).
- `handover_terakhir.handover_date` berupa timestamp ISO (bukan `Y-m-d`).

**404** bila aset tidak ada (binding).

---

### 6.4 `GET /assets/tipe/{tipe}/{asset}`

Detail aset yang **dipastikan** termasuk tipe pada URL. Dipakai aplikasi saat type-scoped.

```http
GET {ASSETS_API_URL}/assets/tipe/komputer/3868
```

Response sama dengan `GET /assets/{asset}`.

**404 — tipe tidak dikenal**

```json
{
  "success": false,
  "message": "Tipe aset \"x\" tidak ditemukan. Gunakan id, nama, slug, atau kata kunci yang unik."
}
```

**404 — aset bukan bagian tipe**

```json
{
  "success": false,
  "message": "Aset #3868 bukan bagian dari tipe F/A PERALATAN KOMPUTER."
}
```

---

### 6.5 `GET /handover-options`

Master data untuk form serah terima. Aplikasi hanya memakai `conditions` dan `statuses`
(lokasi mengikuti master aset, tidak diinput).

```http
GET {ASSETS_API_URL}/handover-options
```

**Response 200**

```json
{
  "success": true,
  "message": "Opsi serah terima",
  "data": {
    "locations": [
      { "id": 1, "name": "IGD" },
      { "id": 2, "name": "Ruang SIRS" }
    ],
    "conditions": [
      { "id": 1, "name": "Baik" },
      { "id": 2, "name": "Rusak Ringan" }
    ],
    "statuses": [
      { "id": 1, "name": "Aktif" },
      { "id": 2, "name": "Maintenance" }
    ]
  }
}
```

Diurutkan `name ASC`. Permission: `manage_fixed_assets`.

---

### 6.6 `GET /handovers`

Daftar dokumen serah terima. Dipakai halaman index dan dashboard
(`page=1&per_page=6`).

**Query parameter**

| Param | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `q` | string | tidak | Cari `document_number`, `from_pic_name`, `to_pic_name` (case-insensitive) |
| `asset_id` | int | tidak | Filter `fixed_asset_id` |
| `user_id` | int | tidak | Cocokkan `from_user_id` **atau** `to_user_id` |
| `status` | string | tidak | `completed`, `draft`, `cancelled` |
| `date_from` | date | tidak | `handover_date >=` |
| `date_to` | date | tidak | `handover_date <=` |
| `page` | int | tidak | Default 1 |
| `per_page` | int | tidak | Default 15, dibatasi 1–100 |

Urutan: `handover_date DESC`, lalu `id DESC`.

```http
GET {ASSETS_API_URL}/handovers?q=BAST&page=1&per_page=15
```

**Response 200**

```json
{
  "success": true,
  "message": "Daftar serah terima",
  "data": [
    {
      "id": 18,
      "document_number": "BAST/2026/0011",
      "handover_date": "2026-12-09",
      "status": "completed",
      "fixed_asset_id": 3868,
      "asset": {
        "id": 3868,
        "kode": "FA20261209-0001",
        "nama_asset": "Monitor Pasien 24 inch",
        "tipe": "F/A PERALATAN KOMPUTER",
        "lokasi": "IGD"
      },
      "from": {
        "user_id": 11,
        "nama": "MUHAMAD MIFTAHUDIN, M. KOM",
        "unit_id": 23,
        "unit": "IT"
      },
      "to": {
        "user_id": 19,
        "nama": "ADE FIRMANSYAH",
        "unit_id": 4,
        "unit": "Gizi"
      },
      "location_id": null,
      "location": null,
      "condition_id": 1,
      "condition": "Baik",
      "status_id": 1,
      "asset_status": "Aktif",
      "notes": "Serah terima unit monitor.",
      "has_attachment": false,
      "attachment_url": null,
      "created_by": 1,
      "created_at": "2026-12-09T10:30:00+07:00",
      "updated_at": "2026-12-09T10:30:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  }
}
```

Catatan field:

- `status` = status **dokumen** (`completed`).
- `asset_status` = status **aset** (`Aktif`).
- `from.nama`/`to.nama` adalah **snapshot** saat dokumen dibuat.
- `attachment_url` adalah URL route **web** assets_rs (relatif), bukan endpoint API.
  Aplikasi tidak memakainya; unduhan lewat `GET /handovers/{id}/attachment`.

---

### 6.7 `GET /handovers/{handover}`

Detail dokumen. Dipakai halaman detail, edit, update, dan export PDF.

```http
GET {ASSETS_API_URL}/handovers/18
```

**Response 200**

```json
{
  "success": true,
  "message": "Detail serah terima",
  "data": {
    "id": 18,
    "document_number": "BAST/2026/0011",
    "handover_date": "2026-12-09",
    "status": "completed",
    "fixed_asset_id": 3868,
    "asset": {
      "id": 3868,
      "kode": "FA20261209-0001",
      "nama_asset": "Monitor Pasien 24 inch",
      "tipe": "F/A PERALATAN KOMPUTER",
      "lokasi": "IGD"
    },
    "from": {
      "user_id": 11,
      "nama": "MUHAMAD MIFTAHUDIN, M. KOM",
      "unit_id": 23,
      "unit": "IT"
    },
    "to": {
      "user_id": 19,
      "nama": "ADE FIRMANSYAH",
      "unit_id": 4,
      "unit": "Gizi"
    },
    "location_id": null,
    "location": null,
    "condition_id": 1,
    "condition": "Baik",
    "status_id": 1,
    "asset_status": "Aktif",
    "notes": "Serah terima unit monitor.",
    "has_attachment": false,
    "attachment_url": null,
    "created_by": 1,
    "created_at": "2026-12-09T10:30:00+07:00",
    "updated_at": "2026-12-09T10:30:00+07:00",
    "created_by_name": "Administrator"
  }
}
```

Tambahan dibanding daftar: `created_by_name`.

**404** bila dokumen tidak ada (binding).

---

### 6.8 `POST /assets/{asset}/handovers`

Membuat dokumen serah terima **dan memindahkan PIC aset** dalam satu transaksi.

```http
POST {ASSETS_API_URL}/assets/3868/handovers
Authorization: Basic ...
Accept: application/json
Content-Type: application/json
```

**Body**

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `to_user_id` | int | **Ya** | `min:1`, harus ada di tabel `users` (replika db_user) |
| `handover_date` | date | **Ya** | Disarankan `YYYY-MM-DD` |
| `location_id` | int | tidak | Harus ada di `locations` |
| `condition_id` | int | tidak | Harus ada di `asset_conditions` |
| `status_id` | int | tidak | Harus ada di `asset_statuses` |
| `notes` | string | tidak | Maks. 2000 karakter |
| `attachment` | file | tidak | `pdf/jpg/jpeg/png`, maks. 5 MB (5120 KB) |

Dengan lampiran, gunakan `multipart/form-data` dan field `attachment` sebagai file.
Tanpa lampiran, JSON lebih ringkas.

**Contoh JSON**

```json
{
  "to_user_id": 19,
  "handover_date": "2026-12-11",
  "location_id": null,
  "condition_id": 1,
  "status_id": 1,
  "notes": "Serah terima monitor untuk unit Gizi."
}
```

**Contoh multipart (curl)**

```bash
curl -u admin:password \
  -X POST "http://127.0.0.1:8081/api/assets/3868/handovers" \
  -H "Accept: application/json" \
  -F "to_user_id=19" \
  -F "handover_date=2026-12-11" \
  -F "condition_id=1" \
  -F "notes=Serah terima monitor" \
  -F "attachment=@/path/bast.pdf"
```

**Response 201**

```json
{
  "success": true,
  "message": "Serah terima BAST/2026/0012 berhasil dibuat",
  "data": {
    "id": 19,
    "document_number": "BAST/2026/0012",
    "handover_date": "2026-12-11",
    "status": "completed",
    "fixed_asset_id": 3868,
    "asset": {
      "id": 3868,
      "kode": "FA20261209-0001",
      "nama_asset": "Monitor Pasien 24 inch",
      "tipe": "F/A PERALATAN KOMPUTER",
      "lokasi": "IGD"
    },
    "from": {
      "user_id": 19,
      "nama": "ADE FIRMANSYAH",
      "unit_id": 4,
      "unit": "Gizi"
    },
    "to": {
      "user_id": 331,
      "nama": "Aditya Pratama",
      "unit_id": 23,
      "unit": "IT"
    },
    "location_id": null,
    "location": null,
    "condition_id": 1,
    "condition": "Baik",
    "status_id": 1,
    "asset_status": "Aktif",
    "notes": "Serah terima monitor untuk unit Gizi.",
    "has_attachment": false,
    "attachment_url": null,
    "created_by": 1,
    "created_at": "2026-12-11T09:00:00+07:00",
    "updated_at": "2026-12-11T09:00:00+07:00"
  }
}
```

**Efek samping**

1. Dokumen dibuat dengan status `completed`.
2. `document_number` = `BAST/{tahun}/{0001}` (sequence PostgreSQL `asset_handover_number_seq`).
3. Snapshot `from_*` diambil dari PIC aset saat itu; `to_*` dari user tujuan.
4. `fixed_assets.pic_user_id` dan `pic` diubah ke `to_user_id`.
5. `location_id`, `condition_id`, `status_id` aset ikut berubah **hanya bila diisi**.
6. Lampiran disimpan privat di disk `local` (`handovers/...`).

**Error penting**

PIC baru sama dengan PIC lama:

```json
{
  "message": "PIC baru tidak boleh sama dengan PIC lama.",
  "errors": {
    "to_user_id": ["PIC baru tidak boleh sama dengan PIC lama."]
  }
}
```

Validasi umum (422):

```json
{
  "message": "The PIC baru field is required. (and 2 more errors)",
  "errors": {
    "to_user_id": ["The PIC baru field is required."],
    "handover_date": ["The tanggal serah terima field is required."]
  }
}
```

Aset tidak ditemukan → 404 binding. User tujuan tidak ada → 422
`"User PIC baru tidak ditemukan di tabel user aset."`.

---

### 6.9 `GET /handovers/{handover}/attachment`

Mengunduh lampiran. Response **bukan JSON**, melainkan biner.

```http
GET {ASSETS_API_URL}/handovers/18/attachment
Authorization: Basic ...
Accept: */*
```

**Response 200**

```http
Content-Type: application/pdf
Content-Disposition: attachment; filename="bast-18.pdf"
```

Isi: byte file.

**404 — lampiran tidak ada**

```json
{
  "success": false,
  "message": "Lampiran tidak ditemukan."
}
```

Aplikasi mem-proxy endpoint ini lewat route web `asset-handovers.attachment`:

- mengambil biner dengan Basic Auth,
- meneruskan `Content-Type`,
- memakai nama file dari `Content-Disposition` (fallback `lampiran-serah-terima-{id}`),
- `Cache-Control: no-store`.

---

## 7. Endpoint tersedia tetapi belum dipakai

### 7.1 `GET /me`

Profil user API. Berguna untuk health-check kredensial.

```json
{
  "success": true,
  "message": "Profil user",
  "data": {
    "id": 1,
    "nama_lengkap": "Administrator",
    "nip": "198001012005011001",
    "username": "admin",
    "email": "admin@example.com",
    "unit_id": 23,
    "unit": "IT",
    "kode_unit": "IT",
    "role": "Administrator"
  }
}
```

### 7.2 `GET /master/options`

Opsi master untuk form aset: tipe, status, kondisi, vendor, brand, lokasi.
Bentuknya berasal dari `FixedAssetService::optionLists()`. Aplikasi belum memakainya
(form serah terima hanya butuh kondisi/status dari `/handover-options`).

### 7.3 `POST /assets`

Membuat aset dari aplikasi lain. Body mengikuti `FixedAsset::rules()`:

| Kelompok | Field |
|---|---|
| Identitas | `kode`, `kode_manual` (unik), `asset_number`, `nama_fixed_asset`, `tipe_fixed_asset`, `serial_number`, `deskripsi` |
| Nilai | `nilai_awal`, `efektif_mulai`, `taksiran_umur` (1–100), `po` |
| Master (FK) | `asset_type_id`, `location_id`, `status_id`, `condition_id`, `vendor_id`, `brand_id` |
| Legacy teks | `lokasi`, `status`, `kondisi`, `vendor`, `brand`, `code_type`, `pic` |
| PIC | `pic_user_id` |
| Lain | `harus_dicek_fisik` (boolean) |

`*_text` (mis. `location_id_text`) di-resolve otomatis oleh `MasterLookupService`.
Response: `201` + resource aset, message `"Aset berhasil dibuat"`.

### 7.4 `PUT/PATCH /assets/{asset}`

Update aset. **PIC tidak bisa diubah** di sini: `pic_user_id`/`pic` dibuang oleh
`UpdateFixedAssetRequest`. Perpindahan PIC hanya lewat serah terima.

Response: `200` + resource aset, message `"Aset berhasil diperbarui"`.

### 7.5 `DELETE /assets/{asset}`

Hapus aset (soft delete mengikuti service).

```json
{
  "success": true,
  "message": "Aset berhasil dihapus",
  "data": { "id": 3868 }
}
```

### 7.6 `GET /assets/{asset}/handovers`

Riwayat serah terima satu aset. Query `page`, `per_page` (1–100).

```json
{
  "success": true,
  "message": "Riwayat serah terima aset",
  "data": {
    "asset": {
      "id": 3868,
      "kode": "FA20261209-0001",
      "nama_asset": "Monitor Pasien 24 inch",
      "pic": "ADE FIRMANSYAH",
      "pic_user_id": 19
    },
    "handovers": [
      {
        "id": 18,
        "document_number": "BAST/2026/0011",
        "handover_date": "2026-12-09",
        "status": "completed",
        "fixed_asset_id": 3868,
        "from": { "user_id": 11, "nama": "MUHAMMAD...", "unit_id": 23, "unit": "IT" },
        "to": { "user_id": 19, "nama": "ADE FIRMANSYAH", "unit_id": 4, "unit": "Gizi" },
        "has_attachment": false,
        "attachment_url": null
      }
    ]
  },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  }
}
```

### 7.7 `GET /users`

Daftar user replika `db_user` untuk memilih PIC.

**Query**: `q` (nama/NIP/username/email), `unit_id`, `role_id`, `page`, `per_page`
(default 20, maks. 100).

```json
{
  "success": true,
  "message": "Daftar user",
  "data": [
    {
      "id": 19,
      "nama_lengkap": "ADE FIRMANSYAH",
      "nip": "20121789",
      "username": "ade",
      "email": "ade@example.com",
      "unit_id": 4,
      "unit": "Gizi",
      "kode_unit": "GZ",
      "role": "Staff"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  }
}
```

### 7.8 `GET /users/{user}`

Detail user + `jumlah_aset_dikelola`.

### 7.9 `GET /units`

```json
{
  "success": true,
  "message": "Daftar unit",
  "data": [
    { "id": 4, "kode_unit": "GZ", "nama_unit": "Gizi" }
  ]
}
```

### 7.10 `POST /sync/users`

Menarik ulang user & unit dari `db_user` ke replika `db_asset`.

```json
{
  "success": true,
  "message": "Sinkronisasi user & unit selesai",
  "data": {
    "users_created": 0,
    "users_updated": 2,
    "units_created": 0,
    "units_updated": 0
  }
}
```

> Bentuk `data` mengikuti `UserSyncService::sync()`. Aplikasi serah-terima saat ini
> mengambil user langsung dari koneksi `db_user`, bukan dari endpoint ini.

---

## 8. Pemetaan route web serah-terima → API

| Route web (`serah-terima-asset`) | Method | Controller | Panggilan API / data |
|---|---|---|---|
| `/assets` | GET | `AssetController@index` | `InventoryService::list()` → `GET /assets` atau `GET /assets/tipe/{tipe}` (fallback snapshot lokal) |
| `/assets/{asset}` | GET | `AssetController@show` | `InventoryService::openByExternalId()` → `GET /assets/{id}` atau `GET /assets/tipe/{tipe}/{id}` |
| `/asset-handovers` | GET | `AssetHandoverController@index` | `GET /handovers?q=&page=&per_page=` |
| `/asset-handovers/create` | GET | `AssetHandoverController@create` | `GET /handover-options`; `GET /assets/tipe/{tipe}/{id}` bila `?external_id=`; user dari `db_user` |
| `/asset-handovers/search-assets?q=` | GET | `AssetHandoverController@searchAssets` | `InventoryService::list()` → endpoint aset; maks. 15 hasil |
| `/asset-handovers` | POST | `AssetHandoverController@store` | `POST /assets/{id}/handovers` (+ `GET` ulang aset untuk refresh snapshot) |
| `/asset-handovers/{id}` | GET | `AssetHandoverController@show` | `GET /handovers/{id}` + TTD/petugas lokal |
| `/asset-handovers/{id}/edit` | GET | `AssetHandoverController@edit` | `GET /handovers/{id}` + `GET /assets/tipe/{tipe}/{id}` + TTD/petugas lokal |
| `/asset-handovers/{id}` | PUT | `AssetHandoverController@update` | `GET /handovers/{id}` (baca data), lalu **hanya** update TTD/petugas lokal |
| `/asset-handovers/{id}/attachment` | GET | `AssetHandoverController@attachment` | `GET /handovers/{id}/attachment` (proxy biner) |
| `/asset-handovers/{id}/pdf` | GET | `AssetHandoverController@exportPdf` | `GET /handovers/{id}` + TTD/petugas lokal → DomPDF |
| `/asset-handovers/{id}/signature/{role?}` | GET | `AssetHandoverController@signature` | File PNG lokal (bukan API) |
| `/dashboard` | GET | `DashboardController` | `GET /handovers?page=1&per_page=6` + `InventoryService::list()` |

### Method client → endpoint

| Method `AssetsApiClient` | HTTP | Path | Dipakai |
|---|---|---|---|
| `listAssets()` | GET | `/assets` | type-scoping mati |
| `listAssetsByType()` | GET | `/assets/tipe/{tipe}` | type-scoping aktif (**env sekarang**) |
| `getAsset()` | GET | `/assets/{id}` | type-scoping mati |
| `getAssetByType()` | GET | `/assets/tipe/{tipe}/{id}` | type-scoping aktif |
| `options()` | GET | `/master/options` | belum |
| `handoverOptions()` | GET | `/handover-options` | create/edit |
| `listHandovers()` | GET | `/handovers` | index/dashboard |
| `listAssetHandovers()` | GET | `/assets/{id}/handovers` | belum |
| `getHandover()` | GET | `/handovers/{id}` | show/edit/update/pdf |
| `createHandover()` | POST | `/assets/{id}/handovers` | store |
| `downloadHandoverAttachment()` | GET | `/handovers/{id}/attachment` | attachment |

---

## 9. Penanganan error di aplikasi

`AssetsApiClient` melempar `AssetsApiException` dengan properti:

| Properti | Isi |
|---|---|
| `message` | Pesan dari API atau pesan koneksi |
| `status` | Status HTTP asli (4xx) atau `502`/`503` |
| `payload` | Body JSON mentah (bila ada) |
| `errors` | Map `field => pesan pertama` dari `errors` API |

Aturan konversi:

| Kondisi API | Status exception |
|---|---|
| 4xx (401/403/404/422/429) | sama |
| 5xx | `502` |
| Gagal koneksi/timeout | `502` |
| Kredensial kosong | `503` |
| Respons sukses bukan JSON | `502` |
| HTTP 2xx tapi `success:false` | `502` |

Perilaku web:

| Halaman | Perilaku saat API gagal |
|---|---|
| Index serah terima | Alert error; tabel kosong |
| Create | `usersError` / `optionsError` / `assetError` terpisah; form tetap tampil |
| Store | Redirect back + input + toast error `"Gagal membuat serah terima: ..."`; error validasi API ikut ditempel |
| Show/Edit/PDF/Attachment | `abort()` dengan status 4xx asli, selain itu `502` |
| Update | Redirect back + toast error (dokumen gagal dimuat) |
| Daftar aset | Fallback ke snapshot lokal + indikator error |
| Detail aset | `assetError`; bila snapshot ada, snapshot dipakai |

---

## 10. Catatan integrasi & batasan

1. **Tidak ada endpoint update/hapus handover.** `PUT/PATCH/DELETE /handovers/{id}` tidak ada.
   Halaman edit serah-terima hanya memperbarui **TTD dan petugas lokal**.
2. **TTD tidak ada di API.** `handover_signatures` menyimpan QR digital (diturunkan dari NIP)
   per `(handover_external_id, signer_role)`; role `pic_lama` dan `pic_baru`.
3. **Petugas tidak ada di API.** `handover_officers` menyimpan snapshot `db_user_id`, nama, NIP,
   unit; unik per `handover_external_id`.
4. **PIC baru = PIC lama ditolak** oleh service (`422`).
5. **Nomor dokumen** memakai sequence global `BAST/YYYY/0001`. Sequence tidak di-reset per tahun;
   tahun mengikuti `handover_date`.
6. **Lampiran privat** di assets_rs; aplikasi mem-proxy, tidak menyimpan salinan.
7. **Permission `handover-options`** ikut `manage_fixed_assets` — pastikan akun API punya keduanya
   (`manage_fixed_assets` + `manage_asset_handovers`).
8. **`per_page`** dibatasi 1–100 (assets/handovers), default 15; users default 20.
9. **Tanggal**: `handover_date` pada resource = `Y-m-d`; timestamp = ISO 8601.
10. **Snapshot lokal** `assets.api_payload` menyimpan respons detail terakhir; dipakai saat API mati.
11. **`ASSETS_API_WRITES`** tidak dicek oleh alur serah terima; flag ini hanya konfigurasi umum.
12. **Deploy**: jalankan `php artisan migrate` (termasuk `handover_officers`), lalu
    `php artisan optimize:clear`; pastikan `ASSETS_API_*` terisi di server.

---

## 11. Contoh cepat (curl)

```bash
# 1. Cek kredensial
curl -u admin:password http://127.0.0.1:8081/api/me

# 2. Cari aset bertipe komputer
curl -u admin:password \
  "http://127.0.0.1:8081/api/assets/tipe/komputer?q=monitor&per_page=5"

# 3. Detail aset
curl -u admin:password \
  http://127.0.0.1:8081/api/assets/tipe/komputer/3868

# 4. Opsi form serah terima
curl -u admin:password \
  http://127.0.0.1:8081/api/handover-options

# 5. Daftar dokumen serah terima
curl -u admin:password \
  "http://127.0.0.1:8081/api/handovers?page=1&per_page=10"

# 6. Buat serah terima (JSON)
curl -u admin:password \
  -X POST http://127.0.0.1:8081/api/assets/3868/handovers \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"to_user_id":331,"handover_date":"2026-12-11","notes":"Serah terima"}'

# 7. Unduh lampiran
curl -u admin:password -OJ \
  http://127.0.0.1:8081/api/handovers/18/attachment
```
