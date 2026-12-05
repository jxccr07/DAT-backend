<?php

use App\Models\User;
use App\Support\EnglishCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('translates every kind of catalog text and leaves anything else alone', function () {
    expect(EnglishCatalog::translate('شبكات الحاسوب وبروتوكولات الاتصال'))->toBe('Computer Networks and Communication Protocols')
        ->and(EnglishCatalog::translate('مشروع تطبيقي في الحوسبة الموزعة'))->toBe('Applied Project in Distributed Computing')
        ->and(EnglishCatalog::translate('ورشة تخصصية في القانون'))->toBe('Specialized Workshop in Law')
        ->and(EnglishCatalog::translate('الفصل الدراسي الثاني 2026/2027'))->toBe('Second Semester 2026/2027')
        ->and(EnglishCatalog::translate('كلية الحوسبة والمعلوماتية'))->toBe('College of Computing and Informatics')
        ->and(EnglishCatalog::translate('عمر حسن إبراهيم الدوسري'))->toBe('Omar Hassan Ibrahim Al-Dosari')
        ->and(EnglishCatalog::translate('د. نورة الشهري'))->toBe('Dr. Noura Al-Shehri')
        // Not catalog text: free Arabic, an unknown name, English.
        ->and(EnglishCatalog::translate('محمد سيحضر غدًا'))->toBeNull()
        ->and(EnglishCatalog::translate('زيد'))->toBeNull()
        ->and(EnglishCatalog::translate('Course 1'))->toBeNull();
});

it('answers English requests with English names, Arabic ones unchanged, and never rewrites a message body', function () {
    ['student' => $student, 'plan' => $plan] = academicWorld();
    $plan->update(['major' => 'علوم الحاسوب', 'college' => 'كلية الحوسبة والمعلوماتية']);
    $advisor = User::factory()->create(['role' => User::ROLE_ADVISOR, 'full_name' => 'د. محمد القحطاني']);
    $student->forceFill(['full_name' => 'عمر حسن إبراهيم الدوسري', 'advisor_id' => $advisor->id])->save();

    Sanctum::actingAs($student);
    // The body is a person's name on purpose: it still must not change.
    $this->postJson('/api/v1/me/messages', ['body' => 'محمد'])->assertCreated();

    $this->getJson('/api/v1/me', ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonPath('data.full_name', 'Omar Hassan Ibrahim Al-Dosari')
        ->assertJsonPath('data.academic_plan.major', 'Computer Science');
    $this->getJson('/api/v1/me/messages', ['Accept-Language' => 'en'])->assertOk()
        ->assertJsonPath('data.advisor.full_name', 'Dr. Mohammed Al-Qahtani')
        ->assertJsonPath('data.messages.0.body', 'محمد');

    $this->getJson('/api/v1/me', ['Accept-Language' => 'ar'])
        ->assertJsonPath('data.full_name', 'عمر حسن إبراهيم الدوسري')
        ->assertJsonPath('data.academic_plan.major', 'علوم الحاسوب');
});

it('lets an advisor find a student by the English spelling of their name', function () {
    ['student' => $student] = academicWorld();
    $advisor = User::factory()->create(['role' => User::ROLE_ADVISOR]);
    $student->forceFill(['full_name' => 'عمر حسن إبراهيم الدوسري', 'advisor_id' => $advisor->id])->save();

    Sanctum::actingAs($advisor);
    foreach (['Omar', 'omar dosari', 'Al-Dos', 'Ibrahim'] as $q) {
        $this->getJson('/api/v1/me/advisor/students?filter=all&q='.urlencode($q), ['Accept-Language' => 'en'])
            ->assertOk()->assertJsonPath('data.0.full_name', 'Omar Hassan Ibrahim Al-Dosari');
    }
    $this->getJson('/api/v1/me/advisor/students?filter=all&q=Omar+Qahtani')->assertOk()->assertJsonCount(0, 'data');
});
