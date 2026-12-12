<?php

return [

    'nombre' => env('APP_NAME', 'Hermandad del Resucitado'),

    'nombre_oficial' => env('HERMANDAD_NOMBRE_OFICIAL', 'Grupo Parroquial, Hermandad Sacramental de Cristo Salvador Resucitado y Ntra. Sra. del Alba y Rocío'),

    'localidad' => env('HERMANDAD_LOCALIDAD', 'Alcalá la Real'),

    'cif' => env('HERMANDAD_CIF'),

    'sepa' => [
        'sufijo' => env('SEPA_SUFIJO', '000'),
        'acreedor_nombre' => env('SEPA_ACREEDOR_NOMBRE'),
    ],

    'copias' => [
        'automaticas' => (bool) env('COPIAS_AUTOMATICAS', true),
        'dias' => (int) env('COPIAS_CADA_DIAS', 7),
        'conservar' => (int) env('COPIAS_CONSERVAR', 8),
        'contrasena' => env('COPIAS_CONTRASENA'),
    ],

    'ficheros' => [
        'disco' => env('FICHEROS_DISCO', 'local'),
        'limite_gb' => (float) env('FICHEROS_LIMITE_GB', 10),
        'ghostscript' => env('FICHEROS_GHOSTSCRIPT'),
    ],

    'mes_inicio_anio_cofrade' => 9,

    'edad_mayoria' => 18,

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador'),
        'email' => env('ADMIN_EMAIL', 'admin@resucitado.local'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'acceso_local' => [
        'automatico' => (bool) env('ACCESO_LOCAL_AUTOMATICO', false),
        'email' => env('ACCESO_LOCAL_EMAIL'),
        'hosts' => env('ACCESO_LOCAL_HOSTS', 'resucitado.local'),
    ],

    'etiquetas' => [
        'columnas' => 3,
        'filas' => 8,
        'margen_superior_mm' => 9,
        'margen_izquierdo_mm' => 0,
        'ancho_mm' => 70,
        'alto_mm' => 35,
    ],

    'por_pagina' => 25,

];
