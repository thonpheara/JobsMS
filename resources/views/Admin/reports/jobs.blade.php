<x-layout>
    <div class="space-y-6">

        <!-- Page Header & Export Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">Job Posts Report</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Comprehensive analytics on posted internships, career jobs, slots, and applicant demand.</p>
            </div>

            <!-- Export Buttons -->
            <div class="flex items-center gap-2">
                @if($stats['total_posts'] > 0)
                    <a href="{{ route('admin.reports.jobs.exportCsv', request()->query()) }}"
                       class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] text-white text-xs font-bold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                        <span>Export CSV ({{ number_format($stats['total_posts']) }})</span>
                    </a>
                @else
                    <button type="button" disabled title="No matching records to export"
                            class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669]/50 text-white/90 text-xs font-bold cursor-not-allowed">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                        <span>Export CSV (0)</span>
                    </button>
                @endif

                <a href="{{ route('admin.reports.jobs.print', request()->query()) }}" target="_blank"
                   class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-slate-800 hover:bg-slate-900 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Print / PDF</span>
                </a>
            </div>
        </div>

        <!-- KPI Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.reports.jobs', array_merge(request()->except('page'), ['status' => 'all'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-blue-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-briefcase w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Total Job Posts</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_posts']) }}</div>
                </div>
            </a>

            <a href="{{ route('admin.reports.jobs', array_merge(request()->except('page'), ['status' => 'approved'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-emerald-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#059669] flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-circle-check w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Approved Posts</span>
                    <div class="text-xl font-black text-[#059669] mt-0.5">{{ number_format($stats['approved_posts']) }}</div>
                    <div class="text-[11px] font-medium text-amber-600 mt-0.5">{{ number_format($stats['pending_posts']) }} pending</div>
                </div>
            </a>

            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-users w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Total Applicants</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_applicants']) }}</div>
                </div>
            </div>

            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-chair w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Total Available Slots</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_slots']) }}</div>
                </div>
            </div>
        </div>

        <!-- Unified Table Card -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-visible">
            <!-- Filter Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 rounded-t-3xl">
                <form action="{{ route('admin.reports.jobs') }}" method="GET" class="space-y-2.5">
                    <!-- Row 1: All Filter Dropdowns & Date Range -->
                    <div class="flex flex-wrap xl:flex-nowrap items-center gap-1.5">
                    <!-- Status -->
                    <x-filter-select
                        name="status"
                        :value="$status"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Statuses', 'dot' => 'bg-slate-400'],
                            ['value' => 'approved', 'label' => 'Approved', 'dot' => 'bg-emerald-500'],
                            ['value' => 'pending_approval', 'label' => 'Pending Approval', 'dot' => 'bg-amber-500'],
                            ['value' => 'rejected', 'label' => 'Rejected', 'dot' => 'bg-rose-500'],
                            ['value' => 'closed', 'label' => 'Closed', 'dot' => 'bg-slate-500'],
                            ['value' => 'expired', 'label' => 'Expired', 'dot' => 'bg-orange-500'],
                        ]"
                    />

                    <!-- Opportunity Type -->
                    <x-filter-select
                        name="opportunity_type"
                        :value="$opportunityType"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Types', 'icon' => 'fa-solid fa-briefcase'],
                            ['value' => 'internship', 'label' => 'Internships', 'icon' => 'fa-solid fa-graduation-cap'],
                            ['value' => 'job', 'label' => 'Career Jobs (All)', 'icon' => 'fa-solid fa-building'],
                            ['value' => 'full_time', 'label' => 'Full-Time', 'icon' => 'fa-solid fa-clock'],
                            ['value' => 'part_time', 'label' => 'Part-Time', 'icon' => 'fa-regular fa-clock'],
                            ['value' => 'contract', 'label' => 'Contract', 'icon' => 'fa-solid fa-file-signature'],
                        ]"
                    />

                    <!-- Work Mode -->
                    <x-filter-select
                        name="type"
                        :value="$workType"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Work Modes', 'icon' => 'fa-solid fa-laptop-house'],
                            ['value' => 'on_site', 'label' => 'On-Site', 'icon' => 'fa-solid fa-building'],
                            ['value' => 'remote', 'label' => 'Remote', 'icon' => 'fa-solid fa-house-laptop'],
                            ['value' => 'hybrid', 'label' => 'Hybrid', 'icon' => 'fa-solid fa-arrows-left-right'],
                        ]"
                    />

                    <!-- Category -->
                    @if($categories->isNotEmpty())
                        @php
                            $categoryOptions = array_merge(
                                [['value' => 'all', 'label' => 'All Categories', 'icon' => 'fa-solid fa-layer-group']],
                                $categories->map(fn ($c) => ['value' => $c, 'label' => $c])->toArray()
                            );
                        @endphp
                        <x-filter-select name="category" :value="$category" auto-submit compact :options="$categoryOptions" />
                    @endif

                    <!-- Company -->
                    @if($companies->isNotEmpty())
                        @php
                            $companyOptions = array_merge(
                                [['value' => 'all', 'label' => 'All Companies', 'icon' => 'fa-solid fa-building']],
                                $companies->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->company_name])->toArray()
                            );
                        @endphp
                        <x-filter-select name="company" :value="$company" auto-submit compact :options="$companyOptions" />
                    @endif

                    <!-- Date Range -->
                    <div class="flex items-center gap-1.5">
                        <x-date-picker name="date_from" :value="$dateFrom" placeholder="From Date" />
                        <span class="text-slate-400 text-xs">–</span>
                        <x-date-picker name="date_to" :value="$dateTo" placeholder="To Date" />
                    </div>
                    </div>

                    <!-- Row 2: Search & Reset -->
                    <div class="flex items-center gap-2.5">
                        <div class="relative flex-1 flex items-center">
                            <span class="absolute left-3 text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   value="{{ $search }}"
                                   placeholder="Search job title, category, location, company..."
                                   class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs bg-slate-50/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 focus:outline-hidden text-slate-800 placeholder-slate-400 transition-all">
                            @if(!empty($search))
                                <a href="{{ route('admin.reports.jobs', request()->except('search', 'page')) }}"
                                   class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                    <i class="fa-solid fa-xmark text-[10px]"></i>
                                </a>
                            @endif
                        </div>

                        @if($status !== 'all' || $opportunityType !== 'all' || $workType !== 'all' || $category !== 'all' || $company !== 'all' || $dateFrom !== '' || $dateTo !== '' || !empty($search))
                            <a href="{{ route('admin.reports.jobs') }}"
                               class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset</span>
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
                                <th class="py-3.5 px-6 whitespace-nowrap">Job Role</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Company</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Type &amp; Mode</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Pipeline (Apps / Slots)</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
                                <th class="py-3.5 px-6 text-right whitespace-nowrap">Deadline</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($posts as $post)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-6">
                                        <div class="font-bold text-slate-900">{{ $post->title }}</div>
                                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px]">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">{{ $post->category ?? 'General IT' }}</span>
                                            <span class="text-emerald-700 font-bold">{{ $post->compensation_display }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-800">{{ $post->companyProfile?->company_name ?? 'N/A' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $post->location ?? 'Cambodia' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-800">{{ $post->opportunity_type_label }}</div>
                                        <div class="text-[11px] text-slate-500">{{ ucfirst(str_replace('_', '-', $post->type ?? 'on_site')) }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-slate-800">{{ $post->applications_count }} {{ Str::plural('applicant', $post->applications_count) }}</div>
                                        <div class="text-[11px] text-emerald-700 font-medium">{{ $post->accepted_count }} / {{ $post->slots ?? 1 }} slots filled</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @php
                                            $badgeClass = match($post->status) {
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'pending_approval' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                                            {{ ucfirst(str_replace('_', ' ', $post->status ?? 'pending')) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6 text-right text-slate-600">
                                        <div class="font-semibold">{{ $post->deadline ? $post->deadline->format('M d, Y') : 'N/A' }}</div>
                                        <div class="text-[11px] text-slate-400">Posted {{ $post->created_at?->format('M d') }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $posts->links() }}
                </div>
            @else
                <div class="p-12 text-center space-y-2">
                    <i class="fa-solid fa-briefcase text-3xl text-slate-300"></i>
                    <p class="text-sm font-bold text-slate-700">No job posts match your current filters</p>
                    <p class="text-xs text-slate-500">Try adjusting or resetting your filter criteria.</p>
                </div>
            @endif
        </div>
    </div>
</x-layout>
