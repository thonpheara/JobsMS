<x-layout>
    <div class="space-y-6"
         @keydown.escape.window="detailModalOpen = false; rejectModalOpen = false"
         x-data="{
             detailModalOpen: false,
             rejectModalOpen: false,
             activePost: {},
             rejectActionUrl: '',
             rejectReason: '',
             rejectPresets: [
                 'Missing clear job requirements, responsibilities, or qualifications.',
                 'Unclear stipend, compensation details, or internship duration.',
                 'Duplicate or incomplete job listing — please revise and resubmit.'
             ],
             openDetailModal(post) {
                 this.activePost = { ...post };
                 this.detailModalOpen = true;
             },
             openRejectModal(post, actionUrl) {
                 this.activePost = { ...post };
                 this.rejectActionUrl = actionUrl;
                 this.rejectReason = '';
                 this.detailModalOpen = false;
                 this.rejectModalOpen = true;
             }
         }">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">Job Posts Moderation</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Review and moderate job &amp; internship listings before they go live to students.</p>
            </div>
        </div>

        <!-- Unified Modern Table Card (Toolbar + Table) -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-hidden">
            <!-- Integrated Filter & Search Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 space-y-3 sm:space-y-0 sm:flex sm:items-center sm:justify-between sm:gap-4">
                <!-- Segmented Filter Tabs -->
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 border border-slate-200/60 overflow-x-auto max-w-full">
                    <a href="{{ route('admin.approvals.index', ['status' => 'pending_approval', 'search' => $search]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $selectedStatus === 'pending_approval' ? 'bg-white text-amber-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                        <span>Pending Review</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $counts['pending_approval'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['pending_approval'] }}</span>
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'approved', 'search' => $search]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $selectedStatus === 'approved' ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Approved</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $selectedStatus === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['approved'] }}</span>
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'rejected', 'search' => $search]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $selectedStatus === 'rejected' ? 'bg-white text-rose-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                        <span>Rejected</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $selectedStatus === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['rejected'] }}</span>
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'closed', 'search' => $search]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $selectedStatus === 'closed' ? 'bg-white text-slate-800 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                        <span>Closed</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $selectedStatus === 'closed' ? 'bg-slate-200 text-slate-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['closed'] }}</span>
                    </a>
                    <a href="{{ route('admin.approvals.index', ['status' => 'all', 'search' => $search]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $selectedStatus === 'all' ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span>All</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $selectedStatus === 'all' ? 'bg-slate-200 text-slate-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['all'] }}</span>
                    </a>
                </div>

                <!-- Sleek Integrated Search Input -->
                <form action="{{ route('admin.approvals.index') }}" method="GET" class="w-full sm:w-64">
                    <input type="hidden" name="status" value="{{ $selectedStatus }}">
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search job title, company..."
                               class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs bg-slate-50/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 focus:outline-hidden text-slate-800 placeholder-slate-400 transition-all">
                        @if(!empty($search))
                            <a href="{{ route('admin.approvals.index', ['status' => $selectedStatus]) }}"
                               title="Clear search"
                               class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-xmark text-[10px]"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($posts->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3.5 px-6 whitespace-nowrap">Post Details</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Company</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Category &amp; Compensation</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
                                <th class="py-3.5 px-6 text-right whitespace-nowrap">Moderator Decision</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($posts as $post)
                                @php
                                    $postComp = $post->companyProfile;
                                    $postLogo = $postComp?->logo_url;
                                    $postHasLogo = (bool) ($postComp?->has_logo && $postLogo);
                                    $postInitials = $postComp?->initials ?? 'CO';
                                    $companyVerified = $postComp ? $postComp->isVerified() : false;

                                    $oppLabel = match ($post->opportunity_type ?? 'internship') {
                                        'full_time' => 'Full-Time',
                                        'part_time' => 'Part-Time',
                                        'contract'  => 'Contract',
                                        default     => 'Internship',
                                    };
                                    $workModeLabel = match ($post->type ?? 'on_site') {
                                        'remote' => 'Remote',
                                        'hybrid' => 'Hybrid',
                                        default  => 'On-Site',
                                    };

                                    $deadlineCarbon = $post->deadline ? \Carbon\Carbon::parse($post->deadline) : null;
                                    $isExpired = $deadlineCarbon ? $deadlineCarbon->endOfDay()->isPast() : false;
                                    $stipendLabel = $post->compensation_display;
                                    $compensationTitle = $post->isInternship() ? 'Stipend' : 'Compensation';
                                    $statusLabel = match ($post->status) {
                                        'approved' => 'Approved',
                                        'rejected' => 'Rejected',
                                        'closed'   => 'Closed',
                                        default    => 'Pending Review',
                                    };

                                    $postData = [
                                        'id' => $post->id,
                                        'title' => $post->title,
                                        'description' => $post->description ?: 'No description provided.',
                                        'responsibilities' => $post->responsibilities ?: '',
                                        'requirements' => $post->requirements ?: '',
                                        'category' => $post->category ?: 'General',
                                        'opportunity_label' => $oppLabel,
                                        'work_mode_label' => $workModeLabel,
                                        'experience_level_label' => $post->experience_level_label,
                                        'location' => $post->location ?: 'Not specified',
                                        'duration_weeks' => $post->duration_weeks,
                                        'slots' => $post->slots ?? 1,
                                        'compensation_title' => $compensationTitle,
                                        'stipend_label' => $stipendLabel,
                                        'deadline_formatted' => $deadlineCarbon ? $deadlineCarbon->format('M d, Y') : 'No deadline',
                                        'is_expired' => $isExpired,
                                        'status' => $post->status,
                                        'status_label' => $statusLabel,
                                        'rejection_reason' => $post->rejection_reason,
                                        'applications_count' => (int) ($post->applications_count ?? 0),
                                        'created_at_formatted' => $post->created_at ? $post->created_at->format('M d, Y') : 'N/A',
                                        'company_name' => $postComp?->company_name ?: 'Unknown Company',
                                        'company_industry' => $postComp?->industry ?: 'General',
                                        'company_verified' => $companyVerified,
                                        'company_url' => $postComp ? route('admin.companies.index', ['status' => $companyVerified ? 'all' : 'pending', 'search' => $postComp->company_name]) : null,
                                        'company_logo' => $postHasLogo ? $postLogo : null,
                                        'company_initials' => $postInitials,
                                        'updateUrl' => route('admin.approvals.update', $post),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <!-- Post Details -->
                                    <td class="py-4 px-6">
                                        <div class="max-w-md space-y-1.5">
                                            <button type="button"
                                                    @click="openDetailModal(@js($postData))"
                                                    title="Click to inspect full job post"
                                                    class="font-extrabold text-[#111827] text-sm hover:text-[#059669] transition-colors text-left block cursor-pointer leading-snug">
                                                {{ $post->title }}
                                            </button>
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold whitespace-nowrap">
                                                    {{ $oppLabel }}
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 text-[10px] font-semibold whitespace-nowrap">
                                                    {{ $workModeLabel }}
                                                </span>
                                            </div>
                                            <p class="text-slate-600 line-clamp-2 leading-relaxed">{{ $post->description }}</p>
                                            <div class="flex items-center gap-2 flex-wrap text-[11px] text-slate-400 pt-0.5">
                                                @if($post->duration_weeks)
                                                    <span class="whitespace-nowrap">Duration: {{ $post->duration_weeks }} weeks</span>
                                                    <span>•</span>
                                                @endif
                                                <span class="whitespace-nowrap">Slots: {{ $post->slots ?? 1 }}</span>
                                                @if($deadlineCarbon)
                                                    <span>•</span>
                                                    <span class="whitespace-nowrap {{ $isExpired ? 'text-rose-500 font-semibold' : '' }}">
                                                        {{ $isExpired ? 'Expired' : 'Deadline:' }} {{ $deadlineCarbon->format('M d, Y') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Company -->
                                    <td class="py-4 px-4 text-slate-600">
                                        @php
                                            $companyProfileUrl = $postComp
                                                ? route('admin.companies.index', [
                                                    'status' => $companyVerified ? 'all' : 'pending',
                                                    'search' => $postComp->company_name,
                                                ])
                                                : null;
                                        @endphp
                                        <div class="flex items-center gap-2.5">
                                            @if($companyProfileUrl)
                                                <a href="{{ $companyProfileUrl }}" title="View {{ $postComp->company_name }} profile" class="shrink-0">
                                                    @if($postHasLogo)
                                                        <img src="{{ $postLogo }}" alt="{{ $postComp?->company_name }}" class="w-9 h-9 rounded-xl object-cover border border-slate-200 shadow-xs hover:opacity-90 transition-opacity">
                                                    @else
                                                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center font-extrabold text-xs hover:bg-emerald-100/70 transition-colors">
                                                            {{ $postInitials }}
                                                        </div>
                                                    @endif
                                                </a>
                                            @else
                                                @if($postHasLogo)
                                                    <img src="{{ $postLogo }}" alt="{{ $postComp?->company_name }}" class="w-9 h-9 rounded-xl object-cover shrink-0 border border-slate-200 shadow-xs">
                                                @else
                                                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center font-extrabold text-xs shrink-0">
                                                        {{ $postInitials }}
                                                    </div>
                                                @endif
                                            @endif
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    @if($companyProfileUrl)
                                                        <a href="{{ $companyProfileUrl }}"
                                                           title="View {{ $postComp->company_name }} profile"
                                                           class="font-bold text-slate-900 hover:text-[#059669] hover:underline transition-colors truncate">
                                                            {{ $postComp->company_name }}
                                                        </a>
                                                    @else
                                                        <span class="font-bold text-slate-900 truncate">{{ $postComp?->company_name ?? 'Unknown Company' }}</span>
                                                    @endif
                                                    @if($postComp && !$companyVerified)
                                                        <span class="px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 text-[9px] font-bold whitespace-nowrap">
                                                            Unverified
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="text-[11px] text-slate-500 block truncate mt-0.5">
                                                    {{ $postComp?->industry ?: 'General' }}
                                                </span>
                                                <span class="text-[11px] text-slate-400 block truncate mt-0.5">
                                                    <i class="fa-solid fa-location-dot text-[10px] mr-1 text-slate-400"></i>{{ $post->location ?: 'Location N/A' }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Category & Stipend -->
                                    <td class="py-4 px-4 text-slate-600 whitespace-nowrap">
                                        @if ($post->category)
                                            <span class="inline-block whitespace-nowrap font-bold text-[10px] px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                                {{ $post->category }}
                                            </span>
                                        @endif
                                        <span class="block font-bold text-[#059669] mt-1">{{ $stipendLabel }}</span>
                                    </td>

                                    <!-- Status -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if ($post->status === 'approved')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#D1FAE5] text-[#065F46] border border-[#A7F3D0] whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                                                Approved
                                            </span>
                                        @elseif ($post->status === 'rejected')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                                Rejected
                                            </span>
                                            @if ($post->rejection_reason)
                                                <span class="text-[10px] text-rose-500 block mt-1 truncate max-w-[165px]" title="{{ $post->rejection_reason }}">
                                                    {{ $post->rejection_reason }}
                                                </span>
                                            @endif
                                        @elseif ($post->status === 'closed')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                                Closed
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Pending Review
                                            </span>
                                        @endif

                                        @if (($post->applications_count ?? 0) > 0)
                                            <span class="block text-[10px] text-slate-400 mt-1">
                                                {{ $post->applications_count }} {{ \Illuminate\Support\Str::plural('applicant', $post->applications_count) }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Moderator Decision -->
                                    <td class="py-4 px-6 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2">
                                            @if ($post->status !== 'approved')
                                                <form action="{{ route('admin.approvals.update', $post) }}"
                                                      method="POST"
                                                      class="inline"
                                                      x-data="{ busy: false }"
                                                      @submit="busy = true">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit"
                                                            @if($postComp && !$companyVerified) disabled title="Verify company first before approving this job post" @else :disabled="busy" @endif
                                                            class="h-8 px-3 text-xs font-bold rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed text-white shadow-xs shadow-emerald-600/20 transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                                        <i class="fa-solid text-[11px]" :class="busy ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                        <span x-text="busy ? 'Approving...' : 'Approve'">Approve</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($post->status === 'approved')
                                                <form action="{{ route('admin.approvals.update', $post) }}"
                                                      method="POST"
                                                      class="inline"
                                                      x-data="{ busy: false }"
                                                      @submit="if (!confirm('Close this job post so students can no longer apply?')) { $event.preventDefault(); return; } busy = true">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="status" value="closed">
                                                    <button type="submit"
                                                            :disabled="busy"
                                                            class="h-8 px-3 text-xs font-bold rounded-lg bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 hover:border-slate-300 active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                                        <i class="fa-solid text-[11px]" :class="busy ? 'fa-spinner fa-spin' : 'fa-lock'"></i>
                                                        <span x-text="busy ? 'Closing...' : 'Close'">Close</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($post->status !== 'rejected')
                                                <button type="button"
                                                        @click="openRejectModal(@js($postData), '{{ route('admin.approvals.update', $post) }}')"
                                                        class="h-8 px-3 text-xs font-bold rounded-lg bg-white text-rose-600 border border-slate-200 hover:bg-rose-50 hover:border-rose-200 hover:text-rose-700 active:scale-[0.98] transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                                    <i class="fa-solid fa-xmark text-[11px]"></i>
                                                    Reject
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($posts->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                        {{ $posts->links() }}
                    </div>
                @endif
            @else
                <div class="py-16 text-center text-slate-500 space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-inbox text-xl"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">No job posts under this filter</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">
                        {{ !empty($search) ? 'Try adjusting your search keywords or switching tabs.' : 'All job postings in this status queue have been processed.' }}
                    </p>
                </div>
            @endif
        </div>

        <!-- ========================================== -->
        <!-- JOB POST DETAIL MODAL                      -->
        <!-- ========================================== -->
        <div x-show="detailModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="detailModalOpen = false"></div>

                <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-gray-100 z-10 overflow-hidden">
                    <!-- Modal Header (Sticky Top) -->
                    <div class="flex items-start justify-between gap-3 px-6 pt-6 pb-4 border-b border-gray-100 shrink-0">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <a :href="activePost.company_url || '#'" :class="activePost.company_url ? 'cursor-pointer' : 'pointer-events-none'" class="shrink-0" title="View company profile">
                                <template x-if="activePost.company_logo">
                                    <img :src="activePost.company_logo" class="w-12 h-12 rounded-2xl object-cover border border-gray-200 shadow-xs hover:opacity-90 transition-opacity">
                                </template>
                                <template x-if="!activePost.company_logo">
                                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center font-extrabold text-sm hover:bg-emerald-100/70 transition-colors">
                                        <span x-text="activePost.company_initials || 'CO'"></span>
                                    </div>
                                </template>
                            </a>
                            <div class="min-w-0">
                                <h3 class="text-lg font-black text-[#111827] leading-snug" x-text="activePost.title"></h3>
                                <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold" x-text="activePost.opportunity_label"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 text-[10px] font-semibold" x-text="activePost.work_mode_label"></span>
                                    <template x-if="activePost.category">
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold" x-text="activePost.category"></span>
                                    </template>
                                    <template x-if="activePost.experience_level_label">
                                        <span class="px-2 py-0.5 rounded-md bg-violet-50 text-violet-700 border border-violet-200/70 text-[10px] font-semibold" x-text="activePost.experience_level_label"></span>
                                    </template>
                                    <template x-if="activePost.duration_weeks">
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200/70 text-[10px] font-semibold" x-text="activePost.duration_weeks + ' Weeks'"></span>
                                    </template>
                                </div>
                                <div class="flex items-center gap-1.5 flex-wrap text-xs text-gray-500 mt-1.5">
                                    <template x-if="activePost.company_url">
                                        <a :href="activePost.company_url" title="View company profile" class="font-bold text-gray-800 hover:text-[#059669] hover:underline transition-colors" x-text="activePost.company_name"></a>
                                    </template>
                                    <template x-if="!activePost.company_url">
                                        <strong class="text-gray-800" x-text="activePost.company_name"></strong>
                                    </template>
                                    <template x-if="activePost.company_verified === true">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-bold">
                                            <i class="fa-solid fa-circle-check text-[9px]"></i>
                                            Verified
                                        </span>
                                    </template>
                                    <template x-if="activePost.company_verified === false">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/80 text-[10px] font-bold">
                                            <i class="fa-solid fa-clock text-[9px]"></i>
                                            Unverified
                                        </span>
                                    </template>
                                    <span class="text-gray-300">•</span>
                                    <span x-text="activePost.company_industry"></span>
                                    <span class="text-gray-300">•</span>
                                    <span class="inline-flex items-center gap-1">
                                        <i class="fa-solid fa-location-dot text-[10px] text-gray-400"></i>
                                        <span x-text="activePost.location"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border whitespace-nowrap"
                                  :class="{
                                      'bg-[#D1FAE5] text-[#065F46] border-[#A7F3D0]': activePost.status === 'approved',
                                      'bg-rose-50 text-rose-700 border-rose-200': activePost.status === 'rejected',
                                      'bg-slate-100 text-slate-700 border-slate-200': activePost.status === 'closed',
                                      'bg-amber-50 text-amber-800 border-amber-200': !['approved', 'rejected', 'closed'].includes(activePost.status)
                                  }">
                                <span class="w-1.5 h-1.5 rounded-full"
                                      :class="{
                                          'bg-[#059669]': activePost.status === 'approved',
                                          'bg-rose-600': activePost.status === 'rejected',
                                          'bg-slate-500': activePost.status === 'closed',
                                          'bg-amber-500': !['approved', 'rejected', 'closed'].includes(activePost.status)
                                      }"></span>
                                <span x-text="activePost.status_label || 'Pending Review'"></span>
                            </span>
                            <button type="button" @click="detailModalOpen = false" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-xl hover:bg-gray-100 cursor-pointer">
                                <i class="fa-solid fa-xmark w-5 h-5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Scrollable Modal Body -->
                    <div class="px-6 py-4 space-y-4 overflow-y-auto flex-1">
                        <!-- Unverified Company Warning -->
                        <template x-if="activePost.company_verified === false">
                            <div class="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200/80 text-xs text-amber-800 flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-triangle-exclamation text-amber-600 shrink-0"></i>
                                    <span>This company is not verified yet. Please verify the company in <strong>Companies</strong> before approving this post.</span>
                                </div>
                                <template x-if="activePost.company_url">
                                    <a :href="activePost.company_url" class="font-bold text-amber-900 underline hover:text-amber-700 whitespace-nowrap">
                                        Verify Company &rarr;
                                    </a>
                                </template>
                            </div>
                        </template>

                        <!-- 4-Stat Quick Strip -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block" x-text="activePost.compensation_title || 'Compensation'"></span>
                                <span class="text-xs font-black text-[#059669]" x-text="activePost.stipend_label"></span>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block">Slots</span>
                                <span class="text-xs font-black text-gray-900" x-text="activePost.slots"></span>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block">Deadline</span>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-black" :class="activePost.is_expired ? 'text-rose-600' : 'text-gray-900'" x-text="activePost.deadline_formatted"></span>
                                    <template x-if="activePost.is_expired">
                                        <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold uppercase">Expired</span>
                                    </template>
                                </div>
                            </div>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase text-gray-400 block">Applicants</span>
                                <span class="text-xs font-black text-gray-900" x-text="activePost.applications_count ?? 0"></span>
                            </div>
                        </div>

                        <!-- Description, Responsibilities & Requirements -->
                        <div class="space-y-3 text-xs">
                            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 space-y-1.5">
                                <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">Job Description</span>
                                <p class="text-gray-700 leading-relaxed whitespace-pre-line" x-text="activePost.description"></p>
                            </div>

                            <template x-if="activePost.responsibilities">
                                <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 space-y-1.5">
                                    <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">Key Responsibilities</span>
                                    <p class="text-gray-700 leading-relaxed whitespace-pre-line" x-text="activePost.responsibilities"></p>
                                </div>
                            </template>

                            <template x-if="activePost.requirements">
                                <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 space-y-1.5">
                                    <span class="text-gray-400 uppercase font-bold text-[10px] tracking-wider block">Requirements &amp; Qualifications</span>
                                    <p class="text-gray-700 leading-relaxed whitespace-pre-line" x-text="activePost.requirements"></p>
                                </div>
                            </template>

                            <template x-if="activePost.rejection_reason">
                                <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl space-y-1.5">
                                    <span class="text-rose-700 uppercase font-bold text-[10px] tracking-wider block">Rejection Reason</span>
                                    <p class="text-rose-900 font-medium leading-relaxed" x-text="activePost.rejection_reason"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Modal Footer (Sticky Bottom) -->
                    <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-4 border-t border-gray-100 bg-slate-50/50 shrink-0">
                        <span class="text-[11px] text-gray-400">
                            Posted: <strong class="text-gray-600" x-text="activePost.created_at_formatted"></strong>
                        </span>
                        <div class="flex items-center gap-2 flex-wrap">
                            <template x-if="activePost.status !== 'pending_approval'">
                                <form :action="activePost.updateUrl" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="pending_approval">
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200/80 font-bold text-xs hover:bg-amber-100 cursor-pointer transition-colors">
                                        Move to Pending
                                    </button>
                                </form>
                            </template>
                            <template x-if="activePost.status === 'approved'">
                                <form :action="activePost.updateUrl" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="closed">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs hover:bg-slate-200 cursor-pointer transition-colors">
                                        Close Post
                                    </button>
                                </form>
                            </template>
                            <template x-if="activePost.status !== 'rejected'">
                                <button type="button"
                                        @click="openRejectModal(activePost, activePost.updateUrl)"
                                        class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 font-bold text-xs hover:bg-rose-100 cursor-pointer transition-colors">
                                    Reject
                                </button>
                            </template>
                            <template x-if="activePost.status !== 'approved'">
                                <form :action="activePost.updateUrl" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit"
                                            :disabled="activePost.company_verified === false"
                                            class="px-4 py-2 rounded-xl bg-[#059669] hover:bg-[#047857] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-xs cursor-pointer transition-colors">
                                        Approve Post
                                    </button>
                                </form>
                            </template>
                            <button type="button" @click="detailModalOpen = false" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 font-semibold text-xs hover:bg-gray-200 cursor-pointer">
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- REJECTION REASON MODAL                     -->
        <!-- ========================================== -->
        <div x-show="rejectModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-xs" @click="rejectModalOpen = false"></div>

                <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100 z-10 space-y-4">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div class="flex items-center gap-2 text-rose-600">
                            <i class="fa-solid fa-triangle-exclamation w-5 h-5"></i>
                            <h3 class="font-bold text-sm text-[#111827]">Reject Job Post</h3>
                        </div>
                        <button type="button" @click="rejectModalOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            <i class="fa-solid fa-xmark w-4 h-4"></i>
                        </button>
                    </div>

                    <p class="text-xs text-gray-500">
                        Please specify why <strong class="text-gray-900" x-text="activePost.title"></strong> cannot be published.
                    </p>

                    <form :action="rejectActionUrl" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="rejected">

                        <!-- Quick Reason Presets -->
                        <div class="space-y-1.5">
                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Quick Presets</span>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(preset, idx) in rejectPresets" :key="idx">
                                    <button type="button"
                                            @click="rejectReason = preset"
                                            class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-rose-50 hover:text-rose-700 text-gray-600 text-[11px] font-medium transition-colors cursor-pointer text-left"
                                            x-text="preset.length > 44 ? preset.substring(0, 44) + '...' : preset">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">Rejection Reason</label>
                            <textarea name="rejection_reason"
                                      x-model="rejectReason"
                                      rows="3"
                                      required
                                      placeholder="e.g. Missing clear requirements, unclear stipend, or duplicate posting..."
                                      class="w-full p-3 text-xs bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-rose-500 focus:bg-white focus:outline-hidden"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="rejectModalOpen = false" class="px-3.5 py-1.5 text-xs text-gray-600 hover:bg-gray-100 rounded-xl cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs transition-colors cursor-pointer">
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-layout>
