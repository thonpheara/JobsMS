{{-- Shared Interview Reschedule Modal (requires Alpine parent with rescheduleModalOpen, rescheduleUrl, rescheduleJobTitle, rescheduleCompanyName, rescheduleReason, rescheduleSubmitting) --}}
<div x-show="rescheduleModalOpen"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto"
     aria-labelledby="modal-reschedule-title" role="dialog" aria-modal="true"
     style="display: none;">
    <div x-show="rescheduleModalOpen"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @click="rescheduleModalOpen = false"></div>

    <div class="flex min-h-full items-end sm:items-center justify-center p-4 text-center">
        <div x-show="rescheduleModalOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             @click.stop
             class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg p-6 border border-slate-100">

            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clock-rotate-left text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-base font-black text-slate-900 tracking-tight" id="modal-reschedule-title">
                        Request Interview Reschedule
                    </h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Let <strong class="text-slate-900" x-text="rescheduleCompanyName"></strong> know why you cannot make the scheduled time for <strong class="text-slate-900" x-text="rescheduleJobTitle"></strong> and suggest alternative times you are available.
                    </p>
                </div>
            </div>

            <form :action="rescheduleUrl" method="POST" @submit="rescheduleSubmitting = true" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="reschedule-reason" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Reason &amp; Proposed Availability <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="reschedule-reason"
                              name="reschedule_reason"
                              x-model="rescheduleReason"
                              required
                              rows="4"
                              minlength="10"
                              maxlength="1000"
                              placeholder="e.g. I have a university final exam scheduled during this time slot. Would it be possible to reschedule to Friday afternoon or next Monday after 2:00 PM?"
                              class="w-full px-4 py-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-900 transition-all placeholder-slate-400 resize-none"></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Please provide a polite explanation and alternative dates/times.</p>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="rescheduleModalOpen = false"
                            :disabled="rescheduleSubmitting"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            :disabled="rescheduleSubmitting || rescheduleReason.trim().length < 10"
                            class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition-all shadow-xs inline-flex items-center gap-1.5 disabled:opacity-50 cursor-pointer">
                        <i class="fa-solid fa-spinner animate-spin text-xs" x-show="rescheduleSubmitting" style="display: none;"></i>
                        <i class="fa-solid fa-paper-plane text-xs" x-show="!rescheduleSubmitting"></i>
                        <span x-text="rescheduleSubmitting ? 'Sending Request...' : 'Send Reschedule Request'"></span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
