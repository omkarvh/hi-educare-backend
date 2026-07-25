<?php

namespace App\Providers;

use App\Models\Student;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth; // Import Auth facade

class ParentPortalServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // We use a View Composer to share data with a specific set of views.
        // The '*' wildcard means this will apply to all views inside the 'resources/views/parent/' directory.
        View::composer('parent.*', function ($view) {
            // Only run this logic if a user is logged in and has the necessary session data.
            if (Auth::check() && Session::has('children_ids')) {
                // Fetch all children associated with the logged-in parent from the database.
                $children = Student::whereIn('id', Session::get('children_ids', []))->get();
                
                // Find the specific student object that is currently active.
                $activeChild = $children->firstWhere('id', Session::get('active_student_id'));

                // Share these variables with the view. They will now be available in any 'parent.*' blade file.
                $view->with('parentPortalChildren', $children)
                     ->with('parentPortalActiveChild', $activeChild);
            }
        });
    }
}