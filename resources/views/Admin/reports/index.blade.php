<x-layout>
    <div class="space-y-6">

        <!-- Page Header & Export Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">Reports</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Comprehensive placement analytics, employer hiring pipelines, and student outcomes.</p>
            </div>

            <!-- Export Buttons -->
            <div class="flex items-center gap-2">
                @if($stats['total_applications'] > 0)
                    <a href="{{ route('admin.reports.exportCsv', request()->query()) }}"
                       class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] text-white text-xs font-bold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                        <span>Export CSV ({{ number_format($stats['total_applications']) }})</span>
                    </a>
                @else
                    <button type="button" disabled title="No matching records to export"
                            class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669]/50 text-white/90 text-xs font-bold cursor-not-allowed">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                        <span>Export CSV (0)</span>
                    </button>
                @endif

                <a href="{{ route('admin.reports.print', request()->query()) }}" target="_blank"
                   class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-slate-800 hover:bg-slate-900 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Print / PDF</span>
                </a>
            </div>
        </div>

        <!-- KPI Summary Metric Cards (Live Filtered Metrics) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Applications -->
            <a href="{{ route('admin.reports.index', array_merge(request()->except('page'), ['status' => 'all'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-blue-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-file-lines w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Total Applications</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_applications']) }}</div>
                </div>
            </a>

            <!-- Accepted Placements -->
            <a href="{{ route('admin.reports.index', array_merge(request()->except('page'), ['status' => 'accepted'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-emerald-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#059669] flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-circle-check w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Accepted Placements</span>
                    <div class="text-xl font-black text-[#059669] mt-0.5">{{ number_format($stats['total_accepted']) }}</div>
                    <div class="text-[11px] font-medium text-emerald-700/80 mt-0.5">
                        {{ number_format($stats['unique_students_placed']) }} unique {{ Str::plural('student', $stats['unique_students_placed']) }}
                    </div>
                </div>
            </a>

            <!-- Placement Rate -->
            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-chart-pie w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Placement Success Rate</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ $stats['placement_rate'] }}%</div>
                    <div class="text-[11px] font-medium text-gray-400 mt-0.5">
                        {{ $status === 'all' ? 'Excl. withdrawn' : 'Filtered status' }}
                    </div>
                </div>
            </div>

            <!-- Hiring Partner Companies -->
            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-building-user w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Active Hiring Partners</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_companies_hiring']) }}</div>
                </div>
            </div>
        </div>

        <!-- Unified Modern Table Card (Filter Toolbar + Data Table) -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-visible">
            <!-- Integrated Filter & Search Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 rounded-t-3xl">
                <form action="{{ route('admin.reports.index') }}" method="GET" class="space-y-2.5">
                    <!-- Row 1: All Filter Dropdowns & Date Range -->
                    <div class="flex flex-wrap xl:flex-nowrap items-center gap-1.5">
                    <!-- Status Filter Dropdown -->
                    <div class="relative"
                         x-data="{
                             open: false,
                             statusVal: '{{ $status }}',
                             options: [
                                 { value: 'all', label: 'All Statuses', dot: 'bg-slate-400' },
                                 { value: 'offered', label: 'Offer Sent', dot: 'bg-indigo-600 ring-2 ring-indigo-100' },
                                 { value: 'accepted', label: 'Accepted', dot: 'bg-emerald-500 ring-2 ring-emerald-100' },
                                 { value: 'declined', label: 'Offer Declined', dot: 'bg-rose-500 ring-2 ring-rose-100' },
                                 { value: 'shortlisted', label: 'Shortlisted', dot: 'bg-indigo-500 ring-2 ring-indigo-100' },
                                 { value: 'interviewed', label: 'Interviewed', dot: 'bg-amber-500 ring-2 ring-amber-100' },
                                 { value: 'under_review', label: 'Under Review', dot: 'bg-purple-500 ring-2 ring-purple-100' },
                                 { value: 'pending', label: 'Pending', dot: 'bg-sky-500 ring-2 ring-sky-100' },
                                 { value: 'rejected', label: 'Rejected', dot: 'bg-rose-500 ring-2 ring-rose-100' },
                                 { value: 'withdrawn', label: 'Withdrawn', dot: 'bg-slate-500 ring-2 ring-slate-200' }
                             ],
                             get currentOption() {
                                 return this.options.find(o => o.value === this.statusVal) || this.options[0];
                             },
                             select(val) {
                                 this.statusVal = val;
                                 this.open = false;
                                 $nextTick(() => $el.closest('form').submit());
                             }
                         }">
                        <input type="hidden" name="status" :value="statusVal">
                        <button type="button"
                                @click="open = !open"
                                class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer whitespace-nowrap">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="currentOption.dot"></span>
                                <span x-text="currentOption.label"></span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                        </button>
                        <div x-show="open"
                             x-cloak
                             @click.outside="open = false"
                             @keydown.escape.window="open = false"
                             class="absolute left-0 top-full z-40 mt-1.5 w-48 rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                             style="display: none;">
                            <template x-for="item in options" :key="item.value">
                                <button type="button"
                                        @click="select(item.value)"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="statusVal === item.value ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-2 h-2 rounded-full shrink-0" :class="item.dot"></span>
                                        <span x-text="item.label"></span>
                                    </div>
                                    <i x-show="statusVal === item.value" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Opportunity Type Filter Dropdown -->
                    <div class="relative"
                         x-data="{
                             open: false,
                             typeVal: '{{ $opportunityType }}',
                             options: [
                                 { value: 'all', label: 'All Types' },
                                 { value: 'internship', label: 'Internships' },
                                 { value: 'job', label: 'Career Jobs (All)' },
                                 { value: 'full_time', label: 'Full-Time' },
                                 { value: 'part_time', label: 'Part-Time' },
                                 { value: 'contract', label: 'Contract' }
                             ],
                             get currentLabel() {
                                 return (this.options.find(o => o.value === this.typeVal) || this.options[0]).label;
                             },
                             select(val) {
                                 this.typeVal = val;
                                 this.open = false;
                                 $nextTick(() => $el.closest('form').submit());
                             }
                         }">
                        <input type="hidden" name="opportunity_type" :value="typeVal">
                        <button type="button"
                                @click="open = !open"
                                class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer whitespace-nowrap">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-briefcase text-[11px] text-gray-400"></i>
                                <span x-text="currentLabel"></span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                        </button>
                        <div x-show="open"
                             x-cloak
                             @click.outside="open = false"
                             @keydown.escape.window="open = false"
                             class="absolute left-0 top-full z-40 mt-1.5 w-44 rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                             style="display: none;">
                            <template x-for="item in options" :key="item.value">
                                <button type="button"
                                        @click="select(item.value)"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="typeVal === item.value ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span x-text="item.label"></span>
                                    <i x-show="typeVal === item.value" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Company Filter Dropdown -->
                    @if($companies->isNotEmpty())
                        <div class="relative"
                             x-data="{
                                 open: false,
                                 compVal: '{{ $company }}',
                                 compLabels: @js($companies->pluck('company_name', 'id')),
                                 get currentLabel() {
                                     return this.compVal === 'all' ? 'All Companies' : (this.compLabels[this.compVal] || 'All Companies');
                                 },
                                 select(val) {
                                     this.compVal = val;
                                     this.open = false;
                                     $nextTick(() => $el.closest('form').submit());
                                 }
                             }">
                            <input type="hidden" name="company" :value="compVal">
                            <button type="button"
                                    @click="open = !open"
                                    class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer max-w-[145px]">
                                <span class="flex items-center gap-2 truncate">
                                    <i class="fa-solid fa-building text-[11px] text-gray-400 shrink-0"></i>
                                    <span class="truncate" x-text="currentLabel"></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                            </button>
                            <div x-show="open"
                                 x-cloak
                                 @click.outside="open = false"
                                 @keydown.escape.window="open = false"
                                 class="absolute left-0 top-full z-40 mt-1.5 w-56 max-h-60 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                                 style="display: none;">
                                <button type="button"
                                        @click="select('all')"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="compVal === 'all' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span>All Companies</span>
                                    <i x-show="compVal === 'all'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                                @foreach($companies as $compOpt)
                                    <button type="button"
                                            @click="select('{{ $compOpt->id }}')"
                                            class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                            :class="compVal === '{{ $compOpt->id }}' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                        <span class="truncate">{{ $compOpt->company_name }}</span>
                                        <i x-show="compVal === '{{ $compOpt->id }}'" class="fa-solid fa-check text-[10px] text-[#059669] shrink-0"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Department Filter Dropdown -->
                    @if($departments->isNotEmpty())
                        <div class="relative"
                             x-data="{
                                 open: false,
                                 deptVal: '{{ $department }}',
                                 get currentLabel() {
                                     return this.deptVal === 'all' ? 'All Departments' : this.deptVal;
                                 },
                                 select(val) {
                                     this.deptVal = val;
                                     this.open = false;
                                     $nextTick(() => $el.closest('form').submit());
                                 }
                             }">
                            <input type="hidden" name="department" :value="deptVal">
                            <button type="button"
                                    @click="open = !open"
                                    class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer max-w-[145px]">
                                <span class="flex items-center gap-2 truncate">
                                    <i class="fa-solid fa-building-columns text-[11px] text-gray-400 shrink-0"></i>
                                    <span class="truncate" x-text="currentLabel"></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                            </button>
                            <div x-show="open"
                                 x-cloak
                                 @click.outside="open = false"
                                 @keydown.escape.window="open = false"
                                 class="absolute left-0 top-full z-40 mt-1.5 w-56 max-h-60 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                                 style="display: none;">
                                <button type="button"
                                        @click="select('all')"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="deptVal === 'all' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span>All Departments</span>
                                    <i x-show="deptVal === 'all'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                                @foreach($departments as $dept)
                                    <button type="button"
                                            @click="select('{{ addslashes($dept) }}')"
                                            class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                            :class="deptVal === '{{ addslashes($dept) }}' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                        <span class="truncate">{{ $dept }}</span>
                                        <i x-show="deptVal === '{{ addslashes($dept) }}'" class="fa-solid fa-check text-[10px] text-[#059669] shrink-0"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Major Filter Dropdown -->
                    @if($majors->isNotEmpty())
                        <div class="relative"
                             x-data="{
                                 open: false,
                                 majorVal: '{{ addslashes($major) }}',
                                 get currentLabel() {
                                     return this.majorVal === 'all' ? 'All Majors' : this.majorVal;
                                 },
                                 select(val) {
                                     this.majorVal = val;
                                     this.open = false;
                                     $nextTick(() => $el.closest('form').submit());
                                 }
                             }">
                            <input type="hidden" name="major" :value="majorVal">
                            <button type="button"
                                    @click="open = !open"
                                    class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer max-w-[145px]">
                                <span class="flex items-center gap-2 truncate">
                                    <i class="fa-solid fa-graduation-cap text-[11px] text-gray-400 shrink-0"></i>
                                    <span class="truncate" x-text="currentLabel"></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                            </button>
                            <div x-show="open"
                                 x-cloak
                                 @click.outside="open = false"
                                 @keydown.escape.window="open = false"
                                 class="absolute left-0 top-full z-40 mt-1.5 w-56 max-h-60 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                                 style="display: none;">
                                <button type="button"
                                        @click="select('all')"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="majorVal === 'all' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span>All Majors</span>
                                    <i x-show="majorVal === 'all'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                                @foreach($majors as $maj)
                                    <button type="button"
                                            @click="select('{{ addslashes($maj) }}')"
                                            class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                            :class="majorVal === '{{ addslashes($maj) }}' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                        <span class="truncate">{{ $maj }}</span>
                                        <i x-show="majorVal === '{{ addslashes($maj) }}'" class="fa-solid fa-check text-[10px] text-[#059669] shrink-0"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Cohort Graduation Year Dropdown -->
                    @if($cohorts->isNotEmpty())
                        <div class="relative"
                             x-data="{
                                 open: false,
                                 cohortVal: '{{ $cohort }}',
                                 get currentLabel() {
                                     return this.cohortVal === 'all' ? 'All Cohorts' : 'Cohort ' + this.cohortVal;
                                 },
                                 select(val) {
                                     this.cohortVal = val;
                                     this.open = false;
                                     $nextTick(() => $el.closest('form').submit());
                                 }
                             }">
                            <input type="hidden" name="cohort" :value="cohortVal">
                            <button type="button"
                                    @click="open = !open"
                                    class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer whitespace-nowrap">
                                <span class="flex items-center gap-2">
                                    <i class="fa-solid fa-users text-[11px] text-gray-400"></i>
                                    <span x-text="currentLabel"></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                            </button>
                            <div x-show="open"
                                 x-cloak
                                 @click.outside="open = false"
                                 @keydown.escape.window="open = false"
                                 class="absolute left-0 top-full z-40 mt-1.5 w-40 max-h-48 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                                 style="display: none;">
                                <button type="button"
                                        @click="select('all')"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="cohortVal === 'all' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span>All Cohorts</span>
                                    <i x-show="cohortVal === 'all'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                                @foreach($cohorts as $coh)
                                    <button type="button"
                                            @click="select('{{ $coh }}')"
                                            class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                            :class="cohortVal === '{{ $coh }}' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                        <span>Cohort {{ $coh }}</span>
                                        <i x-show="cohortVal === '{{ $coh }}'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Year Filter Dropdown -->
                    @if($years->isNotEmpty())
                        <div class="relative"
                             x-data="{
                                 open: false,
                                 yearVal: '{{ $year }}',
                                 get currentLabel() {
                                     return this.yearVal === 'all' ? 'All Years' : this.yearVal;
                                 },
                                 select(val) {
                                     this.yearVal = val;
                                     this.open = false;
                                     $nextTick(() => $el.closest('form').submit());
                                 }
                             }">
                            <input type="hidden" name="year" :value="yearVal">
                            <button type="button"
                                    @click="open = !open"
                                    class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer whitespace-nowrap">
                                <span class="flex items-center gap-2">
                                    <i class="fa-regular fa-calendar text-[11px] text-gray-400"></i>
                                    <span x-text="currentLabel"></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
                            </button>
                            <div x-show="open"
                                 x-cloak
                                 @click.outside="open = false"
                                 @keydown.escape.window="open = false"
                                 class="absolute left-0 top-full z-40 mt-1.5 w-36 max-h-48 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
                                 style="display: none;">
                                <button type="button"
                                        @click="select('all')"
                                        class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="yearVal === 'all' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <span>All Years</span>
                                    <i x-show="yearVal === 'all'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                </button>
                                @foreach($years as $yr)
                                    <button type="button"
                                            @click="select('{{ $yr }}')"
                                            class="w-full flex items-center justify-between px-3 py-1.5 text-xs rounded-xl transition-all cursor-pointer text-left"
                                            :class="yearVal === '{{ $yr }}' ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                        <span>{{ $yr }}</span>
                                        <i x-show="yearVal === '{{ $yr }}'" class="fa-solid fa-check text-[10px] text-[#059669]"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Date Range Pickers -->
                    <div class="flex items-center gap-1.5">
                        <x-date-picker name="date_from" :value="$dateFrom" placeholder="From Date" />
                        <span class="text-slate-400 text-xs">–</span>
                        <x-date-picker name="date_to" :value="$dateTo" placeholder="To Date" />
                    </div>
                    </div>

                    <!-- Row 2: Search Input & Reset Button -->
                    <div class="flex items-center gap-2.5">
                        <div class="relative flex-1 flex items-center">
                            <span class="absolute left-3 text-slate-400 pointer-events-none">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   value="{{ $search }}"
                                   placeholder="Search student, email, ID, company..."
                                   class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs bg-slate-50/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 focus:outline-hidden text-slate-800 placeholder-slate-400 transition-all">
                            @if(!empty($search))
                                <a href="{{ route('admin.reports.index', request()->except('search', 'page')) }}"
                                   title="Clear search"
                                   class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                    <i class="fa-solid fa-xmark text-[10px]"></i>
                                </a>
                            @endif
                        </div>

                        @if($status !== 'all' || $opportunityType !== 'all' || $department !== 'all' || $major !== 'all' || $cohort !== 'all' || $company !== 'all' || $year !== 'all' || $dateFrom !== '' || $dateTo !== '' || !empty($search))
                            <a href="{{ route('admin.reports.index') }}"
                               class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($applications->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3.5 px-6 whitespace-nowrap">Student</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Academic Program</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Company</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Job Role &amp; Stipend</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
                                <th class="py-3.5 px-6 text-right whitespace-nowrap">Applied</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($applications as $app)
                                @php
                                    $student = $app->studentProfile;
                                    $user = $student?->user;
                                    $post = $app->internshipPost;
                                    $comp = $post?->companyProfile;
                                    $initials = strtoupper(substr($user?->name ?: 'ST', 0, 2));
                                    $hasAvatar = (bool) ($user?->has_avatar && $user?->avatar_url);
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <!-- Student -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            @if($hasAvatar)
                                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-9 h-9 rounded-xl object-cover border border-slate-200 shrink-0 shadow-xs">
                                            @else
                                                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200/80 flex items-center justify-center font-extrabold text-xs shrink-0">
                                                    {{ $initials }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-extrabold text-[#111827] text-sm truncate">{{ $user?->name ?? 'N/A' }}</div>
                                                <span class="text-gray-500 text-xs block truncate">{{ $user?->email ?? 'N/A' }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Academic Program -->
                                    <td class="py-4 px-4 text-gray-600">
                                        <div class="font-bold text-[#111827] whitespace-nowrap">{{ $student?->student_id_number ?: 'ID Unassigned' }}</div>
                                        <span class="text-xs text-gray-600 block truncate">{{ $student?->major ?: 'General' }}</span>
                                        <div class="flex items-center gap-1.5 text-[11px] text-gray-400 mt-0.5 flex-wrap">
                                            <span class="truncate">{{ $student?->department ?: 'N/A' }}</span>
                                            @if($student?->gpa !== null)
                                                <span>•</span>
                                                <span class="font-bold text-[#059669] whitespace-nowrap">GPA: {{ number_format($student->gpa, 2) }}</span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Company -->
                                    <td class="py-4 px-4 text-gray-600">
                                        <div class="font-bold text-[#111827] whitespace-nowrap">{{ $comp?->company_name ?: 'Unnamed Company' }}</div>
                                        <span class="text-gray-500 text-[11px] block truncate">{{ $comp?->industry ?: 'N/A' }}</span>
                                        @if($comp?->location)
                                            <span class="text-gray-400 text-[11px] block truncate mt-0.5">
                                                <i class="fa-solid fa-location-dot text-[10px] mr-1"></i>{{ $comp->location }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Job Role & Stipend -->
                                    <td class="py-4 px-4 text-gray-600">
                                        <div class="font-bold text-gray-900 text-xs line-clamp-1">{{ $post?->title }}</div>
                                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                                            @if($post?->category)
                                                <span class="text-[10px] px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200/80 whitespace-nowrap">
                                                    {{ $post->category }}
                                                </span>
                                            @endif
                                            <span class="text-[11px] font-bold text-[#059669] whitespace-nowrap">
                                                {{ $post?->stipend ? '$' . number_format($post->stipend, 0) . '/mo' : 'Standard' }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Status -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <x-status-badge :status="$app->status" />
                                    </td>

                                    <!-- Applied Date -->
                                    <td class="py-4 px-6 text-right text-gray-500 text-[11px] whitespace-nowrap">
                                        <div class="font-medium text-slate-700">{{ $app->applied_at ? $app->applied_at->format('M d, Y') : ($app->created_at ? $app->created_at->format('M d, Y') : 'N/A') }}</div>
                                        @if($app->reviewed_at)
                                            <span class="text-[10px] text-gray-400 block mt-0.5">Reviewed: {{ $app->reviewed_at->format('M d') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($applications->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                        {{ $applications->links() }}
                    </div>
                @endif
            @else
                <div class="py-16 text-center text-gray-400 space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                        <i class="fa-solid fa-file-invoice text-xl"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#111827]">No Placement Records Found</h3>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto">No application records match the current filter selection.</p>
                </div>
            @endif
        </div>

    </div>
</x-layout>
