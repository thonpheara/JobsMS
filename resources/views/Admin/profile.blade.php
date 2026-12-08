<x-layout>
    @php
        $initials = $user->initials;
        $hasAvatar = $user->has_avatar;
        $avatarUrl = $user->avatar_url;
    @endphp

    <div class="space-y-6 max-w-7xl mx-auto"
         x-data="{
             tab: '{{ $errors->has('current_password') || $errors->has('password') || request('tab') === 'security' ? 'security' : request('tab', 'all') }}',
             avatarPreview: '{{ $hasAvatar && $avatarUrl ? $avatarUrl : '' }}',
             handleAvatarChange(event) {
                 const file = event.target.files?.[0];
                 if (file) {
                     this.avatarPreview = URL.createObjectURL(file);
                 }
             }
         }">

        <!-- Top Header -->
        <div class="pb-1">
            <h1 class="text-2xl font-black tracking-tight text-[#111827]">
                Administrator Profile &amp; Settings
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Manage your administrator account credentials, profile photo, and password security.
            </p>
        </div>

        <!-- Segmented Navigation Tabs -->
        <div class="flex items-center overflow-x-auto pb-1">
            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 border border-slate-200/60">
                <button type="button"
                        @click="tab = 'all'"
                        :class="tab === 'all' ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
                    <i class="fa-solid fa-grip text-[11px]"></i>
                    <span>All Details</span>
                </button>

                <button type="button"
                        @click="tab = 'profile'"
                        :class="tab === 'profile' ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
                    <i class="fa-solid fa-user-shield text-[11px]"></i>
                    <span>Profile &amp; Avatar</span>
                </button>

                <button type="button"
                        @click="tab = 'security'"
                        :class="tab === 'security' ? 'bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
                    <i class="fa-solid fa-shield-halved text-[11px]"></i>
                    <span>Security &amp; Password</span>
                </button>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left Column: Overview Summary Card (Sticky below topbar) -->
            <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-22 lg:self-start">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col items-center text-center space-y-4">
                    <!-- Squircle Avatar with Live Preview & Status Dot -->
                    <div class="relative group">
                        <template x-if="avatarPreview">
                            <img :src="avatarPreview"
                                 alt="{{ $user->name }}"
                                 class="w-24 h-24 rounded-2xl object-cover shadow-md shadow-[#059669]/20 border-2 border-white">
                        </template>
                        <template x-if="!avatarPreview">
                            <div class="w-24 h-24 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-3xl font-black flex items-center justify-center shadow-xs">
                                {{ $initials }}
                            </div>
                        </template>
                        <span class="w-4 h-4 rounded-full border-2 border-white absolute -bottom-1 -right-1 {{ $user->isActive() ? 'bg-emerald-500' : 'bg-rose-500' }}"
                              title="{{ ucfirst($user->status) }}"></span>
                    </div>

                    <!-- User Name & Email -->
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 leading-tight">
                            {{ $user->name }}
                        </h2>
                        <p class="text-xs text-slate-400 mt-1">
                            {{ $user->email }}
                        </p>
                    </div>

                    <!-- Role Badge -->
                    <div class="flex items-center justify-center gap-2 pt-0.5">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-emerald-600 text-[11px]"></i>
                            <span>{{ $user->role_label }}</span>
                        </span>
                    </div>

                    <!-- Account Metadata (Live from Database) -->
                    <div class="w-full border-t border-slate-100 pt-3.5 text-xs space-y-2.5 text-left">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Access Level</span>
                            <span class="font-bold text-emerald-600">Full Access</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Account Status</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold {{ $user->isActive() ? 'text-emerald-600' : 'text-rose-600' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $user->isActive() ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                {{ ucfirst(str_replace('_', ' ', $user->status)) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Member Since</span>
                            <span class="font-medium text-slate-700">{{ $user->created_at ? $user->created_at->format('M d, Y') : 'N/A' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Last Updated</span>
                            <span class="font-medium text-slate-700">{{ $user->updated_at ? $user->updated_at->diffForHumans() : 'N/A' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Edit Profile & Password Cards -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Card 1: Administrator Information & Avatar Upload -->
                <div x-show="tab === 'all' || tab === 'profile'"
                     x-transition
                     class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-5">
                    <div class="flex items-start gap-3.5 pb-1">
                        <div class="w-10 h-10 rounded-xl bg-[#D1FAE5] text-[#059669] flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user-shield w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Administrator Information &amp; Avatar</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Update your display name, email address, and administrator profile picture.
                            </p>
                        </div>
                    </div>

                    <form action="{{ route('admin.profile.update') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          class="space-y-5"
                          x-data="{ submitting: false }"
                          @submit="submitting = true">
                        @csrf
                        @method('PUT')

                        <!-- Avatar Photo Row -->
                        <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <div class="relative shrink-0">
                                <template x-if="avatarPreview">
                                    <img :src="avatarPreview" alt="{{ $user->name }}" class="w-16 h-16 rounded-2xl object-cover border-2 border-white shadow-xs">
                                </template>
                                <template x-if="!avatarPreview">
                                    <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-black text-xl flex items-center justify-center shadow-xs">
                                        {{ $initials }}
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="block text-xs font-bold text-slate-900">Profile Picture / Avatar</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">Upload a clean square photo (PNG, JPG, WEBP, max 2MB).</span>
                                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                    <input type="file"
                                           name="avatar"
                                           accept="image/png,image/jpeg,image/webp"
                                           @change="handleAvatarChange($event)"
                                           class="block w-full sm:w-auto text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-[#059669] file:text-white hover:file:bg-[#047857] cursor-pointer">
                                    @if($hasAvatar)
                                        <button type="submit"
                                                name="delete_avatar"
                                                value="1"
                                                onclick="return confirm('Remove your profile picture?');"
                                                class="h-8 px-3 text-[11px] font-bold text-rose-600 bg-white hover:bg-rose-50 hover:border-rose-200 rounded-lg border border-slate-200 transition-all cursor-pointer inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                                            <span>Remove</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Full Name -->
                            <div>
                                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-user w-4 h-4"></i>
                                    </div>
                                    <input type="text"
                                           id="name"
                                           name="name"
                                           value="{{ old('name', $user->name) }}"
                                           required
                                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] transition-all font-medium">
                                </div>
                            </div>

                            <!-- Email Address -->
                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-envelope w-4 h-4"></i>
                                    </div>
                                    <input type="email"
                                           id="email"
                                           name="email"
                                           value="{{ old('email', $user->email) }}"
                                           required
                                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] transition-all font-medium">
                                </div>
                            </div>
                        </div>

                        <div class="pt-1">
                            <button type="submit"
                                    :disabled="submitting || passwordsMismatch"
                                    class="h-9 inline-flex items-center gap-2 px-5 rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                                <i class="fa-solid text-xs" :class="submitting ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                <span x-text="submitting ? 'Saving...' : 'Save Changes'">Save Changes</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Card 2: Security & Password Update -->
                <div x-show="tab === 'all' || tab === 'security'"
                     x-transition
                     class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-5"
                     x-data="{
                         showCurrent: false,
                         showNew: false,
                         showConfirm: false,
                         newPassword: '',
                         confirmPassword: '',
                         submitting: false,
                         get strengthScore() {
                             if (!this.newPassword) return 0;
                             let score = 0;
                             if (this.newPassword.length >= 8) score++;
                             if (/[A-Z]/.test(this.newPassword) && /[a-z]/.test(this.newPassword)) score++;
                             if (/[0-9]/.test(this.newPassword)) score++;
                             if (/[^A-Za-z0-9]/.test(this.newPassword)) score++;
                             return score;
                         },
                         get strengthLabel() {
                             return ['', 'Weak', 'Fair', 'Good', 'Strong'][this.strengthScore] || '';
                         },
                         get strengthColor() {
                             return ['bg-slate-200', 'bg-rose-500', 'bg-amber-500', 'bg-emerald-400', 'bg-emerald-600'][this.strengthScore] || 'bg-slate-200';
                         },
                         get strengthTextColor() {
                             return ['text-slate-400', 'text-rose-600', 'text-amber-600', 'text-emerald-600', 'text-emerald-700'][this.strengthScore] || 'text-slate-400';
                         },
                         get passwordsMatch() {
                             return this.confirmPassword.length > 0 && this.newPassword === this.confirmPassword;
                         },
                         get passwordsMismatch() {
                             return this.confirmPassword.length > 0 && this.newPassword !== this.confirmPassword;
                         }
                     }">
                    <div class="flex items-start gap-3.5 pb-1">
                        <div class="w-10 h-10 rounded-xl bg-[#D1FAE5] text-[#059669] flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-shield-halved w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Change Account Password</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Ensure your administrator account remains protected by updating your password regularly.
                            </p>
                        </div>
                    </div>

                    <form action="{{ route('admin.profile.password') }}"
                          method="POST"
                          class="space-y-4"
                          @submit="submitting = true">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-4 w-full">
                            <!-- Current Password -->
                            <div>
                                <label for="admin_current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Current Password <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-lock w-4 h-4"></i>
                                    </div>
                                    <input :type="showCurrent ? 'text' : 'password'"
                                           id="admin_current_password"
                                           name="current_password"
                                           required
                                           autocomplete="current-password"
                                           placeholder="Enter your current password"
                                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border {{ $errors->has('current_password') ? 'border-rose-300 ring-rose-200' : 'border-slate-200' }} bg-white text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] transition-all font-medium">
                                    <button type="button"
                                            @click="showCurrent = !showCurrent"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                                        <i class="fa-solid text-xs" :class="showCurrent ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                @error('current_password')
                                    <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- New Password with Strength Meter -->
                            <div>
                                <label for="admin_password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    New Password <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-key w-4 h-4"></i>
                                    </div>
                                    <input :type="showNew ? 'text' : 'password'"
                                           id="admin_password"
                                           name="password"
                                           x-model="newPassword"
                                           required
                                           minlength="8"
                                           autocomplete="new-password"
                                           placeholder="Minimum 8 characters"
                                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-rose-300 ring-rose-200' : 'border-slate-200' }} bg-white text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] transition-all font-medium">
                                    <button type="button"
                                            @click="showNew = !showNew"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                                        <i class="fa-solid text-xs" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                <div x-show="newPassword.length > 0" x-transition style="display: none;" class="mt-2 space-y-1">
                                    <div class="grid grid-cols-4 gap-1">
                                        <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 1 ? strengthColor : 'bg-slate-200'"></div>
                                        <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 2 ? strengthColor : 'bg-slate-200'"></div>
                                        <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 3 ? strengthColor : 'bg-slate-200'"></div>
                                        <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 4 ? strengthColor : 'bg-slate-200'"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span :class="newPassword.length >= 8 ? 'text-emerald-600' : 'text-slate-400'">
                                            <i class="fa-solid mr-1" :class="newPassword.length >= 8 ? 'fa-check' : 'fa-circle-dot text-[9px]'"></i>
                                            At least 8 characters
                                        </span>
                                        <span class="font-semibold" :class="strengthTextColor" x-text="strengthLabel"></span>
                                    </div>
                                </div>
                                @error('password')
                                    <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Confirm Password with Live Match -->
                            <div>
                                <label for="admin_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Confirm New Password <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-circle-check w-4 h-4"></i>
                                    </div>
                                    <input :type="showConfirm ? 'text' : 'password'"
                                           id="admin_password_confirmation"
                                           name="password_confirmation"
                                           x-model="confirmPassword"
                                           required
                                           minlength="8"
                                           autocomplete="new-password"
                                           placeholder="Re-type your new password"
                                           :class="passwordsMismatch ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' : (passwordsMatch ? 'border-emerald-400 focus:border-[#059669] focus:ring-[#059669]/20' : 'border-slate-200 focus:border-[#059669] focus:ring-[#059669]/20')"
                                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border bg-white text-xs text-slate-900 focus:outline-none focus:ring-2 transition-all font-medium">
                                    <button type="button"
                                            @click="showConfirm = !showConfirm"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                                        <i class="fa-solid text-xs" :class="showConfirm ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                <div class="mt-1.5 min-h-[16px] text-[11px]">
                                    <span x-show="passwordsMatch" style="display: none;" class="text-emerald-600 font-medium">
                                        <i class="fa-solid fa-circle-check mr-1"></i>Passwords match
                                    </span>
                                    <span x-show="passwordsMismatch" style="display: none;" class="text-rose-600 font-medium">
                                        <i class="fa-solid fa-circle-xmark mr-1"></i>Passwords do not match
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-1">
                            <button type="submit"
                                    :disabled="submitting || passwordsMismatch"
                                    class="h-9 inline-flex items-center gap-2 px-5 rounded-lg bg-[#059669] hover:bg-[#047857] active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                                <i class="fa-solid text-xs" :class="submitting ? 'fa-spinner fa-spin' : 'fa-lock'"></i>
                                <span x-text="submitting ? 'Updating...' : 'Update Password'">Update Password</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>

        </div>

    </div>
</x-layout>
