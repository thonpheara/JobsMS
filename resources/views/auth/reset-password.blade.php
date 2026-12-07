<x-layout>
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-[#f0f2f5]">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 p-8 sm:p-10">

            <!-- Top Brand & Header -->
            <div class="text-center space-y-1.5">
                <div class="w-12 h-12 rounded-2xl bg-[#059669] flex items-center justify-center text-white mx-auto shadow-md shadow-[#059669]/20">
                    <i class="fa-solid fa-lock text-lg"></i>
                </div>

                <p class="pt-2 text-[11px] font-bold uppercase tracking-wider text-[#059669]">
                    JOB MANAGEMENT SYSTEM
                </p>

                <h1 class="text-2xl font-black tracking-tight text-slate-900">
                    Reset Password
                </h1>

                <p class="text-xs text-slate-500">
                    Choose a new password for your account
                </p>
            </div>

            <!-- Error Alerts -->
            @if ($errors->any())
                <div class="mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-rose-800">
                        <i class="fa-solid fa-circle-exclamation w-3.5 h-3.5 shrink-0"></i>
                        <span>Password reset failed</span>
                    </div>
                    @foreach ($errors->all() as $error)
                        <p class="pl-5">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Reset Password Form -->
            <form action="{{ route('password.update') }}"
                  method="POST"
                  class="mt-6 space-y-4"
                  x-data="{
                      showPass: false,
                      showConfirm: false,
                      password: '',
                      passwordConfirmation: '',
                      submitting: false,
                      get passwordsMatch() {
                          return this.passwordConfirmation.length > 0 && this.password === this.passwordConfirmation;
                      },
                      get passwordsMismatch() {
                          return this.passwordConfirmation.length > 0 && this.password !== this.passwordConfirmation;
                      }
                  }"
                  @submit="submitting = true">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        EMAIL ADDRESS
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $email) }}"
                           required
                           autocomplete="email"
                           placeholder="Enter your email"
                           class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                </div>

                <div>
                    <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        NEW PASSWORD
                    </label>
                    <div class="relative flex items-center">
                        <input :type="showPass ? 'text' : 'password'"
                               id="password"
                               name="password"
                               x-model="password"
                               required
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Create a new password"
                               class="w-full pl-4 pr-16 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                        <button type="button"
                                @click="showPass = !showPass"
                                class="absolute right-4 text-xs font-semibold text-slate-400 hover:text-slate-600 select-none cursor-pointer transition-colors"
                                x-text="showPass ? 'Hide' : 'Show'">
                            Show
                        </button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        CONFIRM NEW PASSWORD
                    </label>
                    <div class="relative flex items-center">
                        <input :type="showConfirm ? 'text' : 'password'"
                               id="password_confirmation"
                               name="password_confirmation"
                               x-model="passwordConfirmation"
                               required
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Confirm new password"
                               class="w-full pl-4 pr-16 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                        <button type="button"
                                @click="showConfirm = !showConfirm"
                                class="absolute right-4 text-xs font-semibold text-slate-400 hover:text-slate-600 select-none cursor-pointer transition-colors"
                                x-text="showConfirm ? 'Hide' : 'Show'">
                            Show
                        </button>
                    </div>

                    <div class="mt-2 min-h-[18px] text-[11px]">
                        <span x-show="passwordsMatch" style="display: none;" class="text-emerald-600 font-medium">
                            <i class="fa-solid fa-circle-check mr-1"></i>Passwords match
                        </span>
                        <span x-show="passwordsMismatch" style="display: none;" class="text-rose-600 font-medium">
                            <i class="fa-solid fa-circle-xmark mr-1"></i>Passwords do not match
                        </span>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            :disabled="submitting"
                            class="w-full py-3 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm shadow-md shadow-[#059669]/20 transition-all cursor-pointer flex items-center justify-center gap-2">
                        <i x-show="submitting" style="display: none;" class="fa-solid fa-spinner fa-spin text-xs"></i>
                        <span x-text="submitting ? 'Resetting password...' : 'Reset Password'">Reset Password</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-layout>
