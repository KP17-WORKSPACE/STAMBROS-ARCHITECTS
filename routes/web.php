<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', [Site\SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [Site\SitemapController::class, 'robots']);
Route::post('enquiry', [Site\EnquiryController::class, 'store'])->middleware('throttle:enquiry')->name('enquiry.store');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1');
        Route::get('forgot-password', [Admin\AuthController::class, 'showForgot'])->name('password.request');
        Route::post('forgot-password', [Admin\AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}', [Admin\AuthController::class, 'showReset'])->name('password.reset');
        Route::post('reset-password', [Admin\AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    });

    // Every controller action below also checks its own permission.
    Route::middleware('admin')->name('admin.')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('profile', [Admin\AuthController::class, 'profile'])->name('profile');
        Route::put('profile', [Admin\AuthController::class, 'updateProfile'])->name('profile.update');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('activity', [Admin\DashboardController::class, 'activity'])->name('activity');
        Route::get('notifications', [Admin\DashboardController::class, 'notifications'])->name('notifications');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::get('homepage', [Admin\PageSectionController::class, 'home'])->name('home.edit');
        Route::put('homepage/seo', [Admin\PageSectionController::class, 'homeSeo'])->name('home.seo');
        Route::get('pages/{page}/sections', [Admin\PageSectionController::class, 'index'])->name('sections.index');
        Route::post('pages/{page}/sections', [Admin\PageSectionController::class, 'store'])->name('sections.store');
        Route::post('pages/{page}/publish', [Admin\PageSectionController::class, 'publish'])->name('sections.publish');
        Route::get('sections/{section}', [Admin\PageSectionController::class, 'edit'])->name('sections.edit');
        Route::put('sections/{section}', [Admin\PageSectionController::class, 'update'])->name('sections.update');
        Route::delete('sections/{section}', [Admin\PageSectionController::class, 'destroy'])->name('sections.destroy');
        Route::post('sections/{section}/discard', [Admin\PageSectionController::class, 'discard'])->name('sections.discard');
        Route::post('sections/{section}/toggle', [Admin\PageSectionController::class, 'toggle'])->name('sections.toggle');
        Route::post('sections/{section}/move', [Admin\PageSectionController::class, 'move'])->name('sections.move');
        Route::get('preview/{key}/{id}', [Admin\PreviewController::class, 'show'])->whereNumber('id')->name('preview');

        Route::get('leads/board', [Admin\LeadController::class, 'board'])->name('leads.board');
        Route::get('leads/export', [Admin\LeadController::class, 'export'])->name('leads.export');
        Route::post('leads/bulk', [Admin\LeadController::class, 'bulk'])->name('leads.bulk');
        Route::resource('leads', Admin\LeadController::class);
        Route::post('leads/{lead}/status', [Admin\LeadController::class, 'status'])->name('leads.status');
        Route::post('leads/{lead}/assign', [Admin\LeadController::class, 'assign'])->name('leads.assign');
        Route::post('leads/{lead}/activity', [Admin\LeadController::class, 'activity'])->name('leads.activity');
        Route::post('leads/{lead}/convert', [Admin\LeadController::class, 'convert'])->name('leads.convert');
        Route::post('leads/{lead}/follow-ups', [Admin\FollowUpController::class, 'store'])->name('followups.store');
        Route::get('follow-ups', [Admin\FollowUpController::class, 'index'])->name('followups.index');
        Route::post('follow-ups/{followUp}/complete', [Admin\FollowUpController::class, 'complete'])->name('followups.complete');

        Route::post('documents/{type}/{id}', [Admin\DocumentController::class, 'store'])->whereNumber('id')->name('documents.store');
        Route::get('documents/{document}', [Admin\DocumentController::class, 'show'])->name('documents.show');
        Route::delete('documents/{document}', [Admin\DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::post('media/folders', [Admin\MediaController::class, 'folder'])->name('media.folder');
        Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');

        // Modules described in App\Admin\Resources.
        Route::prefix('m/{resource}')->name('resource.')->group(function () {
            Route::get('/', [Admin\ResourceController::class, 'index'])->name('index');
            Route::get('create', [Admin\ResourceController::class, 'create'])->name('create');
            Route::post('/', [Admin\ResourceController::class, 'store'])->name('store');
            Route::get('{id}', [Admin\ResourceController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::put('{id}', [Admin\ResourceController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete('{id}', [Admin\ResourceController::class, 'destroy'])->whereNumber('id')->name('destroy');
            Route::post('{id}/restore', [Admin\ResourceController::class, 'restore'])->whereNumber('id')->name('restore');
        });
    });
});

Route::middleware('site')->group(function () {
    Route::get('/', [Site\PageController::class, 'home'])->name('home');
    Route::get('services', [Site\ContentController::class, 'services'])->name('services');
    Route::get('services/{slug}', [Site\ContentController::class, 'service'])->name('service');
    Route::get('projects', [Site\ContentController::class, 'projects'])->name('projects');
    Route::get('projects/{slug}', [Site\ContentController::class, 'project'])->name('project');
    Route::get('journal', [Site\ContentController::class, 'journal'])->name('journal');
    Route::get('journal/category/{slug}', [Site\ContentController::class, 'journal'])->name('journal.category');
    Route::get('journal/{slug}', [Site\ContentController::class, 'article'])->name('article');
    // Last: pages made in the admin, and old addresses that only exist as redirects.
    Route::get('{slug}', [Site\PageController::class, 'show'])->where('slug', '.*')->name('page');
});
