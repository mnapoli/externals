<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\RefreshThread;
use App\Models\Email;
use App\Services\Email\EmailSynchronizer;
use App\Services\Search\SearchIndex;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeleteEmailCommand extends Command
{
    protected $signature = 'externals:delete-email {number : The number of the email, which must be excluded from the synchronization}';
    protected $description = 'Delete an excluded email from the database and the search index';

    public function handle(SearchIndex $searchIndex, RefreshThread $refreshThread): int
    {
        $number = (int) $this->argument('number');

        if (! in_array($number, EmailSynchronizer::EXCLUDED_MESSAGES, true)) {
            $this->error("Email $number is not in EmailSynchronizer::EXCLUDED_MESSAGES: it could be synchronized again.");

            return self::FAILURE;
        }

        $email = Email::where('number', $number)->first();

        if ($email && $this->hasReplies($email)) {
            $this->error("Email $number has replies: deleting it would break the thread.");

            return self::FAILURE;
        }

        // The search index goes first, even without a row in the database: the command can be run again if a step fails
        $searchIndex->deleteEmail($number);

        if (! $email) {
            $this->warn("Email $number is not in the database, it was only deleted from the search index.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($email, $refreshThread): void {
            // The other tables are cleaned up by their foreign keys
            DB::table('rfc_threads')->where('threadNumber', $email->number)->delete();
            $email->delete();

            if ($email->threadId !== null && ! $email->isThreadRoot()) {
                $refreshThread->handle(emailId: $email->threadId);
            }
        });

        $this->info("Email $number has been deleted.");

        return self::SUCCESS;
    }

    private function hasReplies(Email $email): bool
    {
        return Email::where('id', '!=', $email->id)
            ->where(fn($query) => $query->where('threadId', $email->id)->orWhere('inReplyTo', $email->id))
            ->exists();
    }
}
