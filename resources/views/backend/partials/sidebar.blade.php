<aside class="sidebar" id="sidebar">

    <x-sidebar-header/>

    <div class="sidebar-menu srollbar">
        <div class="sidebar-menu-section">
            <!-- parent menu list start  -->
            <ul class="sidebar-dropdown-menu">
                <li class="sidebar-menu-item">
                    <a href="{{ route('dashboard') }}" class="parent-item-content">
                        {{-- <img src="{{ asset('backend') }}/assets/images/icons/notification-status.svg" alt="Dashboard" /> --}}
                        <i class="las la-tachometer-alt"></i>
                        <span class="on-half-expanded">{{ ___('dashboard.Dashboard') }} </span>
                    </a>
                </li>

                {{-- The five Course Catalogue categories, each its own
                     top-level section - same order as Our Programs:
                     Homeschooling, Academics Boost (was "Core Academics" -
                     route/controller keep the old internal name, only the
                     category name changed), Beyond Academics, Beyond
                     Screens. Social Clubs doesn't have one yet. Homeschooling
                     and Beyond Screens stay admin-only for now. Academics
                     Boost and Beyond Academics also open for a teacher who's
                     actually assigned (Program::teachers()) to a program in
                     that specific category - isTeachingStaff() alone (just
                     "is a teacher at all") used to gate Beyond Academics,
                     which wrongly opened it for every teacher regardless of
                     what they're actually assigned to. --}}
                @if (auth()->user()?->role_id == 1)
                    <li class="sidebar-menu-item {{ set_menu(['homeschooling*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-home"></i>
                            <span class="on-half-expanded">Homeschooling</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['homeschooling/overview']) }}">
                                <a href="{{ route('homeschooling.overview') }}">Overview</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['homeschooling/course-details']) }}">
                                <a href="{{ route('homeschooling.course-details') }}">Course Details</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['homeschooling/progress-report']) }}">
                                <a href="{{ route('homeschooling.progress-report') }}">Progress &amp; Report</a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if (auth()->user()?->role_id == 1 || teachesInCategory('Academics Boost') || hasPermission('class_content_coordinator_review') || hasPermission('class_content_approve'))
                    <li class="sidebar-menu-item {{ set_menu(['core-academics*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-school"></i>
                            <span class="on-half-expanded">Academics Boost</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['core-academics/overview']) }}">
                                <a href="{{ route('core-academics.overview') }}">Overview</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['core-academics/course-details']) }}">
                                <a href="{{ route('core-academics.course-details') }}">Course Details</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['core-academics/progress-report']) }}">
                                <a href="{{ route('core-academics.progress-report') }}">Progress &amp; Report</a>
                            </li>
                        </ul>
                    </li>
                @endif

                {{-- The Program Category row itself is actually named
                     "Beyond Acedamics" (typo, kept as-is everywhere else in
                     the app - see BeyondAcademics\OverviewController::category(),
                     MigrationRunnerController::linkRoboticsProgramDemo()) -
                     teachesInCategory() has to be given that exact stored
                     name or it never matches any Program, no matter how
                     correctly a teacher is assigned to one. This is why an
                     assigned teacher's tab never showed up. --}}
                @if (auth()->user()?->role_id == 1 || teachesInCategory('Beyond Acedamics') || hasPermission('class_content_coordinator_review') || hasPermission('class_content_approve'))
                    <li class="sidebar-menu-item {{ set_menu(['beyond-academics*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-rocket"></i>
                            <span class="on-half-expanded">Beyond Academics</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['beyond-academics/overview']) }}">
                                <a href="{{ route('beyond-academics.overview') }}">Overview</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['beyond-academics/course-details']) }}">
                                <a href="{{ route('beyond-academics.course-details') }}">Course Details</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['beyond-academics/progress-report']) }}">
                                <a href="{{ route('beyond-academics.progress-report') }}">Progress &amp; Report</a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if (auth()->user()?->role_id == 1)
                    <li class="sidebar-menu-item {{ set_menu(['beyond-screens*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-paint-brush"></i>
                            <span class="on-half-expanded">Beyond Screens</span>
                        </a>
                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['beyond-screens/overview']) }}">
                                <a href="{{ route('beyond-screens.overview') }}">Overview</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['beyond-screens/course-details']) }}">
                                <a href="{{ route('beyond-screens.course-details') }}">Course Details</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['beyond-screens/progress-report']) }}">
                                <a href="{{ route('beyond-screens.progress-report') }}">Progress &amp; Report</a>
                            </li>
                        </ul>
                    </li>
                @endif

                @if (hasModule('MultiBranch'))
                    @include('multibranch::layouts.menu')
                @endif

                @if (hasModule('BehaviourRecord'))
                    @include('behaviourrecord::layouts.admin_sidebar_menu')
                @endif

                {{-- Online Admission moved into Admin Zone - see below. --}}


                <!-- Subscription of schools start -->
                @if (env('APP_SAAS') && hasPermission('subscription_read'))
                    <li class="sidebar-menu-item {{ set_menu(['subscription*']) }}">
                        <a href="{{ route('subscription') }}" class="parent-item-content">
                            <i class="las la-user"></i>
                            <span class="on-half-expanded">{{ ___('settings.Subscriptions') }}</span>
                        </a>
                    </li>
                @endif
                <!-- Subscription of schools end-->


                {{-- Student info --}}
                @if (
                    (hasPermission('student_read') ||
                        hasPermission('student_category_read') ||
                        hasPermission('promote_students_read') ||
                        hasPermission('disabled_students_read') ||
                        hasPermission('admission_read') ||
                        hasPermission('parent_read')) &&
                        hasFeature('student_info'))
                    <li class="sidebar-menu-item {{ set_menu(['students*', 'student*', 'student/category*']) }}">
                        <a class="parent-item-content has-arrow">
                            {{-- <img src="{{ asset('backend') }}/assets/images/icons/clipboard.svg" alt="Dashboard" /> --}}
                            <i class="las la-users"></i>
                            <span class="on-half-expanded">{{ ___('settings.student_info') }}</span>
                        </a>

                        <!-- second layer child menu list start  -->

                        <ul class="child-menu-list">
                            @if (hasPermission('student_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['student', 'student/create', 'student/edit']) }}">
                                    <a href="{{ route('student.index') }}">{{ ___('student_info.student_list') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('student_category_read'))
                                <li class="sidebar-menu-item {{ set_menu(['student/category*']) }}">
                                    <a
                                        href="{{ route('student_category.index') }}">{{ ___('student_info.student_category') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('promote_students_read'))
                                <li class="sidebar-menu-item {{ set_menu(['promote/students*']) }}">
                                    <a
                                        href="{{ route('promote_students.index') }}">{{ ___('student_info.promote_students') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('disabled_students_read'))
                                <li class="sidebar-menu-item {{ set_menu(['disabled/students*']) }}">
                                    <a
                                        href="{{ route('disabled_students.index') }}">{{ ___('student_info.disabled_students') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('parent_read'))
                                <li class="sidebar-menu-item {{ set_menu(['parent*']) }}">
                                    <a href="{{ route('parent.index') }}">{{ ___('student_info.guardian') }}</a>
                                </li>
                            @endif

                        </ul>
                    </li>
                @endif



                {{-- Id Cards and Certificates moved into Admin Zone - see below. --}}


                {{-- Start Academic --}}
                @if (
                    (hasPermission('classes_read') ||
                        hasPermission('section_read') ||
                        hasPermission('shift_read') ||
                        hasPermission('class_setup_read') ||
                        hasPermission('subject_read') ||
                        hasPermission('subject_assign_read') ||
                        hasPermission('time_schedule_read') ||
                        hasPermission('class_room_read')) &&
                        hasFeature('academic'))
                    <li class="sidebar-menu-item {{ set_menu(['academic*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-book-open"></i>
                            <span class="on-half-expanded">{{ ___('settings.academic') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('classes_read'))
                                <li class="sidebar-menu-item {{ set_menu(['classes*']) }}">
                                    <a href="{{ route('classes.index') }}">{{ ___('settings.class') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('section_read'))
                                <li class="sidebar-menu-item {{ set_menu(['section*']) }}">
                                    <a href="{{ route('section.index') }}">{{ ___('settings.section') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('shift_read'))
                                <li class="sidebar-menu-item {{ set_menu(['shift*']) }}">
                                    <a href="{{ route('shift.index') }}">{{ ___('settings.shift') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('class_setup_read'))
                                <li class="sidebar-menu-item {{ set_menu(['class-setup*']) }}">
                                    <a href="{{ route('class-setup.index') }}">{{ ___('settings.class_setup') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('subject_read'))
                                <li class="sidebar-menu-item {{ set_menu(['subject*']) }}">
                                    <a href="{{ route('subject.index') }}">{{ ___('settings.subject') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('subject_assign_read'))
                                <li class="sidebar-menu-item {{ set_menu(['assign-subject*']) }}">
                                    <a
                                        href="{{ route('assign-subject.index') }}">{{ ___('settings.subject_assign') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('time_schedule_read'))
                                <li class="sidebar-menu-item {{ set_menu(['time/schedule*']) }}">
                                    <a
                                        href="{{ route('time_schedule.index') }}">{{ ___('academic.time_schedule') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('class_room_read'))
                                <li class="sidebar-menu-item {{ set_menu(['class-room*']) }}">
                                    <a href="{{ route('class-room.index') }}">{{ ___('settings.class_room') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                {{-- End Academic --}}

                {{-- start routines --}}
                @if ((hasPermission('class_routine_read') || hasPermission('exam_routine_read')) && hasFeature('routine'))
                    <li class="sidebar-menu-item {{ set_menu(['class-routine*', 'exam-routine*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-calendar-alt"></i>
                            <span class="on-half-expanded">{{ ___('settings.Routines') }}</span>
                        </a>
                        <ul class="child-menu-list">

                            @if (hasPermission('class_routine_read'))
                                <li class="sidebar-menu-item {{ set_menu(['class-routine*']) }}">
                                    <a
                                        href="{{ route('class-routine.index') }}">{{ ___('settings.class_routine') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('exam_routine_read'))
                                <li class="sidebar-menu-item {{ set_menu(['exam-routine*']) }}">
                                    <a href="{{ route('exam-routine.index') }}">{{ ___('settings.exam_routine') }}</a>
                                </li>
                            @endif

                        </ul>
                    </li>
                @endif
                {{-- End routines --}}

                {{-- Attendance moved into Admin Zone as a sub-category - see below. --}}


                {{-- Start Leave --}}
                @if ((hasPermission('leave_type_read') || hasPermission('leave_request_read')) && hasFeature('attendance'))
                    <li class="sidebar-menu-item {{ set_menu(['attendance*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-stopwatch"></i>
                            <span class="on-half-expanded">{{ ___('leave.Leave') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('leave_type_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['leave-type.index', 'leave-type.create', 'leave-type.edit']) }}">
                                    <a href="{{ route('leave-type.index') }}">{{ ___('leave.Type') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('leave_request_create'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['leave-request.create', 'leave-request.edit']) }}">
                                    <a href="{{ route('leave-request.create') }}">{{ ___('leave.Leave Request') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('leave_request_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['leave-request.index']) }}">
                                    <a href="{{ route('leave-request.index') }}">{{ ___('leave.Leave Log') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('leave_request_approval'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['leave-request.approval']) }}">
                                    <a href="{{ route('leave-request.approval') }}">{{ ___('leave.Approval') }}</a>
                                </li>
                            @endif

                        </ul>
                    </li>
                @endif
                {{-- End Leave --}}

                {{-- Fees moved into Admin Zone - see below. --}}



                {{-- Exam moved into Teacher Zone - see below. --}}

                {{-- Staff Zone: the internal team portal, the social-media
                     board and Reel Studio — Brainova's own internal staff/social
                     tooling, kept apart from the classroom-facing Teacher Zone
                     group below. Deliberately never gated by hasFeature(), so
                     it's not a toggle a school package could ever accidentally
                     grant or remove. Attendance moved to Admin Zone and
                     Finance's one item (Outflow) moved into Admin Zone's
                     Accounts, renamed Bonus - see below. --}}
                @if (hasPermission('portal_access') || hasPermission('reel_studio_access') || hasPermission('portal_manage'))
                    <li class="sidebar-menu-item {{ set_menu(['portal*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-users-cog"></i>
                            <span class="on-half-expanded">Staff Zone</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('portal_access'))
                                <li class="sidebar-menu-item {{ set_menu(['portal*']) }}">
                                    <a class="has-arrow">Task Board</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('portal_manage') || hasPermission('portal_manager_tasks_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/tasks', 'portal/tasks/create', 'portal/tasks/show*']) }}">
                                                <a href="{{ route('portal-tasks.index') }}">Tasks</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_my_tasks_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/my-tasks']) }}">
                                                <a href="{{ route('portal-my-tasks.index') }}">My Tasks</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_paid_tasks_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/paid-tasks']) }}">
                                                <a href="{{ route('portal-paid-tasks.index') }}">Paid Tasks</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_work_log_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/work-log']) }}">
                                                <a href="{{ route('portal-work-log.index') }}">My Work Log</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_my_responsibilities_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/my-responsibilities']) }}">
                                                <a href="{{ route('portal-my-responsibilities.index') }}">My Responsibilities</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_my_performance_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/my-performance']) }}">
                                                <a href="{{ route('portal-my-performance.index') }}">My Performance</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_manage') || hasPermission('portal_team_attendance_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/attendance']) }}">
                                                <a href="{{ route('portal-attendance.index') }}">Attendance</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_manage') || hasPermission('portal_manager_work_logs_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/work-logs*']) }}">
                                                <a href="{{ route('portal-work-logs.index') }}">Work Logs</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_manage') || hasPermission('portal_responsibilities_manage_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/responsibilities*']) }}">
                                                <a href="{{ route('portal-responsibilities.index') }}">Responsibilities</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_manage') || hasPermission('portal_analytics_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/analytics']) }}">
                                                <a href="{{ route('portal-analytics.index') }}">Analytics</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_manage') || hasPermission('portal_settings_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/settings']) }}">
                                                <a href="{{ route('portal-settings.edit') }}">Settings</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>

                                <li class="sidebar-menu-item {{ set_menu(['portal/social*']) }}">
                                    <a class="has-arrow">Social Board</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('portal_social_reels_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/social/reels*']) }}">
                                                <a href="{{ route('portal-social-reels.index') }}">Reels</a>
                                            </li>
                                        @endif
                                        @if (portalOwnsResponsibility('content') || hasPermission('portal_social_suggest_reel_read') || hasPermission('portal_social_page_fixes_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/social/suggest-reel*']) }}">
                                                <a href="{{ route('portal-social-suggest-reel.index') }}">Suggest</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_social_month_plan_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/social/month-plan']) }}">
                                                <a href="{{ route('portal-social-month-plan.index') }}">Month Plan</a>
                                            </li>
                                        @endif
                                        @if (portalOwnsResponsibility('audience') || hasPermission('social_board_manage'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/social/audience']) }}">
                                                <a href="{{ route('portal-social-audience.index') }}">Audience Numbers</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('social_board_manage') || hasPermission('portal_social_settings_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/social/settings']) }}">
                                                <a href="{{ route('portal-social-settings.edit') }}">Social Settings</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('reel_studio_access') || hasPermission('social_board_manage'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/social/reel-studio*']) }}">
                                                <a href="{{ route('portal-social-reel-studio.index') }}">Reel Studio</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>

                                <li class="sidebar-menu-item {{ set_menu(['portal/goals']) }}">
                                    <a class="has-arrow">Planning Board</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('planning_board_manage'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/goals']) }}">
                                                <a href="{{ route('portal-goals.index') }}">Yearly Goals</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- Staff Zone end -->
                {{-- Teacher Zone: everything classroom-facing in one place —
                     Class Content (curriculum), Homework, Exam (Examination +
                     Online Examination), and the AI/analytics tools — kept
                     apart from Staff Zone above, which is internal
                     team/social tooling, not classroom work. --}}
                {{-- Admin-only for now, same as Homeschooling/Beyond Screens
                     above - hidden from every teacher regardless of their
                     class_content_*/homework_*/exam_* permissions, until
                     this is reopened to them deliberately. --}}
                @if (auth()->user()?->role_id == 1 && (((hasPermission('class_content_read') || hasPermission('class_content_coordinator_review') || hasPermission('class_content_approve')) && hasFeature('class_content'))
                        || (hasPermission('homework_read') && hasFeature('homework'))
                        || ((hasPermission('ai_help_teacher_read') || hasPermission('skill_mastery_report_read')) && hasFeature('teacher_tools'))
                        || ((hasPermission('exam_type_read') || hasPermission('marks_grade_read') || hasPermission('exam_assign_read') || hasPermission('marks_register_read') || hasPermission('exam_setting_read')) && hasFeature('examination'))
                        || ((hasPermission('question_group_read') || hasPermission('question_bank_read') || hasPermission('online_exam_read') || hasPermission('online_exam_type_read')) && hasFeature('online_examination'))))
                    <li class="sidebar-menu-item {{ set_menu(['class-content*', 'homework*', 'ai-help-teacher*', 'skill-mastery-report*', 'exam-type*', 'marks-grade*', 'exam-assign*', 'marks-register*', 'examination-settings*', 'question-group*', 'question-bank*', 'online-exam*', 'online-exam-type*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-chalkboard-teacher"></i>
                            <span class="on-half-expanded">Teacher Zone</span>
                        </a>
                        <ul class="child-menu-list">
                            @if ((hasPermission('class_content_read') || hasPermission('class_content_coordinator_review') || hasPermission('class_content_approve')) && hasFeature('class_content'))
                                <li class="sidebar-menu-item {{ set_menu(['class-content*']) }}">
                                    <a class="has-arrow">Class Content</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('class_content_read'))
                                            @php($ccSubjects = classContentTeacherSubjects())
                                            @if ($ccSubjects && $ccSubjects->isNotEmpty())
                                                @foreach ($ccSubjects as $ccSubject)
                                                    <li class="sidebar-menu-item {{ set_menu(['class-content', 'class-content/create', 'class-content/edit*']) }}">
                                                        <a href="{{ route('class-content-module.index', ['classes_id' => $ccSubject['classes_id'], 'section_id' => $ccSubject['section_id'], 'subject_id' => $ccSubject['subject_id']]) }}">{{ $ccSubject['label'] }}</a>
                                                    </li>
                                                @endforeach
                                            @else
                                                <li class="sidebar-menu-item {{ set_menu(['class-content', 'class-content/create', 'class-content/edit*']) }}">
                                                    <a href="{{ route('class-content-module.index') }}">Modules</a>
                                                </li>
                                            @endif
                                        @endif
                                        @if (hasPermission('class_content_coordinator_review'))
                                            <li class="sidebar-menu-item {{ set_menu(['class-content-coordinator*']) }}">
                                                <a href="{{ route('class-content-coordinator.index') }}">Coordinator Review</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('class_content_approve'))
                                            <li class="sidebar-menu-item {{ set_menu(['class-content-admin*']) }}">
                                                <a href="{{ route('class-content-admin.index') }}">Approval Queue</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            @if (auth()->user()?->role_id == 1 || isTeachingStaff())
                                <li class="sidebar-menu-item {{ set_menu(['program-class-grading*']) }}">
                                    <a href="{{ route('program-class-grading.index') }}">Grading</a>
                                </li>
                            @endif
                            @if (hasPermission('homework_read') && hasFeature('homework'))
                                <li class="sidebar-menu-item {{ set_menu(['homework*']) }}">
                                    <a class="has-arrow">{{ ___('common.homeworks') }}</a>
                                    <ul class="child-menu-list">
                                        <li class="sidebar-menu-item {{ set_menu(['homework','homework-question-group']) }}">
                                            <a href="{{ route('homework.index') }}">{{ ___('common.Homeworks') }}</a>
                                        </li>
                                        @if (hasPermission('question_group_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['homework-question-group*']) }}">
                                                <a href="{{ route('homework.question-group') }}">{{ ___('common.Question Group') }}</a>
                                            </li>
                                        @endif
                                        @if ((int) auth()->user()->role_id !== 5)
                                            <li class="sidebar-menu-item {{ set_menu(['homework-question-list*']) }}">
                                                <a href="{{ route('homework.question-list') }}">{{ ___('common.Question List') }}</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            @if (
                                ((hasPermission('exam_type_read') ||
                                    hasPermission('marks_grade_read') ||
                                    hasPermission('exam_assign_read') ||
                                    hasPermission('marks_register_read') ||
                                    hasPermission('exam_setting_read')) &&
                                    hasFeature('examination')) ||
                                ((hasPermission('question_group_read') ||
                                    hasPermission('question_bank_read') ||
                                    hasPermission('online_exam_read') ||
                                    hasPermission('online_exam_type_read')) &&
                                    hasFeature('online_examination')))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['exam-type*', 'marks-grade*', 'exam-assign*', 'marks-register*', 'examination-settings*', 'question-group*', 'question-bank*', 'online-exam*', 'online-exam-type*']) }}">
                                    <a class="has-arrow">Exam</a>
                                    <ul class="child-menu-list">
                                        @if (
                                            (hasPermission('exam_type_read') ||
                                                hasPermission('marks_grade_read') ||
                                                hasPermission('exam_assign_read') ||
                                                hasPermission('marks_register_read') ||
                                                hasPermission('exam_setting_read')) &&
                                                hasFeature('examination'))
                                            <li
                                                class="sidebar-menu-item {{ set_menu(['exam-type*', 'marks-grade*', 'exam-assign*', 'marks-register*', 'examination-settings*']) }}">
                                                <a class="has-arrow">{{ ___('settings.examination') }}</a>
                                                <ul class="child-menu-list">
                                                    @if (hasPermission('exam_type_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['exam-type*']) }}">
                                                            <a href="{{ route('exam-type.index') }}">{{ ___('settings.type') }}</a>
                                                        </li>
                                                    @endif
                                                    @if (hasPermission('marks_grade_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['marks-grade*']) }}">
                                                            <a
                                                                href="{{ route('marks-grade.index') }}">{{ ___('examination.marks_grade') }}</a>
                                                        </li>
                                                    @endif

                                                    @if (hasPermission('exam_assign_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['exam-assign*']) }}">
                                                            <a
                                                                href="{{ route('exam-assign.index') }}">{{ ___('examination.exam_assign') }}</a>
                                                        </li>
                                                    @endif

                                                    @if (hasPermission('marks_register_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['marks-register*']) }}">
                                                            <a
                                                                href="{{ route('marks-register.index') }}">{{ ___('examination.marks_register') }}</a>
                                                        </li>
                                                    @endif

                                                    @if (hasPermission('exam_setting_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['examination-settings*']) }}">
                                                            <a
                                                                href="{{ route('examination-settings.index') }}">{{ ___('settings.Settings') }}</a>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </li>
                                        @endif

                                        @if (
                                            (hasPermission('question_group_read') ||
                                                hasPermission('question_bank_read') ||
                                                hasPermission('online_exam_read') ||
                                                hasPermission('online_exam_type_read')) &&
                                                hasFeature('online_examination'))
                                            <li
                                                class="sidebar-menu-item {{ set_menu(['question-group*', 'question-bank*', 'online-exam*', 'online-exam-type*']) }}">
                                                <a class="has-arrow">{{ ___('online-examination.online_examination') }}</a>
                                                <ul class="child-menu-list">
                                                    @if (hasPermission('online_exam_type_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['online-exam-type*']) }}">
                                                            <a href="{{ route('online-exam-type.index') }}">{{ ___('settings.type') }}</a>
                                                        </li>
                                                    @endif
                                                    @if (hasPermission('question_group_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['question-group*']) }}">
                                                            <a
                                                                href="{{ route('question-group.index') }}">{{ ___('online-examination.question_group') }}</a>
                                                        </li>
                                                    @endif
                                                    @if (hasPermission('question_bank_read'))
                                                        <li class="sidebar-menu-item {{ set_menu(['question-bank*']) }}">
                                                            <a
                                                                href="{{ route('question-bank.index') }}">{{ ___('online-examination.question_bank') }}</a>
                                                        </li>
                                                    @endif
                                                    @if (hasPermission('online_exam_read'))
                                                        <li
                                                            class="sidebar-menu-item {{ set_menu(['online-exam', 'online-exam/create', 'online-exam/edit*']) }}">
                                                            <a
                                                                href="{{ route('online-exam.index') }}">{{ ___('online-examination.online_exam') }}</a>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            @if ((hasPermission('ai_help_teacher_read') || hasPermission('skill_mastery_report_read')) && hasFeature('teacher_tools'))
                                @if (hasPermission('ai_help_teacher_read'))
                                    <li class="sidebar-menu-item {{ set_menu(['ai-help-teacher*']) }}">
                                        <a href="{{ route('ai-help-teacher.index') }}">{{ ___('settings.ai_help_teacher') }}</a>
                                    </li>
                                @endif
                                @if (hasPermission('skill_mastery_report_read'))
                                    <li class="sidebar-menu-item {{ set_menu(['skill-mastery-report*']) }}">
                                        <a href="{{ route('skill-mastery-report.index') }}">{{ ___('settings.skill_mastery_report') }}</a>
                                    </li>
                                @endif
                            @endif
                        </ul>
                    </li>
                @endif

                {{-- Admin Zone: Online Admission, Attendance, Fees, Id Cards,
                     Certificates, Language, Report and Accounts (which now
                     also carries Bonus, formerly Finance > Outflow) - the
                     school-admin side tasks, each keeping its own
                     permission/feature gate as a sub-category, same pattern
                     as Staff/Teacher Zone. --}}
                @if (
                    (hasPermission('admission_read') && hasFeature('online_admission'))
                    || ((hasPermission('attendance_read') || hasPermission('attendance_teacher_read')) && hasFeature('attendance'))
                    || ((hasPermission('fees_group_read') || hasPermission('fees_type_read') || hasPermission('fees_master_read') || hasPermission('fees_assign_read') || hasPermission('discount_setup') || hasPermission('fees_collect_read') || hasPermission('fees_payment_proof_review')) && hasFeature('fees'))
                    || ((hasPermission('id_card_read') || hasPermission('id_card_generate_read')) && hasFeature('id_card'))
                    || ((hasPermission('certificate_read') || hasPermission('certificate_generate_read')) && hasFeature('certificate'))
                    || (!cannotAccessSchoolSettings() && hasPermission('language_read') && hasFeature('language'))
                    || ((hasPermission('report_marksheet_read') || hasPermission('report_merit_list_read') || hasPermission('report_progress_card_read') || hasPermission('report_due_fees_read') || hasPermission('report_fees_collection_read') || hasPermission('report_account_read') || hasPermission('class_routine_read') || hasPermission('exam_routine_read') || hasPermission('report_attendance_read')) && hasFeature('report'))
                    || ((hasPermission('account_head_read') || hasPermission('income_read') || hasPermission('expense_read')) && hasFeature('account'))
                    || hasPermission('portal_manage') || hasPermission('portal_growth_pay_read'))
                    <li class="sidebar-menu-item {{ set_menu(['online-admissions*', 'attendance*', 'fees*', 'idcard*', 'certificate*', 'languages*', 'report-*', 'account_head.index', 'account_head.create', 'account_head.edit', 'income*', 'expense*', 'portal/growth-pay*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-user-tie"></i>
                            <span class="on-half-expanded">Admin Zone</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('admission_read') && hasFeature('online_admission'))
                                <li class="sidebar-menu-item {{ set_menu(['online-admissions*']) }}">
                                    <a class="has-arrow">{{ ___('settings.online_admission') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('admission_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['online-admissions']) }}">
                                                <a
                                                    href="{{ route('online-admissions.index') }}">{{ ___('settings.online_admission') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('admission_setting_update'))
                                            <li class="sidebar-menu-item {{ set_menu(['online-admissions.setting.fees']) }}">
                                                <a
                                                    href="{{ route('online-admissions.setting.fees') }}">{{ ___('common.admission_fees') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('admission_setting_update'))
                                            <li class="sidebar-menu-item {{ set_menu(['online-admissions.setting.index']) }}">
                                                <a
                                                    href="{{ route('online-admissions.setting.index') }}">{{ ___('common.Setting') }}</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            @if ((hasPermission('attendance_read') || hasPermission('attendance_teacher_read')) && hasFeature('attendance'))
                                <li class="sidebar-menu-item {{ set_menu(['attendance*']) }}">
                                    <a class="has-arrow">{{ ___('settings.Attendance') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('attendance_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['attendance/report*']) }}">
                                                <a href="{{ route('attendance.report') }}">{{ ___('settings.Student') }}</a>
                                            </li>
                                        @endif

                                        @if (hasPermission('attendance_teacher_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['attendance/teacher*']) }}">
                                                <a href="{{ route('attendance.teacher') }}">{{ ___('settings.Teacher') }}</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            @if (
                                (hasPermission('fees_group_read') ||
                                    hasPermission('fees_type_read') ||
                                    hasPermission('fees_master_read') ||
                                    hasPermission('fees_assign_read') ||
                                    hasPermission('discount_setup') ||
                                    hasPermission('fees_collect_read') ||
                                    hasPermission('fees_payment_proof_review')) &&
                                    hasFeature('fees'))
                                <li class="sidebar-menu-item {{ set_menu(['fees*']) }}">
                                    <a class="has-arrow">{{ ___('settings.fees') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('fees_group_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['fees-group*']) }}">
                                                <a href="{{ route('fees-group.index') }}">{{ ___('settings.group') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('fees_type_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['fees-type*']) }}">
                                                <a href="{{ route('fees-type.index') }}">{{ ___('settings.type') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('fees_master_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['fees-master*']) }}">
                                                <a href="{{ route('fees-master.index') }}">{{ ___('settings.master') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('fees_assign_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['fees-assign*']) }}">
                                                <a href="{{ route('fees-assign.index') }}">{{ ___('settings.assign') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('fees_collect_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['fees-collect*']) }}">
                                                <a href="{{ route('fees-collect.index') }}">{{ ___('settings.collect') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('fees_payment_proof_review'))
                                            <li class="sidebar-menu-item {{ set_menu(['fees-payment-proof*']) }}">
                                                <a href="{{ route('fees-payment-proof.index') }}">Payment Proof Review</a>
                                            </li>
                                        @endif
                                        @if(config('app.app_ver') > 2.0)
                                            @if(hasPermission('siblings_discount') || hasPermission('early_payment_discount'))
                                                <li class="sidebar-menu-item {{ set_menu(['fees-discount*']) }}">
                                                    <a href="{{route('fees-discount.index')}}">{{ ___('fees.Discount Setup') }}</a>
                                                </li>
                                            @endif
                                        @endif

                                        @if(config('app.app_ver') > 2.0)
                                            @if(hasPermission('special_discount'))
                                                <li class="sidebar-menu-item {{ set_menu(['special-fees-discount*']) }}">
                                                    <a href="{{route('special-fees-discount.index')}}">{{ ___('fees.Special Discount') }}</a>
                                                </li>
                                            @endif
                                        @endif

                                        @if(config('app.app_ver') > 2.0)
                                            @if(hasPermission('discount_report') && hasFeature('report'))
                                                <li class="sidebar-menu-item {{ set_menu(['discount-report*']) }}">
                                                    <a href="{{route('report-discount.index')}}">{{ ___('fees.Discount Report') }}</a>
                                                </li>
                                            @endif
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            @if ((hasPermission('id_card_read') || hasPermission('id_card_generate_read')) && hasFeature('id_card'))
                                <li class="sidebar-menu-item {{ set_menu(['idcard*']) }}">
                                    <a class="has-arrow">{{ ___('common.id_cards') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('id_card_read'))
                                            <li
                                                class="sidebar-menu-item {{ set_menu(['idcard', 'idcard/create', 'idcard/edit*']) }}">
                                                <a href="{{ route('idcard.index') }}">{{ ___('common.id_cards') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('id_card_generate_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['idcard/generate*']) }}">
                                                <a href="{{ route('idcard.generate') }}">{{ ___('common.generate_id_cards') }}</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            @if ((hasPermission('certificate_read') || hasPermission('certificate_generate_read')) && hasFeature('certificate'))
                                <li class="sidebar-menu-item {{ set_menu(['certificate*']) }}">
                                    <a class="has-arrow">{{ ___('common.certificates') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('certificate_read'))
                                            <li
                                                class="sidebar-menu-item {{ set_menu(['certificate', 'certificate/create', 'certificate/edit*']) }}">
                                                <a href="{{ route('certificate.index') }}">{{ ___('common.certificates') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('certificate_generate_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['certificate/generate*']) }}">
                                                <a
                                                    href="{{ route('certificate.generate') }}">{{ ___('common.generate_certificates') }}</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            @if (!cannotAccessSchoolSettings() && hasPermission('language_read') && hasFeature('language'))
                                <li class="sidebar-menu-item {{ set_menu(['languages*']) }}">
                                    <a href="{{ route('languages.index') }}">{{ ___('common.language') }}</a>
                                </li>
                            @endif

                            @if (
                                (hasPermission('report_marksheet_read') ||
                                    hasPermission('report_merit_list_read') ||
                                    hasPermission('report_progress_card_read') ||
                                    hasPermission('report_due_fees_read') ||
                                    hasPermission('report_fees_collection_read') ||
                                    hasPermission('report_account_read') ||
                                    hasPermission('class_routine_read') ||
                                    hasPermission('exam_routine_read') ||
                                    hasPermission('report_attendance_read')) &&
                                    hasFeature('report'))
                                <li class="sidebar-menu-item {{ set_menu(['report-*']) }}">
                                    <a class="has-arrow">{{ ___('settings.Report') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('report_marksheet_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-marksheet*']) }}">
                                                <a
                                                    href="{{ route('report-marksheet.index') }}">{{ ___('settings.marksheet') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('report_merit_list_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-merit-list*']) }}">
                                                <a
                                                    href="{{ route('report-merit-list.index') }}">{{ ___('settings.merit_list') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('report_progress_card_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-progress-card*']) }}">
                                                <a
                                                    href="{{ route('report-progress-card.index') }}">{{ ___('settings.progress_card') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('report_due_fees_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-due-fees*']) }}">
                                                <a
                                                    href="{{ route('report-due-fees.index') }}">{{ ___('settings.due_fees') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('report_fees_collection_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-fees-collection*']) }}">
                                                <a
                                                    href="{{ route('report-fees-collection.index') }}">{{ ___('settings.fees_collection') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('report_account_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-account*']) }}">
                                                <a
                                                    href="{{ route('report-account.index') }}">{{ ___('settings.Accounts') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('class_routine_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-class-routine*']) }}">
                                                <a
                                                    href="{{ route('report-class-routine.index') }}">{{ ___('settings.class_routine') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('exam_routine_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-exam-routine*']) }}">
                                                <a
                                                    href="{{ route('report-exam-routine.index') }}">{{ ___('settings.exam_routine') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('report_attendance_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['report-attendance/report*']) }}">
                                                <a
                                                    href="{{ route('report-attendance.report') }}">{{ ___('settings.Attendance') }}</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif

                            @if (
                                ((hasPermission('account_head_read') || hasPermission('income_read') || hasPermission('expense_read')) &&
                                    hasFeature('account'))
                                || hasPermission('portal_manage') || hasPermission('portal_growth_pay_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['account_head.index', 'account_head.create', 'account_head.edit', 'portal/growth-pay*']) }}">
                                    <a class="has-arrow">{{ ___('account.Accounts') }}</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('account_head_read'))
                                            <li
                                                class="sidebar-menu-item {{ set_menu(['account_head.index', 'account_head.create', 'account_head.edit']) }}">
                                                <a
                                                    href="{{ route('account_head.index') }}">{{ ___('account.account_head') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('income_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['income*']) }}">
                                                <a href="{{ route('income.index') }}">{{ ___('account.income') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('expense_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['expense*']) }}">
                                                <a href="{{ route('expense.index') }}">{{ ___('account.expense') }}</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('portal_manage') || hasPermission('portal_growth_pay_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['portal/growth-pay']) }}">
                                                <a href="{{ route('portal-growth-pay.index') }}">Bonus</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                {{-- End Admin Zone --}}

                @if(hasModule('StudyMaterial'))
                    @include('studymaterial::admin_sidebar_menu')
                @endif

                @if ((hasPermission('notice_board_read') || hasPermission('sms_mail_template_read') || hasPermission('sms_mail_read')) && hasFeature('communication'))

                    <li class="sidebar-menu-item {{ set_menu(['communication/*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-user-friends"></i>
                            <span class="on-half-expanded">{{ ___('common.communication') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('notice_board_read'))
                                <li class="sidebar-menu-item {{ set_menu(['communication/notice*']) }}">
                                    <a
                                        href="{{ route('notice-board.index') }}">{{ ___('common.notice_board') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('sms_mail_read'))
                                <li class="sidebar-menu-item {{ set_menu(['communication/smsmail*']) }}">
                                    <a href="{{ route('smsmail.index') }}">{{ ___('common.SMS/Mail') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('sms_mail_template_read'))
                                <li class="sidebar-menu-item {{ set_menu(['communication/template*']) }}">
                                    <a
                                        href="{{ route('template.index') }}">{{ ___('common.SMS/Mail_template') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                @if (hasModule('VehicleTracker'))
                    <li
                        class="sidebar-menu-item {{ set_menu(['vehicles', 'vehicles/*', 'vehicle/routes', 'vehicle/routes/*', 'drivers', 'drivers/*', 'route/stoppages', 'route/stoppages/*', 'driver/duty-schedule', 'driver/duty-schedule/*', 'student/route/enrollments', 'student/route/enrollments/*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-bus"></i>
                            <span class="on-half-expanded">{{ ___('common.Transportation') }}
                                @if(env('APP_DEMO'))
                                    <span class="badge badge-danger text-white">{{ ___('addon.Pro') }}</span>
                                @endif
                            </span>

                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('driver_read'))
                                <li class="sidebar-menu-item {{ set_menu(['drivers', 'drivers/*']) }}">
                                    <a href="{{ route('drivers.index') }}">{{ ___('common.Drivers') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('vehicle_read'))
                                <li class="sidebar-menu-item {{ set_menu(['vehicles', 'vehicles/*']) }}">
                                    <a href="{{ route('vehicles.index') }}">{{ ___('common.Vehicles') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('route_stoppage_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['route/stoppages', 'route/stoppages/*']) }}">
                                    <a
                                        href="{{ route('route.stoppages.index') }}">{{ ___('common.Stoppages') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('vehicle_route_read'))
                                <li class="sidebar-menu-item {{ set_menu(['vehicle/routes', 'vehicle/routes/*']) }}">
                                    <a
                                        href="{{ route('vehicle.routes.index') }}">{{ ___('common.Vehicle Routes') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('duty_schedule_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['driver/duty-schedule', 'driver/duty-schedule/*']) }}">
                                    <a
                                        href="{{ route('driver.duty-schedule.index') }}">{{ ___('common.Driver Schedule') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('student_route_enrollment_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['student/route/enrollments', 'student/route/enrollments/*']) }}">
                                    <a
                                        href="{{ route('student.route-enrollments.index') }}">{{ ___('common.Student Enrollments') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('student_route_enrollment_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['student/route/fees', 'student/route/fees/*']) }}">
                                    <a
                                        href="{{ route('student.route-fees.index') }}">{{ ___('common.Fees Management') }}</a>
                                </li>
                            @endif
                            <!-- Live Tracking Start -->
                            @if (hasModule('LiveTracking'))
                                @include('livetracking::menu')
                            @endif
                            <!-- Live Tracking End -->
                        </ul>
                    </li>
                @endif


                @if (hasPermission('gmeet_read') && hasFeature('live_class'))

                    <li class="sidebar-menu-item {{ set_menu(['liveclass/gmeet*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-wifi"></i>
                            <span class="on-half-expanded">{{ ___('common.live_class') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('gmeet_read'))
                                <li class="sidebar-menu-item {{ set_menu(['liveclass/gmeet*']) }}">
                                    <a href="{{ route('gmeet.index') }}">{{ ___('common.gmeet') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                <!-- Library start -->
                @if (
                    (hasPermission('book_category_read') ||
                        hasPermission('book_read') ||
                        hasPermission('member_read') ||
                        hasPermission('issue_book_read')) &&
                        hasFeature('library'))
                    <li class="sidebar-menu-item {{ set_menu(['book-category*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-swatchbook"></i>
                            <span class="on-half-expanded">{{ ___('settings.Library') }}</span>
                        </a>

                        <!-- second layer child menu list start  -->

                        <ul class="child-menu-list">
                            <li class="sidebar-menu-item {{ set_menu(['book-category*']) }}">
                                <a
                                    href="{{ route('book-category.index') }}">{{ ___('settings.book_category') }}</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['book', 'book/create', 'book/edit*']) }}">
                                <a href="{{ route('book.index') }}">{{ ___('settings.Book') }}</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['member-category*']) }}">
                                <a
                                    href="{{ route('member-category.index') }}">{{ ___('settings.member_category') }}</a>
                            </li>
                            <li
                                class="sidebar-menu-item {{ set_menu(['member', 'member/create', 'member/edit*']) }}">
                                <a href="{{ route('member.index') }}">{{ ___('settings.Member') }}</a>
                            </li>
                            <li class="sidebar-menu-item {{ set_menu(['issue-book*']) }}">
                                <a href="{{ route('issue-book.index') }}">{{ ___('settings.issue_book') }}</a>
                            </li>
                        </ul>
                    </li>
                @endif
                <!-- Library end -->

                {{-- Accounts, Report, and Language moved into Admin Zone - see above. --}}

                <!-- Homework layout end -->

                @if (
                    (hasPermission('role_read') ||
                        hasPermission('user_read') ||
                        hasPermission('department_read') ||
                        hasPermission('designation_read')) &&
                        hasFeature('staff_manage'))
                    <li class="sidebar-menu-item {{ set_menu(['users*', 'roles*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-user-friends"></i>
                            <span class="on-half-expanded">{{ ___('settings.staff_manage') }}</span>
                        </a>

                        <!-- second layer child menu list start  -->

                        <ul class="child-menu-list">
                            @if (hasPermission('role_read'))
                                <li class="sidebar-menu-item {{ set_menu(['roles*']) }}">
                                    <a href="{{ route('roles.index') }}">{{ ___('users_roles.roles') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('user_read'))
                                <li class="sidebar-menu-item {{ set_menu(['users*']) }}">
                                    <a href="{{ route('users.index') }}">{{ ___('settings.staff') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('department_read'))
                                <li
                                    class="sidebar-menu-item {{ set_menu(['department', 'department/create', 'department/edit*']) }}">
                                    <a href="{{ route('department.index') }}">{{ ___('staff.department') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('designation_read'))
                                <li class="sidebar-menu-item {{ set_menu(['designation*']) }}">
                                    <a href="{{ route('designation.index') }}">{{ ___('staff.designation') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- Subscription layout start -->
                @if (hasPermission('subscribe_read') && hasFeature('subscribers'))
                    <li class="sidebar-menu-item {{ set_menu(['subscribe*']) }}">
                        <a href="{{ route('subscribe.index') }}" class="parent-item-content">
                            <i class="las la-tags"></i>
                            <span class="on-half-expanded">{{ ___('settings.subscribers') }}</span>
                        </a>
                    </li>
                @endif
                <!-- Subscription layout end -->

                <!-- Subscription layout start -->

                @if (hasPermission('contact_message_read') && hasFeature('contact_message'))
                    <li class="sidebar-menu-item {{ set_menu(['contact-message*']) }}">
                        <a href="{{ route('contact-message.index') }}" class="parent-item-content">
                            <i class="las la-sms"></i>
                            <span class="on-half-expanded">{{ ___('settings.contact_message') }}</span>
                        </a>
                    </li>
                @endif
                <!-- Subscription layout end -->

                <!-- Course Catalogue start: the public-facing programs/courses
                     offering, grouped separately from plain site content so it's
                     easy to find (used to be split between Website Setup and a
                     standalone Program Waitlist item). -->
                @if ((hasPermission('program_category_read') || hasPermission('program_focus_read') || hasPermission('program_read') || hasPermission('testimonial_read') || hasPermission('trial_slot_read') || hasPermission('program_waitlist_read')) && hasFeature('course_catalogue'))
                    <li class="sidebar-menu-item {{ set_menu(['program-category*', 'program-focus*', 'program/*', 'testimonial*', 'trial-slot*', 'program-waitlist*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-graduation-cap"></i>
                            <span class="on-half-expanded">Course Catalogue</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('program_category_read'))
                                <li class="sidebar-menu-item {{ set_menu(['program-category*']) }}">
                                    <a href="{{ route('program-category.index') }}">{{ ___('settings.program_categories') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('program_focus_read'))
                                <li class="sidebar-menu-item {{ set_menu(['program-focus*']) }}">
                                    <a href="{{ route('program-focus.index') }}">{{ ___('settings.program_focus_areas') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('program_read'))
                                <li class="sidebar-menu-item {{ set_menu(['program', 'program/*']) }}">
                                    <a href="{{ route('program.index') }}">{{ ___('settings.programs') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('testimonial_read'))
                                <li class="sidebar-menu-item {{ set_menu(['testimonial*']) }}">
                                    <a href="{{ route('testimonial.index') }}">{{ ___('settings.testimonials') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('trial_slot_read'))
                                <li class="sidebar-menu-item {{ set_menu(['trial-slot*']) }}">
                                    <a href="{{ route('trial-slot.index') }}">{{ ___('settings.free_trial_slots') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('program_waitlist_read'))
                                <li class="sidebar-menu-item {{ set_menu(['program-waitlist*']) }}">
                                    <a href="{{ route('program-waitlist.index') }}">Program Waitlist</a>
                                </li>
                            @endif
                            @if (in_array((int) auth()->user()?->role_id, [1, 2]))
                                <li class="sidebar-menu-item {{ set_menu(['lesson-material-access*']) }}">
                                    <a href="{{ route('lesson-material-access.form') }}">Lesson Download Access</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- Course Catalogue end -->

                <!-- Learning Engine start: the student-facing gamification and
                     learning-content features (skills, missions, avatars, Watch &
                     Learn, Knowledge Hub) — used to be split across Website Setup
                     and several standalone top-level items. -->
                @if ((hasPermission('skill_read') || hasPermission('dashboard_features_read') || hasPermission('avatar_item_read') || hasPermission('student_feature_access_read') || hasPermission('character_line_read') || hasPermission('mission_read') || hasPermission('watch_learn_tab_read') || hasPermission('watch_learn_template_read') || hasPermission('watch_learn_video_read') || hasPermission('knowledge_hub_page_read')) && hasFeature('learning_engine'))
                    <li class="sidebar-menu-item {{ set_menu(['skill*', 'dashboard-features*', 'avatar-item*', 'student-feature-access*', 'character-line*', 'mission*', 'watch-learn-tab*', 'watch-learn-template*', 'watch-learn-video*', 'knowledge-hub-*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-puzzle-piece"></i>
                            <span class="on-half-expanded">Learning Engine</span>
                        </a>
                        <ul class="child-menu-list">
                            @if (hasPermission('skill_read'))
                                <li class="sidebar-menu-item {{ set_menu(['skill*']) }}">
                                    <a href="{{ route('skill.index') }}">{{ ___('settings.skills') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('dashboard_features_read'))
                                <li class="sidebar-menu-item {{ set_menu(['dashboard-features*']) }}">
                                    <a href="{{ route('dashboard-features.index') }}">{{ ___('settings.dashboard_features') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('avatar_item_read'))
                                <li class="sidebar-menu-item {{ set_menu(['avatar-item*']) }}">
                                    <a href="{{ route('avatar-item.index') }}">{{ ___('settings.avatar_gallery') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('student_feature_access_read'))
                                <li class="sidebar-menu-item {{ set_menu(['student-feature-access*']) }}">
                                    <a href="{{ route('student-feature-access.index') }}">Student Feature Access</a>
                                </li>
                            @endif
                            @if (hasPermission('character_line_read'))
                                <li class="sidebar-menu-item {{ set_menu(['character-line*']) }}">
                                    <a href="{{ route('character-line.index') }}">Character Lines</a>
                                </li>
                            @endif
                            @if (hasPermission('mission_read'))
                                <li class="sidebar-menu-item {{ set_menu(['mission*']) }}">
                                    <a href="{{ route('mission.index') }}">Missions</a>
                                </li>
                            @endif
                            @if (hasPermission('watch_learn_tab_read') || hasPermission('watch_learn_template_read') || hasPermission('watch_learn_video_read'))
                                <li class="sidebar-menu-item {{ set_menu(['watch-learn-tab*', 'watch-learn-template*', 'watch-learn-video*']) }}">
                                    <a class="has-arrow">Watch & Learn</a>
                                    <ul class="child-menu-list">
                                        @if (hasPermission('watch_learn_video_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['watch-learn-video*']) }}">
                                                <a href="{{ route('watch-learn-video.index') }}">Videos</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('watch_learn_tab_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['watch-learn-tab*']) }}">
                                                <a href="{{ route('watch-learn-tab.index') }}">Tabs</a>
                                            </li>
                                        @endif
                                        @if (hasPermission('watch_learn_template_read'))
                                            <li class="sidebar-menu-item {{ set_menu(['watch-learn-template*']) }}">
                                                <a href="{{ route('watch-learn-template.index') }}">Tile Templates</a>
                                            </li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            @if (hasPermission('knowledge_hub_page_read'))
                                <li class="sidebar-menu-item {{ set_menu(['knowledge-hub-*']) }}">
                                    <a href="{{ route('knowledge-hub-page.index') }}">Knowledge Hub</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- Learning Engine end -->

                <!-- Website setup start -->
                @if (
                    !cannotAccessSchoolSettings() &&
                    (hasPermission('page_read') ||
                        hasPermission('page_sections_read') ||
                        hasPermission('slider_read') ||
                        hasPermission('about_read') ||
                        hasPermission('counter_read') ||
                        hasPermission('contact_info_read') ||
                        hasPermission('dep_contact_read') ||
                        hasPermission('news_read') ||
                        hasPermission('event_read') ||
                        hasPermission('home_video_read') ||
                        hasPermission('ai_helper_read')) &&
                        hasFeature('website_setup'))
                    <li
                        class="sidebar-menu-item {{ set_menu(['page*', 'page-sections*', 'slider*', 'about*', 'counter*', 'contact-info*', 'department-contact*', 'admin-news*', 'event*', 'home-video*', 'ai-helper*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-wrench"></i>
                            <span class="on-half-expanded">{{ ___('settings.Website_setup') }}</span>
                        </a>

                        <!-- second layer child menu list start  -->

                        <ul class="child-menu-list">
                            @if (hasPermission('page_read'))
                                <li class="sidebar-menu-item {{ set_menu(['page*']) }}">
                                    <a href="{{ route('page.index') }}">{{ ___('settings.pages') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('page_sections_read'))
                                <li class="sidebar-menu-item {{ set_menu(['page-sections*']) }}">
                                    <a href="{{ route('sections.index') }}">{{ ___('settings.sections') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('slider_read'))
                                <li class="sidebar-menu-item {{ set_menu(['slider*']) }}">
                                    <a href="{{ route('slider.index') }}">{{ ___('settings.Slider') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('home_video_read'))
                                <li class="sidebar-menu-item {{ set_menu(['home-video*']) }}">
                                    <a href="{{ route('home-video.index') }}">Home Videos</a>
                                </li>
                            @endif
                            @if (hasPermission('about_read'))
                                <li class="sidebar-menu-item {{ set_menu(['about*']) }}">
                                    <a href="{{ route('about.index') }}">{{ ___('settings.about') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('counter_read'))
                                <li class="sidebar-menu-item {{ set_menu(['counter*']) }}">
                                    <a href="{{ route('counter.index') }}">{{ ___('settings.Counter') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('contact_info_read'))
                                <li class="sidebar-menu-item {{ set_menu(['contact-info*']) }}">
                                    <a
                                        href="{{ route('contact-info.index') }}">{{ ___('settings.contact_information') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('dep_contact_read'))
                                <li class="sidebar-menu-item {{ set_menu(['department-contact*']) }}">
                                    <a
                                        href="{{ route('department-contact.index') }}">{{ ___('settings.department_contact') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('news_read'))
                                <li class="sidebar-menu-item {{ set_menu(['admin-news*']) }}">
                                    <a href="{{ route('news.index') }}">{{ ___('settings.News') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('event_read'))
                                <li class="sidebar-menu-item {{ set_menu(['event*']) }}">
                                    <a href="{{ route('event.index') }}">{{ ___('settings.event') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('ai_helper_read'))
                                <li class="sidebar-menu-item {{ set_menu(['ai-helper*']) }}">
                                    <a href="{{ route('ai-helper.index') }}">{{ ___('settings.ai_helper') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- Website setup end -->


                <!-- Gallery start -->
                @if ((hasPermission('gallery_category_read') || hasPermission('gallery_read')) && hasFeature('gallery'))
                    <li class="sidebar-menu-item {{ set_menu(['gallery-category*', 'gallery/*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-images"></i>
                            <span class="on-half-expanded">{{ ___('settings.Gallery') }}</span>
                        </a>

                        <!-- second layer child menu list start  -->

                        <ul class="child-menu-list">
                            @if (hasPermission('gallery_category_read'))
                                <li class="sidebar-menu-item {{ set_menu(['gallery-category*']) }}">
                                    <a
                                        href="{{ route('gallery-category.index') }}">{{ ___('settings.Gallery_category') }}</a>
                                </li>
                            @endif
                            @if (hasPermission('gallery_read'))
                                <li class="sidebar-menu-item {{ set_menu(['gallery', 'gallery/*']) }}">
                                    <a href="{{ route('gallery.index') }}">{{ ___('settings.Images') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- Gallery end -->

                <!-- Live Chat -->
                @if (hasModule('LiveChat'))
                    @include('livechat::menu')
                @endif
                <!-- Live Chat end-->
                <!-- Live Chat -->
                @if (hasModule('Forums'))
                    @include('forums::menus.forums_menu')
                @endif
                <!-- Live Chat end-->
                @if (!cannotAccessSchoolSettings() && hasFeature('app_settings'))
                <li class="sidebar-menu-item {{ set_menu(['app-settings*']) }}">
                    <a class="parent-item-content has-arrow">
                        <i class="las la-photo-video"></i>
                        <span class="on-half-expanded">{{ ___('setting.App Settings') }}</span>
                    </a>
                    <ul class="child-menu-list">
                        @if (hasPermission('memory_list'))
                            <li class="sidebar-menu-item {{ set_menu(['app-settings/student-app-settings']) }}">
                                <a href="{{ route('settings.student-app-settings') }}">{{ ___('setting.Student Settings') }}</a>
                            </li>
                        @endif

                        @if (hasPermission('memory_list'))
                            <li class="sidebar-menu-item {{ set_menu(['app-settings/teacher-app-settings']) }}">
                                <a href="{{ route('settings.teacher-app-settings') }}">{{ ___('setting.Teacher Settings') }}</a>
                            </li>
                        @endif

                        @if (hasPermission('memory_list'))
                            <li class="sidebar-menu-item {{ set_menu(['app-settings/guardian-app-settings']) }}">
                                <a href="{{ route('settings.guardian-app-settings') }}">{{ ___('setting.Parent Settings') }}</a>
                            </li>
                        @endif
                    </ul>
                </li>
                @endif
                @php
                    $canLaunchAssessment = env('ASSESSMENT_SYSTEM_AUTH_SECRET') && assessmentSystemRoleAllowed((int) auth()->user()?->role_id);
                    $canManageAssessment = hasPermission('assessment_manage');
                @endphp
                @if ($canLaunchAssessment || $canManageAssessment)
                    <li class="sidebar-menu-item {{ set_menu(['assessment-system*', 'assessment-slot*', 'assessment-lead*']) }}">
                        <a class="parent-item-content has-arrow">
                            <i class="las la-clipboard-check"></i>
                            <span class="on-half-expanded">{{ ___('setting.Assessment') }}</span>
                        </a>
                        <ul class="child-menu-list">
                            @if ($canLaunchAssessment)
                                <li class="sidebar-menu-item">
                                    <a href="{{ route('assessment-system.launch') }}" target="_blank" rel="noopener">{{ ___('setting.Assessment System') }}</a>
                                </li>
                            @endif
                            @if ($canManageAssessment)
                                <li class="sidebar-menu-item {{ set_menu(['assessment-system/deploy']) }}">
                                    <a href="{{ route('assessment-system.deploy-form') }}">{{ ___('setting.Deploy Assessment HTML') }}</a>
                                </li>
                                <li class="sidebar-menu-item {{ set_menu(['assessment-system/access']) }}">
                                    <a href="{{ route('assessment-system.access-form') }}">{{ ___('setting.Assessment Staff Access') }}</a>
                                </li>
                                <li class="sidebar-menu-item {{ set_menu(['assessment-slot*']) }}">
                                    <a href="{{ route('assessment-slot.index') }}">{{ ___('setting.Assessment Slots') }}</a>
                                </li>
                                <li class="sidebar-menu-item {{ set_menu(['assessment-lead*']) }}">
                                    <a href="{{ route('assessment-lead.index') }}">{{ ___('setting.Assessment Leads') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
                <!-- School Feature Access start: Brainova's own Super Admin only --
                     every tenant has its own role_id=1 "Super Admin", so this also
                     checks which tenant is actually logged in, not just the role. -->
                @if (auth()->user()?->role_id == 1 && (tenant() ? tenant()->id : null) === 'brainova')
                    <li class="sidebar-menu-item {{ set_menu(['manage-school-features']) }}">
                        <a href="{{ route('school-features.index') }}" class="parent-item-content">
                            <i class="las la-school"></i>
                            <span class="on-half-expanded">Manage School Features</span>
                        </a>
                    </li>
                @endif
                <!-- School Feature Access end -->
                <!-- Settings layout start -->
                @if (
                    (hasPermission('general_settings_read') ||
                        hasPermission('storage_settings_read') ||
                        hasPermission('task_schedules_read') ||
                        hasPermission('software_update_read') ||
                        hasPermission('recaptcha_settings_read') ||
                        hasPermission('email_settings_read') ||
                        hasPermission('sms_settings_read') ||
                        hasPermission('gender_read') ||
                        hasPermission('religion_read') ||
                        hasPermission('blood_group_read') ||
                        hasPermission('session_read')) &&
                        hasFeature('setting'))

                    <li class="sidebar-menu-item {{ set_menu(['setting*', 'genders*', 'religions*']) }}">
                        <a href="#" class="parent-item-content has-arrow">
                            <i class="las la-cog"></i>
                            <span class="on-half-expanded">{{ ___('common.settings') }}</span>
                        </a>

                        <!-- second layer child menu list start  -->
                        <ul class="child-menu-list">
                            @if (hasPermission('general_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.general-settings']) }}">
                                    <a
                                        href="{{ route('settings.general-settings') }}">{{ ___('settings.general_settings') }}</a>
                                </li>
                            @endif

                            @if (!cannotAccessSchoolSettings() && !hasPermission('notification-settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.notification-settings']) }}">
                                    <a
                                        href="{{ route('settings.notification-settings') }}">{{ ___('settings.notification_setting') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('storage_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.storagesetting']) }}">
                                    <a
                                        href="{{ route('settings.storagesetting') }}">{{ ___('settings.storage_settings') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('task_schedules_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.task-schedulers']) }}">
                                    <a
                                        href="{{ route('settings.task-schedulers') }}">{{ ___('settings.task_schedules') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('software_update_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.software-update']) }}">
                                    <a
                                        href="{{ route('settings.software-update') }}">{{ ___('settings.software_update') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('recaptcha_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.recaptcha-setting']) }}">
                                    <a
                                        href="{{ route('settings.recaptcha-setting') }}">{{ ___('settings.recaptcha_settings') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('sms_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.recaptcha-setting']) }}">
                                    <a
                                        href="{{ route('settings.sms-setting') }}">{{ ___('settings.sms_settings') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('payment_gateway_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.payment-gateway-setting']) }}">
                                    <a
                                        href="{{ route('settings.payment-gateway-setting') }}">{{ ___('settings.payment_gateway_settings') }}</a>
                                </li>
                            @endif

                            @if (hasPermission('email_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.mail-setting']) }}">
                                    <a
                                        href="{{ route('settings.mail-setting') }}">{{ ___('settings.email_settings') }}</a>
                                </li>
                            @endif

                            @if (!cannotAccessSchoolSettings() && hasPermission('email_settings_read'))
                                <li class="sidebar-menu-item {{ set_menu(['settings.notification-settings']) }}">
                                    <a
                                        href="{{ route('settings.notification-settings') }}">{{ ___('settings.notification_setting') }}</a>
                                </li>
                            @endif

                            <!-- gender layout start -->
                            @if (hasPermission('gender_read'))
                                <li class="sidebar-menu-item {{ set_menu(['genders*']) }}">
                                    <a href="{{ route('genders.index') }}">{{ ___('settings.genders') }}</a>
                                </li>
                            @endif
                            <!-- gender layout end -->

                            <!-- religion layout start -->
                            @if (hasPermission('religion_read'))
                                <li class="sidebar-menu-item {{ set_menu(['religions*']) }}">
                                    <a href="{{ route('religions.index') }}">{{ ___('settings.religions') }}</a>
                                </li>
                            @endif
                            <!-- religion layout end -->

                            <!-- blood_group layout start -->
                            @if (hasPermission('blood_group_read'))
                                <li class="sidebar-menu-item {{ set_menu(['blood-groups*']) }}">
                                    <a
                                        href="{{ route('blood-groups.index') }}">{{ ___('settings.blood_groups') }}</a>
                                </li>
                            @endif
                            <!-- blood_group layout end -->

                            <!-- session layout start -->
                            @if (hasPermission('session_read'))
                                <li class="sidebar-menu-item {{ set_menu(['sessions*']) }}">
                                    <a href="{{ route('sessions.index') }}">{{ ___('settings.sessions') }}</a>
                                </li>
                            @endif
                            <!-- session layout end -->
                            @if(config('app.app_ver') > 2.0)
                                @if(hasPermission('tax_setup'))
                                    <li class="sidebar-menu-item {{ set_menu(['tax*']) }}">
                                        <a href="{{ route('taxes.index') }}">{{ ___('settings.tax setup') }}</a>
                                    </li>
                                @endif
                                @endif
                        </ul>
                        <!-- second layer child menu list end  -->
                    </li>
                @endif
                <!-- Settings layout end -->


                <!-- Components Layout End -->
            </ul>
            <!-- parent menu list end  -->


        </div>


    </div>
</aside>
