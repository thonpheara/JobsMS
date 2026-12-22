<x-layout>
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-[#f0f2f5]"
         x-data="{
             role: '{{ old('role', 'student') }}',
             showPass: false,
             showConfirm: false,
             password: '',
             passwordConfirmation: '',
             submitting: false,
             get strengthScore() {
                 if (!this.password) return 0;
                 let score = 0;
                 if (this.password.length >= 8) score++;
                 if (/[A-Z]/.test(this.password) && /[a-z]/.test(this.password)) score++;
                 if (/[0-9]/.test(this.password)) score++;
                 if (/[^A-Za-z0-9]/.test(this.password)) score++;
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
                 return this.passwordConfirmation.length > 0 && this.password === this.passwordConfirmation;
             },
             get passwordsMismatch() {
                 return this.passwordConfirmation.length > 0 && this.password !== this.passwordConfirmation;
             }
         }">
        <div class="w-full max-w-xl bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 p-8 sm:p-10">

            <!-- Top Brand & Header -->
            <div class="text-center space-y-1.5">
                <!-- Squircle Icon -->
                <div class="w-12 h-12 rounded-2xl bg-[#059669] flex items-center justify-center text-white mx-auto shadow-md shadow-[#059669]/20">
                    <i class="fa-solid fa-graduation-cap text-xl"></i>
                </div>

                <!-- System Title -->
                <p class="pt-2 text-[11px] font-bold uppercase tracking-wider text-[#059669]">
                    JOB MANAGEMENT SYSTEM
                </p>

                <!-- Page Heading -->
                <h1 class="text-2xl font-black tracking-tight text-slate-900">
                    Create Account
                </h1>

                <!-- Helper Text -->
                <p class="text-xs text-slate-500">
                    Register as a Student or a Company
                </p>
            </div>

            <!-- Error Alerts -->
            @if ($errors->any())
                <div class="mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-rose-800">
                        <i class="fa-solid fa-circle-exclamation w-3.5 h-3.5 shrink-0"></i>
                        <span>Registration failed</span>
                    </div>
                    @foreach ($errors->all() as $error)
                        <p class="pl-5">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Register Form -->
            <form action="{{ route('register.submit') }}"
                  method="POST"
                  class="mt-6 space-y-4"
                  @submit="submitting = true">
                @csrf

                <!-- Role Selector (Segmented Tabs) -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        REGISTER AS
                    </label>
                    <input type="hidden" name="role" :value="role">
                    <div class="bg-[#f0f2f5] p-1 rounded-xl grid grid-cols-2 gap-1 select-none">
                        <!-- Student Option -->
                        <button type="button"
                                @click="role = 'student'"
                                :class="role === 'student' ? 'bg-white text-[#059669] font-bold shadow-xs border border-slate-200/60' : 'text-slate-500 hover:text-slate-700 font-medium'"
                                class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg text-xs transition-all cursor-pointer">
                            <i class="fa-solid fa-graduation-cap text-sm"></i>
                            <span>Student</span>
                        </button>

                        <!-- Company Option -->
                        <button type="button"
                                @click="role = 'company'"
                                :class="role === 'company' ? 'bg-white text-[#059669] font-bold shadow-xs border border-slate-200/60' : 'text-slate-500 hover:text-slate-700 font-medium'"
                                class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg text-xs transition-all cursor-pointer">
                            <i class="fa-solid fa-building text-sm"></i>
                            <span>Company</span>
                        </button>
                    </div>
                </div>

                <!-- Company Verification Notice -->
                <div x-show="role === 'company'"
                     x-transition.opacity.duration.150ms
                     style="display: none;"
                     class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-800 text-xs flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-info text-amber-600 mt-0.5 shrink-0"></i>
                    <span>Company accounts require admin verification before posting jobs.</span>
                </div>

                <!-- 2-Column Input Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <!-- Full Name / Company Name -->
                    <div>
                        <label for="name"
                               class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5"
                               x-text="role === 'company' ? 'COMPANY NAME' : 'FULL NAME'">
                            FULL NAME
                        </label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               required
                               autocomplete="name"
                               :placeholder="role === 'company' ? 'Enter company name' : 'Enter full name'"
                               class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                    </div>

                    <!-- Email Address -->
                    <div>
                        <label for="email"
                               class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5"
                               x-text="role === 'company' ? 'WORK EMAIL ADDRESS' : 'EMAIL ADDRESS'">
                            EMAIL ADDRESS
                        </label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email"
                               placeholder="Enter your email"
                               class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                    </div>

                    <!-- Contact Person (Company Only) -->
                    <div x-show="role === 'company'"
                         x-transition.opacity.duration.150ms
                         style="display: none;"
                         class="sm:col-span-2">
                        <label for="contact_person" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            CONTACT PERSON
                        </label>
                        <input type="text"
                               id="contact_person"
                               name="contact_person"
                               value="{{ old('contact_person') }}"
                               :required="role === 'company'"
                               :disabled="role !== 'company'"
                               placeholder="Enter HR or recruiter full name"
                               class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            PASSWORD
                        </label>
                        <div class="relative flex items-center">
                            <input :type="showPass ? 'text' : 'password'"
                                   id="password"
                                   name="password"
                                   x-model="password"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Create a password"
                                   class="w-full pl-4 pr-16 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                            <button type="button"
                                    @click="showPass = !showPass"
                                    class="absolute right-4 text-xs font-semibold text-slate-400 hover:text-slate-600 select-none cursor-pointer transition-colors"
                                    x-text="showPass ? 'Hide' : 'Show'">
                                Show
                            </button>
                        </div>

                        <!-- Password Strength Meter (Shown only when typing) -->
                        <div x-show="password.length > 0" x-transition style="display: none;" class="mt-2 space-y-1">
                            <div class="grid grid-cols-4 gap-1">
                                <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 1 ? strengthColor : 'bg-slate-200'"></div>
                                <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 2 ? strengthColor : 'bg-slate-200'"></div>
                                <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 3 ? strengthColor : 'bg-slate-200'"></div>
                                <div class="h-1 rounded-full transition-colors" :class="strengthScore >= 4 ? strengthColor : 'bg-slate-200'"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <span :class="password.length >= 8 ? 'text-emerald-600' : 'text-slate-400'">
                                    <i class="fa-solid mr-1" :class="password.length >= 8 ? 'fa-check' : 'fa-circle-dot text-[9px]'"></i>
                                    At least 8 characters
                                </span>
                                <span class="font-semibold"
                                      :class="strengthTextColor"
                                      x-text="strengthLabel"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            CONFIRM PASSWORD
                        </label>
                        <div class="relative flex items-center">
                            <input :type="showConfirm ? 'text' : 'password'"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   x-model="passwordConfirmation"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Confirm password"
                                   :class="passwordsMismatch ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' : (passwordsMatch ? 'border-emerald-400 focus:border-[#059669] focus:ring-[#059669]/20' : 'border-slate-200 focus:border-[#059669] focus:ring-[#059669]/20')"
                                   class="w-full pl-4 pr-16 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border rounded-xl focus:bg-white focus:outline-none focus:ring-2 text-slate-800 placeholder-slate-400 transition-all">
                            <button type="button"
                                    @click="showConfirm = !showConfirm"
                                    class="absolute right-4 text-xs font-semibold text-slate-400 hover:text-slate-600 select-none cursor-pointer transition-colors"
                                    x-text="showConfirm ? 'Hide' : 'Show'">
                                Show
                            </button>
                        </div>

                        <!-- Live Password Match Feedback -->
                        <div class="mt-2 min-h-[18px] text-[11px]">
                            <span x-show="passwordsMatch" style="display: none;" class="text-emerald-600 font-medium">
                                <i class="fa-solid fa-circle-check mr-1"></i>Passwords match
                            </span>
                            <span x-show="passwordsMismatch" style="display: none;" class="text-rose-600 font-medium">
                                <i class="fa-solid fa-circle-xmark mr-1"></i>Passwords do not match
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-3">
                    <button type="submit"
                            :disabled="submitting"
                            class="w-full py-3 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm shadow-md shadow-[#059669]/20 transition-all cursor-pointer flex items-center justify-center gap-2">
                        <i x-show="submitting" style="display: none;" class="fa-solid fa-spinner fa-spin text-xs"></i>
                        <span x-text="submitting ? 'Creating account...' : (role === 'company' ? 'Create Company Account' : 'Create Student Account')">
                            Create Student Account
                        </span>
                    </button>
                </div>

                <x-google-auth-button alpine-href="'{{ route('auth.google.redirect') }}?role=' + role" />

                <!-- Login Link -->
                <p class="pt-2 text-center text-xs text-slate-500">
                    Already have an account?
                    <a href="{{ route('login') }}" class="font-bold text-[#059669] hover:underline">
                        Sign In
                    </a>
                </p>
            </form>

        </div>
    </div>
</x-layout>
