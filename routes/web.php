<?php

use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\AmendmentController;
use App\Http\Controllers\CommitteeOpinionController;
use App\Http\Controllers\CommitteeRequestController;
use App\Http\Controllers\InitiativeController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('areas/{area}/issues/create', [IssueController::class, 'create'])->name('issues.create');
    Route::post('areas/{area}/issues', [IssueController::class, 'store'])->name('issues.store');
    Route::get('issues/{issue}', [IssueController::class, 'show'])->name('issues.show');

    Route::post('issues/{issue}/initiatives', [InitiativeController::class, 'store'])->name('initiatives.store');
    Route::post('issues/{issue}/initiatives/{initiative}/support', [InitiativeController::class, 'support'])->name('initiatives.support');
    Route::delete('issues/{issue}/initiatives/{initiative}/support', [InitiativeController::class, 'unsupport'])->name('initiatives.unsupport');

    Route::post('issues/{issue}/vote', [VoteController::class, 'store'])->name('votes.store');

    Route::post('initiatives/{initiative}/amendments', [AmendmentController::class, 'store'])->name('amendments.store');
    Route::post('amendments/{amendment}/decide', [AmendmentController::class, 'decide'])->name('amendments.decide');
    Route::post('amendments/{amendment}/support', [AmendmentController::class, 'support'])->name('amendments.support');

    Route::post('issues/{issue}/committee-request', [CommitteeRequestController::class, 'store'])->name('committee-requests.store');
    Route::post('panels/{panel}/opinion', [CommitteeOpinionController::class, 'store'])->name('committee-opinions.store');

    Route::post('issues/{issue}/tags', [TagController::class, 'store'])->name('tags.store');
    Route::delete('issues/{issue}/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

    Route::get('search', [SearchController::class, 'index'])->name('search.index');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('units', UnitController::class)->except(['destroy']);
    Route::delete('units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');

    Route::get('units/{unit}/areas/create', [AreaController::class, 'create'])->name('areas.create');
    Route::post('units/{unit}/areas', [AreaController::class, 'store'])->name('areas.store');
    Route::get('areas/{area}', [AreaController::class, 'show'])->name('areas.show');
    Route::get('areas/{area}/edit', [AreaController::class, 'edit'])->name('areas.edit');
    Route::put('areas/{area}', [AreaController::class, 'update'])->name('areas.update');
    Route::delete('areas/{area}', [AreaController::class, 'destroy'])->name('areas.destroy');
    Route::post('areas/{area}/members', [AreaController::class, 'addMember'])->name('areas.members.add');
    Route::delete('areas/{area}/members/{member}', [AreaController::class, 'removeMember'])->name('areas.members.remove');
});

require __DIR__.'/auth.php';
