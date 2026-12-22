<x-layout>
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-[#f0f2f5]">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 p-8 sm:p-10">

            <!-- Top Brand & Header -->
            <div class="text-center space-y-1.5">
                <div class="w-12 h-12 rounded-2xl bg-[#059669] flex items-center justify-center text-white mx-auto shadow-md shadow-[#059669]/20">
                    <i class="fa-brands fa-google text-lg"></i>
                </div>

                <p class="pt-2 text-[11px] font-bold uppercase tracking-wider text-[#059669]">
                    JOB MANAGEMENT SYSTEM
                </p>

                <h1 class="text-2xl font-black tracking-tight text-slate-900">
                    Complete Your Account
                </h1>

                <p class="text-xs text-slate-500">
                    Signed in with Google as <span class="font-semibold text-slate-700">{{ $pending['email'] }}</span>
                </p>
            </div>

            <!-- Error Alerts -->
            @if ($errors->any())
                <div class="mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-rose-800">
                        <i class="fa-solid fa-circle-exclamation w-3.5 h-3.5 shrink-0"></i>
                        <span>Please review the highlighted details</span>
                    </div>
                    @foreach ($errors->all() as $error)
                        <p class="pl-5">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('auth.google.complete.submit') }}"
                  method="POST"
                  class="mt-6 space-y-4"
                  x-data="{
                      role: '{{ old('role', $pending['suggested_role'] ?? 'student') }}',
                      submitting: false
                  }"
                  @submit="submitting = true">
                @csrf

                <input type="hidden" name="role" :value="role">

                <!-- Role Switcher -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                        I AM JOINING AS
                    </label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button"
                                @click="role = 'student'"
                                :class="role === 'student' ? 'border-[#059669] bg-emerald-50/70 text-[#059669] ring-2 ring-[#059669]/20' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="py-2.5 px-3 rounded-xl border text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-2">
                            <i class="fa-solid fa-user-graduate"></i>
                            <span>Student</span>
                        </button>

                        <button type="button"
                                @click="role = 'company'"
                                :class="role === 'company' ? 'border-[#059669] bg-emerald-50/70 text-[#059669] ring-2 ring-[#059669]/20' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="py-2.5 px-3 rounded-xl border text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-2">
                            <i class="fa-solid fa-building"></i>
                            <span>Company</span>
                        </button>
                    </div>
                </div>

                <!-- Full Name / Company Name -->
                <div>
                    <label for="name"
                           class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5"
                           x-text="role === 'company' ? 'COMPANY / ORGANIZATION NAME' : 'FULL NAME'">
                        FULL NAME
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $pending['name'] ?? '') }}"
                           required
                           autofocus
                           :placeholder="role === 'company' ? 'e.g. Angkor Technology Co., Ltd.' : 'Enter your full name'"
                           class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                </div>

                <!-- Contact Person (Company only) -->
                <div x-show="role === 'company'" style="display: none;">
                    <label for="contact_person" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        CONTACT PERSON / HR NAME
                    </label>
                    <input type="text"
                           id="contact_person"
                           name="contact_person"
                           value="{{ old('contact_person', $pending['name'] ?? '') }}"
                           placeholder="HR or primary contact person"
                           class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                </div>

                <div class="pt-2">
                    <button type="submit"
                            :disabled="submitting"
                            class="w-full py-3 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm shadow-md shadow-[#059669]/20 transition-all cursor-pointer flex items-center justify-center gap-2">
                        <i x-show="submitting" style="display: none;" class="fa-solid fa-spinner fa-spin text-xs"></i>
                        <span x-text="submitting ? 'Creating account...' : (role === 'company' ? 'Create Company Account' : 'Create Student Account')">
                            Create Student Account
                        </span>
                    </button>
                </div>

                <p class="pt-1 text-center text-xs text-slate-500">
                    Wrong Google account?
                    <a href="{{ route('login') }}" class="font-bold text-[#059669] hover:underline">
                        Back to Sign In
                    </a>
                </p>
            </form>

        </div>
    </div>
</x-layout>
