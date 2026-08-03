<?php

use Illuminate\Support\Facades\Route;
use Packages\Posts\Http\Controllers\Admin\ContentController;
use Packages\Posts\Http\Controllers\NoticeController;
use Packages\Posts\Livewire\Pages\ModerationQueue;
use Packages\Posts\Livewire\Pages\PostForm;
use Packages\Posts\Livewire\Pages\PostIndex;
use Packages\Posts\Livewire\Pages\PostShow;

Route::get('notices', [NoticeController::class, 'index'])->name('notices');

Route::middleware(['auth'])->prefix('community')->name('community.')->group(function (): void {
    Route::get('/', PostIndex::class)->name('posts.index');
    Route::get('/create/{type?}', PostForm::class)->name('posts.create');
    Route::get('/{post}/edit', PostForm::class)->name('posts.edit');
    Route::get('/moderation', ModerationQueue::class)->name('moderation');
    Route::get('/{post}', PostShow::class)->name('posts.show');
});

Route::middleware(['auth', 'role:super-admin|hoa-admin|managing-agent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('posts', [ContentController::class, 'index'])->defaults('section', 'posts')->name('posts.index');
        Route::get('posts/create', [ContentController::class, 'create'])->defaults('section', 'posts')->name('posts.create');
        Route::post('posts', [ContentController::class, 'store'])->defaults('section', 'posts')->name('posts.store');
        Route::get('posts/{post}/edit', [ContentController::class, 'edit'])->defaults('section', 'posts')->name('posts.edit');
        Route::put('posts/{post}', [ContentController::class, 'update'])->defaults('section', 'posts')->name('posts.update');
        Route::delete('posts/{post}', [ContentController::class, 'destroy'])->defaults('section', 'posts')->name('posts.destroy');

        Route::get('communications', [ContentController::class, 'index'])->defaults('section', 'communications')->name('communications.index');
        Route::get('communications/create', [ContentController::class, 'create'])->defaults('section', 'communications')->name('communications.create');
        Route::post('communications', [ContentController::class, 'store'])->defaults('section', 'communications')->name('communications.store');
        Route::get('communications/{post}/edit', [ContentController::class, 'edit'])->defaults('section', 'communications')->name('communications.edit');
        Route::put('communications/{post}', [ContentController::class, 'update'])->defaults('section', 'communications')->name('communications.update');
        Route::delete('communications/{post}', [ContentController::class, 'destroy'])->defaults('section', 'communications')->name('communications.destroy');
    });
