<?php

use App\Models\CandidateResume;
use App\Models\Company;
use App\Models\Education;
use App\Models\Experience;
use App\Models\IndustryType;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobRole;
use App\Models\JobType;
use App\Models\OrganizationType;
use App\Models\Profession;
use App\Models\SalaryType;
use App\Models\TeamSize;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Notification::fake();
    IndustryType::factory()->create();
    OrganizationType::factory()->create();
    TeamSize::factory()->create();
    JobCategory::factory()->create();
    JobRole::factory()->create();
    Experience::factory()->create();
    Education::factory()->create();
    JobType::factory()->create();
    SalaryType::factory()->create();
    Profession::query()->create();
    Company::factory()->create();
});

it('shows a submitted job immediately in the candidate application list', function () {
    $user = User::factory()->create(['role' => 'candidate']);
    $resume = CandidateResume::factory()->create([
        'candidate_id' => $user->candidate->id,
    ]);
    $job = Job::factory()->create([
        'status' => 'active',
        'apply_on' => 'app',
    ]);
    Sanctum::actingAs($user);

    $this->postJson('/api/candidate/jobs/apply', [
        'job_id' => $job->id,
        'resume_id' => $resume->id,
        'cover_letter' => 'I am a strong match for this opportunity.',
    ])->assertOk()->assertJsonPath('data.status', true);

    $this->getJson('/api/candidate/applied-jobs?paginate=50')
        ->assertOk()
        ->assertJsonPath('data.data.0.id', $job->id)
        ->assertJsonPath('data.data.0.slug', $job->slug)
        ->assertJsonPath('data.data.0.title', $job->title);

    $this->assertDatabaseHas('applied_jobs', [
        'candidate_id' => $user->candidate->id,
        'job_id' => $job->id,
        'candidate_resume_id' => $resume->id,
    ]);
});
