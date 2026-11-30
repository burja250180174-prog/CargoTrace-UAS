<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class SecurityHelper
{
    /**
     * Strong baseline password validation rule applied consistently across registration,
     * admin user provisioning/updates, and password resets.
     */
    public static function passwordRule(): Password
    {
        return Password::min(8)
            ->letters()
            ->mixedCase()
            ->numbers();
    }

    /**
     * Sanitize user-supplied free-text search queries to bounded UTF-8 strings.
     */
    public static function sanitizeSearch(mixed $value, int $maxLength = 100): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', trim((string) ($value ?? ''))) ?? '';
        $clean = trim($clean);

        return mb_substr($clean, 0, max(1, $maxLength));
    }

    /**
     * Escape SQL LIKE metacharacters (%, _, \) so user input cannot inject unintended wildcards.
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    /**
     * Format a bounded substring pattern suitable for SQL LIKE matching.
     */
    public static function likePattern(string $value, int $maxLength = 100): ?string
    {
        $sanitized = self::sanitizeSearch($value, $maxLength);
        if ($sanitized === '') {
            return null;
        }

        return '%'.self::escapeLike($sanitized).'%';
    }

    /**
     * Revoke all Sanctum API tokens and database sessions for a user after deactivation,
     * role downgrade/change, or credential reset.
     */
    public static function revokeAllAccess(User $user, ?string $exceptSessionId = null): void
    {
        $user->tokens()->delete();

        $sessionTable = (string) config('session.table', 'sessions');
        if ($sessionTable !== '' && Schema::hasTable($sessionTable)) {
            self::deleteDatabaseSessions($user, $sessionTable, $exceptSessionId);
        }
    }

    /**
     * Revoke all Sanctum API tokens and any OTHER database-backed web sessions for a user,
     * preserving the currently active session ID. Non-database session drivers are safely skipped.
     *
     * @return array{tokens: int, sessions: int}
     */
    public static function revokeTokensAndOtherSessions(User $user, ?string $currentSessionId = null): array
    {
        $revokedTokens = (int) $user->tokens()->delete();
        $revokedSessions = 0;

        if (config('session.driver') === 'database') {
            $sessionTable = (string) config('session.table', 'sessions');
            if ($sessionTable !== '' && Schema::hasTable($sessionTable)) {
                $revokedSessions = self::deleteDatabaseSessions($user, $sessionTable, $currentSessionId);
            }
        }

        return [
            'tokens' => $revokedTokens,
            'sessions' => $revokedSessions,
        ];
    }

    protected static function deleteDatabaseSessions(User $user, string $sessionTable, ?string $exceptSessionId = null): int
    {
        $query = DB::table($sessionTable)->where('user_id', $user->id);

        if ($exceptSessionId !== null && $exceptSessionId !== '') {
            $query->where('id', '!=', $exceptSessionId);
        }

        return (int) $query->delete();
    }
}
