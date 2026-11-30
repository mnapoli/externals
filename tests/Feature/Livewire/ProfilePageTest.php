<?php

declare(strict_types=1);

use App\Actions\GetOrCreateUser;
use App\Models\Email;
use App\Models\Rfc;
use App\Models\RfcPoll;
use App\Models\User;
use App\Support\GithubProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function joe(array $emails = ['joe@example.com', 'joe@php.net']): User
{
    return app(GetOrCreateUser::class)->handle('42', 'joe', $emails[0], $emails, new GithubProfile(name: 'Joe Doe', bio: 'Writes RFCs'));
}

test('the profile shows the GitHub profile and the threads the person wrote in', function (): void {
    joe();
    Email::factory()->create(['number' => 1, 'subject' => 'Started by Joe', 'fromEmail' => 'joe@example.com', 'content' => '<p>My proposal</p>']);
    $other = Email::factory()->create(['number' => 2, 'subject' => 'Started by someone else', 'fromEmail' => 'jane@example.com']);
    Email::factory()->replyTo($other)->create(['number' => 3, 'fromEmail' => 'joe@php.net', 'content' => "<blockquote>\n<p>Jane's question</p>\n</blockquote>\n<p>Joe's answer</p>"]);
    Email::factory()->create(['number' => 4, 'subject' => 'Not Joe', 'fromEmail' => 'xjoe@example.com']);

    $html = $this->get('/user/joe')->assertOk()->getContent();

    expect($html)->toContain('Joe Doe')
        ->toContain('Writes RFCs')
        ->toContain('Started by Joe')
        ->toContain('Started by someone else')
        ->toContain('/message/2#3')
        ->toContain('Joe&#039;s answer')
        ->not->toContain('Jane&#039;s question')
        ->not->toContain('Not Joe')
        // The addresses stay private
        ->not->toContain('joe@example.com');
});

test('the profile can show only the threads the person started', function (): void {
    joe();
    Email::factory()->create(['subject' => 'Started by Joe', 'fromEmail' => 'joe@example.com']);
    $other = Email::factory()->create(['subject' => 'Started by someone else', 'fromEmail' => 'jane@example.com']);
    Email::factory()->replyTo($other)->create(['fromEmail' => 'joe@example.com']);

    Livewire::test('pages.profile', ['login' => 'joe'])
        ->set('filter', 'started')
        ->assertSee('Started by Joe')
        ->assertDontSee('Started by someone else');
});

test('more threads are loaded on demand', function (): void {
    joe();
    foreach (range(1, 21) as $i) {
        Email::factory()->create(['subject' => "Thread $i", 'fromEmail' => 'joe@example.com', 'date' => now()->subDays($i)]);
    }

    Livewire::test('pages.profile', ['login' => 'joe'])
        ->assertSee('Thread 20')
        ->assertDontSee('Thread 21')
        ->assertSee('More threads')
        ->call('loadMore')
        ->assertSee('Thread 21')
        ->assertDontSee('More threads');
});

test('the profile lists the RFCs of the person, matched on an exact address', function (): void {
    joe();
    Email::factory()->create(['fromEmail' => 'joe@example.com']);
    Rfc::factory()->create(['title' => 'Joe RFC', 'authors' => 'Joe Doe (joe@php.net), Jane Roe']);
    Rfc::factory()->create(['title' => 'Other RFC', 'authors' => 'Joe Doe (xjoe@php.net)']);
    Rfc::factory()->create(['title' => 'Same name RFC', 'authors' => 'Joe Doe']);

    $this->get('/user/joe')
        ->assertSee('Joe RFC')
        ->assertSee('with Jane Roe')
        ->assertDontSee('Other RFC')
        ->assertDontSee('Same name RFC');
});

test('the profile lists the official votes of the php.net account of the person', function (): void {
    joe();
    Email::factory()->create(['fromEmail' => 'joe@example.com']);
    $voted = Rfc::factory()->create(['title' => 'Voted RFC']);
    $notVoted = Rfc::factory()->create(['title' => 'Not voted RFC']);
    foreach ([[$voted, 'joe'], [$notVoted, 'joey']] as [$rfc, $voter]) {
        RfcPoll::create([
            'rfcId' => $rfc->id, 'position' => 0, 'question' => 'Accept?', 'isClosed' => true, 'closesAt' => null,
            'choices' => [['label' => 'Yes', 'count' => 1]],
            'voters' => [['name' => $voter, 'choices' => ['Yes'], 'votedAt' => '2026-01-01 10:00']],
        ]);
    }

    $this->get('/user/joe')
        ->assertSee('php.net/joe')
        ->assertSee('Voted RFC')
        ->assertDontSee('Not voted RFC');
});

test('there is no profile for people who turned it off or never posted', function (): void {
    joe();
    $this->get('/user/joe')->assertNotFound();

    Email::factory()->create(['fromEmail' => 'joe@example.com']);
    $this->get('/user/joe')->assertOk();

    User::where('name', 'joe')->update(['profileHidden' => true]);
    $this->get('/user/joe')->assertNotFound();
    $this->get('/user/nobody')->assertNotFound();
});

test('names in a thread link to the profile of their sender', function (): void {
    joe();
    $root = Email::factory()->create(['number' => 1, 'fromName' => 'Jane', 'fromEmail' => 'jane@example.com']);
    Email::factory()->replyTo($root)->create(['number' => 2, 'fromName' => 'Joe', 'fromEmail' => 'Joe@Example.com']);

    $this->get('/message/1')->assertSee('href="' . url('/user/joe') . '"', false);

    User::where('name', 'joe')->update(['profileHidden' => true]);
    $this->get('/message/1')->assertDontSee(url('/user/joe'));
});

test('people see their own page before it is visible, with what to do', function (): void {
    $joe = joe();

    $this->actingAs($joe)->get('/user/joe')
        ->assertOk()
        ->assertSee('Your profile is not visible yet')
        ->assertSee('joe@php.net')
        ->assertSee(route('settings.github'), false);

    $this->actingAs(User::factory()->create())->get('/user/joe')->assertNotFound();
});

test('people see their own page when they turned it off', function (): void {
    $joe = joe();
    $joe->update(['profileHidden' => true]);
    Email::factory()->create(['subject' => 'Started by Joe', 'fromEmail' => 'joe@example.com']);

    $this->actingAs($joe)->get('/user/joe')
        ->assertOk()
        ->assertSee('Your profile is turned off')
        ->assertSee('Started by Joe');
    auth()->logout();
    $this->get('/user/joe')->assertNotFound();
});

test('the account menu links to the profile, the settings and logs out', function (): void {
    $joe = joe();

    $this->actingAs($joe)->get('/rfc')
        ->assertSee('href="' . url('/user/joe') . '"', false)
        ->assertSee('href="' . route('settings') . '"', false)
        ->assertSee('action="' . route('logout') . '"', false);
});
