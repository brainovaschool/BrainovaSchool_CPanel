@php($canLaunchAssessment = env('ASSESSMENT_SYSTEM_AUTH_SECRET') && assessmentSystemRoleAllowed((int) auth()->user()?->role_id))
@php($canManageAssessment = hasPermission('assessment_manage'))
@php($canManageSlotsAndLeads = $canManageAssessment || $canLaunchAssessment)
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
            @endif
            @if ($canManageSlotsAndLeads)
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
