<?php

namespace Tests\Unit;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Services\JobSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(): Company
    {
        return Company::create([
            'name' => 'Test Company',
            'slug' => fake()->unique()->slug(),
            'country' => 'Syria',
        ]);
    }

    private function createJob(
    Company $company,
    array $attributes = []
): JobPosting {
    $status = $attributes['status'] ?? JobStatus::PUBLISHED;
    unset($attributes['status']);

    $job = JobPosting::create(array_merge([
        'company_id' => $company->id,
        'title' => 'Laravel Backend Developer',
        'slug' => fake()->unique()->slug(),
        'description' => 'Develop APIs using Laravel and PHP.',
        'city' => 'Damascus',
        'country' => 'Syria',
        'employment_type' => 'full_time',
        'salary_min' => 1000,
        'salary_max' => 2000,
    ], $attributes));

    $job->status = $status;
    $job->save();

    return $job;
}    public function test_it_returns_only_published_jobs(): void
    {
        $company = $this->createCompany();

        $published = $this->createJob($company);

        $draft = $this->createJob($company, [
            'title' => 'Draft Job',
            'status' => JobStatus::DRAFT,
        ]);

        $results = app(JobSearchService::class)->search([]);

        $this->assertTrue(
            $results->getCollection()->contains('id', $published->id)
        );

        $this->assertFalse(
            $results->getCollection()->contains('id', $draft->id)
        );
    }

    public function test_it_filters_jobs_by_keyword_city_and_employment_type(): void
    {
        $company = $this->createCompany();

        $matchingJob = $this->createJob($company);

        $this->createJob($company, [
            'title' => 'Frontend Developer',
            'slug' => fake()->unique()->slug(),
            'city' => 'Aleppo',
        ]);

        $results = app(JobSearchService::class)->search([
            'keyword' => 'Laravel',
            'city' => 'Damascus',
            'employment_type' => 'full_time',
        ]);

        $this->assertCount(1, $results->items());
        $this->assertSame($matchingJob->id, $results->items()[0]->id);
    }

    public function test_it_filters_jobs_by_minimum_salary(): void
    {
        $company = $this->createCompany();

        $matchingJob = $this->createJob($company, [
            'salary_max' => 2500,
        ]);

        $this->createJob($company, [
            'title' => 'Low Salary Job',
            'slug' => fake()->unique()->slug(),
            'salary_max' => 500,
        ]);

        $results = app(JobSearchService::class)->search([
            'salary_min' => 1000,
        ]);

        $this->assertCount(1, $results->items());
        $this->assertSame($matchingJob->id, $results->items()[0]->id);
    }

    public function test_it_filters_jobs_by_skill_slug(): void
    {
        $company = $this->createCompany();

        $matchingJob = $this->createJob($company);

        $otherJob = $this->createJob($company, [
            'title' => 'PHP Developer',
            'slug' => fake()->unique()->slug(),
        ]);

        $skill = Skill::create([
            'name' => 'Laravel',
            'slug' => 'laravel',
        ]);

        $matchingJob->skills()->attach($skill->id);

        $results = app(JobSearchService::class)->search([
            'skill' => 'laravel',
        ]);

        $this->assertCount(1, $results->items());
        $this->assertSame($matchingJob->id, $results->items()[0]->id);
        $this->assertNotSame($otherJob->id, $results->items()[0]->id);
    }

    public function test_it_uses_requested_pagination_size(): void
    {
        $company = $this->createCompany();

        for ($i = 1; $i <= 3; $i++) {
            $this->createJob($company, [
                'title' => "Job {$i}",
                'slug' => "job-{$i}",
            ]);
        }

        $results = app(JobSearchService::class)->search([
            'per_page' => 2,
        ]);

        $this->assertSame(2, $results->perPage());
        $this->assertSame(3, $results->total());
        $this->assertCount(2, $results->items());
    }
}
