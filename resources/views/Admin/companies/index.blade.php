<x-layout>
    <div class="space-y-6"
         @keydown.escape.window="detailModalOpen = false; rejectModalOpen = false"
         x-data="{
             detailModalOpen: false,
             rejectModalOpen: false,
             activeCompany: {},
             rejectActionUrl: '',
             rejectReason: '',
             closeActivePosts: true,
             copiedEmail: false,
             rejectPresets: [
                 'Incomplete company profile — please add phone number, location, and company description.',
                 'Missing valid contact person or business phone number.',
                 'Unable to verify company identity or business details.'
             ],
             openDetailModal(comp) {
                 this.activeCompany = { ...comp };
                 this.copiedEmail = false;
                 this.detailModalOpen = true;
             },
             openRejectModal(comp, actionUrl) {
                 this.activeCompany = { ...comp };
                 this.rejectActionUrl = actionUrl;
                 this.rejectReason = '';
                 this.closeActivePosts = (comp.active_posts_count || 0) > 0;
                 this.detailModalOpen = false;
                 this.rejectModalOpen = true;
             },
             copyEmail(email) {
                 if (!email || email === 'N/A') return;
                 navigator.clipboard?.writeText(email);
                 this.copiedEmail = true;
                 setTimeout(() => this.copiedEmail = false, 1800);
             }
         }">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">Company Verification Queue</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Review and verify company profiles before they publish job &amp; internship listings.</p>
            </div>
        </div>

        <!-- Unified Modern Table Card (Toolbar + Table) -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-hidden">
            <!-- Integrated Filter & Search Toolbar -->
            <div class="p-4 sm:px-6 border-b border-gray-100 space-y-3 sm:space-y-0 sm:flex sm:items-center sm:justify-between sm:gap-4">
                <!-- Segmented Filter Tabs -->
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 border border-slate-200/60 overflow-x-auto max-w-full">
                    <a href="{{ route('admin.companies.index', ['status' => 'pending', 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $status === 'pending' ? 'bg-white text-amber-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                        <span>Pending Review</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $counts['pending'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['pending'] }}</span>
                    </a>
                    <a href="{{ route('admin.companies.index', ['status' => 'verified', 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $status === 'verified' ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Verified</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $status === 'verified' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['verified'] }}</span>
                    </a>
                    <a href="{{ route('admin.companies.index', ['status' => 'rejected', 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $status === 'rejected' ? 'bg-white text-rose-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                        <span>Rejected</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['rejected'] }}</span>
                    </a>
                    <a href="{{ route('admin.companies.index', ['status' => 'all', 'search' => $search]) }}" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap {{ $status === 'all' ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60' }}">
                        <span>All</span>
                        <span class="min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[10px] font-bold {{ $status === 'all' ? 'bg-slate-200 text-slate-800' : 'bg-slate-200/80 text-slate-600' }}">{{ $counts['all'] }}</span>
                    </a>
                </div>

                <!-- Sleek Integrated Search Input -->
                <form action="{{ route('admin.companies.index') }}" method="GET" class="w-full sm:w-64">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search company, contact..."
                               class="w-full h-9 pl-9 {{ !empty($search) ? 'pr-8' : 'pr-3' }} text-xs bg-slate-50/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 focus:outline-hidden text-slate-800 placeholder-slate-400 transition-all">
                        @if(!empty($search))
                            <a href="{{ route('admin.companies.index', ['status' => $status]) }}"
                               title="Clear search"
                               class="absolute right-2.5 w-5 h-5 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-xmark text-[10px]"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($companies->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3.5 px-6 whitespace-nowrap">Company / Organization</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Contact</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Industry &amp; Location</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Activity Stats</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Verification Status</th>
                                <th class="py-3.5 px-6 text-right whitespace-nowrap">Moderator Decision</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($companies as $comp)
                                @php
                                    $hasLogo = $comp->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($comp->logo_path);
                                    $initials = strtoupper(substr($comp->company_name ?: ($comp->user?->name ?: 'CO'), 0, 2));
                                    $profileChecks = [
                                        'Contact Person' => !empty($comp->contact_person),
                                        'Phone'          => !empty($comp->contact_phone),
                                        'Industry'       => !empty($comp->industry),
                                        'Location'       => !empty($comp->location),
                                        'Address'        => !empty($comp->address),
                                        'Description'    => !empty($comp->description),
                                    ];
                                    $filledFields = count(array_filter($profileChecks));
                                    $completeness = (int) round(($filledFields / count($profileChecks)) * 100);
                                    $missingFields = array_keys(array_filter($profileChecks, fn ($v) => !$v));

                                    $rawWebsite = trim((string) ($comp->website ?? ''));
                                    $safeWebsite = '';
                                    if ($rawWebsite !== '') {
                                        if (preg_match('/^https?:\/\//i', $rawWebsite)) {
                                            $safeWebsite = $rawWebsite;
                                        } elseif (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $rawWebsite)) {
                                            $safeWebsite = 'https://' . ltrim($rawWebsite, '/');
                                        }
                                    }

                                    $compData = [
                                        'id' => $comp->id,
                                        'company_name' => $comp->company_name ?: 'Unnamed Company',
                                        'user_name' => $comp->user?->name ?? 'N/A',
                                        'user_status' => $comp->user?->status ?? 'active',
                                        'email' => $comp->user?->email ?? 'N/A',
                                        'industry' => $comp->industry ?: 'Not specified',
                                        'location' => $comp->location ?: 'Not specified',
                                        'address' => $comp->address ?: 'Not provided',
                                        'website' => $safeWebsite,
                                        'contact_person' => $comp->contact_person ?: 'Not provided',
                                        'contact_phone' => $comp->contact_phone ?: '',
                                        'description' => $comp->description ?: 'No corporate description provided.',
                                        'verification_status' => $comp->verification_status,
                                        'rejection_reason' => $comp->rejection_reason,
                                        'posts_count' => (int) ($comp->internship_posts_count ?? 0),
                                        'active_posts_count' => (int) ($comp->active_posts_count ?? 0),
                                        'applications_count' => (int) ($comp->applications_count ?? 0),
                                        'completeness' => $completeness,
                                        'missing_fields' => $missingFields,
                                        'created_at_formatted' => $comp->created_at ? $comp->created_at->format('M d, Y') : 'N/A',
                                        'logo_url' => $hasLogo ? asset('storage/' . ltrim($comp->logo_path, '/')) : null,
                                        'updateUrl' => route('admin.companies.update', $comp),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <!-- Company Column -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            @if($hasLogo)
                                                <img src="{{ asset('storage/' . ltrim($comp->logo_path, '/')) }}" 
                                                     alt="{{ $comp->company_name }}" 
                                                     title="Click to view full company profile"
                                                     class="w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200 shadow-xs cursor-pointer hover:opacity-90"
                                                     @click="openDetailModal(@js($compData))">
                                            @else
                                                <div @click="openDetailModal(@js($compData))" 
                                                     title="Click to view full company profile"
                                                     class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center font-extrabold text-xs shrink-0 cursor-pointer hover:bg-emerald-100/70 transition-colors">
                                                    {{ $initials }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <button type="button" 
                                                        @click="openDetailModal(@js($compData))" 
                                                        title="Click to view full company profile"
                                                        class="font-extrabold text-[#111827] text-sm hover:text-[#059669] transition-colors text-left truncate block cursor-pointer">
                                                    {{ $comp->company_name ?: ($comp->user?->name ?: 'Unnamed Company') }}
                                                </button>
                                                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                                    <span class="text-gray-500 text-xs truncate">{{ $comp->user?->email }}</span>
                                                    @if($safeWebsite !== '')
                                                        <a href="{{ $safeWebsite }}" target="_blank" rel="noopener noreferrer"
                                                           title="Visit {{ $safeWebsite }}"
                                                           class="text-[10px] text-[#059669] hover:underline inline-flex items-center gap-1 font-semibold shrink-0">
                                                            <i class="fa-solid fa-arrow-up-right-from-square w-2.5 h-2.5"></i>
                                                            Website
                                                        </a>
                                                    @endif
                                                </div>
                                                @if($comp->created_at)
                                                    <span class="text-[10px] text-gray-400 block mt-0.5 whitespace-nowrap" title="Registered {{ $comp->created_at->diffForHumans() }}">
                                                        Joined {{ $comp->created_at->format('M d, Y') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Contact Person -->
                                    <td class="py-4 px-4 text-gray-600 whitespace-nowrap">
                                        <div class="font-bold text-[#111827]">{{ $comp->contact_person ?: 'Unassigned' }}</div>
                                        <span class="text-gray-500 text-[11px] block mt-0.5">
                                            <i class="fa-solid fa-phone w-3 h-3 mr-1 text-gray-400"></i>
                                            {{ $comp->contact_phone ?: 'No phone' }}
                                        </span>
                                    </td>

                                    <!-- Industry & Location -->
                                    <td class="py-4 px-4 text-gray-600">
                                        @if($comp->industry)
                                            <span class="inline-block whitespace-nowrap font-bold text-[10px] px-2 py-0.5 rounded-md bg-teal-50 text-teal-700 border border-teal-200">
                                                {{ $comp->industry }}
                                            </span>
                                        @endif
                                        <span class="block text-[11px] text-gray-500 mt-1 whitespace-nowrap">
                                            <i class="fa-solid fa-location-dot w-3 h-3 mr-1 text-gray-400"></i>
                                            {{ $comp->location ?: 'Location unlisted' }}
                                        </span>
                                    </td>

                                    <!-- Stats -->
                                    <td class="py-4 px-4 text-gray-600 whitespace-nowrap">
                                        <span class="text-xs font-bold text-gray-800">{{ $comp->internship_posts_count }}</span>
                                        <span class="text-[11px] text-gray-500">posts</span>
                                        <span class="mx-1 text-gray-300">•</span>
                                        <span class="text-xs font-bold text-[#059669]">{{ $comp->applications_count }}</span>
                                        <span class="text-[11px] text-gray-500">applicants</span>
                                    </td>

                                    <!-- Status Column -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if ($comp->verification_status === 'verified')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#D1FAE5] text-[#065F46] border border-[#A7F3D0] whitespace-nowrap">
                                                <i class="fa-solid fa-circle-check w-3 h-3 text-[#059669]"></i>
                                                Verified Partner
                                            </span>
                                        @elseif ($comp->verification_status === 'rejected')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                                                <i class="fa-solid fa-circle-xmark w-3 h-3 text-rose-600"></i>
                                                Rejected
                                            </span>
                                            @if ($comp->rejection_reason)
                                                <span class="text-[10px] text-rose-500 block mt-1 truncate max-w-[165px]" title="{{ $comp->rejection_reason }}">
                                                    {{ $comp->rejection_reason }}
                                                </span>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                                <i class="fa-solid fa-clock w-3 h-3 text-amber-600"></i>
                                                Pending Review
                                            </span>
                                        @endif
                                        @if ($comp->verification_status !== 'rejected')
                                            <div class="mt-1.5">
                                                @if ($completeness < 60)
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-700 bg-amber-50/80 border border-amber-200/70 px-2 py-0.5 rounded-md whitespace-nowrap">
                                                        <i class="fa-solid fa-triangle-exclamation text-[9px]"></i>
                                                        {{ $completeness }}% Incomplete
                                                    </span>
                                                @elseif ($completeness < 100)
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-slate-500 whitespace-nowrap">
                                                        Profile {{ $completeness }}%
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-600 whitespace-nowrap">
                                                        <i class="fa-solid fa-check text-[9px]"></i>
                                                        Profile complete
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Actions Column -->
                                    <td class="py-4 px-6 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2">
                                            @if ($comp->verification_status !== 'verified')
                                                <!-- Verify Button -->
                                                <form action="{{ route('admin.companies.update', $comp) }}"
                                                      method="POST"
                                                      class="inline"
                                                      x-data="{ busy: false }"
                                                      @submit="if ({{ $completeness }} < 60 && !confirm('This company profile is only {{ $completeness }}% complete. Verify anyway?')) { $event.preventDefault(); return; } busy = true">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="verification_status" value="verified">
                                                    <button type="submit"
                                                            :disabled="busy"
                                                            class="h-8 px-3 text-xs font-bold rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed text-white shadow-xs shadow-emerald-600/20 transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                                        <i class="fa-solid text-[11px]" :class="busy ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                                        <span x-text="busy ? 'Verifying...' : 'Verify'">Verify</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($comp->verification_status !== 'rejected')
                                                <!-- Reject / Revoke Trigger -->
                                                <button type="button" 
                                                        @click="openRejectModal(@js($compData), '{{ route('admin.companies.update', $comp) }}')"
                                                        class="h-8 px-3 text-xs font-bold rounded-lg bg-white text-rose-600 border border-slate-200 hover:bg-rose-50 hover:border-rose-200 hover:text-rose-700 active:scale-[0.98] transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                                    <i class="fa-solid {{ $comp->verification_status === 'verified' ? 'fa-ban' : 'fa-xmark' }} text-[11px]"></i>
                                                    {{ $comp->verification_status === 'verified' ? 'Revoke' : 'Reject' }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($companies->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                        {{ $companies->links() }}
                    </div>
                @endif
            @else
                <div class="py-16 text-center text-gray-400 space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-2">
                        <i class="fa-solid fa-building-circle-check w-6 h-6"></i>
                    </div>
                    <h3 class="text-sm font-bold text-[#111827]">No Companies In This Filter</h3>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto">All company registrations under this filter status have been processed.</p>
                </div>
            @endif
        </div>

        <!-- ========================================== -->
        <!-- VIEW DETAILS MODAL                         -->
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

                <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-gray-100 z-10 space-y-6">
                    <!-- Modal Header -->
                    <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <template x-if="activeCompany.logo_url">
                                <img :src="activeCompany.logo_url" class="w-12 h-12 rounded-2xl object-cover border border-gray-200 shrink-0">
                            </template>
                            <template x-if="!activeCompany.logo_url">
                                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center font-extrabold text-sm shrink-0">
                                    <span x-text="activeCompany.company_name ? activeCompany.company_name.substring(0, 2).toUpperCase() : 'CO'"></span>
                                </div>
                            </template>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-lg font-black text-[#111827] truncate" x-text="activeCompany.company_name"></h3>
                                    <span x-show="activeCompany.verification_status === 'verified'"
                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#D1FAE5] text-[#065F46] border border-[#A7F3D0]">
                                        <i class="fa-solid fa-circle-check text-[#059669]"></i> Verified Partner
                                    </span>
                                    <span x-show="activeCompany.verification_status === 'pending'"
                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        <i class="fa-solid fa-clock text-amber-600"></i> Pending Review
                                    </span>
                                    <span x-show="activeCompany.verification_status === 'rejected'"
                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fa-solid fa-circle-xmark text-rose-600"></i> Rejected
                                    </span>
                                    <span x-show="activeCompany.user_status && activeCompany.user_status !== 'active'"
                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 capitalize"
                                          x-text="'Account: ' + activeCompany.user_status"></span>
                                </div>
                                <div class="flex items-center gap-2 mt-0.5 text-xs text-gray-500">
                                    <a :href="'mailto:' + activeCompany.email" class="hover:text-[#059669] hover:underline truncate" x-text="activeCompany.email"></a>
                                    <button type="button"
                                            @click="copyEmail(activeCompany.email)"
                                            class="text-[10px] font-semibold text-gray-400 hover:text-[#059669] transition-colors cursor-pointer shrink-0"
                                            title="Copy email">
                                        <i class="fa-regular" :class="copiedEmail ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                                        <span x-show="copiedEmail" class="text-emerald-600 ml-0.5">Copied</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button type="button" @click="detailModalOpen = false" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-xl hover:bg-gray-100 cursor-pointer shrink-0">
                            <i class="fa-solid fa-xmark w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Activity & Profile Readiness Strip -->
                    <div class="grid grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] font-bold uppercase text-gray-400 block">Job Posts</span>
                                <span class="text-sm font-black text-gray-900" x-text="activeCompany.posts_count ?? 0"></span>
                                <span class="text-[10px] text-emerald-600 font-semibold ml-1" x-show="(activeCompany.active_posts_count || 0) > 0" x-text="'(' + activeCompany.active_posts_count + ' live)'"></span>
                            </div>
                            <a x-show="(activeCompany.posts_count || 0) > 0"
                               href="{{ route('admin.approvals.index') }}"
                               class="text-[10px] font-bold text-[#059669] hover:underline shrink-0"
                               title="Open Job Post Moderation">
                                View &rarr;
                            </a>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase text-gray-400 block">Applicants</span>
                            <span class="text-sm font-black text-[#059669]" x-text="activeCompany.applications_count ?? 0"></span>
                        </div>
                        <div class="p-3 rounded-2xl border"
                             :class="(activeCompany.completeness ?? 0) < 60 ? 'bg-amber-50/60 border-amber-200/80' : 'bg-emerald-50/50 border-emerald-200/70'">
                            <span class="text-[10px] font-bold uppercase text-gray-400 block">Profile</span>
                            <span class="text-sm font-black"
                                  :class="(activeCompany.completeness ?? 0) < 60 ? 'text-amber-700' : 'text-emerald-700'"
                                  x-text="(activeCompany.completeness ?? 0) + '%'"></span>
                        </div>
                    </div>

                    <!-- Missing Fields Hint (When Incomplete) -->
                    <template x-if="activeCompany.missing_fields && activeCompany.missing_fields.length > 0">
                        <div class="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200/80 text-[11px] text-amber-800 flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600 shrink-0"></i>
                            <span>Missing profile details: <strong x-text="activeCompany.missing_fields.join(', ')"></strong></span>
                        </div>
                    </template>

                    <!-- Modal Body Details Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                        <div class="p-3.5 bg-gray-50 rounded-2xl space-y-1">
                            <span class="text-gray-400 uppercase font-bold text-[10px]">Contact Person</span>
                            <div class="font-bold text-[#111827]" x-text="activeCompany.contact_person"></div>
                            <template x-if="activeCompany.contact_phone">
                                <a :href="'tel:' + activeCompany.contact_phone" class="text-gray-600 hover:text-[#059669] hover:underline inline-flex items-center gap-1">
                                    <i class="fa-solid fa-phone text-[10px] text-gray-400"></i>
                                    <span x-text="activeCompany.contact_phone"></span>
                                </a>
                            </template>
                            <template x-if="!activeCompany.contact_phone">
                                <div class="text-gray-400 italic">Not provided</div>
                            </template>
                        </div>

                        <div class="p-3.5 bg-gray-50 rounded-2xl space-y-1">
                            <span class="text-gray-400 uppercase font-bold text-[10px]">Industry &amp; Location</span>
                            <div class="font-bold text-[#111827]" x-text="activeCompany.industry"></div>
                            <div class="text-gray-500" x-text="activeCompany.location"></div>
                        </div>

                        <div class="p-3.5 bg-gray-50 rounded-2xl space-y-1" :class="activeCompany.website ? '' : 'sm:col-span-2'">
                            <span class="text-gray-400 uppercase font-bold text-[10px]">Office Address</span>
                            <div class="text-gray-700 font-medium" x-text="activeCompany.address"></div>
                        </div>

                        <template x-if="activeCompany.website">
                            <div class="p-3.5 bg-gray-50 rounded-2xl space-y-1">
                                <span class="text-gray-400 uppercase font-bold text-[10px]">Website</span>
                                <div>
                                    <a :href="activeCompany.website" target="_blank" rel="noopener noreferrer" class="text-[#059669] hover:underline font-semibold inline-flex items-center gap-1 break-all">
                                        <span x-text="activeCompany.website"></span>
                                        <i class="fa-solid fa-arrow-up-right-from-square w-3 h-3 shrink-0"></i>
                                    </a>
                                </div>
                            </div>
                        </template>

                        <div class="p-3.5 bg-gray-50 rounded-2xl space-y-1 sm:col-span-2">
                            <span class="text-gray-400 uppercase font-bold text-[10px]">Company Bio &amp; Overview</span>
                            <p class="text-gray-700 leading-relaxed" x-text="activeCompany.description"></p>
                        </div>

                        <template x-if="activeCompany.rejection_reason">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-2xl space-y-1 sm:col-span-2">
                                <span class="text-rose-700 uppercase font-bold text-[10px]">Rejection Reason</span>
                                <p class="text-rose-900 font-medium" x-text="activeCompany.rejection_reason"></p>
                            </div>
                        </template>
                    </div>

                    <!-- Modal Footer Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-gray-100">
                        <span class="text-[11px] text-gray-400">
                            Registered: <strong class="text-gray-600" x-text="activeCompany.created_at_formatted"></strong>
                        </span>
                        <div class="flex items-center gap-2 flex-wrap">
                            <template x-if="activeCompany.verification_status !== 'pending'">
                                <form :action="activeCompany.updateUrl" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="verification_status" value="pending">
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200/80 font-bold text-xs hover:bg-amber-100 cursor-pointer transition-colors">
                                        Move to Pending
                                    </button>
                                </form>
                            </template>
                            <template x-if="activeCompany.verification_status !== 'rejected'">
                                <button type="button"
                                        @click="openRejectModal(activeCompany, activeCompany.updateUrl)"
                                        class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 font-bold text-xs hover:bg-rose-100 cursor-pointer transition-colors"
                                        x-text="activeCompany.verification_status === 'verified' ? 'Revoke' : 'Reject'">
                                    Reject
                                </button>
                            </template>
                            <template x-if="activeCompany.verification_status !== 'verified'">
                                <form :action="activeCompany.updateUrl"
                                      method="POST"
                                      class="inline"
                                      @submit="if (activeCompany.completeness < 60 && !confirm('This company profile is only ' + activeCompany.completeness + '% complete. Verify anyway?')) $event.preventDefault()">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="verification_status" value="verified">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white font-bold text-xs cursor-pointer transition-colors">
                                        Verify Company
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
                            <h3 class="font-bold text-sm text-[#111827]"
                                x-text="activeCompany.verification_status === 'verified' ? 'Revoke Company Verification' : 'Reject Company Verification'">
                                Reject Company Verification
                            </h3>
                        </div>
                        <button type="button" @click="rejectModalOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                            <i class="fa-solid fa-xmark w-4 h-4"></i>
                        </button>
                    </div>

                    <p class="text-xs text-gray-500">
                        Please specify the reason why <strong class="text-gray-900" x-text="activeCompany.company_name"></strong> cannot be verified yet.
                    </p>

                    <form :action="rejectActionUrl" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="verification_status" value="rejected">

                        <!-- Quick Reason Presets -->
                        <div class="space-y-1.5">
                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Quick Presets</span>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(preset, idx) in rejectPresets" :key="idx">
                                    <button type="button"
                                            @click="rejectReason = preset"
                                            class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-rose-50 hover:text-rose-700 text-gray-600 text-[11px] font-medium transition-colors cursor-pointer text-left"
                                            x-text="preset.length > 42 ? preset.substring(0, 42) + '...' : preset">
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 uppercase mb-1">Rejection Reason</label>
                            <textarea name="rejection_reason" x-model="rejectReason" rows="3" required 
                                      placeholder="e.g. Incomplete contact details, missing address, or unrecognized company entity..."
                                      class="w-full p-3 text-xs bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-rose-500 focus:bg-white focus:outline-hidden"></textarea>
                        </div>

                        <!-- Close Active Job Posts Option (Shown when company has live posts) -->
                        <template x-if="(activeCompany.active_posts_count || 0) > 0">
                            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200/80 cursor-pointer select-none">
                                <input type="checkbox"
                                       name="close_active_posts"
                                       value="1"
                                       x-model="closeActivePosts"
                                       class="mt-0.5 w-4 h-4 rounded border-amber-300 text-rose-600 focus:ring-rose-500/30 cursor-pointer">
                                <span class="text-[11px] text-amber-900 leading-relaxed">
                                    Also close <strong x-text="activeCompany.active_posts_count"></strong> active job post(s) from this company so students cannot apply while unverified.
                                </span>
                            </label>
                        </template>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="rejectModalOpen = false" class="px-3.5 py-1.5 text-xs text-gray-600 hover:bg-gray-100 rounded-xl cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs transition-colors cursor-pointer"
                                    x-text="activeCompany.verification_status === 'verified' ? 'Confirm Revoke' : 'Confirm Rejection'">
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-layout>
