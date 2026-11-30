<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Models\Email;
use App\Models\Rfc;
use App\Models\RfcPoll;
use App\Models\User;
use App\Support\Email\EmailHtml;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Public profiles: what a person with an account posted to the mailing list.
 *
 * Their messages are found with the verified addresses of their GitHub account, matched exactly:
 * an address they did not verify on GitHub is not theirs.
 */
class Profiles
{
    /**
     * The person behind a profile URL, if their profile is public and they posted at least once.
     * The login is the GitHub username, compared regardless of case by MySQL.
     */
    public function find(string $login): ?User
    {
        $user = User::where('name', $login)->where('profileHidden', false)->first();
        if ($user === null || ! DB::table('emails')->whereIn('fromEmail', $user->verifiedEmails())->exists()) {
            return null;
        }

        return $user;
    }

    /**
     * Links to the profiles of the senders of a list of addresses, for those whose profile is public.
     *
     * @param  iterable<?string>  $emails
     * @return array<string, string> Profile URLs, keyed by lowercased address
     */
    public function linksOf(iterable $emails): array
    {
        $normalized = [];
        foreach ($emails as $email) {
            if ($email !== null && $email !== '') {
                $normalized[] = mb_strtolower(mb_trim($email));
            }
        }
        if ($normalized === []) {
            return [];
        }

        return DB::table('user_verified_emails')
            ->join('users', 'users.id', '=', 'user_verified_emails.userId')
            ->whereIn('user_verified_emails.email', array_values(array_unique($normalized)))
            ->where('users.profileHidden', false)
            ->pluck('users.name', 'user_verified_emails.email')
            ->map(fn($login) => url('/user/' . $login))
            ->all();
    }

    /**
     * @param  list<string>  $emails
     * @return array{messages: int, threads: int, started: int}
     */
    public function countsOf(array $emails): array
    {
        $row = DB::table('emails')
            ->whereIn('fromEmail', $emails)
            ->selectRaw('count(*) as messages, count(distinct threadId) as threads, coalesce(sum(case when isThreadRoot then 1 else 0 end), 0) as started')
            ->first();

        return [
            'messages' => (int) ($row->messages ?? 0),
            'threads' => (int) ($row->threads ?? 0),
            'started' => (int) ($row->started ?? 0),
        ];
    }

    /**
     * The threads the person wrote in, the ones they wrote in last first.
     *
     * @param  list<string>  $emails
     * @return list<ProfileThread>
     */
    public function threadsOf(array $emails, bool $startedOnly, int $offset, int $limit): array
    {
        $rows = DB::table('emails')
            ->whereIn('fromEmail', $emails)
            ->whereNotNull('threadId')
            ->when($startedOnly, fn(Builder $query) => $query->whereIn('threadId', fn(Builder $roots) => $roots
                ->select('id')->from('emails')->where('isThreadRoot', true)->whereIn('fromEmail', $emails)))
            ->groupBy('threadId')
            ->selectRaw('threadId, count(*) as mine, max(date) as lastDate')
            ->orderByDesc('lastDate')
            ->orderByDesc('threadId')
            ->offset($offset)
            ->limit($limit)
            ->get();
        if ($rows->isEmpty()) {
            return [];
        }

        $threadIds = array_values($rows->pluck('threadId')->all());
        $roots = Email::whereIn('id', $threadIds)->get(['id', 'number', 'subject', 'fromEmail'])->keyBy('id');
        $emailCounts = DB::table('threads')->whereIn('emailId', $threadIds)->pluck('emailCount', 'emailId');
        $lastMessages = $this->lastMessagesIn($threadIds, $emails);
        $ownAddresses = array_map(mb_strtolower(...), $emails);

        $threads = [];
        foreach ($rows as $row) {
            $root = $roots[$row->threadId] ?? null;
            $last = $lastMessages[$row->threadId] ?? null;
            if ($root === null || $last === null) {
                continue;
            }
            $threads[] = new ProfileThread(
                number: (int) $root->number,
                subject: $root->subject,
                started: in_array(mb_strtolower((string) $root->fromEmail), $ownAddresses, true),
                messageCount: (int) $row->mine,
                totalCount: (int) ($emailCounts[$row->threadId] ?? $row->mine),
                lastNumber: (int) $last->number,
                lastDate: CarbonImmutable::instance($last->date),
                excerpt: EmailHtml::excerpt($last->content),
            );
        }

        return $threads;
    }

    /**
     * The RFCs whose header lists one of the addresses, the latest first.
     *
     * @param  list<string>  $emails
     * @return Collection<int, Rfc>
     */
    public function rfcsAuthoredBy(array $emails): Collection
    {
        if ($emails === []) {
            return collect();
        }
        $ownAddresses = array_map(mb_strtolower(...), $emails);

        return Rfc::query()
            ->where(function ($query) use ($emails) {
                foreach ($emails as $email) {
                    $query->orWhere('authors', 'like', '%' . $email . '%');
                }
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            // LIKE would also match "xjoe@example.com" for "joe@example.com"
            ->filter(fn(Rfc $rfc) => array_intersect($rfc->authorEmails(), $ownAddresses) !== [])
            ->values();
    }

    /**
     * The official votes of a php.net account, one per RFC, the latest first.
     *
     * @return Collection<int, OfficialVote>
     */
    public function officialVotesOf(string $phpNetUsername): Collection
    {
        return RfcPoll::with('rfc')
            // Narrows down the polls before their voters are decoded
            ->where('voters', 'like', '%"' . $phpNetUsername . '"%')
            ->orderBy('position')
            ->get()
            ->map(function (RfcPoll $poll) use ($phpNetUsername) {
                $voter = collect($poll->voters)->first(fn(array $voter) => mb_strtolower($voter['name']) === mb_strtolower($phpNetUsername));

                return $voter !== null && $poll->rfc !== null
                    ? new OfficialVote($poll->rfc, $voter['choices'], $voter['votedAt'] ?? null)
                    : null;
            })
            ->filter()
            // The first poll of an RFC is its main question
            ->unique(fn(OfficialVote $vote) => $vote->rfc->id)
            ->sortByDesc(fn(OfficialVote $vote) => $vote->votedAt ?? '')
            ->values();
    }

    /**
     * @param  list<mixed>  $threadIds
     * @param  list<string>  $emails
     * @return array<string, Email> The last message of the person in each thread, keyed by thread
     */
    private function lastMessagesIn(array $threadIds, array $emails): array
    {
        $last = [];
        $candidates = DB::table('emails')
            ->whereIn('threadId', $threadIds)
            ->whereIn('fromEmail', $emails)
            ->orderByDesc('date')
            ->orderByDesc('number')
            ->get(['threadId', 'number']);
        foreach ($candidates as $candidate) {
            $last[$candidate->threadId] ??= (int) $candidate->number;
        }

        // The content is only loaded for the messages that are shown
        $messages = Email::whereIn('number', array_values($last))->get(['number', 'threadId', 'date', 'content'])->keyBy('number');

        return array_filter(array_map(fn(int $number) => $messages[$number] ?? null, $last));
    }
}
