<?php

declare(strict_types=1);

use Algolia\AlgoliaSearch\Api\SearchClient;
use App\Actions\RefreshThread;
use App\Models\Email;
use App\Models\Thread;
use App\Models\User;
use App\Models\Vote;
use App\Services\Email\EmailSynchronizer;
use App\Services\Search\AlgoliaSearchIndex;
use App\Services\Search\SearchIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->number = EmailSynchronizer::EXCLUDED_MESSAGES[0];
    $this->searchClient = Mockery::mock(SearchClient::class);
    $this->app->instance(SearchIndex::class, new AlgoliaSearchIndex($this->searchClient, 'test_'));
});

test('an excluded email is deleted with everything attached to it', function (): void {
    Email::factory()->create(['number' => $this->number]);
    $other = Email::factory()->create(['number' => 5]);
    Vote::factory()->create(['userId' => User::factory()->create()->id, 'emailNumber' => $this->number, 'value' => 1]);
    app(RefreshThread::class)->handle($this->number);
    app(RefreshThread::class)->handle(5);
    DB::table('rfc_threads')->insert([
        ['rfcSlug' => 'test', 'threadNumber' => $this->number, 'source' => 'wiki'],
        ['rfcSlug' => 'test', 'threadNumber' => 5, 'source' => 'wiki'],
    ]);
    $this->searchClient->shouldReceive('deleteObject')->once()->with('test_emails', (string) $this->number);

    $this->artisan('externals:delete-email', ['number' => $this->number])->assertSuccessful();

    expect(Email::pluck('id')->all())->toBe([$other->id])
        ->and(Thread::pluck('emailNumber')->all())->toBe([5])
        ->and(Vote::count())->toBe(0)
        ->and(DB::table('rfc_threads')->pluck('threadNumber')->all())->toBe([5]);
});

test('the thread of a deleted reply is refreshed', function (): void {
    $root = Email::factory()->create(['number' => 5]);
    Email::factory()->replyTo($root)->create(['number' => $this->number]);
    app(RefreshThread::class)->handle(5);
    $this->searchClient->shouldReceive('deleteObject')->once();

    $this->artisan('externals:delete-email', ['number' => $this->number])->assertSuccessful();

    expect(Thread::sole()->emailCount)->toBe(1);
});

test('an email missing from the database is still deleted from the search index', function (): void {
    $this->searchClient->shouldReceive('deleteObject')->once()->with('test_emails', (string) $this->number);

    $this->artisan('externals:delete-email', ['number' => $this->number])->assertSuccessful();
});

test('an email that is not excluded is kept', function (): void {
    Email::factory()->create(['number' => 5]);
    $this->searchClient->shouldNotReceive('deleteObject');

    $this->artisan('externals:delete-email', ['number' => 5])->assertFailed();

    expect(Email::count())->toBe(1);
});

test('an email with replies is kept', function (): void {
    $root = Email::factory()->create(['number' => $this->number]);
    Email::factory()->replyTo($root)->create(['number' => 5]);
    $this->searchClient->shouldNotReceive('deleteObject');

    $this->artisan('externals:delete-email', ['number' => $this->number])->assertFailed();

    expect(Email::count())->toBe(2);
});
