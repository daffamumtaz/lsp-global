<?php

use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InformationController;
use App\Http\Controllers\Public\SchemeController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

Route::get('/media/profile-video', function (): BinaryFileResponse {
    return response()->file(resource_path('media/video-profile-lfRo5LN6.webm'), [
        'Content-Type' => 'video/webm',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('media.profile-video');

Route::get('/', HomeController::class)->name('public.home');
Route::get('/tentang-kami', [AboutController::class, 'index'])->name('public.about');
Route::get('/tentang-kami/struktur-organisasi', [AboutController::class, 'organization'])->name('public.about.organization');
Route::get('/skema-sertifikasi', [SchemeController::class, 'index'])->name('public.schemes.index');
Route::get('/skema-sertifikasi/{slug}', [SchemeController::class, 'show'])->name('public.schemes.show');
Route::get('/galeri', GalleryController::class)->name('public.gallery');
Route::get('/informasi', [InformationController::class, 'index'])->name('public.information');
Route::get('/informasi/alur-asesmen/{slug}/preview', [InformationController::class, 'preview'])->name('public.processes.preview');
Route::get('/kontak', ContactController::class)->name('public.contact');
Route::post('/kontak/verifikasi', [ContactController::class, 'verify'])->middleware('throttle:30,1')->name('public.contact.verify');
Route::get('/sitemap.xml', SitemapController::class)->name('public.sitemap');
