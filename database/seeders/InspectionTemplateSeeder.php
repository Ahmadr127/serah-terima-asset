<?php

namespace Database\Seeders;

use App\Models\InspectionItemType;
use App\Models\InspectionTemplate;
use Illuminate\Database\Seeder;

/**
 * Template pemeriksaan awal per jenis barang **IT**.
 *
 * `assets_rs` hanya punya 7 tipe aset besar, sehingga jenis barang di sini
 * (laptop, desktop pc, printer, ...) dipakai `InspectionTemplateResolver` untuk
 * memilih checklist otomatis dari nama/tipe/brand aset.
 *
 * Cakupan sengaja dibatasi pada perangkat IT. Jenis non-IT (AC, kendaraan,
 * peralatan medis) tidak lagi di-seed.
 *
 * Idempoten: `updateOrCreate` per kode, jadi aman dijalankan berulang dan tidak
 * menghapus butir/ jenis barang tambahan buatan admin.
 */
class InspectionTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->definitions() as $sort => $definition) {
            $itemType = InspectionItemType::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'] ?? null,
                    'keywords' => $definition['keywords'],
                    'icon' => $definition['icon'] ?? null,
                    'sort_order' => ($sort + 1) * 10,
                    'is_active' => true,
                ]
            );

            $template = InspectionTemplate::query()->updateOrCreate(
                ['item_type_id' => $itemType->id, 'code' => $definition['code'].'_standar'],
                [
                    'name' => $definition['template_name'] ?? ('Pemeriksaan '.$definition['name']),
                    'description' => $definition['template_description'] ?? null,
                    'is_active' => true,
                ]
            );

            foreach ($definition['items'] as $index => $item) {
                $template->items()->updateOrCreate(
                    ['code' => $item['code']],
                    [
                        'group_label' => $item['group'] ?? 'Umum',
                        'name' => $item['name'],
                        'hint' => $item['hint'] ?? null,
                        'sort_order' => ($index + 1) * 10,
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function definitions(): array
    {
        return [
            [
                'code' => 'laptop',
                'name' => 'Laptop',
                'icon' => 'bi-laptop',
                'description' => 'Komputer portabel (laptop/notebook) beserta kelengkapannya.',
                'keywords' => ['laptop', 'notebook', 'thinkpad', 'macbook', 'chromebook', 'netbook'],
                'items' => [
                    ['code' => 'LAYAR', 'group' => 'Fisik', 'name' => 'Layar / Panel LCD', 'hint' => 'Cek goresan, dead pixel, dan kecerahan'],
                    ['code' => 'ENGSEL', 'group' => 'Fisik', 'name' => 'Engsel / Hinge', 'hint' => 'Cek kelonggaran dan bunyi saat ditutup'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Casing', 'hint' => 'Cek retak, penyok, atau bekas benturan'],
                    ['code' => 'KEYBOARD', 'group' => 'Fungsi', 'name' => 'Keyboard', 'hint' => 'Cek semua tombol berfungsi'],
                    ['code' => 'TOUCHPAD', 'group' => 'Fungsi', 'name' => 'Touchpad / Trackpad', 'hint' => 'Cek gerakan kursor dan klik'],
                    ['code' => 'BATERAI', 'group' => 'Fungsi', 'name' => 'Baterai', 'hint' => 'Cek daya tahan dan apakah masih mengisi'],
                    ['code' => 'CHARGER', 'group' => 'Kelengkapan', 'name' => 'Charger / Adaptor', 'hint' => 'Cek kabel, colokan, dan pengisian daya'],
                    ['code' => 'FAN', 'group' => 'Fungsi', 'name' => 'Fan / Pendingin', 'hint' => 'Cek suara fan dan panas berlebih'],
                    ['code' => 'PORT', 'group' => 'Fungsi', 'name' => 'Port USB / HDMI / Audio', 'hint' => 'Cek semua port bisa dipakai'],
                    ['code' => 'WEBCAM', 'group' => 'Fungsi', 'name' => 'Webcam & Mikrofon', 'hint' => 'Cek gambar dan suara'],
                    ['code' => 'WIFI', 'group' => 'Fungsi', 'name' => 'Koneksi WiFi / LAN', 'hint' => 'Cek bisa terhubung jaringan'],
                    ['code' => 'OS', 'group' => 'Sistem', 'name' => 'Sistem Operasi & Aplikasi', 'hint' => 'Cek bisa booting dan aplikasi utama jalan'],
                ],
            ],
            [
                'code' => 'desktop_pc',
                'name' => 'Desktop PC',
                'icon' => 'bi-pc-display',
                'description' => 'Komputer meja (CPU + monitor) beserta peripheral.',
                'keywords' => ['desktop pc', 'pc', 'komputer desktop', 'cpu', 'pc rakitan', 'personal computer', 'all in one'],
                'items' => [
                    ['code' => 'MONITOR', 'group' => 'Kelengkapan', 'name' => 'Monitor', 'hint' => 'Cek tampilan, goresan, dan tombol'],
                    ['code' => 'KEYBOARD', 'group' => 'Kelengkapan', 'name' => 'Keyboard', 'hint' => 'Cek semua tombol berfungsi'],
                    ['code' => 'MOUSE', 'group' => 'Kelengkapan', 'name' => 'Mouse', 'hint' => 'Cek klik kiri/kanan dan scroll'],
                    ['code' => 'CPU', 'group' => 'Fisik', 'name' => 'CPU / Casing', 'hint' => 'Cek tombol power, lampu indikator, dan body'],
                    ['code' => 'RAM', 'group' => 'Fungsi', 'name' => 'RAM', 'hint' => 'Cek kapasitas terbaca sistem'],
                    ['code' => 'STORAGE', 'group' => 'Fungsi', 'name' => 'HDD / SSD', 'hint' => 'Cek kapasitas dan kesehatan disk'],
                    ['code' => 'PSU', 'group' => 'Fungsi', 'name' => 'Power Supply', 'hint' => 'Cek kestabilan daya dan suara'],
                    ['code' => 'KABEL_POWER', 'group' => 'Kelengkapan', 'name' => 'Kabel Power & Monitor', 'hint' => 'Cek kelengkapan dan kondisi kabel'],
                    ['code' => 'JARINGAN', 'group' => 'Fungsi', 'name' => 'Koneksi Jaringan', 'hint' => 'Cek LAN/WiFi terhubung'],
                    ['code' => 'OS', 'group' => 'Sistem', 'name' => 'Sistem Operasi & Aplikasi', 'hint' => 'Cek bisa booting dan aplikasi utama jalan'],
                ],
            ],
            [
                'code' => 'printer',
                'name' => 'Printer',
                'icon' => 'bi-printer',
                'description' => 'Printer inkjet/laser/dot matrix beserta kelengkapannya.',
                'keywords' => ['printer', 'pencetak', 'laserjet', 'deskjet', 'inkjet', 'dot matrix', 'head printer'],
                'items' => [
                    ['code' => 'HASIL_CETAK', 'group' => 'Fungsi', 'name' => 'Hasil Cetak', 'hint' => 'Cek kualitas cetak (garis/bergaris)'],
                    ['code' => 'HEAD', 'group' => 'Fungsi', 'name' => 'Head / Cartridge / Toner', 'hint' => 'Cek tinta/toner dan kondisi head'],
                    ['code' => 'ROLLER', 'group' => 'Fungsi', 'name' => 'Roller Penarik Kertas', 'hint' => 'Cek kertas tidak selip'],
                    ['code' => 'TRAY', 'group' => 'Fisik', 'name' => 'Tray / Baki Kertas', 'hint' => 'Cek baki dan penahan kertas'],
                    ['code' => 'SCANNER', 'group' => 'Fungsi', 'name' => 'Fungsi Scan / Copy', 'hint' => 'Bila multifungsi'],
                    ['code' => 'KABEL', 'group' => 'Kelengkapan', 'name' => 'Kabel Power & Data', 'hint' => 'Cek kelengkapan kabel'],
                    ['code' => 'KONEKSI', 'group' => 'Fungsi', 'name' => 'Koneksi USB / LAN / WiFi', 'hint' => 'Cek printer terdeteksi komputer'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Casing', 'hint' => 'Cek retak atau penyok'],
                ],
            ],
            [
                'code' => 'monitor',
                'name' => 'Monitor',
                'icon' => 'bi-display',
                'description' => 'Monitor / layar tambahan.',
                'keywords' => ['monitor', 'led monitor', 'lcd monitor', 'layar monitor'],
                'items' => [
                    ['code' => 'PANEL', 'group' => 'Fungsi', 'name' => 'Panel / Layar', 'hint' => 'Cek dead pixel, garis, dan warna'],
                    ['code' => 'TOMBOL', 'group' => 'Fungsi', 'name' => 'Tombol & Menu OSD', 'hint' => 'Cek tombol power dan pengaturan'],
                    ['code' => 'PORT', 'group' => 'Fungsi', 'name' => 'Port VGA / HDMI / DP', 'hint' => 'Cek semua port berfungsi'],
                    ['code' => 'KABEL', 'group' => 'Kelengkapan', 'name' => 'Kabel Power & Data', 'hint' => 'Cek kelengkapan kabel'],
                    ['code' => 'STAND', 'group' => 'Fisik', 'name' => 'Stand / Dudukan', 'hint' => 'Cek kekuatan dan kemiringan'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Bezel', 'hint' => 'Cek retak atau goresan'],
                ],
            ],
            [
                'code' => 'scanner',
                'name' => 'Scanner',
                'icon' => 'bi-file-earmark-break',
                'description' => 'Scanner flatbed maupun ADF.',
                'keywords' => ['scanner', 'mesin scanner', 'adf', 'document scanner'],
                'items' => [
                    ['code' => 'KACA', 'group' => 'Fisik', 'name' => 'Kaca / Platen', 'hint' => 'Cek kaca bersih dan tidak pecah'],
                    ['code' => 'ADF', 'group' => 'Fungsi', 'name' => 'ADF / Feeder', 'hint' => 'Cek penarik kertas otomatis'],
                    ['code' => 'ROLLER', 'group' => 'Fungsi', 'name' => 'Roller', 'hint' => 'Cek kertas tidak selip'],
                    ['code' => 'HASIL_SCAN', 'group' => 'Fungsi', 'name' => 'Hasil Scan', 'hint' => 'Cek kualitas gambar hasil scan'],
                    ['code' => 'KABEL', 'group' => 'Kelengkapan', 'name' => 'Kabel Power & Data', 'hint' => 'Cek kelengkapan kabel'],
                    ['code' => 'DRIVER', 'group' => 'Sistem', 'name' => 'Driver / Koneksi', 'hint' => 'Cek perangkat terdeteksi'],
                ],
            ],
            [
                'code' => 'proyektor',
                'name' => 'Proyektor',
                'icon' => 'bi-projector',
                'description' => 'Proyektor / LCD infocus beserta kelengkapannya.',
                'keywords' => ['proyektor', 'projector', 'infocus', 'lcd projector'],
                'items' => [
                    ['code' => 'LAMPU', 'group' => 'Fungsi', 'name' => 'Lampu / Lampu Proyektor', 'hint' => 'Cek nyala dan kecerahan'],
                    ['code' => 'LENSA', 'group' => 'Fisik', 'name' => 'Lensa', 'hint' => 'Cek goresan dan jamur'],
                    ['code' => 'FOKUS', 'group' => 'Fungsi', 'name' => 'Fokus & Zoom', 'hint' => 'Cek gambar tajam'],
                    ['code' => 'REMOTE', 'group' => 'Kelengkapan', 'name' => 'Remote', 'hint' => 'Cek fungsi tombol'],
                    ['code' => 'KABEL', 'group' => 'Kelengkapan', 'name' => 'Kabel Power & VGA/HDMI', 'hint' => 'Cek kelengkapan kabel'],
                    ['code' => 'KIPAS', 'group' => 'Fungsi', 'name' => 'Kipas / Pendingin', 'hint' => 'Cek suara kipas'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Casing', 'hint' => 'Cek retak atau penyok'],
                ],
            ],
            [
                'code' => 'ups',
                'name' => 'UPS',
                'icon' => 'bi-battery-charging',
                'description' => 'Uninterruptible Power Supply.',
                'keywords' => ['ups', 'uninterruptible', 'power backup', 'stavolt'],
                'items' => [
                    ['code' => 'BATERAI', 'group' => 'Fungsi', 'name' => 'Baterai', 'hint' => 'Cek daya tahan saat listrik mati'],
                    ['code' => 'INDIKATOR', 'group' => 'Fungsi', 'name' => 'Indikator / Display', 'hint' => 'Cek lampu indikator dan beban'],
                    ['code' => 'ALARM', 'group' => 'Fungsi', 'name' => 'Alarm / Buzzer', 'hint' => 'Cek bunyi peringatan'],
                    ['code' => 'STOPKONTAK', 'group' => 'Fungsi', 'name' => 'Stopkontak Output', 'hint' => 'Cek semua lubang berfungsi'],
                    ['code' => 'KABEL', 'group' => 'Kelengkapan', 'name' => 'Kabel Power', 'hint' => 'Cek kondisi kabel'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Casing', 'hint' => 'Cek retak atau penyok'],
                ],
            ],
            [
                'code' => 'jaringan',
                'name' => 'Perangkat Jaringan',
                'icon' => 'bi-router',
                'description' => 'Router, switch, access point, modem.',
                'keywords' => ['router', 'switch', 'access point', 'modem', 'hub', 'mikrotik', 'pabx jaringan'],
                'items' => [
                    ['code' => 'INDIKATOR', 'group' => 'Fungsi', 'name' => 'Indikator LED', 'hint' => 'Cek lampu power/link'],
                    ['code' => 'PORT', 'group' => 'Fungsi', 'name' => 'Port LAN / WAN', 'hint' => 'Cek semua port berfungsi'],
                    ['code' => 'KONEKSI', 'group' => 'Fungsi', 'name' => 'Koneksi Jaringan', 'hint' => 'Cek bisa diakses'],
                    ['code' => 'ADAPTOR', 'group' => 'Kelengkapan', 'name' => 'Adaptor / Kabel Power', 'hint' => 'Cek kelengkapan adaptor'],
                    ['code' => 'ANTENA', 'group' => 'Fisik', 'name' => 'Antena', 'hint' => 'Bila perangkat wireless'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Casing', 'hint' => 'Cek kondisi fisik'],
                ],
            ],
            [
                'code' => 'cctv',
                'name' => 'CCTV',
                'icon' => 'bi-camera-video',
                'description' => 'Kamera CCTV, DVR/NVR beserta kelengkapannya.',
                'keywords' => ['cctv', 'kamera pengawas', 'dvr', 'nvr', 'ip camera'],
                'items' => [
                    ['code' => 'GAMBAR', 'group' => 'Fungsi', 'name' => 'Kualitas Gambar', 'hint' => 'Cek gambar jernih dan tidak buram'],
                    ['code' => 'LENSA', 'group' => 'Fisik', 'name' => 'Lensa Kamera', 'hint' => 'Cek goresan dan kebersihan'],
                    ['code' => 'REKAMAN', 'group' => 'Fungsi', 'name' => 'Perekaman / Penyimpanan', 'hint' => 'Cek rekaman tersimpan'],
                    ['code' => 'KABEL', 'group' => 'Kelengkapan', 'name' => 'Kabel & Adaptor', 'hint' => 'Cek kelengkapan kabel'],
                    ['code' => 'MOUNTING', 'group' => 'Fisik', 'name' => 'Bracket / Mounting', 'hint' => 'Cek kekuatan dudukan'],
                    ['code' => 'JARINGAN', 'group' => 'Fungsi', 'name' => 'Koneksi Jaringan', 'hint' => 'Cek bisa diakses dari viewer'],
                ],
            ],
            [
                'code' => 'tablet',
                'name' => 'Tablet',
                'icon' => 'bi-tablet',
                'description' => 'Tablet / iPad beserta kelengkapannya.',
                'keywords' => ['ipad', 'tablet', 'tab ', 'galaxy tab'],
                'items' => [
                    ['code' => 'LAYAR', 'group' => 'Fisik', 'name' => 'Layar / Touchscreen', 'hint' => 'Cek sentuhan dan goresan'],
                    ['code' => 'BATERAI', 'group' => 'Fungsi', 'name' => 'Baterai', 'hint' => 'Cek daya tahan'],
                    ['code' => 'CHARGER', 'group' => 'Kelengkapan', 'name' => 'Charger / Adaptor', 'hint' => 'Cek pengisian daya'],
                    ['code' => 'KAMERA', 'group' => 'Fungsi', 'name' => 'Kamera Depan / Belakang', 'hint' => 'Cek hasil gambar'],
                    ['code' => 'TOMBOL', 'group' => 'Fungsi', 'name' => 'Tombol Power & Volume', 'hint' => 'Cek fungsi tombol'],
                    ['code' => 'BODY', 'group' => 'Fisik', 'name' => 'Body / Casing', 'hint' => 'Cek retak atau penyok'],
                    ['code' => 'AKSESORIS', 'group' => 'Kelengkapan', 'name' => 'Casing / Keyboard Eksternal', 'hint' => 'Bila ada'],
                ],
            ],
        ];
    }
}
