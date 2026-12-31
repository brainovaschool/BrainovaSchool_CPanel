<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use App\Models\Academic\Classes;
use App\Models\Academic\Section;
use App\Models\Academic\Subject;
use App\Models\Academic\SubjectAssign;
use App\Models\Academic\SubjectAssignChildren;
use App\Models\LearningEngine\Skill;
use App\Models\LearningEngine\LearningEvent;
use App\Models\LearningEngine\StudentSkillMastery;
use App\Models\OnlineExamination\Answer;
use App\Models\OnlineExamination\AnswerChildren;
use App\Models\OnlineExamination\OnlineExam;
use App\Models\OnlineExamination\OnlineExamChildrenQuestions;
use App\Models\OnlineExamination\OnlineExamChildrenStudents;
use App\Models\OnlineExamination\QuestionBank;
use App\Models\OnlineExamination\QuestionBankChildren;
use App\Models\OnlineExamination\QuestionGroup;
use App\Models\Staff\Department;
use App\Models\Staff\Designation;
use App\Models\Staff\Staff;
use App\Models\StudentInfo\ParentGuardian;
use App\Models\StudentInfo\SessionClassStudent;
use App\Models\StudentInfo\Student;
use App\Models\StudentInfo\StudentProgramEnrollment;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Models\User;
use App\Models\LearningEngine\AvatarItem;
use App\Models\LearningEngine\Mission;
use App\Models\Gender;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Repositories\LearningEngine\LearningEventRepository;
use App\Repositories\LearningEngine\ReflectionJournalRepository;
use App\Repositories\StudentInfo\ParentGuardianRepository;
use App\Repositories\StudentInfo\StudentRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

/**
 * Runs pending tenant migrations from the browser, for hosts without shell /
 * artisan access, and syncs the permissions that ship alongside them.
 * Guarded by a fixed key + main-administrator login. Idempotent.
 */
class MigrationRunnerController extends Controller
{
    private const KEY = 'brainova-db-2026';

    /** Permission groups that must exist for the newer Website Setup modules. */
    private const PERMISSION_GROUPS = [
        'program_category' => ['read' => 'program_category_read', 'create' => 'program_category_create', 'update' => 'program_category_update', 'delete' => 'program_category_delete'],
        'program_focus'    => ['read' => 'program_focus_read', 'create' => 'program_focus_create', 'update' => 'program_focus_update', 'delete' => 'program_focus_delete'],
        'program'          => ['read' => 'program_read', 'create' => 'program_create', 'update' => 'program_update', 'delete' => 'program_delete'],
        'testimonial'      => ['read' => 'testimonial_read', 'create' => 'testimonial_create', 'update' => 'testimonial_update', 'delete' => 'testimonial_delete'],
        'trial_slot'       => ['read' => 'trial_slot_read', 'create' => 'trial_slot_create', 'update' => 'trial_slot_update', 'delete' => 'trial_slot_delete'],
        'skill'            => ['read' => 'skill_read', 'create' => 'skill_create', 'update' => 'skill_update', 'delete' => 'skill_delete'],
        'dashboard_features' => ['read' => 'dashboard_features_read', 'update' => 'dashboard_features_update', 'delete' => 'dashboard_features_delete'],
        'avatar_item'      => ['read' => 'avatar_item_read', 'create' => 'avatar_item_create', 'update' => 'avatar_item_update', 'delete' => 'avatar_item_delete'],
        'character_line'   => ['read' => 'character_line_read', 'create' => 'character_line_create', 'update' => 'character_line_update', 'delete' => 'character_line_delete'],
        'mission'          => ['read' => 'mission_read', 'create' => 'mission_create', 'update' => 'mission_update', 'delete' => 'mission_delete'],
        'program_waitlist' => ['read' => 'program_waitlist_read', 'delete' => 'program_waitlist_delete'],
        'home_video'       => ['read' => 'home_video_read', 'create' => 'home_video_create', 'update' => 'home_video_update', 'delete' => 'home_video_delete'],
        'watch_learn_tab'      => ['read' => 'watch_learn_tab_read', 'create' => 'watch_learn_tab_create', 'update' => 'watch_learn_tab_update', 'delete' => 'watch_learn_tab_delete'],
        'watch_learn_template' => ['read' => 'watch_learn_template_read', 'create' => 'watch_learn_template_create', 'update' => 'watch_learn_template_update', 'delete' => 'watch_learn_template_delete'],
        'watch_learn_video'    => ['read' => 'watch_learn_video_read', 'create' => 'watch_learn_video_create', 'update' => 'watch_learn_video_update', 'delete' => 'watch_learn_video_delete'],
        'knowledge_hub_page'   => ['read' => 'knowledge_hub_page_read', 'create' => 'knowledge_hub_page_create', 'update' => 'knowledge_hub_page_update', 'delete' => 'knowledge_hub_page_delete'],
        'knowledge_hub_topic'  => ['read' => 'knowledge_hub_topic_read', 'create' => 'knowledge_hub_topic_create', 'update' => 'knowledge_hub_topic_update', 'delete' => 'knowledge_hub_topic_delete'],
        'student_feature_access' => ['read' => 'student_feature_access_read', 'update' => 'student_feature_access_update'],
        // Assessment System administration (deploy HTML, staff access list,
        // booking slots, leads) - delegatable to a restricted role instead
        // of staying Superadmin/Admin-only. Launching the tool itself stays
        // on its own separate checklist (Assessment Staff Access).
        'assessment' => ['manage' => 'assessment_manage'],
        'class_content' => [
            'read'   => 'class_content_read',
            'create' => 'class_content_create',
            'update' => 'class_content_update',
            'delete' => 'class_content_delete',
            'submit' => 'class_content_submit',
            'coordinator_review' => 'class_content_coordinator_review',
            'approve' => 'class_content_approve',
        ],
        'fees_payment_proof' => [
            'review' => 'fees_payment_proof_review',
        ],
        'portal' => [
            'access' => 'portal_access',
            'manage' => 'portal_manage',
        ],
        'reel_studio' => [
            'access' => 'reel_studio_access',
        ],
        'ai_helper' => ['read' => 'ai_helper_read', 'update' => 'ai_helper_update'],
        'page' => ['read' => 'page_read', 'create' => 'page_create', 'update' => 'page_update', 'delete' => 'page_delete'],
        'admission_setting' => ['update' => 'admission_setting_update'],
        'leave_type' => ['read' => 'leave_type_read', 'create' => 'leave_type_create', 'update' => 'leave_type_update', 'delete' => 'leave_type_delete'],
        // Split across the three actual Leave pages: raising your own
        // (leave_request), the admin/manager log (leave_log), and
        // approving (leave_approval). The keyword STRINGS are unchanged
        // (leave_request_read etc.), only which row groups them in the
        // Roles screen - see the one-time leave_request shrink below.
        'leave_request' => ['create' => 'leave_request_create'],
        'leave_log' => ['read' => 'leave_request_read', 'update' => 'leave_request_update', 'delete' => 'leave_request_delete'],
        'leave_approval' => ['access' => 'leave_request_approval'],
        'subscription' => ['read' => 'subscription_read'],
        'attendance_teacher' => ['read' => 'attendance_teacher_read', 'edit' => 'attendance_teacher_edit'],
        'report_class_routine' => ['read' => 'report_class_routine_read'],
        'report_exam_routine' => ['read' => 'report_exam_routine_read'],
        'ai_help_teacher' => ['read' => 'ai_help_teacher_read'],
        'teacher_class_routine' => ['read' => 'teacher_class_routine_read'],
        'skill_mastery_report' => ['read' => 'skill_mastery_report_read'],
        'portal_employees' => ['read' => 'portal_employees_read'],
        'portal_my_tasks' => ['read' => 'portal_my_tasks_read'],
        'portal_paid_tasks' => ['read' => 'portal_paid_tasks_read'],
        'portal_work_log' => ['read' => 'portal_work_log_read'],
        'portal_my_responsibilities' => ['read' => 'portal_my_responsibilities_read'],
        'portal_my_performance' => ['read' => 'portal_my_performance_read'],
        'portal_social_reels' => ['read' => 'portal_social_reels_read'],
        'portal_social_suggest_reel' => ['read' => 'portal_social_suggest_reel_read'],
        'portal_social_content_pool' => ['read' => 'portal_social_content_pool_read'],
        'portal_reel_workflow' => ['assign' => 'portal_reel_assign', 'approve' => 'portal_reel_approve'],
        'portal_social_month_plan' => ['read' => 'portal_social_month_plan_read'],
        'portal_social_page_fixes' => ['read' => 'portal_social_page_fixes_read'],
        'portal_manager_tasks' => ['read' => 'portal_manager_tasks_read'],
        'portal_settings' => ['read' => 'portal_settings_read'],
        'portal_team_attendance' => ['read' => 'portal_team_attendance_read'],
        'portal_manager_work_logs' => ['read' => 'portal_manager_work_logs_read'],
        'portal_responsibilities_manage' => ['read' => 'portal_responsibilities_manage_read'],
        'portal_analytics' => ['read' => 'portal_analytics_read'],
        'portal_social_settings' => ['read' => 'portal_social_settings_read'],
        'portal_growth_pay' => ['read' => 'portal_growth_pay_read'],
        'portal_reel_characters' => ['read' => 'portal_reel_characters_read'],
        'portal_reel_settings' => ['read' => 'portal_reel_settings_read'],
        // Social Board and Planning Board each used to be covered by
        // portal_manage (Task Board's own "manage everything in Staff
        // Zone" toggle) - these give each its own, independent one. See
        // the grandfather block in syncPermissions() for how existing
        // roles keep working the first time these are created.
        'social_board' => ['manage' => 'social_board_manage'],
        'planning_board' => ['manage' => 'planning_board_manage'],
    ];

    /**
     * Rows that already exist on older tenants but whose `keywords` either
     * got corrupted by a duplicate-PHP-array-key bug in the original
     * PermissionSeeder (dashboard, class_routine, exam_routine — an earlier
     * key was silently overwritten, so most of that row's checkboxes could
     * never be granted to any role) or were simply never completed
     * (sms_mail/sms_mail_template had a typo'd keyword and were missing
     * create/update/delete; users never got a change_permission keyword).
     * Merged into the existing row rather than replacing it, so a correct
     * keyword an admin already relies on is never dropped — only missing or
     * wrong entries are added/corrected.
     */
    private const PERMISSION_COMPLETIONS = [
        'dashboard' => ['fees_collection' => 'fees_collesction_read', 'revenue' => 'revenue_read', 'fees_collection_this_month' => 'fees_collection_this_month_read', 'income_expense' => 'income_expense_read', 'upcoming_events' => 'upcoming_events_read', 'attendance_chart' => 'attendance_chart_read', 'calendar' => 'calendar_read'],
        'class_routine' => ['read' => 'class_routine_read', 'create' => 'class_routine_create', 'update' => 'class_routine_update', 'delete' => 'class_routine_delete'],
        'exam_routine' => ['read' => 'exam_routine_read', 'create' => 'exam_routine_create', 'update' => 'exam_routine_update', 'delete' => 'exam_routine_delete'],
        'sms_mail' => ['read' => 'sms_mail_read', 'send' => 'sms_mail_send', 'update' => 'sms_mail_update', 'delete' => 'sms_mail_delete'],
        'sms_mail_template' => ['read' => 'sms_mail_template_read', 'create' => 'sms_mail_template_create', 'update' => 'sms_mail_template_update', 'delete' => 'sms_mail_template_delete'],
        'users' => ['read' => 'user_read', 'create' => 'user_create', 'update' => 'user_update', 'delete' => 'user_delete', 'change_permission' => 'change_permission'],
        // attendance_teacher shipped Read-only; this adds the matching Edit
        // keyword so the Roles screen shows the same Read/Edit pair as
        // attendance_student. PERMISSION_GROUPS only creates a row once and
        // never revisits it, so this repairs any tenant that already
        // synced before 'edit' existed.
        'attendance_teacher' => ['read' => 'attendance_teacher_read', 'edit' => 'attendance_teacher_edit'],
    ];

    public function run(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        Artisan::call('migrate', [
            '--path'  => 'database/migrations/tenant',
            '--force' => true,
        ]);
        $migrate = trim(Artisan::output()) ?: 'Nothing to migrate.';

        $perms = $this->syncPermissions();

        // Program catalogue seeder is idempotent (updateOrCreate on slug) — safe to re-run.
        $seed = 'skipped';
        try {
            (new \Database\Seeders\WebsiteSetup\ProgramCatalogSeeder())->run();
            $seed = 'ok — categories/focuses/programs synced';
        } catch (\Throwable $e) {
            $seed = 'error: ' . $e->getMessage();
        }

        // "Beyond Acedamics" -> "Beyond Academics" (typo fix, website fix list
        // T8) - both the display name AND the URL slug (old slug now 301s to
        // the new one in FrontendController::courses()/programCategory()).
        // Idempotent — once renamed, 0 rows match and this is a no-op.
        $beyondAcademicsRename = 'skipped';
        try {
            $renamed = ProgramCategory::where('name', 'Beyond Acedamics')->update(['name' => 'Beyond Academics', 'slug' => 'beyond-academics']);
            $beyondAcademicsRename = $renamed ? "ok — renamed {$renamed} category row(s) (name + slug)" : 'ok — already renamed (0 rows matched)';
        } catch (\Throwable $e) {
            $beyondAcademicsRename = 'error: ' . $e->getMessage();
        }

        // Gives each of the 4 fixed categories (Homeschooling/Academics
        // Boost/Beyond Academics/Beyond Screens) a stable `key` that the
        // admin-editable `name`/`slug` can never touch - see the migration
        // this column came from. Matches on every name any of them has
        // ever been seen under (old + current), so it's safe to extend
        // this list and re-run instead of writing a new one-off fix each
        // time someone renames a category for branding. A category row
        // that's genuinely new/custom is left with key = null on purpose -
        // nothing in the code looks for one outside these 4.
        //
        // "Homeschooling" matches only its own exact current name, NOT
        // also "Online / Homeschooling" - AppServiceProvider's own public-
        // nav code treats those as two separate rows (the real,
        // not-yet-launched full curriculum vs. the older stand-alone
        // Grade 1-5 Programmes), not one renamed, so merging their keys
        // risks pointing Homeschooling\OverviewController at whichever row
        // the query happens to return first instead of the right one.
        // Check /db/inspect-program-categories/{key} before ever adding
        // "Online / Homeschooling" here.
        $categoryKeyFix = 'skipped';
        try {
            $categoryKeys = [
                'homeschooling'    => ['Homeschooling'],
                'academics_boost'  => ['Academics Boost', 'Academic Booster'],
                'beyond_academics' => ['Beyond Academics'],
                'beyond_screens'   => ['Beyond Screens'],
            ];
            $keyed = 0;
            foreach ($categoryKeys as $key => $names) {
                $keyed += ProgramCategory::whereIn('name', $names)->where(function ($q) use ($key) {
                    $q->whereNull('key')->orWhere('key', '!=', $key);
                })->update(['key' => $key]);
            }
            $categoryKeyFix = $keyed ? "ok — keyed {$keyed} category row(s)" : 'ok — already keyed (0 rows matched)';
        } catch (\Throwable $e) {
            $categoryKeyFix = 'error: ' . $e->getMessage();
        }

        // Homepage stat cards (website fix list T5) - the 4 Counter rows had
        // made-up labels/numbers unrelated to the real catalogue. Relabelled
        // to the 4 real categories with their actual program counts (16
        // total in catalog: Homeschooling 6, Academics Boost 4, Beyond
        // Academics 4, Beyond Screens 1 — Social Clubs is 0 and left off).
        // Matched by CURRENT label, so idempotent: re-running finds nothing
        // once already updated.
        $statCardFix = 'skipped';
        try {
            $statCardMap = [
                'Academic Boosters'     => ['Homeschooling', 6],
                'Programming Courses'   => ['Academics Boost', 4],
                'AI & Digital Mastery'  => ['Beyond Academics', 4],
                'Life & Creative Skills' => ['Beyond Screens', 1],
            ];
            $updated = 0;
            foreach ($statCardMap as $oldName => $new) {
                [$newName, $newCount] = $new;
                $translate = \App\Models\CounterTranslate::where('locale', 'en')->where('name', $oldName)->first();
                if ($translate) {
                    $translate->name        = $newName;
                    $translate->total_count = $newCount;
                    $translate->save();
                    \App\Models\Counter::where('id', $translate->counter_id)->update(['name' => $newName, 'total_count' => $newCount]);
                    $updated++;
                }
            }
            $statCardFix = $updated ? "ok — updated {$updated} homepage stat card(s) to real counts" : 'ok — already updated (0 rows matched old labels)';
        } catch (\Throwable $e) {
            $statCardFix = 'error: ' . $e->getMessage();
        }

        // Website fix list v2, T13/T15/T16 — only the Scratch Beginner
        // Course and the 6 Homeschooling grade cards stay published;
        // everything else is hidden (status 0) until the founder switches
        // it on. Matched by exact title (trimmed, case-insensitive), so
        // idempotent — a row already in the right state is a no-op.
        $programVisibility = 'skipped';
        try {
            $publishTitles = [
                'scratch beginner course',
                'pre-k & kindergarten programme',
                'grade 1 programme',
                'grade 2 programme',
                'grade 3 programme',
                'grade 4 programme',
                'grade 5 programme',
            ];
            $hideTitles = [
                'candle making',
                'coding basics',
                'ai sparklab',
                'advanced maths',
                'advanced english',
                'brainova mathematics confidence pathway',
                'science lab juniors',
                'canva & digital content creation',
            ];
            $placeholders = fn (array $titles) => implode(',', array_fill(0, count($titles), '?'));

            $published = Program::whereRaw('LOWER(TRIM(title)) IN (' . $placeholders($publishTitles) . ')', $publishTitles)
                ->where('status', '!=', 1)->update(['status' => 1]);
            $hidden = Program::whereRaw('LOWER(TRIM(title)) IN (' . $placeholders($hideTitles) . ')', $hideTitles)
                ->where('status', '!=', 0)->update(['status' => 0]);

            // T15 — the Scratch course's title was stored in lowercase.
            $titleFixed = Program::whereRaw('LOWER(TRIM(title)) = ?', ['scratch beginner course'])
                ->where('title', '!=', 'Scratch Beginner Course')
                ->update(['title' => 'Scratch Beginner Course']);

            // T16 — the 6 Homeschooling cards aren't open for enrolment yet
            // (proper schooling starts 2027), so the "Open enrolment" line
            // their `enrolled` field was showing is cleared.
            $enrolmentCleared = Program::whereRaw('LOWER(TRIM(title)) IN (' . $placeholders($publishTitles) . ')', $publishTitles)
                ->where('title', '!=', 'Scratch Beginner Course')
                ->whereNotNull('enrolled')
                ->update(['enrolled' => null]);

            $programVisibility = "ok — {$published} published, {$hidden} hidden, {$titleFixed} title(s) fixed, {$enrolmentCleared} enrolment line(s) cleared";
        } catch (\Throwable $e) {
            $programVisibility = 'error: ' . $e->getMessage();
        }

        // Website fix list v2, T14 — "Brainova Mathematics Confidence
        // Pathway" exists as two identical rows under different slugs.
        // Keep whichever has real relational data (enrolled students /
        // classes / live sessions); if neither does — expected, since
        // nobody has enrolled in this still-hidden catalogue entry — keep
        // the lowest id (the original) and remove the rest. Never deletes
        // a row with an enrolled student, so this is safe to leave running
        // on every visit once the duplicate is gone (0 extra rows = no-op).
        $mathDupeFix = 'skipped';
        try {
            $dupes = Program::whereRaw('LOWER(TRIM(title)) = ?', ['brainova mathematics confidence pathway'])->get();
            if ($dupes->count() > 1) {
                $ranked = $dupes->sortBy(function ($p) {
                    $relevance = $p->students()->count() + $p->programClasses()->count() + $p->liveClasses()->count();
                    return (-$relevance * 1000000) + $p->id;
                })->values();
                $keep = $ranked->first();
                $removed = 0;
                foreach ($ranked->slice(1) as $dupe) {
                    if ($dupe->students()->count() === 0) {
                        $dupe->delete();
                        $removed++;
                    }
                }
                $mathDupeFix = $removed
                    ? "ok — removed {$removed} duplicate row(s), kept id {$keep->id}"
                    : 'not removed — a duplicate row has enrolled students, left for manual review';
            } else {
                $mathDupeFix = 'ok — no duplicate found (0 or 1 matching row)';
            }
        } catch (\Throwable $e) {
            $mathDupeFix = 'error: ' . $e->getMessage();
        }

        // Starter testimonials + reviews (idempotent — matched on name + type).
        $tm = 'skipped';
        try {
            (new \Database\Seeders\WebsiteSetup\TestimonialSeeder())->run();
            $tm = 'ok — testimonials/reviews synced';
        } catch (\Throwable $e) {
            $tm = 'error: ' . $e->getMessage();
        }

        // Coding demo notice (idempotent — matched on title).
        $notice = 'skipped';
        try {
            (new \Database\Seeders\WebsiteSetup\StarterContentSeeder())->run();
            $notice = 'ok — coding demo notice synced';
        } catch (\Throwable $e) {
            $notice = 'error: ' . $e->getMessage();
        }

        // Dashboard feature catalogue (idempotent — never overwrites a row's
        // status, only its label/description, so admin toggles survive re-runs).
        $features = 'skipped';
        try {
            (new \Database\Seeders\WebsiteSetup\DashboardFeatureSeeder())->run();
            $features = 'ok — dashboard feature catalogue synced';
        } catch (\Throwable $e) {
            $features = 'error: ' . $e->getMessage();
        }

        // Brainbot/Kea dialogue, moved out of config/characters.php into the
        // database (idempotent — matched on the exact line text, so an
        // admin-edited or admin-deleted line is never re-created).
        $lines = 'skipped';
        try {
            (new \Database\Seeders\LearningEngine\CharacterLineSeeder())->run();
            $lines = 'ok — character lines synced';
        } catch (\Throwable $e) {
            $lines = 'error: ' . $e->getMessage();
        }

        // These three are cached forever (cache()->rememberForever), so a
        // bad value — e.g. null from a subscription row whose student_limit/
        // staff_limit was never populated, which previously made `count() >=
        // null` evaluate true for ANY count and block every single student/
        // staff creation — never self-corrects even after the underlying
        // logic is fixed in code. Forgotten here on every run so the next
        // read always recomputes with whatever the current code/data says.
        cache()->forget('activeSubscriptionStudentLimit');
        cache()->forget('activeSubscriptionStaffLimit');
        cache()->forget('activeSubscriptionExpiryDate');
        $subLimits = 'cleared — student limit: ' . activeSubscriptionStudentLimit() . ', staff limit: ' . activeSubscriptionStaffLimit();

        // Parents Corner (Khan & Nova) — 3 matching Knowledge Hub pages +
        // Watch & Learn tabs, one per category, so the admin has somewhere
        // to add articles/videos straight away. Idempotent — matched on
        // slug (pages) / title (tabs); an admin-edited row is never touched.
        $parentsCornerSeed = 'skipped';
        try {
            $pcCategories = [
                ['slug' => 'study-tips', 'label' => 'Study Tips', 'sort' => 1],
                ['slug' => 'parenting', 'label' => 'Parenting', 'sort' => 2],
                ['slug' => 'smart-learning-solutions', 'label' => 'Smart Learning Solutions', 'sort' => 3],
            ];
            $pcPages = 0;
            $pcTabs = 0;
            foreach ($pcCategories as $pcCat) {
                $page = \App\Models\WebsiteSetup\KnowledgeHubPage::firstOrCreate(
                    ['slug' => $pcCat['slug']],
                    ['title' => $pcCat['label'], 'sort_order' => $pcCat['sort'], 'status' => \App\Enums\Status::ACTIVE]
                );
                if ($page->wasRecentlyCreated) {
                    $pcPages++;
                }
                $tab = \App\Models\WebsiteSetup\WatchLearnTab::firstOrCreate(
                    ['title' => $pcCat['label']],
                    ['sort_order' => $pcCat['sort'], 'status' => \App\Enums\Status::ACTIVE]
                );
                if ($tab->wasRecentlyCreated) {
                    $pcTabs++;
                }
            }
            // Brainbot & Kea's own video series (homepage, under the mascot
            // cards) - just a tab, no matching Knowledge Hub page needed.
            $bkTab = \App\Models\WebsiteSetup\WatchLearnTab::firstOrCreate(
                ['title' => 'Brainbot & Kea'],
                ['sort_order' => 0, 'status' => \App\Enums\Status::ACTIVE]
            );
            if ($bkTab->wasRecentlyCreated) {
                $pcTabs++;
            }

            $parentsCornerSeed = "ok — created {$pcPages} Knowledge Hub page(s), {$pcTabs} Watch & Learn tab(s) (3 Parents Corner + 1 Brainbot & Kea expected total)";
        } catch (\Throwable $e) {
            $parentsCornerSeed = 'error: ' . $e->getMessage();
        }

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . e($migrate) . "\n\nPermissions: " . e($perms)
            . "\nCatalogue seed: " . e($seed)
            . "\nBeyond Academics rename: " . e($beyondAcademicsRename)
            . "\nCategory stable keys: " . e($categoryKeyFix)
            . "\nHomepage stat cards: " . e($statCardFix)
            . "\nProgram visibility (v2 T13/T15/T16): " . e($programVisibility)
            . "\nMath Confidence Pathway duplicate (v2 T14): " . e($mathDupeFix)
            . "\nTestimonials seed: " . e($tm)
            . "\nNotice seed: " . e($notice)
            . "\nDashboard features seed: " . e($features)
            . "\nCharacter lines seed: " . e($lines)
            . "\nSubscription limits cache: " . e($subLimits)
            . "\nParents Corner seed: " . e($parentsCornerSeed)
            . "</pre>"
        );
    }

    /** One-off: create a dummy student login for testing, reusing the real
     *  student-creation logic so every required relationship is set up
     *  correctly (user account, class/section assignment, etc). Safe to
     *  visit more than once — each visit makes a new, separate dummy student. */
    public function createDemoStudent(string $key, StudentRepository $students)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $class = Classes::first();
        if (!$class) {
            return response('No class exists yet — create at least one Class (Academic → Classes) before generating a demo student.', 422);
        }
        $section = Section::first();

        $suffix   = now()->format('YmdHis');
        $email    = "demo.student.{$suffix}@brainovaschool.com";
        $password = 'Demo@' . substr($suffix, -6);

        $fake = new \Illuminate\Http\Request();
        $fake->merge([
            'first_name'     => 'Demo',
            'last_name'      => 'Student',
            'email'          => $email,
            'mobile'         => '03000000000',
            'admission_no'   => 'DEMO-' . $suffix,
            'password_type'  => 'custom',
            'password'       => $password,
            'date_of_birth'  => '2015-01-01',
            'admission_date' => now()->format('Y-m-d'),
            'status'         => 1,
            'class'          => $class->id,
            'section'        => $section->id ?? '',
            'siblings_discount' => 0,
        ]);

        $result = $students->store($fake);

        if (!$result['status']) {
            return response('Could not create the demo student: ' . $result['message'], 422);
        }

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Demo student created.\n\n"
            . "Email: {$email}\n"
            . "Password: {$password}\n\n"
            . "Log in at the normal login page with these details."
            . "</pre>"
        );
    }

    /** One-off: creates a demo Parent (linked to the latest demo student) and
     *  a demo Teacher (assigned to that student's class/section/subject), for
     *  checking the Parent Learning Snapshot and the Skill Mastery Report as
     *  real logins instead of just as the super admin. Reuses the real
     *  ParentGuardianRepository/UserRepository creation logic. Safe to
     *  revisit — each visit makes a new, separate parent and teacher. */
    public function createDemoFamily(string $key, ParentGuardianRepository $parents, UserRepository $users)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $classSection = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();
        if (!$classSection) {
            return response('The demo student has no class/section assignment yet.', 422);
        }

        $subject = Subject::first();
        if (!$subject) {
            return response('No subject exists yet — create at least one Subject (Academic → Subjects) first.', 422);
        }

        $designation = Designation::first();
        $department  = Department::first();
        if (!$designation || !$department) {
            return response('Create at least one Designation and Department (Staff → Designations / Departments) before generating a demo teacher.', 422);
        }
        $gender = Gender::first() ?: Gender::create(['name' => 'Male']);

        $suffix = now()->format('YmdHis');

        // ---- Parent, linked to the demo student ----
        $parentEmail    = "demo.parent.{$suffix}@brainovaschool.com";
        $parentPassword = 'Demo@' . substr($suffix, -6);

        $fakeParent = new \Illuminate\Http\Request();
        $fakeParent->merge([
            'guardian_name'     => 'Demo Parent',
            'guardian_email'    => $parentEmail,
            'guardian_mobile'   => '03000000001',
            'guardian_relation' => 'Father',
            'password_type'     => 'custom',
            'password'          => $parentPassword,
            'status'            => 1,
        ]);

        $parentResult = $parents->store($fakeParent);
        if (!$parentResult['status']) {
            return response('Could not create the demo parent: ' . $parentResult['message'], 422);
        }

        $parentGuardian = ParentGuardian::where('guardian_email', $parentEmail)->latest('id')->first();
        $student->parent_guardian_id = $parentGuardian->id;
        $student->save();

        // ---- Teacher, assigned to the demo student's class/section/subject ----
        $teacherEmail = "demo.teacher.{$suffix}@brainovaschool.com";

        $fakeTeacher = new \Illuminate\Http\Request();
        $fakeTeacher->merge([
            'first_name'  => 'Demo',
            'last_name'   => 'Teacher',
            'email'       => $teacherEmail,
            'phone'       => '03000000002',
            'role'        => 5, // Teacher role id
            'designation' => $designation->id,
            'department'  => $department->id,
            'gender'      => $gender->id,
            'staff_id'    => (int) substr($suffix, -8),
            'status'      => 1,
        ]);

        $teacherResult = $users->store($fakeTeacher);
        if ($teacherResult !== 1) {
            return response('Could not create the demo teacher (code ' . $teacherResult . ' — 2 means the staff subscription limit was reached).', 422);
        }

        $teacherStaff = Staff::where('email', $teacherEmail)->latest('id')->first();

        $assign               = new SubjectAssign();
        $assign->session_id   = setting('session');
        $assign->classes_id   = $classSection->classes_id;
        $assign->section_id   = $classSection->section_id;
        $assign->status       = 1;
        $assign->save();

        $assignChild                    = new SubjectAssignChildren();
        $assignChild->subject_assign_id = $assign->id;
        $assignChild->subject_id        = $subject->id;
        $assignChild->staff_id          = $teacherStaff->id;
        $assignChild->status            = 1;
        $assignChild->save();

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Demo parent and teacher created and linked to: {$student->first_name} {$student->last_name}\n\n"
            . "PARENT LOGIN\n"
            . "  Email: {$parentEmail}\n"
            . "  Password: {$parentPassword}\n\n"
            . "TEACHER LOGIN\n"
            . "  Email: {$teacherEmail}\n"
            . "  Password: 123456   (staff accounts always start with this password, unrelated to this tool)\n\n"
            . "The teacher is now assigned to teach {$subject->name} in the demo student's class/section,\n"
            . "so Skill Mastery Report -> that class should show the demo student's real data."
            . "</pre>"
        );
    }

    /**
     * ONE-OFF, DESTRUCTIVE. Wipes every Student, Parent/Guardian and Staff
     * (Teacher) record — and everything hanging off them (marks, attendance,
     * skill mastery, avatar/island data, exam results, subject assignments)
     * — then builds exactly one clean example from scratch: a Grade 5 Maths
     * class, one teacher, two students, one guardian login per student, a
     * skill-tagged quiz homework for "Addition of numbers between 100 and
     * thousands" (Term 1, Unit 1: Numbers, Module 1: Addition, Lesson 1),
     * one student scoring full marks and one scoring below average on it,
     * and a Mission wrapping that homework so the Building it unlocks is
     * reachable by one student and locked for the other.
     *
     * The guardian schema only supports one login per student (father/mother
     * are fields on that one row, not separate accounts) — so this creates
     * one parent login per student, not two, with both parents' names on it.
     *
     * Not idempotent in the usual sense: revisiting this URL wipes again and
     * rebuilds the same clean example fresh. There is no undo.
     */
    public function resetToMathsG5Demo(string $key, StudentRepository $studentRepo, ParentGuardianRepository $parentRepo, UserRepository $staffRepo, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        // ---------------------------------------------------------------
        // 1) WIPE — every student/parent/teacher and everything tied to them.
        // FK checks are dropped for this one transaction so the order of
        // these deletes doesn't have to be perfect; anything not listed
        // here (a rarely-used table this audit missed) is simply left with
        // harmless orphaned rows rather than blocking the whole reset.
        // ---------------------------------------------------------------
        DB::transaction(function () {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            $childTables = [
                'learning_events', 'student_skill_masteries', 'reflection_journal_entries',
                'student_avatar_profiles', 'student_avatar_purchases', 'student_avatar_equipped_accessories',
                'student_island_placements', 'student_program_enrollments',
                'homework_quiz_answers', 'answer_childrens', 'answers',
                'homework_students', 'session_class_students',
                'attendances', 'subject_attendances', 'student_absent_notifications',
                'marks_register_childrens', 'examination_results', 'mark_sheet_approvals',
                'online_exam_children_students', 'subject_assign_childrens', 'subject_assigns',
                'students', 'parent_guardians', 'staff',
            ];

            foreach ($childTables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            // Role 5 = Teacher, 6 = Student, 7 = Guardian — the admin's own
            // login (role 1) and anything else is never touched.
            DB::table('users')->whereIn('role_id', [5, 6, 7])->delete();

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        // ---------------------------------------------------------------
        // 2) Class / Section / Subject — find or create.
        // ---------------------------------------------------------------
        $class = Classes::where('name', 'like', '%5%')->first() ?: Classes::create(['name' => 'Grade 5', 'status' => 1]);
        $section = Section::first() ?: Section::create(['name' => 'A', 'status' => 1]);
        $subject = Subject::where('name', 'like', '%math%')->first() ?: Subject::create(['name' => 'Maths', 'status' => 1]);

        $designation = Designation::first() ?: Designation::create(['name' => 'Teacher', 'status' => 1]);
        $department  = Department::first() ?: Department::create(['name' => 'Academics', 'status' => 1]);
        $gender      = Gender::first() ?: Gender::create(['name' => 'Male']);

        $suffix = now()->format('YmdHis');

        // ---------------------------------------------------------------
        // 3) Teacher
        // ---------------------------------------------------------------
        // staff_id is an INTEGER column on `staff` (not a code string), and
        // gender_id is a required foreign key with no default — both are
        // easy to miss since neither is enforced at the PHP level, only by
        // the database, so a bad value here fails silently as far as this
        // repository's caller can tell (its catch-all returns plain `false`).
        $teacherEmail = "teacher.maths.g5.{$suffix}@brainovaschool.com";
        $fakeTeacher = new \Illuminate\Http\Request();
        $fakeTeacher->merge([
            'first_name'  => 'Usman',
            'last_name'   => 'Tariq',
            'email'       => $teacherEmail,
            'phone'       => '03001110001',
            'role'        => 5,
            'designation' => $designation->id,
            'department'  => $department->id,
            'gender'      => $gender->id,
            'staff_id'    => (int) substr($suffix, -8),
            'status'      => 1,
        ]);
        $teacherResult = $staffRepo->store($fakeTeacher);
        if ($teacherResult !== 1) {
            return response('Wipe done, but could not create the teacher (code ' . var_export($teacherResult, true) . ').', 422);
        }
        $teacher = Staff::where('email', $teacherEmail)->latest('id')->first();

        $assign = SubjectAssign::create([
            'session_id' => setting('session'),
            'classes_id' => $class->id,
            'section_id' => $section->id,
            'status'     => 1,
        ]);
        SubjectAssignChildren::create([
            'subject_assign_id' => $assign->id,
            'subject_id'        => $subject->id,
            'staff_id'          => $teacher->id,
            'status'            => 1,
        ]);

        // ---------------------------------------------------------------
        // 4) Two students + one guardian login each (see docblock — the
        // schema has one login per student, with both parents' names on it).
        // ---------------------------------------------------------------
        $studentDefs = [
            [
                'first' => 'Zainab', 'last' => 'Farooq', 'tag' => 'top',
                'father' => 'Farooq Ahmed', 'mother' => 'Sana Farooq',
            ],
            [
                'first' => 'Hamza', 'last' => 'Sheikh', 'tag' => 'below',
                'father' => 'Imran Sheikh', 'mother' => 'Ayesha Sheikh',
            ],
        ];

        $students = [];
        $logins   = [];

        foreach ($studentDefs as $i => $def) {
            $studentEmail    = "student.{$def['tag']}.g5maths.{$suffix}@brainovaschool.com";
            $studentPassword = 'Demo@' . substr($suffix, -6) . $i;

            $fakeStudent = new \Illuminate\Http\Request();
            $fakeStudent->merge([
                'first_name'     => $def['first'],
                'last_name'      => $def['last'],
                'email'          => $studentEmail,
                'mobile'         => '0300222000' . $i,
                'admission_no'   => 'G5MATHS-' . $suffix . '-' . $i,
                'password_type'  => 'custom',
                'password'       => $studentPassword,
                'date_of_birth'  => '2015-04-10',
                'admission_date' => now()->format('Y-m-d'),
                'status'         => 1,
                'class'          => $class->id,
                'section'        => $section->id,
                'siblings_discount' => 0,
            ]);

            $result = $studentRepo->store($fakeStudent);
            if (!$result['status']) {
                return response('Wipe and teacher done, but could not create student "' . $def['first'] . '": ' . $result['message'], 422);
            }

            $student = Student::where('email', $studentEmail)->latest('id')->first();

            $parentEmail    = "parent.{$def['tag']}.g5maths.{$suffix}@brainovaschool.com";
            $parentPassword = 'Demo@' . substr($suffix, -6) . $i;

            $fakeParent = new \Illuminate\Http\Request();
            $fakeParent->merge([
                'guardian_name'     => $def['father'],
                'guardian_email'    => $parentEmail,
                'guardian_mobile'   => '0300333000' . $i,
                'guardian_relation' => 'Father',
                'father_name'       => $def['father'],
                'mother_name'       => $def['mother'],
                'password_type'     => 'custom',
                'password'          => $parentPassword,
                'status'            => 1,
            ]);
            $parentResult = $parentRepo->store($fakeParent);
            if (!$parentResult['status']) {
                return response('Student created, but could not create the guardian for ' . $def['first'] . ': ' . $parentResult['message'], 422);
            }
            $guardian = ParentGuardian::where('guardian_email', $parentEmail)->latest('id')->first();
            $student->parent_guardian_id = $guardian->id;
            $student->save();

            $students[$def['tag']] = $student;
            $logins[] = [
                'role' => 'Student (' . ($def['tag'] === 'top' ? 'full marks' : 'below average') . ')',
                'name' => $def['first'] . ' ' . $def['last'],
                'email' => $studentEmail, 'password' => $studentPassword,
            ];
            $logins[] = [
                'role' => 'Parent of ' . $def['first'] . ' (father: ' . $def['father'] . ', mother: ' . $def['mother'] . ')',
                'name' => $def['father'],
                'email' => $parentEmail, 'password' => $parentPassword,
            ];
        }

        // ---------------------------------------------------------------
        // 5) The Skill — Term 1, Unit 1: Numbers, Module 1: Addition,
        // Lesson 1: Addition of numbers between 100 and thousands.
        // ---------------------------------------------------------------
        $skill = Skill::create([
            'subject_id'  => $subject->id,
            'classes_id'  => $class->id,
            'title'       => 'Addition of numbers between 100 and thousands',
            'slug'        => 'addition-100-to-thousands-' . $suffix,
            'description' => 'Term 1 · Unit 1: Numbers · Module 1: Addition · Lesson 1',
            'sort_order'  => 0,
            'status'      => 1,
        ]);

        // ---------------------------------------------------------------
        // 6) The Homework (quiz-type) + its 5 questions.
        // ---------------------------------------------------------------
        $homeworkId = DB::table('homework')->insertGetId([
            'session_id'      => setting('session'),
            'classes_id'      => $class->id,
            'section_id'      => $section->id,
            'subject_id'      => $subject->id,
            'title'           => 'Addition of Numbers Between 100 and Thousands',
            'topic'           => 'Unit 1: Numbers · Module 1: Addition · Lesson 1',
            'task_type'       => 'quiz',
            'date'            => now()->format('Y-m-d'),
            'submission_date' => now()->addDays(7)->format('Y-m-d'),
            'marks'           => 5,
            'description'     => 'Practice adding three- and four-digit numbers. Five questions, one mark each.',
            'status'          => 1,
            'created_by'      => $teacher->user_id ?? null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $questionDefs = [
            ['q' => '245 + 378 = ?', 'opts' => ['613', '623', '633', '643'], 'correct' => '623', 'difficulty' => 1,
                'hint' => 'Add the ones first, then the tens, then the hundreds.', 'explanation' => '245 + 378: 5+8=13 (write 3, carry 1); 4+7+1=12 (write 2, carry 1); 2+3+1=6 → 623.'],
            ['q' => '512 + 289 = ?', 'opts' => ['791', '801', '811', '701'], 'correct' => '801', 'difficulty' => 1,
                'hint' => 'Watch for carrying when the ones add up past 9.', 'explanation' => '512 + 289: 2+9=11 (write 1, carry 1); 1+8+1=10 (write 0, carry 1); 5+2+1=8 → 801.'],
            ['q' => '674 + 158 = ?', 'opts' => ['822', '832', '842', '852'], 'correct' => '832', 'difficulty' => 2,
                'hint' => 'Line the digits up by place value before adding.', 'explanation' => '674 + 158: 4+8=12 (write 2, carry 1); 7+5+1=13 (write 3, carry 1); 6+1+1=8 → 832.'],
            ['q' => '999 + 1 = ?', 'opts' => ['1000', '990', '1010', '909'], 'correct' => '1000', 'difficulty' => 2,
                'hint' => 'What happens when every column carries at once?', 'explanation' => '999 + 1 carries all the way through: 9+1=10, 9+1(carry)=10, 9+1(carry)=10, plus the final carry → 1000.'],
            ['q' => '356 + 647 = ?', 'opts' => ['993', '1003', '1013', '903'], 'correct' => '1003', 'difficulty' => 3,
                'hint' => 'This one crosses into four digits — don\'t forget the extra carry.', 'explanation' => '356 + 647: 6+7=13 (write 3, carry 1); 5+4+1=10 (write 0, carry 1); 3+6+1=10 → 1003.'],
        ];

        $questionIds = [];
        foreach ($questionDefs as $qd) {
            $questionIds[] = DB::table('homework_quiz_questions')->insertGetId([
                'homework_id'     => $homeworkId,
                'question'        => $qd['q'],
                'option_a'        => $qd['opts'][0],
                'option_b'        => $qd['opts'][1],
                'option_c'        => $qd['opts'][2],
                'option_d'        => $qd['opts'][3],
                'correct_answer'  => $qd['correct'],
                'hint'            => $qd['hint'],
                'explanation'     => $qd['explanation'],
                'skill_id'        => $skill->id,
                'difficulty'      => $qd['difficulty'],
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        // ---------------------------------------------------------------
        // 7) Submissions — one student gets every question right, the
        // other gets 2 of 5 (below average), exactly as asked. Mirrors
        // HomeworkController::submitInteractiveQuiz()'s own logic so this
        // reads identically to a real submission everywhere else in the app.
        // ---------------------------------------------------------------
        $submissions = [
            'top'   => [true, true, true, true, true],
            'below' => [true, false, false, true, false],
        ];

        foreach ($submissions as $tag => $correctness) {
            $student = $students[$tag];
            $earned = 0;

            foreach ($questionIds as $i => $qId) {
                $isCorrect = $correctness[$i];
                $qd        = $questionDefs[$i];
                $selected  = $isCorrect ? $qd['correct'] : collect($qd['opts'])->first(fn ($o) => $o !== $qd['correct']);

                DB::table('homework_quiz_answers')->insert([
                    'homework_id'     => $homeworkId,
                    'student_id'      => $student->id,
                    'question_id'     => $qId,
                    'selected_answer' => $selected,
                    'is_correct'      => $isCorrect ? 1 : 0,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                if ($isCorrect) {
                    $earned += 1;
                }

                $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skill->id, [
                    'correct' => $isCorrect, 'source' => 'homework_quiz',
                ]);
            }

            DB::table('homework_students')->insert([
                'student_id'  => $student->id,
                'homework_id' => $homeworkId,
                'homework'    => null,
                'marks'       => $earned,
                'date'        => now()->format('Y-m-d'),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $events->markTodayActive($student->id);
        }

        // ---------------------------------------------------------------
        // 8) Hub ("Math Quest") + Building ("Addition Tower") — data only.
        // No image yet: upload one for each in Website Setup → Avatar
        // Gallery before they'll actually show on the island banner.
        // ---------------------------------------------------------------
        $hub = AvatarItem::create([
            'category'    => 'hub',
            'name'        => 'Math Quest',
            'price_coins' => 0,
            'sort_order'  => 0,
            'status'      => 1,
            'pos_x' => 50, 'pos_y' => 50, 'scale' => 16, 'rotation' => 0,
        ]);
        $building = AvatarItem::create([
            'category'    => 'building',
            'parent_id'   => $hub->id,
            'name'        => 'Addition Tower',
            'price_coins' => 0,
            'sort_order'  => 0,
            'status'      => 1,
            'pos_x' => 50, 'pos_y' => 60, 'scale' => 9, 'rotation' => 0,
        ]);

        // ---------------------------------------------------------------
        // 9) The Mission — Treasure Hunt theme, wraps the homework above.
        // ---------------------------------------------------------------
        $mission = Mission::create([
            'hub_id'       => $hub->id,
            'building_id'  => $building->id,
            'theme'        => 'treasure',
            'character'    => 'kea',
            'title'        => "The Sunken Chest of Sandy Cove",
            'intro_line'   => "Ahoy! An old sailor's map washed up on the shore, its numbers smudged by salt water. Kea thinks you're just the explorer who can add up the clues and find the chest!",
            'clue_lines'   => [
                'The map shows the ship left port at 245 paces from the lighthouse, then sailed on 378 more — how far from the lighthouse is that in total?',
                'From there, add 289 paces to reach Gull Rock.',
                'From Gull Rock, add 158 paces more to reach the sandbank.',
                "One tricky stretch: add just 1 pace and the count rolls over completely — that's where the tide line is.",
                'The final leg: add 647 paces from the tide line — that\'s exactly where X marks the spot.',
            ],
            'ending_line'  => 'You found it! The Sunken Chest of Sandy Cove creaks open, spilling out golden coins. Kea cheers — every one of those numbers led you exactly where you needed to go.',
            'reward_note'  => 'Unlocks: Addition Tower in Math Quest',
            'linkable_type' => 'homework',
            'linkable_id'   => $homeworkId,
            'sort_order'   => 0,
            'status'       => 1,
        ]);

        // ---------------------------------------------------------------
        // Summary
        // ---------------------------------------------------------------
        $loginLines = collect($logins)->map(fn ($l) => "  {$l['role']}\n    Email: {$l['email']}\n    Password: {$l['password']}")->implode("\n\n");

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Full reset done. Every previous student, parent and teacher (and everything tied to them) was deleted.\n\n"
            . "Rebuilt: Grade 5, Section {$section->name}, Subject {$subject->name}\n\n"
            . "TEACHER LOGIN\n"
            . "  Usman Tariq\n"
            . "  Email: {$teacherEmail}\n"
            . "  Password: 123456   (staff accounts always start with this)\n\n"
            . $loginLines . "\n\n"
            . "Homework: \"Addition of Numbers Between 100 and Thousands\" (5 questions, 1 mark each)\n"
            . "  - Zainab Farooq scored 5/5 (100%) -> mission complete, Addition Tower unlocked for her.\n"
            . "  - Hamza Sheikh scored 2/5 (40%) -> mission still locked, clues partly revealed.\n\n"
            . "Mission: \"The Sunken Chest of Sandy Cove\" (Treasure Hunt theme) — Website Setup -> Missions\n"
            . "Hub: \"Math Quest\" and Building: \"Addition Tower\" — Website Setup -> Avatar Gallery\n"
            . "  Both need a picture uploaded before they're visible on the island banner (no art was made up for this).\n\n"
            . "Log in as either student and open My Learning Island to see the difference between the two."
            . "</pre>"
        );
    }

    /**
     * Same end result as resetToMathsG5Demo(), minus the part that kept
     * failing: it never creates a Staff/teacher record itself. Instead it
     * takes whichever teacher was most recently added through the normal
     * Staff -> Add Staff screen, assigns them to teach Maths for Grade 5,
     * and builds the rest of the example around them (2 students, 1
     * guardian login each, the skill, the homework, both scores, the
     * Hub/Building, and the Mission). Does not wipe anything — run the
     * wipe separately first if a clean slate is still needed.
     */
    public function buildMathsG5DemoAroundTeacher(string $key, StudentRepository $studentRepo, ParentGuardianRepository $parentRepo, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $teacher = Staff::latest('id')->first();
        if (!$teacher) {
            return response('No teacher exists yet — create one first via Staff -> Add Staff, then revisit this URL.', 422);
        }

        $class   = Classes::where('name', 'like', '%5%')->first() ?: Classes::create(['name' => 'Grade 5', 'status' => 1]);
        $section = Section::first() ?: Section::create(['name' => 'A', 'status' => 1]);
        $subject = Subject::where('name', 'like', '%math%')->first() ?: Subject::create(['name' => 'Maths', 'status' => 1]);

        $suffix = now()->format('YmdHis');

        $assign = SubjectAssign::create([
            'session_id' => setting('session'),
            'classes_id' => $class->id,
            'section_id' => $section->id,
            'status'     => 1,
        ]);
        SubjectAssignChildren::create([
            'subject_assign_id' => $assign->id,
            'subject_id'        => $subject->id,
            'staff_id'          => $teacher->id,
            'status'            => 1,
        ]);

        // ---------------------------------------------------------------
        // Two students + one guardian login each (see resetToMathsG5Demo()'s
        // docblock — the schema has one login per student, with both
        // parents' names on it, not two separate logins).
        // ---------------------------------------------------------------
        $studentDefs = [
            ['first' => 'Zainab', 'last' => 'Farooq', 'tag' => 'top', 'father' => 'Farooq Ahmed', 'mother' => 'Sana Farooq'],
            ['first' => 'Hamza',  'last' => 'Sheikh', 'tag' => 'below', 'father' => 'Imran Sheikh', 'mother' => 'Ayesha Sheikh'],
        ];

        $students = [];
        $logins   = [];

        foreach ($studentDefs as $i => $def) {
            $studentEmail    = "student.{$def['tag']}.g5maths.{$suffix}@brainovaschool.com";
            $studentPassword = 'Demo@' . substr($suffix, -6) . $i;

            $fakeStudent = new \Illuminate\Http\Request();
            $fakeStudent->merge([
                'first_name'     => $def['first'],
                'last_name'      => $def['last'],
                'email'          => $studentEmail,
                'mobile'         => '0300222000' . $i,
                'admission_no'   => 'G5MATHS-' . $suffix . '-' . $i,
                'password_type'  => 'custom',
                'password'       => $studentPassword,
                'date_of_birth'  => '2015-04-10',
                'admission_date' => now()->format('Y-m-d'),
                'status'         => 1,
                'class'          => $class->id,
                'section'        => $section->id,
                'siblings_discount' => 0,
            ]);

            $result = $studentRepo->store($fakeStudent);
            if (!$result['status']) {
                return response('Teacher assigned, but could not create student "' . $def['first'] . '": ' . $result['message'] . ' — check /db/logs/' . self::KEY . ' for the real reason.', 422);
            }

            $student = Student::where('email', $studentEmail)->latest('id')->first();

            $parentEmail    = "parent.{$def['tag']}.g5maths.{$suffix}@brainovaschool.com";
            $parentPassword = 'Demo@' . substr($suffix, -6) . $i;

            $fakeParent = new \Illuminate\Http\Request();
            $fakeParent->merge([
                'guardian_name'     => $def['father'],
                'guardian_email'    => $parentEmail,
                'guardian_mobile'   => '0300333000' . $i,
                'guardian_relation' => 'Father',
                'father_name'       => $def['father'],
                'mother_name'       => $def['mother'],
                'password_type'     => 'custom',
                'password'          => $parentPassword,
                'status'            => 1,
            ]);
            $parentResult = $parentRepo->store($fakeParent);
            if (!$parentResult['status']) {
                return response('Student created, but could not create the guardian for ' . $def['first'] . ': ' . $parentResult['message'], 422);
            }
            $guardian = ParentGuardian::where('guardian_email', $parentEmail)->latest('id')->first();
            $student->parent_guardian_id = $guardian->id;
            $student->save();

            $students[$def['tag']] = $student;
            $logins[] = [
                'role' => 'Student (' . ($def['tag'] === 'top' ? 'full marks' : 'below average') . ')',
                'name' => $def['first'] . ' ' . $def['last'],
                'email' => $studentEmail, 'password' => $studentPassword,
            ];
            $logins[] = [
                'role' => 'Parent of ' . $def['first'] . ' (father: ' . $def['father'] . ', mother: ' . $def['mother'] . ')',
                'name' => $def['father'],
                'email' => $parentEmail, 'password' => $parentPassword,
            ];
        }

        // ---------------------------------------------------------------
        // The Skill, the Homework + questions, the two scored submissions,
        // the Hub/Building, and the Mission — identical to resetToMathsG5Demo().
        // ---------------------------------------------------------------
        $skill = Skill::create([
            'subject_id'  => $subject->id,
            'classes_id'  => $class->id,
            'title'       => 'Addition of numbers between 100 and thousands',
            'slug'        => 'addition-100-to-thousands-' . $suffix,
            'description' => 'Term 1 · Unit 1: Numbers · Module 1: Addition · Lesson 1',
            'sort_order'  => 0,
            'status'      => 1,
        ]);

        $homeworkId = DB::table('homework')->insertGetId([
            'session_id'      => setting('session'),
            'classes_id'      => $class->id,
            'section_id'      => $section->id,
            'subject_id'      => $subject->id,
            'title'           => 'Addition of Numbers Between 100 and Thousands',
            'topic'           => 'Unit 1: Numbers · Module 1: Addition · Lesson 1',
            'task_type'       => 'quiz',
            'date'            => now()->format('Y-m-d'),
            'submission_date' => now()->addDays(7)->format('Y-m-d'),
            'marks'           => 5,
            'description'     => 'Practice adding three- and four-digit numbers. Five questions, one mark each.',
            'status'          => 1,
            'created_by'      => $teacher->user_id ?? null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $questionDefs = [
            ['q' => '245 + 378 = ?', 'opts' => ['613', '623', '633', '643'], 'correct' => '623', 'difficulty' => 1,
                'hint' => 'Add the ones first, then the tens, then the hundreds.', 'explanation' => '245 + 378: 5+8=13 (write 3, carry 1); 4+7+1=12 (write 2, carry 1); 2+3+1=6 → 623.'],
            ['q' => '512 + 289 = ?', 'opts' => ['791', '801', '811', '701'], 'correct' => '801', 'difficulty' => 1,
                'hint' => 'Watch for carrying when the ones add up past 9.', 'explanation' => '512 + 289: 2+9=11 (write 1, carry 1); 1+8+1=10 (write 0, carry 1); 5+2+1=8 → 801.'],
            ['q' => '674 + 158 = ?', 'opts' => ['822', '832', '842', '852'], 'correct' => '832', 'difficulty' => 2,
                'hint' => 'Line the digits up by place value before adding.', 'explanation' => '674 + 158: 4+8=12 (write 2, carry 1); 7+5+1=13 (write 3, carry 1); 6+1+1=8 → 832.'],
            ['q' => '999 + 1 = ?', 'opts' => ['1000', '990', '1010', '909'], 'correct' => '1000', 'difficulty' => 2,
                'hint' => 'What happens when every column carries at once?', 'explanation' => '999 + 1 carries all the way through: 9+1=10, 9+1(carry)=10, 9+1(carry)=10, plus the final carry → 1000.'],
            ['q' => '356 + 647 = ?', 'opts' => ['993', '1003', '1013', '903'], 'correct' => '1003', 'difficulty' => 3,
                'hint' => 'This one crosses into four digits — don\'t forget the extra carry.', 'explanation' => '356 + 647: 6+7=13 (write 3, carry 1); 5+4+1=10 (write 0, carry 1); 3+6+1=10 → 1003.'],
        ];

        $questionIds = [];
        foreach ($questionDefs as $qd) {
            $questionIds[] = DB::table('homework_quiz_questions')->insertGetId([
                'homework_id'     => $homeworkId,
                'question'        => $qd['q'],
                'option_a'        => $qd['opts'][0],
                'option_b'        => $qd['opts'][1],
                'option_c'        => $qd['opts'][2],
                'option_d'        => $qd['opts'][3],
                'correct_answer'  => $qd['correct'],
                'hint'            => $qd['hint'],
                'explanation'     => $qd['explanation'],
                'skill_id'        => $skill->id,
                'difficulty'      => $qd['difficulty'],
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        $submissions = [
            'top'   => [true, true, true, true, true],
            'below' => [true, false, false, true, false],
        ];

        foreach ($submissions as $tag => $correctness) {
            $student = $students[$tag];
            $earned = 0;

            foreach ($questionIds as $i => $qId) {
                $isCorrect = $correctness[$i];
                $qd        = $questionDefs[$i];
                $selected  = $isCorrect ? $qd['correct'] : collect($qd['opts'])->first(fn ($o) => $o !== $qd['correct']);

                DB::table('homework_quiz_answers')->insert([
                    'homework_id'     => $homeworkId,
                    'student_id'      => $student->id,
                    'question_id'     => $qId,
                    'selected_answer' => $selected,
                    'is_correct'      => $isCorrect ? 1 : 0,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                if ($isCorrect) {
                    $earned += 1;
                }

                $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skill->id, [
                    'correct' => $isCorrect, 'source' => 'homework_quiz',
                ]);
            }

            DB::table('homework_students')->insert([
                'student_id'  => $student->id,
                'homework_id' => $homeworkId,
                'homework'    => null,
                'marks'       => $earned,
                'date'        => now()->format('Y-m-d'),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $events->markTodayActive($student->id);
        }

        $hub = AvatarItem::create([
            'category' => 'hub', 'name' => 'Math Quest', 'price_coins' => 0, 'sort_order' => 0, 'status' => 1,
            'pos_x' => 50, 'pos_y' => 50, 'scale' => 16, 'rotation' => 0,
        ]);
        $building = AvatarItem::create([
            'category' => 'building', 'parent_id' => $hub->id, 'name' => 'Addition Tower', 'price_coins' => 0, 'sort_order' => 0, 'status' => 1,
            'pos_x' => 50, 'pos_y' => 60, 'scale' => 9, 'rotation' => 0,
        ]);

        Mission::create([
            'hub_id'       => $hub->id,
            'building_id'  => $building->id,
            'theme'        => 'treasure',
            'character'    => 'kea',
            'title'        => "The Sunken Chest of Sandy Cove",
            'intro_line'   => "Ahoy! An old sailor's map washed up on the shore, its numbers smudged by salt water. Kea thinks you're just the explorer who can add up the clues and find the chest!",
            'clue_lines'   => [
                'The map shows the ship left port at 245 paces from the lighthouse, then sailed on 378 more — how far from the lighthouse is that in total?',
                'From there, add 289 paces to reach Gull Rock.',
                'From Gull Rock, add 158 paces more to reach the sandbank.',
                "One tricky stretch: add just 1 pace and the count rolls over completely — that's where the tide line is.",
                'The final leg: add 647 paces from the tide line — that\'s exactly where X marks the spot.',
            ],
            'ending_line'  => 'You found it! The Sunken Chest of Sandy Cove creaks open, spilling out golden coins. Kea cheers — every one of those numbers led you exactly where you needed to go.',
            'reward_note'  => 'Unlocks: Addition Tower in Math Quest',
            'linkable_type' => 'homework',
            'linkable_id'   => $homeworkId,
            'sort_order'   => 0,
            'status'       => 1,
        ]);

        $loginLines = collect($logins)->map(fn ($l) => "  {$l['role']}\n    Email: {$l['email']}\n    Password: {$l['password']}")->implode("\n\n");

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Built around your existing teacher: {$teacher->first_name} {$teacher->last_name} ({$teacher->email})\n"
            . "Now assigned to teach {$subject->name} for Grade 5, Section {$section->name}.\n\n"
            . $loginLines . "\n\n"
            . "Homework: \"Addition of Numbers Between 100 and Thousands\" (5 questions, 1 mark each)\n"
            . "  - Zainab Farooq scored 5/5 (100%) -> mission complete, Addition Tower unlocked for her.\n"
            . "  - Hamza Sheikh scored 2/5 (40%) -> mission still locked, clues partly revealed.\n\n"
            . "Mission: \"The Sunken Chest of Sandy Cove\" (Treasure Hunt theme) — Website Setup -> Missions\n"
            . "Hub: \"Math Quest\" and Building: \"Addition Tower\" — Website Setup -> Avatar Gallery\n"
            . "  Both need a picture uploaded before they're visible on the island banner (no art was made up for this).\n\n"
            . "Log in as either student and open My Learning Island to see the difference between the two."
            . "</pre>"
        );
    }

    /**
     * For when the teacher, students and guardian were already created by
     * hand (Staff -> Add Staff, Student -> Add Student, etc.) instead of by
     * either tool above. Creates nothing about the people themselves —
     * finds the most recently added teacher, reads which class/section/
     * subject they were actually assigned to teach (Academic -> Subject
     * Assign), finds the two students really enrolled in that class and
     * section, and builds the academic content around exactly those real
     * records: the skill, the homework, one student scoring full marks and
     * the other below average on it, the Hub/Building, and the Mission.
     * Never touches the guardian — whatever was already linked stays as is.
     */
    public function buildMathsDemoAroundExisting(string $key, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $teacher = Staff::latest('id')->first();
        if (!$teacher) {
            return response('No teacher exists yet — create one first via Staff -> Add Staff, then revisit this URL.', 422);
        }

        $assignChild = \App\Models\Academic\SubjectAssignChildren::where('staff_id', $teacher->id)
            ->with(['subjectAssign', 'subject'])
            ->latest('id')
            ->first();

        if (!$assignChild || !$assignChild->subjectAssign) {
            return response("Found the teacher ({$teacher->first_name} {$teacher->last_name}), but they aren't assigned to teach any class/section/subject yet — set that up via Academic -> Subject Assign first.", 422);
        }

        $subject = $assignChild->subject;
        $class   = Classes::find($assignChild->subjectAssign->classes_id);
        $section = Section::find($assignChild->subjectAssign->section_id);

        if (!$subject || !$class) {
            return response('Found the teacher\'s assignment, but the subject or class it points to no longer exists.', 422);
        }

        $enrolled = SessionClassStudent::where('session_id', setting('session'))
            ->where('classes_id', $class->id)
            ->when($section, fn ($q) => $q->where('section_id', $section->id), fn ($q) => $q->whereNull('section_id'))
            ->with('student')
            ->orderBy('student_id')
            ->get()
            ->pluck('student')
            ->filter()
            ->values();

        if ($enrolled->count() < 2) {
            return response("Found {$teacher->first_name}'s class ({$class->name}" . ($section ? "/{$section->name}" : '') . "), but only {$enrolled->count()} student(s) are enrolled there — need at least 2.", 422);
        }

        $students = ['top' => $enrolled[0], 'below' => $enrolled[1]];
        $suffix   = now()->format('YmdHis');

        // ---------------------------------------------------------------
        // The Skill, the Homework + questions, the two scored submissions,
        // the Hub/Building, and the Mission — same content as the other two
        // tools, built around these real, already-existing records.
        // ---------------------------------------------------------------
        $skill = Skill::create([
            'subject_id'  => $subject->id,
            'classes_id'  => $class->id,
            'title'       => 'Addition of numbers between 100 and thousands',
            'slug'        => 'addition-100-to-thousands-' . $suffix,
            'description' => 'Term 1 · Unit 1: Numbers · Module 1: Addition · Lesson 1',
            'sort_order'  => 0,
            'status'      => 1,
        ]);

        $homeworkId = DB::table('homework')->insertGetId([
            'session_id'      => setting('session'),
            'classes_id'      => $class->id,
            'section_id'      => $section->id ?? null,
            'subject_id'      => $subject->id,
            'title'           => 'Addition of Numbers Between 100 and Thousands',
            'topic'           => 'Unit 1: Numbers · Module 1: Addition · Lesson 1',
            'task_type'       => 'quiz',
            'date'            => now()->format('Y-m-d'),
            'submission_date' => now()->addDays(7)->format('Y-m-d'),
            'marks'           => 5,
            'description'     => 'Practice adding three- and four-digit numbers. Five questions, one mark each.',
            'status'          => 1,
            'created_by'      => $teacher->user_id ?? null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $questionDefs = [
            ['q' => '245 + 378 = ?', 'opts' => ['613', '623', '633', '643'], 'correct' => '623', 'difficulty' => 1,
                'hint' => 'Add the ones first, then the tens, then the hundreds.', 'explanation' => '245 + 378: 5+8=13 (write 3, carry 1); 4+7+1=12 (write 2, carry 1); 2+3+1=6 → 623.'],
            ['q' => '512 + 289 = ?', 'opts' => ['791', '801', '811', '701'], 'correct' => '801', 'difficulty' => 1,
                'hint' => 'Watch for carrying when the ones add up past 9.', 'explanation' => '512 + 289: 2+9=11 (write 1, carry 1); 1+8+1=10 (write 0, carry 1); 5+2+1=8 → 801.'],
            ['q' => '674 + 158 = ?', 'opts' => ['822', '832', '842', '852'], 'correct' => '832', 'difficulty' => 2,
                'hint' => 'Line the digits up by place value before adding.', 'explanation' => '674 + 158: 4+8=12 (write 2, carry 1); 7+5+1=13 (write 3, carry 1); 6+1+1=8 → 832.'],
            ['q' => '999 + 1 = ?', 'opts' => ['1000', '990', '1010', '909'], 'correct' => '1000', 'difficulty' => 2,
                'hint' => 'What happens when every column carries at once?', 'explanation' => '999 + 1 carries all the way through: 9+1=10, 9+1(carry)=10, 9+1(carry)=10, plus the final carry → 1000.'],
            ['q' => '356 + 647 = ?', 'opts' => ['993', '1003', '1013', '903'], 'correct' => '1003', 'difficulty' => 3,
                'hint' => 'This one crosses into four digits — don\'t forget the extra carry.', 'explanation' => '356 + 647: 6+7=13 (write 3, carry 1); 5+4+1=10 (write 0, carry 1); 3+6+1=10 → 1003.'],
        ];

        $questionIds = [];
        foreach ($questionDefs as $qd) {
            $questionIds[] = DB::table('homework_quiz_questions')->insertGetId([
                'homework_id'     => $homeworkId,
                'question'        => $qd['q'],
                'option_a'        => $qd['opts'][0],
                'option_b'        => $qd['opts'][1],
                'option_c'        => $qd['opts'][2],
                'option_d'        => $qd['opts'][3],
                'correct_answer'  => $qd['correct'],
                'hint'            => $qd['hint'],
                'explanation'     => $qd['explanation'],
                'skill_id'        => $skill->id,
                'difficulty'      => $qd['difficulty'],
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        $submissions = [
            'top'   => [true, true, true, true, true],
            'below' => [true, false, false, true, false],
        ];

        foreach ($submissions as $tag => $correctness) {
            $student = $students[$tag];

            // Skip cleanly if this student already has a submission for
            // this exact homework (only possible if this URL is revisited
            // after already succeeding once) rather than erroring on the
            // unique-key constraint.
            if (DB::table('homework_students')->where('homework_id', $homeworkId)->where('student_id', $student->id)->exists()) {
                continue;
            }

            $earned = 0;

            foreach ($questionIds as $i => $qId) {
                $isCorrect = $correctness[$i];
                $qd        = $questionDefs[$i];
                $selected  = $isCorrect ? $qd['correct'] : collect($qd['opts'])->first(fn ($o) => $o !== $qd['correct']);

                DB::table('homework_quiz_answers')->insert([
                    'homework_id'     => $homeworkId,
                    'student_id'      => $student->id,
                    'question_id'     => $qId,
                    'selected_answer' => $selected,
                    'is_correct'      => $isCorrect ? 1 : 0,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                if ($isCorrect) {
                    $earned += 1;
                }

                $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skill->id, [
                    'correct' => $isCorrect, 'source' => 'homework_quiz',
                ]);
            }

            DB::table('homework_students')->insert([
                'student_id'  => $student->id,
                'homework_id' => $homeworkId,
                'homework'    => null,
                'marks'       => $earned,
                'date'        => now()->format('Y-m-d'),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $events->markTodayActive($student->id);
        }

        $hub = AvatarItem::create([
            'category' => 'hub', 'name' => 'Math Quest', 'price_coins' => 0, 'sort_order' => 0, 'status' => 1,
            'pos_x' => 50, 'pos_y' => 50, 'scale' => 16, 'rotation' => 0,
        ]);
        $building = AvatarItem::create([
            'category' => 'building', 'parent_id' => $hub->id, 'name' => 'Addition Tower', 'price_coins' => 0, 'sort_order' => 0, 'status' => 1,
            'pos_x' => 50, 'pos_y' => 60, 'scale' => 9, 'rotation' => 0,
        ]);

        Mission::create([
            'hub_id'       => $hub->id,
            'building_id'  => $building->id,
            'theme'        => 'treasure',
            'character'    => 'kea',
            'title'        => "The Sunken Chest of Sandy Cove",
            'intro_line'   => "Ahoy! An old sailor's map washed up on the shore, its numbers smudged by salt water. Kea thinks you're just the explorer who can add up the clues and find the chest!",
            'clue_lines'   => [
                'The map shows the ship left port at 245 paces from the lighthouse, then sailed on 378 more — how far from the lighthouse is that in total?',
                'From there, add 289 paces to reach Gull Rock.',
                'From Gull Rock, add 158 paces more to reach the sandbank.',
                "One tricky stretch: add just 1 pace and the count rolls over completely — that's where the tide line is.",
                'The final leg: add 647 paces from the tide line — that\'s exactly where X marks the spot.',
            ],
            'ending_line'  => 'You found it! The Sunken Chest of Sandy Cove creaks open, spilling out golden coins. Kea cheers — every one of those numbers led you exactly where you needed to go.',
            'reward_note'  => 'Unlocks: Addition Tower in Math Quest',
            'linkable_type' => 'homework',
            'linkable_id'   => $homeworkId,
            'sort_order'   => 0,
            'status'       => 1,
        ]);

        $topName   = trim($students['top']->first_name . ' ' . $students['top']->last_name);
        $belowName = trim($students['below']->first_name . ' ' . $students['below']->last_name);

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Built around what you already created:\n"
            . "  Teacher: {$teacher->first_name} {$teacher->last_name} ({$teacher->email})\n"
            . "  Class / Section / Subject: {$class->name}" . ($section ? " / {$section->name}" : '') . " / {$subject->name}\n"
            . "  Students: {$topName}, {$belowName}\n\n"
            . "Homework: \"Addition of Numbers Between 100 and Thousands\" (5 questions, 1 mark each)\n"
            . "  - {$topName} scored 5/5 (100%) -> mission complete, Addition Tower unlocked.\n"
            . "  - {$belowName} scored 2/5 (40%) -> mission still locked, clues partly revealed.\n"
            . "  (First-enrolled student got full marks, the other got below average — swap their\n"
            . "   logins if you wanted it the other way around.)\n\n"
            . "Mission: \"The Sunken Chest of Sandy Cove\" (Treasure Hunt theme) — Website Setup -> Missions\n"
            . "Hub: \"Math Quest\" and Building: \"Addition Tower\" — Website Setup -> Avatar Gallery\n"
            . "  Both need a picture uploaded before they're visible on the island banner (no art was made up for this).\n\n"
            . "Log in as either student (their existing password) and open My Learning Island to see the difference."
            . "</pre>"
        );
    }

    /**
     * One-off: website fix list items H5 (wrong social accounts) and H7
     * (missing phone number). Updates the Instagram link to the new
     * brainova.bc handle, adds a TikTok row for the same handle (there
     * wasn't one before), and sets the public phone number. Deliberately
     * leaves Facebook alone — the fix list flags which Facebook account is
     * official as still undecided (D1) — and doesn't add YouTube, since
     * the channel hasn't been renamed yet per the fix list's own note.
     * Safe to re-visit: it updates in place rather than duplicating rows.
     */
    public function fixSocialAndContactInfo(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $section = \App\Models\WebsiteSetup\PageSections::where('key', 'social_links')->first();
        if ($section) {
            $links = $section->data ?? [];

            $foundInstagram = false;
            $foundTiktok    = false;

            foreach ($links as $i => $link) {
                if (strcasecmp($link['name'] ?? '', 'Instagram') === 0) {
                    $links[$i]['link'] = 'https://www.instagram.com/brainova.bc';
                    $foundInstagram = true;
                }
                if (strcasecmp($link['name'] ?? '', 'TikTok') === 0) {
                    $links[$i]['link'] = 'https://www.tiktok.com/@brainova.bc';
                    $foundTiktok = true;
                }
            }

            if (!$foundInstagram) {
                $links[] = ['name' => 'Instagram', 'icon' => 'fab fa-instagram', 'link' => 'https://www.instagram.com/brainova.bc'];
            }
            if (!$foundTiktok) {
                $links[] = ['name' => 'TikTok', 'icon' => 'fab fa-tiktok', 'link' => 'https://www.tiktok.com/@brainova.bc'];
            }

            $section->data = $links;
            $section->save();
            $report[] = 'Instagram and TikTok now point to brainova.bc (' . count($links) . ' social links total). Facebook left untouched — D1 not yet settled.';
        } else {
            $report[] = 'No social_links section found to update — check Website Setup -> Sections.';
        }

        $phoneSetting = \App\Models\Setting::where('name', 'phone')->first();
        if ($phoneSetting) {
            $phoneSetting->value = '+92 325 2202555';
        } else {
            $phoneSetting        = new \App\Models\Setting();
            $phoneSetting->name  = 'phone';
            $phoneSetting->value = '+92 325 2202555';
        }
        $phoneSetting->save();
        $report[] = 'Phone number set to +92 325 2202555 (shown in header/footer/contact via setting("phone")).';

        $emailSetting = \App\Models\Setting::where('name', 'email')->first();
        if ($emailSetting) {
            $emailSetting->value = 'admin@brainovaschool.com';
        } else {
            $emailSetting        = new \App\Models\Setting();
            $emailSetting->name  = 'email';
            $emailSetting->value = 'admin@brainovaschool.com';
        }
        $emailSetting->save();
        $report[] = 'Header email set to admin@brainovaschool.com (setting("email")).';

        $emailCardsUpdated = \App\Models\ContactInfoTranslate::where('address', 'like', '%@%')->update([
            'address' => 'admin@brainovaschool.com',
        ]);
        $report[] = "Contact page email card(s) updated to admin@brainovaschool.com ({$emailCardsUpdated} row(s) across all languages).";

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . implode("\n", $report)
            . "\n\nStill open: which Facebook page is official (D1) — needs your decision before I can fix that link."
            . "</pre>"
        );
    }

    /** One-off: builds a full test fixture for the Phase 1 learning-engine
     *  work — 3 skills, a real graded exam (visible in Online Examination →
     *  Question Bank / Online Exam like any other), and enough additional
     *  practice history (via the same LearningEventRepository::record() every
     *  real grading action uses) to show all four mastery states on the
     *  dashboard. Finds the most recently created demo student. Safe to
     *  re-visit — reuses existing rows by name instead of duplicating them. */
    public function seedDemoExam(string $key, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $classSection = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();
        if (!$classSection) {
            return response('The demo student has no class/section assignment yet.', 422);
        }

        $subject = Subject::first();
        if (!$subject) {
            return response('No subject exists yet — create at least one Subject (Academic → Subjects) first.', 422);
        }

        $skillA = Skill::firstOrCreate(
            ['title' => 'Two-Digit Addition', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-two-digit-addition-' . $classSection->classes_id, 'description' => 'Add two two-digit numbers with regrouping.', 'sort_order' => 1, 'status' => 1]
        );
        $skillB = Skill::firstOrCreate(
            ['title' => 'Fractions Basics', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-fractions-basics-' . $classSection->classes_id, 'description' => 'Identify and compare simple fractions.', 'sort_order' => 2, 'status' => 1]
        );
        Skill::firstOrCreate(
            ['title' => 'Multiplication Tables', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-multiplication-tables-' . $classSection->classes_id, 'description' => 'Recall multiplication facts up to 12x12.', 'sort_order' => 3, 'status' => 1]
        );

        $group = QuestionGroup::firstOrCreate(
            ['name' => 'Demo Skill Test', 'session_id' => setting('session')],
            ['status' => 1]
        );

        $q1 = QuestionBank::firstOrCreate(
            ['question' => 'True or False: 27 + 15 = 42', 'question_group_id' => $group->id],
            ['session_id' => setting('session'), 'skill_id' => $skillA->id, 'type' => 3, 'answer' => 1, 'mark' => 10, 'status' => 1]
        );

        $q2 = QuestionBank::firstOrCreate(
            ['question' => 'What is 1/2 + 1/4?', 'question_group_id' => $group->id],
            ['session_id' => setting('session'), 'skill_id' => $skillB->id, 'type' => 1, 'total_option' => 4, 'answer' => '3/4', 'mark' => 10, 'status' => 1]
        );
        if ($q2->wasRecentlyCreated) {
            foreach (['3/4', '1/6', '2/6', '1/2'] as $option) {
                QuestionBankChildren::create(['question_bank_id' => $q2->id, 'option' => $option]);
            }
        }

        $exam = OnlineExam::firstOrCreate(
            ['name' => 'Demo Skill Test', 'classes_id' => $classSection->classes_id, 'section_id' => $classSection->section_id],
            [
                'session_id'        => setting('session'),
                'subject_id'        => $subject->id,
                'total_mark'        => 20,
                'start'             => now()->subDay(),
                'end'               => now()->addDay(),
                'published'         => now()->subHour(),
                'question_group_id' => $group->id,
                'status'            => 1,
            ]
        );

        OnlineExamChildrenQuestions::firstOrCreate(['online_exam_id' => $exam->id, 'question_bank_id' => $q1->id]);
        OnlineExamChildrenQuestions::firstOrCreate(['online_exam_id' => $exam->id, 'question_bank_id' => $q2->id]);
        OnlineExamChildrenStudents::firstOrCreate(['online_exam_id' => $exam->id, 'student_id' => $student->id]);

        // A real submitted + graded attempt — right answer on Q1, wrong on Q2 —
        // visible and re-gradeable in the admin UI like any other exam.
        $answer = Answer::firstOrCreate(
            ['online_exam_id' => $exam->id, 'student_id' => $student->id],
            ['result' => 10]
        );
        $ac1 = AnswerChildren::firstOrCreate(
            ['answer_id' => $answer->id, 'question_bank_id' => $q1->id],
            ['answer' => '1', 'evaluation_mark' => 10]
        );
        $ac2 = AnswerChildren::firstOrCreate(
            ['answer_id' => $answer->id, 'question_bank_id' => $q2->id],
            ['answer' => '1/6', 'evaluation_mark' => 0]
        );

        if ($ac1->wasRecentlyCreated) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillA->id, ['correct' => true, 'source' => 'online_exam']);
        }
        if ($ac2->wasRecentlyCreated) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillB->id, ['correct' => false, 'source' => 'online_exam']);
        }

        // Extra practice history so the dashboard shows every mastery state,
        // not just "developing" — same record() call any real grading uses.
        if ($ac1->wasRecentlyCreated) {
            for ($i = 0; $i < 8; $i++) {
                $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillA->id, ['correct' => $i !== 3, 'source' => 'demo_seed']);
            }
        }
        if ($ac2->wasRecentlyCreated) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillB->id, ['correct' => false, 'source' => 'demo_seed']);
        }

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Demo exam fixture ready for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . "Skills created: Two-Digit Addition, Fractions Basics, Multiplication Tables\n"
            . "Online Exam: \"Demo Skill Test\" — published, assigned, one attempt submitted and graded.\n\n"
            . "Expected dashboard state:\n"
            . "  Two-Digit Addition  -> advanced (won't appear in \"what's next\")\n"
            . "  Fractions Basics    -> developing, appears in \"Let's Investigate\"\n"
            . "  Multiplication Tables -> not started, appears in \"what's next\"\n\n"
            . "Also visible in the admin panel under Online Examination -> Question Bank / Online Exam,\n"
            . "so you can re-grade it by hand there too if you want to see that flow."
            . "</pre>"
        );
    }

    /** One-off: seeds Phase 2 demo data for the latest demo student — three
     *  skills in different Mistake Bank recovery stages, plus one mastered
     *  skill with its spaced review deliberately backdated to "overdue" —
     *  so every Phase 2 feature is visible on the dashboard at once instead
     *  of manually grading through each one or waiting a real week for a
     *  review to come due. Safe to re-visit; each skill seeds independently
     *  and skips itself if it's already there. */
    public function seedPhase2Demo(string $key, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $classSection = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();
        if (!$classSection) {
            return response('The demo student has no class/section assignment yet.', 422);
        }

        $subject = Subject::first();
        if (!$subject) {
            return response('No subject exists yet — create at least one Subject first.', 422);
        }

        $skillNeedsPractice = Skill::firstOrCreate(
            ['title' => 'Subtraction With Borrowing', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-subtraction-borrowing-' . $classSection->classes_id, 'description' => 'Subtract two numbers that require regrouping.', 'sort_order' => 4, 'status' => 1]
        );
        $skillFirstRecovery = Skill::firstOrCreate(
            ['title' => 'Place Value', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-place-value-' . $classSection->classes_id, 'description' => 'Identify the value of a digit by its position.', 'sort_order' => 5, 'status' => 1]
        );
        $skillSecondRecovery = Skill::firstOrCreate(
            ['title' => 'Number Patterns', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-number-patterns-' . $classSection->classes_id, 'description' => 'Continue a sequence by identifying its rule.', 'sort_order' => 6, 'status' => 1]
        );
        $skillDueForReview = Skill::firstOrCreate(
            ['title' => 'Telling Time', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-telling-time-' . $classSection->classes_id, 'description' => 'Read an analogue clock to the nearest five minutes.', 'sort_order' => 7, 'status' => 1]
        );
        $skillStruggling = Skill::firstOrCreate(
            ['title' => 'Multiplication Facts', 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
            ['slug' => 'demo-multiplication-facts-' . $classSection->classes_id, 'description' => 'Recall multiplication facts up to 10x10 from memory.', 'sort_order' => 8, 'status' => 1]
        );

        // Each skill seeds independently — re-visiting this page only fills
        // in whatever hasn't been seeded yet, instead of an all-or-nothing
        // guard that would block new skills added here later.
        $seeded = fn ($skillId) => LearningEvent::where('student_id', $student->id)->where('skill_id', $skillId)->exists();

        // Seeded in this order (Second recovery skill first, "needs practice"
        // last) so the most urgent one — a fresh, unrecovered mistake — is
        // also the most RECENT event, making it the one the "Next Best
        // Action" card picks out automatically.
        if (!$seeded($skillSecondRecovery->id)) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillSecondRecovery->id, ['correct' => false, 'source' => 'demo_seed']);
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillSecondRecovery->id, ['correct' => true, 'source' => 'demo_seed']);
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillSecondRecovery->id, ['correct' => true, 'source' => 'demo_seed']);
        }

        if (!$seeded($skillFirstRecovery->id)) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillFirstRecovery->id, ['correct' => false, 'source' => 'demo_seed']);
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillFirstRecovery->id, ['correct' => true, 'source' => 'demo_seed']);
        }

        if (!$seeded($skillNeedsPractice->id)) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillNeedsPractice->id, ['correct' => false, 'source' => 'demo_seed']);
        }

        // Telling Time: 8 correct answers reaches Advanced through the same
        // record() path real grading uses, which schedules its first spaced
        // review 7 days out. Backdating next_review_at is the one thing we
        // can't do through record() (it always schedules from "now") — done
        // directly here so "Refresh Time" has something to show immediately
        // instead of waiting a real week.
        if (!$seeded($skillDueForReview->id)) {
            for ($i = 0; $i < 8; $i++) {
                $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillDueForReview->id, ['correct' => true, 'source' => 'demo_seed']);
            }
            \App\Models\LearningEngine\StudentSkillMastery::where('student_id', $student->id)
                ->where('skill_id', $skillDueForReview->id)
                ->update(['next_review_at' => now()->subDays(3)]);
        }

        // Multiplication Facts: 4 attempts, 1 correct (25% accuracy) — crosses
        // the Silent Struggle Detector's threshold (3+ attempts, under 40%).
        // Seeded last so it's also the most recently practiced, making it the
        // one "Your Next Best Action" picks out.
        if (!$seeded($skillStruggling->id)) {
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillStruggling->id, ['correct' => false, 'source' => 'demo_seed']);
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillStruggling->id, ['correct' => true, 'source' => 'demo_seed']);
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillStruggling->id, ['correct' => false, 'source' => 'demo_seed']);
            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillStruggling->id, ['correct' => false, 'source' => 'demo_seed']);
        }

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Phase 2 demo data ready for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . "Subtraction With Borrowing -> Needs practice   (fresh miss, no recovery yet)\n"
            . "Place Value                -> First recovery    (one correct since the last miss)\n"
            . "Number Patterns             -> Second recovery   (two correct in a row since the last miss)\n"
            . "Telling Time                -> Advanced, review overdue by 3 days (backdated for testing)\n"
            . "Multiplication Facts        -> Struggling (4 attempts, 25% correct)\n\n"
            . "Expected on the dashboard:\n"
            . "  \"Kea noticed...\" (Your Next Best Action, purple card) -> Multiplication Facts\n"
            . "  \"Let's Investigate\" -> Subtraction With Borrowing (Needs practice), Place Value (First recovery), Number Patterns (Second recovery)\n"
            . "  Also check /skill-mastery-report as the demo teacher -> this student now shows 1 under \"Possible Struggle\"\n"
            . "  Also check the demo parent's dashboard -> \"Good News This Week\" should mention Telling Time mastered + correct answers this week\n"
            . "  \"Refresh Time\" -> Telling Time (mastered, review overdue)\n"
            . "</pre>"
        );
    }

    /** One-off: backfills a simple 5 XP per pre-existing correct answer (the
     *  XP column didn't exist when those were logged, so they'd otherwise
     *  show as 0 forever), then seeds two fresh skills mastered cleanly so
     *  Brain Level and the Knowledge Tree have something real to show beyond
     *  Level 1 / Seed. Safe to re-visit — backfill only touches xp=0 rows,
     *  and the fresh skills seed independently like the rest of Phase 2/3. */
    public function seedPhase3Demo(string $key, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        // Simple backfill: 5 XP per correct answer logged before the XP
        // column existed. Deliberately skips the recovery/mastery bonuses
        // here (replaying exact historical order to know which of those
        // applied isn't worth the complexity for a backfill) — the fresh
        // skills below demonstrate those bonuses properly instead.
        $backfilled = LearningEvent::where('student_id', $student->id)
            ->where('event_type', LearningEventRepository::EVENT_ANSWER_SUBMITTED)
            ->where('xp', 0)
            ->where('payload->correct', true)
            ->update(['xp' => 5]);

        $classSection = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();
        $subject = Subject::first();

        $freshlySeeded = [];
        if ($classSection && $subject) {
            $seeded = fn ($skillId) => LearningEvent::where('student_id', $student->id)->where('skill_id', $skillId)->exists();

            foreach (['Long Division' => 9, 'Reading Comprehension' => 10] as $title => $sortOrder) {
                $skill = Skill::firstOrCreate(
                    ['title' => $title, 'classes_id' => $classSection->classes_id, 'subject_id' => $subject->id],
                    ['slug' => 'demo-' . \Illuminate\Support\Str::slug($title) . '-' . $classSection->classes_id, 'sort_order' => $sortOrder, 'status' => 1]
                );

                if (!$seeded($skill->id)) {
                    for ($i = 0; $i < 8; $i++) {
                        $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skill->id, ['correct' => true, 'source' => 'demo_seed']);
                    }
                    $freshlySeeded[] = $title;
                }
            }
        }

        // Personal Best compares this week's accuracy to last week's, but
        // everything seeded so far happened today — there's no "last week"
        // to compare against yet. Backdated raw rows purely for that
        // comparison (mastery/XP untouched — these bypass record() on
        // purpose) so the feature has something to show without waiting a
        // real week. 7 correct / 3 wrong = 70% last week, for a real student
        // to beat. Eloquent overwrites created_at on create() regardless of
        // what's passed, so the rows are inserted first, then backdated via
        // a plain query-builder update (which doesn't touch timestamps).
        $personalBestBackfilled = false;
        if ($classSection) {
            $anySkill = Skill::where('classes_id', $classSection->classes_id)->first();
            if ($anySkill && !LearningEvent::where('student_id', $student->id)->where('created_at', '<', now()->startOfWeek())->exists()) {
                $ids = [];
                for ($i = 0; $i < 10; $i++) {
                    $ids[] = LearningEvent::create([
                        'student_id' => $student->id,
                        'skill_id'   => $anySkill->id,
                        'event_type' => LearningEventRepository::EVENT_ANSWER_SUBMITTED,
                        'payload'    => ['correct' => $i < 7, 'source' => 'demo_seed'],
                        'xp'         => $i < 7 ? 5 : 0,
                    ])->id;
                }
                $lastWeek = now()->subWeek()->startOfWeek()->addDays(2);
                LearningEvent::whereIn('id', $ids)->update(['created_at' => $lastWeek, 'updated_at' => $lastWeek]);
                $personalBestBackfilled = true;
            }
        }

        $totalXp = $events->totalXp($student->id);

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Phase 3 demo data ready for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . "Backfilled XP on {$backfilled} pre-existing correct answers (5 XP each)\n"
            . (count($freshlySeeded) ? 'Freshly mastered: ' . implode(', ', $freshlySeeded) . " (8/8 correct each — 40 base + 50 mastery bonus = 90 XP apiece)\n" : "Long Division / Reading Comprehension already seeded — skipped\n")
            . "\nTotal XP now: {$totalXp}\n\n"
            . ($personalBestBackfilled ? "Backdated 10 answers to last week (7 correct = 70%) so Personal Best has something to compare against\n" : "Personal Best baseline already present — skipped\n")
            . "\nExpected on the dashboard:\n"
            . "  Brain Level badge (top of hero) and the Knowledge Tree tile (first stat tile)\n"
            . "  should both reflect this XP total — reload and check the numbers moved.\n"
            . "  Badges section should show a Bronze " . ($subject->name ?? 'subject') . " Explorer (4 skills mastered in one subject)\n"
            . "  Personal Best should show Last Week 70% -> This Week (your real accuracy today)\n"
            . "</pre>"
        );
    }

    /** One-off: seeds a demo Quiz (skill-tagged questions, submitted and
     *  graded), a demo Project, and a demo Assignment — all graded with real
     *  marks — for the latest demo student, created by the latest demo
     *  teacher. The quiz submission goes through the exact same skill-event
     *  recording the real student-facing quiz submit uses, so Brain Level,
     *  Badges, Mistake Bank etc. all pick it up like any other source. Safe
     *  to re-visit — each piece checks for its own existing title first. */
    public function seedHomeworkDemo(string $key, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $classSection = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();
        if (!$classSection) {
            return response('The demo student has no class/section assignment yet.', 422);
        }

        $subject = Subject::first();
        if (!$subject) {
            return response('No subject exists yet — create at least one Subject first.', 422);
        }

        $teacher   = Staff::where('email', 'like', 'demo.teacher.%')->latest('id')->first();
        $createdBy = $teacher->user_id ?? null;
        $sessionId = setting('session');
        $today     = now()->format('Y-m-d');

        $skillA = Skill::where('title', 'Two-Digit Addition')->where('classes_id', $classSection->classes_id)->first();
        $skillB = Skill::where('title', 'Fractions Basics')->where('classes_id', $classSection->classes_id)->first();

        $report = [];

        // ---- Quiz ----
        $quizId = DB::table('homework')->where('title', 'Demo Math Quiz')->where('classes_id', $classSection->classes_id)->value('id');
        if (!$quizId) {
            $quizId = DB::table('homework')->insertGetId([
                'session_id'      => $sessionId,
                'classes_id'      => $classSection->classes_id,
                'section_id'      => $classSection->section_id,
                'subject_id'      => $subject->id,
                'title'           => 'Demo Math Quiz',
                'topic'           => 'Addition & Fractions',
                'task_type'       => 'quiz',
                'date'            => $today,
                'submission_date' => now()->addDays(3)->format('Y-m-d'),
                'marks'           => 30,
                'description'     => 'A short demo quiz covering two skills, for testing the homework-to-skill integration.',
                'status'          => 1,
                'created_by'      => $createdBy,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $skillAId = optional($skillA)->id;
            $skillBId = optional($skillB)->id;

            $questions = [
                ['question' => 'What is 27 + 15?', 'option_a' => '42', 'option_b' => '32', 'option_c' => '45', 'option_d' => '52', 'correct_answer' => 'A', 'skill_id' => $skillAId],
                ['question' => 'What is 48 + 36?', 'option_a' => '74', 'option_b' => '84', 'option_c' => '94', 'option_d' => '64', 'correct_answer' => 'B', 'skill_id' => $skillAId],
                ['question' => 'What is 1/2 + 1/4?', 'option_a' => '1/6', 'option_b' => '2/6', 'option_c' => '3/4', 'option_d' => '1/2', 'correct_answer' => 'C', 'skill_id' => $skillBId],
                ['question' => 'Which country has the most population?', 'option_a' => 'USA', 'option_b' => 'India', 'option_c' => 'Brazil', 'option_d' => 'Russia', 'correct_answer' => 'B', 'skill_id' => null],
            ];

            $questionIds = [];
            foreach ($questions as $q) {
                $questionIds[] = DB::table('homework_quiz_questions')->insertGetId([
                    'homework_id'    => $quizId,
                    'skill_id'       => $q['skill_id'],
                    'question'       => $q['question'],
                    'option_a'       => $q['option_a'],
                    'option_b'       => $q['option_b'],
                    'option_c'       => $q['option_c'],
                    'option_d'       => $q['option_d'],
                    'correct_answer' => $q['correct_answer'],
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            }

            // Simulate the student submitting — 3 of 4 correct — through the
            // exact same steps submitInteractiveQuiz() takes: grade, insert
            // homework_students + homework_quiz_answers, then record skill
            // events only after that "submission" is in.
            $studentAnswers = ['A', 'B', 'C', 'D']; // question 4 wrong on purpose
            $earnedMarks    = 0;
            $marksPerQ      = 30 / count($questions);
            $answerRows     = [];
            $skillEvents    = [];

            foreach ($questions as $i => $q) {
                $isCorrect = strtoupper($studentAnswers[$i]) === strtoupper($q['correct_answer']);
                if ($isCorrect) {
                    $earnedMarks += $marksPerQ;
                }
                $answerRows[] = [
                    'homework_id'     => $quizId,
                    'student_id'      => $student->id,
                    'question_id'     => $questionIds[$i],
                    'selected_answer' => $studentAnswers[$i],
                    'is_correct'      => $isCorrect ? 1 : 0,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
                if ($q['skill_id']) {
                    $skillEvents[] = ['skill_id' => $q['skill_id'], 'correct' => $isCorrect];
                }
            }

            DB::table('homework_students')->insert([
                'student_id'  => $student->id,
                'homework_id' => $quizId,
                'homework'    => null,
                'marks'       => round($earnedMarks, 2),
                'date'        => $today,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            DB::table('homework_quiz_answers')->insert($answerRows);

            foreach ($skillEvents as $event) {
                $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $event['skill_id'], ['correct' => $event['correct'], 'source' => 'homework_quiz']);
            }

            $report[] = "Demo Math Quiz: 4 questions (2 tagged with skills), submitted 3/4 correct, {$earnedMarks}/30 marks";
        } else {
            $report[] = "Demo Math Quiz already exists — skipped";
        }

        // ---- Project ----
        $projectId = DB::table('homework')->where('title', 'Demo Science Project')->where('classes_id', $classSection->classes_id)->value('id');
        if (!$projectId) {
            $projectId = DB::table('homework')->insertGetId([
                'session_id'      => $sessionId,
                'classes_id'      => $classSection->classes_id,
                'section_id'      => $classSection->section_id,
                'subject_id'      => $subject->id,
                'title'           => 'Demo Science Project',
                'topic'           => 'Water Cycle Model',
                'task_type'       => 'project',
                'date'            => $today,
                'submission_date' => now()->addDays(7)->format('Y-m-d'),
                'marks'           => 50,
                'description'     => 'Build a simple water-cycle model and explain each stage.',
                'status'          => 1,
                'created_by'      => $createdBy,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            DB::table('homework_students')->insert([
                'student_id'  => $student->id,
                'homework_id' => $projectId,
                'homework'    => null,
                'marks'       => 42,
                'date'        => $today,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $report[] = "Demo Science Project: graded 42/50 marks";
        } else {
            $report[] = "Demo Science Project already exists — skipped";
        }

        // ---- Assignment ----
        $assignmentId = DB::table('homework')->where('title', 'Demo Reading Assignment')->where('classes_id', $classSection->classes_id)->value('id');
        if (!$assignmentId) {
            $assignmentId = DB::table('homework')->insertGetId([
                'session_id'      => $sessionId,
                'classes_id'      => $classSection->classes_id,
                'section_id'      => $classSection->section_id,
                'subject_id'      => $subject->id,
                'title'           => 'Demo Reading Assignment',
                'topic'           => 'Chapter 4 Summary',
                'task_type'       => 'assignment',
                'date'            => $today,
                'submission_date' => now()->addDays(2)->format('Y-m-d'),
                'marks'           => 20,
                'description'     => 'Write a one-page summary of chapter 4.',
                'status'          => 1,
                'created_by'      => $createdBy,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            DB::table('homework_students')->insert([
                'student_id'  => $student->id,
                'homework_id' => $assignmentId,
                'homework'    => null,
                'marks'       => 18,
                'date'        => $today,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $report[] = "Demo Reading Assignment: graded 18/20 marks";
        } else {
            $report[] = "Demo Reading Assignment already exists — skipped";
        }

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Homework demo data for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . implode("\n", $report) . "\n\n"
            . "Check as the demo TEACHER: Homework & Tasks -> should show 3 new tasks (quiz/project/assignment) with real marks,\n"
            . "  and \"View Questions\" on Demo Math Quiz should show the Skill column already tagged on 2 of 4 questions.\n"
            . "Check as the demo STUDENT: dashboard should reflect the quiz's 2 tagged skills in mastery/XP —\n"
            . "  Two-Digit Addition and Fractions Basics both got one more real attempt each from this quiz.\n"
            . "</pre>"
        );
    }

    /** One-off: prints the exact numbers HomeworkRepository::index() and the
     *  dashboard's marks query use, side by side with what the seeded
     *  homework rows actually have — so a mismatch (class/section/session)
     *  is visible directly instead of guessed at. Read-only, changes nothing. */
    public function inspectHomeworkDemo(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found.', 422);
        }

        $scs = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();

        $rows = DB::table('homework')
            ->where('title', 'like', 'Demo %')
            ->select('id', 'title', 'classes_id', 'section_id', 'subject_id', 'session_id', 'status', 'task_type')
            ->get();

        $homeworkStudentCount = DB::table('homework_students')->where('student_id', $student->id)->count();

        // The exact query StudentPanel\Homework\HomeworkRepository::index() runs.
        $visibleCount = \App\Models\Homework::active()
            ->where('classes_id', @$scs->classes_id)
            ->where('section_id', @$scs->section_id)
            ->where('session_id', setting('session'))
            ->count();

        $lines = [];
        $lines[] = "Demo student: {$student->first_name} {$student->last_name} (student_id {$student->id})";
        $lines[] = "Student's session_class_student -> classes_id: " . (@$scs->classes_id ?? 'MISSING') . ", section_id: " . (@$scs->section_id ?? 'MISSING') . ", session used: " . setting('session');
        $lines[] = '';
        $lines[] = 'Seeded "Demo *" homework rows (' . $rows->count() . ' found):';
        foreach ($rows as $r) {
            $lines[] = "  #{$r->id} \"{$r->title}\" [{$r->task_type}] classes_id={$r->classes_id} section_id={$r->section_id} subject_id={$r->subject_id} session_id={$r->session_id} status={$r->status}";
        }
        $lines[] = '';
        $lines[] = "homework_students rows for this student: {$homeworkStudentCount}";
        $lines[] = '';
        $lines[] = "Homework page's exact query (active + matching classes_id/section_id/session_id) would show: {$visibleCount} row(s)";

        return response('<pre style="font:14px/1.5 monospace;padding:24px">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** One-off: seeds two "Teach Kea" events (one fully understood, one a
     *  genuine attempt) for the latest demo student, so the XP/Brain Level
     *  impact is visible immediately without needing a live Gemini call —
     *  the live "Teach Kea" form on /student-panel-ai-help still needs a
     *  real AI Helper API key configured (Website Setup -> AI Helper) to
     *  work when the demo student actually types into it themselves. */
    public function seedTeachKeaDemo(string $key, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $classSection = SessionClassStudent::where('session_id', setting('session'))
            ->where('student_id', $student->id)
            ->first();
        if (!$classSection) {
            return response('The demo student has no class/section assignment yet.', 422);
        }

        $skill = Skill::where('classes_id', $classSection->classes_id)->orderBy('sort_order')->first();
        if (!$skill) {
            return response('No skills exist yet for the demo student\'s class — visit /db/seed-phase3-demo/' . self::KEY . ' first.', 422);
        }

        $alreadySeeded = LearningEvent::where('student_id', $student->id)
            ->where('event_type', LearningEventRepository::EVENT_TAUGHT_KEA)
            ->exists();

        if (!$alreadySeeded) {
            $events->record($student->id, LearningEventRepository::EVENT_TAUGHT_KEA, $skill->id, [
                'understood' => true,
                'explanation' => "Demo explanation: {$skill->title} is when you break it down step by step and check your answer at the end.",
                'feedback'    => 'Kea says: "You explained the key steps clearly — nice work!"',
                'source'      => 'demo_seed',
            ]);
            $events->record($student->id, LearningEventRepository::EVENT_TAUGHT_KEA, $skill->id, [
                'understood' => false,
                'explanation' => "Demo explanation: {$skill->title} is just something you memorise.",
                'feedback'    => 'Kea says: "Good try, but you missed the main idea — want to have another go?"',
                'source'      => 'demo_seed',
            ]);
        }

        $accounts         = json_decode((string) setting('ai_helper_accounts'), true);
        $apiKeyConfigured = (is_array($accounts) && !empty($accounts)) || (bool) setting('ai_helper_api_key');
        $totalXp          = $events->totalXp($student->id);

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Teach Kea demo data for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . ($alreadySeeded
                ? "Already seeded — skipped (2 Teach Kea events already exist for this student)\n"
                : "Seeded 2 Teach Kea events on skill \"{$skill->title}\": 1 understood (+30 XP), 1 attempt (+10 XP)\n")
            . "\nTotal XP now: {$totalXp}\n\n"
            . "AI Helper API key configured: " . ($apiKeyConfigured ? 'YES' : 'NO — the live Teach Kea form will show an error until one is added in Website Setup -> AI Helper') . "\n\n"
            . "To try it live as the demo student:\n"
            . "  1. Log in as the demo student\n"
            . "  2. Go to AI Study Helper in the student menu (/student-panel-ai-help)\n"
            . "  3. Scroll to \"Teach Kea\", pick a skill, and type an explanation\n"
            . "</pre>"
        );
    }

    /** One-off: backdates one of the demo student's not-yet-mastered skills
     *  so it looks untouched for 6 days, to demonstrate Kea's inactivity
     *  nudge ("You haven't practiced X in N days") without waiting a real
     *  week. Only touches last_practiced_at — attempts/correct counts and
     *  mastery level are untouched, so this can't fake a mastery it didn't
     *  earn. */
    public function seedInactivityNudgeDemo(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $mastery = StudentSkillMastery::where('student_id', $student->id)
            ->where('mastery_level', '!=', 'advanced')
            ->whereNotNull('last_practiced_at')
            ->with('skill')
            ->first();

        if (!$mastery || !$mastery->skill) {
            return response('The demo student has no not-yet-mastered practiced skill to backdate yet — visit /db/seed-phase2-demo/' . self::KEY . ' or /db/seed-phase3-demo/' . self::KEY . ' first.', 422);
        }

        $mastery->last_practiced_at = now()->subDays(6);
        $mastery->save();

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Inactivity nudge demo data for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . "Backdated \"{$mastery->skill->title}\" to look last practiced 6 days ago.\n\n"
            . "Expected: log in as the demo student, go to the dashboard, and tap the Kea avatar —\n"
            . "she should now mention \"{$mastery->skill->title}\" hasn't been practiced in 6 days,\n"
            . "in addition to her usual welcome/Brain Level/next-action lines.\n"
            . "</pre>"
        );
    }

    /** One-off: seeds today's reflection journal entry for the demo student,
     *  so the "Today's Reflection" section on the dashboard shows a filled,
     *  saved state (and its +10 XP) without hand-typing it. Skips silently
     *  if today's entry already exists, matching the repository's own
     *  one-entry-per-day rule — running this twice never double-awards XP. */
    public function seedReflectionDemo(string $key, ReflectionJournalRepository $journal)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $student = Student::where('email', 'like', 'demo.student.%')->latest('id')->first();
        if (!$student) {
            return response('No demo student found yet — visit /db/create-demo-student/' . self::KEY . ' first.', 422);
        }

        $alreadyToday = (bool) $journal->today($student->id);

        $journal->save(
            $student->id,
            'Remembering the steps for long division without mixing up the order.',
            'Writing each step down on paper before doing it in my head helped a lot.'
        );

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "Reflection journal demo data for: {$student->first_name} {$student->last_name} ({$student->email})\n\n"
            . ($alreadyToday
                ? "Today's entry already existed — updated in place, no extra XP (one entry per day, by design)\n"
                : "Saved today's entry — +10 XP\n")
            . "\nExpected on the dashboard: the \"Today's Reflection\" section (below Today's Goals) should show\n"
            . "both answers filled in, with a \"Saved today\" checkmark next to the Save button.\n"
            . "</pre>"
        );
    }

    /** One-off: the big one — 5 students in ONE class, each with a distinct
     *  learning story, all given the SAME quiz/project/assignment by the
     *  same demo teacher, graded with real (simulated) marks. The point is
     *  contrast: log in as each one and the dashboards should look
     *  genuinely different from each other, driven entirely by real
     *  event-log data — nothing hardcoded per dashboard.
     *
     *  The 5 stories:
     *    Aliza Khan   — the star: masters 3 skills, high Brain Level, badge.
     *    Bilal Ahmed  — steady average: partial accuracy, still developing.
     *    Sara Malik   — struggling: repeated wrong answers on one skill,
     *                   trips the Silent Struggle Detector.
     *    Usman Tariq  — comeback story: mastered 2 skills 10 days ago, then
     *                   went quiet — comeback greeting + inactivity nudge.
     *    Zara Iqbal   — brand new: only turned in the assignment so far,
     *                   quiz/project still pending, almost no learning data.
     *
     *  Fully idempotent per student — safe to re-visit; each student is
     *  skipped once they already have any learning event or homework
     *  submission recorded. */
    public function seedFiveStudentCohort(string $key, StudentRepository $studentRepo, LearningEventRepository $events, UserRepository $users)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $class = Classes::first();
        if (!$class) {
            return response('No class exists yet — create at least one Class (Academic → Classes) first.', 422);
        }
        $section = Section::first();
        $subject = Subject::first();
        if (!$subject) {
            return response('No subject exists yet — create at least one Subject first.', 422);
        }

        // Reuse an existing demo teacher if one was made earlier (e.g. via
        // /db/create-demo-family), otherwise create one here so this endpoint
        // is fully self-contained — no separate prerequisite steps needed.
        $teacher      = Staff::where('email', 'like', 'demo.teacher.%')->latest('id')->first();
        $teacherNote  = null;
        if (!$teacher) {
            $designation = Designation::first();
            $department  = Department::first();
            if (!$designation || !$department) {
                return response('Create at least one Designation and Department (Staff → Designations / Departments) before this can auto-create a demo teacher.', 422);
            }
            $gender = Gender::first() ?: Gender::create(['name' => 'Male']);

            $suffix       = now()->format('YmdHis');
            $teacherEmail = "demo.teacher.{$suffix}@brainovaschool.com";

            $fakeTeacher = new \Illuminate\Http\Request();
            $fakeTeacher->merge([
                'first_name'  => 'Demo',
                'last_name'   => 'Teacher',
                'email'       => $teacherEmail,
                'phone'       => '03000000002',
                'role'        => 5, // Teacher role id
                'designation' => $designation->id,
                'department'  => $department->id,
                'gender'      => $gender->id,
                'staff_id'    => (int) substr($suffix, -8),
                'status'      => 1,
            ]);

            $teacherResult = $users->store($fakeTeacher);
            if ($teacherResult !== 1) {
                return response('Could not create a demo teacher (code ' . $teacherResult . ' — 2 means the staff subscription limit was reached).', 422);
            }

            $teacher = Staff::where('email', $teacherEmail)->latest('id')->first();

            // Assign this teacher to the cohort's class/section/subject so
            // Skill Mastery Report and the teacher's Homework page both
            // recognise them for this class — the same assignment
            // createDemoFamily() would otherwise have set up.
            $assign               = new SubjectAssign();
            $assign->session_id   = setting('session');
            $assign->classes_id   = $class->id;
            $assign->section_id   = optional($section)->id;
            $assign->status       = 1;
            $assign->save();

            $assignChild                    = new SubjectAssignChildren();
            $assignChild->subject_assign_id = $assign->id;
            $assignChild->subject_id        = $subject->id;
            $assignChild->staff_id          = $teacher->id;
            $assignChild->status            = 1;
            $assignChild->save();

            $teacherNote = "Created a new demo teacher login: {$teacherEmail} / password 123456 (this app's default for new staff accounts).";
        }

        $createdBy = $teacher->user_id;
        $sessionId = setting('session');
        $today     = now()->format('Y-m-d');

        // ---- 1. Students (fixed emails so re-visiting this URL is safe) ----
        $roster = [
            'star'       => ['first' => 'Aliza', 'last' => 'Khan'],
            'average'    => ['first' => 'Bilal', 'last' => 'Ahmed'],
            'struggling' => ['first' => 'Sara',  'last' => 'Malik'],
            'comeback'   => ['first' => 'Usman', 'last' => 'Tariq'],
            'new'        => ['first' => 'Zara',  'last' => 'Iqbal'],
        ];

        $studentsByRole = [];
        $created        = [];
        foreach ($roster as $role => $person) {
            $email = "demo.cohort.{$role}@brainovaschool.com";
            $student = Student::where('email', $email)->first();

            if (!$student) {
                $fake = new \Illuminate\Http\Request();
                $fake->merge([
                    'first_name'        => $person['first'],
                    'last_name'         => $person['last'],
                    'email'             => $email,
                    'mobile'            => '0300000' . random_int(1000, 9999),
                    'admission_no'      => 'COHORT-' . strtoupper($role),
                    'password_type'     => 'custom',
                    'password'          => 'Demo@12345',
                    'date_of_birth'     => '2015-01-01',
                    'admission_date'    => now()->format('Y-m-d'),
                    'status'            => 1,
                    'class'             => $class->id,
                    'section'           => optional($section)->id ?? '',
                    'siblings_discount' => 0,
                ]);

                $result = $studentRepo->store($fake);
                if (!$result['status']) {
                    return response("Could not create student for role \"{$role}\": " . $result['message'], 422);
                }
                $student   = Student::where('email', $email)->latest('id')->first();
                $created[] = "{$person['first']} {$person['last']} ({$role})";
            }

            $studentsByRole[$role] = $student;
        }

        // ---- 2. Skills used across the cohort ----
        $skillA = Skill::firstOrCreate(
            ['title' => 'Two-Digit Addition', 'classes_id' => $class->id, 'subject_id' => $subject->id],
            ['slug' => 'cohort-two-digit-addition-' . $class->id, 'sort_order' => 20, 'status' => 1]
        );
        $skillB = Skill::firstOrCreate(
            ['title' => 'Fractions Basics', 'classes_id' => $class->id, 'subject_id' => $subject->id],
            ['slug' => 'cohort-fractions-basics-' . $class->id, 'sort_order' => 21, 'status' => 1]
        );
        $skillC = Skill::firstOrCreate(
            ['title' => 'Multiplication Tables', 'classes_id' => $class->id, 'subject_id' => $subject->id],
            ['slug' => 'cohort-multiplication-tables-' . $class->id, 'sort_order' => 22, 'status' => 1]
        );

        // ---- 3. Homework — one quiz, one project, one assignment, shared by the whole class ----
        $quizId = DB::table('homework')->where('title', 'Cohort Math Quiz')->where('classes_id', $class->id)->value('id');
        if (!$quizId) {
            $quizId = DB::table('homework')->insertGetId([
                'session_id' => $sessionId, 'classes_id' => $class->id, 'section_id' => optional($section)->id,
                'subject_id' => $subject->id, 'title' => 'Cohort Math Quiz', 'topic' => 'Addition & Fractions',
                'task_type' => 'quiz', 'date' => $today, 'submission_date' => now()->addDays(3)->format('Y-m-d'),
                'marks' => 30, 'description' => 'Class quiz covering two tagged skills.', 'status' => 1,
                'created_by' => $createdBy, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $questions = [
            ['question' => 'What is 27 + 15?', 'option_a' => '42', 'option_b' => '32', 'option_c' => '45', 'option_d' => '52', 'correct_answer' => 'A', 'skill_id' => $skillA->id],
            ['question' => 'What is 48 + 36?', 'option_a' => '74', 'option_b' => '84', 'option_c' => '94', 'option_d' => '64', 'correct_answer' => 'B', 'skill_id' => $skillA->id],
            ['question' => 'What is 1/2 + 1/4?', 'option_a' => '1/6', 'option_b' => '2/6', 'option_c' => '3/4', 'option_d' => '1/2', 'correct_answer' => 'C', 'skill_id' => $skillB->id],
            ['question' => 'Which country has the most population?', 'option_a' => 'USA', 'option_b' => 'India', 'option_c' => 'Brazil', 'option_d' => 'Russia', 'correct_answer' => 'B', 'skill_id' => null],
        ];
        $questionIds = DB::table('homework_quiz_questions')->where('homework_id', $quizId)->orderBy('id')->pluck('id')->all();
        if (count($questionIds) !== count($questions)) {
            $questionIds = [];
            foreach ($questions as $q) {
                $questionIds[] = DB::table('homework_quiz_questions')->insertGetId([
                    'homework_id' => $quizId, 'skill_id' => $q['skill_id'], 'question' => $q['question'],
                    'option_a' => $q['option_a'], 'option_b' => $q['option_b'], 'option_c' => $q['option_c'], 'option_d' => $q['option_d'],
                    'correct_answer' => $q['correct_answer'], 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $projectId = DB::table('homework')->where('title', 'Cohort Science Project')->where('classes_id', $class->id)->value('id');
        if (!$projectId) {
            $projectId = DB::table('homework')->insertGetId([
                'session_id' => $sessionId, 'classes_id' => $class->id, 'section_id' => optional($section)->id,
                'subject_id' => $subject->id, 'title' => 'Cohort Science Project', 'topic' => 'Water Cycle Model',
                'task_type' => 'project', 'date' => $today, 'submission_date' => now()->addDays(7)->format('Y-m-d'),
                'marks' => 50, 'description' => 'Build a simple water-cycle model and explain each stage.', 'status' => 1,
                'created_by' => $createdBy, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $assignmentId = DB::table('homework')->where('title', 'Cohort Reading Assignment')->where('classes_id', $class->id)->value('id');
        if (!$assignmentId) {
            $assignmentId = DB::table('homework')->insertGetId([
                'session_id' => $sessionId, 'classes_id' => $class->id, 'section_id' => optional($section)->id,
                'subject_id' => $subject->id, 'title' => 'Cohort Reading Assignment', 'topic' => 'Chapter 4 Summary',
                'task_type' => 'assignment', 'date' => $today, 'submission_date' => now()->addDays(2)->format('Y-m-d'),
                'marks' => 20, 'description' => 'Write a one-page summary of chapter 4.', 'status' => 1,
                'created_by' => $createdBy, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // ---- 4. Each student submits + gets graded, per their story ----
        $report = [];

        foreach ($studentsByRole as $role => $student) {
            $alreadySeeded = LearningEvent::where('student_id', $student->id)->exists()
                || DB::table('homework_students')->where('student_id', $student->id)->exists();

            if ($alreadySeeded) {
                $report[] = ucfirst($role) . " ({$student->first_name} {$student->last_name}): already seeded — skipped";
                continue;
            }

            switch ($role) {
                case 'star':
                    $marks = $this->simulateQuizSubmission($student->id, $quizId, $questionIds, $questions, ['A', 'B', 'C', 'B'], $events);
                    $this->practiceSkill($student->id, $skillA->id, 8, 8, $events);
                    $this->practiceSkill($student->id, $skillB->id, 8, 8, $events);
                    $this->practiceSkill($student->id, $skillC->id, 8, 8, $events);
                    DB::table('homework_students')->insert([
                        ['student_id' => $student->id, 'homework_id' => $projectId, 'homework' => null, 'marks' => 48, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                        ['student_id' => $student->id, 'homework_id' => $assignmentId, 'homework' => null, 'marks' => 19, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                    ]);
                    $report[] = "Aliza Khan (star): quiz {$marks}/30, project 48/50, assignment 19/20 — 3 skills mastered (Bronze badge expected), high Brain Level";
                    break;

                case 'average':
                    $marks = $this->simulateQuizSubmission($student->id, $quizId, $questionIds, $questions, ['A', 'A', 'C', 'A'], $events);
                    $this->practiceSkill($student->id, $skillA->id, 2, 1, $events); // +2 correct, +1 wrong on top of the quiz's 1 correct/1 wrong
                    DB::table('homework_students')->insert([
                        ['student_id' => $student->id, 'homework_id' => $projectId, 'homework' => null, 'marks' => 35, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                        ['student_id' => $student->id, 'homework_id' => $assignmentId, 'homework' => null, 'marks' => 14, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                    ]);
                    $report[] = "Bilal Ahmed (average): quiz {$marks}/30, project 35/50, assignment 14/20 — skills still developing, no mastery yet";
                    break;

                case 'struggling':
                    $marks = $this->simulateQuizSubmission($student->id, $quizId, $questionIds, $questions, ['B', 'A', 'A', 'A'], $events);
                    $this->practiceSkill($student->id, $skillA->id, 0, 2, $events); // 2 more wrong attempts on top of the quiz's 0/2
                    DB::table('homework_students')->insert([
                        ['student_id' => $student->id, 'homework_id' => $projectId, 'homework' => null, 'marks' => 20, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                        ['student_id' => $student->id, 'homework_id' => $assignmentId, 'homework' => null, 'marks' => 8, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                    ]);
                    $report[] = "Sara Malik (struggling): quiz {$marks}/30, project 20/50, assignment 8/20 — Two-Digit Addition should trip the Silent Struggle Detector";
                    break;

                case 'comeback':
                    $marks = $this->simulateQuizSubmission($student->id, $quizId, $questionIds, $questions, ['A', 'B', 'C', 'B'], $events);
                    $this->practiceSkill($student->id, $skillA->id, 8, 0, $events);
                    $this->practiceSkill($student->id, $skillB->id, 8, 0, $events);
                    DB::table('homework_students')->insert([
                        ['student_id' => $student->id, 'homework_id' => $projectId, 'homework' => null, 'marks' => 45, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                        ['student_id' => $student->id, 'homework_id' => $assignmentId, 'homework' => null, 'marks' => 17, 'date' => $today, 'created_at' => now(), 'updated_at' => now()],
                    ]);

                    // Push everything 10 days into the past — mastered, then went quiet.
                    $backdate = now()->subDays(10);
                    LearningEvent::where('student_id', $student->id)->update(['created_at' => $backdate, 'updated_at' => $backdate]);
                    StudentSkillMastery::where('student_id', $student->id)->update([
                        'last_practiced_at' => $backdate, 'mastered_at' => $backdate, 'next_review_at' => $backdate->copy()->addDays(7),
                    ]);
                    DB::table('homework_students')->where('student_id', $student->id)->update(['created_at' => $backdate, 'updated_at' => $backdate, 'date' => $backdate->format('Y-m-d')]);
                    DB::table('homework_quiz_answers')->where('student_id', $student->id)->update(['created_at' => $backdate, 'updated_at' => $backdate]);

                    $report[] = "Usman Tariq (comeback): quiz {$marks}/30, project 45/50, assignment 17/20 — mastered 2 skills, then everything backdated 10 days (comeback greeting + inactivity nudge expected)";
                    break;

                case 'new':
                    // Deliberately only the assignment — quiz and project left
                    // pending, almost no learning-engine data at all yet.
                    DB::table('homework_students')->insert([
                        'student_id' => $student->id, 'homework_id' => $assignmentId, 'homework' => null, 'marks' => 15, 'date' => $today, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $report[] = 'Zara Iqbal (new): only the assignment turned in (15/20) — quiz and project still pending, Brain Level 1, Knowledge Tree still a Seed';
                    break;
            }
        }

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px">'
            . "5-student cohort seeded in class: {$class->name}" . ($section ? " ({$section->name})" : '') . "\n\n"
            . ($teacherNote ? $teacherNote . "\n\n" : '')
            . (count($created) ? "Created: " . implode(', ', $created) . "\n\n" : "All 5 students already existed — reused them\n\n")
            . implode("\n", $report) . "\n\n"
            . "All 5 log in with password: Demo@12345\n"
            . "Emails: demo.cohort.star@ / demo.cohort.average@ / demo.cohort.struggling@ / demo.cohort.comeback@ / demo.cohort.new@brainovaschool.com\n\n"
            . "Check as the demo TEACHER: Homework & Tasks -> \"Cohort Math Quiz\" / \"Cohort Science Project\" / \"Cohort Reading Assignment\"\n"
            . "  should each show submissions from 4 of the 5 students (Zara only submitted the assignment), with real, varied marks.\n"
            . "  Skill Mastery Report -> this class should show 5 very different rows (mastery counts + who's flagged as struggling).\n"
            . "Check as each STUDENT: dashboards should look genuinely different — compare Brain Level, Knowledge Tree stage,\n"
            . "  badges, Next Best Action, and (for Usman) the comeback greeting + Kea's inactivity nudge on tap.\n"
            . "</pre>"
        );
    }

    /** Shared by seedHomeworkDemo-style methods: grades one student's quiz
     *  submission against a fixed answer key, inserting homework_students +
     *  homework_quiz_answers exactly as submitInteractiveQuiz() does, then
     *  records a learning event for every skill-tagged question — after the
     *  "submission" rows exist, matching the real controller's post-commit
     *  ordering. Returns the earned marks. */
    private function simulateQuizSubmission(int $studentId, int $quizId, array $questionIds, array $questions, array $studentAnswers, LearningEventRepository $events): float
    {
        $marksPerQ  = 30 / count($questions);
        $earned     = 0;
        $answerRows = [];
        $skillEvents = [];

        foreach ($questions as $i => $q) {
            $isCorrect = strtoupper($studentAnswers[$i]) === strtoupper($q['correct_answer']);
            if ($isCorrect) {
                $earned += $marksPerQ;
            }
            $answerRows[] = [
                'homework_id' => $quizId, 'student_id' => $studentId, 'question_id' => $questionIds[$i],
                'selected_answer' => $studentAnswers[$i], 'is_correct' => $isCorrect ? 1 : 0,
                'created_at' => now(), 'updated_at' => now(),
            ];
            if ($q['skill_id']) {
                $skillEvents[] = ['skill_id' => $q['skill_id'], 'correct' => $isCorrect];
            }
        }

        DB::table('homework_students')->insert([
            'student_id' => $studentId, 'homework_id' => $quizId, 'homework' => null,
            'marks' => round($earned, 2), 'date' => now()->format('Y-m-d'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('homework_quiz_answers')->insert($answerRows);

        foreach ($skillEvents as $event) {
            $events->record($studentId, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $event['skill_id'], ['correct' => $event['correct'], 'source' => 'homework_quiz']);
        }

        return round($earned, 2);
    }

    /** Records $correct correct-answer events followed by $wrong wrong-answer
     *  events for one skill — extra practice on top of a quiz, e.g. to push
     *  a skill to "advanced" or to demonstrate the Silent Struggle Detector. */
    private function practiceSkill(int $studentId, int $skillId, int $correct, int $wrong, LearningEventRepository $events): void
    {
        for ($i = 0; $i < $correct; $i++) {
            $events->record($studentId, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillId, ['correct' => true, 'source' => 'demo_seed']);
        }
        for ($i = 0; $i < $wrong; $i++) {
            $events->record($studentId, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $skillId, ['correct' => false, 'source' => 'demo_seed']);
        }
    }

    /** One-off, read+reset: lists every demo-prefixed account (students,
     *  teachers, parents/guardians) created across this whole testing setup,
     *  and resets each one's password to a fixed, known value. Several of
     *  these accounts were originally created with a timestamp-based
     *  password shown once in a response that's since scrolled away — this
     *  makes every login recoverable in one place, any time. Safe to
     *  re-run — only the password changes, no other data is touched. */
    /** One-off: builds a full test ecosystem — 2 teachers, 2 parents, 5
     *  students (demo1..demo5), program enrolments spanning Homeschooling +
     *  an Electives coding programme + Tutoring/academic-support, plus
     *  quizzes and homework with varied real scores — so the whole
     *  dashboard (points, Level, Knowledge Tree, mastery, marked work,
     *  achievements, Skill Mastery Report, parent view) has real data to
     *  exercise end to end. Idempotent: safe to re-visit. */
    public function seedFullDemoEcosystem(string $key, StudentRepository $studentRepo, ParentGuardianRepository $parents, UserRepository $users, LearningEventRepository $events)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $classes = Classes::active()->orderBy('id')->take(2)->get();
        if ($classes->isEmpty()) {
            return response('No class exists yet — create at least one Class (Academic → Classes) first.', 422);
        }
        $section = Section::first();

        $subjects = Subject::active()->orderBy('id')->take(3)->get();
        if ($subjects->isEmpty()) {
            return response('No subject exists yet — create at least one Subject first.', 422);
        }

        $designation = Designation::first();
        $department  = Department::first();
        if (!$designation || !$department) {
            return response('Create at least one Designation and Department (Staff → Designations / Departments) before this can create demo teachers.', 422);
        }
        $gender = Gender::first() ?: Gender::create(['name' => 'Male']);

        $sessionId      = setting('session');
        $today          = now()->format('Y-m-d');
        $sharedPassword = 'Demo@12345';
        $report         = [];

        // ---- 1. Teachers (2), one per class where possible ----
        $teacherDefs = [
            ['first' => 'Hina',   'last' => 'Rizvi',  'email' => 'demo.teacher1@brainovaschool.com'],
            ['first' => 'Farooq', 'last' => 'Sheikh', 'email' => 'demo.teacher2@brainovaschool.com'],
        ];
        $teachers = [];
        foreach ($teacherDefs as $i => $t) {
            $staff = Staff::where('email', $t['email'])->first();
            if (!$staff) {
                $fakeTeacher = new \Illuminate\Http\Request();
                $fakeTeacher->merge([
                    'first_name'  => $t['first'],
                    'last_name'   => $t['last'],
                    'email'       => $t['email'],
                    'phone'       => '030001' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'role'        => 5,
                    'designation' => $designation->id,
                    'department'  => $department->id,
                    'gender'      => $gender->id,
                    'staff_id'    => 9000 + $i,
                    'status'      => 1,
                ]);
                $result = $users->store($fakeTeacher);
                if ($result !== 1) {
                    return response("Could not create teacher {$t['email']} (code {$result} — 2 means the staff subscription limit was reached).", 422);
                }
                $staff    = Staff::where('email', $t['email'])->latest('id')->first();
                $report[] = "Created teacher: {$t['first']} {$t['last']} ({$t['email']})";
            }
            if ($staff->user) {
                $staff->user->password = Hash::make($sharedPassword);
                $staff->user->save();
            }
            $teachers[] = $staff;
        }

        // Assign both teachers to every class, each teaching a different subject.
        foreach ($classes as $ci => $class) {
            foreach ($teachers as $ti => $teacher) {
                $subject = $subjects[($ci + $ti) % $subjects->count()];

                $assign = SubjectAssign::where('session_id', $sessionId)
                    ->where('classes_id', $class->id)
                    ->where('section_id', optional($section)->id)
                    ->first();
                if (!$assign) {
                    $assign               = new SubjectAssign();
                    $assign->session_id   = $sessionId;
                    $assign->classes_id   = $class->id;
                    $assign->section_id   = optional($section)->id;
                    $assign->status       = 1;
                    $assign->save();
                }

                $exists = SubjectAssignChildren::where('subject_assign_id', $assign->id)
                    ->where('subject_id', $subject->id)
                    ->where('staff_id', $teacher->id)
                    ->exists();
                if (!$exists) {
                    $child                    = new SubjectAssignChildren();
                    $child->subject_assign_id = $assign->id;
                    $child->subject_id        = $subject->id;
                    $child->staff_id          = $teacher->id;
                    $child->status            = 1;
                    $child->save();
                }
            }
        }

        // ---- 2. Parents (2) ----
        $parentDefs = [
            ['name' => 'Ayesha Malik', 'email' => 'demo.parent1@brainovaschool.com'],
            ['name' => 'Tariq Nadeem', 'email' => 'demo.parent2@brainovaschool.com'],
        ];
        $parentRows = [];
        foreach ($parentDefs as $i => $p) {
            $pg = ParentGuardian::where('guardian_email', $p['email'])->first();
            if (!$pg) {
                $fakeParent = new \Illuminate\Http\Request();
                $fakeParent->merge([
                    'guardian_name'     => $p['name'],
                    'guardian_email'    => $p['email'],
                    'guardian_mobile'   => '030002' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'guardian_relation' => 'Father',
                    'password_type'     => 'custom',
                    'password'          => $sharedPassword,
                    'status'            => 1,
                ]);
                $result = $parents->store($fakeParent);
                if (!$result['status']) {
                    return response("Could not create parent {$p['email']}: {$result['message']}", 422);
                }
                $pg       = ParentGuardian::where('guardian_email', $p['email'])->latest('id')->first();
                $report[] = "Created parent: {$p['name']} ({$p['email']})";
            } elseif ($pg->user) {
                $pg->user->password = Hash::make($sharedPassword);
                $pg->user->save();
            }
            $parentRows[] = $pg;
        }

        // ---- 3. Students (5): demo1..demo5, spread across the classes above ----
        $studentDefs = [
            ['first' => 'Demo', 'last' => 'One',   'email' => 'demo1@brainovaschool.com'],
            ['first' => 'Demo', 'last' => 'Two',   'email' => 'demo2@brainovaschool.com'],
            ['first' => 'Demo', 'last' => 'Three', 'email' => 'demo3@brainovaschool.com'],
            ['first' => 'Demo', 'last' => 'Four',  'email' => 'demo4@brainovaschool.com'],
            ['first' => 'Demo', 'last' => 'Five',  'email' => 'demo5@brainovaschool.com'],
        ];

        $students        = [];
        $studentsByClass = [];
        foreach ($studentDefs as $i => $s) {
            $class   = $classes[$i % $classes->count()];
            $student = Student::where('email', $s['email'])->first();

            if (!$student) {
                $fake = new \Illuminate\Http\Request();
                $fake->merge([
                    'first_name'        => $s['first'],
                    'last_name'         => $s['last'],
                    'email'             => $s['email'],
                    'mobile'            => '030010' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'admission_no'      => 'DEMO-' . ($i + 1),
                    'password_type'     => 'custom',
                    'password'          => $sharedPassword,
                    'date_of_birth'     => '2015-01-01',
                    'admission_date'    => now()->format('Y-m-d'),
                    'status'            => 1,
                    'class'             => $class->id,
                    'section'           => optional($section)->id ?? '',
                    'siblings_discount' => 0,
                ]);
                $result = $studentRepo->store($fake);
                if (!$result['status']) {
                    return response("Could not create student {$s['email']}: {$result['message']}", 422);
                }
                $student  = Student::where('email', $s['email'])->latest('id')->first();
                $report[] = "Created student: {$s['first']} {$s['last']} ({$s['email']}) in {$class->name}";
            } elseif ($student->user) {
                $student->user->password = Hash::make($sharedPassword);
                $student->user->save();
            }

            $student->parent_guardian_id = $parentRows[$i % count($parentRows)]->id;
            $student->save();

            $students[]                   = $student;
            $studentsByClass[$class->id][] = $student;
        }

        // ---- 4. Program enrolments — Homeschooling + a coding elective +
        // a Tutoring/academic-support programme per student, 2-3 total ----
        $categoryIds   = ProgramCategory::pluck('id', 'slug');
        $homeschooling = Program::where('program_category_id', $categoryIds['homeschooling'] ?? 0)->orderBy('sort_order')->get();
        $tutoring      = Program::where('program_category_id', $categoryIds['tutoring'] ?? 0)->get();
        $electives     = Program::where('program_category_id', $categoryIds['electives-enrichment'] ?? 0)->get();
        $clubs         = Program::where('program_category_id', $categoryIds['social-clubs'] ?? 0)->get();

        $coding = $electives->first(fn ($p) => str_contains(strtolower($p->title), 'coding'))
            ?? $electives->first();

        if ($homeschooling->isEmpty() && $tutoring->isEmpty() && $electives->isEmpty()) {
            $report[] = 'NOTE: the Programs catalogue is empty, so no program enrolments were created — run the Program Catalog seeder (or visit the public Programs pages once) first if you want the track chips populated.';
        }

        foreach ($students as $i => $student) {
            $picks = collect();
            if ($homeschooling->isNotEmpty()) {
                $picks->push($homeschooling[$i % $homeschooling->count()]);
            }
            if ($coding) {
                $picks->push($coding);
            }
            if ($tutoring->isNotEmpty()) {
                $picks->push($tutoring[$i % $tutoring->count()]);
            }
            if ($i % 2 === 0 && $clubs->isNotEmpty()) {
                $picks->push($clubs[$i % $clubs->count()]);
            }
            $picks = $picks->filter()->unique('id')->values();

            foreach ($picks as $program) {
                StudentProgramEnrollment::firstOrCreate([
                    'student_id' => $student->id,
                    'program_id' => $program->id,
                ]);
            }

            if ($picks->isNotEmpty()) {
                $report[] = "{$student->first_name} {$student->last_name}: enrolled in " . $picks->pluck('title')->implode(', ');
            }
        }

        // ---- 5. Homework + a skill-tagged quiz per class, varied real scores ----
        $createdBy = $teachers[0]->user_id ?? null;

        foreach ($classes as $ci => $class) {
            $classStudents = collect($studentsByClass[$class->id] ?? [])->values();
            if ($classStudents->isEmpty()) {
                continue;
            }

            $subject = $subjects[$ci % $subjects->count()];
            $skillA  = Skill::where('classes_id', $class->id)->orderBy('id')->skip(0)->first();
            $skillB  = Skill::where('classes_id', $class->id)->orderBy('id')->skip(1)->first();

            // ---- Quiz, 4 skill-tagged questions, every student submits with a different score ----
            $quizTitle = "Demo Cohort Quiz — {$class->name}";
            $quizId    = DB::table('homework')->where('title', $quizTitle)->where('classes_id', $class->id)->value('id');
            if (!$quizId) {
                $quizId = DB::table('homework')->insertGetId([
                    'session_id'      => $sessionId,
                    'classes_id'      => $class->id,
                    'section_id'      => optional($section)->id,
                    'subject_id'      => $subject->id,
                    'title'           => $quizTitle,
                    'topic'           => 'Mixed skills practice',
                    'task_type'       => 'quiz',
                    'date'            => $today,
                    'submission_date' => now()->addDays(5)->format('Y-m-d'),
                    'marks'           => 20,
                    'description'     => 'Seeded demo quiz for cohort testing — dashboard/mastery/points flow.',
                    'status'          => 1,
                    'created_by'      => $createdBy,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                $questions = [
                    ['question' => 'Sample question 1 for ' . $class->name, 'a' => 'Correct answer', 'b' => 'Wrong answer', 'c' => 'Wrong answer', 'd' => 'Wrong answer', 'correct' => 'A', 'skill' => optional($skillA)->id],
                    ['question' => 'Sample question 2 for ' . $class->name, 'a' => 'Wrong answer', 'b' => 'Correct answer', 'c' => 'Wrong answer', 'd' => 'Wrong answer', 'correct' => 'B', 'skill' => optional($skillA)->id],
                    ['question' => 'Sample question 3 for ' . $class->name, 'a' => 'Wrong answer', 'b' => 'Wrong answer', 'c' => 'Correct answer', 'd' => 'Wrong answer', 'correct' => 'C', 'skill' => optional($skillB)->id],
                    ['question' => 'Sample question 4 for ' . $class->name, 'a' => 'Wrong answer', 'b' => 'Wrong answer', 'c' => 'Wrong answer', 'd' => 'Correct answer', 'correct' => 'D', 'skill' => optional($skillB)->id],
                ];

                $questionIds = [];
                foreach ($questions as $q) {
                    $questionIds[] = DB::table('homework_quiz_questions')->insertGetId([
                        'homework_id'    => $quizId,
                        'skill_id'       => $q['skill'],
                        'question'       => $q['question'],
                        'option_a'       => $q['a'],
                        'option_b'       => $q['b'],
                        'option_c'       => $q['c'],
                        'option_d'       => $q['d'],
                        'correct_answer' => $q['correct'],
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                }

                $scorePattern = [4, 3, 2, 1, 4];
                foreach ($classStudents as $si => $student) {
                    $correctCount = $scorePattern[$si % count($scorePattern)];
                    $marksPerQ    = 20 / count($questions);
                    $earned       = 0;
                    $answerRows   = [];

                    foreach ($questions as $qi => $q) {
                        $isCorrect = $qi < $correctCount;
                        if ($isCorrect) {
                            $earned += $marksPerQ;
                        }
                        $selected     = $isCorrect ? $q['correct'] : (($q['correct'] === 'A') ? 'B' : 'A');
                        $answerRows[] = [
                            'homework_id'     => $quizId,
                            'student_id'      => $student->id,
                            'question_id'     => $questionIds[$qi],
                            'selected_answer' => $selected,
                            'is_correct'      => $isCorrect ? 1 : 0,
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ];
                        if ($q['skill']) {
                            $events->record($student->id, LearningEventRepository::EVENT_ANSWER_SUBMITTED, $q['skill'], ['correct' => $isCorrect, 'source' => 'homework_quiz']);
                        }
                    }

                    DB::table('homework_students')->insert([
                        'student_id'  => $student->id,
                        'homework_id' => $quizId,
                        'homework'    => null,
                        'marks'       => round($earned, 2),
                        'date'        => $today,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                    DB::table('homework_quiz_answers')->insert($answerRows);
                }

                $report[] = "{$quizTitle}: 4 skill-tagged questions, {$classStudents->count()} students submitted with varied scores";
            }

            // ---- A plain graded assignment too, for marks/points variety beyond quizzes ----
            $assignTitle = "Demo Cohort Assignment — {$class->name}";
            $assignId    = DB::table('homework')->where('title', $assignTitle)->where('classes_id', $class->id)->value('id');
            if (!$assignId) {
                $assignId = DB::table('homework')->insertGetId([
                    'session_id'      => $sessionId,
                    'classes_id'      => $class->id,
                    'section_id'      => optional($section)->id,
                    'subject_id'      => $subject->id,
                    'title'           => $assignTitle,
                    'topic'           => 'Cohort writing task',
                    'task_type'       => 'assignment',
                    'date'            => $today,
                    'submission_date' => now()->addDays(3)->format('Y-m-d'),
                    'marks'           => 30,
                    'description'     => 'Seeded demo assignment for cohort testing.',
                    'status'          => 1,
                    'created_by'      => $createdBy,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                $assignScores = [28, 22, 17, 9, 30];
                foreach ($classStudents as $si => $student) {
                    DB::table('homework_students')->insert([
                        'student_id'  => $student->id,
                        'homework_id' => $assignId,
                        'homework'    => null,
                        'marks'       => $assignScores[$si % count($assignScores)],
                        'date'        => $today,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                $report[] = "{$assignTitle}: graded (out of 30) for {$classStudents->count()} students";
            }
        }

        // ---- Report ----
        $lines   = [];
        $lines[] = '=== EVERYONE SHARES THIS PASSWORD ===';
        $lines[] = $sharedPassword;
        $lines[] = '';
        $lines[] = '=== STUDENTS ===';
        foreach ($students as $student) {
            $scs       = SessionClassStudent::where('session_id', $sessionId)->where('student_id', $student->id)->first();
            $className = optional(Classes::find(optional($scs)->classes_id))->name ?? '?';
            $lines[]   = "{$student->first_name} {$student->last_name}  |  {$student->email}  |  class {$className}";
        }
        $lines[] = '';
        $lines[] = '=== TEACHERS ===';
        foreach ($teachers as $teacher) {
            $lines[] = "{$teacher->first_name} {$teacher->last_name}  |  {$teacher->email}";
        }
        $lines[] = '';
        $lines[] = '=== PARENTS ===';
        foreach ($parentRows as $pg) {
            $lines[] = "{$pg->guardian_name}  |  {$pg->guardian_email}";
        }
        $lines[] = '';
        $lines[] = '=== WHAT WAS CREATED / UPDATED THIS RUN ===';
        $lines   = array_merge($lines, $report ?: ['Nothing new — everything already existed from a previous run.']);
        $lines[] = '';
        $lines[] = 'Safe to re-visit this URL any time — it only creates what\'s missing and keeps the password in sync.';

        return response('<pre style="font:14px/1.5 monospace;padding:24px">' . e(implode("\n", $lines)) . '</pre>');
    }

    public function listDemoCredentials(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $studentPassword = 'Demo@12345';
        $parentPassword  = 'Demo@12345';
        $staffPassword   = '123456';

        $resetPassword = function ($ownerWithUser, string $plain) {
            $user = $ownerWithUser->user;
            if ($user) {
                $user->password = Hash::make($plain);
                $user->save();
            }
        };

        $lines = [];

        $lines[] = '=== STUDENTS (password: ' . $studentPassword . ') ===';
        $students = Student::where('email', 'like', 'demo.%')->with('user')->orderBy('id')->get();
        foreach ($students as $s) {
            $resetPassword($s, $studentPassword);
            $lines[] = "{$s->first_name} {$s->last_name}  |  {$s->email}";
        }
        if ($students->isEmpty()) {
            $lines[] = '(none found)';
        }

        $lines[] = '';
        $lines[] = '=== TEACHERS (password: ' . $staffPassword . ') ===';
        $teachers = Staff::where('email', 'like', 'demo.%')->with('user')->orderBy('id')->get();
        foreach ($teachers as $t) {
            $resetPassword($t, $staffPassword);
            $lines[] = "{$t->first_name} {$t->last_name}  |  {$t->email}";
        }
        if ($teachers->isEmpty()) {
            $lines[] = '(none found)';
        }

        $lines[] = '';
        $lines[] = '=== PARENTS / GUARDIANS (password: ' . $parentPassword . ') ===';
        $parents = ParentGuardian::where('guardian_email', 'like', 'demo.%')->with('user')->orderBy('id')->get();
        foreach ($parents as $p) {
            $resetPassword($p, $parentPassword);
            $lines[] = "{$p->guardian_name}  |  {$p->guardian_email}";
        }
        if ($parents->isEmpty()) {
            $lines[] = '(none found)';
        }

        return response('<pre style="font:14px/1.5 monospace;padding:24px">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** One-off: credits every demo. student account with 5000 spendable
     *  Coins (xp stays 0, so Brain Level/mastery are untouched) so the
     *  avatar shop's buy flow can be tested end to end. */
    public function grantTestCoins(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $amount   = 5000;
        $students = Student::where('email', 'like', 'demo.%')->get();

        if ($students->isEmpty()) {
            return response('No demo student accounts found (email must start with "demo.").', 422);
        }

        foreach ($students as $student) {
            LearningEvent::create([
                'student_id' => $student->id,
                'event_type' => 'coin_grant',
                'xp'         => 0,
                'coins'      => $amount,
                'payload'    => ['reason' => 'manual test grant via /db/grant-test-coins'],
            ]);
        }

        $names = $students->map(fn ($s) => "{$s->first_name} {$s->last_name}")->implode(', ');

        return response("Granted {$amount} coins each to: {$names}. Reload the My Avatar page to see the new balance.");
    }

    /** Shows the tail of storage/logs/laravel.log in the browser, newest first —
     *  for a host with no SSH and no confirmed file-manager access to logs. */
    public function viewLogs(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        // The default 'single' file is laravel.log, but a 'daily' log channel
        // (common on shared hosting) writes dated files instead — check both
        // and use whichever log file was modified most recently.
        $candidates = array_merge(
            [storage_path('logs/laravel.log')],
            glob(storage_path('logs/laravel-*.log')) ?: []
        );
        $candidates = array_filter($candidates, 'file_exists');

        if (empty($candidates)) {
            return response('No log file found yet in ' . storage_path('logs'));
        }

        usort($candidates, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        $path = $candidates[0];

        $size = filesize($path);
        $tail = $size > 60000
            ? file_get_contents($path, false, null, $size - 60000)
            : file_get_contents($path);

        // Newest entries last in the file — reverse by blank-line-separated
        // blocks so the most recent error is the first thing visible.
        $blocks = preg_split('/\n(?=\[\d{4}-\d{2}-\d{2})/', $tail);
        $blocks = array_reverse($blocks);

        return response(
            '<pre style="font:12px/1.5 monospace;padding:24px;white-space:pre-wrap;word-break:break-word">'
            . e('Showing: ' . basename($path) . "\n\n")
            . e(implode("\n\n", $blocks))
            . '</pre>'
        );
    }

    /** Same as viewLogs(), but scans EVERY tenant's log directory plus the
     *  central one (using base_path(), not the tenancy-aware storage_path(),
     *  so it isn't limited to whichever tenant the current browser session
     *  happens to be in) and shows whichever log file anywhere was modified
     *  most recently. Use this when a mobile API request's log entry isn't
     *  showing up where expected -- it may have landed in a different
     *  tenant's storage (or the central one) than assumed. */
    public function viewLogsAll(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $candidates = array_merge(
            [base_path('storage/logs/laravel.log')],
            glob(base_path('storage/logs/laravel-*.log')) ?: [],
            glob(base_path('storage/tenant*/logs/laravel.log')) ?: [],
            glob(base_path('storage/tenant*/logs/laravel-*.log')) ?: []
        );
        $candidates = array_filter($candidates, 'file_exists');

        if (empty($candidates)) {
            return response('No log files found anywhere under ' . base_path('storage'));
        }

        usort($candidates, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $listing = array_map(fn ($p) => $p . ' (modified ' . date('Y-m-d H:i:s', filemtime($p)) . ')', $candidates);

        $path = $candidates[0];
        $size = filesize($path);
        $tail = $size > 60000
            ? file_get_contents($path, false, null, $size - 60000)
            : file_get_contents($path);

        $blocks = preg_split('/\n(?=\[\d{4}-\d{2}-\d{2})/', $tail);
        $blocks = array_reverse($blocks);

        return response(
            '<pre style="font:12px/1.5 monospace;padding:24px;white-space:pre-wrap;word-break:break-word">'
            . e("All log files found, newest first:\n" . implode("\n", $listing) . "\n\n")
            . e('Showing newest: ' . $path . "\n\n")
            . e(implode("\n\n", $blocks))
            . '</pre>'
        );
    }

    /** One-off: seeds a single Home Videos row for trying the feature at
     *  /test-video-page before anything goes on the real homepage. Safe
     *  to re-run — updates the same row (matched by title) instead of
     *  piling up duplicates. */
    public function seedTestHomeVideo(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $row = \App\Models\WebsiteSetup\HomeVideo::firstOrNew(['title' => 'Canva test video']);
        $row->video_url   = 'https://canva.link/4gvedxwcsb277j8';
        $row->orientation = 'landscape';
        $row->autoplay    = true;
        $row->sort_order  = 0;
        $row->status      = \App\Enums\Status::ACTIVE;
        $row->save();

        $embed = $row->resolveEmbed();

        return response(
            '<pre style="font:14px/1.5 monospace;padding:24px;white-space:pre-wrap;">'
            . "Home Video row #{$row->id} ready.\n\n"
            . "Detected type: {$embed['type']}\n\n"
            . ($embed['type'] === 'embed'
                ? "This is a Canva share link, not a public embed link — Canva treats it as\n"
                . "private/edit-only, so it will most likely NOT display for real visitors\n"
                . "(it returned 403 Forbidden when checked without your Canva login).\n\n"
                . "Fix: in Canva, open this design -> Share -> make sure it's set to\n"
                . "'Anyone with the link can view' -> then use Share -> More -> Embed to\n"
                . "get the public embed link, and paste THAT into Website Setup -> Home\n"
                . "Videos -> edit this row's video link. No code change needed.\n\n"
                : '')
            . "View the test page at: " . route('frontend.test-video-page') . "\n"
            . "Edit this video at: " . route('home-video.edit', $row->id)
            . '</pre>'
        );
    }

    /** Read-only: shows the live server's actual PHP upload limits, so
     *  "file too large" on Home Videos can be diagnosed without SSH/cPanel
     *  access — our own app-level cap (50MB) is separate from these and
     *  checked after these, so a file can fail here even when it's well
     *  under 50MB. */
    public function phpUploadLimits(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $rows = [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size'       => ini_get('post_max_size'),
            'max_execution_time'  => ini_get('max_execution_time') . 's',
            'max_input_time'      => ini_get('max_input_time') . 's',
            'memory_limit'        => ini_get('memory_limit'),
        ];

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . "This server's real PHP upload limits right now:\n\n"
            . implode("\n", array_map(fn ($k, $v) => str_pad($k, 22) . " = {$v}", array_keys($rows), $rows))
            . "\n\nA Home Video upload will fail below our own 50MB app limit if either\n"
            . "upload_max_filesize or post_max_size above is smaller than the file.\n"
            . "post_max_size must be bigger than upload_max_filesize (it covers the\n"
            . "whole form, not just the video) — if they're equal or post_max_size is\n"
            . "smaller, that's the actual problem.\n\n"
            . "To raise them on cPanel hosting: cPanel -> Software -> MultiPHP INI\n"
            . "Editor -> select this site's domain -> Editor Mode -> raise\n"
            . "upload_max_filesize and post_max_size (make post_max_size a bit bigger\n"
            . "than upload_max_filesize) -> Apply. No code change needed, takes effect\n"
            . "immediately."
            . '</pre>'
        );
    }

    /** Isolated test of the Backblaze B2 upload path, with nothing else in
     *  the way (no lesson form, no validation, no materials array) - pick
     *  a file, see exactly what B2Storage says, and if it worked, a link
     *  to actually open the file back from Backblaze (admin-only + key). */
    public function b2Test(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $storage = app(\App\Services\B2Storage::class);
        $result  = null;

        if (request()->isMethod('post')) {
            $file = request()->file('test_file');
            if (!$file) {
                $result = ['ok' => false, 'message' => 'No file was received - choose one and submit again.'];
            } elseif (!$file->isValid()) {
                $result = ['ok' => false, 'message' => 'The file did not upload properly (error code ' . $file->getError() . ').'];
            } else {
                $result = $storage->upload($file, 'b2-test');
                if ($result['ok']) {
                    $result['download_url'] = $storage->temporaryDownloadUrl($result['storage_key']);
                }
            }
        }

        $resultHtml = '';
        if ($result) {
            $resultHtml = $result['ok']
                ? '<p style="color:green;font-weight:bold;">Upload succeeded.</p>'
                    . '<p>Storage key: ' . e($result['storage_key']) . '</p>'
                    . '<p><a href="' . e($result['download_url']) . '" target="_blank">Click here to view/download the file back from Backblaze</a> (link expires in 10 minutes).</p>'
                : '<p style="color:#b91c1c;font-weight:bold;">Upload failed: ' . e($result['message']) . '</p>';
        }

        $mask = function ($v) {
            $v = (string) $v;
            return $v === '' ? '(empty)' : (strlen($v) <= 8 ? $v : substr($v, 0, 4) . '...' . substr($v, -4) . ' (' . strlen($v) . ' chars)');
        };

        return response(
            '<div style="font:14px/1.6 monospace;padding:24px;max-width:700px;">'
            . '<h3>Backblaze B2 upload test</h3>'
            . '<p>B2 credentials seen via env(): <strong>' . ($storage->isConfigured() ? 'yes' : 'NO - the B2_... lines are missing') . '</strong></p>'
            . '<p style="color:#666;">'
            . ' key_id: ' . $mask(env('B2_KEY_ID'))
            . ' | application_key: ' . $mask(env('B2_APPLICATION_KEY'))
            . ' | bucket_id: ' . $mask(env('B2_BUCKET_ID'))
            . ' | bucket_name: ' . $mask(env('B2_BUCKET_NAME'))
            . '</p>'
            . '<form method="post" enctype="multipart/form-data">'
            . csrf_field()
            . '<input type="file" name="test_file" required> '
            . '<button type="submit">Upload</button>'
            . '</form>'
            . '<div style="margin-top:20px;">' . $resultHtml . '</div>'
            . '</div>'
        );
    }

    /** One-off: creates the "Coordinator" role (if it doesn't exist yet —
     *  safe to re-run) and grants the Class Content permissions to it and
     *  to Teacher. Admin already gets every class_content_* permission
     *  automatically from syncPermissions() (role_id 1 gets everything in
     *  PERMISSION_GROUPS) — this handles the two roles that don't.
     *  Coordinator also gets read access to the existing student-progress
     *  reports (attendance/marksheet/merit list/progress card) so "check
     *  student progress" needs no new screens — fine-tune any of this
     *  later from the normal Roles screen, Coordinator is just a role
     *  like any other from here on. */
    public function seedCoordinatorRole(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $coordinator = Role::where('name', 'Coordinator')->first();
        if (!$coordinator) {
            $coordinator = Role::create([
                'name'        => 'Coordinator',
                'slug'        => 'coordinator',
                // Deliberately NOT class_content_read — that permission
                // unlocks the generic (unfiltered, drafts-and-all) module
                // list meant for Teacher/Admin. Coordinator's own queue at
                // /class-content-coordinator only needs coordinator_review.
                'permissions' => [
                    'class_content_coordinator_review',
                    'student_read',
                    'report_attendance_read',
                    'report_marksheet_read',
                    'report_merit_list_read',
                    'report_progress_card_read',
                ],
            ]);
            $report[] = "Created the Coordinator role (#{$coordinator->id}). It'll show up as a role option next time you add a Staff member.";
        } else {
            // Re-asserts the correct state every run (add coordinator_review
            // if missing, remove class_content_read if present) rather than
            // only ever subtracting — the normal Roles screen's edit form
            // resubmits the WHOLE permissions array from whatever's checked,
            // so a routine edit there (e.g. just to rename the role, or
            // change its status) silently drops anything not re-checked,
            // including this one if it's missed in a long checkbox list.
            $coordinatorPerms = is_array($coordinator->permissions) ? $coordinator->permissions : [];
            $fixed = array_values(array_unique(array_merge(
                array_diff($coordinatorPerms, ['class_content_read']),
                ['class_content_coordinator_review']
            )));
            sort($fixed);
            $before = $coordinatorPerms;
            sort($before);
            if ($fixed !== $before) {
                $coordinator->permissions = $fixed;
                $coordinator->save();
                $report[] = "Coordinator role already existed (#{$coordinator->id}) — corrected its permissions (added class_content_coordinator_review and/or removed class_content_read).";
            } else {
                $report[] = "Coordinator role already exists (#{$coordinator->id}) — permissions already correct.";
            }
        }

        $teacherKeywords = ['class_content_read', 'class_content_create', 'class_content_update', 'class_content_delete', 'class_content_submit'];
        $teacher = Role::where('name', 'Teacher')->first();
        if ($teacher) {
            $teacherPerms    = is_array($teacher->permissions) ? $teacher->permissions : [];
            $teacher->permissions = array_values(array_unique(array_merge($teacherPerms, $teacherKeywords)));
            $teacher->save();
            $report[] = 'Teacher role granted Class Content create/edit/submit permissions.';
        } else {
            $report[] = 'No "Teacher" role found — skipped (check the Roles screen manually if this looks wrong).';
        }

        // A Staff member's own "Change Permission" screen saves a personal
        // snapshot on the User row, and authEffectivePermissions() takes
        // the INTERSECTION of that snapshot with the role's permissions —
        // so any Teacher/Coordinator created (or last edited there) before
        // today keeps a stale snapshot that silently hides class_content_*
        // even though their role now has it. Patch every such snapshot too.
        $patched = [];
        $roleKeywordMap = [];
        if ($teacher) {
            $roleKeywordMap[$teacher->id] = $teacherKeywords;
        }
        if ($coordinator) {
            $roleKeywordMap[$coordinator->id] = ['class_content_coordinator_review'];
        }
        foreach ($roleKeywordMap as $roleId => $keywords) {
            foreach (\App\Models\User::where('role_id', $roleId)->get() as $u) {
                $userPerms = is_array($u->permissions) ? $u->permissions : [];
                if ($userPerms === []) {
                    continue; // no personal override saved — already inherits the role's permissions directly
                }
                $merged = array_values(array_unique(array_merge($userPerms, $keywords)));
                if ($merged !== $userPerms) {
                    $u->permissions = $merged;
                    $u->save();
                    $patched[] = $u->name;
                }
            }
        }
        if ($patched) {
            $report[] = 'Patched stale personal permission snapshots for: ' . implode(', ', $patched) . ' — they now see Class Content too.';
        }

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . "\n\nNext: add a Staff member and pick \"Coordinator\" as their role, same as creating a Teacher."
            . '</pre>'
        );
    }

    /** One-off: creates an "HR" role (if it doesn't exist yet — safe to
     *  re-run) with the Team Portal permissions, purely as a convenient
     *  starting point requested alongside the portal — the admin is free
     *  to rename it, grant portal_access/portal_manage to any other role
     *  instead (Admin, Accounting, a brand-new "Content Creator" role,
     *  whatever she creates), or hand both portal permissions to one
     *  person wearing two hats. Nothing here is hardcoded to "HR" beyond
     *  this one default role; every other role's portal access is just a
     *  normal Roles-screen checkbox from here on. Self-healing like
     *  seedCoordinatorRole(): re-asserts every run, and patches any
     *  already-saved personal permission snapshot on an HR user too.
     *
     *  Also grants the Team Portal to "Admin" — but deliberately as a
     *  ONE-TIME default, not self-healing: Super Admin asked to keep real
     *  control over what Admin can see, so once this has run, unchecking
     *  either portal permission on Admin from the Roles screen sticks —
     *  it is never silently re-added on a later /db/migrate visit. */
    public function seedHrRole(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $admin = Role::where('name', 'Admin')->first();
        if ($admin) {
            $adminPerms = is_array($admin->permissions) ? $admin->permissions : [];
            $merged = array_values(array_unique(array_merge($adminPerms, ['portal_access', 'portal_manage'])));
            if ($merged !== $adminPerms) {
                $admin->permissions = $merged;
                $admin->save();
                $report[] = 'Admin role granted Team Portal access (one-time default — safe to narrow later from the Roles screen, it will not come back).';
            } else {
                $report[] = 'Admin role already has Team Portal access.';
            }
        }

        $hr = Role::where('name', 'HR')->first();
        if (!$hr) {
            $hr = Role::create([
                'name'        => 'HR',
                'slug'        => 'hr',
                'permissions' => ['portal_access', 'portal_manage'],
            ]);
            $report[] = "Created the HR role (#{$hr->id}) with Team Portal access. It'll show up as a role option next time you add a Staff member — rename or repurpose it from the Roles screen any time.";
        } else {
            $hrPerms = is_array($hr->permissions) ? $hr->permissions : [];
            $fixed   = array_values(array_unique(array_merge($hrPerms, ['portal_access', 'portal_manage'])));
            sort($fixed);
            $before = $hrPerms;
            sort($before);
            if ($fixed !== $before) {
                $hr->permissions = $fixed;
                $hr->save();
                $report[] = "HR role already existed (#{$hr->id}) — re-added the Team Portal permissions.";
            } else {
                $report[] = "HR role already exists (#{$hr->id}) — permissions already correct.";
            }
        }

        $patched = [];
        foreach (\App\Models\User::where('role_id', $hr->id)->get() as $u) {
            $userPerms = is_array($u->permissions) ? $u->permissions : [];
            if ($userPerms === []) {
                continue;
            }
            $merged = array_values(array_unique(array_merge($userPerms, ['portal_access', 'portal_manage'])));
            if ($merged !== $userPerms) {
                $u->permissions = $merged;
                $u->save();
                $patched[] = $u->name;
            }
        }
        if ($patched) {
            $report[] = 'Patched stale personal permission snapshots for: ' . implode(', ', $patched) . ' — they now see the Team Portal too.';
        }

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . "\n\nTo give Team Portal access to a different role instead (Admin, Accounting, or a new role you create), go to Settings -> Roles, edit that role, and tick the two \"portal\" permissions."
            . '</pre>'
        );
    }

    /** One-off: creates the two built-in Team Portal responsibilities
     *  (content, audience) if they don't exist yet — safe to re-run,
     *  never touches one that already exists (so an admin-assigned owner
     *  is never reset). Phase 10's Social board module is what will
     *  actually check PortalResponsibility::ownerUserIdForKey() against
     *  these; this just makes sure the two rows exist to assign. */
    public function seedPortalDuties(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];
        $builtins = [
            ['key' => \App\Models\Portal\PortalResponsibility::KEY_CONTENT, 'title' => 'Content', 'description' => 'Create, plan, import and review reels.', 'freq' => 'daily'],
            ['key' => \App\Models\Portal\PortalResponsibility::KEY_AUDIENCE, 'title' => 'Audience numbers', 'description' => 'Note down views and followers.', 'freq' => 'daily'],
        ];

        foreach ($builtins as $def) {
            $existing = \App\Models\Portal\PortalResponsibility::where('key', $def['key'])->first();
            if ($existing) {
                $report[] = "\"{$def['title']}\" already exists (#{$existing->id}) — left as is.";
                continue;
            }
            $created = \App\Models\Portal\PortalResponsibility::create($def);
            $report[] = "Created \"{$def['title']}\" (#{$created->id}) — unowned until you assign it from Team Portal -> Responsibilities.";
        }

        return response('<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . implode("\n", $report) . '</pre>');
    }

    /** One-off: creates the "Staff Task Payouts" expense category (type 2
     *  = expense, matching every other expense head in AccountHeadSeeder)
     *  that Team Portal phase 7 records paid-task payouts against. Safe
     *  to re-run — never touches it if it already exists, and never
     *  touches any other account head. Approved design: see the phase 7
     *  write-up — payouts are expenses, never student fee entries. */
    public function seedPayoutExpenseHead(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $head = \App\Models\Accounts\AccountHead::where('name', 'Staff Task Payouts')->first();
        if ($head) {
            $message = "Already exists (#{$head->id}) — left as is.";
        } else {
            $head = new \App\Models\Accounts\AccountHead();
            $head->name   = 'Staff Task Payouts';
            $head->type   = 2; // expense
            $head->status = 1;
            $head->save();
            $message = "Created expense category \"Staff Task Payouts\" (#{$head->id}).";
        }

        return response('<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . $message . "\n\nTeam Portal paid-task payouts will now show up in Accounts -> Expenses under this category." . '</pre>');
    }

    /** One-off: creates the "Staff Growth Pay" expense category, same
     *  pattern as seedPayoutExpenseHead() above — a separate category so
     *  paid-task payouts and monthly growth pay stay distinguishable in
     *  the Expense report. */
    public function seedGrowthPayExpenseHead(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $head = \App\Models\Accounts\AccountHead::where('name', 'Staff Growth Pay')->first();
        if ($head) {
            $message = "Already exists (#{$head->id}) — left as is.";
        } else {
            $head = new \App\Models\Accounts\AccountHead();
            $head->name   = 'Staff Growth Pay';
            $head->type   = 2; // expense
            $head->status = 1;
            $head->save();
            $message = "Created expense category \"Staff Growth Pay\" (#{$head->id}).";
        }

        return response('<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . $message . "\n\nTeam Portal growth pay will now show up in Accounts -> Expenses under this category." . '</pre>');
    }

    /** One-off: a complete, self-contained Class Content worked example —
     *  a demo Department/Class/Subject, a Teacher and the Coordinator
     *  assigned over them (via staff_coordinators, same as a real
     *  assignment), one Unit holding one Module already Approved (full
     *  lessons/materials/activities/outcomes/project/quiz) and one Module
     *  still Submitted (so there's always something live sitting in the
     *  Coordinator's queue to act on), and three Students enrolled in that
     *  class/section so the Approved module is actually visible to
     *  someone. Every login uses password 123456 — Staff accounts get
     *  that by default (see UserRepository::store()), Students are told
     *  to use it explicitly. Fixed emails/titles, so revisiting this URL
     *  updates the same rows instead of creating duplicates. */
    public function seedClassContentCourseDemo(string $key, StudentRepository $studentRepo, UserRepository $users)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $department  = Department::firstOrCreate(['name' => 'Computer Science (Demo)'], ['status' => 1]);
        $class       = Classes::firstOrCreate(['name' => 'Grade 7 (Demo)'], ['status' => 1]);
        $subject     = Subject::firstOrCreate(['name' => 'Robotics (Demo)'], ['status' => 1]);
        $section     = Section::first() ?: Section::create(['name' => 'A', 'status' => 1]);
        $designation = Designation::firstOrCreate(['name' => 'Teacher'], ['status' => 1]);
        $gender      = Gender::first() ?: Gender::create(['name' => 'Male']);

        // Same definition seedCoordinatorRole() uses — created here too so
        // this one URL is enough on a tenant that hasn't run that yet.
        $coordinatorRole = Role::where('name', 'Coordinator')->first();
        if (!$coordinatorRole) {
            $coordinatorRole = Role::create([
                'name' => 'Coordinator',
                'slug' => 'coordinator',
                'permissions' => [
                    'class_content_coordinator_review',
                    'student_read',
                    'report_attendance_read',
                    'report_marksheet_read',
                    'report_merit_list_read',
                    'report_progress_card_read',
                ],
            ]);
            $report[] = 'Created the Coordinator role.';
        }
        $teacherRole = Role::where('name', 'Teacher')->first();
        if (!$teacherRole) {
            return response('No "Teacher" role found on this tenant — check Settings -> Roles before running this.', 422);
        }

        // ---- Coordinator staff ----
        $coordinatorEmail = 'demo.robotics.coordinator@brainovaschool.com';
        $coordinator = Staff::where('email', $coordinatorEmail)->first();
        if (!$coordinator) {
            $fake = new \Illuminate\Http\Request();
            $fake->merge([
                'first_name' => 'Sana', 'last_name' => 'Malik',
                'email' => $coordinatorEmail, 'phone' => '03001234501',
                'role' => $coordinatorRole->id, 'designation' => $designation->id,
                'department' => $department->id, 'gender' => $gender->id,
                'staff_id' => 70001, 'status' => 1, 'marital_status' => \App\Enums\MaritalStatus::UNMARRIED,
            ]);
            $result = $users->store($fake);
            if ($result !== 1) {
                return response('Could not create the demo coordinator (code ' . var_export($result, true) . ' — 2 means the staff subscription limit was reached).', 422);
            }
            $coordinator = Staff::where('email', $coordinatorEmail)->latest('id')->first();
            $report[] = 'Created coordinator: Sana Malik';
        }

        // ---- Teacher staff, assigned to that coordinator ----
        $teacherEmail = 'demo.robotics.teacher@brainovaschool.com';
        $teacher = Staff::where('email', $teacherEmail)->first();
        if (!$teacher) {
            $fake = new \Illuminate\Http\Request();
            $fake->merge([
                'first_name' => 'Imran', 'last_name' => 'Qureshi',
                'email' => $teacherEmail, 'phone' => '03001234502',
                'role' => $teacherRole->id, 'designation' => $designation->id,
                'department' => $department->id, 'gender' => $gender->id,
                'staff_id' => 70002, 'status' => 1, 'marital_status' => \App\Enums\MaritalStatus::UNMARRIED,
                'coordinators' => [$coordinator->id],
            ]);
            $result = $users->store($fake);
            if ($result !== 1) {
                return response('Coordinator created, but could not create the demo teacher (code ' . var_export($result, true) . ').', 422);
            }
            $teacher = Staff::where('email', $teacherEmail)->latest('id')->first();
            $report[] = 'Created teacher: Imran Qureshi (coordinator: Sana Malik)';
        } else {
            $teacher->coordinators()->syncWithoutDetaching([$coordinator->id]);
        }

        // ---- Subject assignment, so Robotics (Demo) shows as a course the teacher teaches ----
        // SubjectAssign/SubjectAssignChildren have no $fillable, so they're
        // built property-by-property (same as the other demo methods in
        // this controller) rather than via mass-assignment create().
        $assign = SubjectAssign::where('session_id', setting('session'))
            ->where('classes_id', $class->id)
            ->where('section_id', $section->id)
            ->first();
        if (!$assign) {
            $assign             = new SubjectAssign();
            $assign->session_id = setting('session');
            $assign->classes_id = $class->id;
            $assign->section_id = $section->id;
            $assign->status     = 1;
            $assign->save();
        }

        $assignChild = SubjectAssignChildren::where('subject_assign_id', $assign->id)
            ->where('subject_id', $subject->id)
            ->where('staff_id', $teacher->id)
            ->first();
        if (!$assignChild) {
            $assignChild                    = new SubjectAssignChildren();
            $assignChild->subject_assign_id = $assign->id;
            $assignChild->subject_id        = $subject->id;
            $assignChild->staff_id          = $teacher->id;
            $assignChild->status            = 1;
            $assignChild->save();
        }

        // ---- Unit ----
        $unit = \App\Models\ClassContent\ClassContentUnit::firstOrCreate(
            ['classes_id' => $class->id, 'section_id' => $section->id, 'subject_id' => $subject->id, 'title' => 'Unit 1: Getting Started With Robotics'],
            ['session_id' => setting('session'), 'description' => 'An introduction to robotics for beginners.', 'created_by' => $teacher->id, 'sort_order' => 0]
        );

        // ---- Module 1: Approved, full content ----
        $module1 = \App\Models\ClassContent\ClassContentModule::where('unit_id', $unit->id)->where('title', 'Module 1.1 — Introduction to Robotics')->first();
        if (!$module1) {
            $module1 = \App\Models\ClassContent\ClassContentModule::create([
                'session_id' => setting('session'), 'classes_id' => $class->id, 'section_id' => $section->id,
                'subject_id' => $subject->id, 'unit_id' => $unit->id,
                'title' => 'Module 1.1 — Introduction to Robotics',
                'description' => 'The basics every student should know before building anything.',
                'created_by' => $teacher->id, 'sort_order' => 0,
                'review_status' => \App\Models\ClassContent\ClassContentModule::APPROVED,
                'coordinator_id' => $coordinator->id,
                'coordinator_feedback' => 'Looks great — clear and age-appropriate. Approved to send on.',
                'coordinator_reviewed_at' => now()->subDays(2),
                'approved_at' => now()->subDay(),
            ]);

            $lesson1 = \App\Models\ClassContent\ClassContentLesson::create([
                'module_id' => $module1->id, 'title' => 'What is Robotics?',
                'description' => 'Robotics is the branch of technology that deals with designing, building and programming robots — machines that can sense their surroundings and act on their own.',
                'sort_order' => 0,
            ]);
            \App\Models\ClassContent\ClassContentMaterial::create(['lesson_id' => $lesson1->id, 'label' => 'School homepage (placeholder link)', 'url' => 'https://brainovaschool.com', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentActivity::create(['lesson_id' => $lesson1->id, 'title' => 'Spot the robot', 'description' => 'List three robots you have seen in real life, in movies, or at home (e.g. a robot vacuum).', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentOutcome::create(['lesson_id' => $lesson1->id, 'outcome_text' => 'Define what a robot is in your own words.', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentOutcome::create(['lesson_id' => $lesson1->id, 'outcome_text' => 'Name two places robots are used in everyday life.', 'sort_order' => 1]);

            $lesson2 = \App\Models\ClassContent\ClassContentLesson::create([
                'module_id' => $module1->id, 'title' => 'Parts of a Robot',
                'description' => 'Every robot has three basic parts: sensors (to sense the world), a controller (to decide what to do), and actuators (to act — move, grip, etc.).',
                'sort_order' => 1,
                'project_title' => 'Label a Robot',
                'project_description' => 'Draw a simple robot and label its sensor, controller and actuator.',
                'project_link_url' => 'https://brainovaschool.com',
                'quiz_title' => 'Parts of a Robot — Quick Check',
                'quiz_description' => '5 short questions on sensors, controllers and actuators.',
                'quiz_link_url' => 'https://brainovaschool.com',
            ]);
            \App\Models\ClassContent\ClassContentMaterial::create(['lesson_id' => $lesson2->id, 'label' => 'School homepage (placeholder link)', 'url' => 'https://brainovaschool.com', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentActivity::create(['lesson_id' => $lesson2->id, 'title' => 'Build with blocks', 'description' => 'Using any blocks/Lego at home, build a simple "robot" and point out its three parts.', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentOutcome::create(['lesson_id' => $lesson2->id, 'outcome_text' => 'Identify the sensor, controller and actuator on a given robot diagram.', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentOutcome::create(['lesson_id' => $lesson2->id, 'outcome_text' => 'Explain why a robot needs all three parts to work.', 'sort_order' => 1]);

            $report[] = 'Created Module 1.1 (Approved) with 2 lessons.';
        }

        // ---- Module 2: Submitted, waiting in the Coordinator's queue ----
        $module2 = \App\Models\ClassContent\ClassContentModule::where('unit_id', $unit->id)->where('title', 'Module 1.2 — Building Your First Robot')->first();
        if (!$module2) {
            $module2 = \App\Models\ClassContent\ClassContentModule::create([
                'session_id' => setting('session'), 'classes_id' => $class->id, 'section_id' => $section->id,
                'subject_id' => $subject->id, 'unit_id' => $unit->id,
                'title' => 'Module 1.2 — Building Your First Robot',
                'description' => 'A hands-on first build, ready for your review.',
                'created_by' => $teacher->id, 'sort_order' => 1,
                'review_status' => \App\Models\ClassContent\ClassContentModule::SUBMITTED,
                'submitted_at' => now(),
            ]);
            $lesson3 = \App\Models\ClassContent\ClassContentLesson::create([
                'module_id' => $module2->id, 'title' => 'Building a Simple Line-Follower',
                'description' => 'Step-by-step build of a basic robot that follows a line drawn on paper.',
                'sort_order' => 0,
            ]);
            \App\Models\ClassContent\ClassContentMaterial::create(['lesson_id' => $lesson3->id, 'label' => 'Build sheet (placeholder link)', 'url' => 'https://brainovaschool.com', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentActivity::create(['lesson_id' => $lesson3->id, 'title' => 'Build & test', 'description' => 'Build the line-follower and test it on a hand-drawn track.', 'sort_order' => 0]);
            \App\Models\ClassContent\ClassContentOutcome::create(['lesson_id' => $lesson3->id, 'outcome_text' => 'Assemble a simple robot from a kit following written steps.', 'sort_order' => 0]);

            $report[] = 'Created Module 1.2 (Submitted — waiting in Coordinator Review).';

            if ($coordinator->user_id) {
                \App\Services\Portal\PortalNotifier::send(
                    $coordinator->user_id,
                    'Module submitted for review',
                    $module2->title,
                    route('class-content-coordinator.show', $module2->id)
                );
            }
        }

        // ---- Students, enrolled in the same class/section ----
        $studentDefs = [
            ['first' => 'Ali',   'last' => 'Demo', 'email' => 'demo.robotics.student1@brainovaschool.com'],
            ['first' => 'Zara',  'last' => 'Demo', 'email' => 'demo.robotics.student2@brainovaschool.com'],
            ['first' => 'Bilal', 'last' => 'Demo', 'email' => 'demo.robotics.student3@brainovaschool.com'],
        ];
        $studentLogins = [];
        foreach ($studentDefs as $i => $s) {
            $student = Student::where('email', $s['email'])->first();
            if (!$student) {
                $fake = new \Illuminate\Http\Request();
                $fake->merge([
                    'first_name' => $s['first'], 'last_name' => $s['last'], 'email' => $s['email'],
                    'mobile' => '0300888800' . $i, 'admission_no' => 'DEMO-ROBOTICS-' . ($i + 1),
                    'password_type' => 'custom', 'password' => '123456',
                    'date_of_birth' => '2013-01-01', 'admission_date' => now()->format('Y-m-d'),
                    'status' => 1, 'class' => $class->id, 'section' => $section->id, 'siblings_discount' => 0,
                ]);
                $result = $studentRepo->store($fake);
                if (!$result['status']) {
                    return response('Everything else is done, but could not create student ' . $s['email'] . ': ' . $result['message'], 422);
                }
                $report[] = "Created student: {$s['first']} {$s['last']} ({$s['email']})";
            }
            $studentLogins[] = "{$s['first']} {$s['last']} — {$s['email']}";
        }

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . "\n\n=== LOGINS (every password is 123456) ===\n\n"
            . "COORDINATOR\n  Sana Malik — {$coordinatorEmail}\n\n"
            . "TEACHER\n  Imran Qureshi — {$teacherEmail}\n\n"
            . "STUDENTS\n  " . implode("\n  ", $studentLogins) . "\n\n"
            . "Class: {$class->name}  |  Subject: {$subject->name}  |  Section: {$section->name}\n"
            . "Unit: {$unit->title}\n"
            . "  - {$module1->title} — Approved, visible to the 3 students above\n"
            . "  - {$module2->title} — Submitted, open it as Sana Malik under Class Content -> Coordinator Review\n"
            . "\nMaterial/project/quiz links are placeholders pointing at the school homepage — replace them with real links any time from Edit."
            . '</pre>'
        );
    }

    /** Creates (or re-links) a real Program row for the Robotics demo under
     *  Beyond Academics, pointed at the Class/Section/Subject
     *  seedClassContentCourseDemo() already built - this is what makes it
     *  show up in that category's Course Details dropdown at all, since
     *  the dropdown lists Programs, not Subjects on their own. Also adds a
     *  Quiz, an Assignment and a Project homework, each linked to a
     *  specific lesson, with a deliberate mix of submission states (some
     *  graded, some awaiting marks, one with no submissions yet) so the
     *  "Homework & Assignments" block has every state to show instead of
     *  every lesson's empty state. */
    public function linkRoboticsProgramDemo(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $class   = Classes::where('name', 'Grade 7 (Demo)')->first();
        $section = Section::first();
        $subject = Subject::where('name', 'Robotics (Demo)')->first();
        $teacher = Staff::where('email', 'demo.robotics.teacher@brainovaschool.com')->first();

        if (!$class || !$subject || !$teacher) {
            return response('Run /db/seed-class-content-demo/{key} first — the Robotics (Demo) class, subject and teacher need to exist before this can link a Program to them.', 422);
        }

        $category = ProgramCategory::where('key', 'beyond_academics')->first();
        if (!$category) {
            return response('No "Beyond Academics" program category found.', 422);
        }

        $program = Program::where('slug', 'robotics-explorers-demo')->first();
        if (!$program) {
            $program = Program::create([
                'program_category_id' => $category->id,
                'title'        => 'Robotics Explorers (Demo)',
                'slug'         => 'robotics-explorers-demo',
                'badge'        => 'Robotics',
                'status_label' => 'ongoing',
                'description'  => 'A hands-on introduction to robotics — what robots are, their parts, and building a first simple robot that follows a line.',
                'age_range'    => '11-13',
                'grade'        => 'Grade 7',
                'lessons'      => '3 classes',
                'duration'     => '2 weeks',
                'accent'       => 'indigo',
                'overview'     => ['Students explore what robots are and how they sense, decide and act, then build and test a simple line-following robot of their own.'],
                'highlights'   => ['Robotics fundamentals', 'Hands-on building', 'Problem solving'],
                'format'       => 'In person, small group',
                'sort_order'   => 0,
                'status'       => 1,
                'classes_id'   => $class->id,
                'section_id'   => $section->id,
                'subject_id'   => $subject->id,
            ]);
            $report[] = 'Created Program: Robotics Explorers (Demo), linked to ' . $class->name . ' / ' . ($section->name ?? '') . ' / ' . $subject->name . '.';
        } else {
            $program->classes_id = $class->id;
            $program->section_id = $section->id;
            $program->subject_id = $subject->id;
            $program->program_category_id = $category->id;
            $program->save();
            $report[] = 'Program already existed — re-linked it to the demo Class/Section/Subject.';
        }

        $program->teachers()->syncWithoutDetaching([$teacher->id]);
        $report[] = 'Teacher Imran Qureshi assigned to the program.';

        $students = Student::whereIn('email', [
            'demo.robotics.student1@brainovaschool.com',
            'demo.robotics.student2@brainovaschool.com',
            'demo.robotics.student3@brainovaschool.com',
        ])->get()->keyBy('email');

        foreach ($students as $student) {
            StudentProgramEnrollment::firstOrCreate([
                'student_id' => $student->id,
                'program_id' => $program->id,
            ]);
        }
        $report[] = $students->count() . ' demo student(s) enrolled in the program.';

        $ali  = $students['demo.robotics.student1@brainovaschool.com'] ?? null;
        $zara = $students['demo.robotics.student2@brainovaschool.com'] ?? null;

        $lesson2 = \App\Models\ClassContent\ClassContentLesson::where('title', 'Parts of a Robot')->first();
        $lesson3 = \App\Models\ClassContent\ClassContentLesson::where('title', 'Building a Simple Line-Follower')->first();

        $today = now()->format('Y-m-d');

        // Direct property assignment + save() throughout below, never
        // Homework::create()/HomeworkStudent::create() - neither model
        // declares $fillable, and HomeworkRepository::store() itself
        // always builds rows this way for exactly that reason.
        if ($lesson2) {
            $quiz = \App\Models\Homework::where('class_content_lesson_id', $lesson2->id)->where('task_type', 'quiz')->first();
            if (!$quiz) {
                $quiz = new \App\Models\Homework();
                $quiz->session_id             = setting('session');
                $quiz->classes_id             = $class->id;
                $quiz->section_id             = $section->id;
                $quiz->subject_id             = $subject->id;
                $quiz->class_content_lesson_id = $lesson2->id;
                $quiz->title                  = 'parts_of_a_robot_quick_check_quiz_' . $today;
                $quiz->topic                  = 'Parts of a Robot';
                $quiz->task_type              = 'quiz';
                $quiz->date                   = $today;
                $quiz->submission_date        = now()->addDays(5)->format('Y-m-d');
                $quiz->marks                  = 10;
                $quiz->status                 = 1;
                $quiz->description            = '5 short questions on sensors, controllers and actuators.';
                $quiz->created_by             = $teacher->user_id ?? null;
                $quiz->save();
                $report[] = 'Created demo Quiz homework on "Parts of a Robot".';

                if ($ali) {
                    $row = new \App\Models\HomeworkStudent();
                    $row->student_id = $ali->id;
                    $row->homework_id = $quiz->id;
                    $row->date = $today;
                    $row->marks = 8;
                    $row->save();
                }
                if ($zara) {
                    $row = new \App\Models\HomeworkStudent();
                    $row->student_id = $zara->id;
                    $row->homework_id = $quiz->id;
                    $row->date = $today;
                    $row->marks = 6;
                    $row->save();
                }
                $report[] = 'Ali and Zara "submitted" the quiz — auto-graded 8/10 and 6/10, so it shows as fully graded.';
            }

            $assignment = \App\Models\Homework::where('class_content_lesson_id', $lesson2->id)->where('task_type', 'assignment')->first();
            if (!$assignment) {
                $assignment = new \App\Models\Homework();
                $assignment->session_id             = setting('session');
                $assignment->classes_id             = $class->id;
                $assignment->section_id             = $section->id;
                $assignment->subject_id             = $subject->id;
                $assignment->class_content_lesson_id = $lesson2->id;
                $assignment->title                  = 'label_a_robot_worksheet_assignment_' . $today;
                $assignment->topic                  = 'Label a Robot';
                $assignment->task_type              = 'assignment';
                $assignment->date                   = $today;
                $assignment->submission_date        = now()->addDays(5)->format('Y-m-d');
                $assignment->marks                  = 10;
                $assignment->status                 = 1;
                $assignment->description            = 'Draw a simple robot and label its sensor, controller and actuator.';
                $assignment->created_by             = $teacher->user_id ?? null;
                $assignment->save();
                $report[] = 'Created demo Assignment homework on "Parts of a Robot".';

                if ($ali) {
                    $row = new \App\Models\HomeworkStudent();
                    $row->student_id = $ali->id;
                    $row->homework_id = $assignment->id;
                    $row->date = $today;
                    $row->marks = null;
                    $row->save();
                }
                if ($zara) {
                    $row = new \App\Models\HomeworkStudent();
                    $row->student_id = $zara->id;
                    $row->homework_id = $assignment->id;
                    $row->date = $today;
                    $row->marks = null;
                    $row->save();
                }
                $report[] = 'Ali and Zara submitted the assignment — both still awaiting teacher marks, so it shows "2 in, 2 waiting".';
            }
        }

        if ($lesson3) {
            $project = \App\Models\Homework::where('class_content_lesson_id', $lesson3->id)->where('task_type', 'project')->first();
            if (!$project) {
                $project = new \App\Models\Homework();
                $project->session_id             = setting('session');
                $project->classes_id             = $class->id;
                $project->section_id             = $section->id;
                $project->subject_id             = $subject->id;
                $project->class_content_lesson_id = $lesson3->id;
                $project->title                  = 'line_follower_build_log_project_' . $today;
                $project->topic                  = 'Line-Follower Build Log';
                $project->task_type              = 'project';
                $project->date                   = $today;
                $project->submission_date        = now()->addDays(10)->format('Y-m-d');
                $project->marks                  = 20;
                $project->status                 = 1;
                $project->description            = "Document your line-follower build: photos of each step and a short note on what you'd improve.";
                $project->created_by             = $teacher->user_id ?? null;
                $project->save();
                $report[] = 'Created demo Project homework on "Building a Simple Line-Follower" — no submissions yet, shows the "None yet" state.';
            }
        }

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . "\n\nProgram: {$program->title}  (id {$program->id}, category: Beyond Academics)\n"
            . "Now open Beyond Academics -> Overview -> Course Details and pick \"{$program->title}\" from the Course dropdown.\n"
            . '</pre>'
        );
    }

    /** Read-only: dumps every "Coordinator"-named Role row (in case more
     *  than one exists) and every User whose role_id matches one of them —
     *  their raw role permissions, their raw personal permissions snapshot,
     *  and the actual computed intersection authEffectivePermissions()
     *  would return — so a "still doesn't see it" report can be diagnosed
     *  without guessing. */
    /** Read-only: dumps every staff_coordinators pivot row with both
     *  staff members' names resolved, plus every Program <-> Teacher
     *  link (staff_program_enrollments) - so "is X actually set as Y's
     *  coordinator" and "is X actually assigned to teach Program Y" can
     *  be answered directly instead of guessed at. */
    public function inspectCoordinatorLinks(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = [];

        $lines[] = '=== staff_coordinators (who coordinates whom) ===';
        $pivotRows = DB::table('staff_coordinators')->get();
        if ($pivotRows->isEmpty()) {
            $lines[] = 'No rows at all — nobody is set as anybody\'s coordinator yet.';
        }
        foreach ($pivotRows as $row) {
            $staff = Staff::find($row->staff_id);
            $coordinator = Staff::find($row->coordinator_staff_id);
            $staffName = $staff ? trim($staff->first_name . ' ' . $staff->last_name) . " (id {$staff->id})" : "missing staff id {$row->staff_id}";
            $coordinatorName = $coordinator ? trim($coordinator->first_name . ' ' . $coordinator->last_name) . " (id {$coordinator->id})" : "missing staff id {$row->coordinator_staff_id}";
            $lines[] = "{$staffName}  is coordinated by  {$coordinatorName}";
        }

        $lines[] = '';
        $lines[] = '=== staff_program_enrollments (who teaches which Program) ===';
        $teachRows = DB::table('staff_program_enrollments')->get();
        if ($teachRows->isEmpty()) {
            $lines[] = 'No rows at all — nobody is assigned to teach any Program yet.';
        }
        foreach ($teachRows as $row) {
            $staff = Staff::find($row->staff_id);
            $program = \App\Models\WebsiteSetup\Program::find($row->program_id);
            $staffName = $staff ? trim($staff->first_name . ' ' . $staff->last_name) . " (id {$staff->id})" : "missing staff id {$row->staff_id}";
            $programTitle = $program ? $program->title . " (id {$program->id})" : "missing program id {$row->program_id}";
            $lines[] = "{$staffName}  teaches  {$programTitle}";
        }

        return response('<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . implode("\n", $lines) . '</pre>');
    }

    /** Read-only: every student_program_enrollments row (who's actually
     *  enrolled in which Program) plus each Program's real status, so
     *  "the student doesn't see the course" can be told apart from
     *  "nothing was actually saved" vs. "the Program itself isn't Active"
     *  - the two things Student::programs()->active() silently filters on. */
    public function inspectStudentPrograms(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = [];

        $lines[] = '=== Programs and their status ===';
        foreach (Program::orderBy('id')->get() as $program) {
            $lines[] = "#{$program->id} \"{$program->title}\"  status=" . ($program->status ? 'Active' : 'INACTIVE (hidden from every student, even if enrolled)');
        }

        $lines[] = '';
        $lines[] = '=== student_program_enrollments (who is enrolled in which Program) ===';
        $rows = DB::table('student_program_enrollments')->get();
        if ($rows->isEmpty()) {
            $lines[] = 'No rows at all — nobody has been checked/saved as enrolled in any Program yet.';
        }
        foreach ($rows as $row) {
            $student = Student::find($row->student_id);
            $program = Program::find($row->program_id);
            $studentName = $student ? trim($student->first_name . ' ' . $student->last_name) . " (id {$student->id}, user_id {$student->user_id})" : "missing student id {$row->student_id}";
            $programTitle = $program ? $program->title . " (id {$program->id}, status=" . ($program->status ? 'Active' : 'INACTIVE') . ')' : "missing program id {$row->program_id}";
            $lines[] = "{$studentName}  is enrolled in  {$programTitle}";
        }

        $lines[] = '';
        $lines[] = '=== Students named "Ali" and their login User ===';
        $alis = Student::where('first_name', 'like', '%ali%')->get();
        if ($alis->isEmpty()) {
            $lines[] = 'No Student row matches "Ali".';
        }
        foreach ($alis as $ali) {
            $user = $ali->user_id ? User::find($ali->user_id) : null;
            $lines[] = "Student #{$ali->id} \"{$ali->first_name} {$ali->last_name}\" — user_id={$ali->user_id}" . ($user ? " -> User #{$user->id} <{$user->email}> role_id={$user->role_id}" : ' -> NO MATCHING USER ROW (this student has no login, or the login points elsewhere)');
            $enrolledIds = DB::table('student_program_enrollments')->where('student_id', $ali->id)->pluck('program_id');
            $lines[] = '  Enrolled program ids: ' . ($enrolledIds->isEmpty() ? '(none)' : $enrolledIds->implode(', '));
        }

        return response('<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** Read-only, and deliberately NOT admin-gated (only reveals the
     *  CURRENTLY logged-in user's own data) - meant to be opened while
     *  actually logged in as the student in question, to test the exact
     *  live condition the "My Courses" sidebar link uses. If this shows
     *  the right answer but the sidebar still doesn't, the sidebar itself
     *  is stale (a deploy/cache problem) rather than the underlying data
     *  or logic. */
    public function inspectMySidebarCheck(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check()) {
            return response('Not logged in.');
        }

        $user = Auth::user();
        $lines = [];
        $lines[] = "Logged in as User #{$user->id} <{$user->email}> role_id={$user->role_id}";

        $student = $user->student;
        $lines[] = 'auth()->user()->student: ' . ($student ? "Student #{$student->id} \"{$student->first_name} {$student->last_name}\"" : 'NULL — this is why the sidebar link is hidden.');

        if ($student) {
            $activePrograms = $student->programs()->active()->get(['programs.id', 'programs.title']);
            $lines[] = 'programs()->active()->exists(): ' . ($activePrograms->isNotEmpty() ? 'TRUE' : 'FALSE — this is why the sidebar link is hidden.');
            $lines[] = 'Active enrolled programs: ' . ($activePrograms->isEmpty() ? '(none)' : $activePrograms->map(fn ($p) => "#{$p->id} {$p->title}")->implode(', '));
        }

        return response('<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** Same diagnostic as inspectCoordinatorPermissions(), for the Teacher
     *  role / teacher_class_routine_read - used to find out why a given
     *  teacher still doesn't see "Routines > My Class Routine" even after
     *  /db/migrate and /db/sync-stale-permission-snapshots have both run. */
    public function inspectTeacherRoutinePermissions(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = [];
        $roles = Role::where('name', 'Teacher')->get();

        if ($roles->isEmpty()) {
            $lines[] = 'No Role named "Teacher" exists at all.';
        } elseif ($roles->count() > 1) {
            $lines[] = 'WARNING: ' . $roles->count() . ' separate Role rows are all named "Teacher" (ids: ' . $roles->pluck('id')->implode(', ') . ') — a staff member may be attached to a different one than the one the migration updated.';
        }

        foreach ($roles as $role) {
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];
            $lines[] = "\nRole #{$role->id} \"{$role->name}\" (slug: {$role->slug}) permissions:\n  " . (empty($rolePerms) ? '(none)' : implode(', ', $rolePerms));
            $lines[] = '  has teacher_class_routine_read: ' . (in_array('teacher_class_routine_read', $rolePerms, true) ? 'YES' : 'NO');

            $users = \App\Models\User::where('role_id', $role->id)->get();
            if ($users->isEmpty()) {
                $lines[] = '  No User rows have role_id = ' . $role->id . '.';
                continue;
            }

            foreach ($users as $u) {
                $userPerms = is_array($u->permissions) ? $u->permissions : [];
                $effective = ($userPerms === []) ? $rolePerms : array_values(array_intersect($rolePerms, $userPerms));
                $lines[] = "\n  User #{$u->id} \"{$u->name}\" <{$u->email}> role_id={$u->role_id}";
                $lines[] = '    personal permissions snapshot: ' . (empty($userPerms) ? '(none saved — inherits role directly)' : implode(', ', $userPerms));
                $lines[] = '    EFFECTIVE access to teacher_class_routine_read: ' . (in_array('teacher_class_routine_read', $effective, true) ? 'YES' : 'NO — this is why they can\'t see My Class Routine');
            }
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** "My Class Routine" throws array_merge(): Argument #2 must be of
     *  type array, false given at view('backend.teacher.class-routine',
     *  $data) - which means TeacherClassRoutineRepository::index()'s own
     *  try/catch is swallowing a real exception and returning false. Runs
     *  courseRows()/subjectRows() directly (outside that catch) for one
     *  named teacher so the real exception message + line surfaces
     *  instead of being hidden. Pass ?email=someone@example.com. */
    public function inspectTeacherRoutineError(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $email = request()->query('email');
        if (!$email) {
            return response('Pass ?email=someone@example.com (a Teacher account) in the URL.');
        }

        $user = \App\Models\User::where('email', $email)->first();
        if (!$user) {
            return response("No user found with email '{$email}'.");
        }

        $staff = $user->staff;
        $lines = [];
        $lines[] = "User #{$user->id} <{$user->email}> role_id={$user->role_id}";
        $lines[] = 'staff: ' . ($staff ? "Staff #{$staff->id} \"{$staff->first_name} {$staff->last_name}\"" : 'NULL');

        $repo = app(\App\Repositories\Backend\TeacherClassRoutineRepository::class);

        $lines[] = "\ncourseRows():";
        try {
            $rows = $repo->courseRows($staff);
            $lines[] = '  OK — ' . $rows->count() . ' row(s)';
        } catch (\Throwable $th) {
            $lines[] = '  THREW: ' . get_class($th) . ': ' . $th->getMessage();
            $lines[] = '  at ' . $th->getFile() . ':' . $th->getLine();
            $lines[] = $th->getTraceAsString();
        }

        $lines[] = "\nsubjectRows():";
        try {
            $rows = $repo->subjectRows($staff);
            $lines[] = '  OK — ' . $rows->count() . ' row(s)';
        } catch (\Throwable $th) {
            $lines[] = '  THREW: ' . get_class($th) . ': ' . $th->getMessage();
            $lines[] = '  at ' . $th->getFile() . ':' . $th->getLine();
            $lines[] = $th->getTraceAsString();
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    public function inspectCoordinatorPermissions(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = [];
        $roles = Role::where('name', 'Coordinator')->get();

        if ($roles->isEmpty()) {
            $lines[] = 'No Role named "Coordinator" exists at all — run /db/seed-coordinator-role/' . $key . ' first.';
        } elseif ($roles->count() > 1) {
            $lines[] = 'WARNING: ' . $roles->count() . ' separate Role rows are all named "Coordinator" (ids: ' . $roles->pluck('id')->implode(', ') . ') — a staff member may be attached to a different one than the one seed-coordinator-role keeps updating.';
        }

        foreach ($roles as $role) {
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];
            $lines[] = "\nRole #{$role->id} \"{$role->name}\" (slug: {$role->slug}) permissions:\n  " . (empty($rolePerms) ? '(none)' : implode(', ', $rolePerms));
            $lines[] = '  has class_content_coordinator_review: ' . (in_array('class_content_coordinator_review', $rolePerms, true) ? 'YES' : 'NO');

            $users = \App\Models\User::where('role_id', $role->id)->get();
            if ($users->isEmpty()) {
                $lines[] = '  No User rows have role_id = ' . $role->id . '.';
                continue;
            }

            foreach ($users as $u) {
                $userPerms = is_array($u->permissions) ? $u->permissions : [];
                $effective = ($userPerms === []) ? $rolePerms : array_values(array_intersect($rolePerms, $userPerms));
                $lines[] = "\n  User #{$u->id} \"{$u->name}\" <{$u->email}> role_id={$u->role_id}";
                $lines[] = '    personal permissions snapshot: ' . (empty($userPerms) ? '(none saved — inherits role directly)' : implode(', ', $userPerms));
                $lines[] = '    EFFECTIVE access to class_content_coordinator_review: ' . (in_array('class_content_coordinator_review', $effective, true) ? 'YES' : 'NO — this is why they can\'t see Coordinator Review');
            }
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** General version of the "stale snapshot" patch seedCoordinatorRole()
     *  already does for Coordinator/Teacher by hardcoded role name - this
     *  does it for EVERY role, so a brand-new custom role (e.g. a "Head"
     *  role created from the normal Roles screen, standing in for Admin
     *  on approvals) self-heals the same way instead of needing its own
     *  one-off method. ADDITIVE ONLY: for any User with a personal
     *  permissions snapshot (authEffectivePermissions() intersects it
     *  with their role), merges in whatever their CURRENT role grants
     *  that the snapshot is missing. Never removes anything, so a
     *  deliberate per-user restriction an admin set up on purpose is left
     *  alone - this only fixes the case where the role gained a
     *  permission (checked on the Roles screen) after that user's
     *  snapshot was last saved. Safe to re-run any time a role's
     *  permissions change. */
    public function syncStalePermissionSnapshots(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];
        $roles = Role::all();

        foreach ($roles as $role) {
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];
            if (empty($rolePerms)) {
                continue;
            }

            $users = \App\Models\User::where('role_id', $role->id)->get();
            foreach ($users as $u) {
                $userPerms = is_array($u->permissions) ? $u->permissions : [];
                if ($userPerms === []) {
                    continue; // no personal override saved - already inherits the role directly
                }
                $merged = array_values(array_unique(array_merge($userPerms, $rolePerms)));
                sort($merged);
                $sortedBefore = $userPerms;
                sort($sortedBefore);
                if ($merged !== $sortedBefore) {
                    $added = array_values(array_diff($rolePerms, $userPerms));
                    $u->permissions = $merged;
                    $u->save();
                    $report[] = "User #{$u->id} \"{$u->name}\" <{$u->email}> (role: {$role->name}) — added: " . implode(', ', $added);
                }
            }
        }

        if (!$report) {
            $report[] = 'Nothing to patch — every user with a personal permission snapshot already matches their role.';
        }

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . '</pre>'
        );
    }

    /** Read-only: every ClassContentModule row with its real review_status
     *  (so "nothing in Coordinator's queue" can be told apart from "it's
     *  still sitting in Draft because it was never actually submitted"),
     *  plus every Teacher's effective class_content_submit access — same
     *  stale-snapshot risk as class_content_coordinator_review, checked
     *  directly instead of assumed fixed. */
    public function inspectClassContentState(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = ['Modules:'];
        $modules = \App\Models\ClassContent\ClassContentModule::with('creator')->withCount('lessons')->orderByDesc('id')->get();
        if ($modules->isEmpty()) {
            $lines[] = '  (none exist in the database at all)';
        }
        foreach ($modules as $m) {
            $creatorName = $m->creator ? trim($m->creator->first_name . ' ' . $m->creator->last_name) : '(no creator)';
            $lines[] = "  #{$m->id} \"{$m->title}\" — status: {$m->review_status} — {$m->lessons_count} lesson(s) — by {$creatorName}";
        }

        $lines[] = "\nTeacher role + class_content_submit:";
        $teacher = Role::where('name', 'Teacher')->first();
        if (!$teacher) {
            $lines[] = '  No Role named "Teacher" found.';
        } else {
            $rolePerms = is_array($teacher->permissions) ? $teacher->permissions : [];
            $lines[] = "  Role #{$teacher->id} has class_content_submit: " . (in_array('class_content_submit', $rolePerms, true) ? 'YES' : 'NO');

            foreach (\App\Models\User::where('role_id', $teacher->id)->get() as $u) {
                $userPerms = is_array($u->permissions) ? $u->permissions : [];
                $effective = ($userPerms === []) ? $rolePerms : array_values(array_intersect($rolePerms, $userPerms));
                $lines[] = "  User #{$u->id} \"{$u->name}\" — effective class_content_submit: " . (in_array('class_content_submit', $effective, true) ? 'YES' : 'NO — they can\'t submit a module even with lessons added');
            }
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** School-wide usage check for the 3 legacy Class/Section/Subject-keyed
     *  systems under Learning Hub (Class Content, Homeworks, Exam/Online
     *  Exam) - inspectClassContentState() above only answers one class at a
     *  time. Read-only, nothing here changes any data - run before ever
     *  retiring/folding any of these 3 into the newer Program/Unit/Module
     *  system, since the one class sampled during the Learning Hub audit
     *  (AB_M_M_1/maths) had 0 Class Content lessons, but that's not proof
     *  every class/section/subject in the school is the same. */
    public function inspectLegacyContentUsage(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = [];
        $resolveCsc = function ($classesId, $sectionId, $subjectId) {
            $className   = Classes::find($classesId)->name ?? "class#{$classesId}";
            $sectionName = $sectionId ? (Section::find($sectionId)->name ?? "section#{$sectionId}") : '(no section)';
            $subjectName = Subject::find($subjectId)->name ?? "subject#{$subjectId}";
            return "{$className} / {$sectionName} / {$subjectName}";
        };

        $lines[] = '=== Class Content (Units & Modules -> Lessons) ===';
        $modules = \App\Models\ClassContent\ClassContentModule::withCount('lessons')->get();
        $lines[] = 'Total modules: ' . $modules->count() . ', total lessons: ' . $modules->sum('lessons_count');
        if ($modules->isEmpty()) {
            $lines[] = '  No modules anywhere in the school - confirmed unused school-wide.';
        } else {
            foreach ($modules->groupBy(fn ($m) => $m->classes_id . '-' . $m->section_id . '-' . $m->subject_id) as $group) {
                $m = $group->first();
                $lessonsWithContent = \App\Models\ClassContent\ClassContentLesson::whereIn('module_id', $group->pluck('id'))
                    ->where(function ($q) {
                        $q->whereNotNull('project_title')->orWhereNotNull('quiz_title')
                          ->orWhereHas('materials')->orWhereHas('activities')->orWhereHas('outcomes');
                    })->count();
                $lines[] = '  ' . $resolveCsc($m->classes_id, $m->section_id, $m->subject_id)
                    . ' — ' . $group->count() . ' module(s), ' . $group->sum('lessons_count') . ' lesson(s), '
                    . $lessonsWithContent . ' with real content (project/quiz/materials/activities/outcomes)';
            }
        }

        $lines[] = "\n=== Homeworks ===";
        $hwTotal = \App\Models\Homework::count();
        $lines[] = "Total homework rows: {$hwTotal}";
        if ($hwTotal === 0) {
            $lines[] = '  None anywhere in the school - confirmed unused school-wide.';
        } else {
            foreach (\App\Models\Homework::select('classes_id', 'section_id', 'subject_id')->get()
                ->groupBy(fn ($h) => $h->classes_id . '-' . $h->section_id . '-' . $h->subject_id) as $group) {
                $h = $group->first();
                $lines[] = '  ' . $resolveCsc($h->classes_id, $h->section_id, $h->subject_id) . ' — ' . $group->count() . ' homework(s)';
            }
            $linkedToClassContent = \App\Models\Homework::whereNotNull('class_content_lesson_id')->count();
            $lines[] = "  ({$linkedToClassContent} of these are linked to a Class Content lesson via \"Link to a class\" - the rest stand alone)";
        }

        $lines[] = "\n=== Examination / Online Examination ===";
        $examAssignTotal = \App\Models\Examination\ExamAssign::count();
        $onlineExamTotal = OnlineExam::count();
        $lines[] = "ExamAssign rows (offline exam schedules): {$examAssignTotal}";
        $lines[] = "OnlineExam rows: {$onlineExamTotal}";
        if ($onlineExamTotal > 0) {
            foreach (OnlineExam::select('classes_id', 'section_id', 'subject_id')->get()
                ->groupBy(fn ($o) => $o->classes_id . '-' . $o->section_id . '-' . $o->subject_id) as $group) {
                $o = $group->first();
                $lines[] = '  ' . $resolveCsc($o->classes_id, $o->section_id, $o->subject_id) . ' — ' . $group->count() . ' online exam(s)';
            }
        }
        if ($examAssignTotal === 0 && $onlineExamTotal === 0) {
            $lines[] = '  Neither anywhere in the school - confirmed unused school-wide.';
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** One-off: splits the old island-only visibility setting into the
     *  new per-feature FeatureAccess system (Avatar / Learning Island /
     *  AI Helper), with no change in who can currently see what:
     *   - 'island' gets exactly the old island_visible_to_all + tester list.
     *   - 'avatar' gets the SAME starting list, since avatar customisation
     *     was only ever reachable through the same island-gated page —
     *     splitting them apart here would otherwise silently lock every
     *     existing tester out of their own avatar.
     *   - 'ai_helper' defaults to visible to everyone, since it never had
     *     a per-student gate before this — narrowing it is now possible
     *     from the new admin screen, but doing it automatically here
     *     would hide something students could already use.
     *  Safe to re-run — skips any feature_key that already has a row. */
    public function seedFeatureAccess(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $islandVisibleToAll = (string) setting('island_visible_to_all') === '1';
        $islandTesterIds    = json_decode((string) setting('island_tester_student_ids'), true) ?: [];
        $islandTesterIds    = array_map('intval', $islandTesterIds);

        $seed = function (string $featureKey, bool $visibleToAll, array $testerIds) use (&$report) {
            if (\App\Models\LearningEngine\FeatureAccess::where('feature_key', $featureKey)->exists()) {
                $report[] = "{$featureKey}: already set up, left untouched.";
                return;
            }

            \App\Models\LearningEngine\FeatureAccess::create([
                'feature_key'    => $featureKey,
                'visible_to_all' => $visibleToAll,
            ]);
            foreach (array_unique($testerIds) as $studentId) {
                \App\Models\LearningEngine\FeatureAccessStudent::firstOrCreate([
                    'feature_key' => $featureKey,
                    'student_id'  => $studentId,
                ]);
            }
            $report[] = "{$featureKey}: visible_to_all=" . ($visibleToAll ? 'yes' : 'no') . ', testers=' . (count($testerIds) ?: 'none') . '.';
        };

        $seed('island', $islandVisibleToAll, $islandTesterIds);
        $seed('avatar', $islandVisibleToAll, $islandTesterIds);
        $seed('ai_helper', true, []);

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . "\n\nManage all three from Website Setup -> Student Feature Access."
            . '</pre>'
        );
    }

    /** Read-only: shows every staff row's real status/role_id against what
     *  the About page's "Our Featured Teachers" query actually filters on
     *  (status=ACTIVE, role_id=5) — used to work out why an active teacher
     *  isn't showing up there. */
    public function inspectTeachers(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $rows = Staff::with('role')->orderBy('id')->get();

        $lines = ["ACTIVE constant value: " . \App\Enums\Status::ACTIVE, "Query the About page runs: status = ACTIVE AND role_id = 5\n"];
        foreach ($rows as $s) {
            $passes = ((int) $s->status === (int) \App\Enums\Status::ACTIVE) && ((int) $s->role_id === 5);
            $lines[] = sprintf(
                '#%d %-20s status=%s(%s) role_id=%s(%s) upload_id=%s -> %s',
                $s->id,
                $s->first_name . ' ' . $s->last_name,
                $s->status,
                (int) $s->status === (int) \App\Enums\Status::ACTIVE ? 'active' : 'NOT active',
                $s->role_id,
                optional($s->role)->name ?: 'no role row',
                $s->upload_id ?: 'none',
                $passes ? 'WOULD show on About page' : 'excluded'
            );
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** Read-only: lists every ProgramCategory row exactly as it stands
     *  right now (id, name, slug, key, status, program count) - written
     *  to check, before relying on it, whether "Homeschooling" and
     *  "Online / Homeschooling" are the same category row renamed, or two
     *  separate rows, before the stable-`key` backfill above is trusted
     *  to have keyed the right one. Safe to leave deployed; it changes
     *  nothing. */
    public function inspectProgramCategories(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }
        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $lines = [];
        foreach (ProgramCategory::withCount('programs')->orderBy('id')->get() as $c) {
            $lines[] = sprintf(
                "#%d  name: \"%s\"  slug: \"%s\"  key: %s  status: %s  programs: %d",
                $c->id,
                $c->name,
                $c->slug,
                $c->key ?? '(none)',
                $c->status ? 'Active' : 'Inactive',
                $c->programs_count
            );
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** Diagnoses "I marked them as a Teacher on the Program but their
     *  sidebar still doesn't show it" for every Program at once, instead
     *  of guessing one case at a time - every Program with its category
     *  and its teachers() pivot, PLUS whether teachesInCategory() would
     *  actually return true for each of those teachers against both
     *  category-gated sections (Academics Boost / Beyond Academics).
     *  Pass ?program=name to filter to just one (partial, case-
     *  insensitive match). */
    public function inspectProgramTeacherLinks(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $filter = trim((string) request()->query('program', ''));

        $programs = \App\Models\WebsiteSetup\Program::with(['category', 'teachers'])
            ->when($filter !== '', fn ($q) => $q->where('title', 'like', '%' . $filter . '%'))
            ->orderBy('title')
            ->get();

        if ($programs->isEmpty()) {
            return response('No Program matched' . ($filter !== '' ? " \"{$filter}\"" : '') . '.');
        }

        $lines = [];
        foreach ($programs as $program) {
            $categoryName = $program->category?->name;
            // Was $program->active, a column that doesn't exist on this
            // table (Program's real flag is `status`) - always falsy, so
            // every single program printed "NOT active" here regardless
            // of its real state. Fixed to read the real column.
            $lines[] = "Program #{$program->id} \"{$program->title}\" — category: " . ($categoryName ?: '(none set)') . ((int) $program->status === 1 ? '' : ' — NOT active');

            if ($program->teachers->isEmpty()) {
                $lines[] = '  No teachers attached via Program::teachers() (the Teachers checkboxes on this Program\'s edit form).';
            }
            foreach ($program->teachers as $teacher) {
                $teacherUser = $teacher->user_id ? \App\Models\User::find($teacher->user_id) : null;
                // Matched on the category's stable `key` (what
                // teachesInCategory() itself actually checks now), not its
                // editable `name`/$categoryName above - this stayed right
                // even after "Academics Boost" was renamed to "Academic
                // Booster".
                $categoryKey      = $program->category?->key;
                $academicsBoost   = $categoryKey === 'academics_boost'  ? 'YES (this program IS Academics Boost)'   : 'no (this program is not Academics Boost)';
                $beyondAcademics  = $categoryKey === 'beyond_academics' ? 'YES (this program IS Beyond Academics)'  : 'no (this program is not Beyond Academics)';
                $lines[] = sprintf(
                    "  Teacher: %s %s (staff #%d)%s\n    Academics Boost sidebar would show: %s\n    Beyond Academics sidebar would show: %s",
                    $teacher->first_name,
                    $teacher->last_name,
                    $teacher->id,
                    $teacherUser ? " <{$teacherUser->email}>" : ' — NO linked User row, this person cannot log in at all',
                    $academicsBoost,
                    $beyondAcademics
                );
            }
            $lines[] = '';
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
    }

    /** Fills in realistic-looking submissions/grades for a Program's
     *  already-enrolled students, so Progress & Report / Course Details
     *  show a populated example instead of every row reading zero - for
     *  trying the new look out, not real coursework. Pass ?program_id=N
     *  for the one Program to seed; with no program_id, lists every
     *  Program (id, category, enrolled students, gradable lessons) so
     *  the right one can be picked. ADDITIVE ONLY - a (lesson, item,
     *  student) combo that already has a ProgramClassMark row (real or
     *  from a previous run of this) is left untouched, never overwritten. */
    public function seedProgramClassDemoData(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $programId = (int) request()->query('program_id', 0);

        if ($programId < 1) {
            $lines = ['Pass ?program_id=N to seed that Program. Candidates:', ''];
            \App\Models\WebsiteSetup\Program::with(['category', 'students', 'programClasses'])
                ->orderBy('id')
                ->get()
                ->each(function ($program) use (&$lines) {
                    $gradable = $program->programClasses->filter(fn ($c) => !empty($c->gradableItems()))->count();
                    $lines[] = sprintf(
                        "#%d  \"%s\"  category: %s  |  %d student(s) enrolled  |  %d of %d lesson(s) gradable",
                        $program->id,
                        $program->title,
                        $program->category?->name ?: '(none)',
                        $program->students->count(),
                        $gradable,
                        $program->programClasses->count()
                    );
                });

            return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n", $lines)) . '</pre>');
        }

        $program = \App\Models\WebsiteSetup\Program::with(['students', 'programClasses'])->find($programId);
        if (!$program) {
            return response("No Program #{$programId}.", 404);
        }

        $students = $program->students;
        $lessons  = $program->programClasses->filter(fn ($c) => !empty($c->gradableItems()))->values();

        if ($students->isEmpty() || $lessons->isEmpty()) {
            return response("Program #{$programId} needs at least one enrolled student and one lesson with a quiz/project/worksheet/assignment before this can seed anything.", 422);
        }

        $graderStaffId = Auth::user()->staff?->id;
        $sampleNotes = [
            "Here's my work for this one - let me know if anything needs fixing!",
            "I found this one tricky but I think I got it.",
            "Finished early, hope it's good!",
            null, null, // some students leave no note at all
        ];

        $created = 0;
        $graded  = 0;
        $now     = now();

        foreach ($lessons as $lessonIndex => $class) {
            foreach ($class->gradableItems() as $type => $item) {
                foreach ($students as $studentIndex => $student) {
                    $exists = \App\Models\WebsiteSetup\ProgramClassMark::where([
                        'program_class_id' => $class->id,
                        'assessment_type'  => $type,
                        'student_id'       => $student->id,
                    ])->exists();
                    if ($exists) {
                        continue;
                    }

                    // A spread of outcomes rather than everyone identical -
                    // later lessons/students trail off, so the class-wise
                    // table and segmented bar show a real mix of
                    // Completed/In Progress/Not Started, not one flat state.
                    $roll = ($lessonIndex + $studentIndex) % 4;
                    if ($roll === 3) {
                        continue; // this student hasn't touched this item at all
                    }

                    $mark = new \App\Models\WebsiteSetup\ProgramClassMark();
                    $mark->program_class_id   = $class->id;
                    $mark->assessment_type    = $type;
                    $mark->student_id         = $student->id;
                    $mark->submission_link_url = 'https://drive.google.com/example-demo-submission';
                    $mark->submission_note    = $sampleNotes[($lessonIndex + $studentIndex) % count($sampleNotes)];
                    $mark->submitted_at       = $now->copy()->subDays(rand(0, 6))->subHours(rand(0, 23));

                    if ($roll <= 1) {
                        // Graded - a believable score, skewed decent rather
                        // than a flat percentage for every single row.
                        $maxMarks   = $item['max_marks'] ?: 10;
                        $mark->marks       = rand((int) round($maxMarks * 0.55), $maxMarks);
                        $mark->graded_by   = $graderStaffId;
                        $mark->graded_at   = $mark->submitted_at->copy()->addHours(rand(1, 36));
                        $graded++;
                    }
                    // $roll === 2: submitted, left ungraded on purpose - the
                    // "waiting on you" pile Recent Activity/pendingSubmissions
                    // is meant to show.

                    $mark->save();
                    $created++;
                }
            }
        }

        return response(
            "Seeded Program #{$programId} (\"{$program->title}\"): {$created} submission(s) created, {$graded} of them graded.\n"
            . "Open its Progress & Report (?program={$programId}) to see the full picture."
        );
    }

    /** Diagnoses why a staff member's mobile "Team" login fails. Shows,
     *  per Staff row: the linked User's email/role_id/status and whether
     *  the row even has a usable password hash -- without ever printing
     *  the password itself. Pass ?email=someone@example.com to filter to
     *  one person. */
    public function inspectStaffLogins(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $filterEmail = request()->query('email');

        $rows = Staff::with(['role', 'user'])->orderBy('id')->get();

        $lines = [];
        foreach ($rows as $s) {
            $user = $s->user;
            if ($filterEmail && strtolower((string) $user?->email) !== strtolower($filterEmail)) {
                continue;
            }
            $lines[] = sprintf(
                "Staff #%d %-20s staff.role_id=%s(%s) staff.status=%s\n  user_id=%s | user.email=%s | user.role_id=%s | user.status=%s | password_hash_len=%s",
                $s->id,
                $s->first_name . ' ' . $s->last_name,
                $s->role_id,
                optional($s->role)->name ?: 'NO ROLE ROW',
                $s->status,
                $s->user_id ?: 'NULL (no linked login account!)',
                $user?->email ?: ($s->user_id ? 'NULL/empty email on user row!' : 'n/a'),
                $user?->role_id ?? 'n/a',
                $user?->status ?? 'n/a',
                $user ? strlen((string) $user->password) : 'n/a'
            );
        }

        if (empty($lines)) {
            $lines[] = $filterEmail
                ? "No Staff row's linked user.email matches '{$filterEmail}'."
                : 'No staff rows found.';
        }

        return response('<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' . e(implode("\n\n", $lines)) . '</pre>');
    }

    /** Resets one staff/teacher login's password to a freshly generated
     *  random value and shows it once, so a failing mobile login can be
     *  tested against a password we know for certain is correct -- without
     *  ever needing to see or guess what was typed on the phone. Pass
     *  ?email=someone@example.com. Never touches role_id 1 (use the
     *  existing Super Admin reset tool for that). */
    public function resetUserPassword(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $email = request()->query('email');
        if (!$email) {
            return response('Pass ?email=someone@example.com in the URL.');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response("No user found with email '{$email}'.");
        }
        if ((int) $user->role_id === 1) {
            return response('Refusing -- use the existing Super Admin reset tool for role_id 1 accounts.');
        }

        $newPassword = \Illuminate\Support\Str::random(10);
        $user->password = Hash::make($newPassword);
        $user->save();

        return response(
            '<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">' .
            e("Password reset for {$user->email} (user #{$user->id}).\n\nNew password: {$newPassword}\n\nUse this exact password to test the Team login now.") .
            '</pre>'
        );
    }

    /** Most of these are Website Setup / admin-only screens — nothing a
     *  Teacher, Parent or Student role should ever see. Earlier versions
     *  of this method granted them to any role holding 'news_read' (meant
     *  to catch a front-desk/content role), but Teacher also legitimately
     *  has 'news_read' to view school announcements, so every one of
     *  these ended up leaking into the Teacher sidebar too. Fixed to
     *  admin-only (role_id 1), and the stale grants already saved on
     *  other roles are stripped the same run.
     *
     *  'class_content', 'fees_payment_proof' and 'portal' are the
     *  deliberate exceptions: Teacher/Coordinator (class_content),
     *  Accounting (fees_payment_proof) and HR (portal — see
     *  seedHrRole()) are all SUPPOSED to hold some of these keywords,
     *  granted below, so all three groups are excluded from the strip
     *  list — otherwise every re-run of this migration would
     *  immediately wipe those grants straight back out. Any OTHER role
     *  the admin grants portal_access/portal_manage to from the normal
     *  Roles screen is untouched either way, since that grant lives on
     *  the role itself and this loop only ever strips the leaked
     *  website-setup keywords, never portal's.
     *
     *  Every other portal_* group (My Tasks, Paid Tasks, Work Log,
     *  Responsibilities, Analytics, Reels, Reel settings/characters,
     *  Growth Pay, Social/Planning settings, ...) is the SAME situation
     *  as 'portal' itself - an admin grants these per-role from the
     *  normal Roles screen, same as portal_access/portal_manage - but
     *  they were missing from this list, so this unconditional strip ran
     *  on EVERY /db/migrate visit (not just the one-off website-setup
     *  cleanup it's meant for) and silently stripped them back out of
     *  every non-admin role after every single deploy, forcing the admin
     *  to re-check them in Roles each time. Listed individually (not
     *  "every 'portal_' group") so a brand-new portal_* group added later
     *  starts life no different from any other: strippable by default,
     *  until someone grants it to a role, notices the exact same wipe,
     *  and deliberately adds it here too. */
    private function syncPermissions(): string
    {
        $added      = [];
        $allKeywords = [];
        $strippableKeywords = [];
        // Leave is also grandfathered in below (see the leave-access block)
        // for the same reason reel_studio/portal are: existing roles already
        // had real access to it (its routes carried no permission check at
        // all until this sync), so its keywords must never be auto-stripped.
        $nonStrippableGroups = [
            'class_content', 'fees_payment_proof', 'portal', 'reel_studio', 'leave_type', 'leave_request',
            'leave_log', 'leave_approval', 'subscription', 'attendance_teacher', 'social_board', 'planning_board',
            'portal_employees', 'portal_my_tasks', 'portal_paid_tasks', 'portal_work_log',
            'portal_my_responsibilities', 'portal_my_performance', 'portal_social_reels',
            'portal_social_suggest_reel', 'portal_social_content_pool', 'portal_reel_workflow',
            'portal_social_month_plan', 'portal_social_page_fixes', 'portal_manager_tasks', 'portal_settings',
            'portal_team_attendance', 'portal_manager_work_logs', 'portal_responsibilities_manage',
            'portal_analytics', 'portal_social_settings', 'portal_growth_pay', 'portal_reel_characters',
            'portal_reel_settings', 'ai_help_teacher', 'skill_mastery_report', 'teacher_class_routine',
        ];

        foreach (self::PERMISSION_GROUPS as $attribute => $keywords) {
            if (!Permission::where('attribute', $attribute)->exists()) {
                Permission::create(['attribute' => $attribute, 'keywords' => $keywords]);
                $added[] = $attribute;
            }
            $allKeywords = array_merge($allKeywords, array_values($keywords));
            if (!in_array($attribute, $nonStrippableGroups, true)) {
                $strippableKeywords = array_merge($strippableKeywords, array_values($keywords));
            }
        }

        // One-time rename: the old 'attendance' row (Read/Create) becomes
        // 'attendance_student', pairing with 'attendance_teacher' so the
        // Roles screen shows a plain Teacher/Student split instead of
        // Attendance/Attendance Report/Attendance Teacher. The keyword
        // STRINGS (attendance_read/attendance_create) are untouched, only
        // the row's attribute/keyword-keys change, so every role that
        // already has them keeps them with no re-grant needed. Self-guards:
        // once renamed, no row named 'attendance' is ever found again.
        $oldAttendance = Permission::where('attribute', 'attendance')->first();
        if ($oldAttendance) {
            $oldAttendance->attribute = 'attendance_student';
            $oldAttendance->keywords = ['read' => 'attendance_read', 'edit' => 'attendance_create'];
            $oldAttendance->save();
        }

        // One-time shrink: leave_request's row used to carry
        // read/create/update/delete(/approval) - those now live on their
        // own leave_log/leave_approval rows (same keyword STRINGS, just
        // regrouped), so leave_request itself should only ever show
        // Create. PERMISSION_GROUPS' create-if-missing check can't fix an
        // already-existing row, and a PERMISSION_COMPLETIONS merge can only
        // add keywords, never remove the stale ones a previous sync already
        // wrote - so this forces the shape directly. Self-guards via the
        // keys check, so it's a no-op once already shrunk.
        $leaveRequestPermission = Permission::where('attribute', 'leave_request')->first();
        if ($leaveRequestPermission && is_array($leaveRequestPermission->keywords)
            && array_keys($leaveRequestPermission->keywords) !== ['create']) {
            $leaveRequestPermission->keywords = ['create' => 'leave_request_create'];
            $leaveRequestPermission->save();
        }

        // Repair/complete rows an older tenant already has (see the doc
        // comment on PERMISSION_COMPLETIONS) — merged so a keyword an admin
        // already relies on is never dropped, only missing/wrong ones fixed.
        $completed = [];
        foreach (self::PERMISSION_COMPLETIONS as $attribute => $keywords) {
            $permission = Permission::where('attribute', $attribute)->first();
            if (!$permission) {
                Permission::create(['attribute' => $attribute, 'keywords' => $keywords]);
                $completed[] = $attribute . ' (new)';
                continue;
            }
            $existing = is_array($permission->keywords) ? $permission->keywords : [];
            $merged   = array_merge($existing, $keywords);
            if ($merged !== $existing) {
                $permission->keywords = $merged;
                $permission->save();
                $completed[] = $attribute;
            }
        }

        $strippedFrom = [];
        foreach (Role::all() as $role) {
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];

            if ((int) $role->id === 1) {
                $role->permissions = array_values(array_unique(array_merge($rolePerms, $allKeywords)));
                $role->save();
                continue;
            }

            $cleaned = array_values(array_diff($rolePerms, $strippableKeywords));
            if (count($cleaned) !== count($rolePerms)) {
                $role->permissions = $cleaned;
                $role->save();
                $strippedFrom[] = $role->name ?? ('role #' . $role->id);
            }
        }

        // Accounting reviews "already paid another way" submissions — kept
        // in sync on every run (not just granted once) for the same reason
        // the Coordinator role's permissions are: a routine edit on the
        // normal Roles screen resubmits the WHOLE permissions list from
        // whatever's checked, so a missed checkbox silently drops this.
        $accounting = Role::where('name', 'Accounting')->first();
        if ($accounting) {
            $accountingPerms = is_array($accounting->permissions) ? $accounting->permissions : [];
            $merged = array_values(array_unique(array_merge($accountingPerms, ['fees_payment_proof_review'])));
            if ($merged !== $accountingPerms) {
                $accounting->permissions = $merged;
                $accounting->save();
            }
        }

        // Admin (role_id=2) used to get into Assessment System
        // administration via a hardcoded role_id check, same as Super
        // Admin - now that it's a real permission, Admin needs it granted
        // explicitly (authHasPermission() only auto-passes role_id===1).
        // Kept in sync every run for the same reason as Accounting above.
        $adminRole = Role::find(2);
        if ($adminRole) {
            $adminPerms = is_array($adminRole->permissions) ? $adminRole->permissions : [];
            $merged = array_values(array_unique(array_merge($adminPerms, ['assessment_manage'])));
            if ($merged !== $adminPerms) {
                $adminRole->permissions = $merged;
                $adminRole->save();
            }
        }


        // One-time: Social Board and Planning Board used to be covered by
        // portal_manage (Task Board's own broad "manage everything in
        // Staff Zone" toggle) - now that each has its own manage keyword,
        // every role that already had portal_manage is grandfathered into
        // both, so nobody loses Social Board / Planning Board access the
        // moment this deploys. Only runs the one time these two rows are
        // first created - an admin's later choice to uncheck either one
        // for a role always sticks from then on (unlike the Reel Studio
        // grant below, which is deliberately perpetual). Runs before that
        // Reel Studio grant so a role grandfathered in here also picks up
        // reel_studio_access in this same pass, not the next one.
        $boardSplitGroups = ['social_board', 'planning_board'];
        if (count(array_intersect($boardSplitGroups, $added)) > 0) {
            foreach (Role::all() as $role) {
                if ((int) $role->id === 1) {
                    continue;
                }
                $rolePerms = is_array($role->permissions) ? $role->permissions : [];
                if (in_array('portal_manage', $rolePerms, true)) {
                    $role->permissions = array_values(array_unique(array_merge($rolePerms, ['social_board_manage', 'planning_board_manage'])));
                    $role->save();
                }
            }
        }

        // Reel Studio: PermissionCheck can only test one keyword at a time,
        // so social_board_manage holders need reel_studio_access explicitly
        // on their role too (Super Admin already gets it via the
        // role_id===1 branch above) — otherwise a Social Board admin who
        // never happened to tick that checkbox would be locked out of the
        // teacher-facing Reel Studio pages they're meant to always be able
        // to reach. Grant-only, re-checked every run, never strips a manual
        // revoke of social_board_manage itself (if that goes, this stops
        // being re-granted).
        foreach (Role::all() as $role) {
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];
            if (in_array('social_board_manage', $rolePerms, true) && !in_array('reel_studio_access', $rolePerms, true)) {
                $role->permissions = array_values(array_merge($rolePerms, ['reel_studio_access']));
                $role->save();
            }
        }

        // The Attendance sidebar used to split Daily/Subject Attendance
        // (gated attendance_read) from Daily Attendance Report and
        // Notification Setup (gated report_attendance_read) across 4 rows
        // whose sidebar permission didn't even match their route's
        // middleware (report_attendance_read in the sidebar vs
        // attendance_read on the actual routes) — e.g. Coordinator was
        // seeded with report_attendance_read only, so its "report" link
        // 403'd the moment it was clicked. Now merged into a single
        // "Student" entry gated by attendance_read alone, so any role that
        // already had report_attendance_read needs attendance_read too or
        // it loses the whole section. Grant-only, re-checked every run,
        // never strips a manual revoke of report_attendance_read itself
        // (if that goes, this stops being re-granted).
        foreach (Role::all() as $role) {
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];
            if (in_array('report_attendance_read', $rolePerms, true) && !in_array('attendance_read', $rolePerms, true)) {
                $role->permissions = array_values(array_merge($rolePerms, ['attendance_read']));
                $role->save();
            }
        }

        // Leave Type / Leave Request routes carried no PermissionCheck at
        // all before this sync — every staff role could already view,
        // create, edit and delete both freely. Now that real permission
        // checks exist (so the Roles screen can finally control this),
        // every existing role is grandfathered in with full access so
        // nobody is locked out on deploy; an admin can deliberately narrow
        // a specific role's access afterwards via the normal Roles screen.
        //
        // This must only ever fire ONCE — the very first sync run after
        // this deploy, which is the run where 'leave_type'/'leave_request'
        // get created and land in $added above. On every later run those
        // attributes already exist, so this is skipped entirely — otherwise
        // an admin who deliberately unchecked Leave for a role would find
        // it silently re-granted the next time anyone visits this URL.
        if (in_array('leave_type', $added, true) || in_array('leave_request', $added, true)) {
            $leaveKeywords = [
                'leave_type_read', 'leave_type_create', 'leave_type_update', 'leave_type_delete',
                'leave_request_read', 'leave_request_create', 'leave_request_update', 'leave_request_delete',
            ];
            foreach (Role::all() as $role) {
                if ((int) $role->id === 1) {
                    continue;
                }
                $rolePerms = is_array($role->permissions) ? $role->permissions : [];
                $role->permissions = array_values(array_unique(array_merge($rolePerms, $leaveKeywords)));
                $role->save();
            }
        }

        // Leave Approval used to be gated by leave_request_update alone (the
        // same bit that controls editing/managing someone else's leave
        // request). Now that Approval is its own permission, every role
        // that already had leave_request_update is grandfathered onto
        // leave_request_approval too, so nobody loses the ability to
        // approve the moment this ships. Fires only on the run where
        // leave_approval is first created (lands in $added above) —
        // afterward it's fully admin-controlled, same as the
        // leave_type/leave_request grandfather-in block above.
        if (in_array('leave_approval', $added, true)) {
            foreach (Role::all() as $role) {
                if ((int) $role->id === 1) {
                    continue;
                }
                $rolePerms = is_array($role->permissions) ? $role->permissions : [];
                if (in_array('leave_request_update', $rolePerms, true) && !in_array('leave_request_approval', $rolePerms, true)) {
                    $role->permissions = array_values(array_merge($rolePerms, ['leave_request_approval']));
                    $role->save();
                }
            }
        }

        // Ai Help Teacher / Skill Mastery Report used to be hardcoded to
        // role_id 1 or 5 in the sidebar (role 5 = Teacher), bypassing the
        // permission system entirely — an admin had no way to show/hide
        // them for any role. Grandfathered into the Teacher role only, and
        // only on the one run that creates these two attributes (same
        // one-time guard as Leave above), so the tools don't disappear for
        // teachers on deploy, but an admin's later choice to uncheck them
        // for Teacher (or grant them to another role) always sticks.
        if (in_array('ai_help_teacher', $added, true) || in_array('skill_mastery_report', $added, true)) {
            $teacherRole = Role::where('name', 'Teacher')->first();
            if ($teacherRole) {
                $teacherPerms = is_array($teacherRole->permissions) ? $teacherRole->permissions : [];
                $teacherRole->permissions = array_values(array_unique(array_merge($teacherPerms, ['ai_help_teacher_read', 'skill_mastery_report_read'])));
                $teacherRole->save();
            }
        }

        // "My Class Routine" (the teacher-facing counterpart to the
        // student's own Class Routine page) is brand new - grandfather it
        // into the Teacher role on the one run that creates this
        // attribute, same as ai_help_teacher/skill_mastery_report above,
        // so it isn't invisible to every teacher until an admin thinks to
        // go check the box herself.
        if (in_array('teacher_class_routine', $added, true)) {
            $teacherRole = Role::where('name', 'Teacher')->first();
            if ($teacherRole) {
                $teacherPerms = is_array($teacherRole->permissions) ? $teacherRole->permissions : [];
                $teacherRole->permissions = array_values(array_unique(array_merge($teacherPerms, ['teacher_class_routine_read'])));
                $teacherRole->save();
            }
        }

        // One-time repair: 'ai_help_teacher', 'skill_mastery_report' and
        // 'teacher_class_routine' were all missing from $nonStrippableGroups
        // above when each was first added, so the strip loop above
        // silently wiped their _read keyword back out of the Teacher role
        // on every /db/migrate run after the one that granted it (same bug
        // the portal_*/leave_* comment near $nonStrippableGroups
        // describes) — by the time this fix shipped, Teacher had lost all
        // three. Runs once, tracked by a Setting flag rather than Teacher's
        // current permissions, so it repairs this specific past damage
        // without refighting an admin's own later choice to uncheck any of
        // these for Teacher (now that all three are listed in
        // $nonStrippableGroups, nothing will strip them again either way).
        if (!\App\Models\Setting::where('name', 'teacher_strip_bug_repair_2026_12_31')->exists()) {
            $teacherRole = Role::where('name', 'Teacher')->first();
            if ($teacherRole) {
                $teacherPerms = is_array($teacherRole->permissions) ? $teacherRole->permissions : [];
                $teacherRole->permissions = array_values(array_unique(array_merge($teacherPerms, [
                    'ai_help_teacher_read', 'skill_mastery_report_read', 'teacher_class_routine_read',
                ])));
                $teacherRole->save();
            }
            \App\Models\Setting::create(['name' => 'teacher_strip_bug_repair_2026_12_31', 'value' => ['repaired_at' => now()->toDateTimeString()]]);
        }

        // Subscriptions used to show to every logged-in account (the sidebar
        // link and the route both only checked env('APP_SAAS'), no
        // permission at all). Grandfathered onto the Admin role (id 2) only
        // — Super Admin already gets every new keyword via the id===1
        // branch above, and Subscriptions is a billing/plan screen no
        // Teacher/Staff/Student/Parent role should have had anyway. Same
        // one-time guard as the blocks above: only fires the run that
        // creates 'subscription_read', never again.
        if (in_array('subscription', $added, true)) {
            $adminRole = Role::find(2);
            if ($adminRole) {
                $adminPerms = is_array($adminRole->permissions) ? $adminRole->permissions : [];
                $adminRole->permissions = array_values(array_unique(array_merge($adminPerms, ['subscription_read'])));
                $adminRole->save();
            }
        }

        // Teacher Attendance (new) is a supervisory view of every staff
        // member's login log, not something every attendance_read holder
        // (e.g. a Teacher marking their own class) should get for free.
        // Grandfathered onto Admin only — Super Admin already gets it via
        // the id===1 branch above — same one-time guard as Subscriptions.
        if (in_array('attendance_teacher', $added, true)) {
            $adminRole = Role::find(2);
            if ($adminRole) {
                $adminPerms = is_array($adminRole->permissions) ? $adminRole->permissions : [];
                $adminRole->permissions = array_values(array_unique(array_merge($adminPerms, ['attendance_teacher_read'])));
                $adminRole->save();
            }
        }

        // Team Portal / Social Board items (Employees, My Tasks, Paid Tasks,
        // My Work Log, My Responsibilities, My Performance, Reels, Month
        // Plan, Page Fixes) used to show unconditionally to any role with
        // portal_access — there was no way to hide just one of them. Every
        // role that already has portal_access is grandfathered in with all
        // nine so nobody loses a page they're currently using, but — same
        // one-time guard as Leave/Teacher Tools above — only on the single
        // run that creates these attributes, never again, so an admin's
        // later choice to uncheck one for a role always sticks.
        $portalItemGroups = [
            'portal_employees', 'portal_my_tasks', 'portal_paid_tasks', 'portal_work_log',
            'portal_my_responsibilities', 'portal_my_performance',
            'portal_social_reels', 'portal_social_month_plan', 'portal_social_page_fixes',
        ];
        if (count(array_intersect($portalItemGroups, $added)) > 0) {
            $portalItemKeywords = array_map(fn ($attribute) => $attribute . '_read', $portalItemGroups);
            foreach (Role::all() as $role) {
                if ((int) $role->id === 1) {
                    continue;
                }
                $rolePerms = is_array($role->permissions) ? $role->permissions : [];
                if (in_array('portal_access', $rolePerms, true)) {
                    $role->permissions = array_values(array_unique(array_merge($rolePerms, $portalItemKeywords)));
                    $role->save();
                }
            }
        }

        $summary = $added ? ('added ' . implode(', ', $added)) : 'all present';
        if ($completed) {
            $summary .= ' — completed/repaired: ' . implode(', ', $completed);
        }
        if ($strippedFrom) {
            $summary .= ' — removed leaked website-setup permissions from: ' . implode(', ', $strippedFrom);
        }
        return $summary;
    }

    /** One-off: creates the Parent Panel / Student Panel sidebar-visibility
     *  Permission rows (resources/views/parent-panel/partials/sidebar.blade.php
     *  and resources/views/student-panel/partials/sidebar.blade.php now check
     *  authHasPermission('parent_xxx_view') / 'student_panel_xxx_view' on
     *  every item) and grants the existing "Student" (#6) and "Gurdian" (#7)
     *  roles every one of them - both roles were seeded with permissions=[],
     *  and authHasPermission() returns false for everything when a role has
     *  no permissions at all, so skipping this step would hide every sidebar
     *  item from every real parent/student the moment the gated views and
     *  routes deploy. Safe to re-run: only adds permissions that are missing,
     *  never removes one an admin may have already unticked from the Roles
     *  screen. */
    public function seedParentStudentPermissions(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }

        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $parentKeywords = [
            'parent_subject_list_view', 'parent_class_routine_view', 'parent_fees_view',
            'parent_behaviour_record_view', 'parent_transport_view', 'parent_exam_routine_view',
            'parent_marksheet_view', 'parent_assessment_system_view', 'parent_attendance_view',
            'parent_notices_view', 'parent_library_view', 'parent_leave_view',
            'parent_homeworks_view', 'parent_class_content_view', 'parent_study_material_view',
            'parent_live_chat_view', 'parent_forums_view',
        ];
        $studentKeywords = [
            'student_panel_subject_list_view', 'student_panel_class_routine_view', 'student_panel_fees_view',
            'student_panel_behaviour_record_view', 'student_panel_transport_view', 'student_panel_exam_routine_view',
            'student_panel_online_examination_view', 'student_panel_homeworks_view', 'student_panel_class_content_view',
            'student_panel_study_material_view', 'student_panel_leave_view', 'student_panel_gmeet_view',
            'student_panel_marksheet_view', 'student_panel_assessment_system_view', 'student_panel_attendance_view',
            'student_panel_notices_view', 'student_panel_library_view', 'student_panel_live_chat_view',
            'student_panel_forums_view',
        ];

        $attributes = [];
        foreach ($parentKeywords as $kw) {
            $attributes[substr($kw, 0, -5)] = ['view' => $kw]; // strip trailing "_view"
        }
        foreach ($studentKeywords as $kw) {
            $attributes[substr($kw, 0, -5)] = ['view' => $kw];
        }

        $createdPermissions = [];
        foreach ($attributes as $attribute => $keywords) {
            if (!Permission::where('attribute', $attribute)->exists()) {
                Permission::create(['attribute' => $attribute, 'keywords' => $keywords]);
                $createdPermissions[] = $attribute;
            }
        }

        $report = [];
        $report[] = $createdPermissions
            ? ('Created ' . count($createdPermissions) . ' new permission(s): ' . implode(', ', $createdPermissions))
            : 'All Parent/Student Panel permissions already existed.';

        foreach ([6 => ['label' => 'Student', 'keywords' => $studentKeywords], 7 => ['label' => 'Gurdian', 'keywords' => $parentKeywords]] as $roleId => $info) {
            $role = Role::find($roleId);
            if (!$role) {
                $report[] = "Role #{$roleId} ({$info['label']}) not found - skipped.";
                continue;
            }
            $before = is_array($role->permissions) ? $role->permissions : [];
            $merged = array_values(array_unique(array_merge($before, $info['keywords'])));
            sort($before);
            $sortedMerged = $merged;
            sort($sortedMerged);
            if ($sortedMerged !== $before) {
                $role->permissions = $merged;
                $role->save();
                $report[] = "{$info['label']} role (#{$roleId}) granted every Panel sidebar permission - every item stays visible until you untick one from Settings -> Roles.";
            } else {
                $report[] = "{$info['label']} role (#{$roleId}) already had every Panel sidebar permission.";
            }

            // authEffectivePermissions() only falls back to the role template
            // when a user's own permissions snapshot is empty - patch any
            // individual parent/student account that already has a non-empty
            // one, so it doesn't silently miss the new grants (same approach
            // as seedHrRole() above).
            $patched = [];
            foreach (\App\Models\User::where('role_id', $roleId)->get() as $u) {
                $userPerms = is_array($u->permissions) ? $u->permissions : [];
                if ($userPerms === []) {
                    continue;
                }
                $mergedUser = array_values(array_unique(array_merge($userPerms, $info['keywords'])));
                if ($mergedUser !== $userPerms) {
                    $u->permissions = $mergedUser;
                    $u->saveQuietly();
                    $patched[] = $u->name;
                }
            }
            if ($patched) {
                $report[] = "Patched stale personal permission snapshots for {$info['label']}(s): " . implode(', ', $patched);
            }
        }

        return response(
            '<pre style="font:14px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . "\n\nTo hide an item (e.g. Assessment System) from Parents or Students: go to Settings -> Roles, edit \"Gurdian\" or \"Student\", open the \"Parent Panel\" / \"Student Panel\" section, untick that item, and save."
            . '</pre>'
        );
    }

    /** Read-only diagnostic: for every Student row, print its raw status
     *  and every SessionClassStudent row it has (which session, which
     *  class) - explains why a student can appear in a raw Student::all()
     *  picker (e.g. Program edit's Students list) while being invisible in
     *  the Student List, which is built from SessionClassStudent rows for
     *  the CURRENT session only. Nothing is changed here. */
    public function inspectStudents(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }
        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $currentSession = setting('session');
        $report = ["Current session id: {$currentSession}", ''];

        $students = Student::orderBy('first_name')->get();
        $allRows  = SessionClassStudent::with('class')->get()->groupBy('student_id');

        foreach ($students as $s) {
            $statusLabel = $s->status == 1 ? 'ACTIVE' : 'INACTIVE';
            $line = "#{$s->id} {$s->first_name} {$s->last_name} - status: {$statusLabel}";
            $rows = $allRows->get($s->id, collect());
            if ($rows->isEmpty()) {
                $line .= ' - NO SessionClassStudent rows at all (invisible in Student List for every session, but still in Student::all() pickers)';
            } else {
                $line .= ' - ' . $rows->map(function ($r) use ($currentSession) {
                    $tag = $r->session_id == $currentSession ? 'CURRENT' : 'OTHER';
                    return "[session {$r->session_id} {$tag}, class " . ($r->class->name ?? $r->classes_id) . ', ' . ($r->enrollment_type ?? 'primary') . ']';
                })->implode(' ');
            }
            $report[] = $line;
        }

        return response(
            '<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . '</pre>'
        );
    }

    /** One-off cleanup: deletes the exact 28 orphaned Student records found
     *  by inspectStudents() above (every one had zero SessionClassStudent
     *  rows in any session - never actually enrolled in a class, so never
     *  visible in the Student List, only in raw Student::all() pickers like
     *  Program edit's Students list). Confirmed with the user by name
     *  before this was written. Reuses StudentRepository::destroy() - the
     *  exact same per-student deletion the Student List's own Delete button
     *  calls - so behavior (deletes the student's own user/uploads, any
     *  SessionClassStudent rows, then the student row; leaves the parent/
     *  guardian record alone, same as that button always has) is identical,
     *  just run here since these rows were never reachable from that screen. */
    public function deleteOrphanedStudents(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }
        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $ids = [42, 35, 34, 26, 40, 33, 23, 43, 28, 25, 22, 41, 18, 19, 30, 38, 29, 21, 47, 31, 39, 32, 20, 44, 45, 46, 27, 24];

        $repo    = app(\App\Repositories\StudentInfo\StudentRepository::class);
        $report  = [];
        foreach ($ids as $id) {
            $student = Student::find($id);
            if (!$student) {
                $report[] = "#{$id} - not found (already gone)";
                continue;
            }
            // Safety check this route was built for: refuse to touch a
            // student that actually has an enrollment row after all -
            // only the specific no-enrollment rows this was written for.
            if (SessionClassStudent::where('student_id', $id)->exists()) {
                $report[] = "#{$id} {$student->first_name} {$student->last_name} - SKIPPED (has a SessionClassStudent row now, not an orphan anymore)";
                continue;
            }
            $name   = "{$student->first_name} {$student->last_name}";
            $result = $repo->destroy($id);
            $report[] = "#{$id} {$name} - " . ($result['status'] ? 'deleted' : 'FAILED: ' . $result['message']);
        }

        return response(
            '<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . '</pre>'
        );
    }

    /** Read-only: for every Program, reports how its lessons are actually
     *  built, so the "some courses look different on Course Details" report
     *  can be confirmed against real data instead of guessed at. For each
     *  ProgramClass lesson, counts resources added as generic Materials
     *  (the ones that get the nice list+preview UI) vs. resources added via
     *  the separate Project/Worksheet/Assignment/Quiz fields (each of which
     *  renders as its own standalone block today - see
     *  resources/views/class-content/_program-class-lesson.blade.php). */
    public function inspectCourseContent(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }
        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $report = [];

        $programs = Program::with(['programClasses.materials', 'programClasses.quizQuestions'])->orderBy('title')->get();
        foreach ($programs as $p) {
            $linked = $p->isLinkedToClassContent();
            $report[] = "Program #{$p->id} \"{$p->title}\" - linked to Class Content: " . ($linked ? 'yes' : 'no');

            if ($linked) {
                $lessons = $p->contentModules()->flatMap(fn ($m) => $m->lessons);
                foreach ($lessons as $l) {
                    $report[] = "  [ClassContent] lesson #{$l->id} \"{$l->title}\" - materials: {$l->materials->count()}, quiz_title: " . ($l->quiz_title ?: '(none)');
                }
            }

            foreach ($p->programClasses as $pc) {
                $fieldBlocks = [];
                if ($pc->hasProject())    { $fieldBlocks[] = 'Project'; }
                if ($pc->hasWorksheet())  { $fieldBlocks[] = 'Worksheet'; }
                if ($pc->hasAssignment()) { $fieldBlocks[] = 'Assignment'; }
                if ($pc->hasQuiz())       { $fieldBlocks[] = 'Quiz(' . $pc->quiz_title . ', ' . $pc->quizQuestions->count() . ' questions)'; }
                $report[] = "  [ProgramClass] lesson #{$pc->id} \"{$pc->title}\" - materials: {$pc->materials->count()}, separate-field blocks: " . ($fieldBlocks ? implode(', ', $fieldBlocks) : '(none)');
            }

            if ($p->programClasses->isEmpty() && !$linked) {
                $report[] = '  (no lessons at all yet)';
            }
            $report[] = '';
        }

        return response(
            '<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . implode("\n", $report)
            . '</pre>'
        );
    }

    /** One-off: flips every existing ProgramClassMaterial to hidden from
     *  students (is_visible = false), to match the new "hidden until a
     *  teacher deliberately ticks it on" default new resources are now
     *  created with (see ProgramClassMaterialController::storeQuickAdd()).
     *  Confirmed with the user - this intentionally hides resources that
     *  are live today; a teacher re-enables each one (or a whole lesson at
     *  once, via "Show all to students") from Course Details' "Manage
     *  lessons (Units & Modules)" screen. Safe to re-run - matches nothing
     *  the second time. Class Content materials have no such visibility
     *  flag at all (always shown once their lesson is approved), so this
     *  only touches Program Class resources. */
    public function hideAllProgramMaterials(string $key)
    {
        if (!hash_equals(self::KEY, $key)) {
            abort(404);
        }
        if (!Auth::check() || (int) Auth::user()->role_id !== 1) {
            abort(403, 'Log in as the main administrator first, then reload this page.');
        }

        $count = \App\Models\WebsiteSetup\ProgramClassMaterial::where('is_visible', true)->update(['is_visible' => false]);

        return response(
            '<pre style="font:13px/1.6 monospace;padding:24px;white-space:pre-wrap;">'
            . "Hid {$count} resource(s) from students. Re-enable from Course Details -> \"Manage lessons (Units & Modules)\" -> tick \"Students\" on each one, or use \"Show all to students\" per lesson."
            . '</pre>'
        );
    }
}
