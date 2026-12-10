<?php

/*
|--------------------------------------------------------------------------
| Identitas Kop Surat Serah Terima
|--------------------------------------------------------------------------
|
| Dipakai oleh export PDF Berita Acara Serah Terima Aset. Semua nilai bisa
| ditimpa lewat .env agar tidak perlu mengubah kode saat kop berubah.
|
*/

return [
    'hospital_name' => env('BAST_HOSPITAL_NAME', 'RUMAH SAKIT AZRA'),
    'hospital_tagline' => env('BAST_HOSPITAL_TAGLINE', 'Jl. Raya Pajajaran No. 219, Bantarjati, Kec. Bogor Utara, Kota Bogor, Jawa Barat 16153'),
    'hospital_contact' => env('BAST_HOSPITAL_CONTACT', 'Telp. (0251) 8318456 · Fax. (0251) 8331773 · rsazra@gmail.com'),

    /** Logo pada kop. Path relatif terhadap folder `public`. */
    'logo' => env('BAST_LOGO', 'images/logo.png'),

    /** Kota pada baris tanggal tanda tangan. */
    'city' => env('BAST_CITY', 'Bogor'),

    /** Nama dokumen pada judul & nama berkas PDF. */
    'document_title' => 'BERITA ACARA SERAH TERIMA ASET',
];
