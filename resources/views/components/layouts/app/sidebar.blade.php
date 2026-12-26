<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        <a href="{{ route('dashboard') }}" class="me-5 flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
            <x-app-logo />
        </a>

        <flux:navlist variant="outline">
            <flux:navlist.group :heading="__('')" class="grid">
                <flux:navlist.item icon="chart-pie" :href="route('dashboard')"
                    :current="request()->routeIs('dashboard')" wire:navigate>{{ __('Dashboard') }}
                </flux:navlist.item>
                @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_USE_ATTENDANCE))
                <flux:navlist.item icon="clock" :href="route('attendance.index')"
                    :current="request()->routeIs('attendance.*')" wire:navigate>{{ __('Attendance') }}
                </flux:navlist.item>
                @endif
                @if (auth()->user()?->canManageUsers() || auth()->user()?->canViewAllAttendance() || auth()->user()?->canManageAttendance())
                <flux:navlist.group :heading="__('Admin')" class="grid">
                    @can('manage-users')
                    <flux:navlist.item icon="users" :href="route('admin.users.index')"
                        :current="request()->routeIs('admin.users.*')" wire:navigate>{{ __('Manage Users') }}</flux:navlist.item>
                    @endcan
                    @can('view-all-attendance')
                    <flux:navlist.item icon="clipboard-document-list" :href="route('admin.attendance.index')"
                        :current="request()->routeIs('admin.attendance.index', 'admin.attendance.export')" wire:navigate>{{ __('Attendance report') }}</flux:navlist.item>
                    <flux:navlist.item icon="list-bullet" :href="route('admin.attendance.events.index')"
                        :current="request()->routeIs('admin.attendance.events.*')" wire:navigate>{{ __('Attendance events') }}</flux:navlist.item>
                    @endcan
                    @can('manage-attendance')
                    <flux:navlist.item icon="map-pin" :href="route('admin.attendance.locations.index')"
                        :current="request()->routeIs('admin.attendance.locations.*')" wire:navigate>{{ __('Attendance locations') }}</flux:navlist.item>
                    <flux:navlist.item icon="calendar-days" :href="route('admin.attendance.schedule.index')"
                        :current="request()->routeIs('admin.attendance.schedule.*')" wire:navigate>{{ __('Attendance schedule') }}</flux:navlist.item>
                    @endcan
                </flux:navlist.group>
                @endif
                <flux:navlist.group :heading="__('Orders')" class="grid">
                    <flux:navlist.item icon="device-phone-mobile" :href="route('devices.index')"
                        :current="request()->routeIs('devices.*', 'device.*')" wire:navigate>{{ __('Orders') }}</flux:navlist.item>
                    @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_VIEW_QUICK_ORDERS))
                    <flux:navlist.item icon="bolt" :href="route('quick-orders.index')"
                        :current="request()->routeIs('quick-orders.*')" wire:navigate>{{ __('Quick orders') }}</flux:navlist.item>
                    @endif
                    @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_VIEW_INVENTORY))
                    @php $inventoryInShopCount = \App\Models\InventoryItem::inShop()->count(); @endphp
                    <flux:navlist.item icon="archive-box" :href="route('inventory.index')"
                        :current="request()->routeIs('inventory.*')" wire:navigate>
                        {{ __('Inventory') }}
                        @if ($inventoryInShopCount > 0)
                            <span class="ms-auto inline-flex min-w-6 items-center justify-center rounded-full bg-neutral-900 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-white dark:bg-white dark:text-neutral-900">{{ $inventoryInShopCount }}</span>
                        @endif
                    </flux:navlist.item>
                    @endif
                </flux:navlist.group>
            </flux:navlist.group>
        </flux:navlist>

        <flux:spacer />

        @php
            $appVersion = file_exists(base_path('VERSION')) ? trim(file_get_contents(base_path('VERSION'))) : null;
        @endphp
        @if ($appVersion && auth()->user()?->isAdmin())
            <a href="{{ route('updates.index') }}" wire:navigate
                class="text-xs text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white"
                style="display: block; padding: 0 0.75rem 0.5rem;">v{{ $appVersion }} &middot; {{ __('Updates') }}</a>
        @endif

        <!-- Desktop User Menu -->
        <flux:dropdown class="hidden lg:block" position="bottom" align="start">
            <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()"
                icon:trailing="chevrons-up-down" />

            <flux:menu class="w-[220px]">
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    @fluxScripts
</body>

</html>
