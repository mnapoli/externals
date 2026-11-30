<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\GithubController;
use App\Http\Controllers\EmailSourceController;
use App\Http\Controllers\LegacyThreadRedirectController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\RfcListMarkdownController;
use App\Http\Controllers\RfcMarkdownController;
use App\Http\Controllers\RssController;
use App\Http\Controllers\RssRfcController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchMarkdownController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ThreadMarkdownController;
use App\Http\Middleware\ServeMarkdown;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages.home');
Route::livewire('/top', 'pages.top');
Route::livewire('/news', 'pages.news');
Route::livewire('/stats', 'pages.stats');

Route::get('/login', GithubController::class)->name('login');
Route::post('/logout', LogoutController::class)->name('logout');

Route::livewire('/message/{number}', 'pages.thread')->whereNumber('number')->middleware(ServeMarkdown::class . ':' . ThreadMarkdownController::class);
Route::get('/message/{number}.md', ThreadMarkdownController::class)->whereNumber('number')->withoutMiddleware('web');
Route::get('/email/{number}/source', EmailSourceController::class)->whereNumber('number')->middleware('auth');

// RFC slugs are DokuWiki page IDs: they can contain dots and slashes
// The ".md" routes must be declared first, as the slug pattern would match them too
Route::get('/rfc.md', RfcListMarkdownController::class)->withoutMiddleware('web');
Route::get('/rfc/{slug}.md', RfcMarkdownController::class)->where('slug', '[A-Za-z0-9_.\-/]+')->withoutMiddleware('web');
Route::livewire('/rfc', 'pages.rfcs')->middleware(ServeMarkdown::class . ':' . RfcListMarkdownController::class);
Route::livewire('/rfc/{slug}', 'pages.rfc')->where('slug', '[A-Za-z0-9_.\-/]+')->middleware(ServeMarkdown::class . ':' . RfcMarkdownController::class);

// GitHub usernames: letters, digits and hyphens
Route::livewire('/user/{login}', 'pages.profile')->where('login', '[A-Za-z0-9-]+');
Route::livewire('/settings', 'pages.settings')->middleware('auth')->name('settings');
Route::post('/settings/github', [GithubController::class, 'refresh'])->middleware('auth')->name('settings.github');

Route::get('/search', SearchController::class);
Route::get('/search.md', SearchMarkdownController::class)->withoutMiddleware('web');

Route::get('/rss', RssController::class);
Route::get('/rss-rfc', RssRfcController::class);

Route::get('/sitemap.xml', [SitemapController::class, 'index']);
Route::get('/sitemaps/pages.xml', [SitemapController::class, 'pages']);
Route::get('/sitemaps/threads-{page}.xml', [SitemapController::class, 'threads'])->whereNumber('page');

// Backward compatibility with old thread URLs
Route::get('/thread/{id}', LegacyThreadRedirectController::class)->whereNumber('id');

// Catch-all "not found" page
// abort() lets the exception handler render JSON for /api/* and HTML otherwise
Route::fallback(fn() => abort(404));
