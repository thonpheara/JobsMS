@props([
    'name',
    'value' => '',
    'placeholder' => 'Select date',
])

<div class="relative"
     x-data="{
         open: false,
         value: '{{ $value }}',
         viewYear: 0,
         viewMonth: 0,
         monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
         shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
         init() {
             const base = this.parseYmd(this.value) || new Date();
             this.viewYear = base.getFullYear();
             this.viewMonth = base.getMonth();
         },
         parseYmd(str) {
             if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
             const [y, m, d] = str.split('-').map(Number);
             return new Date(y, m - 1, d);
         },
         formatYmd(y, m, d) {
             return `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
         },
         get displayLabel() {
             const dt = this.parseYmd(this.value);
             if (!dt) return '{{ $placeholder }}';
             return `${this.shortMonths[dt.getMonth()]} ${dt.getDate()}, ${dt.getFullYear()}`;
         },
         get todayYmd() {
             const t = new Date();
             return this.formatYmd(t.getFullYear(), t.getMonth(), t.getDate());
         },
         get calendarDays() {
             const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
             const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
             const daysInPrevMonth = new Date(this.viewYear, this.viewMonth, 0).getDate();
             const cells = [];

             for (let i = firstDay - 1; i >= 0; i--) {
                 const day = daysInPrevMonth - i;
                 const prevM = this.viewMonth === 0 ? 11 : this.viewMonth - 1;
                 const prevY = this.viewMonth === 0 ? this.viewYear - 1 : this.viewYear;
                 cells.push({ day, current: false, ymd: this.formatYmd(prevY, prevM, day) });
             }

             for (let d = 1; d <= daysInMonth; d++) {
                 cells.push({ day: d, current: true, ymd: this.formatYmd(this.viewYear, this.viewMonth, d) });
             }

             const remaining = 42 - cells.length;
             for (let d = 1; d <= remaining; d++) {
                 const nextM = this.viewMonth === 11 ? 0 : this.viewMonth + 1;
                 const nextY = this.viewMonth === 11 ? this.viewYear + 1 : this.viewYear;
                 cells.push({ day: d, current: false, ymd: this.formatYmd(nextY, nextM, d) });
             }

             return cells;
         },
         prevMonth() {
             if (this.viewMonth === 0) {
                 this.viewMonth = 11;
                 this.viewYear--;
             } else {
                 this.viewMonth--;
             }
         },
         nextMonth() {
             if (this.viewMonth === 11) {
                 this.viewMonth = 0;
                 this.viewYear++;
             } else {
                 this.viewMonth++;
             }
         },
         selectDate(ymd) {
             this.value = ymd;
             this.open = false;
             this.$nextTick(() => this.$el.closest('form').submit());
         },
         clearDate() {
             this.value = '';
             this.open = false;
             this.$nextTick(() => this.$el.closest('form').submit());
         }
     }">
    <input type="hidden" name="{{ $name }}" :value="value">

    <button type="button"
            @click="open = !open"
            class="h-9 inline-flex items-center justify-between gap-1.5 pl-2.5 pr-2 text-xs rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-[#059669] focus:outline-none focus:ring-2 focus:ring-[#059669]/20 focus:border-[#059669] font-semibold transition-all cursor-pointer"
            :class="value ? 'text-gray-700' : 'text-slate-400'">
        <span class="flex items-center gap-2 whitespace-nowrap">
            <i class="fa-regular fa-calendar text-[11px]" :class="value ? 'text-[#059669]' : 'text-gray-400'"></i>
            <span x-text="displayLabel"></span>
        </span>
        <i class="fa-solid fa-chevron-down text-[10px] text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#059669]' : ''"></i>
    </button>

    <div x-show="open"
         x-cloak
         @click.outside="open = false"
         @keydown.escape.window="open = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         class="absolute left-0 top-full z-50 mt-1.5 w-72 rounded-2xl bg-white border border-slate-200 shadow-xl p-3.5"
         style="display: none;">
        <!-- Month & Year Header -->
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-extrabold text-slate-900" x-text="`${monthNames[viewMonth]} ${viewYear}`"></span>
            <div class="flex items-center gap-1">
                <button type="button"
                        @click="prevMonth()"
                        class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                </button>
                <button type="button"
                        @click="nextMonth()"
                        class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        </div>

        <!-- Weekday Labels -->
        <div class="grid grid-cols-7 gap-1 text-center mb-1.5">
            <template x-for="dayName in ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']" :key="dayName">
                <span class="text-[11px] font-bold text-slate-400 py-1" x-text="dayName"></span>
            </template>
        </div>

        <!-- Calendar Grid -->
        <div class="grid grid-cols-7 gap-1 text-center">
            <template x-for="(cell, idx) in calendarDays" :key="idx">
                <button type="button"
                        @click="selectDate(cell.ymd)"
                        class="h-8 w-full text-xs rounded-xl flex items-center justify-center transition-all cursor-pointer"
                        :class="{
                            'bg-[#059669] text-white font-bold shadow-xs shadow-emerald-600/30': value === cell.ymd,
                            'bg-emerald-50 text-[#059669] font-bold ring-1 ring-emerald-200': value !== cell.ymd && cell.ymd === todayYmd,
                            'text-slate-700 hover:bg-emerald-50 hover:text-[#059669] font-medium': value !== cell.ymd && cell.ymd !== todayYmd && cell.current,
                            'text-slate-300 hover:bg-slate-50 font-normal': value !== cell.ymd && cell.ymd !== todayYmd && !cell.current
                        }"
                        x-text="cell.day">
                </button>
            </template>
        </div>

        <!-- Footer Actions -->
        <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-slate-100 text-xs">
            <button type="button"
                    @click="clearDate()"
                    class="px-2.5 py-1 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 font-semibold transition-colors cursor-pointer">
                Clear
            </button>
            <button type="button"
                    @click="selectDate(todayYmd)"
                    class="px-2.5 py-1 rounded-lg text-[#059669] hover:bg-emerald-50 font-bold transition-colors cursor-pointer">
                Today
            </button>
        </div>
    </div>
</div>
