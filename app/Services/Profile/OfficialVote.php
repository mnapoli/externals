<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Models\Rfc;

/**
 * How a php-src voter voted on an RFC, on its first poll.
 */
final readonly class OfficialVote
{
    public function __construct(
        public Rfc $rfc,
        /** @var list<string> */
        public array $choices,
        /** e.g. "2026-10-05 16:34" */
        public ?string $votedAt,
    ) {}
}
