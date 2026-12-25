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

];
