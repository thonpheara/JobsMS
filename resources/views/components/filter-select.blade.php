@props([
    'name',
    'value' => '',
    'options' => [],
    'placeholder' => 'Select an option',
    'autoSubmit' => false,
    'compact' => false,
])

<div class="relative"
     x-data="{
         open: false,
         val: @js((string) $value),
         options: @js($options),
         autoSubmit: @js((bool) $autoSubmit),
         get currentOption() {
             return this.options.find(o => String(o.value) === String(this.val))
                 || this.options[0]
                 || { value: '', label: @js($placeholder), dot: 'bg-slate-400' };
         },
         select(nextVal) {
             this.val = String(nextVal);
             this.open = false;
             if (this.autoSubmit) {
                 this.$nextTick(() => this.$el.closest('form')?.submit());
             }
         }
     }">
    <input type="hidden" name="{{ $name }}" :value="val">

    <button type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            class="{{ $compact ? 'h-9 pl-2.5 pr-2 gap-1.5 max-w-[155px] whitespace-nowrap bg-slate-50/80 border-slate-200/80 text-gray-700' : 'w-full h-9.5 px-3 gap-2 bg-slate-50/90 border-slate-200 text-slate-800 shadow-2xs' }} rounded-xl hover:bg-white border hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] text-xs font-semibold flex items-center justify-between transition-all cursor-pointer">
        <span class="flex items-center gap-2 min-w-0">
            <template x-if="currentOption.dot">
                <span class="w-2 h-2 rounded-full shrink-0" :class="currentOption.dot"></span>
            </template>
            <template x-if="!currentOption.dot && currentOption.icon">
                <i class="text-[11px] text-slate-400 shrink-0" :class="currentOption.icon"></i>
            </template>
            <span class="truncate" x-text="currentOption.label"></span>
        </span>
        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform duration-200"
           :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
    </button>

    <div x-show="open"
         x-cloak
         @click.outside="open = false"
         @keydown.escape.window="open = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
         class="absolute left-0 top-full z-40 mt-1.5 min-w-full w-48 max-h-64 overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl p-1.5 space-y-0.5"
         style="display: none;">
        <template x-for="item in options" :key="item.value">
            <button type="button"
                    @click="select(item.value)"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2 text-xs rounded-xl transition-all cursor-pointer text-left"
                    :class="String(val) === String(item.value)
                        ? 'bg-emerald-50 text-[#065F46] font-bold'
                        : 'text-slate-700 hover:bg-slate-50 font-medium'">
                <span class="flex items-center gap-2.5 min-w-0">
                    <template x-if="item.dot">
                        <span class="w-2 h-2 rounded-full shrink-0" :class="item.dot"></span>
                    </template>
                    <template x-if="!item.dot && item.icon">
                        <i class="text-[11px] w-3.5 text-center shrink-0"
                           :class="[item.icon, String(val) === String(item.value) ? 'text-[#059669]' : 'text-slate-400']"></i>
                    </template>
                    <span class="truncate" x-text="item.label"></span>
                </span>
                <i x-show="String(val) === String(item.value)"
                   class="fa-solid fa-check text-[10px] text-[#059669] shrink-0"></i>
            </button>
        </template>
    </div>
</div>
