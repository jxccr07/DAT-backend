<?php

use App\Models\StudentAcademicRecord;
use App\Models\User;
use App\Support\DemoAccounts;
use App\Twin\TwinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function demoPool(): array
{
    Storage::fake('local'); // the demo commands write their baseline files here: never the real storage
    $demo = User::factory()->create(['role' => User::ROLE_ADVISOR, 'email' => 'demo.advisor@example.com']);
    $other = User::factory()->create(['role' => User::ROLE_ADVISOR]);
    $mine = User::factory()->create(['advisor_id' => $demo->id]);   // the pinned struggling student
    $calm = User::factory()->create(['advisor_id' => $demo->id]);   // the pinned on-track student
    $unpinned = User::factory()->create(['advisor_id' => $demo->id]); // the demo advisor's, but not a demo account
    $theirs = User::factory()->create(['advisor_id' => $other->id]);

    config(['academic.demo.password' => 'a-long-random-demo-secret', 'academic.demo.advisor_email' => $demo->email,
        'academic.demo.student_email' => $mine->email, 'academic.demo.on_track_email' => $calm->email]);

    return compact('demo', 'other', 'mine', 'calm', 'unpinned', 'theirs');
}

function canSignIn(User $user, string $password): bool
{
    return test()->postJson('/api/v1/me/login', ['email' => $user->email, 'password' => $password])->isOk();
}

it('locks every account except the three demo accounts, and signs everyone out', function () {
    ['demo' => $demo, 'other' => $other, 'mine' => $mine, 'calm' => $calm, 'unpinned' => $unpinned, 'theirs' => $theirs] = demoPool();
    $theirs->createToken('old');

    $this->artisan('demo:secure-accounts --force')->assertSuccessful();

    expect(canSignIn($demo, 'a-long-random-demo-secret'))->toBeTrue()
        ->and(canSignIn($mine, 'a-long-random-demo-secret'))->toBeTrue()
        ->and(canSignIn($calm, 'a-long-random-demo-secret'))->toBeTrue()
        ->and(canSignIn($unpinned, 'a-long-random-demo-secret'))->toBeFalse()
        ->and(canSignIn($unpinned, 'password'))->toBeFalse()
        ->and(canSignIn($other, 'a-long-random-demo-secret'))->toBeFalse()
        ->and(canSignIn($theirs, 'a-long-random-demo-secret'))->toBeFalse()
        ->and(canSignIn($theirs, 'password'))->toBeFalse()
        ->and(DB::table('personal_access_tokens')->where('name', 'old')->count())->toBe(0);
});

it('refuses to run with a weak demo password or without a pinned advisor', function () {
    demoPool();

    config(['academic.demo.password' => 'password']);
    $this->artisan('demo:secure-accounts --force')->assertFailed();

    config(['academic.demo.password' => 'a-long-random-demo-secret', 'academic.demo.advisor_email' => null]);
    $this->artisan('demo:secure-accounts --force')->assertFailed();

    config(['academic.demo.advisor_email' => 'nobody@example.com']);
    $this->artisan('demo:secure-accounts --force')->assertFailed();
});

it('only ever hands out the pinned demo advisor, even when another has more alerts', function () {
    ['demo' => $demo, 'other' => $other, 'theirs' => $theirs] = demoPool();
    config(['academic.demo.enabled' => true]);
    DB::table('advisor_alerts')->insert(['advisor_id' => $other->id, 'student_id' => $theirs->id, 'type' => 'costly_drop', 'created_at' => now(), 'updated_at' => now()]);

    $this->getJson('/api/v1/demo-advisor')->assertOk()->assertJsonPath('data.email', $demo->email);

    // A pinned advisor that no longer exists: hand out nothing rather than a locked account.
    config(['academic.demo.advisor_email' => 'gone@example.com']);
    $this->getJson('/api/v1/demo-advisor')->assertNotFound();
    $this->getJson('/api/v1/demo-student')->assertNotFound();
});

function row(string $table, array $values): int
{
    return DB::table($table)->insertGetId($values + ['updated_at' => now()]);
}

it('tidies visitor content after 10 minutes but keeps the prepared scenario, unread again', function () {
    Storage::fake('local');
    ['demo' => $demo, 'other' => $other, 'mine' => $mine, 'theirs' => $theirs] = demoPool();
    config(['academic.demo.enabled' => true]);

    // The prepared scenario, before the demo went live.
    $scenario = row('advisor_alerts', ['advisor_id' => $demo->id, 'student_id' => $mine->id, 'type' => 'costly_drop', 'created_at' => now()]);
    $this->travel(1)->minutes();
    DemoAccounts::markBaseline();
    $this->travel(1)->minutes();

    // Visitors: an old message, a fresh one, a note, a meeting request, and the scenario alert marked read.
    $old = row('advisor_messages', ['advisor_id' => $demo->id, 'student_id' => $mine->id, 'sender' => 'student', 'body' => 'rude', 'created_at' => now()]);
    row('advisor_notes', ['advisor_id' => $demo->id, 'student_id' => $mine->id, 'body' => 'x', 'created_at' => now()]);
    row('advisor_alerts', ['advisor_id' => $demo->id, 'student_id' => $mine->id, 'type' => 'meeting_request', 'created_at' => now()]);
    DB::table('advisor_alerts')->where('id', $scenario)->update(['seen_at' => now()]);
    // Another advisor's content is never touched.
    $foreign = row('advisor_messages', ['advisor_id' => $other->id, 'student_id' => $theirs->id, 'sender' => 'student', 'body' => 'hi', 'created_at' => now()]);

    $this->travel(11)->minutes();
    $fresh = row('advisor_messages', ['advisor_id' => $demo->id, 'student_id' => $mine->id, 'sender' => 'advisor', 'body' => 'just now', 'created_at' => now()]);

    $this->artisan('demo:tidy')->assertSuccessful();

    expect(DB::table('advisor_messages')->pluck('id')->all())->toEqualCanonicalizing([$fresh, $foreign])
        ->and(DB::table('advisor_notes')->count())->toBe(0)
        ->and(DB::table('advisor_alerts')->pluck('id')->all())->toBe([$scenario])
        ->and(DB::table('advisor_alerts')->where('id', $scenario)->value('seen_at'))->toBeNull();
});

it('does nothing outside the pinned public demo', function () {
    Storage::fake('local');
    ['demo' => $demo, 'mine' => $mine] = demoPool();
    config(['academic.demo.enabled' => false]);
    DemoAccounts::markBaseline();
    $this->travel(1)->minutes();
    row('advisor_messages', ['advisor_id' => $demo->id, 'student_id' => $mine->id, 'sender' => 'student', 'body' => 'keep', 'created_at' => now()]);
    $this->travel(30)->minutes();

    $this->artisan('demo:tidy')->assertSuccessful();

    expect(DB::table('advisor_messages')->count())->toBe(1);
});

/** A demo-pool student (and one outside the pool) registered for two courses this term. */
function demoRegistrations(): array
{
    Storage::fake('local');
    $pool = demoPool();
    config(['academic.demo.enabled' => true]);
    $world = academicWorld();
    $student = $world['student'];
    $student->forceFill(['advisor_id' => $pool['demo']->id])->save();
    config(['academic.demo.student_email' => $student->email, // the pinned struggling student
        'academic.registration.min_hours' => 6]);           // two 3-hour courses already make a full load: demo:prepare adds none
    $pool['theirs']->forceFill(['academic_plan_id' => $world['plan']->id])->save();

    foreach ([$student, $pool['theirs']] as $who) {
        foreach ([0, 1] as $i) {
            StudentAcademicRecord::create(['student_id' => $who->id, 'course_id' => $world['courses'][$i]->id, 'semester_id' => $world['semester']->id, 'status' => 'current_course']);
        }
    }

    return $world + $pool;
}

function registered(User $student): array
{
    return DB::table('student_academic_records')->where('student_id', $student->id)
        ->where('status', 'current_course')->orderBy('course_id')->pluck('course_id')->all();
}

it('puts a demo student\'s registrations back once they have been quiet, and refreshes their twin status', function () {
    ['student' => $student, 'courses' => $c, 'theirs' => $theirs] = demoRegistrations();
    $this->artisan('demo:secure-accounts --force')->assertSuccessful();

    // A visitor drops one course and adds another; someone outside the pool changes theirs too.
    Sanctum::actingAs($student);
    $this->deleteJson("/api/v1/me/registration/courses/{$c[0]->id}")->assertNoContent();
    $this->postJson('/api/v1/me/registration/courses', ['course_id' => $c[2]->id])->assertCreated();
    DB::table('student_academic_records')->where('student_id', $theirs->id)->where('course_id', $c[0]->id)->delete();

    $this->travel(11)->minutes();
    $twin = Mockery::spy(TwinService::class);
    $this->app->instance(TwinService::class, $twin);

    $this->artisan('demo:tidy')->assertSuccessful();

    expect(registered($student))->toBe([$c[0]->id, $c[1]->id])
        ->and(registered($theirs))->toBe([$c[1]->id]);
    $twin->shouldHaveReceived('refreshStatus')->once()->withArgs(fn (User $u) => $u->id === $student->id);
});

it('never undoes a demo student\'s registration change in the middle of their walkthrough', function () {
    ['student' => $student, 'courses' => $c] = demoRegistrations();
    $this->artisan('demo:secure-accounts --force')->assertSuccessful();
    Sanctum::actingAs($student);

    // Only a drop, long after the rows were made: nothing left in the table says when it happened, the touch file does.
    $this->travel(20)->minutes();
    $this->deleteJson("/api/v1/me/registration/courses/{$c[0]->id}")->assertNoContent();

    $this->travel(5)->minutes();
    $this->artisan('demo:tidy')->assertSuccessful();
    expect(registered($student))->toBe([$c[1]->id]);

    $this->travel(6)->minutes();
    $this->artisan('demo:tidy')->assertSuccessful();
    expect(registered($student))->toBe([$c[0]->id, $c[1]->id]);
});

it('takes the registration snapshot on the first tidy when there is none yet', function () {
    ['student' => $student, 'courses' => $c] = demoRegistrations();

    $this->artisan('demo:tidy')->assertSuccessful();
    expect(Storage::disk('local')->exists('demo-registrations.json'))->toBeTrue();

    DB::table('student_academic_records')->where('student_id', $student->id)->where('course_id', $c[1]->id)->delete();
    $this->travel(11)->minutes();
    $this->artisan('demo:tidy')->assertSuccessful();

    expect(registered($student))->toBe([$c[0]->id, $c[1]->id]);
});

it('leaves registrations alone outside the pinned public demo', function () {
    ['student' => $student, 'courses' => $c] = demoRegistrations();
    $this->artisan('demo:secure-accounts --force')->assertSuccessful();
    config(['academic.demo.enabled' => false]);
    Sanctum::actingAs($student);
    $this->deleteJson("/api/v1/me/registration/courses/{$c[0]->id}")->assertNoContent();

    $this->travel(30)->minutes();
    $this->artisan('demo:tidy')->assertSuccessful();

    expect(registered($student))->toBe([$c[1]->id])
        ->and(Storage::disk('local')->exists("demo-registration-touches/{$student->id}"))->toBeFalse();
});

it('in development (nothing pinned) picks a genuinely struggling student whose courses have their own numbers', function () {
    ['demo' => $demo] = demoPool();
    ['courses' => $courses, 'semester' => $semester] = academicWorld();
    config(['academic.demo.enabled' => true, 'twin.min_cohort' => 100,
        'academic.demo.advisor_email' => null, 'academic.demo.student_email' => null, 'academic.demo.on_track_email' => null]);

    $make = function (string $lane, float $risk, bool $courseNumbers) use ($demo, $courses, $semester): User {
        $student = User::factory()->create(['advisor_id' => $demo->id]);
        DB::table('twin_student_status')->insert(['student_id' => $student->id, 'term_no' => 3, 'gpa' => 2.4, 'gpa_band' => 'g2', 'lane' => $lane,
            'gap_hours' => 9, 'failed_pending' => 0, 'registered_hours' => 12, 'risk' => $risk]);
        $course = $courses[$courseNumbers ? 0 : 1];
        DB::table('student_academic_records')->insert(['student_id' => $student->id, 'course_id' => $course->id, 'semester_id' => $semester->id,
            'status' => 'current_course', 'created_at' => now(), 'updated_at' => now()]);

        return $student;
    };
    DB::table('twin_course_stats')->insert(['course_id' => $courses[0]->id, 'gpa_band' => 'g2', 'n_taken' => 900, 'pass_rate' => 0.8,
        'n_dropped' => 300, 'n_kept' => 600, 'delayed_if_dropped' => 0.5, 'delayed_if_kept' => 0.28]);

    $make('on', 0.02, true);      // calm: every comparison under 5%
    $make('behind', 0.99, true);  // extreme: every comparison over 95%
    $telling = $make('slight', 0.6, true);
    $noNumbers = $make('behind', 0.6, false);

    foreach (range(1, 8) as $_) {
        $this->getJson('/api/v1/demo-student')->assertOk()->assertJsonPath('data.email', $telling->email);
    }

    // Without course-specific numbers anywhere, still a struggling student (never the calm or extreme one).
    DB::table('twin_course_stats')->delete();
    foreach (range(1, 8) as $_) {
        expect($this->getJson('/api/v1/demo-student')->json('data.email'))->toBeIn([$telling->email, $noNumbers->email]);
    }
});

it('hands out no demo sign-in in production until every other account is locked', function () {
    ['demo' => $demo] = demoPool();
    config(['academic.demo.enabled' => true]);
    app()->detectEnvironment(fn () => 'production');

    // Forgot demo:secure-accounts: every account still shares the seed password, so no demo at all.
    $this->getJson('/api/v1/demo-advisor')->assertNotFound();
    $this->getJson('/api/v1/demo-student')->assertNotFound();

    $this->artisan('demo:secure-accounts --force')->assertSuccessful();
    $this->getJson('/api/v1/demo-advisor')->assertOk()->assertJsonPath('data.email', $demo->email);
});

it('always hands out the same two pinned students, never another of the advisor\'s', function () {
    ['mine' => $mine, 'calm' => $calm] = demoPool();
    config(['academic.demo.enabled' => true]);

    foreach (range(1, 5) as $_) {
        $this->getJson('/api/v1/demo-student')->assertOk()->assertJsonPath('data.email', $mine->email);
        $this->getJson('/api/v1/demo-student?persona=on_track')->assertOk()->assertJsonPath('data.email', $calm->email);
    }

    // A pinned student who isn't the demo advisor's: hand out nothing rather than break the alert loop.
    $calm->forceFill(['advisor_id' => null])->save();
    $this->getJson('/api/v1/demo-student?persona=on_track')->assertNotFound();
});

it('prepares the demo students with at least the minimum load and snapshots it', function () {
    ['student' => $student, 'courses' => $c] = demoRegistrations();
    config(['academic.registration.min_hours' => 12]);

    $this->artisan('demo:prepare')->assertSuccessful();

    // Two courses of 3 hours were registered; two more from the plan bring it to 12.
    expect(count(registered($student)))->toBe(4)
        ->and(Storage::disk('local')->exists('demo-registrations.json'))->toBeTrue();
});
