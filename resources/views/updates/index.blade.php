<x-layouts.app :title="__('Updates')">
    <div class="min-h-screen bg-neutral-50 px-4 py-6 dark:bg-zinc-800 sm:px-6">
        <div style="max-width: 48rem; margin: 0 auto;">
            <h1 class="text-2xl font-semibold text-neutral-900 dark:text-white">Updates</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                What changed in each version of Item Manager.
                @if ($version)
                    You are on <strong>v{{ $version }}</strong>.
                @endif
            </p>

            @forelse ($releases as $release)
                <section class="mt-6 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">
                            @if (strtolower($release['version']) === 'unreleased')
                                Coming in the next update
                            @else
                                v{{ $release['version'] }}
                            @endif
                        </h2>
                        @if ($release['date'])
                            <span class="text-sm text-neutral-500 dark:text-neutral-400">{{ $release['date'] }}</span>
                        @endif
                        @if ($version && $release['version'] === $version)
                            <span class="rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-semibold text-white dark:bg-white dark:text-neutral-900">Current</span>
                        @endif
                    </div>

                    @foreach ($release['notes'] as $note)
                        <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-300">{!! $note !!}</p>
                    @endforeach

                    @foreach ($release['groups'] as $group)
                        <h3 class="mt-4 text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ $group['name'] }}</h3>
                        <ul class="mt-2 text-sm text-neutral-700 dark:text-neutral-200" style="list-style: disc; padding-left: 1.25rem;">
                            @foreach ($group['items'] as $item)
                                <li style="margin-top: 0.25rem;">{!! $item !!}</li>
                            @endforeach
                        </ul>
                    @endforeach
                </section>
            @empty
                <p class="mt-6 text-sm text-neutral-500 dark:text-neutral-400">No updates documented yet.</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
