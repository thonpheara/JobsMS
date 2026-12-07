<x-layout>
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-[#f0f2f5]">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 p-8 sm:p-10">

            <!-- Top Brand & Header -->
            <div class="text-center space-y-1.5">
                <div class="w-12 h-12 rounded-2xl bg-[#059669] flex items-center justify-center text-white mx-auto shadow-md shadow-[#059669]/20">
                    <i class="fa-solid fa-key text-lg"></i>
                </div>

                <p class="pt-2 text-[11px] font-bold uppercase tracking-wider text-[#059669]">
                    JOB MANAGEMENT SYSTEM
                </p>

                <h1 class="text-2xl font-black tracking-tight text-slate-900">
                    Forgot Password
                </h1>

                <p class="text-xs text-slate-500">
                    Enter your email address and we'll send you a link to reset your password
                </p>
            </div>

            <!-- Success Status -->
            @if (session('status'))
                <div class="mt-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 shrink-0"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <!-- Error Alerts -->
            @if ($errors->any())
                <div class="mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-rose-800">
                        <i class="fa-solid fa-circle-exclamation w-3.5 h-3.5 shrink-0"></i>
                        <span>Unable to send reset link</span>
                    </div>
                    @foreach ($errors->all() as $error)
                        <p class="pl-5">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Forgot Password Form -->
            <form action="{{ route('password.email') }}"
                  method="POST"
                  class="mt-6 space-y-4"
                  x-data="{ submitting: false }"
                  @submit="submitting = true">
                @csrf

                <div>
                    <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        EMAIL ADDRESS
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="email"
                           placeholder="Enter your email"
                           class="w-full px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-white border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#059669] focus:ring-2 focus:ring-[#059669]/20 text-slate-800 placeholder-slate-400 transition-all">
                </div>

                <div class="pt-2">
                    <button type="submit"
                            :disabled="submitting"
                            class="w-full py-3 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm shadow-md shadow-[#059669]/20 transition-all cursor-pointer flex items-center justify-center gap-2">
                        <i x-show="submitting" style="display: none;" class="fa-solid fa-spinner fa-spin text-xs"></i>
                        <span x-text="submitting ? 'Sending link...' : 'Send Reset Link'">Send Reset Link</span>
                    </button>
                </div>

                <p class="pt-2 text-center text-xs text-slate-500">
                    Remember your password?
                    <a href="{{ route('login') }}" class="font-bold text-[#059669] hover:underline">
                        Back to Sign In
                    </a>
                </p>
            </form>

        </div>
    </div>
</x-layout>
