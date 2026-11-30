<?php

declare(strict_types=1);

namespace App\Services\Profile;

use Carbon\CarbonImmutable;

/**
 * A thread on a profile page: the person wrote in it.
 */
final readonly class ProfileThread
{
    public function __construct(
        /** Number of the root email */
        public int $number,
        public string $subject,
        /** The person sent the root email */
        public bool $started,
        /** Messages the person sent in the thread */
        public int $messageCount,
        /** Messages in the whole thread */
        public int $totalCount,
        /** The last message the person sent in the thread */
        public int $lastNumber,
        public CarbonImmutable $lastDate,
        public string $excerpt,
    ) {}
}
