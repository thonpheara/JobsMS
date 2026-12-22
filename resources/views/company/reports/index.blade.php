<x-layout>
    @php
        $queryParams = array_filter([
            'post_id'          => $postId !== 'all' ? $postId : null,
            'opportunity_type' => $opportunityType !== 'all' ? $opportunityType : null,
            'status'           => $status !== 'all' ? $status : null,
            'major'            => $major !== 'all' ? $major : null,
            'date_from'        => $dateFrom ?: null,
            'date_to'          => $dateTo ?: null,
            'search'           => $search ?: null,
        ]);

        $statusOptions = [
            ['value' => 'all', 'label' => 'All Statuses', 'dot' => 'bg-slate-400'],
            ['value' => 'pending', 'label' => 'Pending', 'dot' => 'bg-sky-500 ring-2 ring-sky-100'],
            ['value' => 'under_review', 'label' => 'Under Review', 'dot' => 'bg-purple-500 ring-2 ring-purple-100'],
            ['value' => 'shortlisted', 'label' => 'Shortlisted', 'dot' => 'bg-indigo-500 ring-2 ring-indigo-100'],
            ['value' => 'interviewed', 'label' => 'Interviewed', 'dot' => 'bg-amber-500 ring-2 ring-amber-100'],
            ['value' => 'offered', 'label' => 'Offer Sent', 'dot' => 'bg-indigo-600 ring-2 ring-indigo-100'],
            ['value' => 'accepted', 'label' => 'Accepted / Hired', 'dot' => 'bg-emerald-500 ring-2 ring-emerald-100'],
            ['value' => 'declined', 'label' => 'Offer Declined', 'dot' => 'bg-rose-500 ring-2 ring-rose-100'],
            ['value' => 'rejected', 'label' => 'Rejected', 'dot' => 'bg-rose-500 ring-2 ring-rose-100'],
            ['value' => 'withdrawn', 'label' => 'Withdrawn', 'dot' => 'bg-slate-500 ring-2 ring-slate-200'],
        ];
        $hasActiveFilters = !empty($queryParams);

        $selectedPostLabel = 'All Job Listings';
        if ($postId !== 'all') {
            $foundPost = $companyPosts->firstWhere('id', (int) $postId);
            if ($foundPost) {
                $selectedPostLabel = $foundPost->title;
            }
        }
    @endphp

    <div class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Hiring Reports</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Analyze applicant pipelines, filter by job or date range, and export official hiring records.
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                @if ($stats['total_applications'] > 0)
                    <a href="{{ route('company.reports.exportCsv', $queryParams) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:border-[#059669]/40 hover:bg-emerald-50/50 text-slate-700 hover:text-[#059669] text-xs font-semibold shadow-xs transition-all">
                        <i class="fa-solid fa-file-csv text-emerald-600 text-sm"></i>
                        <span>Export CSV ({{ number_format($stats['total_applications']) }})</span>
                    </a>
                @else
                    <button type="button" disabled title="No matching records to export"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 text-xs font-semibold cursor-not-allowed">
                        <i class="fa-solid fa-file-csv text-slate-400 text-sm"></i>
                        <span>Export CSV (0)</span>
                    </button>
                @endif
                <a href="{{ route('company.reports.print', $queryParams) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-semibold shadow-xs transition-all">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Print Report</span>
                </a>
            </div>
        </div>

        <!-- 4 KPI Summary Cards (Live Filtered & Clickable Quick Filters) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('company.reports.index', array_merge(request()->except(['page', 'status']), ['status' => 'all'])) }}"
               class="block p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 hover:border-sky-300 shadow-xs transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Applicants</span>
                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 border border-sky-200/70 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-users text-xs"></i>
                    </div>
                </div>
                <h3 class="text-2xl font-black text-slate-900 mt-3">{{ number_format($stats['total_applications']) }}</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $hasActiveFilters ? 'Matching filters' : 'All-time submissions' }}</p>
            </a>

            <a href="{{ route('company.reports.index', array_merge(request()->except(['page', 'status']), ['status' => 'shortlisted'])) }}"
               class="block p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 hover:border-indigo-300 shadow-xs transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Shortlisted &amp; Interview</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-calendar-check text-xs"></i>
                    </div>
                </div>
                <h3 class="text-2xl font-black text-indigo-700 mt-3">{{ number_format($stats['total_shortlisted']) }}</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Qualified candidates</p>
            </a>

            <a href="{{ route('company.reports.index', array_merge(request()->except(['page', 'status']), ['status' => 'accepted'])) }}"
               class="block p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 hover:border-emerald-300 shadow-xs transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Hired / Accepted</span>
                    <div class="w-9 h-9 rounded-xl bg-[#D1FAE5] text-[#059669] border border-[#A7F3D0]/70 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-award text-xs"></i>
                    </div>
                </div>
                <h3 class="text-2xl font-black text-[#059669] mt-3">{{ number_format($stats['total_accepted']) }}</h3>
                <p class="text-[11px] text-emerald-700/80 font-medium mt-0.5">
                    {{ number_format($stats['unique_candidates_hired']) }} unique {{ Str::plural('candidate', $stats['unique_candidates_hired']) }}
                </p>
            </a>

            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Hire Conversion</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/70 flex items-center justify-center">
                        <i class="fa-solid fa-chart-line text-xs"></i>
                    </div>
                </div>
                <h3 class="text-2xl font-black text-slate-900 mt-3">{{ $stats['hire_rate'] }}%</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    {{ $status === 'all' ? 'Excl. withdrawn' : 'Filtered status' }}
                </p>
            </div>
        </div>

        <!-- Unified Modern Table Card (Filter Toolbar + Data Table, matching Admin Reports) -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs">
            <!-- Integrated Filter & Search Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 rounded-t-3xl">
                <form action="{{ route('company.reports.index') }}" method="GET"
                      class="space-y-2.5"
                      x-data="{
                          postOpen: false,
                          postId: @js((string) $postId),
                          postLabel: @js($selectedPostLabel),
                          statusOpen: false,
                          statusVal: @js((string) $status),
                          statusOptions: @js($statusOptions),
                          get currentStatusOption() {
                              return this.statusOptions.find(o => o.value === this.statusVal) || this.statusOptions[0];
                          },
                          submitFilters() {
                              this.$nextTick(() => this.$el.closest('form').submit());
                          }
                      }">

                    <!-- Row 1: All Filter Dropdowns & Date Range -->
                    <div class="flex flex-wrap xl:flex-nowrap items-center gap-1.5">

                    <!-- 1. Job Listing Filter Dropdown -->
                    <div class="relative" @click.outside="postOpen = false">
                        <input type="hidden" name="post_id" :value="postId">
                        <button type="button"
                                @click="postOpen = !postOpen"
                                class="h-9 inline-flex items-center justify-between gap-2 pl-3 pr-2.5 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer max-w-[200px]">
                            <span class="flex items-center gap-2 truncate">
                                <i class="fa-solid fa-briefcase text-[11px] text-gray-400 shrink-0"></i>
                                <span class="truncate" x-text="postLabel"></span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 shrink-0 transition-transform duration-200" :class="postOpen ? 'rotate-180 text-[#059669]' : ''"></i>
                        </button>

                        <div x-show="postOpen" x-cloak x-transition.opacity.duration.150ms style="display: none;"
                             class="absolute left-0 top-full z-40 mt-1.5 w-60 max-h-60 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5">
                            <button type="button"
                                    @click="postId = 'all'; postLabel = 'All Job Listings'; postOpen = false; submitFilters();"
                                    class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                    :class="postId === 'all' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                <span>All Job Listings</span>
                                <i x-show="postId === 'all'" class="fa-solid fa-check text-[#059669] text-[10px]"></i>
                            </button>
                            @foreach ($companyPosts as $cp)
                                <button type="button"
                                        @click="postId = '{{ $cp->id }}'; postLabel = @js($cp->title); postOpen = false; submitFilters();"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="postId === '{{ $cp->id }}' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span class="truncate pr-2">{{ $cp->title }}</span>
                                    <i x-show="postId === '{{ $cp->id }}'" class="fa-solid fa-check text-[#059669] text-[10px] shrink-0"></i>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- 1b. Opportunity Type Filter -->
                    <x-filter-select
                        name="opportunity_type"
                        :value="$opportunityType"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Types', 'icon' => 'fa-solid fa-layer-group'],
                            ['value' => 'internship', 'label' => 'Internships', 'icon' => 'fa-solid fa-graduation-cap'],
                            ['value' => 'job', 'label' => 'Career Jobs (All)', 'icon' => 'fa-solid fa-briefcase'],
                            ['value' => 'full_time', 'label' => 'Full-Time', 'icon' => 'fa-solid fa-clock'],
                            ['value' => 'part_time', 'label' => 'Part-Time', 'icon' => 'fa-regular fa-clock'],
                            ['value' => 'contract', 'label' => 'Contract', 'icon' => 'fa-solid fa-file-signature'],
                        ]"
                    />

                    <!-- 1c. Major Filter -->
                    @if($majors->isNotEmpty())
                        @php
                            $majorOptions = array_merge(
                                [['value' => 'all', 'label' => 'All Majors', 'icon' => 'fa-solid fa-graduation-cap']],
                                $majors->map(fn ($m) => ['value' => $m, 'label' => $m])->toArray()
                            );
                        @endphp
                        <x-filter-select name="major" :value="$major" auto-submit compact :options="$majorOptions" />
                    @endif

                    <!-- 2. Status Filter Dropdown -->
                    <div class="relative" @click.outside="statusOpen = false">
                        <input type="hidden" name="status" :value="statusVal">
                        <button type="button"
                                @click="statusOpen = !statusOpen"
                                class="h-9 inline-flex items-center justify-between gap-2 pl-3 pr-2.5 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="currentStatusOption.dot"></span>
                                <span x-text="currentStatusOption.label"></span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="statusOpen ? 'rotate-180 text-[#059669]' : ''"></i>
                        </button>

                        <div x-show="statusOpen" x-cloak x-transition.opacity.duration.150ms style="display: none;"
                             class="absolute left-0 top-full z-40 mt-1.5 w-48 max-h-64 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5">
                            <template x-for="item in statusOptions" :key="item.value">
                                <button type="button"
                                        @click="statusVal = item.value; statusOpen = false; submitFilters();"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="statusVal === item.value ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-2 h-2 rounded-full shrink-0" :class="item.dot"></span>
                                        <span x-text="item.label"></span>
                                    </div>
                                    <i x-show="statusVal === item.value" class="fa-solid fa-check text-[#059669] text-[10px]"></i>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- 3 & 4. From Date / To Date Calendar Dropdowns -->
                    @foreach ([
                        ['name' => 'date_from', 'value' => $dateFrom, 'placeholder' => 'From date'],
                        ['name' => 'date_to',   'value' => $dateTo,   'placeholder' => 'To date'],
                    ] as $dp)
                        <div class="relative" x-data="reportDatePicker(@js($dp['value']), @js($dp['placeholder']))" @click.outside="open = false">
                            <input type="hidden" name="{{ $dp['name'] }}" :value="value">
                            <button type="button"
                                    @click="open = !open"
                                    class="h-9 inline-flex items-center justify-between gap-2 pl-3 pr-2.5 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold transition-all cursor-pointer"
                                    :class="value ? 'text-slate-900' : 'text-gray-600'">
                                <span class="flex items-center gap-2 whitespace-nowrap">
                                    <i class="fa-regular fa-calendar text-[11px] text-[#059669]"></i>
                                    <span x-text="displayLabel"></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                            </button>

                            <div x-show="open" x-cloak x-transition.opacity.duration.150ms style="display: none;"
                                 class="absolute left-0 top-full z-40 mt-1.5 w-68 rounded-2xl bg-white border border-slate-200 shadow-2xl p-3.5 space-y-3">
                                <div class="flex items-center justify-between">
                                    <button type="button" @click="prevMonth()" class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center transition-colors cursor-pointer">
                                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    </button>
                                    <span class="text-xs font-bold text-slate-900" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
                                    <button type="button" @click="nextMonth()" class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center transition-colors cursor-pointer">
                                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                    </button>
                                </div>

                                <div class="grid grid-cols-7 text-center text-[10px] font-bold text-slate-400">
                                    <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                                </div>

                                <div class="grid grid-cols-7 gap-1 text-center">
                                    <template x-for="(cell, idx) in calendarCells" :key="idx">
                                        <button type="button"
                                                :disabled="!cell.day"
                                                @click="cell.day && selectDay(cell.day)"
                                                class="h-7 w-7 mx-auto rounded-lg text-[11px] font-medium flex items-center justify-center transition-colors"
                                                :class="!cell.day ? 'invisible' : (isSelected(cell.day) ? 'bg-[#059669] text-white font-bold shadow-xs cursor-pointer' : (isToday(cell.day) ? 'bg-emerald-50 text-[#059669] font-bold border border-emerald-200 cursor-pointer' : 'text-slate-700 hover:bg-slate-100 cursor-pointer'))"
                                                x-text="cell.day || ''"></button>
                                    </template>
                                </div>

                                <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[11px]">
                                    <button type="button" @click="clearDate()" class="font-semibold text-rose-600 hover:underline cursor-pointer">Clear</button>
                                    <button type="button" @click="pickToday()" class="font-semibold text-[#059669] hover:underline cursor-pointer">Today</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    </div>

                    <!-- Row 2: Search Input & Reset Button -->
                    <div class="flex items-center gap-2.5">
                        <div class="relative flex-1 flex items-center">
                            <span class="absolute left-3 text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </span>
                            <input type="text"
                                   id="report_search"
                                   name="search"
                                   value="{{ $search }}"
                                   placeholder="Search candidate, major, job..."
                                   class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs bg-slate-50/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 focus:outline-hidden text-slate-800 placeholder-slate-400 transition-all">
                            @if (!empty($search))
                                <a href="{{ route('company.reports.index', request()->except('search', 'page')) }}"
                                   title="Clear search"
                                   class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                    <i class="fa-solid fa-xmark text-[10px]"></i>
                                </a>
                            @endif
                        </div>

                        @if ($hasActiveFilters)
                            <a href="{{ route('company.reports.index') }}"
                               class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($applications->isNotEmpty())
                <div class="overflow-x-auto {{ $applications->hasPages() ? '' : 'rounded-b-3xl' }}">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3.5 px-5">#</th>
                                <th class="py-3.5 px-4">Candidate</th>
                                <th class="py-3.5 px-4">Academic / GPA</th>
                                <th class="py-3.5 px-4">Applied Position</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4">Applied Date</th>
                                <th class="py-3.5 px-4">Interview</th>
                                <th class="py-3.5 px-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach ($applications as $idx => $app)
                                @php
                                    $student = $app->studentProfile;
                                    $candUser = $student?->user;
                                    $post = $app->internshipPost;
                                    $interview = $app->interview;
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-5 font-semibold text-slate-400">{{ ($applications->firstItem() ?? 1) + $idx }}</td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2.5">
                                            @if ($candUser?->has_avatar && $candUser?->avatar_url)
                                                <img src="{{ $candUser->avatar_url }}" alt="{{ $candUser->name }}" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0">
                                            @else
                                                <div class="w-8 h-8 rounded-lg bg-[#059669] text-white font-bold text-[11px] flex items-center justify-center shrink-0">
                                                    {{ $candUser?->initials ?? 'ST' }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                @if ($student)
                                                    <a href="{{ route('company.students.show', $student) }}" class="font-bold text-slate-900 hover:text-[#059669] hover:underline truncate block">
                                                        {{ $candUser?->name ?? 'Candidate' }}
                                                    </a>
                                                @else
                                                    <span class="font-bold text-slate-900">{{ $candUser?->name ?? 'Candidate' }}</span>
                                                @endif
                                                <span class="text-[11px] text-slate-400 truncate block">{{ $candUser?->email }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="font-semibold text-slate-700 block">{{ $student?->major ?: 'N/A' }}</span>
                                        <span class="text-[11px] text-[#059669] font-bold">
                                            GPA: {{ $student?->gpa !== null ? number_format((float) $student->gpa, 2) : 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="font-bold text-slate-800 block">{{ $post?->title ?? 'N/A' }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $post?->opportunity_type_label ?? 'Internship' }}</span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-status-badge :status="$app->status" />
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600 font-medium whitespace-nowrap">
                                        {{ $app->applied_at ? \Carbon\Carbon::parse($app->applied_at)->format('M d, Y') : 'N/A' }}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($interview)
                                            <span class="text-indigo-700 font-semibold block">
                                                {{ \Carbon\Carbon::parse($interview->scheduled_at)->format('M d, h:i A') }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 uppercase font-bold">
                                                {{ str_replace('_', ' ', $interview->status) }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($app->getEffectiveResumePath())
                                                <a href="{{ route('company.applicants.resume', $app) }}" target="_blank"
                                                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition-colors">
                                                    CV
                                                </a>
                                            @endif
                                            @if ($student)
                                                <a href="{{ route('company.students.show', $student) }}"
                                                   class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-[#059669] text-[11px] font-semibold transition-colors">
                                                    Profile
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($applications->hasPages())
                    <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50 rounded-b-3xl">
                        {{ $applications->links() }}
                    </div>
                @endif
            @else
                <div class="py-16 text-center space-y-2 rounded-b-3xl">
                    <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-300 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-file-circle-xmark text-2xl"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-700">No hiring records match your filters</h3>
                    <p class="text-xs text-slate-400">Try adjusting the job listing, status, or date range.</p>
                </div>
            @endif
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('reportDatePicker', (initial = '', placeholder = 'Select date') => ({
                open: false,
                value: initial || '',
                placeholder,
                viewYear: new Date().getFullYear(),
                viewMonth: new Date().getMonth(),
                monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                init() {
                    if (this.value) {
                        const d = new Date(this.value + 'T00:00:00');
                        if (!isNaN(d.getTime())) {
                            this.viewYear = d.getFullYear();
                            this.viewMonth = d.getMonth();
                        }
                    }
                },
                get displayLabel() {
                    if (!this.value) return this.placeholder;
                    const d = new Date(this.value + 'T00:00:00');
                    if (isNaN(d.getTime())) return this.placeholder;
                    return `${this.shortMonths[d.getMonth()]} ${String(d.getDate()).padStart(2, '0')}, ${d.getFullYear()}`;
                },
                get calendarCells() {
                    const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
                    const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
                    const cells = [];
                    for (let i = 0; i < firstDay; i++) cells.push({ day: null });
                    for (let d = 1; d <= daysInMonth; d++) cells.push({ day: d });
                    return cells;
                },
                prevMonth() {
                    if (this.viewMonth === 0) { this.viewMonth = 11; this.viewYear--; }
                    else { this.viewMonth--; }
                },
                nextMonth() {
                    if (this.viewMonth === 11) { this.viewMonth = 0; this.viewYear++; }
                    else { this.viewMonth++; }
                },
                selectDay(day) {
                    const mm = String(this.viewMonth + 1).padStart(2, '0');
                    const dd = String(day).padStart(2, '0');
                    this.value = `${this.viewYear}-${mm}-${dd}`;
                    this.open = false;
                    this.$nextTick(() => this.$el.closest('form')?.submit());
                },
                clearDate() {
                    this.value = '';
                    this.open = false;
                    this.$nextTick(() => this.$el.closest('form')?.submit());
                },
                pickToday() {
                    const now = new Date();
                    this.viewYear = now.getFullYear();
                    this.viewMonth = now.getMonth();
                    this.selectDay(now.getDate());
                },
                isSelected(day) {
                    if (!this.value) return false;
                    const mm = String(this.viewMonth + 1).padStart(2, '0');
                    const dd = String(day).padStart(2, '0');
                    return this.value === `${this.viewYear}-${mm}-${dd}`;
                },
                isToday(day) {
                    const now = new Date();
                    return now.getFullYear() === this.viewYear && now.getMonth() === this.viewMonth && now.getDate() === day;
                }
            }));
        });
    </script>
</x-layout>
