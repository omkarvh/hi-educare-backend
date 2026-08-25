<?php

namespace App\Providers;

use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\Staff; // <-- MAKE SURE THIS LINE IS HERE
use App\Models\Survey\Survey;
use App\Policies\AssessmentOccurrencePolicy;
use App\Policies\AssessmentPolicy;
use App\Policies\StaffPolicy; // <-- MAKE SURE THIS LINE IS HERE
use App\Policies\SurveyPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Staff::class => StaffPolicy::class, // <-- THIS IS THE CRITICAL LINE
        Assessment::class => AssessmentPolicy::class,
        AssessmentOccurrence::class => AssessmentOccurrencePolicy::class,
        Survey::class => SurveyPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        //
    }
}