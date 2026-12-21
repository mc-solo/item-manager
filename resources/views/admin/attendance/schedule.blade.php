@component('components.layouts.app')
@section('title', __('Attendance schedule'))

<div class="mx-auto max-w-3xl p-4 sm:p-6">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Attendance schedule</h1>
    <p class="mb-6 text-sm text-neutral-500">
        Current schedule: <span class="font-medium text-neutral-900 dark:text-neutral-100">{{ $setting->scheduleLabel() }}</span>,
        late grace {{ $setting->late_grace_minutes }} minutes. All times are 24-hour format.
        Changing the schedule only affects future clock ins. Existing records keep their original snapshot.
    </p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-900 bg-neutral-900 px-3 py-2 text-sm text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.attendance.schedule.update') }}"
        class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        @csrf
        @method('PUT')

        <fieldset>
            <legend class="mb-2 text-sm font-medium text-neutral-700 dark:text-neutral-200">Working days</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\AttendanceSetting::DAY_LABELS as $dayNumber => $dayLabel)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-neutral-300 px-3 py-2 text-sm text-neutral-700 dark:border-neutral-700 dark:text-neutral-200">
                        <input type="checkbox" name="working_days[]" value="{{ $dayNumber }}"
                            @checked(in_array($dayNumber, old('working_days', $setting->workingDays()), true))
                            class="rounded border-neutral-300">
                        {{ $dayLabel }}
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-neutral-500">Clock in on a non-working day is allowed, but flagged for admin review.</p>
        </fieldset>

        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="start_time" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Start time (24-hour)</label>
                <input type="text" name="start_time" id="start_time" value="{{ old('start_time', $setting->start_time) }}"
                    required pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="08:30" inputmode="numeric" autocomplete="off"
                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm tabular-nums dark:border-neutral-700 dark:bg-neutral-800">
            </div>
            <div>
                <label for="end_time" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">End time (24-hour)</label>
                <input type="text" name="end_time" id="end_time" value="{{ old('end_time', $setting->end_time) }}"
                    required pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="18:30" inputmode="numeric" autocomplete="off"
                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm tabular-nums dark:border-neutral-700 dark:bg-neutral-800">
            </div>
            <div>
                <label for="late_grace_minutes" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Late grace (minutes)</label>
                <input type="number" name="late_grace_minutes" id="late_grace_minutes" value="{{ old('late_grace_minutes', $setting->late_grace_minutes) }}"
                    required min="0" max="240" step="1" inputmode="numeric"
                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm tabular-nums dark:border-neutral-700 dark:bg-neutral-800">
                <p class="mt-1 text-xs text-neutral-500">0 means late counts from the start time.</p>
            </div>
        </div>

        <button type="submit"
            class="mt-6 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
            Save schedule
        </button>
    </form>
</div>
@endcomponent
