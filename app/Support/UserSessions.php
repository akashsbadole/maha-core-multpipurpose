<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class UserSessions
{
    /**
     * Delete persisted session rows for a user. File/array session drivers do
     * not use the sessions table; EnsureSessionPasswordMatches (enabled in the
     * web group) logs out sessions whose stored password hash no longer
     * matches after a password change or reset.
     */
    public static function forgetUser(int $userId, ?string $exceptSessionId = null): void
    {
        if (! Schema::hasTable('sessions')) {
            return;
        }

        $query = DB::table('sessions')->where('user_id', $userId);

        if ($exceptSessionId !== null && $exceptSessionId !== '') {
            $query->where('id', '!=', $exceptSessionId);
        }

        $query->delete();
    }
}
