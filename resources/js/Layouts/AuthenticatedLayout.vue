<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const sidebarOpen = ref(false);

const nav = [
    {
        label: 'Dashboard',
        route: 'dashboard',
        icon: 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
    },
    {
        label: 'Profil',
        route: 'profile.edit',
        icon: 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0',
    },
];
</script>

<template>
    <div class="min-h-screen bg-canvas">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-30 flex w-60 flex-col border-r border-slate-200 bg-white transition-transform duration-150 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center border-b border-slate-200 px-5">
                <Link :href="route('dashboard')">
                    <img src="/images/logo-kyro.png" alt="KYRO" class="h-9 w-auto" />
                </Link>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                <p class="px-3 pb-1 text-[11px] font-medium uppercase tracking-wider text-slate-400">General</p>
                <Link
                    v-for="item in nav"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex items-center gap-3 rounded-sm border-l-[3px] px-3 py-2 text-sm font-medium transition-colors duration-150"
                    :class="route().current(item.route)
                        ? 'border-primary bg-primary-soft text-primary'
                        : 'border-transparent text-slate-600 hover:bg-slate-50'"
                >
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                    </svg>
                    {{ item.label }}
                </Link>
            </nav>

            <div class="border-t border-slate-200 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded bg-primary-soft text-sm font-semibold uppercase text-primary">
                        {{ $page.props.auth.user.name.charAt(0) }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-900">{{ $page.props.auth.user.name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $page.props.auth.user.email }}</p>
                    </div>
                </div>
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="mt-3 w-full rounded-sm border border-slate-300 px-3 py-1.5 text-left text-sm text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                >
                    Logout
                </Link>
            </div>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-20 bg-slate-900/30 lg:hidden" @click="sidebarOpen = false"></div>

        <div class="lg:pl-60">
            <!-- Topbar -->
            <header class="sticky top-0 z-10 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
                <button
                    type="button"
                    class="rounded-sm p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                    aria-label="Buka menu"
                    @click="sidebarOpen = true"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="min-w-0 flex-1">
                    <slot name="header" />
                </div>
                <img src="/images/logo-kyro-icon.png" alt="" class="hidden h-8 w-8 sm:block" />
            </header>

            <main class="p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
