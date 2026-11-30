<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public profiles: the page of a person who has an account, with what they posted to the mailing list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The public fields of the GitHub profile, refreshed at each login. Null until the first login since.
            $table->string('githubName')->nullable()->after('email');
            $table->text('githubBio')->nullable()->after('githubName');
            $table->string('githubCompany')->nullable()->after('githubBio');
            $table->string('githubLocation')->nullable()->after('githubCompany');
            $table->string('githubBlog')->nullable()->after('githubLocation');
            // Turned off in the settings: no profile page, and no link to it from the messages
            $table->boolean('profileHidden')->default(false)->after('githubBlog');
        });

        // The messages of a person, for their profile
        Schema::table('emails', function (Blueprint $table) {
            $table->index('fromEmail', 'emails_index_fromEmail');
        });
    }

    public function down(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $table->dropIndex('emails_index_fromEmail');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['githubName', 'githubBio', 'githubCompany', 'githubLocation', 'githubBlog', 'profileHidden']);
        });
    }
};
