<x-layout>
    <div class="space-y-6">

        <!-- Institutional Metric KPI Cards (4 Metrics Overview) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Total Accounts -->
            <a href="{{ route('admin.users.index') }}" class="group block p-5 rounded-2xl bg-white border border-[#E5E7EB] shadow-xs hover:border-[#059669]/40 hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Total Accounts</span>
                    <div class="w-10 h-10 rounded-xl bg-[#D1FAE5] text-[#059669] border border-[#A7F3D0]/60 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-users w-4.5 h-4.5"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-2">
                    <h3 class="text-2xl font-black text-[#111827]">{{ $stats['total_accounts'] }}</h3>
                    <span class="text-[10px] font-bold text-[#059669] group-hover:underline">
                        {{ $stats['active_accounts'] }} Active
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Total registered users</p>
            </a>

            <!-- 2. Students -->
            <a href="{{ route('admin.users.index', ['role' => 'student']) }}" class="group block p-5 rounded-2xl bg-white border border-[#E5E7EB] shadow-xs hover:border-[#059669]/40 hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Students</span>
                    <div class="w-10 h-10 rounded-xl bg-[#D1FAE5] text-[#059669] border border-[#A7F3D0]/60 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-graduation-cap w-4.5 h-4.5"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-2">
                    <h3 class="text-2xl font-black text-[#111827]">{{ $stats['total_students'] }}</h3>
                    <span class="text-[10px] font-bold text-[#059669] opacity-80 group-hover:opacity-100 group-hover:underline">
                        Manage &rarr;
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Registered student accounts</p>
            </a>

            <!-- 3. Companies -->
            <a href="{{ route('admin.companies.index', ($stats['pending_companies'] ?? 0) > 0 ? ['status' => 'pending'] : []) }}" class="group block p-5 rounded-2xl bg-white border border-[#E5E7EB] shadow-xs hover:border-[#059669]/40 hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Companies</span>
                    <div class="w-10 h-10 rounded-xl bg-[#D1FAE5] text-[#059669] border border-[#A7F3D0]/60 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-building w-4.5 h-4.5"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-2">
                    <h3 class="text-2xl font-black text-[#111827]">{{ $stats['total_companies'] }}</h3>
                    @if(!empty($stats['pending_companies']) && $stats['pending_companies'] > 0)
                        <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 group-hover:bg-amber-100 transition-colors">
                            {{ $stats['pending_companies'] }} Needs Review
                        </span>
                    @else
                        <span class="text-[10px] font-bold text-[#059669] group-hover:underline">
                            Manage &rarr;
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-1">Registered employer partners</p>
            </a>

            <!-- 4. Confirmed Placements -->
            <a href="{{ route('admin.reports.index', ['status' => 'accepted']) }}" class="group block p-5 rounded-2xl bg-white border border-[#E5E7EB] shadow-xs hover:border-[#059669]/40 hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Confirmed Placements</span>
                    <div class="w-10 h-10 rounded-xl bg-[#D1FAE5] text-[#059669] border border-[#A7F3D0]/60 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-award w-4.5 h-4.5"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-2">
                    <h3 class="text-2xl font-black text-[#059669]">{{ $stats['total_placements'] }}</h3>
                    <span class="text-[10px] font-bold text-[#059669] group-hover:underline">
                        View Report &rarr;
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Students placed in jobs &amp; internships</p>
            </a>
        </div>

        <!-- Analytics & Job Moderation Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            
            <!-- Left: Application & Placement Trends Chart (lg:col-span-7) -->
            <div class="lg:col-span-7 p-6 sm:p-7 rounded-3xl bg-white border border-[#E5E7EB] shadow-xs flex flex-col justify-between min-h-[390px]"
                 x-data="applicantGrowthChart({{ \Illuminate\Support\Js::from($chartData) }})">
                
                <!-- Card Header with Title & Period Filter -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 shrink-0">
                    <div>
                        <h4 class="text-lg font-bold text-[#111827] tracking-tight">Application & Placement Trends</h4>
                        <p class="text-xs sm:text-sm text-gray-500 mt-0.5 font-medium">Monthly student applications submitted vs. accepted placements</p>
                    </div>

                    <!-- Segmented Pill Switcher -->
                    <div class="inline-flex items-center gap-1 self-start sm:self-auto bg-slate-100/90 border border-slate-200/60 p-1 rounded-xl shrink-0">
                        <button type="button" 
                                @click="setPeriod('thisYear')" 
                                :class="period === 'thisYear' ? 'bg-white text-[#059669] shadow-sm ring-1 ring-slate-200/80 font-semibold' : 'text-slate-600 hover:text-slate-900 bg-transparent font-medium'"
                                class="px-3.5 py-1.5 text-xs rounded-lg transition-all cursor-pointer">
                            This Year
                        </button>
                        <button type="button" 
                                @click="setPeriod('lastYear')" 
                                :class="period === 'lastYear' ? 'bg-white text-[#059669] shadow-sm ring-1 ring-slate-200/80 font-semibold' : 'text-slate-600 hover:text-slate-900 bg-transparent font-medium'"
                                class="px-3.5 py-1.5 text-xs rounded-lg transition-all cursor-pointer">
                            Last Year
                        </button>
                    </div>
                </div>

                <!-- Chart Canvas Area -->
                <div class="relative w-full flex-1 min-h-[240px] my-3">
                    <canvas id="applicantGrowthCanvas" class="w-full h-full"></canvas>
                </div>

                <!-- Bottom Legend matching user choice: Total Applied vs Accepted Placements -->
                <div class="flex items-center justify-center gap-7 pt-2 pb-1 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-3 rounded-xs bg-[#2563EB] inline-block"></span>
                        <span class="text-xs font-semibold text-gray-700">Total Applied</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-3 rounded-xs bg-[#10B981] inline-block"></span>
                        <span class="text-xs font-semibold text-gray-700">Accepted Placements</span>
                    </div>
                </div>
            </div>

            <!-- Right: Application Status Donut Chart (lg:col-span-5) -->
            <div class="lg:col-span-5 p-6 sm:p-7 rounded-3xl bg-white border border-[#E5E7EB] shadow-xs flex flex-col justify-between min-h-[390px]"
                 x-data="applicationStatusDonutChart({{ \Illuminate\Support\Js::from($donutData) }})">
                
                <!-- Card Header -->
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100 shrink-0">
                    <div>
                        <h4 class="text-lg font-bold text-[#111827] tracking-tight flex items-center gap-2">
                            <span>Application Outcomes</span>
                        </h4>
                        <p class="text-xs text-gray-500 mt-0.5 font-medium">Status distribution across student applications</p>
                    </div>
                    <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-[#059669] hover:underline whitespace-nowrap shrink-0 flex items-center gap-1">
                        <span>Reports</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Donut Canvas with Center KPI Metric -->
                <div class="relative w-full flex-1 min-h-[180px] my-2 flex items-center justify-center">
                    <canvas id="applicationStatusDonutCanvas" class="w-full h-full max-h-[195px]"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
                        <span class="text-2xl font-black text-[#111827] tracking-tight leading-none">{{ $donutData['total'] }}</span>
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">Applications</span>
                        @if($donutData['total'] > 0)
                            <span class="text-[10px] font-bold text-[#059669] bg-[#D1FAE5]/80 px-2 py-0.5 rounded-full mt-1 border border-[#A7F3D0]/60">
                                {{ $donutData['placementRate'] }}% Placed
                            </span>
                        @endif
                    </div>
                </div>

                <!-- 2x2 Clickable Categorical Legend with Counts & Percentages -->
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-100 shrink-0">
                    <!-- Accepted -->
                    <a href="{{ route('admin.reports.index', ['status' => 'accepted']) }}" class="flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/50 border border-emerald-100/70 hover:bg-emerald-50 hover:border-emerald-200 transition-colors">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#10B981] shrink-0"></span>
                            <span class="text-xs text-gray-700 font-medium truncate">Accepted</span>
                        </div>
                        <div class="text-right shrink-0 ml-1">
                            <span class="text-xs font-bold text-gray-900">{{ $donutData['counts']['accepted'] }}</span>
                            <span class="text-[10px] text-gray-500 font-medium">({{ $donutData['percentages']['accepted'] }}%)</span>
                        </div>
                    </a>

                    <!-- In Review -->
                    <a href="{{ route('admin.reports.index', ['status' => 'pending']) }}" class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/50 border border-amber-100/70 hover:bg-amber-50 hover:border-amber-200 transition-colors">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] shrink-0"></span>
                            <span class="text-xs text-gray-700 font-medium truncate">In Review</span>
                        </div>
                        <div class="text-right shrink-0 ml-1">
                            <span class="text-xs font-bold text-gray-900">{{ $donutData['counts']['pending'] }}</span>
                            <span class="text-[10px] text-gray-500 font-medium">({{ $donutData['percentages']['pending'] }}%)</span>
                        </div>
                    </a>

                    <!-- Interviewed -->
                    <a href="{{ route('admin.reports.index', ['status' => 'interviewed']) }}" class="flex items-center justify-between p-2.5 rounded-xl bg-blue-50/50 border border-blue-100/70 hover:bg-blue-50 hover:border-blue-200 transition-colors">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#3B82F6] shrink-0"></span>
                            <span class="text-xs text-gray-700 font-medium truncate">Interviewed</span>
                        </div>
                        <div class="text-right shrink-0 ml-1">
                            <span class="text-xs font-bold text-gray-900">{{ $donutData['counts']['interviewed'] }}</span>
                            <span class="text-[10px] text-gray-500 font-medium">({{ $donutData['percentages']['interviewed'] }}%)</span>
                        </div>
                    </a>

                    <!-- Rejected / Withdrawn -->
                    <a href="{{ route('admin.reports.index', ['status' => 'rejected']) }}" class="flex items-center justify-between p-2.5 rounded-xl bg-rose-50/50 border border-rose-100/70 hover:bg-rose-50 hover:border-rose-200 transition-colors">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#EF4444] shrink-0"></span>
                            <span class="text-xs text-gray-700 font-medium truncate" title="Rejected / Withdrawn">Rejected / Withdrawn</span>
                        </div>
                        <div class="text-right shrink-0 ml-1">
                            <span class="text-xs font-bold text-gray-900">{{ $donutData['counts']['rejected'] }}</span>
                            <span class="text-[10px] text-gray-500 font-medium">({{ $donutData['percentages']['rejected'] }}%)</span>
                        </div>
                    </a>
                </div>

                @if(!empty($stats['pending_posts']) && $stats['pending_posts'] > 0)
                    <div class="mt-3 flex items-center justify-between text-xs text-amber-800 bg-amber-50/80 px-3 py-2 rounded-xl border border-amber-200/60 shrink-0">
                        <span class="flex items-center gap-1.5 font-medium truncate">
                            <i class="fa-solid fa-clock-rotate-left text-amber-500"></i>
                            <span>{{ $stats['pending_posts'] }} job post(s) awaiting approval</span>
                        </span>
                        <a href="{{ route('admin.approvals.index', ['status' => 'pending_approval']) }}" class="font-bold text-amber-700 underline hover:text-amber-900 shrink-0 ml-2">Review Queue &rarr;</a>
                    </div>
                @endif
            </div>

        </div>

        @if($pendingCompanies->isNotEmpty() || $pendingPosts->isNotEmpty())
            <!-- Pending Moderation Queue -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Pending Company Verifications -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E7EB] shadow-xs flex flex-col">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 border border-amber-200/60 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-building-shield text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-base font-bold text-[#111827] tracking-tight truncate">Pending Companies</h4>
                                    @if(($stats['pending_companies'] ?? 0) > 0)
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200/70">
                                            {{ $stats['pending_companies'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 font-medium">Employer accounts awaiting verification</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.companies.index', ['status' => 'pending']) }}" class="text-xs font-semibold text-[#059669] hover:underline whitespace-nowrap shrink-0">
                            Review All &rarr;
                        </a>
                    </div>

                    @if($pendingCompanies->isNotEmpty())
                        <div class="divide-y divide-gray-100 mt-1">
                            @foreach($pendingCompanies as $company)
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-[#111827] truncate">{{ $company->company_name }}</p>
                                        <p class="text-xs text-gray-500 truncate mt-0.5">
                                            {{ $company->industry ?: 'General Industry' }}
                                            @if($company->location)
                                                &middot; {{ $company->location }}
                                            @endif
                                            &middot; {{ $company->created_at?->diffForHumans() }}
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.companies.index', ['status' => 'pending', 'search' => $company->company_name]) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#059669] bg-emerald-50 border border-emerald-200/70 hover:bg-emerald-100 transition-colors shrink-0">
                                        Review
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                            <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#059669] flex items-center justify-center mb-2">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <p class="text-sm font-semibold text-gray-700">All companies verified</p>
                            <p class="text-xs text-gray-500 mt-0.5">No pending employer registrations right now.</p>
                        </div>
                    @endif
                </div>

                <!-- Pending Job Post Approvals -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E7EB] shadow-xs flex flex-col">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#059669] border border-emerald-200/60 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-clipboard-check text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-base font-bold text-[#111827] tracking-tight truncate">Pending Job Posts</h4>
                                    @if(($stats['pending_posts'] ?? 0) > 0)
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200/70">
                                            {{ $stats['pending_posts'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 font-medium">Listings waiting for publication approval</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.approvals.index', ['status' => 'pending_approval']) }}" class="text-xs font-semibold text-[#059669] hover:underline whitespace-nowrap shrink-0">
                            Review All &rarr;
                        </a>
                    </div>

                    @if($pendingPosts->isNotEmpty())
                        <div class="divide-y divide-gray-100 mt-1">
                            @foreach($pendingPosts as $post)
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-[#111827] truncate">{{ $post->title }}</p>
                                        <p class="text-xs text-gray-500 truncate mt-0.5">
                                            {{ $post->companyProfile?->company_name ?? 'Unknown Company' }}
                                            @if($post->opportunity_type)
                                                &middot; {{ $post->opportunity_type }}
                                            @endif
                                            &middot; {{ $post->created_at?->diffForHumans() }}
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.approvals.index', ['status' => 'pending_approval', 'search' => $post->title]) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#059669] bg-emerald-50 border border-emerald-200/70 hover:bg-emerald-100 transition-colors shrink-0">
                                        Review
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex-1 flex flex-col items-center justify-center py-8 text-center">
                            <div class="w-10 h-10 rounded-full bg-emerald-50 text-[#059669] flex items-center justify-center mb-2">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <p class="text-sm font-semibold text-gray-700">All job posts reviewed</p>
                            <p class="text-xs text-gray-500 mt-0.5">No pending listings awaiting approval right now.</p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>

    <!-- Chart.js Alpine Controller Logic -->
    <script>
        function applicantGrowthChart(serverData) {
            return {
                period: 'thisYear',
                chart: null,
                dataSets: serverData || {
                    thisYear: {
                        applied: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                        accepted: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
                    },
                    lastYear: {
                        applied: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                        accepted: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
                    }
                },
                init() {
                    this.$nextTick(() => {
                        this.renderChart();
                    });
                },
                renderChart() {
                    const canvas = document.getElementById('applicantGrowthCanvas');
                    if (!canvas || typeof Chart === 'undefined') return;
                    const ctx = canvas.getContext('2d');

                    const currentApplied = this.dataSets[this.period]?.applied || [];
                    const currentAccepted = this.dataSets[this.period]?.accepted || [];

                    this.chart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                            datasets: [
                                {
                                    label: 'Total Applied',
                                    data: currentApplied,
                                    backgroundColor: '#2563EB',
                                    borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 0, bottomRight: 0 },
                                    borderSkipped: false,
                                    barPercentage: 0.65,
                                    categoryPercentage: 0.55
                                },
                                {
                                    label: 'Accepted Placements',
                                    data: currentAccepted,
                                    backgroundColor: '#10B981',
                                    borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 0, bottomRight: 0 },
                                    borderSkipped: false,
                                    barPercentage: 0.65,
                                    categoryPercentage: 0.55
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                intersect: false,
                                mode: 'index'
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#111827',
                                    titleColor: '#FFFFFF',
                                    bodyColor: '#F3F4F6',
                                    padding: 10,
                                    cornerRadius: 8,
                                    usePointStyle: true
                                }
                            },
                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    border: {
                                        display: false
                                    },
                                    ticks: {
                                        color: '#6B7280',
                                        font: {
                                            family: "'Plus Jakarta Sans', sans-serif",
                                            size: 12
                                        }
                                    }
                                },
                                y: {
                                    min: 0,
                                    beginAtZero: true,
                                    border: {
                                        display: true,
                                        color: '#E5E7EB'
                                    },
                                    ticks: {
                                        precision: 0,
                                        color: '#6B7280',
                                        font: {
                                            family: "'Plus Jakarta Sans', sans-serif",
                                            size: 12
                                        }
                                    },
                                    grid: {
                                        color: '#F3F4F6',
                                        drawTicks: false
                                    }
                                }
                            }
                        }
                    });
                },
                setPeriod(period) {
                    this.period = period;
                    if (this.chart && this.dataSets[period]) {
                        this.chart.data.datasets[0].data = this.dataSets[period].applied;
                        this.chart.data.datasets[1].data = this.dataSets[period].accepted;
                        this.chart.update();
                    }
                }
            };
        }

        function applicationStatusDonutChart(serverData) {
            return {
                donutData: serverData || {
                    labels: ['Accepted', 'In Review', 'Interviewed', 'Rejected / Withdrawn'],
                    data: [0, 0, 0, 0],
                    colors: ['#10B981', '#F59E0B', '#3B82F6', '#EF4444']
                },
                chart: null,
                init() {
                    this.$nextTick(() => {
                        this.renderChart();
                    });
                },
                renderChart() {
                    const canvas = document.getElementById('applicationStatusDonutCanvas');
                    if (!canvas || typeof Chart === 'undefined') return;
                    const ctx = canvas.getContext('2d');

                    const hasData = this.donutData.data && this.donutData.data.some(v => v > 0);
                    const chartData = hasData ? this.donutData.data : [1];
                    const chartColors = hasData ? this.donutData.colors : ['#E5E7EB'];
                    const chartLabels = hasData ? this.donutData.labels : ['No Applications'];

                    this.chart = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: chartLabels,
                            datasets: [{
                                data: chartData,
                                backgroundColor: chartColors,
                                borderWidth: 3,
                                borderColor: '#FFFFFF',
                                hoverOffset: hasData ? 6 : 0,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '72%',
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    enabled: hasData,
                                    backgroundColor: '#111827',
                                    titleColor: '#FFFFFF',
                                    bodyColor: '#F3F4F6',
                                    padding: 10,
                                    cornerRadius: 8,
                                    usePointStyle: true,
                                    callbacks: {
                                        label: function(context) {
                                            const value = context.parsed;
                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                            return ` ${context.label}: ${value} (${percentage}%)`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            };
        }
    </script>
</x-layout>

