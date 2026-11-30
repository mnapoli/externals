<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $githubId
 * @property string $name
 * @property string|null $email Primary address of the GitHub account, null until the first login since we store it
 * @property string|null $githubName Display name of the GitHub profile, like the other `github*` fields: refreshed at each login
 * @property string|null $githubBio
 * @property string|null $githubCompany
 * @property string|null $githubLocation
 * @property string|null $githubBlog
 * @property bool $profileHidden Turned off in the settings: no profile page, no link to it
 * @property string|null $remember_token
 */
class User extends Model implements Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public $timestamps = false;
    protected $table = 'users';
    protected $guarded = [];
    protected $casts = [
        'profileHidden' => 'boolean',
    ];

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getAuthPasswordName(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return $this->remember_token;
    }

    public function setRememberToken($value): void
    {
        $this->remember_token = $value;
    }

    public function getRememberTokenName(): string
    {
        return 'remember_token';
    }

    public function profileUrl(): string
    {
        return url('/user/' . $this->name);
    }

    /**
     * Every verified address of the GitHub account, lowercased.
     *
     * @return list<string>
     */
    public function verifiedEmails(): array
    {
        return array_values(array_filter(DB::table('user_verified_emails')->where('userId', $this->id)->orderBy('email')->pluck('email')->all(), is_string(...)));
    }

    /**
     * The username on php.net (wiki, official votes), when one of the verified addresses is a php.net one.
     */
    public function phpNetUsername(): ?string
    {
        foreach ($this->verifiedEmails() as $email) {
            if (str_ends_with($email, '@php.net')) {
                return mb_substr($email, 0, -mb_strlen('@php.net'));
            }
        }

        return null;
    }

    /**
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'userId', 'id');
    }

    /**
     * @return HasMany<UserEmailRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(UserEmailRead::class, 'userId', 'id');
    }
}
