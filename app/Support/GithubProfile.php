<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The public fields of a GitHub profile, as shown on the profile page.
 */
final readonly class GithubProfile
{
    public function __construct(
        public ?string $name = null,
        public ?string $bio = null,
        public ?string $company = null,
        public ?string $location = null,
        public ?string $blog = null,
    ) {}

    /**
     * @param  array<array-key, mixed>  $user  The user as returned by the GitHub API
     */
    public static function fromApi(array $user): self
    {
        $field = function (string $key) use ($user): ?string {
            $value = $user[$key] ?? null;
            $value = is_string($value) ? mb_trim($value) : '';

            return $value !== '' ? $value : null;
        };

        return new self(
            name: $field('name'),
            bio: $field('bio'),
            company: $field('company'),
            location: $field('location'),
            blog: $field('blog'),
        );
    }

    /**
     * @return array{githubName: ?string, githubBio: ?string, githubCompany: ?string, githubLocation: ?string, githubBlog: ?string}
     */
    public function toColumns(): array
    {
        return [
            'githubName' => $this->name,
            'githubBio' => $this->bio,
            'githubCompany' => $this->company,
            'githubLocation' => $this->location,
            'githubBlog' => $this->blog,
        ];
    }
}
