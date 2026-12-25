<?php

namespace Frankl1nDev\Drive;

use Frankl1nDev\Drive\Http\Controllers\DriveController;
use Frankl1nDev\Drive\Http\Controllers\ShareController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class Drive
{
    /** Au-delà, l'identifiant ne tient pas dans un entier PHP. */
    private const ID = '[0-9]{1,18}';

    /**
     * Ouvre l'espace de fichiers d'un modèle (utilisateur, équipe, etc.).
     */
    public function for(Model $owner): OwnerDrive
    {
        return new OwnerDrive($owner);
    }

    /**
     * Interface web de l'utilisateur connecté. À placer dans un groupe
     * protégé par les middlewares « web » et « auth ».
     */
    public function routes(): void
    {
        Route::controller(DriveController::class)
            ->where(['folder' => self::ID, 'id' => self::ID, 'share' => self::ID, 'type' => 'folders|files'])
            ->group(function () {
                Route::get('/', 'index')->name('drive.index');
                Route::get('/folders/{folder}', 'index')->name('drive.folder');
                Route::post('/folders', 'createFolder')->name('drive.folders.store');
                Route::post('/files', 'upload')->name('drive.files.store');
                Route::get('/files/{id}/download', 'download')->name('drive.download');

                Route::get('/trash', 'trashed')->name('drive.trash');
                Route::delete('/trash', 'emptyTrash')->name('drive.trash.empty');
                Route::patch('/trash/{type}/{id}', 'restore')->name('drive.trash.restore');
                Route::delete('/trash/{type}/{id}', 'delete')->name('drive.trash.delete');

                Route::delete('/shares/{share}', 'unshare')->name('drive.shares.delete');
                Route::get('/{type}/{id}/edit', 'edit')->name('drive.edit');
                Route::patch('/{type}/{id}/name', 'rename')->name('drive.rename');
                Route::patch('/{type}/{id}/parent', 'move')->name('drive.move');
                Route::post('/{type}/{id}/shares', 'share')->name('drive.share');
                Route::delete('/{type}/{id}', 'trash')->name('drive.trash.store');
            });
    }

    /**
     * Pages publiques des liens de partage. À placer hors du groupe « auth »,
     * avec le middleware « web ».
     */
    public function shareRoutes(): void
    {
        Route::controller(ShareController::class)
            ->where(['token' => '[A-Za-z0-9]{40}', 'folder' => self::ID, 'file' => self::ID])
            ->group(function () {
                Route::get('/{token}', 'show')->name('drive.share.show');
                Route::post('/{token}', 'unlock')->middleware('throttle:10,1')->name('drive.share.unlock');
                Route::get('/{token}/folders/{folder}', 'show')->name('drive.share.folder');
                Route::get('/{token}/files/{file}', 'download')->name('drive.share.download');
            });
    }
}
