<aside class="sidebar" id="sidebar">

    <x-sidebar-header />

    <div class="sidebar-menu srollbar">
        <div class="sidebar-menu-section">


            <!-- parent menu list start  -->
            <ul class="sidebar-dropdown-menu">
                <li class="sidebar-menu-item {{ set_menu(['student-panel-dashboard*']) }}">
                    <a href="{{ route('student-panel-dashboard.index') }}" class="parent-item-content">
                        {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="Dashboard" /> --}}
                        <i class="las la-desktop"></i>
                        <span class="on-half-expanded">{{ ___('common.dashboard') }}</span>
                    </a>
                </li>

                {{-- Learning Hub - the same renamed/merged entry point the
                     admin/teacher sidebar now has, scoped to just an
                     Overview tab for a student (no Grading/Homeworks/Exam -
                     those are teacher tools). Shown to every student, not
                     gated to enrollment, same as the category Overview
                     pages below (their own Featured Courses is a catalog
                     to browse, not limited to what's already enrolled). --}}
                <li class="sidebar-menu-item {{ set_menu(['student-panel-course/learning-hub*']) }}">
                    <a class="parent-item-content has-arrow">
                        <i class="las la-graduation-cap"></i>
                        <span class="on-half-expanded">Learning Hub</span>
                    </a>
                    <ul class="child-menu-list">
                        <li class="sidebar-menu-item {{ set_menu(['student-panel-course/learning-hub/overview']) }}">
                            <a href="{{ route('student-panel-course.learning-hub-overview') }}">Overview</a>
                        </li>
                    </ul>
                </li>

                {{-- The same 4 Course Catalogue categories the admin/teacher
                     sidebar shows (Homeschooling, Academics Boost, Beyond
                     Academics, Beyond Screens), each its own expandable
                     Overview/Course Details/Progress & Report section -
                     only shown for a category this student is actually
                     enrolled in a Program for. --}}
                @php($spEnrolledCategories = auth()->user()->student ? auth()->user()->student->programs()->active()->with('category')->get()->pluck('category.name')->filter()->unique() : collect())
                {{-- Same icon per category as the admin/teacher sidebar. --}}
                @php($spCategoryIcons = ['homeschooling' => 'la-home', 'academics-boost' => 'la-school', 'beyond-academics' => 'la-rocket', 'beyond-screens' => 'la-paint-brush'])
                @foreach (\App\Repositories\StudentPanel\CourseCategoryRepository::CATEGORIES as $spSlug => $spCategoryName)
                    @if ($spEnrolledCategories->contains($spCategoryName))
                        <li class="sidebar-menu-item {{ set_menu(["student-panel-course/{$spSlug}*"]) }}">
                            <a class="parent-item-content has-arrow">
                                <i class="las {{ $spCategoryIcons[$spSlug] ?? 'la-book-open' }}"></i>
                                <span class="on-half-expanded">{{ $spCategoryName }}</span>
                            </a>
                            <ul class="child-menu-list">
                                <li class="sidebar-menu-item {{ set_menu(["student-panel-course/{$spSlug}/overview"]) }}">
                                    <a href="{{ route('student-panel-course.overview', $spSlug) }}">Overview</a>
                                </li>
                                <li class="sidebar-menu-item {{ set_menu(["student-panel-course/{$spSlug}/course-details"]) }}">
                                    <a href="{{ route('student-panel-course.course-details', $spSlug) }}">Course Details</a>
                                </li>
                                <li class="sidebar-menu-item {{ set_menu(["student-panel-course/{$spSlug}/progress-report"]) }}">
                                    <a href="{{ route('student-panel-course.progress-report', $spSlug) }}">Progress &amp; Report</a>
                                </li>
                            </ul>
                        </li>
                    @endif
                @endforeach

                <li class="sidebar-menu-item {{ set_menu(['student-panel-ai-help*']) }}">
                    <a href="{{ route('student-panel-ai-help.index') }}" class="parent-item-content">
                        <i class="las la-robot"></i>
                        <span class="on-half-expanded">{{ ___('settings.ai_help_student') }}</span>
                    </a>
                </li>
                @if (auth()->user()->student && App\Models\LearningEngine\FeatureAccess::isVisibleFor('avatar', auth()->user()->student->id))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-avatar*']) }}">
                        <a href="{{ route('student-panel-avatar.index') }}" class="parent-item-content">
                            <i class="las la-user-astronaut"></i>
                            <span class="on-half-expanded">My Avatar</span>
                        </a>
                    </li>
                @endif
                @if (auth()->user()->student && App\Models\LearningEngine\AvatarItem::islandVisibleFor(auth()->user()->student->id))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-island*']) }}">
                        <a href="{{ route('student-panel-island.index') }}" class="parent-item-content">
                            <i class="las la-umbrella-beach"></i>
                            <span class="on-half-expanded">{{ ___('settings.my_learning_island') }}</span>
                        </a>
                    </li>
                @endif
                <li class="sidebar-menu-item {{ set_menu(['student-panel-dashboard/guide']) }}">
                    <a href="{{ route('student-panel-dashboard.guide') }}" class="parent-item-content">
                        <i class="las la-question-circle"></i>
                        <span class="on-half-expanded">{{ ___('settings.help_guide') }}</span>
                    </a>
                </li>
                @if (hasFeature('academic') && authHasPermission('student_panel_subject_list_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-subject-list*']) }}">
                        <a href="{{ route('student-panel-subject-list.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="subject-list" /> --}}
                            <i class="las la-book-reader"></i>
                            <span class="on-half-expanded">{{ ___('settings.subject_list') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('routine') && authHasPermission('student_panel_class_routine_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-class-routine*']) }}">
                        <a href="{{ route('student-panel-class-routine.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="class-routine" /> --}}
                            <i class="las la-calendar"></i>
                            <span class="on-half-expanded">{{ ___('settings.class_routine') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('fees') && authHasPermission('student_panel_fees_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-fees*']) }}">
                        <a href="{{ route('student-panel-fees.index') }}" class="parent-item-content">
                            <i class="las la-wallet"></i>
                            <span class="on-half-expanded">{{ ___('settings.fees') }}</span>
                        </a>
                    </li>
                @endif

                @if (hasFeature('fees') && hasModule('BehaviourRecord') && authHasPermission('student_panel_behaviour_record_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student.behaviourrecord.index', 'student.behaviourrecord.*']) }}">
                        <a href="{{ route('student.behaviourrecord.index') }}" class="parent-item-content">
                            <i class="las la-book"></i>
                            <span class="on-half-expanded">{{ ___('student.Behaviour Record') }}</span>
                        </a>
                    </li>
                @endif

                @if (hasModule('VehicleTracker') && authHasPermission('student_panel_transport_view'))
                <li class="sidebar-menu-item {{ set_menu(['student-panel-transport/*']) }}">
                    <a class="parent-item-content has-arrow">
                        <i class="las la-bus"></i>
                        <span class="on-half-expanded">{{ ___('student.Transport') }}
                            @if(env('APP_DEMO'))
                                <span class="badge badge-danger text-white">{{ ___('addon.Pro') }}</span>
                            @endif
                            </span>
                    </a>
                    <ul class="child-menu-list">
                        <li class="sidebar-menu-item {{ set_menu(['student-panel-transport.schdule']) }}">
                            <a href="{{ route('student-panel-transport.schdule') }}">{{ ___('settings.Schdule') }}</a>
                        </li>
                        <li class="sidebar-menu-item {{ set_menu(['student-panel-transport/report*']) }}">
                            <a
                                href="{{ route('student-panel-transport.report') }}">{{ ___('settings.Report') }}</a>
                        </li>
                        <li class="sidebar-menu-item {{ set_menu(['student-panel-transport.livetrack']) }}">
                            <a href="{{ route('student-panel-transport.livetrack') }}">{{ ___('settings.Live Track') }}</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if (hasFeature('routine') && authHasPermission('student_panel_exam_routine_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-exam-routine*']) }}">
                        <a href="{{ route('student-panel-exam-routine.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="exam-routine" /> --}}
                            <i class="las la-calendar-plus"></i>
                            <span class="on-half-expanded">{{ ___('settings.exam_routine') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('online_examination') && authHasPermission('student_panel_online_examination_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-online-examination*']) }}">
                        <a href="{{ route('student-panel-online-examination.index') }}" class="parent-item-content">
                            <i class="las la-book-reader"></i>
                            <span class="on-half-expanded">{{ ___('online-examination.online_examination') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('online_examination') && authHasPermission('student_panel_homeworks_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-homework*']) }}">
                        <a href="{{ route('student-panel-homeworks.index') }}" class="parent-item-content">
                            <i class="las la-house-damage"></i>
                            <span class="on-half-expanded">{{ ___('online-examination.homeworks') }}</span>
                        </a>
                    </li>
                @endif
                @php($ccSubjects = classContentStudentSubjects())
                @if (authHasPermission('student_panel_class_content_view') && $ccSubjects && $ccSubjects->isNotEmpty())
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-class-content*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-book-reader"></i>
                            <span class="on-half-expanded">Class Content</span>
                        </a>
                        <ul class="child-menu-list">
                            @foreach ($ccSubjects as $ccSubject)
                                <li class="sidebar-menu-item {{ set_menu(['student-panel-class-content*']) }}">
                                    <a href="{{ route('student-panel-class-content.index', ['classes_id' => $ccSubject['classes_id'], 'section_id' => $ccSubject['section_id'], 'subject_id' => $ccSubject['subject_id']]) }}">{{ $ccSubject['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @elseif (authHasPermission('student_panel_class_content_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-class-content*']) }}">
                        <a href="{{ route('student-panel-class-content.index') }}" class="parent-item-content">
                            <i class="las la-book-reader"></i>
                            <span class="on-half-expanded">Class Content</span>
                        </a>
                    </li>
                @endif

                @if (hasModule('StudyMaterial') && authHasPermission('student_panel_study_material_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student.study-material*']) }}">
                        <a href="{{ route('student.study-material.index') }}" class="parent-item-content">
                            <i class="las la-file-video"></i>
                            <span class="on-half-expanded">{{ ___('study-material.Study Material') }}</span>
                        </a>
                    </li>
                @endif

                @if (authHasPermission('student_panel_leave_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student.study-material*']) }}">
                        <a href="{{ route('student.leave.index') }}" class="parent-item-content">
                            <i class="las la-power-off"></i>
                            <span class="on-half-expanded">{{ ___('study-material.Leave') }}</span>
                        </a>
                    </li>
                @endif

                @if (hasFeature('online_examination') && authHasPermission('student_panel_gmeet_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-gmeet*']) }}">
                        <a href="{{ route('student-panel-gmeet.index') }}" class="parent-item-content">
                            <i class="las la-video"></i>
                            <span class="on-half-expanded">{{ ___('online-examination.gmeet') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('report') && authHasPermission('student_panel_marksheet_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-marksheet*']) }}">
                        <a href="{{ route('student-panel-marksheet.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="marksheet" /> --}}
                            <i class="las la-graduation-cap"></i>
                            <span class="on-half-expanded">{{ ___('settings.marksheet') }}</span>
                        </a>
                    </li>
                @endif
                @if (env('ASSESSMENT_SYSTEM_AUTH_SECRET') && auth()->user()->student && \App\Models\LearningEngine\FeatureAccess::isVisibleFor('assessment', auth()->user()->student->id) && authHasPermission('student_panel_assessment_system_view'))
                    <li class="sidebar-menu-item">
                        <a href="{{ route('assessment-system.launch') }}" target="_blank" rel="noopener" class="parent-item-content">
                            <i class="las la-clipboard-check"></i>
                            <span class="on-half-expanded">Assessment System</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('attendance') && authHasPermission('student_panel_attendance_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-attendance*']) }}">
                        <a href="{{ route('student-panel-attendance.index') }}" class="parent-item-content">
                            <i class="las la-users"></i>
                            <span class="on-half-expanded">{{ ___('settings.Attendance') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('attendance') && authHasPermission('student_panel_notices_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-notice*']) }}">
                        <a href="{{ route('student-panel-notices.index') }}" class="parent-item-content">
                            <i class="las la-graduation-cap"></i>
                            <span class="on-half-expanded">{{ ___('settings.notices') }}</span>
                        </a>
                    </li>
                @endif
                <!-- Library start -->
                @if (hasFeature('online_examination') && authHasPermission('student_panel_library_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student-panel-book.index']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-swatchbook"></i>
                            <span class="on-half-expanded">{{ ___('settings.Library') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['student-panel-book.index']) }}">
                                <a href="{{ route('student-panel-book.index') }}">{{ ___('settings.Book') }}</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['student-panel-issue-books.index']) }}">
                                <a
                                    href="{{ route('student-panel-issue-books.index') }}">{{ ___('settings.issue_book') }}</a>
                            </li>
                        </ul>
                    </li>
                @endif
                <!-- Library end -->

                <!-- Live Chat -->
                @if (hasModule('LiveChat') && authHasPermission('student_panel_live_chat_view'))
                    @include('livechat::menu')
                @endif
                <!-- Live Chat end-->

                @if (hasModule('Forums') && authHasPermission('student_panel_forums_view'))
                    @include('forums::menus.students_forum_menu')
                @endif

            </ul>
        </div>
    </div>
</aside>
