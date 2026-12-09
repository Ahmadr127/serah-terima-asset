<?php

/*
|--------------------------------------------------------------------------
| Menu Sidebar
|--------------------------------------------------------------------------
|
| Struktur menu sidebar berbasis konfigurasi.
| Setiap grup punya 'title' + 'menus'.
| Setiap item menu adalah LINK TUNGGAL (tanpa dropdown):
|   'label'         : teks menu
|   'icon'          : ikon Bootstrap Icons (tanpa prefix), contoh: 'bi-grid-fill'
|   'route'         : nama route tujuan
|   'route_pattern' : pola routeIs() untuk status aktif
|   'permission'    : permission yang dibutuhkan
|
| Catatan: menu dropdown ('children') sengaja tidak dipakai agar semua
| menu tampil langsung sebagai label.
|
*/

return [
    [
        'title' => 'Menu Utama',
        'menus' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-grid-fill',
                'route' => 'dashboard',
                'route_pattern' => 'dashboard',
                'permission' => 'view_dashboard',
            ],
        ],
    ],
    [
        'title' => 'Aset',
        'menus' => [
            [
                'label' => 'Data Aset',
                'icon' => 'bi-pc-display',
                'route' => 'assets.index',
                'route_pattern' => 'assets.*',
                'permission' => 'view_assets',
            ],
            [
                'label' => 'Serah Terima Aset',
                'icon' => 'bi-arrow-left-right',
                'route' => 'asset-handovers.index',
                'route_pattern' => 'asset-handovers.*',
                'permission' => 'manage_handovers',
            ],
        ],
    ],
    [
        'title' => 'Data Master',
        'menus' => [
            [
                'label' => 'Pengguna',
                'icon' => 'bi-people-fill',
                'route' => 'directory-users.index',
                'route_pattern' => 'directory-users.*',
                'permission' => 'view_directory',
            ],
            [
                'label' => 'Unit',
                'icon' => 'bi-buildings-fill',
                'route' => 'units.index',
                'route_pattern' => 'units.*',
                'permission' => 'view_directory',
            ],
        ],
    ],
    [
        'title' => 'Pengaturan',
        'menus' => [
            [
                'label' => 'Akses Pengguna',
                'icon' => 'bi-person-fill-gear',
                'route' => 'users.index',
                'route_pattern' => 'users.*',
                'permission' => 'manage_users',
            ],
            [
                'label' => 'Roles',
                'icon' => 'bi-person-fill-check',
                'route' => 'roles.index',
                'route_pattern' => 'roles.*',
                'permission' => 'manage_roles',
            ],
            [
                'label' => 'Template Pemeriksaan',
                'icon' => 'bi-list-check',
                'route' => 'inspection-templates.index',
                'route_pattern' => 'inspection-*',
                'permission' => 'manage_inspection_templates',
            ],
        ],
    ],
    [
        'title' => 'Laporan',
        'menus' => [
            [
                'label' => 'Audit Log',
                'icon' => 'bi-clock-history',
                'route' => 'activity-logs.index',
                'route_pattern' => 'activity-logs.*',
                'permission' => 'view_activity_logs',
            ],
        ],
    ],
];
