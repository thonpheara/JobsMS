<x-layout>
    <div class="space-y-6"
         @keydown.escape.window="createModalOpen = false; viewModalOpen = false; editModalOpen = false"
         x-data="{
             createModalOpen: {{ $errors->any() && !old('_user_id') ? 'true' : 'false' }},
             createRole: '{{ old('role', ($role !== 'all' ? $role : 'student')) }}',
             viewModalOpen: false,
             editModalOpen: {{ $errors->any() && old('_user_id') ? 'true' : 'false' }},
             viewUser: {},
             editUser: {{ $errors->any() && old('_user_id') ? json_encode(array_merge(old(), ['updateUrl' => route('admin.users.update', old('_user_id')), 'role' => old('role', 'student')])) : '{}' }},
             openCreateModal(roleType = null) {
                 if (roleType) {
                     this.createRole = roleType;
                 }
                 this.createModalOpen = true;
             },
             openViewModal(userData) {
                 this.viewUser = { ...userData };
                 this.viewModalOpen = true;
             },
             openEditModal(userData) {
                 this.editUser = { ...userData };
                 this.editModalOpen = true;
             },
             switchViewToEdit() {
                 this.editUser = { ...this.viewUser };
                 this.viewModalOpen = false;
                 this.editModalOpen = true;
             }
         }">

        <!-- Page Header & Action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">User Management</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Manage and monitor registered students and company accounts.</p>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" 
                        @click="openCreateModal('{{ $role !== 'all' ? $role : 'student' }}')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] text-white text-xs sm:text-sm font-semibold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                    <i class="fa-solid fa-user-plus w-4 h-4"></i>
                    <span>Add New User</span>
                </button>
            </div>
        </div>

        <!-- Unified Modern Table Card (Toolbar + Table) -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-hidden">
            <!-- Integrated Filter & Search Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 space-y-3 sm:space-y-0 sm:flex sm:items-center sm:justify-between sm:gap-4">
                <!-- Segmented Role Tabs -->
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 border border-slate-200/60 overflow-x-auto max-w-full">
                    <a href="{{ route('admin.users.index', ['role' => 'all', 'status' => $status, 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $role === 'all' ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span>All</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $role === 'all' ? 'bg-slate-200 text-slate-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['total'] }}</span>
                    </a>
                    <a href="{{ route('admin.users.index', ['role' => 'student', 'status' => $status, 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $role === 'student' ? 'bg-white text-indigo-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                        <span>Students</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $role === 'student' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['students'] }}</span>
                    </a>
                    <a href="{{ route('admin.users.index', ['role' => 'company', 'status' => $status, 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $role === 'company' ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Companies</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $role === 'company' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['companies'] }}</span>
                    </a>
                </div>

                <!-- Search & Status Form -->
                <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="role" value="{{ $role }}">

                    <!-- Custom Styled Status Dropdown Menu -->
                    <div class="relative" 
                         x-data="{ 
                             dropdownOpen: false, 
                             statusVal: '{{ $status }}',
                             options: [
                                 { value: 'all', label: 'All Statuses', dot: 'bg-slate-400' },
                                 { value: 'active', label: 'Active Only', dot: 'bg-[#059669] ring-2 ring-emerald-100' },
                                 { value: 'inactive', label: 'Inactive Only', dot: 'bg-rose-500 ring-2 ring-rose-100' }
                             ],
                             get currentOption() {
                                 return this.options.find(o => o.value === this.statusVal) || this.options[0];
                             },
                             selectStatus(val) {
                                 this.statusVal = val;
                                 this.dropdownOpen = false;
                                 $nextTick(() => {
                                     $el.closest('form').submit();
                                 });
                             }
                         }">
                        <input type="hidden" name="status" :value="statusVal">

                        <!-- Dropdown Trigger Button -->
                        <button type="button" 
                                @click="dropdownOpen = !dropdownOpen"
                                class="h-9 inline-flex items-center justify-between gap-2.5 pl-3 pr-2.5 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold text-gray-700 transition-all cursor-pointer">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="currentOption.dot"></span>
                                <span x-text="currentOption.label"></span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200"
                               :class="dropdownOpen ? 'rotate-180 text-[#059669]' : ''"></i>
                        </button>

                        <!-- Custom Dropdown Menu Panel -->
                        <div x-show="dropdownOpen" 
                             x-cloak
                             @click.outside="dropdownOpen = false"
                             @keydown.escape.window="dropdownOpen = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 sm:left-0 top-full z-40 mt-1.5 w-44 rounded-2xl bg-white border border-slate-200/90 shadow-xl p-1.5 space-y-0.5"
                             style="display: none;">
                            <template x-for="item in options" :key="item.value">
                                <button type="button" 
                                        @click="selectStatus(item.value)" 
                                        class="w-full flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-all cursor-pointer text-left"
                                        :class="statusVal === item.value ? 'bg-emerald-50 text-[#065F46] font-bold' : 'text-gray-700 hover:bg-slate-50 font-medium'">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-2 h-2 rounded-full shrink-0" :class="item.dot"></span>
                                        <span x-text="item.label"></span>
                                    </div>
                                    <i x-show="statusVal === item.value" class="fa-solid fa-check text-[11px] text-[#059669]"></i>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Sleek Integrated Search Input -->
                    <div class="relative w-full sm:w-56 flex items-center">
                        <span class="absolute left-3 text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" 
                               name="search" 
                               value="{{ $search }}" 
                               placeholder="Search name, email, ID..." 
                               class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs rounded-xl bg-slate-50/80 border border-slate-200/80 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] text-[#111827] placeholder-slate-400 transition-all">
                        @if(!empty($search))
                            <a href="{{ route('admin.users.index', ['role' => $role, 'status' => $status]) }}"
                               title="Clear search"
                               class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-xmark text-[10px]"></i>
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
                                <th class="py-3.5 px-6 whitespace-nowrap">User / Account</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Role</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Profile Details</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Joined</th>
                                <th class="py-3.5 px-6 text-right whitespace-nowrap">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($users as $u)
                                @php
                                    $userData = [
                                        'id' => $u->id,
                                        'name' => $u->name,
                                        'email' => $u->email,
                                        'role' => $u->role,
                                        'status' => $u->status,
                                        'created_at_formatted' => $u->created_at ? $u->created_at->format('M d, Y') : 'N/A',
                                        'updated_at_formatted' => $u->updated_at ? $u->updated_at->format('M d, Y') : 'N/A',
                                        'updateUrl' => route('admin.users.update', $u),
                                        'toggleStatusUrl' => route('admin.users.toggle-status', $u),
                                        'avatar_initials' => strtoupper(substr($u->name, 0, 2)),
                                        'avatar_url' => $u->avatar_path ? asset('storage/' . ltrim($u->avatar_path, '/')) : ($u->companyProfile?->logo_path ? asset('storage/' . ltrim($u->companyProfile->logo_path, '/')) : null),
                                    ];

                                    if ($u->isStudent() && $u->studentProfile) {
                                        $sp = $u->studentProfile;
                                        $rawSkills = is_array($sp->skills) ? $sp->skills : ($sp->skills ? explode(',', $sp->skills) : []);
                                        $skillsList = array_values(array_filter(array_map('trim', $rawSkills)));
                                        $resumeName = $sp->resume_path ? basename($sp->resume_path) : null;
                                        $resumeExt = $resumeName ? strtolower(pathinfo($resumeName, PATHINFO_EXTENSION)) : null;

                                        $userData += [
                                            'student_id_number' => $sp->student_id_number ?? '',
                                            'department' => $sp->department ?? '',
                                            'major' => $sp->major ?? '',
                                            'cohort_year' => $sp->cohort_year ?? '',
                                            'gpa' => $sp->gpa !== null ? number_format($sp->gpa, 2) : '',
                                            'phone' => $sp->phone ?? '',
                                            'skills' => $skillsList,
                                            'skills_string' => implode(', ', $skillsList),
                                            'bio' => $sp->bio ?? '',
                                            'resume_path' => $sp->resume_path ?? '',
                                            'resume_filename' => $resumeName ?? '',
                                            'resume_ext' => $resumeExt ?? '',
                                            'resume_preview_url' => $sp->resume_path ? route('admin.users.resume', $u) : '',
                                            'resume_download_url' => $sp->resume_path ? route('admin.users.resume', ['user' => $u, 'download' => 1]) : '',
                                            'applications_count' => $sp->applications_count ?? 0,
                                        ];
                                    } elseif ($u->isCompany() && $u->companyProfile) {
                                        $cp = $u->companyProfile;
                                        $rawWeb = trim((string) ($cp->website ?? ''));
                                        $safeWeb = '';
                                        if ($rawWeb !== '') {
                                            if (preg_match('/^https?:\/\//i', $rawWeb)) {
                                                $safeWeb = $rawWeb;
                                            } elseif (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $rawWeb)) {
                                                $safeWeb = 'https://' . ltrim($rawWeb, '/');
                                            }
                                        }
                                        $userData += [
                                            'company_name' => $cp->company_name ?? '',
                                            'industry' => $cp->industry ?? '',
                                            'website' => $safeWeb,
                                            'location' => $cp->location ?? '',
                                            'address' => $cp->address ?? '',
                                            'contact_person' => $cp->contact_person ?? '',
                                            'contact_phone' => $cp->contact_phone ?? '',
                                            'description' => $cp->description ?? '',
                                            'verification_status' => $cp->verification_status ?? 'verified',
                                            'internship_posts_count' => $cp->internship_posts_count ?? 0,
                                            'applications_count' => $cp->applications_count ?? 0,
                                        ];
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <!-- User Column -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            @php
                                                $rowAvatar = $u->avatar_path ?: ($u->companyProfile?->logo_path ?? null);
                                            @endphp
                                            <div @click="openViewModal(@js($userData))"
                                                 class="w-10 h-10 rounded-xl flex items-center justify-center font-extrabold text-xs shrink-0 cursor-pointer hover:opacity-90 transition-all overflow-hidden {{ $rowAvatar ? 'border border-slate-200 shadow-xs' : ($u->isStudent() ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80' : 'bg-emerald-50 text-emerald-700 border border-emerald-200/80') }}"
                                                 title="Click to view full profile">
                                                @if($rowAvatar)
                                                    <img src="{{ asset('storage/' . ltrim($rowAvatar, '/')) }}" alt="{{ $u->name }}" class="w-full h-full object-cover">
                                                @else
                                                    {{ strtoupper(substr($u->name, 0, 2)) }}
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <button type="button" 
                                                        @click="openViewModal(@js($userData))" 
                                                        class="font-extrabold text-[#111827] text-sm hover:text-[#059669] transition-colors line-clamp-1 text-left cursor-pointer"
                                                        title="Click to view full profile">
                                                    {{ $u->name }}
                                                </button>
                                                <span class="text-gray-500 text-xs block truncate">{{ $u->email }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Role Column -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if ($u->isStudent())
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                                <i class="fa-solid fa-graduation-cap text-[10px]"></i>
                                                Student
                                            </span>
                                        @elseif ($u->isCompany())
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                <i class="fa-solid fa-building text-[10px]"></i>
                                                Company
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                                {{ ucfirst($u->role) }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Profile Specifics Column -->
                                    <td class="py-4 px-4 text-gray-600">
                                        @if ($u->isStudent() && $u->studentProfile)
                                            <div class="space-y-0.5">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-semibold text-[#111827]">{{ $u->studentProfile->student_id_number ?: 'ID: Unassigned' }}</span>
                                                    @if(($u->studentProfile->applications_count ?? 0) > 0)
                                                        <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-semibold whitespace-nowrap">
                                                            {{ $u->studentProfile->applications_count }} {{ \Illuminate\Support\Str::plural('app', $u->studentProfile->applications_count) }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="block text-[11px] text-gray-500 truncate">{{ $u->studentProfile->major ?: 'No major specified' }}</span>
                                                @if($u->studentProfile->gpa !== null)
                                                    <span class="block text-[10px] text-[#059669] font-bold">GPA: {{ number_format($u->studentProfile->gpa, 2) }}</span>
                                                @endif
                                            </div>
                                        @elseif ($u->isCompany() && $u->companyProfile)
                                            <div class="space-y-0.5">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-semibold text-[#111827] truncate">{{ $u->companyProfile->industry ?: 'General Industry' }}</span>
                                                    @php
                                                        $vStatus = $u->companyProfile->verification_status ?? 'pending';
                                                    @endphp
                                                    @if($vStatus === 'verified')
                                                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[9px] font-bold whitespace-nowrap">Verified</span>
                                                    @elseif($vStatus === 'rejected')
                                                        <span class="px-1.5 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70 text-[9px] font-bold whitespace-nowrap">Rejected</span>
                                                    @else
                                                        <span class="px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 text-[9px] font-bold whitespace-nowrap">Pending</span>
                                                    @endif
                                                </div>
                                                <span class="block text-[11px] text-gray-500 truncate">
                                                    <i class="fa-solid fa-location-dot text-[10px] mr-1 text-gray-400"></i>{{ $u->companyProfile->location ?: 'Location N/A' }}
                                                </span>
                                                @if(($u->companyProfile->internship_posts_count ?? 0) > 0)
                                                    <span class="block text-[10px] text-slate-400 font-medium">
                                                        {{ $u->companyProfile->internship_posts_count }} {{ \Illuminate\Support\Str::plural('post', $u->companyProfile->internship_posts_count) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-gray-400 italic">No extra profile</span>
                                        @endif
                                    </td>

                                    <!-- Status Column (One-Click Quick Toggle) -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <form action="{{ route('admin.users.toggle-status', $u) }}"
                                              method="POST"
                                              class="inline"
                                              onsubmit="return confirm('{{ $u->isActive() ? 'Deactivate' : 'Reactivate' }} account \'{{ addslashes($u->name) }}\'?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    title="Click to {{ $u->isActive() ? 'deactivate' : 'reactivate' }} account"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-all cursor-pointer active:scale-[0.97] {{ $u->isActive() ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100/80' : 'bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100/80' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $u->isActive() ? 'bg-[#059669]' : 'bg-rose-500' }}"></span>
                                                <span>{{ $u->isActive() ? 'Active' : 'Inactive' }}</span>
                                            </button>
                                        </form>
                                    </td>

                                    <!-- Created Date -->
                                    <td class="py-4 px-4 text-gray-500 text-[11px] whitespace-nowrap">
                                        {{ $u->created_at ? $u->created_at->format('M d, Y') : 'N/A' }}
                                    </td>

                                    <!-- Actions Column -->
                                    <td class="py-4 px-6 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <!-- Edit User Modal Button -->
                                            <button type="button"
                                                    @click="openEditModal(@js($userData))"
                                                    title="Edit Account & Profile" 
                                                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-300 active:scale-[0.98] inline-flex items-center justify-center transition-all cursor-pointer">
                                                <i class="fa-solid fa-pen-to-square text-xs"></i>
                                            </button>

                                            <!-- Delete User (Protected against self) -->
                                            @if ($u->id !== Auth::id())
                                                <form action="{{ route('admin.users.destroy', $u) }}" method="POST" 
                                                      onsubmit="return confirm('Are you sure you want to permanently delete the {{ $u->role }} account \'{{ addslashes($u->name) }}\'? This will also revoke tokens and close active posts.');"
                                                      class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" 
                                                            title="Delete User" 
                                                            class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-rose-500 hover:text-rose-700 hover:bg-rose-50 hover:border-rose-200 active:scale-[0.98] inline-flex items-center justify-center transition-all cursor-pointer">
                                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                @if ($users->hasPages())
                    <div class="p-4 border-t border-gray-100 bg-[#F9FAFB]">
                        {{ $users->links() }}
                    </div>
                @endif
            @else
                <div class="py-16 text-center text-gray-400 text-xs">
                    <div class="w-12 h-12 rounded-2xl bg-[#D1FAE5] text-[#059669] flex items-center justify-center mx-auto mb-3">
                        <i class="fa-solid fa-user-xmark w-6 h-6"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#111827]">No Users Found</h3>
                    <p class="text-gray-500 mt-1">No user accounts matched the given search and filter criteria.</p>
                    <div class="mt-4">
                        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 text-xs font-semibold transition-colors">
                            Clear Filters
                        </a>
                    </div>
                </div>
            @endif
        </div>

        {{-- Add New User Modal --}}
        @include('Admin.users.modal-create')

        {{-- View User Details Modal --}}
        @include('Admin.users.modal-view')

        {{-- Edit User Account & Profile Modal --}}
        @include('Admin.users.modal-edit')

    </div>
</x-layout>
