<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Which accounts the public demo may hand out.
 *
 * In production one advisor is pinned (DEMO_ADVISOR_EMAIL); only that advisor and
 * their students keep a usable password (see demo:secure-accounts), so the demo
 * buttons must never point anywhere else. Without a pinned advisor (development),
 * fall back to the advisor with the most open alerts.
 */
class DemoAccounts
{
    public static function advisorId(): ?int
    {
        $email = config('academic.demo.advisor_email');
        if ($email) {
            $id = User::query()->where('email', $email)->where('role', User::ROLE_ADVISOR)->value('id');

            return $id ? (int) $id : null;
        }

        $id = DB::table('advisor_alerts')->whereNull('seen_at')
            ->groupBy('advisor_id')->orderByRaw('COUNT(*) DESC')->value('advisor_id');

        return $id ? (int) $id : null;
    }

    public static function isPinned(): bool
    {
        return (bool) config('academic.demo.advisor_email');
    }

    /**
     * A pinned demo student ('struggling' or 'on_track'): only one of the demo advisor's own
     * students, so a drop's alert reaches the account the advisor button signs in to.
     */
    public static function studentId(string $persona): ?int
    {
        $email = config($persona === 'on_track' ? 'academic.demo.on_track_email' : 'academic.demo.student_email');
        $advisorId = self::advisorId();
        if (! $email || ! $advisorId) {
            return null;
        }
        $id = User::query()->where('email', $email)->where('role', User::ROLE_STUDENT)->where('advisor_id', $advisorId)->value('id');

        return $id ? (int) $id : null;
    }

    /** @return list<int> The demo students that exist (empty when none are pinned). */
    public static function studentIds(): array
    {
        return array_values(array_filter([self::studentId('struggling'), self::studentId('on_track')]));
    }

    /** @return list<int> Every account the public demo may sign in to: the advisor and the two students. */
    public static function poolIds(): array
    {
        return array_values(array_filter([self::advisorId(), ...self::studentIds()]));
    }

    private const SECURED_FILE = 'demo-secured';

    /**
     * Whether the demo buttons may hand out sign-in details. In production only after
     * demo:secure-accounts has locked every other account: until then every generated account
     * shares the known password, and one demo login would show how to open any of them.
     */
    public static function available(): bool
    {
        if (! config('academic.demo.enabled')) {
            return false;
        }

        return ! app()->isProduction() || (self::isPinned() && Storage::disk('local')->exists(self::SECURED_FILE));
    }

    public static function markSecured(): void
    {
        Storage::disk('local')->put(self::SECURED_FILE, now()->toDateTimeString());
    }

    private const BASELINE_FILE = 'demo-baseline';

    /**
     * The moment the demo was prepared. Anything the demo pool created after it came from a
     * visitor (and is tidied away); anything before it is the prepared scenario (kept).
     * Kept in a file, not the cache, so clearing the cache can't turn visitor content into scenario.
     */
    public static function baseline(): Carbon
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::BASELINE_FILE)) {
            self::markBaseline();
        }

        return Carbon::parse(trim((string) $disk->get(self::BASELINE_FILE)));
    }

    public static function markBaseline(): void
    {
        Storage::disk('local')->put(self::BASELINE_FILE, now()->toDateTimeString());
    }
}
