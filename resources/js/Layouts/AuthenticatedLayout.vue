<script setup>
import { ref } from 'vue';
import AppSidebar from '@/Components/AppSidebar.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';

const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
</script>

<template>
    <div class="min-h-screen bg-canvas">
        <AppSidebar
            :open="sidebarOpen"
            :collapsed="sidebarCollapsed"
            @close="sidebarOpen = false"
            @toggle-collapse="sidebarCollapsed = !sidebarCollapsed"
        />

        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-20 bg-slate-900/30 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        <div class="transition-all duration-150" :class="sidebarCollapsed ? 'lg:pl-16' : 'lg:pl-64'">
            <header class="sticky top-0 z-10 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
                <button
                    type="button"
                    class="rounded-sm p-2 text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700 lg:hidden"
                    aria-label="Buka menu"
                    @click="sidebarOpen = !sidebarOpen"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <button
                    type="button"
                    class="hidden rounded-sm p-2 text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700 lg:inline-flex"
                    :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                    :title="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                        />
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    <slot name="header" />
                </div>

                <Dropdown align="right" width="48">
                    <template #trigger>
                        <button
                            type="button"
                            class="flex items-center gap-2.5 rounded-sm px-2 py-1.5 text-left transition-colors duration-150 hover:bg-slate-50 focus:outline-none"
                        >
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded bg-primary-soft text-sm font-semibold uppercase text-primary">
                                {{ $page.props.auth.user.name.charAt(0) }}
                            </div>
                            <div class="hidden min-w-0 sm:block">
                                <p class="truncate text-sm font-medium leading-tight text-slate-900">
                                    {{ $page.props.auth.user.name }}
                                </p>
                                <p class="truncate text-xs leading-tight text-slate-500">
                                    {{ $page.props.auth.role_label || $page.props.auth.role }}
                                </p>
                            </div>
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                    </template>

                    <template #content>
                        <div class="border-b border-slate-100 px-4 py-2 sm:hidden">
                            <p class="truncate text-sm font-medium text-slate-900">
                                {{ $page.props.auth.user.name }}
                            </p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $page.props.auth.role_label || $page.props.auth.role }}
                            </p>
                        </div>
                        <DropdownLink :href="route('profile.edit')">Profil</DropdownLink>
                        <DropdownLink :href="route('logout')" method="post" as="button">Logout</DropdownLink>
                    </template>
                </Dropdown>
            </header>

            <main class="p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
