@component('components.layouts.app')
@section('title', __('Attendance schedule'))

<div class="att-page max-w-3xl">
    <h1 class="att-title">Attendance schedule</h1>
    <p class="att-subtitle mb-5">
        Current schedule: <span class="font-medium text-neutral-900 dark:text-neutral-100">{{ $setting->scheduleLabel() }}</span>,
        late grace {{ $setting->late_grace_minutes }} minutes,
        lunch allowed {{ $setting->lunch_allowed_minutes ?? 60 }} minutes. All times are 24-hour format.
        Changing the schedule only affects future clock ins. Existing records keep their original snapshot.
    </p>

    @if (session('success'))
        <div class="att-alert att-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="att-alert att-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.attendance.schedule.update') }}" class="att-card">
        @csrf
        @method('PUT')

        <fieldset>
            <legend class="mb-2 text-sm font-medium text-neutral-700 dark:text-neutral-200">Working days</legend>
            <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                @foreach (\App\Models\AttendanceSetting::DAY_LABELS as $dayNumber => $dayLabel)
                    <label title="{{ $dayLabel }}" class="flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-neutral-300 px-1 py-2 text-sm font-medium text-neutral-700 transition-colors has-[:checked]:border-neutral-900 has-[:checked]:bg-neutral-900 has-[:checked]:text-white dark:border-neutral-700 dark:text-neutral-200 dark:has-[:checked]:border-neutral-100 dark:has-[:checked]:bg-neutral-100 dark:has-[:checked]:text-neutral-900">
                        <input type="checkbox" name="working_days[]" value="{{ $dayNumber }}"
                            @checked(in_array($dayNumber, old('working_days', $setting->workingDays()), true))
                            class="size-4 shrink-0 rounded border-neutral-300 accent-neutral-900 dark:accent-neutral-100">
                        {{ substr($dayLabel, 0, 3) }}
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">Clock in on a non-working day is allowed, but flagged for admin review.</p>
        </fieldset>

        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
            <div class="min-w-0">
                <label for="start_time" class="att-label">Start time (24-hour)</label>
                <input type="text" name="start_time" id="start_time" value="{{ old('start_time', $setting->start_time) }}"
                    required pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="08:30" inputmode="numeric" autocomplete="off"
                    class="att-input text-center tabular-nums">
            </div>
            <div class="min-w-0">
                <label for="end_time" class="att-label">End time (24-hour)</label>
                <input type="text" name="end_time" id="end_time" value="{{ old('end_time', $setting->end_time) }}"
                    required pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="18:30" inputmode="numeric" autocomplete="off"
                    class="att-input text-center tabular-nums">
            </div>
            <div class="min-w-0">
                <label for="late_grace_minutes" class="att-label">Late grace (minutes)</label>
                <input type="number" name="late_grace_minutes" id="late_grace_minutes" value="{{ old('late_grace_minutes', $setting->late_grace_minutes) }}"
                    required min="0" max="240" step="1" inputmode="numeric"
                    class="att-input text-center tabular-nums sm:text-left">
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">0 means late counts from the start time.</p>
            </div>
            <div class="min-w-0">
                <label for="lunch_allowed_minutes" class="att-label">Lunch allowed (minutes)</label>
                <input type="number" name="lunch_allowed_minutes" id="lunch_allowed_minutes" value="{{ old('lunch_allowed_minutes', $setting->lunch_allowed_minutes ?? 60) }}"
                    required min="1" max="480" step="1" inputmode="numeric"
                    class="att-input text-center tabular-nums sm:text-left">
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">Back later than this shows to admin with the exact minutes late. One lunch per day, no fixed start time.</p>
            </div>
        </div>

        <button type="submit" class="att-btn att-btn-primary mt-6 min-h-12 w-full text-base sm:w-auto sm:px-6 sm:text-sm">
            Save schedule
        </button>
    </form>
</div>
@endcomponent
