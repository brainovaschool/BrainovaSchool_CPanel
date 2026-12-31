<?php


use App\Mail\TestMail;
use App\Mail\TestEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Config;
use App\Http\Controllers\PDFController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\AssessmentSystemController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\Backend\NewsController;
use App\Http\Controllers\Backend\RoleController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\Backend\SliderController;
use App\Http\Controllers\Backend\CounterController;
use App\Http\Controllers\Backend\SettingController;
use App\Http\Controllers\Leave\LeaveTypeController;
use App\Http\Controllers\Settings\GenderController;
use App\Http\Controllers\Academic\ClassesController;
use App\Http\Controllers\Backend\LanguageController;
use App\Http\Controllers\Settings\SessionController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\MyProfileController;
use App\Http\Controllers\Settings\ReligionController;
use App\Http\Controllers\WebsiteSetup\AboutController;
use App\Http\Controllers\Settings\BloodGroupController;
use App\Http\Controllers\Backend\AiHelperTeacherController;
use App\Http\Controllers\Backend\TeacherClassRoutineController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use App\Http\Controllers\Backend\AuthenticationController;
use App\Http\Controllers\Backend\GeneralSettingController;
use Modules\MainApp\Http\Controllers\AppSettingController;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use App\Http\Controllers\Settings\NotificaticaSettingController;

Route::middleware(saasMiddleware())->group(function () {

    // Open the standalone Assessment & Placement System as whoever is
    // logged in here, admin/teacher/student/parent alike - see
    // AssessmentSystemController for the signed token this builds.
    Route::middleware(['auth.routes'])->get('/assessment-system/launch', [AssessmentSystemController::class, 'launch'])->name('assessment-system.launch');
    // Same-origin JSON the assessment app's own "Import from LMS" button
    // calls (see source/actions.js's ACT.importRoster).
    Route::middleware(['auth.routes'])->get('/assessment-system/roster', [AssessmentSystemController::class, 'roster'])->name('assessment-system.roster');
    // "Replace the live HTML myself" tool, gated by assessment_manage -
    // see AssessmentSystemController::deploy() for what it checks first.
    Route::middleware(['auth.routes'])->get('/assessment-system/deploy', [AssessmentSystemController::class, 'deployForm'])->name('assessment-system.deploy-form');
    Route::middleware(['auth.routes'])->post('/assessment-system/deploy', [AssessmentSystemController::class, 'deploy'])->name('assessment-system.deploy');
    // Checklist of which staff roles may see/open it, gated by
    // assessment_manage - students are gated separately via the existing
    // Student Feature Access screen (Website Setup -> Learning Engine).
    Route::middleware(['auth.routes'])->get('/assessment-system/access', [AssessmentSystemController::class, 'accessForm'])->name('assessment-system.access-form');
    Route::middleware(['auth.routes'])->post('/assessment-system/access', [AssessmentSystemController::class, 'accessUpdate'])->name('assessment-system.access-update');

    // Admin-only checklist of which roles may download lesson materials/
    // files (both Program Class and Class Content) - see
    // lessonMaterialDownloadRoleAllowed() for where this is enforced.
    Route::middleware(['auth.routes'])->get('/lesson-material-access', [\App\Http\Controllers\LessonMaterialAccessController::class, 'form'])->name('lesson-material-access.form');
    Route::middleware(['auth.routes'])->post('/lesson-material-access', [\App\Http\Controllers\LessonMaterialAccessController::class, 'update'])->name('lesson-material-access.update');

    // Management of the public "book an assessment" funnel: the
    // bookable time slots, and the resulting leads - see
    // AssessmentSlotController/AssessmentLeadController for the two ways
    // in (assessment_manage permission, or the Staff Access checklist).
    Route::middleware(['auth.routes'])->controller(\App\Http\Controllers\WebsiteSetup\AssessmentSlotController::class)->prefix('assessment-slot')->name('assessment-slot.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/update/{id}', 'update')->name('update');
        Route::delete('/delete/{id}', 'delete')->name('delete');
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete');
        Route::post('/bulk-status', 'bulkStatus')->name('bulk-status');
        Route::get('/bulk-create', 'bulkCreateForm')->name('bulk-create');
        Route::post('/bulk-generate', 'bulkGenerate')->name('bulk-generate');
        Route::post('/bulk-edit', 'bulkEdit')->name('bulk-edit');
        Route::post('/cleanup-past', 'cleanupPast')->name('cleanup-past');
    });
    Route::middleware(['auth.routes'])->controller(\App\Http\Controllers\WebsiteSetup\AssessmentLeadController::class)->prefix('assessment-lead')->name('assessment-lead.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/resend/{id}', 'resend')->name('resend');
        Route::post('/bulk-delete', 'bulkDelete')->name('bulk-delete');
        Route::post('/bulk-resend', 'bulkResend')->name('bulk-resend');
        Route::post('/calendar-settings', 'calendarSettings')->name('calendar-settings');
        Route::get('/calendar-connect', 'calendarConnect')->name('calendar-connect');
        Route::get('/calendar-callback', 'calendarCallback')->name('calendar-callback');
        Route::post('/calendar-disconnect', 'calendarDisconnect')->name('calendar-disconnect');
        Route::post('/meeting-link-settings', 'meetingLinkSettings')->name('meeting-link-settings');
    });

    Route::get('/test-emails', function () {
        try {
            $tenant_key = 'school1';
            $sourceLangPath =  base_path('lang/en'); // /lang/en/

            $targetLangPath =  base_path('lang/'.$tenant_key . '/en'); // /lang/school1/en/

            if (!File::exists($targetLangPath)) {
                File::makeDirectory($targetLangPath, 0755, true);
            }

            $files = File::files($sourceLangPath);


            foreach ($files as $file) {
                File::copy($file->getRealPath(), $targetLangPath . '/' . $file->getFilename());
            }

            Log::info("Lang files copied to: {$targetLangPath}");
            return 'Email sent successfully';
        } catch (\Exception $e) {
            return 'Error: ' . $e->getMessage();
        }
    });


    // Route::get('/', function () {
    //     return 'Landing Page';
    // });

    Route::get('generate-pdf', [PDFController::class, 'generatePDF']);

    Route::get('/mail-send', [App\Http\Controllers\HomeController::class, 'mail'])->name('mail');
    Route::get('/app-demo', [App\Http\Controllers\HomeController::class, 'appDemo'])->name('appDemo');

    // Auth::routes();

    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

    Route::group(['middleware' => ['XssSanitizer', 'lang']], function () {
        // Non-auth routes
        Route::group(['middleware' => ['not.auth.routes']], function () {
            // controller namespace
            Route::controller(AuthenticationController::class)->group(function () {
                Route::get('login',                        'loginPage')->name('login')->middleware('throttle:web');
                Route::get('/student-login',      [AuthenticationController::class, 'loginPageStudent'])->name('loginStudent')->middleware('throttle:web');
                Route::get('/guardian-login',      [AuthenticationController::class, 'loginPageGuardian'])->name('loginGuardian')->middleware('throttle:web');
                
                Route::post('login',                       'login')->name('login.auth');
                Route::post('login-guardian',                       'login')->name('login.auth.guardian');
                Route::post('login-student',                       'login')->name('login.auth.student');
                Route::get('register',                     'registerPage')->name('register.page');
                Route::post('register',                    'register')->name('register');
                Route::get('verify-email/{email}/{token}', 'verifyEmail')->name('verify-email');

                // reset password
                Route::get('forgot-password',               'forgotPasswordPage')->name('forgot-password');
                Route::post('forgot-password',              'forgotPassword')->name('forgot.password');
                Route::get('reset-password/{email}/{token}', 'resetPasswordPage')->name('reset-password');
                Route::post('reset-password',                'resetPassword')->name('reset.password');
            });
        });

        Route::group(['middleware' => ['CheckSubscription']], function () {

            Route::get('/optimize', function () {
                \Artisan::call('optimize:clear');
                // optimize:clear only clears Laravel's own caches (route,
                // config, view, compiled classes) - it does NOT reset
                // OPcache, PHP's separate engine-level bytecode cache. On
                // shared hosting a git pull can leave OPcache still serving
                // the PREVIOUS version of a changed .php file (confirmed
                // live: a repository fix landed in the code but the site
                // kept executing the old method body until this ran),
                // so every deploy needs this cleared too, not just
                // Laravel's caches.
                if (function_exists('opcache_reset')) {
                    opcache_reset();
                }
                dd('success');
            });

            // Run pending tenant migrations from the browser (admin-only + key).
            Route::get('/db/migrate/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'run']);

            // One-off: create a new, fully isolated school (own database) and bind it to a
            // subdomain, from the browser (admin-only + key). Example:
            // /db/create-tenant/{key}/testschool/testschool.brainovaschool.com
            Route::get('/db/create-tenant/{key}/{schoolKey}/{domain}', [\App\Http\Controllers\TenantProvisionController::class, 'create'])
                ->where('domain', '.*');

            // Read-only: lists every registered tenant/domain mapping (admin-only + key).
            Route::get('/db/diagnose-tenants/{key}', [\App\Http\Controllers\TenantProvisionController::class, 'diagnose']);

            // ONE-OFF: back-fills full feature access for a tenant whose subscription
            // never got one (e.g. the main site, adopted via adoptMainSite above).
            Route::get('/db/heal-features/{key}/{tenantId}', [\App\Http\Controllers\TenantProvisionController::class, 'healFeatures']);

            // ONE-OFF: shows (generating one first if needed) a tenant's mobile-app
            // school-selection access code.
            Route::get('/db/show-access-code/{key}/{tenantId}', [\App\Http\Controllers\TenantProvisionController::class, 'showAccessCode']);

            // ONE-OFF: registers the given domain as a tenant pointing at the app's
            // EXISTING database -- for adopting the school's own main domain into
            // tenancy without creating/migrating/seeding anything (admin-only + key).
            Route::get('/db/adopt-main-site/{key}/{tenantId}/{domain}', [\App\Http\Controllers\TenantProvisionController::class, 'adoptMainSite'])
                ->where('domain', '.*');

            // One-off: create a dummy student login for testing (admin-only + key).
            Route::get('/db/create-demo-student/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'createDemoStudent']);

            // One-off: create a demo parent + teacher linked to the latest demo student (admin-only + key).
            Route::get('/db/create-demo-family/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'createDemoFamily']);

            // DESTRUCTIVE one-off: deletes every student/parent/teacher and everything tied to them, then
            // rebuilds one clean Grade 5 Maths example (2 students, 1 guardian login each, 1 teacher, a
            // skill-tagged quiz homework, and a Mission wrapping it). Revisiting this wipes and rebuilds
            // again — there is no undo (admin-only + key).
            Route::get('/db/reset-to-maths-g5-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'resetToMathsG5Demo']);

            // One-off: builds the same Grade 5 Maths example, but around whichever teacher was most
            // recently added through the normal Staff -> Add Staff screen, instead of creating one
            // itself. Does not wipe anything (admin-only + key).
            Route::get('/db/build-maths-g5-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'buildMathsG5DemoAroundTeacher']);

            // One-off: builds the same example around a teacher AND students you already created by
            // hand — reads their real class/section/subject and enrollment instead of guessing
            // (admin-only + key).
            Route::get('/db/build-maths-demo-existing/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'buildMathsDemoAroundExisting']);

            // One-off: fixes the website's Instagram/TikTok links (brainova.bc handle) and public phone
            // number (admin-only + key).
            Route::get('/db/fix-social-contact/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'fixSocialAndContactInfo']);
            Route::get('/db/seed-test-video/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedTestHomeVideo']);
            Route::get('/db/php-upload-limits/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'phpUploadLimits']);
            Route::match(['get', 'post'], '/db/b2-test/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'b2Test']);
            Route::get('/db/inspect-teachers/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectTeachers']);
            Route::get('/db/inspect-program-teacher-links/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectProgramTeacherLinks']);
            Route::get('/db/inspect-program-categories/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectProgramCategories']);
            Route::get('/db/seed-program-class-demo-data/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedProgramClassDemoData']);
            Route::get('/db/inspect-staff-logins/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectStaffLogins']);
            Route::get('/db/reset-user-password/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'resetUserPassword']);
            Route::get('/db/seed-feature-access/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedFeatureAccess']);
            Route::get('/db/seed-coordinator-role/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedCoordinatorRole']);
            Route::get('/db/inspect-coordinator-permissions/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectCoordinatorPermissions']);
            Route::get('/db/inspect-teacher-routine-permissions/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectTeacherRoutinePermissions']);
            Route::get('/db/inspect-teacher-routine-error/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectTeacherRoutineError']);
            Route::get('/db/sync-stale-permission-snapshots/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'syncStalePermissionSnapshots']);
            Route::get('/db/inspect-coordinator-links/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectCoordinatorLinks']);
            Route::get('/db/inspect-student-programs/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectStudentPrograms']);
            Route::get('/db/inspect-my-sidebar-check/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectMySidebarCheck']);
            Route::get('/db/inspect-class-content-state/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectClassContentState']);
            Route::get('/db/inspect-legacy-content-usage/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectLegacyContentUsage']);
            Route::get('/db/seed-hr-role/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedHrRole']);
            Route::get('/db/seed-portal-duties/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedPortalDuties']);
            Route::get('/db/seed-payout-expense-head/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedPayoutExpenseHead']);
            Route::get('/db/seed-growth-pay-expense-head/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedGrowthPayExpenseHead']);

            // View the tail of the Laravel error log from the browser (admin-only + key) — for hosts without SSH/file-manager log access.
            Route::get('/db/logs/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'viewLogs']);
            Route::get('/db/logs-all/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'viewLogsAll']);

            // One-off: build a full test fixture (skills, exam, questions, graded attempt) for the latest demo student (admin-only + key).
            Route::get('/db/seed-demo-exam/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedDemoExam']);

            // One-off: seed Phase 2 Mistake Bank demo data (Needs practice / First recovery / Second recovery) for the latest demo student (admin-only + key).
            Route::get('/db/seed-phase2-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedPhase2Demo']);

            // One-off: backfill XP on pre-existing events + seed fresh mastered skills so Brain Level/Knowledge Tree show real growth (admin-only + key).
            Route::get('/db/seed-phase3-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedPhase3Demo']);

            // One-off: seed a demo Quiz (skill-tagged), Project, and Assignment with real marks, linked to the skill/mastery system (admin-only + key).
            Route::get('/db/seed-homework-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedHomeworkDemo']);

            // One-off, read-only: prints the exact class/section/session numbers behind why homework may not be showing (admin-only + key).
            Route::get('/db/inspect-homework-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectHomeworkDemo']);

            // One-off: seed 2 "Teach Kea" events (understood + attempt) for the latest demo student, so the XP impact shows without a live AI call (admin-only + key).
            Route::get('/db/seed-teach-kea-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedTeachKeaDemo']);

            // One-off: backdate one not-yet-mastered skill's last_practiced_at 6 days for the demo student, to demonstrate Kea's inactivity nudge (admin-only + key).
            Route::get('/db/seed-inactivity-nudge-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedInactivityNudgeDemo']);

            // One-off: seed today's Reflection Journal entry for the demo student, so the dashboard section shows a filled, saved state (admin-only + key).
            Route::get('/db/seed-reflection-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedReflectionDemo']);

            // One-off: seed 5 students in one class, each with a distinct learning story, all given the same quiz/project/assignment by the demo teacher (admin-only + key).
            Route::get('/db/seed-five-student-cohort/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedFiveStudentCohort']);

            // One-off: full test ecosystem — 2 teachers, 2 parents, demo1..demo5 students enrolled in multiple programs, quizzes + homework with real graded scores (admin-only + key).
            Route::get('/db/seed-full-demo-ecosystem/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedFullDemoEcosystem']);

            // One-off: list every demo student/teacher/parent account and reset each to a known, fixed password (admin-only + key).
            Route::get('/db/list-demo-credentials/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'listDemoCredentials']);

            // One-off: credit every demo student with 5000 test coins to try out the avatar shop's buy flow (admin-only + key).
            Route::get('/db/grant-test-coins/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'grantTestCoins']);

            // One-off: full Class Content worked example from scratch — demo Department/Class/Subject, a Teacher + their Coordinator, a Unit with one Approved and one Submitted module (full lessons/materials/activities/outcomes), and 3 students enrolled to see the Approved one. Every login: 123456 (admin-only + key).
            Route::get('/db/seed-class-content-course-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedClassContentCourseDemo']);
            Route::get('/db/link-robotics-program-demo/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'linkRoboticsProgramDemo']);

            // One-off: creates the Parent Panel / Student Panel sidebar-visibility permissions and grants the Student/Gurdian roles every one of them, so the new per-item sidebar gating doesn't hide anything by default (admin-only + key).
            Route::get('/db/seed-parent-student-permissions/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'seedParentStudentPermissions']);

            // Read-only diagnostic: prints every student's status + which session(s)
            // their SessionClassStudent rows belong to, to explain why a student can
            // show in one list (e.g. Program edit's Students picker) but not another
            // (e.g. Student List, which is scoped to the current session). Admin-only + key.
            Route::get('/db/inspect-students/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectStudents']);

            // One-off: deletes the 28 specific orphaned (never-enrolled) student records found via
            // inspect-students above and confirmed with the user by name. Admin-only + key. Safe to
            // leave in place after use - re-running it is a no-op (every id is already gone).
            Route::get('/db/delete-orphaned-students/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'deleteOrphanedStudents']);

            // Read-only diagnostic: for every Program, reports how its lessons are built -
            // generic Materials (get the nice list+preview UI) vs. the separate Project/
            // Worksheet/Assignment/Quiz fields (each renders as its own standalone block) -
            // to confirm why Course Details looks different between courses. Admin-only + key.
            Route::get('/db/inspect-course-content/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'inspectCourseContent']);

            // One-off: hides every existing Program Class resource from students
            // (is_visible = false), confirmed with the user, to match the new
            // hidden-by-default rule new resources are now created with. Admin-only + key.
            Route::get('/db/hide-all-program-materials/{key}', [\App\Http\Controllers\MigrationRunnerController::class, 'hideAllProgramMaterials']);

            Route::controller(LanguageController::class)->prefix('languages')->group(function () {
                Route::get('/change',                   'changeLanguage')->name('languages.change');
            });

            //landing page
            Route::get('/landing', function () {
                return view('frontend-landing.school_landing');
            });


            // auth routes
            Route::group(['middleware' => ['auth.routes']], function () {
                Route::get('view-notification/{id}', [NotificaticaSettingController::class, 'viewNotification'])->name('viewNotification');
                Route::post('clear-read-notifications', [NotificaticaSettingController::class, 'clearMyReadNotifications'])->name('notifications.clear-read');



                // Route::post('logout',         [AuthenticationController::class, 'logout'])->name('logout');

                Route::group(['middleware' => 'AdminPanel'], function () {

                    // subscription routes
                    // Route::get('subscription',    [SubscriptionController::class, 'index'])->name('subscription');

                    // dashboard routes
                    Route::get('dashboard',                    [DashboardController::class, 'index'])->name('dashboard');

                    // Per-school module access control (Brainova's own Super Admin only --
                    // guarded inside the controller, not just by role, since every school
                    // has its own role_id=1 "Super Admin").
                    Route::get('manage-school-features',       [\App\Http\Controllers\SchoolFeatureManagerController::class, 'index'])->name('school-features.index');
                    Route::post('manage-school-features/update', [\App\Http\Controllers\SchoolFeatureManagerController::class, 'update'])->name('school-features.update');
                    Route::post('manage-school-features/reset-password', [\App\Http\Controllers\SchoolFeatureManagerController::class, 'resetPassword'])->name('school-features.reset-password');

                    // Homeschooling (Super Admin only for now - guarded inside the
                    // controller, not by a role middleware). Split into 3 separate
                    // pages rather than 1 page with 3 anchor sections.
                    Route::get('homeschooling/overview', [\App\Http\Controllers\Homeschooling\OverviewController::class, 'overview'])->name('homeschooling.overview');
                    Route::get('homeschooling/course-details', [\App\Http\Controllers\Homeschooling\OverviewController::class, 'courseDetails'])->name('homeschooling.course-details');
                    Route::get('homeschooling/progress-report', [\App\Http\Controllers\Homeschooling\OverviewController::class, 'progressReport'])->name('homeschooling.progress-report');

                    // Core Academics / "Academic Boost" category (Super Admin only for now
                    // - same reasoning). Route/controller keep the old internal name.
                    Route::get('core-academics/overview', [\App\Http\Controllers\CoreAcademics\OverviewController::class, 'overview'])->name('core-academics.overview');
                    Route::get('core-academics/course-details', [\App\Http\Controllers\CoreAcademics\OverviewController::class, 'courseDetails'])->name('core-academics.course-details');
                    Route::get('core-academics/progress-report', [\App\Http\Controllers\CoreAcademics\OverviewController::class, 'progressReport'])->name('core-academics.progress-report');

                    // Beyond Academics (Super Admin only for now, same as its sidebar entry -
                    // guarded inside the controller, not by a role middleware). Split into
                    // 3 separate pages rather than 1 page with 3 anchor sections.
                    Route::get('beyond-academics/overview', [\App\Http\Controllers\BeyondAcademics\OverviewController::class, 'overview'])->name('beyond-academics.overview');
                    Route::get('beyond-academics/course-details', [\App\Http\Controllers\BeyondAcademics\OverviewController::class, 'courseDetails'])->name('beyond-academics.course-details');
                    Route::get('beyond-academics/progress-report', [\App\Http\Controllers\BeyondAcademics\OverviewController::class, 'progressReport'])->name('beyond-academics.progress-report');

                    // Beyond Screens (Super Admin only for now - same reasoning).
                    Route::get('beyond-screens/overview', [\App\Http\Controllers\BeyondScreens\OverviewController::class, 'overview'])->name('beyond-screens.overview');
                    Route::get('beyond-screens/course-details', [\App\Http\Controllers\BeyondScreens\OverviewController::class, 'courseDetails'])->name('beyond-screens.course-details');
                    Route::get('beyond-screens/progress-report', [\App\Http\Controllers\BeyondScreens\OverviewController::class, 'progressReport'])->name('beyond-screens.progress-report');
                    Route::get('fees-collection-monthly',      [DashboardController::class, 'feesCollectionMonthly']);
                    Route::get('revenue',                      [DashboardController::class, 'revenueYearly']);
                    Route::get('fees-collection-current-month', [DashboardController::class, 'feesCollectionCurrentMonth']);
                    Route::get('income-expense-current-month', [DashboardController::class, 'incomeExpenseCurrentMonth']);
                    Route::get('today-attendance',             [DashboardController::class, 'todayAttendance']);
                    Route::get('events-current-month',         [DashboardController::class, 'eventsCurrentMonth']);

                    Route::get('dashboard/school', [DashboardController::class, 'schoolDashboard'])->name('school_dashboard');
                    Route::get('dashboard/lms',   [DashboardController::class, 'lmsDashboard'])->name('lms_dashboard');
                    Route::get('dashboard/crm',   [DashboardController::class, 'crmDashboard'])->name('crm_dashboard');
                    Route::post('searchMenuData', [DashboardController::class, 'searchMenuData'])->name('searchMenuData');

                    Route::controller(RoleController::class)->middleware('FeatureCheck:staff_manage')->prefix('roles')->group(function () {
                        Route::get('/',                 'index')->name('roles.index')->middleware('PermissionCheck:role_read');
                        Route::get('/create',           'create')->name('roles.create')->middleware('PermissionCheck:role_create');
                        Route::post('/store',           'store')->name('roles.store')->middleware('PermissionCheck:role_create', 'DemoCheck');
                        Route::get('/edit/{id}',        'edit')->name('roles.edit')->middleware('PermissionCheck:role_update');
                        Route::put('/update/{id}',      'update')->name('roles.update')->middleware('PermissionCheck:role_update', 'DemoCheck');
                        Route::delete('/delete/{id}',   'delete')->name('roles.delete')->middleware('PermissionCheck:role_delete', 'DemoCheck');
                        Route::get('/matrix',           'matrix')->name('roles.matrix')->middleware('PermissionCheck:role_update');
                        Route::post('/matrix/update',   'matrixUpdate')->name('roles.matrix.update')->middleware('PermissionCheck:role_update', 'DemoCheck');
                    });

                    Route::controller(GenderController::class)->prefix('genders')->group(function () {
                        Route::get('/',                 'index')->name('genders.index')->middleware('PermissionCheck:gender_read');
                        Route::get('/create',           'create')->name('genders.create')->middleware('PermissionCheck:gender_create');
                        Route::post('/store',           'store')->name('genders.store')->middleware('PermissionCheck:gender_create', 'DemoCheck');
                        Route::get('/edit/{id}',        'edit')->name('genders.edit')->middleware('PermissionCheck:gender_update');
                        Route::get('/translate/{id}',        'translate')->name('genders.translate')->middleware('PermissionCheck:gender_update');
                        Route::post('/translate_update/{id}',        'translateUpdate')->name('genders.translateUpdate')->middleware('PermissionCheck:gender_update');
                        Route::put('/update/{id}',      'update')->name('genders.update')->middleware('PermissionCheck:gender_update', 'DemoCheck');
                        Route::delete('/delete/{id}',   'delete')->name('genders.delete')->middleware('PermissionCheck:gender_delete', 'DemoCheck');
                    });

                    Route::controller(ReligionController::class)->prefix('religions')->group(function () {
                        Route::get('/',                 'index')->name('religions.index')->middleware('PermissionCheck:religion_read');
                        Route::get('/create',           'create')->name('religions.create')->middleware('PermissionCheck:religion_create');
                        Route::post('/store',           'store')->name('religions.store')->middleware('PermissionCheck:religion_create', 'DemoCheck');
                        Route::get('/edit/{id}',        'edit')->name('religions.edit')->middleware('PermissionCheck:religion_update');
                        Route::get('/translate/{id}',        'translate')->name('religions.translate')->middleware('PermissionCheck:gender_update');
                        Route::post('/translate_update/{id}',        'translateUpdate')->name('religions.translateUpdate')->middleware('PermissionCheck:gender_update');
                        Route::put('/update/{id}',      'update')->name('religions.update')->middleware('PermissionCheck:religion_update', 'DemoCheck');
                        Route::delete('/delete/{id}',   'delete')->name('religions.delete')->middleware('PermissionCheck:religion_delete', 'DemoCheck');
                    });

                    Route::controller(BloodGroupController::class)->prefix('blood-groups')->group(function () {
                        Route::get('/',                 'index')->name('blood-groups.index')->middleware('PermissionCheck:blood_group_read');
                        Route::get('/create',           'create')->name('blood-groups.create')->middleware('PermissionCheck:blood_group_create');
                        Route::post('/store',           'store')->name('blood-groups.store')->middleware('PermissionCheck:blood_group_create', 'DemoCheck');
                        Route::get('/edit/{id}',        'edit')->name('blood-groups.edit')->middleware('PermissionCheck:blood_group_update');
                        Route::put('/update/{id}',      'update')->name('blood-groups.update')->middleware('PermissionCheck:blood_group_update', 'DemoCheck');
                        Route::delete('/delete/{id}',   'delete')->name('blood-groups.delete')->middleware('PermissionCheck:blood_group_delete', 'DemoCheck');
                    });

                    Route::controller(SessionController::class)->prefix('sessions')->group(function () {
                        Route::get('/',                 'index')->name('sessions.index')->middleware('PermissionCheck:session_read');
                        Route::get('/create',           'create')->name('sessions.create')->middleware('PermissionCheck:session_create');
                        Route::post('/store',           'store')->name('sessions.store')->middleware('PermissionCheck:session_create', 'DemoCheck');
                        Route::get('/edit/{id}',        'edit')->name('sessions.edit')->middleware('PermissionCheck:session_update');
                        Route::get('/translate/{id}',        'translate')->name('sessions.translate')->middleware('PermissionCheck:session_update');
                        Route::post('/translateUpdate/{id}',        'translateUpdate')->name('sessions.translateUpdate')->middleware('PermissionCheck:session_update');
                        Route::put('/update/{id}',      'update')->name('sessions.update')->middleware('PermissionCheck:session_update', 'DemoCheck');
                        Route::delete('/delete/{id}',   'delete')->name('sessions.delete')->middleware('PermissionCheck:session_delete', 'DemoCheck');

                        Route::get('/change',           'changeSession')->name('sessions.change');
                    });

                    Route::controller(TaxController::class)->prefix('taxes')->name('taxes.')->group(function () {
                        Route::get('/',             'index')->name('index')->middleware('PermissionCheck:tax_setup');
                        Route::post('/store',       'store')->name('store')->middleware('PermissionCheck:tax_setup');
                    });

                    Route::controller(UserController::class)->middleware('FeatureCheck:staff_manage')->prefix('users')->group(function () {
                        Route::get('/',                 'index')->name('users.index')->middleware('PermissionCheck:user_read');
                        Route::get('/show/{id}',        'show')->name('users.show')->middleware('PermissionCheck:user_read');
                        Route::get('/create',           'create')->name('users.create')->middleware('PermissionCheck:user_create');
                        Route::post('/store',           'store')->name('users.store')->middleware('PermissionCheck:user_create', 'DemoCheck');
                        Route::get('/edit/{id}',        'edit')->name('users.edit')->middleware('PermissionCheck:user_update');
                        Route::put('/update/{id}',      'update')->name('users.update')->middleware('PermissionCheck:user_update', 'DemoCheck');
                        Route::delete('/delete/{id}',   'delete')->name('users.delete')->middleware('PermissionCheck:user_delete', 'DemoCheck');
                        Route::post('/bulk-delete',     'bulkDelete')->name('users.bulk-delete')->middleware('PermissionCheck:user_delete', 'DemoCheck');
                        Route::post('/bulk-status',     'bulkStatus')->name('users.bulk-status')->middleware('PermissionCheck:user_update', 'DemoCheck');

                        Route::get('/change-role',      'changeRole')->name('change.role');
                        Route::get('/change-permission/{id}',      'changePermission')->name('user.change.permission');
                        Route::post('/permission-update/{id}',      'permissionUpdate')->name('user.permission.update');
                        Route::post('/status',      'status')->name('users.status');
                        Route::delete('/{id}',      'deletes')->name('users.deletes');
                    });

                    Route::controller(MyProfileController::class)->prefix('my')->group(function () {
                        Route::get('/profile',              'profile')->name('my.profile');
                        Route::get('/profile/edit',         'edit')->name('my.profile.edit');
                        Route::put('/profile/update',       'update')->name('my.profile.update')->middleware('DemoCheck');

                        Route::get('/password/update',      'passwordUpdate')->name('passwordUpdate');
                        Route::put('/password/update/store', 'passwordUpdateStore')->name('passwordUpdateStore')->middleware('DemoCheck');
                    });

                    Route::controller(AiHelperTeacherController::class)->prefix('ai-help-teacher')->name('ai-help-teacher.')->middleware('PermissionCheck:ai_help_teacher_read')->group(function () {
                        Route::get('/',                       'index')->name('index');
                        Route::post('/generate',              'generate')->name('generate');
                        Route::post('/generate-visual',       'generateVisual')->name('generate-visual');
                        Route::post('/generate-slides',       'generateSlides')->name('generate-slides');
                    });

                    Route::controller(TeacherClassRoutineController::class)->prefix('my-class-routine')->name('teacher-class-routine.')->middleware('PermissionCheck:teacher_class_routine_read')->group(function () {
                        Route::get('/',             'index')->name('index');
                        Route::get('/pdf-generate', 'generatePDF')->name('pdf-generate');
                    });

                    Route::get('/skill-mastery-report', [\App\Http\Controllers\Backend\SkillMasteryReportController::class, 'index'])->name('skill-mastery-report.index')->middleware('PermissionCheck:skill_mastery_report_read');
                    Route::get('/skill-mastery-report/guide', [\App\Http\Controllers\Backend\SkillMasteryReportController::class, 'guide'])->name('skill-mastery-report.guide')->middleware('PermissionCheck:skill_mastery_report_read');

                    Route::controller(LanguageController::class)->middleware(['FeatureCheck:language', 'DenyTeacherAndStudent'])->prefix('languages')->group(function () {
                        Route::get('/',                         'index')->name('languages.index')->middleware('PermissionCheck:language_read');
                        Route::get('/create',                   'create')->name('languages.create')->middleware('PermissionCheck:language_create');
                        Route::post('/store',                   'store')->name('languages.store')->middleware('PermissionCheck:language_create', 'DemoCheck');
                        Route::get('/edit/{id}',                'edit')->name('languages.edit')->middleware('PermissionCheck:language_update');
                        Route::put('/update/{id}',              'update')->name('languages.update')->middleware('PermissionCheck:language_update', 'DemoCheck');
                        Route::delete('/delete/{id}',           'delete')->name('languages.delete')->middleware('PermissionCheck:language_delete', 'DemoCheck');

                        Route::get('/terms/{id}',               'terms')->name('languages.edit.terms')->middleware('PermissionCheck:language_update_terms');
                        Route::put('/update/terms/{code}',      'termsUpdate')->name('languages.update.terms')->middleware('PermissionCheck:language_update_terms');
                        Route::get('/change-module',            'changeModule')->name('languages.change.module');
                    });


                    Route::controller(SettingController::class)->middleware('FeatureCheck:setting')->prefix('/')->group(function () {

                        Route::get('/general-settings',             'generalSettings')->name('settings.general-settings')->middleware('PermissionCheck:general_settings_read');
                        Route::post('/general-settings',            'updateGeneralSetting')->name('settings.general-settings.update')->middleware('PermissionCheck:general_settings_update', 'DemoCheck');

                        Route::get('/storage-setting',              'storagesetting')->name('settings.storagesetting')->middleware('PermissionCheck:storage_settings_read');
                        Route::put('/storage-setting-update',       'storageSettingUpdate')->name('settings.storageSettingUpdate')->middleware("PermissionCheck:storage_settings_update", 'DemoCheck');

                        Route::get('/recaptcha-setting',            'recaptchaSetting')->name('settings.recaptcha-setting')->middleware('PermissionCheck:recaptcha_settings_read');
                        Route::post('/recaptcha-setting',           'updateRecaptchaSetting')->name('settings.recaptcha-setting.update')->middleware('PermissionCheck:recaptcha_settings_update', 'DemoCheck');

                        Route::get('/sms-setting',            'smsSetting')->name('settings.sms-setting')->middleware('PermissionCheck:sms_settings_read');
                        Route::post('/sms-setting',           'updateSmsSetting')->name('settings.sms-setting.update')->middleware('PermissionCheck:sms_settings_update', 'DemoCheck');
                        Route::post('/sms-setting/test-whatsapp', 'testWhatsapp')->name('settings.sms-setting.test-whatsapp')->middleware('PermissionCheck:sms_settings_update', 'DemoCheck');

                        Route::get('/payment-gateway-setting',      'paymentGatewaySetting')->name('settings.payment-gateway-setting')->middleware('PermissionCheck:payment_gateway_settings_read');
                        Route::post('/payment-gateway-setting',     'updatePaymentGatewaySetting')->name('settings.payment-gateway-setting.update')->middleware('PermissionCheck:payment_gateway_settings_update', 'DemoCheck');


                        Route::get('/email-setting',                 'mailSetting')->name('settings.mail-setting')->middleware('PermissionCheck:email_settings_read');
                        Route::post('/email-setting',                'updateMailSetting')->name('settings.mail-setting.update')->middleware('PermissionCheck:email_settings_update', 'DemoCheck');

                        //Theme Change
                        Route::post('/change-theme',                 'changeTheme')->name('changeTheme');

                        // task schedulers
                        Route::get('/task-schedulers',                'taskSchedulers')->name('settings.task-schedulers')->middleware('PermissionCheck:email_settings_update');
                        Route::get('/result-generate',                'resultGenerate')->name('settings.result-generate')->middleware('PermissionCheck:email_settings_update', 'DemoCheck');

                        // software update
                        Route::get('/software-update',                'softwareUpdate')->name('settings.software-update')->middleware('PermissionCheck:software_update_read');
                        Route::get('/install-update',                 'installUpdate')->name('settings.install-update')->middleware('PermissionCheck:software_update_update', 'DemoCheck');

                        Route::get('/general-settings/translate',                'translate')->name('settings.general-settings.translate')->middleware('PermissionCheck:general_settings_update');
                        Route::put('/general-settings/translate/update',                'translateUpdate')->name('settings.general-settings.translate.update')->middleware('PermissionCheck:general_settings_update');
                    });

                    Route::controller(AppSettingController::class)->middleware(['DenyTeacherAndStudent', 'FeatureCheck:app_settings'])->prefix('/app-settings')->group(function () {
                        // Route::get('/mobile-app-settings',  'appSettings')->name('settings.app-settings');
                        Route::get('/student-app-settings',  'studentAppSettings')->name('settings.student-app-settings');
                        Route::get('/teacher-app-settings',  'teacherAppSettings')->name('settings.teacher-app-settings');
                        Route::get('/guardian-app-settings',  'parentAppSettings')->name('settings.guardian-app-settings');
                        // Route::post('/mobile-app-settings', 'updateAppSetting')->name('settings.update-app-settings');
                        Route::post('/update-slider-settings', 'updateSliderAppSetting')->name('settings.update-slider-settings');
                        Route::post('/update-menu-settings', 'updateMenuAppSetting')->name('settings.update-menu-settings');

                    });

                    Route::controller(NotificaticaSettingController::class)->middleware(['FeatureCheck:setting', 'DenyTeacherAndStudent'])->prefix('/')->group(function () {

                        Route::get('/notification-settings',             'notificationSettings')->name('settings.notification-settings');
                        Route::post('/notification-settings',            'updateNotificationSetting')->name('settings.notification-settings.update')->middleware('PermissionCheck:general_settings_update', 'DemoCheck');
                        Route::get('/notification_event_modal/{id}/{key}',             'notificationEventModal')->name('settings.notification_event_modal');
                        Route::post('/notification-settings/delete/{id}', 'deleteUserNotification')->name('settings.notification-settings.delete')->middleware('PermissionCheck:general_settings_update', 'DemoCheck');
                        Route::post('/notification-settings/clear/{userId}', 'clearUserNotifications')->name('settings.notification-settings.clear')->middleware('PermissionCheck:general_settings_update', 'DemoCheck');
                    });
                });
            });
        });
    });
});


Route::view('id_card/create', 'backend/id_card/create');
Route::view('id_card/list', 'backend/id_card/list');
Route::view('id_card/generate', 'backend/id_card/generate');

Route::view('certificate/create', 'backend/certificate/create');
Route::view('certificate/generate', 'backend/certificate/generate');
Route::view('certificate/list', 'backend/certificate/list');

Route::middleware(saasMiddleware())->group(function () {
    Route::group(['middleware' => ['lang', 'XssSanitizer', 'auth.routes']], function () {

        Route::post('logout',         [AuthenticationController::class, 'logout'])->name('logout');

        Route::group(['middleware' => 'AdminPanel'], function () {
            Route::get('subscription',    [SubscriptionController::class, 'index'])->name('subscription')->middleware('PermissionCheck:subscription_read');
        });


        Route::prefix('leave-type')->name('leave-type.')->group(function () {
            Route::get('/', [LeaveTypeController::class, 'index'])->name('index')->middleware('PermissionCheck:leave_type_read');
            Route::post('/store', [LeaveTypeController::class, 'store'])->name('store')->middleware('PermissionCheck:leave_type_create', 'DemoCheck');
            Route::get('/edit/{id}', [LeaveTypeController::class, 'edit'])->name('edit')->middleware('PermissionCheck:leave_type_update');
            Route::delete('/delete/{id}', [LeaveTypeController::class, 'delete'])->name('delete')->middleware('PermissionCheck:leave_type_delete', 'DemoCheck');
        });

        Route::prefix('leave-request')->name('leave-request.')->group(function () {
            Route::get('/', [LeaveRequestController::class, 'index'])->name('index')->middleware('PermissionCheck:leave_request_read');
            Route::get('/create', [LeaveRequestController::class, 'create'])->name('create')->middleware('PermissionCheck:leave_request_create');
            Route::post('/store', [LeaveRequestController::class, 'store'])->name('store')->middleware('PermissionCheck:leave_request_create', 'DemoCheck');
            Route::get('/edit/{id}', [LeaveRequestController::class, 'edit'])->name('edit')->middleware('PermissionCheck:leave_request_create,leave_request_update');
            Route::delete('/delete/{id}', [LeaveRequestController::class, 'delete'])->name('delete')->middleware('PermissionCheck:leave_request_create,leave_request_delete', 'DemoCheck');
            Route::get('/approval', [LeaveRequestController::class, 'approval'])->name('approval')->middleware('PermissionCheck:leave_request_approval');
            Route::post('/approve/{id}', [LeaveRequestController::class, 'approve'])->name('approve')->middleware('PermissionCheck:leave_request_approval', 'DemoCheck');
            Route::post('/reject/{id}', [LeaveRequestController::class, 'reject'])->name('reject')->middleware('PermissionCheck:leave_request_approval', 'DemoCheck');
        });
    });
});



/* ADDED BY NAZ */
/* START: Brainova — Student Homework Quiz Routes */
Route::middleware(['auth'])->group(function () {
    // Student: take an interactive quiz assigned as homework
    Route::get(
        '/student-panel/homework/take-quiz/{id}',
        [\App\Http\Controllers\StudentPanel\HomeworkController::class, 'takeQuiz']
    )->name('student-panel-homework.take-quiz');

    // Student: submit completed interactive quiz answers
    Route::post(
        '/student-panel/homework/submit-interactive-quiz',
        [\App\Http\Controllers\StudentPanel\HomeworkController::class, 'submitInteractiveQuiz']
    )->name('student-panel-homework.submit-interactive-quiz');
});
/* END: Brainova — Student Homework Quiz Routes */
/* ENDED BY NAZ */
