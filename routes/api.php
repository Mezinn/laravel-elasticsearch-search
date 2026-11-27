<?php

declare(strict_types=1);

use App\Search\Infrastructure\Http\AutocompleteController;
use App\Search\Infrastructure\Http\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/search', SearchController::class)->name('api.search');
Route::get('/autocomplete', AutocompleteController::class)->name('api.autocomplete');
