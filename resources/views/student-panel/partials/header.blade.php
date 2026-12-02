<style>
    /* Notification bell — same markup/behaviour as backend.partials.header,
       duplicated here because student-panel has its own header partial and
       this stylesheet isn't shared between them. */
    .notification_wrapper .notification_items {
        -webkit-transition: 0.3s;
        transition: 0.3s;
        position: absolute;
        top: 50px;
        right: 0;
        width: 300px;
        border-radius: 10px;
        z-index: 121;
        background: #f6f8ff;
        -webkit-box-shadow: 0 0 10px 3px rgba(0, 0, 0, 0.05);
        box-shadow: 0 0 10px 3px rgba(0, 0, 0, 0.05);
        -webkit-transform: translateY(10px) translateX(50%);
        transform: translateY(10px) translateX(50%);
        opacity: 0;
        visibility: hidden;
    }
    .notification_wrapper .notification_items .notification_header {
        padding: 20px;
        background-color: #2B2D35;
        border-radius: 10px 10px 0 0;
    }
    .notification_wrapper .notification_items .notification_header h3 {
        font-size: 18px;
        font-weight: 700;
        color: #fff;
    }
    .notification_wrapper .notification_items .notification_body {
        padding: 20px;
        overflow: auto;
        max-height: 350px;
        border-radius: 0 0 10px 10px;
    }
    .notification_wrapper .notification_items .notification_body .notification_item {
        grid-gap: 10px;
        padding: 8px;
        border-radius: 8px;
        transition: background-color .2s;
    }
    .notification_wrapper .notification_items .notification_body .notification_item.is-unread {
        background-color: #eef1ff;
    }
    .notification_wrapper .notification_items .notification_body .notification_item.is-unread .notification_item_content h6 {
        font-weight: 700;
    }
    .notification_wrapper .notification_items .notification_body .notification_item.is-unread::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #7367f0;
        flex-shrink: 0;
        margin-right: 2px;
    }
    .notification_wrapper .notification_items .notification_body .notification_item.is-read {
        opacity: .55;
    }
    .notification_wrapper .notification_items .notification_body .notification_item .icon {
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
        color: #fff;
        background-color: #7367f0;
        border-radius: 0.475rem;
        flex-shrink: 0;
        width: 35px;
        height: 35px;
    }
    .notification_wrapper .notification_items .notification_body .notification_item .notification_item_content h6 {
        font-size: 14px;
        color: #000;
        margin-bottom: 2px;
    }
    .notification_wrapper .notification_items .notification_body .notification_item .notification_item_content p {
        font-size: 12px;
        color: #555;
        margin-bottom: 0;
    }
    .notification_wrapper .notification_items .notification_body .notification_item .notification_item_content .notification_time {
        background-color: #f9f9f9;
        font-size: 11px;
        padding: 2px 8px;
        border-radius: 4px;
        white-space: nowrap;
    }
    .notification_wrapper:hover .notification_items {
        opacity: 1;
        visibility: visible;
        -webkit-transform: translateY(0px) translateX(50%);
        transform: translateY(0px) translateX(50%);
    }
    .notification_counter {
        position: absolute;
        top: -8px;
        right: -4px;
        color: #fff;
        background: red;
        border-radius: 50%;
        width: 16px;
        height: 16px;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>
<header class="header">
    <button class="close-toggle sidebar-toggle p-0">
        <img src="{{ asset('backend') }}/assets/images/icons/hammenu-2.svg" alt="" />
    </button>
    <div class="spacing-icon">
        <div class="header-search tab-none">
            <div class="search-icon">
                <i class="las la-search"></i>
            </div>
            <input class="search-field ot_input" id="search_field" type="text"
                placeholder="{{ ___('common.search_page') }}" onkeyup="searchStudentMenu()">
            <div id="autoCompleteData" class="d-none">
                <ul class="search_suggestion">

                </ul>
            </div>
        </div>

        <div class="header-controls">

            <div class="header-control-item">
                @include('backend.partials.header-theme-colors')
            </div>
            <div class="header-control-item">
                <div class="dropdown theme_dropdown ">
                    <button id="button" class="btn "><i class="lar la-sun"></i></button>
                </div>
            </div>
            <div class="header-control-item">
                <div class="item-content dropdown md-none">
                    <button class="mt-0" onclick="javascript:toggleFullScreen()">
                        <img class="icon" src="{{ global_asset('backend/assets/images/icons/full-screen.svg') }}" alt="check in" />
                    </button>
                </div>
            </div>







            {{-- Start attendance --}}
            <div class="header-control-item">
                <button class="mt-0 attendance_btn p-0" data-bs-toggle="modal" data-bs-target="#lead-modal">
                    <span><i class="las la-sign-in-alt"></i> </span>
                </button>
            </div>

            <div class="modal fade lead-modal" id="lead-modal"  aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content data">
                        <div class="modal-header modal-header-image mb-3">
                            <h5 class="modal-title text-white">{{ ___('common.Attendance') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                                <i class="las la-times" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row pb-4 text-align-center">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <div class="timer-field pt-2 pb-2">
                                            <h1 class="text-center">
                                            <div class="clock company_name_clock fs-16 clock" id="clock"
                                                onload="currentTime()">{{ ___('common.00:00:00') }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group w-100 mx-auto mb-3">
                                        <label class="form-label float-left">{{ ___('common.Message / Reason') }}</label>
                                        <textarea type="text" name="reason" id="reason" rows="3" class="form-control mt-0 ot_input">{{ old('reason') }}</textarea>
                                        <small class="error_show_reason text-left text-danger">

                                        </small>
                                    </div>
                                    <div class="form-group button-hold-container">
                                        <button class="button-hold" id="button-hold">
                                            <div>
                                                <svg class="progress" viewBox="0 0 32 32">
                                                    <circle r="8" cx="16" cy="16" />
                                                </svg>
                                                <svg class="tick" viewBox="0 0 32 32">
                                                    <polyline points="18,7 11,16 6,12" />
                                                </svg>
                                            </div>
                                        </button>
                                    </div>
                                    <input type="hidden" id="form_url" value="{{ route('student-panel-attendance.attendance') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- End attendance --}}

            <div class="header-control-item">
                <div class="notification_wrapper position-relative d-none d-xl-flex">
                    <a href="#" class="search-home">
                        <i class="las la-bell fs_25"></i>
                        @if(($unreadNotificationsCount ?? 0) > 0)
                            <span class="notification_counter">{{ $unreadNotificationsCount }}</span>
                        @endif
                    </a>
                    <div class="notification_items">
                        <div class="notification_header d-flex align-items-center justify-content-between">
                            <h3 class="mb-0">{{ ___('common.Notifications') }}</h3>
                            @if (collect($notifications ?? [])->contains('is_read', 1))
                                <form action="{{ route('notifications.clear-read') }}" method="post" onsubmit="return confirm('Clear all read notifications?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm p-0" style="color:#c9cbe0; font-size:12px; text-decoration:underline; background:transparent; border:0;">Clear read</button>
                                </form>
                            @endif
                        </div>
                        <div class="notification_body d-flex flex-column gap-2">
                            @forelse ($notifications ?? [] as $notification)
                                <a href="{{ route('viewNotification', $notification->id) }}"
                                   class="notification_item d-flex align-items-center {{ $notification->is_read ? 'is-read' : 'is-unread' }}">
                                    <div class="icon">
                                        <i class="fas fa-bell"></i>
                                    </div>
                                    <div class="notification_item_content flex-fill d-flex align-items-center">
                                        <div class="notification_item_content_left flex-fill">
                                            <h6>{{ $notification->title }}</h6>
                                            <p>{{ $notification->message }}</p>
                                        </div>
                                        <span class="notification_time">{{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}</span>
                                    </div>
                                </a>
                            @empty
                                <p class="text-center mb-0" style="color:#999; font-size:13px;">No notifications yet</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="header-control-item">
                <div class="item-content">
                    <button class="profile-navigate mt-0 p-0" type="button" id="profile_expand" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <div class="profile-photo user-card">
                            <img src="{{ @globalAsset(Auth::user()->upload->path, '40X40.webp') }}" alt="{{ Auth::user()->name }}">
                        </div>
                        <div class="profile-info md-none">
                            <h6>{{ Auth::user()->name }}</h6>
                            <p>{{ @Auth::user()->role->name }}</p>
                        </div>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end profile-expand-dropdown top-navbar-dropdown-menu ot-card"
                        aria-labelledby="profile_expand">
                        <div class="profile-expand-container">
                            <div class="profile-expand-list d-flex flex-column">
                                <a class="profile-expand-item {{ set_menu(['student-panel.profile'], 'active') }}"
                                    href="{{ route('student-panel.profile') }}">
                                    <span>{{ ___('common.profile') }}</span>
                                </a>
                                <a class="profile-expand-item {{ set_menu(['student-panel.password-update'], 'active') }}"
                                    href="{{ route('student-panel.password-update') }}">
                                    <span>{{ ___('common.update_password') }}</span>
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="profile-expand-item">
                                        <span>
                                            {{ ___('common.logout') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</header>


