<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Learning Hub > Overview - one catalog-browse page across all 4 Course
 *  Catalogue categories (Homeschooling, Academics Boost, Beyond Academics,
 *  Beyond Screens), replacing the need to open each category's own
 *  separate Overview page just to see its Featured Courses. Bulleted by
 *  category (keyed by ProgramCategory's stable `key`, not its editable
 *  `name` - see teachesInCategory()'s own comment for why), defaulting to
 *  every category at once. A course card still opens the same public
 *  course page every one of these category Overview pages already links
 *  to (frontend.course-detail) - this page is a browse/catalog view, same
 *  one those 4 pages show, not the internal Course Details management
 *  page (that's what Learning Hub > Courses, ProgramCourseHubController,
 *  is for). */
class LearningHubOverviewController extends Controller
{
    private const CATEGORY_KEYS = ['homeschooling', 'academics_boost', 'beyond_academics', 'beyond_screens'];

    public function index(Request $request)
    {
        $user    = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        if (!$isAdmin && !isTeachingStaff() && !hasPermission('class_content_coordinator_review') && !hasPermission('class_content_approve')) {
            abort(403, ___('alert.You are not authorized to access this page'));
        }

        $categories = ProgramCategory::whereIn('key', self::CATEGORY_KEYS)->orderBy('sort_order')->get()->keyBy('key');

        $selectedKey = $request->query('category');
        $selected    = $selectedKey ? $categories->get($selectedKey) : null;

        $data['categories']       = $categories;
        $data['selectedKey']      = $selected ? $selectedKey : null;
        $data['selectedCategory'] = $selected;
        $data['programs']         = Program::active()
            ->when($selected, fn ($q) => $q->where('program_category_id', $selected->id))
            ->when(!$selected, fn ($q) => $q->whereIn('program_category_id', $categories->pluck('id')))
            ->with(['upload', 'category'])
            ->orderBy('sort_order')
            ->get();

        $data['title'] = 'Learning Hub — Overview';

        return view('learning-hub.overview', compact('data'));
    }
}
