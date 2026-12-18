<?php

namespace App\Http\Controllers\Frontend;

use PDF;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Repositories\GenderRepository;
use Illuminate\Support\Facades\Schema;
use App\Repositories\ReligionRepository;
use Illuminate\Support\Facades\Validator;
use App\Repositories\Report\MarksheetRepository;
use App\Repositories\Frontend\FrontendRepository;
use App\Repositories\WebsiteSetup\PageRepository;
use App\Http\Requests\Frontend\SearchResultRequest;
use App\Http\Requests\Frontend\OnlineAdmissionStoreRequest;
use App\Models\WebsiteSetup\OnlineAdmission;
use App\Repositories\Academic\ShiftRepository;
use App\Repositories\StudentInfo\StudentRepository;
use App\Repositories\StudentInfo\OnlineAdmissionSettingRepository;
use App\Repositories\WebsiteSetup\AiHelperRepository;
use App\Services\GoogleDriveClient;

class FrontendController extends Controller
{
    private $repo;
    private $religionRepo;
    private $genderRepo;
    private $marksheetRepo;
    private $studentRepo;
    private $pageRepo;
    private $admission_setting_repo;
    private $shift_repo;
    private $aiHelperRepo;
    private $driveClient;

    function __construct(
        FrontendRepository $repo,
        ReligionRepository $religionRepo,
        GenderRepository   $genderRepo,
        MarksheetRepository    $marksheetRepo,
        StudentRepository      $studentRepo,
        PageRepository      $pageRepo,
        OnlineAdmissionSettingRepository      $admission_setting_repo,
        ShiftRepository      $shift_repo,
        AiHelperRepository      $aiHelperRepo,
        GoogleDriveClient      $driveClient,
    )
    {
        if (!Schema::hasTable('settings') && !Schema::hasTable('users'))
            abort(400);
        $this->repo         = $repo;
        $this->religionRepo = $religionRepo;
        $this->genderRepo   = $genderRepo;
        $this->marksheetRepo      = $marksheetRepo;
        $this->studentRepo        = $studentRepo;
        $this->pageRepo        = $pageRepo;
        $this->admission_setting_repo        = $admission_setting_repo;
        $this->shift_repo        = $shift_repo;
        $this->aiHelperRepo        = $aiHelperRepo;
        $this->driveClient        = $driveClient;
    }

    public function index()
    {
        $data['sliders']          = $this->repo->sliders();

        $data['counters']         = $this->repo->counters();
        $data['galleryCategory']  = $this->repo->galleryCategory();
        $data['gallery']          = $this->repo->gallery();
        $data['latestNews']       = $this->repo->latestNews();
        $data['comingEvents']     = $this->repo->comingEvents();
        $data['videos']           = \App\Models\WebsiteSetup\HomeVideo::active()
            ->orderBy('sort_order')->orderByDesc('id')->limit(12)->get();

        $data['programCategories'] = \App\Models\WebsiteSetup\ProgramCategory::query()
            ->where('status', 1)
            ->withCount(['focuses as focuses_count' => fn ($q) => $q->where('status', 1)])
            ->withCount(['programs as programs_count' => fn ($q) => $q->where('status', 1)])
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        return view('frontend.home', compact('data'));
    }

    // Result
    public function getClasses(Request $request){
        $data = $this->repo->getClasses($request); // session id
        return response()->json($data);
    }
    public function getSections(Request $request){
        $data = $this->repo->getSections($request); // class id
        return response()->json($data);
    }
    public function getExamType(Request $request)
    {
        $result = $this->repo->getExamType($request);
        return response()->json($result, 200);
    }
    public function result()
    {
        $data = $this->repo->result();
        $data['result'] = null;
        return view('frontend.result', compact('data'));
    }

    public function searchResult(SearchResultRequest $request){
        $data = $this->repo->searchResult($request);
        if(!$data)
        {
            $data = $this->repo->result();
            $data['result'] = "Result not found!";
            return view('frontend.result', compact('data'));
        }
        $data['request'] = $request;
        return view('frontend.search_result', compact('data'));
    }

    public function downloadPDF($id, $type, $class, $section)
    {
        $request = new Request([
            'student'   => $id,
            'exam_type' => $type,
            'class'     => $class,
            'section'   => $section,
        ]);

        $data['student']      = $this->studentRepo->show($request->student);
        $data['resultData']   = $this->marksheetRepo->search($request);

        $pdf = PDF::loadView('backend.report.marksheetPDF', compact('data'));
        return $pdf->download('marksheet'.'_'.date('d_m_Y').'_'.@$data['student']->first_name .'_'. @$data['student']->last_name .'.pdf');
    }

    public function about()
    {
        $data = $this->repo->abouts();

        return view('frontend.about', compact('data'));
    }

    public function ourApproach()
    {
        return view('frontend.our-approach');
    }

    /** Throwaway page for trying out the Home Videos feature before it
     *  goes on the real homepage — not linked from any menu. */
    public function testVideoPage()
    {
        $data['videos'] = \App\Models\WebsiteSetup\HomeVideo::active()->orderBy('sort_order')->orderByDesc('id')->get();
        return view('frontend.test-video-page', compact('data'));
    }

    public function watchAndLearn(Request $request)
    {
        $tabId = $request->get('tab');

        $data['tabs']      = \App\Models\WebsiteSetup\WatchLearnTab::active()->orderBy('sort_order')->get();
        $data['activeTab'] = $tabId;
        $data['landscape'] = \App\Models\WebsiteSetup\WatchLearnVideo::active()->landscape()
            ->with(['template.upload'])
            ->when($tabId, fn ($q) => $q->where('tab_id', $tabId))
            ->orderBy('sort_order')->orderByDesc('id')->get();
        $data['portrait']  = \App\Models\WebsiteSetup\WatchLearnVideo::active()->portrait()
            ->with(['template.upload'])
            ->when($tabId, fn ($q) => $q->where('tab_id', $tabId))
            ->orderBy('sort_order')->orderByDesc('id')->get();

        return view('frontend.watch-and-learn', compact('data'));
    }

    public function knowledgeHub()
    {
        $data['pages'] = \App\Models\WebsiteSetup\KnowledgeHubPage::active()
            ->withCount('activeTopics')->orderBy('sort_order')->get();
        return view('frontend.knowledge-hub', compact('data'));
    }

    public function knowledgeHubPage(string $slug)
    {
        $page = \App\Models\WebsiteSetup\KnowledgeHubPage::active()->where('slug', $slug)->first();
        if (!$page) {
            abort(404);
        }
        $data['page']   = $page;
        $data['topics'] = $page->activeTopics()->get();
        return view('frontend.knowledge-hub-page', compact('data'));
    }

    // Parents Corner: hosted by Professor Khan & Nova. Articles come from the
    // Knowledge Hub pages (matched by slug) and videos from the Watch & Learn
    // tabs (matched by title) sharing the same 3 names - same admin-managed
    // content, just surfaced together under one roof for parents.
    public function parentsCorner(Request $request)
    {
        $categories = [
            ['slug' => 'study-tips', 'label' => 'Study Tips'],
            ['slug' => 'parenting', 'label' => 'Parenting'],
            ['slug' => 'smart-learning-solutions', 'label' => 'Smart Learning Solutions'],
        ];

        $activeCategory = trim((string) $request->query('category', 'all')) ?: 'all';
        if ($activeCategory !== 'all' && !collect($categories)->firstWhere('slug', $activeCategory)) {
            $activeCategory = 'all';
        }

        $sections = [];
        foreach ($categories as $cat) {
            if ($activeCategory !== 'all' && $activeCategory !== $cat['slug']) {
                continue;
            }

            $page = \App\Models\WebsiteSetup\KnowledgeHubPage::active()->where('slug', $cat['slug'])->first();
            $tab  = \App\Models\WebsiteSetup\WatchLearnTab::active()->where('title', $cat['label'])->first();

            $sections[] = [
                'slug'   => $cat['slug'],
                'label'  => $cat['label'],
                'page'   => $page,
                'topics' => $page ? $page->activeTopics()->get() : collect(),
                'videos' => $tab
                    ? \App\Models\WebsiteSetup\WatchLearnVideo::active()->landscape()
                        ->with(['template.upload'])
                        ->where('tab_id', $tab->id)
                        ->orderBy('sort_order')->orderByDesc('id')->get()
                    : collect(),
            ];
        }

        $data = compact('categories', 'activeCategory', 'sections');
        return view('frontend.parents-corner', compact('data'));
    }

    // News / Blog (same table, split by the `type` column)
    public function news(Request $request)
    {
        $type = $request->query('type') === 'blog' ? 'blog' : 'news';

        $data['news']      = $this->repo->news($type);
        $data['type']      = $type;
        $data['pageTitle'] = $type === 'blog' ? ___('frontend.Blog') : ___('frontend.News');

        return view('frontend.news', compact('data'));
    }

    public function newsDetail($id)
    {
        $data['news'] = $this->repo->newsDetail($id);
        if (!$data['news']) {
            abort(404);
        }

        $data['type']      = ($data['news']->type ?? 'news') === 'blog' ? 'blog' : 'news';
        $data['pageTitle'] = $data['type'] === 'blog' ? ___('frontend.Blog') : ___('frontend.News');
        $data['allNews']   = $this->repo->news($data['type']);

        return view('frontend.news-detail', compact('data'));
    }

    // Event
    public function events()
    {
        $events = $this->repo->events();
        return view('frontend.events', compact('events'));
    }

    // ---------------------------------------------------------------
    // Programs / Courses catalogue (DB-driven, WebsiteSetup > Programs)
    // ---------------------------------------------------------------

    /** All programs, with the 4 categories as filter pills. */
    public function courses(Request $request)
    {
        // Legacy slug redirect ("Beyond Acedamics" -> "Beyond Academics", T8).
        if ($request->query('category') === 'beyond-acedamics') {
            return redirect()->route('frontend.courses', ['category' => 'beyond-academics'] + $request->query(), 301);
        }

        $categories = \App\Models\WebsiteSetup\ProgramCategory::where('status', 1)
            ->with('upload')
            ->withCount(['programs as active_programs_count' => fn ($q) => $q->where('status', 1)])
            ->orderBy('sort_order')->orderBy('name')->get();

        $activeCategory = trim((string) $request->query('category', 'all')) ?: 'all';
        $activeCategoryModel = null;

        $query = \App\Models\WebsiteSetup\Program::query()->active()
            ->with(['category', 'focus'])
            ->orderBy('sort_order')->orderBy('title');

        if ($activeCategory !== 'all') {
            $cat = $categories->firstWhere('slug', $activeCategory);
            if ($cat) {
                $query->where('program_category_id', $cat->id);
                $activeCategoryModel = $cat;
            } else {
                $activeCategory = 'all';
            }
        }

        $paginator = $query->paginate(9)->withQueryString();

        $data['hero'] = [
            'title'         => 'Programs built for curiosity and confidence',
            'subtitle'      => 'Homeschooling, tutoring, electives and clubs — every path is taught by the same faculty and tracked with the same weekly reporting.',
            'primary_cta'   => ['label' => 'Talk to admissions', 'route' => 'frontend.contact'],
            'secondary_cta' => ['label' => 'Start online admission', 'route' => 'frontend.online-admission'],
        ];
        // T17: a category with no published program would open an empty
        // tab, so it's left out of the pill list entirely (the category
        // landing page itself still works via a direct/bookmarked link —
        // it already has its own "no programs match" empty-state).
        $data['categories'] = array_merge(
            [['slug' => 'all', 'label' => 'All programs']],
            $categories->filter(fn ($c) => $c->active_programs_count > 0)
                ->map(fn ($c) => ['slug' => $c->slug, 'label' => $c->name])->all()
        );
        $data['courses']             = $paginator->getCollection();
        $data['active_category']     = $activeCategory;
        $data['active_category_model'] = $activeCategoryModel;
        $data['catalog_total']        = \App\Models\WebsiteSetup\Program::query()->active()->count();
        $data['faqs']                 = $this->programFaqs();
        $data['trust']                = $this->programTrust();

        return view('frontend.courses', compact('data', 'paginator'));
    }

    /** A single program. */
    public function courseDetail(string $slug)
    {
        $data['course'] = \App\Models\WebsiteSetup\Program::query()->active()
            ->with(['category', 'focus', 'units.modules'])
            ->where('slug', $slug)->first();

        if (!$data['course']) {
            abort(404);
        }

        $data['trust'] = $this->programTrust();

        // Public curriculum view: Approved lessons only, and only their
        // title/description (never Resources/Download/quiz links - those
        // stay enrolled-student-only). Grouped by Unit/Module the same way
        // the admin Course Details page groups them; see
        // _course-details-block.blade.php for that logic.
        $data['approvedLessons'] = $data['course']->programClasses()
            ->approved()->orderBy('sort_order')->get(['id', 'title', 'description', 'program_module_id']);

        return view('frontend.course-detail', compact('data'));
    }

    /** A category landing page (/programs/{slug}) with its focus areas as sub-filters. */
    public function programCategory(Request $request, string $category)
    {
        // Legacy slug redirect ("Beyond Acedamics" -> "Beyond Academics", T8).
        if ($category === 'beyond-acedamics') {
            return redirect()->route('frontend.program-category', ['category' => 'beyond-academics'] + $request->query(), 301);
        }

        $model = \App\Models\WebsiteSetup\ProgramCategory::where('status', 1)
            ->where('slug', $category)->first();

        if (!$model) {
            abort(404);
        }

        $focuses = $model->focuses()->where('status', 1)->get();

        $activeFocus = trim((string) $request->query('focus', '')) ?: null;
        $focusModel  = $activeFocus ? $focuses->firstWhere('slug', $activeFocus) : null;
        if ($activeFocus && !$focusModel) {
            $activeFocus = null;
        }

        $query = \App\Models\WebsiteSetup\Program::query()->active()->with('focus')
            ->where('program_category_id', $model->id)
            ->orderBy('sort_order')->orderBy('title');

        if ($focusModel) {
            $query->where('program_focus_id', $focusModel->id);
        }

        $paginator = $query->paginate(9)->withQueryString();

        $data['category']           = $model;
        $data['focuses']            = $focuses;
        $data['active_focus']       = $activeFocus;
        $data['active_focus_model'] = $focusModel;
        $data['programs']           = $paginator->getCollection();
        $data['total']        = \App\Models\WebsiteSetup\Program::query()->active()
                                    ->where('program_category_id', $model->id)->count();
        $data['trust']        = $this->programTrust();

        return view('frontend.program-category', compact('data', 'paginator'));
    }

    protected function programTrust(): array
    {
        return [
            'headline' => 'Why families choose Brainova programs',
            'body'     => 'Experienced mentors, transparent reporting, and a culture that treats technology as a tutor — not a replacement for relationships. Your child progresses with adults who notice both effort and mastery.',
        ];
    }

    protected function programFaqs(): array
    {
        return [
            ['q' => 'Which program should we start with?', 'a' => 'Share your child’s grade band and weekly availability — admissions will point you to a short diagnostic or straight enrolment when the placement is obvious.'],
            ['q' => 'Are programs online or on campus?', 'a' => 'All Brainova classes are live online for now.'],
            ['q' => 'Fees, scholarships and payment plans?', 'a' => 'Contact admissions or complete the online admission flow — counsellors share the current fee grid, sibling policies and any term-limited bursaries.'],
        ];
    }

    public function eventDetail($id)
    {
        $data['allEvent'] = $this->repo->events();
        $data['event']    = $this->repo->eventDetail($id);
        return view('frontend.event-detail', compact('data'));
    }


    public function page($slug)
    {
        $data['page']    = $this->pageRepo->findBySlug($slug);
        return view('frontend.page-detail', compact('data'));
    }


    // Event
    public function notices()
    {
        $data['notices'] = $this->repo->notices();
        return view('frontend.notices', compact('data'));
    }
    public function noticeDetail($id)
    {
        $data['allNotice'] = $this->repo->notices();
        $data['notice-board']    = $this->repo->noticeDetail($id);
        return view('frontend.notice-detail', compact('data'));
    }

    // Contact
    public function contact()
    {
        $data['contactInfo']    = $this->repo->contactInfo();
        $data['depContact']     = $this->repo->depContact();
        return view('frontend.contact', compact('data'));
    }

    // AI Helper — filename format: G<grade>_subject_T<term>_unit_module_lesson_<suffix>.pdf
    private function aiHelperFilename(array $fields, string $suffix): string
    {
        // Grade/Term now come from dropdowns as "Grade 4" / "Term 1" — pull just
        // the number so filenames stay clean ("g4", "t1") instead of "ggrade_4".
        preg_match('/\d+/', $fields['grade'], $gradeMatch);
        preg_match('/\d+/', $fields['term'], $termMatch);

        $parts = [
            'g' . ($gradeMatch[0] ?? \Illuminate\Support\Str::slug($fields['grade'], '_')),
            \Illuminate\Support\Str::slug($fields['subject'], '_'),
            't' . ($termMatch[0] ?? \Illuminate\Support\Str::slug($fields['term'], '_')),
            \Illuminate\Support\Str::slug($fields['unit'], '_'),
            \Illuminate\Support\Str::slug($fields['module'], '_'),
            \Illuminate\Support\Str::slug($fields['lesson_title'], '_'),
            $suffix,
        ];
        return implode('_', $parts) . '.pdf';
    }

    // AI Helper — Drive folder path: Root / Grade X / Subject / Term X / Unit / Module / Lesson Title
    private function aiHelperDriveFolderPath(array $fields): array
    {
        $grade = trim($fields['grade']);
        $term  = trim($fields['term']);

        return [
            setting('ai_helper_drive_root_folder') ?: 'Brainova Lessons',
            stripos($grade, 'grade') === 0 ? $grade : 'Grade ' . $grade,
            $fields['subject'],
            stripos($term, 'term') === 0 ? $term : 'Term ' . $term,
            $fields['unit'],
            $fields['module'],
            $fields['lesson_title'],
        ];
    }

    // AI Helper — private preview page, not linked anywhere on the site.
    public function aiHelperShow()
    {
        $data['title']       = setting('ai_helper_page_title') ?: 'AI Helper (Preview)';
        $data['button_text'] = setting('ai_helper_button_text') ?: 'Generate Lesson Plan';
        return view('frontend.ai-helper-test', compact('data'));
    }

    public function aiHelperGenerate(Request $request)
    {
        set_time_limit(120); // AI account fallback can take longer than the host's default 30s cap
        $fields = $request->validate([
            'grade'        => 'required|string|max:100',
            'subject'      => 'required|string|max:100',
            'term'         => 'required|string|max:100',
            'unit'         => 'required|string|max:150',
            'module'       => 'required|string|max:150',
            'lesson_title' => 'required|string|max:150',
        ]);

        $result = $this->aiHelperRepo->generateLessonPlan($fields);

        if (!$result['ok']) {
            return response($result['message'], 422);
        }

        $html = e($result['text']);
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);
        $html = nl2br($html);

        $data['fields']      = $fields;
        $data['content_html'] = $html;

        $pdf      = PDF::loadView('frontend.ai-helper-lesson-pdf', compact('data'));
        $filename = $this->aiHelperFilename($fields, 'text');
        return $pdf->download($filename);
    }

    public function aiHelperGenerateVisual(Request $request)
    {
        set_time_limit(120); // AI account fallback can take longer than the host's default 30s cap
        $fields = $request->validate([
            'grade'        => 'required|string|max:100',
            'subject'      => 'required|string|max:100',
            'term'         => 'required|string|max:100',
            'unit'         => 'required|string|max:150',
            'module'       => 'required|string|max:150',
            'lesson_title' => 'required|string|max:150',
        ]);

        $result = $this->aiHelperRepo->generateLessonPlanStructured($fields);

        if (!$result['ok']) {
            return response($result['message'], 422);
        }

        $data['fields'] = $fields;
        $data['plan']   = $result['data'];
        $data['logo']   = globalAsset(setting('dark_logo'), 'favicon.png');

        $pdf = PDF::loadView('frontend.ai-helper-lesson-visual-pdf', compact('data'));

        if (setting('ai_helper_delivery_mode') === 'drive') {
            $path  = $this->aiHelperDriveFolderPath($fields);
            $drive = $this->driveClient->uploadToPath($path, 'lesson-plan.pdf', $pdf->output());
            if (!$drive['ok']) {
                return response($drive['message'], 422);
            }
            return response('Saved to Google Drive: ' . implode(' / ', $path) . ' / lesson-plan.pdf');
        }

        $filename = $this->aiHelperFilename($fields, 'lessonplan');
        return $pdf->download($filename);
    }

    public function aiHelperGenerateSlides(Request $request)
    {
        set_time_limit(120); // AI account fallback can take longer than the host's default 30s cap
        $fields = $request->validate([
            'grade'        => 'required|string|max:100',
            'subject'      => 'required|string|max:100',
            'term'         => 'required|string|max:100',
            'unit'         => 'required|string|max:150',
            'module'       => 'required|string|max:150',
            'lesson_title' => 'required|string|max:150',
        ]);

        $result = $this->aiHelperRepo->generateLessonPlanStructured($fields);

        if (!$result['ok']) {
            return response($result['message'], 422);
        }

        $data['fields'] = $fields;
        $data['plan']   = $result['data'];
        $data['logo']   = globalAsset(setting('dark_logo'), 'favicon.png');

        $pdf = PDF::loadView('frontend.ai-helper-lesson-slides-pdf', compact('data'))->setPaper('a4', 'landscape');

        if (setting('ai_helper_delivery_mode') === 'drive') {
            $path  = $this->aiHelperDriveFolderPath($fields);
            $drive = $this->driveClient->uploadToPath($path, 'slides.pdf', $pdf->output());
            if (!$drive['ok']) {
                return response($drive['message'], 422);
            }
            return response('Saved to Google Drive: ' . implode(' / ', $path) . ' / slides.pdf');
        }

        $filename = $this->aiHelperFilename($fields, 'slide');
        return $pdf->download($filename);
    }

    // Testimonials & Reviews — one method, two routes
    public function testimonialsPage(Request $request)
    {
        $type = $request->routeIs('frontend.reviews') ? 'review' : 'testimonial';

        $data['type']  = $type;
        $data['title'] = $type === 'review' ? 'Reviews' : 'Testimonials';
        $data['lead']  = $type === 'review'
            ? 'Ratings and feedback shared by our community.'
            : 'Stories from parents and students across our programs.';
        $data['other'] = $type === 'review'
            ? ['label' => 'Read testimonials', 'url' => route('frontend.testimonials')]
            : ['label' => 'See reviews', 'url' => route('frontend.reviews')];

        $data['items'] = \App\Models\WebsiteSetup\Testimonial::query()->active()
            ->where('type', $type)
            ->orderBy('sort_order')->orderBy('id', 'desc')
            ->get();

        return view('frontend.testimonials', compact('data'));
    }

    // Book a free trial
    public function bookFreeTrial()
    {
        if (setting('free_trial_page_mode') === 'off') {
            return view('frontend.trial-off');
        }

        if (setting('free_trial_page_mode') === 'demo') {
            return view('frontend.demo-class');
        }

        $slots = \App\Models\WebsiteSetup\TrialSlot::query()->active()
            ->whereDate('slot_date', '>=', now()->toDateString())
            ->orderBy('slot_date')->orderBy('start_time')
            ->get()
            ->filter(fn ($s) => $s->remaining > 0);

        $data['slotsByDate'] = $slots->groupBy(fn ($s) => $s->slot_date->format('Y-m-d'))
            ->map(fn ($group) => $group->map(fn ($s) => [
                'id'        => $s->id,
                'label'     => $s->time_label,
                'remaining' => $s->remaining,
            ])->values())
            ->toArray();

        $data['availableDates'] = array_keys($data['slotsByDate']);

        return view('frontend.book-a-free-trial', compact('data'));
    }

    public function storeFreeTrial(Request $request)
    {
        // H10: honeypot — a real visitor never sees or fills this field, only a bot would.
        // Pretend success so the bot doesn't learn to try elsewhere, but never save it.
        if (trim((string) $request->input('website')) !== '') {
            return redirect()->route('frontend.book-free-trial')
                ->with('message', 'Thanks! Your request has been received — our team will contact you shortly.');
        }

        if (setting('free_trial_page_mode') === 'off') {
            return redirect()->route('frontend.book-free-trial');
        }

        if (setting('free_trial_page_mode') === 'demo') {
            $request->validate([
                'student_name'    => 'required|string|max:120',
                'father_name'     => 'required|string|max:120',
                'whatsapp_number' => 'required|string|max:40',
                'email'           => 'required|email|max:150',
                'student_age'     => 'required|string|max:40',
                'city'            => 'required|string|max:100',
                'country'         => 'required|string|max:100',
                'consent'         => 'required|accepted',
            ]);

            $this->repo->demoClass($request);

            return redirect()->route('frontend.book-free-trial')
                ->with('message', 'Thanks! Your demo class request has been received — our team will contact you shortly.');
        }

        $request->validate([
            'name'          => 'required|string|max:120',
            'email'         => 'required|email|max:150',
            'phone'         => 'required|string|max:40',
            'child_age'     => 'nullable|string|max:80',
            'program'       => ['required', 'string', 'max:150', \Illuminate\Validation\Rule::in(array_merge(online_admission_programs(), ['Not sure yet']))],
            'trial_slot_id' => 'nullable|integer|exists:trial_slots,id',
            'message'       => 'nullable|string|max:2000',
            'consent'       => 'required|accepted',
        ]);

        $result = $this->repo->freeTrial($request);

        if ($result === 'slot_full') {
            return back()->withInput()->with('error', 'Sorry — that time slot just filled up. Please pick another.');
        }

        return redirect()->route('frontend.book-free-trial')
            ->with('message', 'Thanks! Your free-trial request has been received — our team will contact you shortly.');
    }

    // onlineAdmission
    public function onlineAdmission()
    {
        return view('frontend.online-admission');
    }


        // onlineAdmission
        public function onlineAdmissionFees($student_phone, $admission_id)
        {
            $data['admission'] = $this->repo->onlineAdmissionDetail($admission_id);
            $data['setting']  = $this->admission_setting_repo->getIsShowByType('online_admission');
            $data['fees'] = $this->repo->onlineAdmissionFees($data['admission']->session_id, $data['admission']->classes_id , $data['admission']->section_id);
            $data['payment_instruction'] = $this->admission_setting_repo->getOneByFied('admission_payment_info');
            if($data['admission']->payment_status == 2 && $data['fees']){
                return view('frontend.online-admission-fees', compact('data'));
            }

            return view('frontend.online-admission-fees', compact('data'));
        }

    public function storeOnlineAdmission(OnlineAdmissionStoreRequest $request) {
        // H10: honeypot — a real visitor never sees or fills this field, only a bot would.
        // Pretend success so the bot doesn't learn to try elsewhere, but never save it.
        if (trim((string) $request->input('website')) !== '') {
            return redirect()->route('frontend.online-admission')->with('message', 'Your application has been submitted successfully! We will contact you shortly.');
        }

        $admission = $this->repo->onlineAdmission($request);

        if (!$admission instanceof OnlineAdmission) {
            return redirect()->back()->with('error', 'Something went wrong. Please try again.');
        }

        return redirect()->route('frontend.online-admission')->with('message', 'Your application has been submitted successfully! We will contact you shortly.');
    }


    public function storeOnlineAdmissionFees(Request $request) {
        $validator = Validator::make($request->all(), [
            'payment_image' => 'required|mimes:jpeg,png,jpg,gif'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $admission = $this->repo->storeOnlineAdmissionFees($request);

        if($admission){
            return redirect()->route('frontend.online-admission')->with('message' , 'Admission Inform submitted successfully , Please complete payment for successfully admission');
        }
    }

    public function storeContact(Request $request)
    {
        return $this->repo->contact($request);
    }

    public function storeSubscribe(Request $request)
    {
        return $this->repo->subscribe($request);
    }

    public function storeWaitlist(Request $request)
    {
        // H10: honeypot — a real visitor never sees or fills this field, only a bot would.
        // Pretend success so the bot doesn't learn to try elsewhere, but never save it.
        if (trim((string) $request->input('website')) !== '') {
            return redirect()->back()
                ->with('waitlist_success', "You're on the list — we'll reach out on WhatsApp as soon as this opens.");
        }

        $request->validate([
            'parent_name'          => 'required|string|max:120',
            'whatsapp_number'      => 'required|string|max:40',
            'child_grade'          => 'nullable|string|max:80',
            'program_category_id'  => 'nullable|integer|exists:program_categories,id',
            'consent'              => 'required|accepted',
        ]);

        return $this->repo->waitlist($request);
    }
}