<?php

namespace App\Console\Commands;

use App\Models\StudentAcademicRecord;
use App\Models\User;
use App\Services\CourseRegistrationService;
use App\Support\DemoAccounts;
use App\Support\DemoRegistrations;
use App\Twin\TwinService;
use Illuminate\Console\Command;

/**
 * Prepares the three pinned demo accounts: checks they exist and belong together, brings each
 * demo student's current term up to the minimum load (the generated data registers most students
 * below it, which would put a load warning on the "on track" student), refreshes their standing,
 * and records this state as the one demo:tidy puts back. Safe to run again.
 */
class PrepareDemoCommand extends Command
{
    protected $signature = 'demo:prepare';

    protected $description = 'Check the three demo accounts, give the demo students a full load, and snapshot it';

    public function handle(CourseRegistrationService $registration, TwinService $twin): int
    {
        $advisorId = DemoAccounts::advisorId();
        if (! $advisorId) {
            $this->error('Set DEMO_ADVISOR_EMAIL to an existing advisor.');

            return self::FAILURE;
        }
        foreach (['struggling' => 'DEMO_STUDENT_EMAIL', 'on_track' => 'DEMO_ON_TRACK_EMAIL'] as $persona => $env) {
            if (! DemoAccounts::studentId($persona)) {
                $this->error("Set {$env} to a student advised by the demo advisor.");

                return self::FAILURE;
            }
        }
        $semester = $registration->activeSemester();
        if (! $semester) {
            $this->warn('No active semester: loads left as they are.');
        }

        $min = (int) config('academic.registration.min_hours');
        $max = (int) config('academic.registration.max_hours');

        foreach ($semester ? DemoAccounts::studentIds() : [] as $id) {
            $student = User::query()->findOrFail($id);
            $overview = $registration->overview($student);
            $hours = (int) $overview['registered_hours'];

            // Retakes first (what a struggling student should do), then the plan's recommended courses in order.
            $candidates = collect($overview['available'])
                ->sortBy(fn (array $c) => [$c['is_retake'] ? 0 : 1, $c['is_recommended'] ? 0 : 1, $c['level'], $c['code']]);

            foreach ($candidates as $course) {
                if ($hours >= $min) {
                    break;
                }
                if ($hours + $course['hours'] > $max) {
                    continue;
                }
                // Straight to the record (the registration window may be closed while preparing).
                StudentAcademicRecord::query()->updateOrCreate(
                    ['student_id' => $id, 'course_id' => $course['id'], 'semester_id' => $semester->id],
                    ['status' => CourseRegistrationService::STATUS_CURRENT, 'grade' => null],
                );
                $hours += $course['hours'];
            }

            $twin->refreshStatus($student);
            $this->line("{$student->email}: {$hours} hours this term");
        }

        DemoAccounts::markBaseline();
        DemoRegistrations::snapshot($advisorId);
        $this->info('Demo prepared: '.count(DemoAccounts::poolIds()).' accounts.');

        return self::SUCCESS;
    }
}
