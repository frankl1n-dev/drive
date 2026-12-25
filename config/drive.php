<?php

return [

    /*
     * Disque Laravel (config/filesystems.php) où sont stockés les fichiers.
     * Utilisez un disque privé : le package ne contrôle pas l'accès direct
     * aux URL d'un disque public.
     */
    'disk' => env('DRIVE_DISK', 'local'),

    /*
     * Dossier racine du package sur ce disque.
     */
    'prefix' => env('DRIVE_PREFIX', 'drive'),

    /*
     * Taille maximale d'un fichier envoyé depuis l'interface web, en Ko.
     * Les limites PHP upload_max_filesize et post_max_size s'appliquent aussi.
     */
    'max_upload_size' => (int) env('DRIVE_MAX_UPLOAD_SIZE', 10240),

];
