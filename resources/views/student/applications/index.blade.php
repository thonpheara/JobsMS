<x-layout>
    <div class="flex flex-col space-y-4"
         x-data="{
             // Withdraw Modal State
             withdrawModalOpen: false,
             withdrawUrl: '',
             jobTitle: '',
             companyName: '',
             submitting: false,
             openWithdrawModal(url, jobTitle, companyName) {
                 this.withdrawUrl = url;
                 this.jobTitle = jobTitle;
                 this.companyName = companyName;
                 this.submitting = false;
                 this.withdrawModalOpen = true;
             },

             // Feature 2.4: Interview Reschedule Modal State
             rescheduleModalOpen: false,
             rescheduleUrl: '',
             rescheduleJobTitle: '',
             rescheduleCompanyName: '',
             rescheduleReason: '',
             rescheduleSubmitting: false,
             openRescheduleModal(url, jobTitle, companyName) {
                 this.rescheduleUrl = url;
                 this.rescheduleJobTitle = jobTitle;
                 this.rescheduleCompanyName = companyName;
                 this.rescheduleReason = '';
                 this.rescheduleSubmitting = false;
                 this.rescheduleModalOpen = true;
             },

             // Offer Acceptance Workflow: Decline Offer Modal State
             declineOfferModalOpen: false,
             declineOfferUrl: '',
             declineOfferJobTitle: '',
             declineOfferCompanyName: '',
             declineOfferReason: '',
             declineOfferSubmitting: false,
             openDeclineOfferModal(url, jobTitle, companyName) {
                 this.declineOfferUrl = url;
                 this.declineOfferJobTitle = jobTitle;
                 this.declineOfferCompanyName = companyName;
                 this.declineOfferReason = '';
                 this.declineOfferSubmitting = false;
                 this.declineOfferModalOpen = true;
             },

             // Feature 1.8: Detail Modal State (Cover Letter & Resume Preview)
             detailModalOpen: false,
             detailTab: 'letter',
             copied: false,
             detailApp: {
                 id: null,
                 jobTitle: '',
                 companyName: '',
                 companyLogo: '',
                 companyInitials: '',
                 hasLogo: false,
                 location: '',
                 status: '',
                 appliedAt: '',
                 appliedHuman: '',
                 coverLetter: '',
                 companyNotes: '',
                 hasResume: false,
                 resumeName: '',
                 resumePreviewUrl: '',
                 resumeDownloadUrl: '',
                 isPdfOrImage: false,
                 jobUrl: ''
             },
             openDetailModal(data) {
                 this.detailApp = { ...data };
                 this.detailTab = 'letter';
                 this.copied = false;
                 this.detailModalOpen = true;
             },
             copyCoverLetter() {
                 if (!this.detailApp.coverLetter) return;
                 navigator.clipboard.writeText(this.detailApp.coverLetter);
                 this.copied = true;
                 setTimeout(() => { this.copied = false; }, 2000);
             }
         }">

        {{-- ─── Page Header ─── --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shrink-0">
            <div>
                <h2 class="text-2xl font-black tracking-tight text-slate-900">My Applications</h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                    Track real-time status updates, respond to interviews, and review submitted resumes.
                </p>
            </div>
            <a href="{{ route('student.posts.index') }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700
                      transition-colors inline-flex items-center gap-1.5 shadow-xs self-start sm:self-auto shrink-0">
                <i class="fa-solid fa-plus w-4 h-4"></i>
                <span>Explore Open Roles</span>
            </a>
        </div>

        {{-- ─── Filter Tabs & Search Bar ─── --}}
        @php
            $activeTab = request('tab', 'all');
            $searchQuery = request('search', '');
            $counts = $tabCounts ?? [
                'all' => $applications->total(),
                'in_review' => 0,
                'interviews' => 0,
                'action_needed' => 0,
                'accepted' => 0,
                'closed' => 0,
            ];
            $tabs = [
                'all'           => ['label' => 'All', 'count' => $counts['all']],
                'in_review'     => ['label' => 'In Review', 'count' => $counts['in_review']],
                'interviews'    => ['label' => 'Interviews', 'count' => $counts['interviews']],
                'action_needed' => ['label' => 'Action Needed', 'count' => $counts['action_needed'], 'highlight' => true],
                'accepted'      => ['label' => 'Accepted', 'count' => $counts['accepted']],
                'closed'        => ['label' => 'Rejected / Withdrawn', 'count' => $counts['closed']],
            ];
        @endphp
        <div class="p-3 sm:p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0 text-xs">
                @foreach ($tabs as $key => $t)
                    @php
                        $isCurrent = $activeTab === $key;
                        $isHighlight = !empty($t['highlight']) && $t['count'] > 0;
                    @endphp
                    <a href="{{ route('student.applications.index', array_filter(['tab' => $key === 'all' ? null : $key, 'search' => $searchQuery ?: null])) }}"
                       class="px-3 py-1.5 rounded-xl font-semibold whitespace-nowrap inline-flex items-center gap-1.5 border transition-colors {{ $isCurrent ? 'bg-[#059669] text-white border-[#059669] shadow-xs' : ($isHighlight ? 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100' : 'bg-slate-50 text-slate-600 border-slate-200/70 hover:bg-slate-100 hover:text-slate-900') }}">
                        <span>{{ $t['label'] }}</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $isCurrent ? 'bg-white/20 text-white' : ($isHighlight ? 'bg-indigo-600 text-white' : 'bg-slate-200/80 text-slate-700') }}">
                            {{ $t['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form action="{{ route('student.applications.index') }}" method="GET" class="flex items-center gap-2 shrink-0 w-full lg:w-72">
                @if ($activeTab !== 'all')
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                @endif
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text"
                           name="search"
                           value="{{ $searchQuery }}"
                           placeholder="Search role or company..."
                           class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] transition-all">
                </div>
                @if ($searchQuery !== '')
                    <a href="{{ route('student.applications.index', $activeTab !== 'all' ? ['tab' => $activeTab] : []) }}"
                       class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition-colors">
                        Clear
                    </a>
                @endif
            </form>
        </div>

        {{-- ─── Applications Container ─── --}}
        <div class="flex flex-col rounded-3xl bg-white border border-slate-200/80 shadow-xs">

            @if ($applications->isNotEmpty())

                {{-- Card list --}}
                <div class="p-4 sm:p-5 space-y-3.5">
                    @foreach ($applications as $app)
                        @php
                            $appComp    = $app->internshipPost->companyProfile;
                            $appLogo    = $appComp->logo_url;
                            $appHasLogo = $appComp->has_logo;
                            $appInitials= $appComp->initials;

                            $appResumePath = $app->getEffectiveResumePath();
                            $resumeExists  = $appResumePath &&
                                            (Storage::disk('local')->exists($appResumePath) ||
                                             Storage::disk('public')->exists($appResumePath));

                            $isRejected  = strtolower($app->status) === 'rejected';
                            $isOffered   = strtolower($app->status) === 'offered';
                            $isAccepted  = strtolower($app->status) === 'accepted';
                            $isDeclined  = strtolower($app->status) === 'declined';
                            $isWithdrawn = strtolower($app->status) === 'withdrawn';
                            $canWithdraw = $app->canBeWithdrawn();
                        @endphp

                        {{-- ─── Application Card ─── --}}
                        <div @class([
                                'group relative rounded-2xl border bg-white p-4 sm:p-5 transition-all duration-200 hover:shadow-md',
                                'border-indigo-300 bg-indigo-50/25 hover:border-indigo-400'       => $isOffered,
                                'border-emerald-200 bg-emerald-50/30 hover:border-emerald-400/60' => $isAccepted,
                                'border-rose-200 bg-rose-50/20 hover:border-rose-300'             => $isRejected || $isDeclined,
                                'border-slate-200/60 bg-slate-50/40 opacity-75'                   => $isWithdrawn,
                                'border-slate-200/80 hover:border-emerald-300/60'                 => !$isOffered && !$isAccepted && !$isRejected && !$isDeclined && !$isWithdrawn,
                            ])>

                            {{-- Accepted / Offer ribbon --}}
                            @if ($isOffered)
                                <div class="absolute top-3 right-3 inline-flex items-center gap-1 px-2.5 py-1
                                            rounded-full bg-indigo-600 text-white text-[10px] font-bold shadow-xs">
                                    <i class="fa-solid fa-envelope-open-text text-[9px]"></i>
                                    <span>Offer Received</span>
                                </div>
                            @elseif ($isAccepted)
                                <div class="absolute top-3 right-3 inline-flex items-center gap-1 px-2.5 py-1
                                            rounded-full bg-emerald-600 text-white text-[10px] font-bold shadow-xs">
                                    <i class="fa-solid fa-trophy text-[9px]"></i>
                                    <span>Offer Accepted</span>
                                </div>
                            @elseif ($isDeclined)
                                <div class="absolute top-3 right-3 inline-flex items-center gap-1 px-2.5 py-1
                                            rounded-full bg-rose-100 text-rose-800 text-[10px] font-bold">
                                    <i class="fa-solid fa-handshake-slash text-[9px]"></i>
                                    <span>Offer Declined</span>
                                </div>
                            @elseif ($isWithdrawn)
                                <div class="absolute top-3 right-3 inline-flex items-center gap-1 px-2.5 py-1
                                            rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold">
                                    <i class="fa-solid fa-ban text-[9px]"></i>
                                    <span>Withdrawn</span>
                                </div>
                            @endif

                            {{-- ── Top Row: Company + Role info ── --}}
                            <div class="flex items-start gap-3 mb-4">

                                {{-- Company Logo / Initials --}}
                                @if ($appHasLogo && $appLogo)
                                    <a href="{{ route('student.companies.show', $appComp) }}" title="View {{ $appComp->company_name }} profile" class="shrink-0 mt-0.5">
                                        <img src="{{ $appLogo }}" alt="{{ $appComp->company_name }}"
                                             class="w-11 h-11 rounded-xl object-cover border border-slate-200 shadow-xs hover:opacity-90 transition-opacity">
                                    </a>
                                @else
                                    <a href="{{ route('student.companies.show', $appComp) }}" title="View {{ $appComp->company_name }} profile"
                                       class="w-11 h-11 rounded-xl bg-teal-700 text-white flex items-center
                                              justify-center font-bold text-sm shrink-0 shadow-xs mt-0.5 hover:bg-teal-800 transition-colors">
                                        {{ $appInitials }}
                                    </a>
                                @endif

                                {{-- Role & Company name --}}
                                <div class="min-w-0 flex-1 pr-2">
                                    <h3 class="font-extrabold text-slate-900 text-sm sm:text-base leading-tight truncate"
                                        title="{{ $app->internshipPost->title }}">
                                        {{ $app->internshipPost->title }}
                                    </h3>
                                    <p class="text-xs text-slate-500 font-semibold mt-0.5 flex items-center gap-1.5 flex-wrap">
                                        <i class="fa-solid fa-city text-slate-300 text-[10px]"></i>
                                        <a href="{{ route('student.companies.show', $appComp) }}"
                                           class="hover:text-emerald-600 hover:underline transition-colors font-medium text-slate-700">
                                            {{ $appComp->company_name }}
                                        </a>
                                        <span class="text-slate-300">•</span>
                                        <span>{{ $app->internshipPost->location }}</span>
                                    </p>

                                    {{-- Applied date + Opportunity Type + Work Mode + Resume badge --}}
                                    @php
                                        $oppLabel = match($app->internshipPost->opportunity_type ?? 'internship') {
                                            'full_time' => 'Full-Time',
                                            'part_time' => 'Part-Time',
                                            'contract'  => 'Contract',
                                            default     => 'Internship',
                                        };
                                        $workModeLabel = match($app->internshipPost->type ?? 'on_site') {
                                            'remote' => 'Remote',
                                            'hybrid' => 'Hybrid',
                                            default  => 'On-Site',
                                        };
                                    @endphp
                                    <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold">
                                            <i class="fa-solid fa-briefcase text-[9px] text-slate-500"></i>
                                            {{ $oppLabel }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 text-[10px] font-semibold">
                                            {{ $workModeLabel }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-medium">
                                            <i class="fa-regular fa-calendar text-[10px]"></i>
                                            Applied {{ \Carbon\Carbon::parse($app->applied_at)->format('M d, Y') }}
                                            <span class="text-slate-300">·</span>
                                            {{ \Carbon\Carbon::parse($app->applied_at)->diffForHumans() }}
                                        </span>
                                        @if ($resumeExists)
                                            <span class="inline-flex items-center gap-1 text-[11px] text-emerald-700 font-semibold
                                                         bg-emerald-50 border border-emerald-200/70 px-1.5 py-0.5 rounded-lg">
                                                <i class="fa-solid fa-file-circle-check text-[10px]"></i>
                                                <span class="truncate max-w-[120px]">{{ basename($appResumePath) }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- ── Progress Timeline ── --}}
                            <div class="mb-4 px-1">
                                <x-application-timeline :status="$app->status" />
                            </div>

                            {{-- ── Feature 2.4: Interview Invitation Card ── --}}
                            @if ($app->interview || $app->status === 'interviewed')
                                @php
                                    $interview = $app->interview;
                                    $ivStatus = $interview?->status ?? 'scheduled';
                                    $ivConfirmed = (bool) ($interview?->confirmed_by_student ?? false);
                                    $ivIsOnline = $interview ? $interview->isOnline() : false;
                                    $ivScheduledAtText = $interview?->scheduled_at
                                        ? $interview->scheduled_at->format('l, M d, Y \a\t g:i A')
                                        : ($app->reviewed_at ? $app->reviewed_at->format('l, M d, Y \a\t g:i A') : 'Scheduled by Host Company');
                                    $ivLocation = $interview?->location_or_link ?: ($app->internshipPost?->location ?? 'Company Office');
                                    $ivNotes = $interview?->notes ?? $app->company_notes;
                                    $ivConfirmRoute = $interview
                                        ? route('student.interviews.confirm', $interview)
                                        : route('student.applications.interview.confirm', $app);
                                    $ivRescheduleRoute = $interview
                                        ? route('student.interviews.reschedule', $interview)
                                        : route('student.applications.interview.reschedule', $app);
                                @endphp
                                <div class="mb-4 p-4 rounded-2xl border transition-all {{ $ivStatus === 'confirmed' || $ivConfirmed ? 'bg-emerald-50/70 border-emerald-200' : ($ivStatus === 'reschedule_requested' ? 'bg-amber-50/70 border-amber-200' : 'bg-indigo-50/70 border-indigo-200') }}">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div class="flex items-start gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-xs {{ $ivStatus === 'confirmed' || $ivConfirmed ? 'bg-emerald-600 text-white' : ($ivStatus === 'reschedule_requested' ? 'bg-amber-500 text-white' : 'bg-indigo-600 text-white') }}">
                                                <i class="fa-solid {{ $ivIsOnline ? 'fa-video' : 'fa-building' }} text-base"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs font-black uppercase tracking-wider text-slate-800">
                                                        Interview Invitation
                                                    </span>
                                                    @if ($ivStatus === 'confirmed' || $ivConfirmed)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                                                            <i class="fa-solid fa-circle-check text-[9px]"></i> Confirmed Attendance
                                                        </span>
                                                    @elseif ($ivStatus === 'reschedule_requested')
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">
                                                            <i class="fa-solid fa-clock-rotate-left text-[9px]"></i> Reschedule Requested
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-800">
                                                            <i class="fa-solid fa-clock text-[9px]"></i> Action Required
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="mt-1 text-xs font-bold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                                    <i class="fa-solid fa-calendar-day text-indigo-600"></i>
                                                    <span>{{ $ivScheduledAtText }}</span>
                                                    <span class="text-slate-300">•</span>
                                                    <span class="text-slate-600 font-semibold">{{ $ivIsOnline ? 'Online Video' : 'In-Person Office' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Action response buttons --}}
                                        @if ($ivStatus === 'scheduled' && !$ivConfirmed)
                                            <div class="flex items-center gap-2 shrink-0">
                                                <form action="{{ $ivConfirmRoute }}" method="POST">
                                                    @csrf
                                                    <button type="submit" 
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                                                        <i class="fa-solid fa-check text-[11px]"></i>
                                                        <span>Confirm</span>
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        @click="openRescheduleModal('{{ $ivRescheduleRoute }}', '{{ addslashes($app->internshipPost->title) }}', '{{ addslashes($appComp->company_name) }}')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                                                    <i class="fa-solid fa-clock-rotate-left text-[11px] text-amber-600"></i>
                                                    <span>Reschedule</span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Location or Link & Notes --}}
                                    <div class="mt-3 pt-3 border-t border-slate-200/60 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <div class="flex items-start gap-2 min-w-0">
                                            <span class="text-slate-400 font-semibold shrink-0">{{ $ivIsOnline ? 'Link:' : 'Location:' }}</span>
                                            @if ($ivIsOnline)
                                                <a href="{{ $ivLocation }}" target="_blank" class="text-indigo-600 hover:underline font-bold truncate flex items-center gap-1">
                                                    <span class="truncate">{{ $ivLocation }}</span>
                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] shrink-0"></i>
                                                </a>
                                            @else
                                                <span class="text-slate-700 font-medium break-words">{{ $ivLocation }}</span>
                                            @endif
                                        </div>
                                        @if ($ivNotes)
                                            <div class="flex items-start gap-2 sm:justify-end min-w-0">
                                                <span class="text-slate-400 font-semibold shrink-0">Notes:</span>
                                                <span class="text-slate-700 font-medium italic truncate max-w-xs" title="{{ $ivNotes }}">“{{ $ivNotes }}”</span>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($ivStatus === 'reschedule_requested' && $interview?->reschedule_reason)
                                        <div class="mt-2.5 p-2 rounded-xl bg-amber-100/70 border border-amber-200/90 text-[11px] text-amber-900">
                                            <strong class="font-bold">Your reschedule note:</strong> {{ $interview->reschedule_reason }}
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- ── Job Offer Card (Offer Acceptance Workflow) ── --}}
                            @if ($isOffered || ($isAccepted && $app->offer_sent_at) || $isDeclined)
                                @php
                                    $offerSalaryText = $app->offer_salary !== null
                                        ? '$' . number_format((float) $app->offer_salary, 0) . '/mo'
                                        : ($app->internshipPost->compensation_display ?? 'As discussed');
                                    $offerStartText = $app->offer_start_date
                                        ? $app->offer_start_date->format('M d, Y')
                                        : 'To be coordinated';
                                    $offerExpiryText = $app->offer_expires_at
                                        ? $app->offer_expires_at->format('M d, Y')
                                        : null;
                                @endphp
                                <div class="mb-4 p-4 rounded-2xl border transition-all {{ $isAccepted ? 'bg-emerald-50/70 border-emerald-200' : ($isDeclined ? 'bg-rose-50/70 border-rose-200' : 'bg-indigo-50/70 border-indigo-200') }}">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div class="flex items-start gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-xs {{ $isAccepted ? 'bg-emerald-600 text-white' : ($isDeclined ? 'bg-rose-600 text-white' : 'bg-indigo-600 text-white') }}">
                                                <i class="fa-solid {{ $isAccepted ? 'fa-handshake' : ($isDeclined ? 'fa-handshake-slash' : 'fa-envelope-open-text') }} text-base"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs font-black uppercase tracking-wider text-slate-800">
                                                        Official Job Offer
                                                    </span>
                                                    @if ($isAccepted)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                                                            <i class="fa-solid fa-circle-check text-[9px]"></i> Accepted
                                                        </span>
                                                    @elseif ($isDeclined)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800">
                                                            <i class="fa-solid fa-circle-xmark text-[9px]"></i> Declined
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-800">
                                                            <i class="fa-solid fa-clock text-[9px]"></i> Response Needed
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="mt-1.5 flex items-center gap-3 flex-wrap text-xs">
                                                    <span class="font-bold text-emerald-700">
                                                        <i class="fa-solid fa-money-bill-wave mr-1"></i>{{ $offerSalaryText }}
                                                    </span>
                                                    <span class="text-slate-300">•</span>
                                                    <span class="font-semibold text-slate-800">
                                                        <i class="fa-solid fa-calendar-check text-indigo-600 mr-1"></i>Start: {{ $offerStartText }}
                                                    </span>
                                                    @if ($offerExpiryText)
                                                        <span class="text-slate-300">•</span>
                                                        <span class="font-medium text-amber-700">
                                                            Respond by {{ $offerExpiryText }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        @if ($isOffered)
                                            <div class="flex items-center gap-2 shrink-0">
                                                <form action="{{ route('student.applications.offer.accept', $app) }}" method="POST">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                                                        <i class="fa-solid fa-check text-[11px]"></i>
                                                        <span>Accept Offer</span>
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        @click="openDeclineOfferModal('{{ route('student.applications.offer.decline', $app) }}', '{{ addslashes($app->internshipPost->title) }}', '{{ addslashes($appComp->company_name) }}')"
                                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 text-xs font-bold transition-all cursor-pointer">
                                                    <i class="fa-solid fa-xmark text-[11px]"></i>
                                                    <span>Decline</span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($app->offer_notes)
                                        <div class="mt-3 pt-2.5 border-t border-slate-200/60 text-xs text-slate-700 leading-relaxed">
                                            <span class="font-bold text-slate-500 uppercase text-[10px] tracking-wider block mb-0.5">Offer Terms &amp; Benefits</span>
                                            {{ $app->offer_notes }}
                                        </div>
                                    @endif

                                    @if ($isDeclined && $app->offer_decline_reason)
                                        <div class="mt-2.5 p-2 rounded-xl bg-rose-100/70 border border-rose-200 text-[11px] text-rose-900">
                                            <strong>Your decline reason:</strong> {{ $app->offer_decline_reason }}
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- ── Bottom Row: Recruiter Feedback + Actions ── --}}
                            <div class="flex items-end justify-between gap-3 pt-3.5 border-t border-slate-100 flex-wrap sm:flex-nowrap">

                                {{-- Recruiter Feedback --}}
                                <div class="flex items-start gap-2 min-w-0 flex-1">
                                    <div class="w-6 h-6 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-comment-dots text-[10px]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">
                                            Recruiter Feedback
                                        </p>
                                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-2"
                                           title="{{ $app->company_notes ?: 'Application under evaluation by recruitment team.' }}">
                                            {{ $app->company_notes ?: 'Application under evaluation by recruitment team.' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Action Buttons --}}
                                <div class="inline-flex items-center gap-1.5 shrink-0">
                                    {{-- Feature 1.8: View Application Details (Cover Letter & Resume Preview Modal) --}}
                                    <button type="button"
                                            @click="openDetailModal({
                                                id: {{ $app->id }},
                                                jobTitle: @js($app->internshipPost->title),
                                                companyName: @js($appComp->company_name),
                                                companyLogo: @js($appLogo ?? ''),
                                                companyInitials: @js($appInitials),
                                                hasLogo: @js($appHasLogo && $appLogo),
                                                location: @js($app->internshipPost->location),
                                                status: @js($app->status),
                                                appliedAt: @js(\Carbon\Carbon::parse($app->applied_at)->format('M d, Y')),
                                                appliedHuman: @js(\Carbon\Carbon::parse($app->applied_at)->diffForHumans()),
                                                coverLetter: @js($app->cover_letter ?? ''),
                                                companyNotes: @js($app->company_notes ?? ''),
                                                hasResume: @js($resumeExists),
                                                resumeName: @js($resumeExists ? basename($appResumePath) : ''),
                                                resumePreviewUrl: @js($resumeExists ? route('student.resume.preview', ['application_id' => $app->id]) : ''),
                                                resumeDownloadUrl: @js($resumeExists ? route('student.resume.preview', ['application_id' => $app->id, 'download' => 1]) : ''),
                                                isPdfOrImage: @js($resumeExists && in_array(strtolower(pathinfo(basename($appResumePath), PATHINFO_EXTENSION)), ['pdf', 'png', 'jpg', 'jpeg'])),
                                                jobUrl: @js(route('student.posts.show', $app->internshipPost))
                                            })"
                                            class="px-2.5 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 text-xs font-bold inline-flex items-center gap-1.5 transition-all shadow-2xs cursor-pointer"
                                            title="View Application Details (Cover Letter & Resume)">
                                        <i class="fa-solid fa-eye text-[11px]"></i>
                                        <span>View</span>
                                    </button>

                                    {{-- Feature 1.5: Withdraw Application Button (pending / applied only) --}}
                                    @if ($canWithdraw)
                                        <button type="button"
                                                @click="openWithdrawModal('{{ route('student.applications.withdraw', $app) }}', '{{ addslashes($app->internshipPost->title) }}', '{{ addslashes($appComp->company_name) }}')"
                                                class="px-2.5 py-1.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 hover:border-rose-300 text-xs font-bold inline-flex items-center gap-1.5 transition-all shadow-2xs"
                                                title="Withdraw Application">
                                            <i class="fa-solid fa-arrow-rotate-left text-[11px]"></i>
                                            <span>Withdraw</span>
                                        </button>
                                    @endif

                                    @if ($resumeExists)
                                        <a href="{{ route('student.resume.preview', ['application_id' => $app->id]) }}"
                                           target="_blank"
                                           class="w-8 h-8 inline-flex items-center justify-center text-slate-500
                                                  hover:text-emerald-700 hover:bg-emerald-50 rounded-xl
                                                  border border-slate-200/70 transition-colors"
                                           title="View Submitted Resume">
                                            <i class="fa-solid fa-file-lines text-xs text-emerald-600"></i>
                                        </a>
                                    @endif

                                    <a href="{{ route('student.messages.start', $app) }}"
                                       class="w-8 h-8 inline-flex items-center justify-center text-slate-500
                                              hover:text-emerald-700 hover:bg-emerald-50 rounded-xl
                                              border border-slate-200/70 transition-colors"
                                       title="Message Host Company">
                                        <i class="fa-solid fa-comment-dots text-xs"></i>
                                    </a>

                                    <a href="{{ route('student.posts.show', $app->internshipPost) }}"
                                       class="w-8 h-8 inline-flex items-center justify-center text-emerald-600
                                              hover:text-emerald-800 hover:bg-emerald-50 rounded-xl
                                              border border-slate-200/70 transition-colors"
                                       title="View Job Details">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                    </a>
                                </div>
                            </div>

                        </div>
                        {{-- ─── End Application Card ─── --}}

                    @endforeach
                </div>

                {{-- Pagination footer --}}
                @if ($applications->hasPages())
                    <div class="p-4 border-t border-slate-100 bg-white rounded-b-3xl">
                        {{ $applications->links() }}
                    </div>
                @endif

            @else
                {{-- Empty State --}}
                <div class="flex-1 flex flex-col items-center justify-center py-16 text-center space-y-4">
                    <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-file-circle-xmark text-2xl text-slate-300"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-800">No applications on record</h3>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                            Browse through our accredited internship vacancies and submit your first application.
                        </p>
                    </div>
                    <a href="{{ route('student.posts.index') }}"
                       class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold
                              hover:bg-emerald-700 transition-colors shadow-xs">
                        Browse Positions
                    </a>
                </div>
            @endif

        </div>

        {{-- ─── Feature 1.5: Withdraw Confirmation Modal (Alpine.js) ─── --}}
        <div x-show="withdrawModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true"
             style="display: none;">
            
            {{-- Backdrop --}}
            <div x-show="withdrawModalOpen"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                 @click="withdrawModalOpen = false"></div>

            <div class="flex min-h-full items-end sm:items-center justify-center p-4 text-center">
                <div x-show="withdrawModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     @click.stop
                     class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md p-6 border border-slate-100">

                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-black text-slate-900 tracking-tight" id="modal-title">
                                Withdraw Application?
                            </h3>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Are you sure you want to withdraw your application for
                                <strong class="text-slate-900" x-text="jobTitle"></strong> at
                                <strong class="text-slate-900" x-text="companyName"></strong>?
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 p-3 rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-900 text-xs flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-info text-amber-600 mt-0.5 shrink-0 text-xs"></i>
                        <span class="leading-relaxed">The host company recruitment team will be formally notified that you have withdrawn from candidacy.</span>
                    </div>

                    <form :action="withdrawUrl" method="POST" @submit="submitting = true" class="mt-6 flex items-center justify-end gap-2.5">
                        @csrf
                        <button type="button"
                                @click="withdrawModalOpen = false"
                                :disabled="submitting"
                                class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                            Keep Application
                        </button>
                        <button type="submit"
                                :disabled="submitting"
                                class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all shadow-xs inline-flex items-center gap-1.5 disabled:opacity-50">
                            <i class="fa-solid fa-spinner animate-spin text-xs" x-show="submitting" style="display: none;"></i>
                            <i class="fa-solid fa-arrow-rotate-left text-xs" x-show="!submitting"></i>
                            <span x-text="submitting ? 'Withdrawing...' : 'Yes, Withdraw Application'"></span>
                        </button>
                    </form>

                </div>
            </div>
        </div>

        {{-- ─── Feature 2.4: Interview Reschedule Modal (Shared Partial) ─── --}}
        @include('student.partials.reschedule-modal')

        {{-- ─── Offer Acceptance Workflow: Decline Offer Modal ─── --}}
        <div x-show="declineOfferModalOpen"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-decline-offer-title" role="dialog" aria-modal="true"
             style="display: none;">

            <div x-show="declineOfferModalOpen"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                 @click="declineOfferModalOpen = false"></div>

            <div class="flex min-h-full items-end sm:items-center justify-center p-4 text-center">
                <div x-show="declineOfferModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     @click.stop
                     class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg p-6 border border-slate-100">

                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-handshake-slash text-lg"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-black text-slate-900 tracking-tight" id="modal-decline-offer-title">
                                Decline Job Offer?
                            </h3>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Let <strong class="text-slate-900" x-text="declineOfferCompanyName"></strong> know if you are declining the offer for <strong class="text-slate-900" x-text="declineOfferJobTitle"></strong>. This will release your slot.
                            </p>
                        </div>
                    </div>

                    <form :action="declineOfferUrl" method="POST" @submit="declineOfferSubmitting = true" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label for="offer-decline-reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Reason (Optional)
                            </label>
                            <textarea id="offer-decline-reason"
                                      name="offer_decline_reason"
                                      x-model="declineOfferReason"
                                      rows="3"
                                      maxlength="1000"
                                      placeholder="e.g. Accepted another opportunity, schedule conflict with university classes..."
                                      class="w-full px-4 py-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-slate-900 transition-all placeholder-slate-400 resize-none"></textarea>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="declineOfferModalOpen = false"
                                    :disabled="declineOfferSubmitting"
                                    class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit"
                                    :disabled="declineOfferSubmitting"
                                    class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all shadow-xs inline-flex items-center gap-1.5 disabled:opacity-50 cursor-pointer">
                                <i class="fa-solid fa-spinner animate-spin text-xs" x-show="declineOfferSubmitting" style="display: none;"></i>
                                <span x-text="declineOfferSubmitting ? 'Declining...' : 'Confirm Decline'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ─── Feature 1.8: Application Detail Modal (Cover Letter & Resume Preview) ─── --}}
        @include('student.applications.modal-detail')

    </div>
</x-layout>
