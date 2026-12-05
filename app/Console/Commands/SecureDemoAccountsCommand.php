<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\DemoAccounts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Before the site goes public: every generated account shares one known password, so
 * lock them all with a random secret nobody keeps, then give only the three demo accounts
 * (the pinned advisor and the two pinned students) the DEMO_PASSWORD the demo buttons hand out.
 * Also signs everyone out. Safe to run again (e.g. after changing DEMO_PASSWORD).
 */
class SecureDemoAccountsCommand extends Command
{
    protected $signature = 'demo:secure-accounts {--force : Skip the confirmation prompt}';

    protected $description = 'Lock every account except the three demo accounts';

    public function handle(): int
    {
        $password = (string) config('academic.demo.password');
        if (strlen($password) < 16 || strtolower($password) === 'password') {
            $this->error('Set DEMO_PASSWORD in .env to a long random value (16+ characters) first.');

            return self::FAILURE;
        }
        if (! DemoAccounts::isPinned()) {
            $this->error('Set DEMO_ADVISOR_EMAIL in .env to the demo advisor first.');

            return self::FAILURE;
        }
        $advisorId = DemoAccounts::advisorId();
        if (! $advisorId) {
            $this->error('DEMO_ADVISOR_EMAIL does not match any advisor.');

            return self::FAILURE;
        }
        if (count(DemoAccounts::studentIds()) !== 2) {
            $this->error('Set DEMO_STUDENT_EMAIL and DEMO_ON_TRACK_EMAIL to two students advised by the demo advisor.');

            return self::FAILURE;
        }

        $pool = DemoAccounts::poolIds();
        $total = User::query()->count();

        if (! $this->option('force') && ! $this->confirm("Lock {$total} accounts and keep only the ".count($pool).' demo accounts open?')) {
            return self::FAILURE;
        }

        // One hash of a secret that is never stored or shown: no one can sign in to these accounts.
        $locked = Hash::make(Str::random(64));
        $open = Hash::make($password);

        DB::transaction(function () use ($locked, $open, $pool) {
            DB::table('users')->update(['password' => $locked, 'remember_token' => null]);
            DB::table('users')->whereIn('id', $pool)->update(['password' => $open]);
            DB::table('personal_access_tokens')->delete();
        });

        // Full loads, fresh standing, the baseline and the registration snapshot demo:tidy restores.
        if ($this->call('demo:prepare') !== self::SUCCESS) {
            return self::FAILURE;
        }
        // ...and only now may the demo buttons hand out sign-in details in production.
        DemoAccounts::markSecured();

        $poolCount = count($pool);
        $this->info("Locked {$total} accounts; {$poolCount} demo accounts use DEMO_PASSWORD. Everyone was signed out.");

        return self::SUCCESS;
    }
}
