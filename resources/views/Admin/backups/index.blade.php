<x-layout>
    <div class="space-y-6"
         x-data="{
             creating: false,
             creatingMode: '',
             restoreModal: false,
             deleteModal: false,
             selectedFile: '',
             selectedType: 'full',
             selectedHasDb: true,
             selectedHasFiles: true,
             restoreScope: 'full',
             scopeOpen: false,
             scopeOptions: [
                 {
                     value: 'full',
                     label: 'Full Restore (Database + Uploaded Storage Files)',
                     desc: 'Restores MySQL tables, resumes, logos & avatars',
                     dot: 'bg-emerald-500 ring-2 ring-emerald-100'
                 },
                 {
                     value: 'db',
                     label: 'Database Only (MySQL SQL Dump)',
                     desc: 'Restores MySQL database tables only',
                     dot: 'bg-indigo-500 ring-2 ring-indigo-100'
                 },
                 {
                     value: 'files',
                     label: 'Uploaded Storage Files Only (Resumes, Logos, Avatars)',
                     desc: 'Restores private resumes and public media assets',
                     dot: 'bg-amber-500 ring-2 ring-amber-100'
                 }
             ],
             get availableScopes() {
                 return this.scopeOptions.filter(opt => {
                     if (opt.value === 'full') return this.selectedHasDb && this.selectedHasFiles;
                     if (opt.value === 'db') return this.selectedHasDb;
                     return this.selectedHasFiles;
                 });
             },
             get currentScopeOption() {
                 return this.availableScopes.find(o => o.value === this.restoreScope)
                     || this.availableScopes[0]
                     || this.scopeOptions[0];
             },
             openRestore(backup) {
                 this.selectedFile = backup.filename;
                 this.selectedType = backup.type;
                 this.selectedHasDb = backup.has_database;
                 this.selectedHasFiles = backup.has_files;
                 this.restoreScope = (backup.has_database && backup.has_files)
                     ? 'full'
                     : (backup.has_database ? 'db' : 'files');
                 this.scopeOpen = false;
                 this.restoreModal = true;
             },
             openDelete(filename) {
                 this.selectedFile = filename;
                 this.deleteModal = true;
             }
         }">

        <!-- Page Header & Backup Actions -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-[#111827]">System Backup &amp; Recovery</h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                    Full MySQL database, private student resumes, and storage asset snapshots powered by Spatie Laravel Backup.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Full Backup (Recommended) -->
                <form action="{{ route('admin.backups.store') }}" method="POST"
                      @submit="creating = true; creatingMode = 'full'">
                    @csrf
                    <input type="hidden" name="mode" value="full">
                    <button type="submit"
                            :disabled="creating"
                            class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-[#059669] hover:bg-[#047857] disabled:opacity-60 active:scale-[0.98] text-white text-xs font-bold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                        <i class="fa-solid text-xs" :class="creating && creatingMode === 'full' ? 'fa-spinner fa-spin' : 'fa-shield-halved'"></i>
                        <span x-text="creating && creatingMode === 'full' ? 'Creating Full Backup...' : 'Create Full Backup'"></span>
                    </button>
                </form>

                <!-- Database Only Backup -->
                <form action="{{ route('admin.backups.store') }}" method="POST"
                      @submit="creating = true; creatingMode = 'db'">
                    @csrf
                    <input type="hidden" name="mode" value="db">
                    <button type="submit"
                            :disabled="creating"
                            class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-slate-800 hover:bg-slate-900 disabled:opacity-60 active:scale-[0.98] text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                        <i class="fa-solid text-xs" :class="creating && creatingMode === 'db' ? 'fa-spinner fa-spin' : 'fa-database'"></i>
                        <span x-text="creating && creatingMode === 'db' ? 'Dumping DB...' : 'Database Only'"></span>
                    </button>
                </form>

                <!-- Retention Cleanup -->
                <form action="{{ route('admin.backups.cleanup') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="h-9 inline-flex items-center gap-2 px-3.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold shadow-xs transition-all cursor-pointer"
                            title="Apply 30-day retention cleanup now">
                        <i class="fa-solid fa-broom text-xs text-slate-500"></i>
                        <span>Run Cleanup</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Archives -->
            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#059669] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-box-archive w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-gray-500">Total Backups</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ number_format($stats['total_count']) }}</div>
                    <p class="text-[11px] text-gray-400 truncate">
                        {{ $stats['full_count'] }} Full · {{ $stats['db_count'] }} DB · {{ $stats['files_count'] }} Files
                    </p>
                </div>
            </div>

            <!-- Storage Used -->
            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-hard-drive w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-gray-500">Storage Used</span>
                    <div class="text-xl font-black text-[#111827] mt-0.5">{{ $stats['total_size_human'] }}</div>
                    <p class="text-[11px] text-gray-400 truncate">
                        Disk: {{ implode(', ', $stats['disks']) }} (Private)
                    </p>
                </div>
            </div>

            <!-- Latest Backup Status -->
            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl {{ $stats['is_healthy'] ? 'bg-emerald-50 text-[#059669]' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid {{ $stats['is_healthy'] ? 'fa-circle-check' : 'fa-clock-rotate-left' }} w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-gray-500">Latest Backup</span>
                    <div class="text-sm font-black text-[#111827] mt-0.5 truncate">
                        {{ $stats['latest_backup'] ? $stats['latest_backup']['age_human'] : 'No backups yet' }}
                    </div>
                    <p class="text-[11px] {{ $stats['is_healthy'] ? 'text-emerald-600' : 'text-amber-600' }} font-semibold truncate">
                        {{ $stats['is_healthy'] ? 'Healthy (within 24h)' : 'Run a Full Backup now' }}
                    </p>
                </div>
            </div>

            <!-- Schedule & Retention -->
            <div class="p-4 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-calendar-check w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-gray-500">Auto Schedule</span>
                    <div class="text-sm font-black text-[#111827] mt-0.5">
                        Daily at {{ $stats['schedule_time'] }}
                    </div>
                    <p class="text-[11px] text-gray-400 truncate">
                        Retention: {{ $stats['retention_days'] }} days ({{ $stats['timezone'] }})
                    </p>
                </div>
            </div>
        </div>

        <!-- Environment & WAMP Readiness Strip -->
        <div class="bg-white rounded-2xl border border-[#E5E7EB] shadow-xs p-4 sm:px-6" x-data="{ showSchedulerHelp: false }">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="font-bold text-gray-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-server text-[#059669]"></i>
                        Environment Readiness:
                    </span>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold {{ $diagnostics['zip_available'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        <i class="fa-solid {{ $diagnostics['zip_available'] ? 'fa-check' : 'fa-xmark' }} text-[10px]"></i>
                        ZipArchive
                    </span>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold {{ $diagnostics['mysqldump_available'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}"
                          title="{{ $diagnostics['mysqldump_path'] ?? 'Not found' }}">
                        <i class="fa-solid {{ $diagnostics['mysqldump_available'] ? 'fa-check' : 'fa-xmark' }} text-[10px]"></i>
                        mysqldump ({{ strtoupper($diagnostics['db_driver']) }})
                    </span>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold {{ $diagnostics['mysql_client_available'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}"
                          title="{{ $diagnostics['mysql_path'] ?? 'Not found' }}">
                        <i class="fa-solid {{ $diagnostics['mysql_client_available'] ? 'fa-check' : 'fa-triangle-exclamation' }} text-[10px]"></i>
                        mysql Restore Client
                    </span>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold {{ $diagnostics['disk_writable'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}"
                          title="{{ $diagnostics['disk_path'] }}">
                        <i class="fa-solid {{ $diagnostics['disk_writable'] ? 'fa-lock' : 'fa-xmark' }} text-[10px]"></i>
                        Private Vault Writable
                    </span>
                </div>

                <button type="button"
                        @click="showSchedulerHelp = !showSchedulerHelp"
                        class="text-xs font-semibold text-[#059669] hover:text-[#047857] inline-flex items-center gap-1.5 self-start md:self-auto cursor-pointer">
                    <i class="fa-solid fa-circle-info"></i>
                    <span x-text="showSchedulerHelp ? 'Hide WAMP Scheduler Guide' : 'WAMP Auto-Schedule Guide'"></span>
                </button>
            </div>

            <div x-show="showSchedulerHelp" x-collapse style="display: none;" class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-600 space-y-1.5">
                <p>
                    <strong class="text-gray-800">Private Vault Path:</strong>
                    <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800">{{ $diagnostics['disk_path'] }}</code>
                    (isolated from public <code class="px-1 py-0.5 rounded bg-slate-100">/storage</code> downloads).
                </p>
                <p>
                    <strong class="text-gray-800">Automatic Daily 1:00 AM Schedule on Windows (WAMP):</strong>
                    Create a Windows Task Scheduler task running every minute:
                    <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800">php "{{ base_path('artisan') }}" schedule:run</code>
                    (Laravel will execute <code class="px-1 py-0.5 rounded bg-slate-100">backup:run</code> at 01:00 AM and <code class="px-1 py-0.5 rounded bg-slate-100">backup:clean</code> at 01:30 AM Asia/Phnom_Penh).
                </p>
            </div>
        </div>

        <!-- Backup History Table Card -->
        <div class="bg-white rounded-3xl border border-[#E5E7EB] shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#111827]">Backup History</h2>
                    <p class="text-xs text-gray-500">Download archives for off-site storage or restore database &amp; uploaded files.</p>
                </div>
                <span class="text-xs font-semibold text-gray-500">
                    Retention: <strong class="text-gray-800">{{ $stats['retention_days'] }} days</strong>
                </span>
            </div>

            @if(count($backups) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                <th class="px-6 py-3.5">Archive File</th>
                                <th class="px-4 py-3.5">Backup Type</th>
                                <th class="px-4 py-3.5">Contents</th>
                                <th class="px-4 py-3.5">Size</th>
                                <th class="px-4 py-3.5">Created At</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @foreach($backups as $backup)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl {{ $backup['type'] === 'full' ? 'bg-emerald-50 text-[#059669]' : ($backup['type'] === 'db' ? 'bg-indigo-50 text-indigo-600' : 'bg-amber-50 text-amber-600') }} flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-file-zipper text-sm"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-bold text-[#111827] truncate">{{ $backup['filename'] }}</p>
                                                <p class="text-[11px] text-gray-400">{{ number_format($backup['file_count']) }} item(s) inside archive</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-4">
                                        @if($backup['type'] === 'full')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-[#065F46] border border-emerald-200">
                                                <i class="fa-solid fa-shield-halved text-[10px]"></i>
                                                Full Backup
                                            </span>
                                        @elseif($backup['type'] === 'db')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                <i class="fa-solid fa-database text-[10px]"></i>
                                                Database Only
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="fa-solid fa-folder-open text-[10px]"></i>
                                                Files Only
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($backup['has_database'])
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">SQL Dump</span>
                                            @endif
                                            @if($backup['has_resumes'])
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">Resumes</span>
                                            @endif
                                            @if($backup['has_files'])
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">App &amp; Media</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 font-semibold text-gray-700 whitespace-nowrap">
                                        {{ $backup['size_human'] }}
                                    </td>

                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="font-semibold text-gray-800">{{ $backup['created_at_formatted'] }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $backup['age_human'] }}</div>
                                    </td>

                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.backups.download', ['file' => $backup['filename']]) }}"
                                               class="h-8 px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold inline-flex items-center gap-1.5 transition-colors"
                                               title="Download backup archive">
                                                <i class="fa-solid fa-download text-[11px]"></i>
                                                <span>Download</span>
                                            </a>

                                            <button type="button"
                                                    @click='openRestore(@json($backup))'
                                                    class="h-8 px-2.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                                                    title="Restore from this backup">
                                                <i class="fa-solid fa-rotate-left text-[11px]"></i>
                                                <span>Restore</span>
                                            </button>

                                            <button type="button"
                                                    @click='openDelete(@json($backup["filename"]))'
                                                    class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 inline-flex items-center justify-center transition-colors cursor-pointer"
                                                    title="Delete backup archive">
                                                <i class="fa-solid fa-trash text-[11px]"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-[#059669] flex items-center justify-center text-xl">
                        <i class="fa-solid fa-database"></i>
                    </div>
                    <h3 class="text-base font-bold text-[#111827]">No backup archives found yet</h3>
                    <p class="text-xs text-gray-500 max-w-md mx-auto">
                        Click <strong>Create Full Backup</strong> above to generate your first complete snapshot of the MySQL database, private resumes, company logos, and application files.
                    </p>
                </div>
            @endif
        </div>

        <!-- Restore Confirmation Modal -->
        <div x-show="restoreModal"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
             style="display: none;">
            <div @click.away="restoreModal = false; scopeOpen = false"
                 class="w-full max-w-md bg-white rounded-3xl border border-slate-200 shadow-2xl overflow-visible">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                            <i class="fa-solid fa-rotate-left"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-[#111827]">Restore System Backup</h3>
                            <p class="text-[11px] text-gray-500 truncate max-w-[260px]" x-text="selectedFile"></p>
                        </div>
                    </div>
                    <button type="button" @click="restoreModal = false" class="text-gray-400 hover:text-gray-700 p-1 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('admin.backups.restore') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="file" :value="selectedFile">

                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                        <p class="font-bold flex items-center gap-1.5">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            Warning: Overwrites Current Data
                        </p>
                        <p class="text-[11px] leading-relaxed">
                            Restoring will replace current database tables and/or uploaded storage files with this snapshot. A pre-restore database safety backup is created automatically when restoring the database.
                        </p>
                    </div>

                    <div class="space-y-1.5 relative">
                        <label class="block text-xs font-bold text-gray-700">Restore Scope</label>
                        <input type="hidden" name="scope" :value="restoreScope">
                        <button type="button"
                                @click="scopeOpen = !scopeOpen"
                                class="w-full h-10 px-3 rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] text-xs font-semibold text-gray-800 flex items-center justify-between gap-2 transition-all cursor-pointer">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="currentScopeOption.dot"></span>
                                <span class="truncate" x-text="currentScopeOption.label"></span>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 shrink-0 transition-transform duration-200"
                               :class="scopeOpen ? 'rotate-180 text-[#059669]' : ''"></i>
                        </button>

                        <div x-show="scopeOpen"
                             x-cloak
                             @click.outside="scopeOpen = false"
                             @keydown.escape.window="scopeOpen = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute left-0 right-0 top-full z-50 mt-1.5 rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-1"
                             style="display: none;">
                            <template x-for="item in availableScopes" :key="item.value">
                                <button type="button"
                                        @click="restoreScope = item.value; scopeOpen = false"
                                        class="w-full flex items-center justify-between gap-3 px-3 py-2 text-left rounded-xl transition-all cursor-pointer"
                                        :class="restoreScope === item.value ? 'bg-emerald-50 text-[#065F46]' : 'text-gray-700 hover:bg-slate-50'">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full shrink-0 mt-1.5" :class="item.dot"></span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold truncate" x-text="item.label"></p>
                                            <p class="text-[11px] text-gray-400 truncate" x-text="item.desc"></p>
                                        </div>
                                    </div>
                                    <i x-show="restoreScope === item.value" class="fa-solid fa-check text-[11px] text-[#059669] shrink-0"></i>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="restore_password" class="block text-xs font-bold text-gray-700">
                            Confirm Administrator Password <span class="text-rose-500">*</span>
                        </label>
                        <input id="restore_password"
                               name="current_password"
                               type="password"
                               required
                               placeholder="Enter your admin password"
                               class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669]">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="restoreModal = false"
                                class="h-9 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit"
                                class="h-9 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                            Confirm &amp; Restore
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div x-show="deleteModal"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
             style="display: none;">
            <div @click.away="deleteModal = false"
                 class="w-full max-w-sm bg-white rounded-3xl border border-slate-200 shadow-2xl overflow-hidden">
                <div class="p-6 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-trash"></i>
                    </div>
                    <h3 class="text-base font-bold text-[#111827]">Delete Backup Archive?</h3>
                    <p class="text-xs text-gray-500">
                        Are you sure you want to permanently delete
                        <strong class="text-gray-800 break-all" x-text="selectedFile"></strong>?
                        This action cannot be undone.
                    </p>
                </div>
                <form action="{{ route('admin.backups.destroy') }}" method="POST"
                      class="px-6 pb-6 flex items-center justify-center gap-2">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="file" :value="selectedFile">
                    <button type="button" @click="deleteModal = false"
                            class="h-9 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="h-9 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                        Delete Forever
                    </button>
                </form>
            </div>
        </div>

    </div>
</x-layout>
