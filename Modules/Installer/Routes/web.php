<?php

use Illuminate\Support\Facades\Route;
use Modules\Installer\Http\Controllers\InstallController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

// The site is installed, so the installer is switched off: these addresses had no
// login check and could wipe the database or show its password. The routes and
// their names must stay, because InstallerMiddleware looks the names up on every
// page load - they just answer 404 now.
$blocked = fn () => abort(404);

Route::prefix('install')->group(function () use ($blocked) {
    Route::get('/', $blocked)->name('service.install');
    Route::get('check-environment', $blocked)->name('service.checkEnvironment');
    Route::get('license-verification', $blocked)->name('service.license');
    Route::post('license-verification-post', $blocked)->name('service.license_post');
    Route::get('database-setup-connection', $blocked)->name('service.database');
    Route::post('database-setup-connection', $blocked)->name('service.database_post');
    Route::get('uninstall', $blocked)->name('service.uninstall');
    Route::get('service/verification', $blocked)->name('service.verify');
    Route::get('admin-setup', $blocked)->name('service.user');
    Route::any('admin-setup-post', $blocked)->name('service.user_post');
    Route::get('done', $blocked)->name('service.done');
    Route::get('import-sql', $blocked)->name('service.import_sql');
    Route::post('import-sql', $blocked)->name('service.import_sql_post');
});
Route::get('reinstall', $blocked)->name('service.reinstall');
