<aside class="sidebar" id="sidebar">

    <x-sidebar-header />

    <div class="sidebar-menu srollbar">
        <div class="sidebar-menu-section">


            <!-- parent menu list start  -->
            <ul class="sidebar-dropdown-menu">
                <li class="sidebar-menu-item {{ set_menu(['parent-panel-dashboard*']) }}">
                    <a href="{{ route('parent-panel-dashboard.index') }}" class="parent-item-content">
                        {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="Dashboard" /> --}}
                        <i class="las la-desktop"></i>
                        <span class="on-half-expanded">{{ ___('common.dashboard') }}</span>
                    </a>
                </li>
                @if (hasFeature('academic') && authHasPermission('parent_subject_list_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-subject-list*']) }}">
                        <a href="{{ route('parent-panel-subject-list.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="subject-list" /> --}}
                            <i class="las la-book"></i>
                            <span class="on-half-expanded">{{ ___('settings.subject_list') }}</span>
                        </a>
                    </li>
                @endif
                {{-- Learning Hub - same grouping as the student/teacher sidebar:
                     Overview browses every active course across all 4
                     categories (not gated to a selected child - a catalog).
                     Course Details and Progress & Report (renamed from
                     Weekly Report) stay scoped to whichever child is picked
                     on those pages, same as before. --}}
                @if (hasFeature('academic'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-course/learning-hub*', 'parent-panel-course', 'parent-panel-course/*/course-details', 'parent-panel-course/weekly-report']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-graduation-cap"></i>
                            <span class="on-half-expanded">Learning Hub</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['parent-panel-course/learning-hub/overview']) }}">
                                <a href="{{ route('parent-panel-course.learning-hub-overview') }}">Overview</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['parent-panel-course', 'parent-panel-course/*/course-details']) }}">
                                <a href="{{ route('parent-panel-course.index') }}">Course Details</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['parent-panel-course/weekly-report']) }}">
                                <a href="{{ route('parent-panel-course.weekly-report') }}">Progress &amp; Report</a>
                            </li>
                        </ul>
                    </li>
                @endif
                @if (hasFeature('routine') && authHasPermission('parent_class_routine_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-class-routine*']) }}">
                        <a href="{{ route('parent-panel-class-routine.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="class-routine" /> --}}
                            <i class="las la-clock"></i>
                            <span class="on-half-expanded">{{ ___('settings.class_routine') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('fees') && authHasPermission('parent_fees_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-fees*']) }}">
                        <a href="{{ route('parent-panel-fees.index') }}" class="parent-item-content">
                            <i class="las la-wallet"></i>
                            <span class="on-half-expanded">{{ ___('settings.fees') }}</span>
                        </a>
                    </li>
                @endif

                @if (hasModule('BehaviourRecord') && authHasPermission('parent_behaviour_record_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel.behaviourrecord.index', 'parent-panel.behaviourrecord.*']) }}">
                        <a href="{{ route('parent-panel.behaviourrecord.index') }}" class="parent-item-content">
                            <i class="las la-book"></i>
                            <span class="on-half-expanded">{{ ___('student.Behaviour Record') }}</span>
                        </a>
                    </li>
                @endif

                @if (hasModule('VehicleTracker') && authHasPermission('parent_transport_view'))
                <li class="sidebar-menu-item {{ set_menu(['parent-panel-transport/*']) }}">
                    <a class="parent-item-content has-arrow">
                        <i class="las la-bus"></i>
                        <span class="on-half-expanded">{{ ___('student.Transport') }} @if(env('APP_DEMO')) <span class="badge badge-danger">Pro</span>@endif</span>
                    </a>
                    <ul class="child-menu-list">
                        <li class="sidebar-menu-item {{ set_menu(['parent-panel-transport.schdule']) }}">
                            <a href="{{ route('parent-panel-transport.schdule') }}">{{ ___('settings.Schdule') }}</a>
                        </li>
                        <li class="sidebar-menu-item {{ set_menu(['parent-panel-transport/report*']) }}">
                            <a
                                href="{{ route('parent-panel-transport.report') }}">{{ ___('settings.Report') }}</a>
                        </li>
                        <li class="sidebar-menu-item {{ set_menu(['parent-panel-transport.livetrack']) }}">
                            <a href="{{ route('parent-panel-transport.livetrack') }}">{{ ___('settings.Live Track') }}</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if (hasFeature('routine') && authHasPermission('parent_exam_routine_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-exam-routine*']) }}">
                        <a href="{{ route('parent-panel-exam-routine.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="exam-routine" /> --}}
                            <i class="las la-book-reader"></i>
                            <span class="on-half-expanded">{{ ___('settings.exam_routine') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('report') && authHasPermission('parent_marksheet_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-marksheet*']) }}">
                        <a href="{{ route('parent-panel-marksheet.index') }}" class="parent-item-content">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="marksheet" /> --}}
                            <i class="las la-graduation-cap"></i>
                            <span class="on-half-expanded">{{ ___('settings.marksheet') }}</span>
                        </a>
                    </li>
                @endif
                @if (env('ASSESSMENT_SYSTEM_AUTH_SECRET') && authHasPermission('parent_assessment_system_view'))
                    <li class="sidebar-menu-item">
                        <a href="{{ route('assessment-system.launch') }}" target="_blank" rel="noopener" class="parent-item-content">
                            <i class="las la-clipboard-check"></i>
                            <span class="on-half-expanded">Assessment System</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('attendance') && authHasPermission('parent_attendance_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-attendance*']) }}">
                        <a href="{{ route('parent-panel-attendance.index') }}" class="parent-item-content">
                            <i class="las la-calendar-check"></i>
                            <span class="on-half-expanded">{{ ___('settings.Attendance') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasFeature('communication') && authHasPermission('parent_notices_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent-panel-notice*']) }}">
                        <a href="{{ route('parent-panel-notices.index') }}" class="parent-item-content">
                            <i class="las la-bell"></i>
                            <span class="on-half-expanded">{{ ___('settings.notices') }}</span>
                        </a>
                    </li>
                @endif
                <!-- Library start -->
                @if (hasFeature('library') && authHasPermission('parent_library_view'))
                    <li
                        class="sidebar-menu-item {{ set_menu(['parent-panel-book.index', 'parent-panel-issue-books.index']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-swatchbook"></i>
                            <span class="on-half-expanded">{{ ___('settings.Library') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['parent-panel-book.index']) }}">
                                <a href="{{ route('parent-panel-book.index') }}">{{ ___('settings.Book') }}</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['parent-panel-issue-books.index']) }}">
                                <a
                                    href="{{ route('parent-panel-issue-books.index') }}">{{ ___('settings.issue_book') }}</a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if (authHasPermission('parent_leave_view'))
                    <li class="sidebar-menu-item {{ set_menu(['student.study-material*']) }}">
                        <a href="{{ route('parent.leave.index') }}" class="parent-item-content">
                            <i class="las la-power-off"></i>
                            <span class="on-half-expanded">{{ ___('study-material.Leave') }}</span>
                        </a>
                    </li>
                @endif

                <!-- Library end -->
                {{-- Homeworks and Class Content (the old Class/Section/
                     Subject-keyed LMS layer) were hidden from this menu once
                     /db/inspect-legacy-content-usage confirmed 0 modules/
                     lessons school-wide and the lone Homework row wasn't
                     linked to anything - see [[class-content-release-toggle]]
                     memory. Routes/controllers/views/tables untouched, only
                     unreachable from here. --}}

                @if (hasModule('StudyMaterial') && authHasPermission('parent_study_material_view'))
                    <li class="sidebar-menu-item {{ set_menu(['parent.study-material*']) }}">
                        <a href="{{ route('parent.study-material.index') }}" class="parent-item-content">
                            <i class="las la-book-reader"></i>
                            <span class="on-half-expanded">{{ ___('study-material.Study Material') }}</span>
                        </a>
                    </li>
                @endif

                @if (hasModule('LiveChat') && authHasPermission('parent_live_chat_view'))
                    <li class="sidebar-menu-item {{ set_menu(['guardian/live-chat*']) }}">
                        <a href="{{ route('guardian.live_chat') }}" class="parent-item-content">
                            <i class="lab la-facebook-messenger"></i>
                            <span class="on-half-expanded">{{ ___('settings.Live Chat') }}</span>
                        </a>
                    </li>
                @endif
                @if (hasModule('Forums') && authHasPermission('parent_forums_view'))
                    @include('forums::menus.parents_forum_menu')
                @endif



            </ul>
        </div>
    </div>
</aside>
