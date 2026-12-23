{{-- Correction form shared by the phone record card and the desktop table.
     Expects $record and $variant ('mobile' or 'desktop'). --}}
<details class="min-w-0">
    @if (($variant ?? 'mobile') === 'mobile')
        <summary class="att-summary justify-center rounded-lg border border-neutral-300 px-4 dark:border-neutral-700">
            Correct this record
            <span class="att-chevron" aria-hidden="true">&#9662;</span>
        </summary>
    @else
        <summary class="att-summary min-h-11 text-[13px] font-medium text-neutral-700 dark:text-neutral-200">
            Correct
            <span class="att-chevron" aria-hidden="true">&#9662;</span>
        </summary>
    @endif
    <form method="POST" action="{{ route('admin.attendance.records.correct', $record) }}"
        class="mt-3 grid min-w-0 gap-3 {{ ($variant ?? 'mobile') === 'desktop' ? 'w-72 max-w-[80vw]' : '' }}">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-2 gap-2">
            <div class="min-w-0">
                <label class="att-label text-xs">Clock in date</label>
                <input type="date" name="clock_in_date" required
                    value="{{ $record->clockInShopTime()->format('Y-m-d') }}"
                    class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="min-w-0">
                <label class="att-label text-xs">Time (24-hour)</label>
                <input type="text" name="clock_in_time" required pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="08:30" inputmode="numeric"
                    value="{{ $record->clockInShopTime()->format('H:i') }}"
                    class="att-input px-2 tabular-nums">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div class="min-w-0">
                <label class="att-label text-xs">Clock out date</label>
                <input type="date" name="clock_out_date"
                    value="{{ $record->clockOutShopTime()?->format('Y-m-d') }}"
                    class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="min-w-0">
                <label class="att-label text-xs">Time (24-hour)</label>
                <input type="text" name="clock_out_time" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="18:30" inputmode="numeric"
                    value="{{ $record->clockOutShopTime()?->format('H:i') }}"
                    class="att-input px-2 tabular-nums">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div class="min-w-0">
                <label class="att-label text-xs">Lunch out date</label>
                <input type="date" name="lunch_out_date"
                    value="{{ $record->lunchOutShopTime()?->format('Y-m-d') }}"
                    class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="min-w-0">
                <label class="att-label text-xs">Time (24-hour)</label>
                <input type="text" name="lunch_out_time" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="13:00" inputmode="numeric"
                    value="{{ $record->lunchOutShopTime()?->format('H:i') }}"
                    class="att-input px-2 tabular-nums">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div class="min-w-0">
                <label class="att-label text-xs">Back from lunch date</label>
                <input type="date" name="lunch_in_date"
                    value="{{ $record->lunchInShopTime()?->format('Y-m-d') }}"
                    class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="min-w-0">
                <label class="att-label text-xs">Time (24-hour)</label>
                <input type="text" name="lunch_in_time" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="14:00" inputmode="numeric"
                    value="{{ $record->lunchInShopTime()?->format('H:i') }}"
                    class="att-input px-2 tabular-nums">
            </div>
        </div>
        <p class="text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">Leave all lunch fields empty to clear lunch. Give both lunch out and return to set it.</p>
        <div class="min-w-0">
            <label class="att-label text-xs">Reason</label>
            <input type="text" name="reason" required maxlength="255" placeholder="Why is this being corrected?"
                class="att-input">
        </div>
        <button type="submit" class="att-btn att-btn-primary w-full">
            Save correction
        </button>
    </form>
    @if ($record->corrections->isNotEmpty())
        <div class="mt-3 grid min-w-0 gap-1 text-xs leading-relaxed break-words text-neutral-500 dark:text-neutral-400 {{ ($variant ?? 'mobile') === 'desktop' ? 'w-72 max-w-[80vw]' : '' }}">
            @foreach ($record->corrections as $correction)
                <p>
                    {{ \App\Models\AttendanceRecord::shopTime($correction->created_at)->format('Y-m-d H:i') }}
                    by {{ $correction->corrector?->name }}: {{ $correction->reason }}
                    (was {{ \App\Models\AttendanceRecord::shopTime($correction->original_clock_in_at)->format('H:i') }}
                    to {{ $correction->original_clock_out_at ? \App\Models\AttendanceRecord::shopTime($correction->original_clock_out_at)->format('H:i') : 'open' }},
                    lunch {{ $correction->original_lunch_out_at ? \App\Models\AttendanceRecord::shopTime($correction->original_lunch_out_at)->format('H:i') : 'none' }}
                    to {{ $correction->original_lunch_in_at ? \App\Models\AttendanceRecord::shopTime($correction->original_lunch_in_at)->format('H:i') : '-' }})
                </p>
            @endforeach
        </div>
    @endif
</details>
