<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DemoAccounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Demo-only: sign-in details of a demo student. In the public demo, one of the two pinned
 * students (DEMO_STUDENT_EMAIL behind the plan, DEMO_ON_TRACK_EMAIL on track), both advised by
 * the demo advisor, so dropping a course shows the full loop: the price of the decision, then the
 * alert in the advisor's view. In development, a fitting student picked from the data.
 * Disabled unless DEMO_MODE=true (and, in production, until demo:secure-accounts has run).
 */
class DemoStudentController extends Controller
{
    /** Risk band for the struggling demo: clearly at risk, yet not so extreme that every comparison saturates. */
    public const TELLING_RISK_MIN = 0.25;

    public const TELLING_RISK_MAX = 0.9;

    /** Below this many near-minimum students, pick from the wider pool so visitors don't all get the same one. */
    public const MIN_VARIETY = 5;

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(DemoAccounts::available(), 404);

        // Only the demo advisor's students: once an advisor is pinned, every other account is locked.
        $advisorId = DemoAccounts::advisorId();
        abort_if(! $advisorId && DemoAccounts::isPinned(), 404);

        // The public demo: always the same two prepared students (one behind the plan, one on track),
        // so every visitor sees the walkthrough as designed. Never a random account: the rest are locked.
        if (DemoAccounts::isPinned()) {
            $id = DemoAccounts::studentId($request->query('persona') === 'on_track' ? 'on_track' : 'struggling');
            abort_unless($id, 404);

            return response()->json(['data' => [
                'email' => User::query()->whereKey($id)->value('email'),
                'password' => (string) config('academic.demo.password'),
            ]]);
        }

        // Development (no pinned accounts): pick from the data.

        // A student who is doing well, so visitors also see the calm side of the portal.
        if ($request->query('persona') === 'on_track') {
            $calm = DB::table('users as u')
                ->join('twin_student_status as s', 's.student_id', '=', 'u.id')
                ->where('u.role', 'student')
                ->when($advisorId, fn ($q) => $q->where('u.advisor_id', $advisorId))
                ->where('s.lane', 'on')->whereIn('s.gpa_band', ['g4', 'g5'])
                ->where('s.failed_pending', 0)
                ->where('s.registered_hours', '>', 0);
            // Prefer a full load, but only when there are enough to vary: a pool of one handed every
            // visitor the same student (the generated data has very few on-track full loads).
            $full = (clone $calm)->where('s.registered_hours', '>=', (int) config('academic.registration.min_hours'));
            $email = ($full->count() >= self::MIN_VARIETY ? $full : $calm)->inRandomOrder()->value('u.email');
            abort_unless($email, 404);

            return response()->json(['data' => ['email' => $email, 'password' => (string) config('academic.demo.password')]]);
        }

        $min = (int) config('academic.registration.min_hours');
        $candidates = DB::table('users as u')
            ->join('twin_student_status as s', 's.student_id', '=', 'u.id')
            ->when($advisorId, fn ($q) => $q->where('u.advisor_id', $advisorId))
            ->where('u.role', 'student')
            ->where('s.registered_hours', '>=', 5)
            ->whereNotExists(fn ($q) => $q->from('advisor_alerts as a')->whereColumn('a.student_id', 'u.id'));

        // The "struggling" demo has to look struggling: behind the plan with a telling risk (not 0% or 100%,
        // where both sides of a drop read the same), and at least one current course with its own numbers,
        // so each course's price differs. Falls back step by step if the data has no such student.
        $minCohort = (int) config('twin.min_cohort');
        $struggling = (clone $candidates)
            ->where('s.lane', '!=', 'on')
            ->whereBetween('s.risk', [self::TELLING_RISK_MIN, self::TELLING_RISK_MAX]);
        $withCourseNumbers = (clone $struggling)->whereExists(fn ($q) => $q->from('student_academic_records as r')
            ->join('twin_course_stats as c', 'c.course_id', '=', 'r.course_id')
            ->whereColumn('r.student_id', 'u.id')->where('r.status', 'current_course')
            ->whereColumn('c.gpa_band', 's.gpa_band')
            ->where('c.n_dropped', '>=', $minCohort)->where('c.n_kept', '>=', $minCohort)
            ->whereNotNull('c.delayed_if_dropped')->whereNotNull('c.delayed_if_kept')
            // at least one course below the ceiling, where dropping reads differently from course to course
            ->where('c.delayed_if_dropped', '<', 0.95));

        // A different student on each click, so visitors rarely share one: random among those whose
        // load sits just above the minimum (a drop then crosses it) when there are enough of them to
        // vary, else random among every student with course numbers. (A pool of one handed every
        // visitor the same student, so every visitor saw the same prices.)
        $nearMin = fn ($q) => (clone $q)->whereBetween('s.registered_hours', [$min, $min + 4])->inRandomOrder()->value('u.email');
        $nearMinPool = (clone $withCourseNumbers)->whereBetween('s.registered_hours', [$min, $min + 4]);
        $student = ($nearMinPool->count() >= self::MIN_VARIETY ? $nearMin($withCourseNumbers) : null)
            ?? (clone $withCourseNumbers)->inRandomOrder()->value('u.email')
            ?? $nearMin($struggling)
            ?? $nearMin($candidates)
            ?? (clone $candidates)->inRandomOrder()->value('u.email');

        abort_unless($student, 404);

        return response()->json(['data' => ['email' => $student, 'password' => (string) config('academic.demo.password')]]);
    }
}
