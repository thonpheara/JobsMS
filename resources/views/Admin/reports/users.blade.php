<x-layout>
    <div class="space-y-6">

        <!-- Page Header & Export Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">Users Report</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Comprehensive directory analytics for registered students, host companies, and administrators.</p>
            </div>

            <!-- Export Buttons -->
            <div class="flex items-center gap-2">
                @if($stats['total_users'] > 0)
                    <a href="{{ route('admin.reports.users.exportCsv', request()->query()) }}"
                       class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] text-white text-xs font-bold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                        <span>Export CSV ({{ number_format($stats['total_users']) }})</span>
                    </a>
                @else
                    <button type="button" disabled title="No matching records to export"
                            class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669]/50 text-white/90 text-xs font-bold cursor-not-allowed">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                        <span>Export CSV (0)</span>
                    </button>
                @endif

                <a href="{{ route('admin.reports.users.print', request()->query()) }}" target="_blank"
                   class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-slate-800 hover:bg-slate-900 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Print / PDF</span>
                </a>
            </div>
        </div>

        <!-- KPI Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.reports.users', array_merge(request()->except('page'), ['role' => 'all'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-blue-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-users w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Total Users</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_users']) }}</div>
                </div>
            </a>

            <a href="{{ route('admin.reports.users', array_merge(request()->except('page'), ['role' => 'student'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-emerald-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#059669] flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-user-graduate w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Students</span>
                    <div class="text-xl font-black text-[#059669] mt-0.5">{{ number_format($stats['total_students']) }}</div>
                </div>
            </a>

            <a href="{{ route('admin.reports.users', array_merge(request()->except('page'), ['role' => 'company'])) }}"
               class="p-4 bg-white rounded-2xl border border-[#E5E7EB] hover:border-indigo-300 shadow-xs flex items-center gap-4 transition-all group">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-building w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Companies</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_companies']) }}</div>
                </div>
            </a>

            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-user-check w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xs font-semibold text-gray-500">Active Accounts</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['active_users']) }}</div>
                </div>
            </div>
        </div>

        <!-- Unified Table Card -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-visible">
            <!-- Filter Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 rounded-t-3xl">
                <form action="{{ route('admin.reports.users') }}" method="GET" class="space-y-2.5">
                    <!-- Row 1: All Filter Dropdowns & Date Range -->
                    <div class="flex flex-wrap xl:flex-nowrap items-center gap-1.5">
                    <!-- Role -->
                    <x-filter-select
                        name="role"
                        :value="$role"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Roles', 'icon' => 'fa-solid fa-users'],
                            ['value' => 'student', 'label' => 'Students', 'icon' => 'fa-solid fa-user-graduate'],
                            ['value' => 'company', 'label' => 'Companies', 'icon' => 'fa-solid fa-building'],
                        ]"
                    />

                    <!-- Account Status -->
                    <x-filter-select
                        name="status"
                        :value="$status"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Statuses', 'dot' => 'bg-slate-400'],
                            ['value' => 'active', 'label' => 'Active', 'dot' => 'bg-emerald-500'],
                            ['value' => 'inactive', 'label' => 'Inactive', 'dot' => 'bg-rose-500'],
                        ]"
                    />

                    <!-- Department (for students) -->
                    @if($departments->isNotEmpty())
                        @php
                            $deptOptions = array_merge(
                                [['value' => 'all', 'label' => 'All Departments', 'icon' => 'fa-solid fa-building-columns']],
                                $departments->map(fn ($d) => ['value' => $d, 'label' => $d])->toArray()
                            );
                        @endphp
                        <x-filter-select name="department" :value="$department" auto-submit compact :options="$deptOptions" />
                    @endif

                    <!-- Verification (for companies) -->
                    <x-filter-select
                        name="verification"
                        :value="$verification"
                        auto-submit
                        compact
                        :options="[
                            ['value' => 'all', 'label' => 'All Verifications', 'icon' => 'fa-solid fa-shield-check'],
                            ['value' => 'verified', 'label' => 'Verified Companies', 'dot' => 'bg-emerald-500'],
                            ['value' => 'pending', 'label' => 'Pending Verification', 'dot' => 'bg-amber-500'],
                            ['value' => 'rejected', 'label' => 'Rejected', 'dot' => 'bg-rose-500'],
                        ]"
                    />

                    <!-- Date Range -->
                    <div class="flex items-center gap-1.5">
                        <x-date-picker name="date_from" :value="$dateFrom" placeholder="Joined From" />
                        <span class="text-slate-400 text-xs">–</span>
                        <x-date-picker name="date_to" :value="$dateTo" placeholder="Joined To" />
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
                                   placeholder="Search name, email, student ID, company..."
                                   class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs bg-slate-50/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 focus:outline-hidden text-slate-800 placeholder-slate-400 transition-all">
                            @if(!empty($search))
                                <a href="{{ route('admin.reports.users', request()->except('search', 'page')) }}"
                                   class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                    <i class="fa-solid fa-xmark text-[10px]"></i>
                                </a>
                            @endif
                        </div>

                        @if($role !== 'all' || $status !== 'all' || $department !== 'all' || $verification !== 'all' || $dateFrom !== '' || $dateTo !== '' || !empty($search))
                            <a href="{{ route('admin.reports.users') }}"
                               class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($users->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3.5 px-6 whitespace-nowrap">User</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Role</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Profile Details</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Activity</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
                                <th class="py-3.5 px-6 text-right whitespace-nowrap">Joined</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($users as $u)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-6">
                                        <div class="font-bold text-slate-900">{{ $u->display_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @php
                                            $roleBadge = match($u->role) {
                                                'admin' => 'bg-purple-50 text-purple-700 border-purple-200',
                                                'company' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                                default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $roleBadge }}">
                                            {{ $u->role_label }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($u->role === 'student' && $u->studentProfile)
                                            <div class="font-semibold text-slate-800">{{ $u->studentProfile->major ?: 'Major not set' }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ $u->studentProfile->student_id_number ?: 'No ID' }}
                                                @if($u->studentProfile->department)
                                                    • {{ $u->studentProfile->department }}
                                                @endif
                                            </div>
                                        @elseif($u->role === 'company' && $u->companyProfile)
                                            <div class="font-semibold text-slate-800">{{ $u->companyProfile->industry ?: 'General Industry' }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ ucfirst($u->companyProfile->verification_status ?? 'pending') }}
                                                @if($u->companyProfile->location)
                                                    • {{ $u->companyProfile->location }}
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-400">System Administrator</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-slate-700">
                                        @if($u->role === 'student' && $u->studentProfile)
                                            {{ $u->studentProfile->applications_count ?? 0 }} {{ Str::plural('application', $u->studentProfile->applications_count ?? 0) }}
                                        @elseif($u->role === 'company' && $u->companyProfile)
                                            {{ $u->companyProfile->internship_posts_count ?? 0 }} {{ Str::plural('post', $u->companyProfile->internship_posts_count ?? 0) }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $u->isActive() ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $u->isActive() ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                            {{ ucfirst($u->status ?? 'active') }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6 text-right text-slate-600 font-semibold">
                                        {{ $u->created_at ? $u->created_at->format('M d, Y') : 'N/A' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $users->links() }}
                </div>
            @else
                <div class="p-12 text-center space-y-2">
                    <i class="fa-solid fa-users-slash text-3xl text-slate-300"></i>
                    <p class="text-sm font-bold text-slate-700">No users match your current filters</p>
                    <p class="text-xs text-slate-500">Try adjusting or resetting your filter criteria.</p>
                </div>
            @endif
        </div>
    </div>
</x-layout>
