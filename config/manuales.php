<?php

// Manuales y catálogos (portal OMEC: solo los de OMEC). Cada enlace descarga el PDF de tramec.mx/descargas.
// Estructura: sección => [ grupo => [ ['titulo', 'tamano', 'slug'], ... ] ].
return [
    'base_url' => 'https://tramec.mx/descargas/',

    'secciones' => [
        'OMEC' => [
            'Motores OMEC' => [
                ['Catálogo general', '4.1 MB', 'omec-motores-catalogo'],
            ],
        ],
    ],
];
