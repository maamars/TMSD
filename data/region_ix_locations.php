<?php
/**
 * Philippine Administrative Divisions (Region IX) - NCIP Location Module
 *
 * Correct hierarchy rules:
 * - Provinces contain LGUs (municipalities + component cities).
 * - Cities and municipalities are on the same level (both are LGUs).
 * - Highly Urbanized Cities (HUC) are NOT under any province (independent).
 * - Province → LGU dependent dropdown.
 * - Barangay and Sitio are handled separately (not hard-coded).
 */

return [
    'region' => [
        'code' => 'R09',
        'name' => 'Region IX – Zamboanga Peninsula',
    ],

    // Provinces: each has LGUs (municipalities + component cities)
    'provinces' => [
        [
            'name' => 'Zamboanga del Norte',
            'type' => 'province',
            'capital' => 'Dipolog City',
            'lgus' => [
                ['name' => 'Baliguian', 'type' => 'municipality'],
                ['name' => 'Godod', 'type' => 'municipality'],
                ['name' => 'Gutalac', 'type' => 'municipality'],
                ['name' => 'Jose Dalman', 'type' => 'municipality'],
                ['name' => 'Kalawit', 'type' => 'municipality'],
                ['name' => 'Katipunan', 'type' => 'municipality'],
                ['name' => 'La Libertad', 'type' => 'municipality'],
                ['name' => 'Labason', 'type' => 'municipality'],
                ['name' => 'Leon B. Postigo', 'type' => 'municipality'],
                ['name' => 'Liloy', 'type' => 'municipality'],
                ['name' => 'Manukan', 'type' => 'municipality'],
                ['name' => 'Mutia', 'type' => 'municipality'],
                ['name' => 'Piñan', 'type' => 'municipality'],
                ['name' => 'Polanco', 'type' => 'municipality'],
                ['name' => 'President Manuel A. Roxas', 'type' => 'municipality'],
                ['name' => 'Rizal', 'type' => 'municipality'],
                ['name' => 'Salug', 'type' => 'municipality'],
                ['name' => 'Sergio Osmeña Sr.', 'type' => 'municipality'],
                ['name' => 'Siayan', 'type' => 'municipality'],
                ['name' => 'Sibuco', 'type' => 'municipality'],
                ['name' => 'Sibutad', 'type' => 'municipality'],
                ['name' => 'Sindangan', 'type' => 'municipality'],
                ['name' => 'Siocon', 'type' => 'municipality'],
                ['name' => 'Sirawai', 'type' => 'municipality'],
                ['name' => 'Tampilisan', 'type' => 'municipality'],
                ['name' => 'Dapitan City', 'type' => 'component_city'],
                ['name' => 'Dipolog City', 'type' => 'component_city'],
            ],
        ],
        [
            'name' => 'Zamboanga del Sur',
            'type' => 'province',
            'capital' => 'Pagadian City',
            'lgus' => [
                ['name' => 'Aurora', 'type' => 'municipality'],
                ['name' => 'Bayog', 'type' => 'municipality'],
                ['name' => 'Dimataling', 'type' => 'municipality'],
                ['name' => 'Dinas', 'type' => 'municipality'],
                ['name' => 'Dumalinao', 'type' => 'municipality'],
                ['name' => 'Dumingag', 'type' => 'municipality'],
                ['name' => 'Guipos', 'type' => 'municipality'],
                ['name' => 'Josefina', 'type' => 'municipality'],
                ['name' => 'Kumalarang', 'type' => 'municipality'],
                ['name' => 'Labangan', 'type' => 'municipality'],
                ['name' => 'Lakewood', 'type' => 'municipality'],
                ['name' => 'Lapuyan', 'type' => 'municipality'],
                ['name' => 'Mahayag', 'type' => 'municipality'],
                ['name' => 'Margosatubig', 'type' => 'municipality'],
                ['name' => 'Midsalip', 'type' => 'municipality'],
                ['name' => 'Molave', 'type' => 'municipality'],
                ['name' => 'Pitogo', 'type' => 'municipality'],
                ['name' => 'Ramon Magsaysay', 'type' => 'municipality'],
                ['name' => 'San Miguel', 'type' => 'municipality'],
                ['name' => 'San Pablo', 'type' => 'municipality'],
                ['name' => 'Sominot', 'type' => 'municipality'],
                ['name' => 'Tabina', 'type' => 'municipality'],
                ['name' => 'Tambulig', 'type' => 'municipality'],
                ['name' => 'Tigbao', 'type' => 'municipality'],
                ['name' => 'Tukuran', 'type' => 'municipality'],
                ['name' => 'Vincenzo A. Sagun', 'type' => 'municipality'],
                ['name' => 'Pagadian City', 'type' => 'component_city'],
            ],
        ],
        [
            'name' => 'Zamboanga Sibugay',
            'type' => 'province',
            'capital' => 'Ipil',
            'lgus' => [
                ['name' => 'Alicia', 'type' => 'municipality'],
                ['name' => 'Buug', 'type' => 'municipality'],
                ['name' => 'Diplahan', 'type' => 'municipality'],
                ['name' => 'Imelda', 'type' => 'municipality'],
                ['name' => 'Ipil', 'type' => 'municipality'],
                ['name' => 'Kabasalan', 'type' => 'municipality'],
                ['name' => 'Mabuhay', 'type' => 'municipality'],
                ['name' => 'Malangas', 'type' => 'municipality'],
                ['name' => 'Naga', 'type' => 'municipality'],
                ['name' => 'Olutanga', 'type' => 'municipality'],
                ['name' => 'Payao', 'type' => 'municipality'],
                ['name' => 'Roseller Lim', 'type' => 'municipality'],
                ['name' => 'Siay', 'type' => 'municipality'],
                ['name' => 'Talusan', 'type' => 'municipality'],
                ['name' => 'Titay', 'type' => 'municipality'],
                ['name' => 'Tungawan', 'type' => 'municipality'],
            ],
        ],
        // Optional policy-driven inclusion (only if your organization treats it as under Region IX)
        [
            'name' => 'Sulu',
            'type' => 'province',
            'capital' => 'Jolo',
            'lgus' => [
                ['name' => 'Hadji Panglima Tahil', 'type' => 'municipality'],
                ['name' => 'Indanan', 'type' => 'municipality'],
                ['name' => 'Jolo', 'type' => 'municipality'],
                ['name' => 'Kalingalan Caluang', 'type' => 'municipality'],
                ['name' => 'Lugus', 'type' => 'municipality'],
                ['name' => 'Luuk', 'type' => 'municipality'],
                ['name' => 'Maimbung', 'type' => 'municipality'],
                ['name' => 'Old Panamao', 'type' => 'municipality'],
                ['name' => 'Panglima Estino', 'type' => 'municipality'],
                ['name' => 'Pangutaran', 'type' => 'municipality'],
                ['name' => 'Parang', 'type' => 'municipality'],
                ['name' => 'Pata', 'type' => 'municipality'],
                ['name' => 'Patikul', 'type' => 'municipality'],
                ['name' => 'Siasi', 'type' => 'municipality'],
                ['name' => 'Talipao', 'type' => 'municipality'],
                ['name' => 'Tapul', 'type' => 'municipality'],
            ],
        ],
    ],

    // Independent cities (HUC/ICC) not under any province
    'independent_cities' => [
        [
            'name' => 'Zamboanga City',
            'classification' => 'HUC',
            'districts' => ['District I', 'District II'],
        ],
    ],

    'notes' => [
        'hierarchy' => 'Province → LGU where LGU = municipality or component city. Independent cities are not under provinces.',
        // Barangay and Sitio are handled differently because the full lists are large, frequently updated,
        // and often need to be filtered by LGU → Barangay → Sitio which is better served by a dedicated dataset later.
        'barangay' => 'Not hard-coded; keep as free-text input for now or wire to a future dynamic dropdown dataset.',
        'sitio' => 'Free-text only; sitio names are not consistently standardized and depend on barangay/community context.',
    ],
];


