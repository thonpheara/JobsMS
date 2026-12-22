@php
    $user = Auth::user();
    $role = $user?->role ?? 'student';

    $roleLabel = match($role) {
        'admin' => 'Administrator',
        'company' => 'Company',
        default => 'Student',
    };

    $activeClass = 'bg-[#059669] text-white font-semibold shadow-xs';
    $inactiveClass = 'text-gray-700 hover:text-[#111827] hover:bg-gray-200/70 font-medium transition-all';
@endphp

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-50 w-68 bg-[#F3F4F6] border-r border-[#E5E7EB] flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 shadow-sm text-[#111827]">
    
    <!-- Brand Logo -->
    <div class="h-16 px-6 flex items-center justify-between border-b border-[#E5E7EB] bg-white/60">
        <a href="/" class="flex items-center gap-2.5 group">
            <div class="w-10 h-10 rounded-xl bg-[#059669] flex items-center justify-center text-white shadow-xs group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-briefcase w-5 h-5 text-base font-bold"></i>
            </div>
            <div>
                <span class="text-lg font-extrabold tracking-tight text-[#111827] flex items-center">
                    Job<span class="text-[#059669]">MS</span>
                </span>
                <span class="block text-[10px] font-semibold text-gray-500 tracking-wider uppercase">Management System</span>
            </div>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden text-gray-500 hover:text-[#111827] p-1.5 rounded-lg hover:bg-gray-200 transition-colors">
            <i class="fa-solid fa-xmark w-5 h-5"></i>
        </button>
    </div>

    <!-- Active User Role Indicator -->
    <div class="px-5 py-3 border-b border-[#E5E7EB] bg-white/30">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-gray-500">Workspace</span>
            <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-[#D1FAE5] text-[#065F46] border border-[#A7F3D0]">
                {{ $roleLabel }}
            </span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="flex-1 px-3 py-4 space-y-1.5 overflow-y-auto">
        @if ($role === 'student')
            @php
                $studentProfileId = $user->studentProfile?->id;
                $pendingStudentInterviews = $studentProfileId
                    ? \App\Models\Interview::whereHas('application', fn ($q) => $q->where('student_profile_id', $studentProfileId))
                        ->where('status', 'scheduled')
                        ->where('confirmed_by_student', false)
                        ->count()
                    : 0;
            @endphp
            <!-- Student Navigation -->
            <a href="{{ route('student.dashboard') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('student.dashboard') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-house w-4.5 h-4.5"></i>
                Dashboard
            </a>
            <a href="{{ route('student.posts.index') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('student.posts.*') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-briefcase w-4.5 h-4.5"></i>
                Browse Jobs
            </a>
            <a href="{{ route('student.applications.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('student.applications.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-file-circle-check w-4.5 h-4.5"></i>
                    <span>My Applications</span>
                </div>
                @if($pendingStudentInterviews > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-indigo-600 text-white" title="{{ $pendingStudentInterviews }} interview invitation(s) awaiting confirmation">
                        {{ $pendingStudentInterviews }}
                    </span>
                @endif
            </a>
            <a href="{{ route('student.bookmarks.index') }}"
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('student.bookmarks.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-heart w-4.5 h-4.5"></i>
                    <span>Saved Jobs</span>
                </div>
                @php $savedCount = Auth::user()->studentProfile?->bookmarks()->count() ?? 0; @endphp
                @if($savedCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('student.bookmarks.*') ? 'bg-[#D1FAE5] text-[#065F46]' : 'bg-rose-500 text-white' }}">
                        {{ $savedCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('student.messages.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('student.messages.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-comment w-4.5 h-4.5"></i>
                    <span>Direct Messages</span>
                </div>
                @php $unread = $user->unreadMessagesCount(); @endphp
                @if($unread > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('student.messages.*') ? 'bg-[#D1FAE5] text-[#065F46]' : 'bg-[#059669] text-white' }}">
                        {{ $unread }}
                    </span>
                @endif
            </a>
            <a href="{{ route('student.profile') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('student.profile*') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-user-graduate w-4.5 h-4.5"></i>
                Profile
            </a>

        @elseif ($role === 'company')
            @php
                $companyProfile = $user->companyProfile;
                $companyProfileId = $companyProfile?->id;
                $verificationStatus = $companyProfile?->verification_status ?? 'pending';

                $pendingPostsCount = $companyProfileId
                    ? \App\Models\InternshipPost::where('company_profile_id', $companyProfileId)
                        ->where('status', 'pending_approval')
                        ->count()
                    : 0;

                $rejectedPostsCount = $companyProfileId
                    ? \App\Models\InternshipPost::where('company_profile_id', $companyProfileId)
                        ->where('status', 'rejected')
                        ->count()
                    : 0;

                $newApplicantsCount = $companyProfileId
                    ? \App\Models\Application::whereHas('internshipPost', fn ($q) => $q->where('company_profile_id', $companyProfileId))
                        ->where('status', 'pending')
                        ->count()
                    : 0;

                $rescheduleInterviewsCount = $companyProfileId
                    ? \App\Models\Interview::whereHas('application.internshipPost', fn ($q) => $q->where('company_profile_id', $companyProfileId))
                        ->where('status', 'reschedule_requested')
                        ->count()
                    : 0;
            @endphp
            <!-- Company Navigation -->
            <a href="{{ route('company.dashboard') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.dashboard') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-house w-4.5 h-4.5"></i>
                Dashboard
            </a>
            <a href="{{ route('company.posts.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.posts.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-file-circle-plus w-4.5 h-4.5"></i>
                    <span>Jobs</span>
                </div>
                @if($rejectedPostsCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white" title="{{ $rejectedPostsCount }} rejected post(s) need attention">
                        {{ $rejectedPostsCount }}
                    </span>
                @elseif($pendingPostsCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white" title="{{ $pendingPostsCount }} post(s) awaiting admin approval">
                        {{ $pendingPostsCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('company.applicants.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.applicants.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-users w-4.5 h-4.5"></i>
                    <span>Applicants</span>
                </div>
                @if($newApplicantsCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('company.applicants.*') ? 'bg-[#D1FAE5] text-[#065F46]' : 'bg-[#059669] text-white' }}" title="{{ $newApplicantsCount }} new applicant(s) pending review">
                        {{ $newApplicantsCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('company.interviews.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.interviews.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-calendar-check w-4.5 h-4.5"></i>
                    <span>Interviews</span>
                </div>
                @if($rescheduleInterviewsCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white" title="{{ $rescheduleInterviewsCount }} reschedule request(s)">
                        {{ $rescheduleInterviewsCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('company.messages.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.messages.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-comment w-4.5 h-4.5"></i>
                    <span>Messages</span>
                </div>
                @php $unread = $user->unreadMessagesCount(); @endphp
                @if($unread > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('company.messages.*') ? 'bg-[#D1FAE5] text-[#065F46]' : 'bg-[#059669] text-white' }}">
                        {{ $unread }}
                    </span>
                @endif
            </a>
            <a href="{{ route('company.reports.index') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.reports.*') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-file-invoice w-4.5 h-4.5"></i>
                <span>Reports</span>
            </a>
            <a href="{{ route('company.profile') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('company.profile') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-city w-4.5 h-4.5"></i>
                    <span>Profile</span>
                </div>
                @if($verificationStatus === 'verified')
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('company.profile') ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}" title="Verified by University Admin">
                        <i class="fa-solid fa-circle-check text-[9px]"></i> Verified
                    </span>
                @elseif($verificationStatus === 'rejected')
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white" title="Verification rejected — click to review">
                        Rejected
                    </span>
                @else
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200" title="Awaiting University Admin verification">
                        Pending
                    </span>
                @endif
            </a>

        @else
            @php
                $pendingCompaniesCount = \App\Models\CompanyProfile::where('verification_status', 'pending')->count();
                $pendingModerationPostsCount = \App\Models\InternshipPost::where('status', 'pending_approval')->count();
            @endphp
            <!-- Admin Navigation -->
            <a href="{{ route('admin.dashboard') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('admin.dashboard') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-house w-4.5 h-4.5"></i>
                Dashboard
            </a>
            <a href="{{ route('admin.companies.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('admin.companies.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-building-circle-check w-4.5 h-4.5"></i>
                    <span>Companies</span>
                </div>
                @if($pendingCompaniesCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('admin.companies.*') ? 'bg-white text-[#065F46]' : 'bg-amber-500 text-white' }}" title="{{ $pendingCompaniesCount }} company profile(s) awaiting verification">
                        {{ $pendingCompaniesCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('admin.approvals.index') }}" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('admin.approvals.*') ? $activeClass : $inactiveClass }}">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-square-check w-4.5 h-4.5"></i>
                    <span>Job Posts</span>
                </div>
                @if($pendingModerationPostsCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('admin.approvals.*') ? 'bg-white text-[#065F46]' : 'bg-amber-500 text-white' }}" title="{{ $pendingModerationPostsCount }} job post(s) awaiting moderation">
                        {{ $pendingModerationPostsCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('admin.users.index') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('admin.users.*') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-users-gear w-4.5 h-4.5"></i>
                Users
            </a>
            <!-- Admin Reports Dropdown -->
            <div x-data="{ open: {{ request()->routeIs('admin.reports.*') ? 'true' : 'false' }} }" class="space-y-1">
                <button type="button"
                        @click="open = !open"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm cursor-pointer {{ request()->routeIs('admin.reports.*') ? $activeClass : $inactiveClass }}">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-file-invoice w-4.5 h-4.5"></i>
                        <span>Reports</span>
                    </div>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="open"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pl-4 space-y-1"
                     style="{{ request()->routeIs('admin.reports.*') ? '' : 'display: none;' }}">
                    <a href="{{ route('admin.reports.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('admin.reports.index') || request()->routeIs('admin.reports.print') || request()->routeIs('admin.reports.exportCsv') ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}">
                        <i class="fa-solid fa-chart-pie w-3.5 h-3.5"></i>
                        <span>Placement Report</span>
                    </a>
                    <a href="{{ route('admin.reports.jobs') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('admin.reports.jobs*') ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}">
                        <i class="fa-solid fa-briefcase w-3.5 h-3.5"></i>
                        <span>Job Posts Report</span>
                    </a>
                    <a href="{{ route('admin.reports.users') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all {{ request()->routeIs('admin.reports.users*') ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' }}">
                        <i class="fa-solid fa-users w-3.5 h-3.5"></i>
                        <span>Users Report</span>
                    </a>
                </div>
            </div>
            <a href="{{ route('admin.backups.index') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('admin.backups.*') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-database w-4.5 h-4.5"></i>
                Backups
            </a>
            <a href="{{ route('admin.profile') }}" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm {{ request()->routeIs('admin.profile*') ? $activeClass : $inactiveClass }}">
                <i class="fa-solid fa-user-shield w-4.5 h-4.5"></i>
                Profile
            </a>
        @endif
    </nav>

    <!-- Bottom User Section & Logout -->
    <div class="p-3 border-t border-[#E5E7EB] bg-white/50">
        <div class="p-2 rounded-xl bg-white border border-[#E5E7EB] shadow-xs flex items-center justify-between">
            @php
                $profileRoute = match($role) {
                    'student' => route('student.profile'),
                    'company' => route('company.profile'),
                    'admin'   => route('admin.profile'),
                    default => null,
                };
                $displayName = $user->display_name;
                $hasAvatar = $user->has_avatar;
                $avatarUrl = $user->avatar_url;
                $initials = $user->initials;
            @endphp
            @if($profileRoute)
                <a href="{{ $profileRoute }}" title="View Profile" class="flex items-center gap-2.5 min-w-0 flex-1 hover:opacity-80 transition-opacity">
                    @if($hasAvatar && $avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200 shadow-xs">
                    @else
                        <div class="w-8 h-8 rounded-full bg-[#059669] text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs">
                            {{ $initials }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[#111827] truncate" title="{{ $displayName }}">{{ $displayName }}</p>
                        <p class="text-[11px] text-gray-500 truncate" title="{{ $user->email }}">{{ $user->email }}</p>
                    </div>
                </a>
            @else
                <div class="flex items-center gap-2.5 min-w-0">
                    @if($hasAvatar && $avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200 shadow-xs">
                    @else
                        <div class="w-8 h-8 rounded-full bg-[#059669] text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs">
                            {{ $initials }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[#111827] truncate" title="{{ $displayName }}">{{ $displayName }}</p>
                        <p class="text-[11px] text-gray-500 truncate" title="{{ $user->email }}">{{ $user->email }}</p>
                    </div>
                </div>
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" title="Sign out" class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                    <i class="fa-solid fa-right-from-bracket w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
