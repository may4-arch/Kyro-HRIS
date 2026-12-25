<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { SIDEBAR_GROUPS, hasPermission } from '@/config/navigation';

defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    collapsed: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['close']);

const page = usePage();
const collapsedGroups = ref({});

const visibleGroups = computed(() => {
    const granted = page.props.auth?.permissions;

    return SIDEBAR_GROUPS.map((group) => ({
        ...group,
        items: group.items.filter((item) => hasPermission(granted, item.permissions)),
    })).filter((group) => group.items.length > 0);
});

const toggleGroup = (key) => {
    collapsedGroups.value = {
        ...collapsedGroups.value,
        [key]: !collapsedGroups.value[key],
    };
};

const hasRoute = (name) => route().has(name);
const isActive = (name) => {
    if (!hasRoute(name)) {
        return false;
    }

    const resourcePrefix = name.endsWith('.index') ? name.slice(0, -6) : name;

    return (
        route().current(name) ||
        route().current(`${resourcePrefix}.*`) ||
        (name === 'settings.roles' && route().current('settings.users.*'))
    );
};
</script>

<template>
    <aside
        class="fixed inset-y-0 left-0 z-30 flex flex-col border-r border-slate-200 bg-white transition-all duration-150 lg:translate-x-0"
        :class="[
            open ? 'translate-x-0' : '-translate-x-full',
            collapsed ? 'w-64 lg:w-16' : 'w-64',
        ]"
    >
        <div
            class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-5"
            :class="collapsed ? 'lg:justify-center lg:px-2' : ''"
        >
            <Link :href="route('dashboard')" class="flex items-center" @click="$emit('close')">
                <img
                    src="/images/logo-kyro.png"
                    alt="KYRO"
                    class="h-9 w-auto"
                    :class="collapsed ? 'lg:hidden' : ''"
                />
                <img
                    v-if="collapsed"
                    src="/images/logo-kyro-icon.png"
                    alt="KYRO"
                    class="hidden h-8 w-8 lg:block"
                />
            </Link>

            <button
                type="button"
                class="rounded-sm p-1.5 text-slate-500 transition-colors duration-150 hover:bg-slate-100 hover:text-slate-700 lg:hidden"
                aria-label="Tutup menu"
                @click="$emit('close')"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav
            class="flex-1 overflow-y-auto px-3 py-4"
            :class="collapsed ? 'space-y-2 lg:px-2' : 'space-y-2'"
        >
            <div
                v-for="(group, index) in visibleGroups"
                :key="group.key"
                class="space-y-0.5"
                :class="collapsed && index > 0 ? 'lg:border-t lg:border-slate-100 lg:pt-2' : ''"
            >
                <button
                    v-if="group.title"
                    type="button"
                    class="flex w-full items-center justify-between rounded-sm px-3 py-2 text-[13px] font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                    :class="collapsed ? 'lg:hidden' : ''"
                    :aria-expanded="!collapsedGroups[group.key]"
                    @click="toggleGroup(group.key)"
                >
                    <span class="flex min-w-0 items-center gap-3">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="group.icon" />
                        </svg>
                        <span class="truncate">{{ group.title }}</span>
                    </span>
                    <svg
                        class="h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform duration-150"
                        :class="collapsedGroups[group.key] ? '-rotate-90' : 'rotate-0'"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <div
                    v-show="!group.title || !collapsedGroups[group.key] || collapsed"
                    class="space-y-0.5"
                    :class="group.title ? (collapsed ? 'ml-5 border-l border-slate-200 pl-2 lg:ml-0 lg:border-l-0 lg:pl-0' : 'ml-5 border-l border-slate-200 pl-2') : ''"
                >
                    <template v-for="item in group.items" :key="item.route">
                        <Link
                            v-if="hasRoute(item.route)"
                            :href="route(item.route)"
                            :title="item.label"
                            class="flex items-center gap-3 rounded-sm border-l-[3px] px-3 py-2 text-[13px] transition-colors duration-150"
                            :class="[
                                collapsed ? 'lg:justify-center lg:border-l-0 lg:px-0' : '',
                                isActive(item.route)
                                    ? 'border-primary bg-primary-soft font-medium text-primary'
                                    : 'border-transparent font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                            ]"
                            @click="$emit('close')"
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                            </svg>
                            <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ item.label }}</span>
                        </Link>

                        <a
                            v-else
                            href="#"
                            aria-disabled="true"
                            :title="item.label"
                            class="flex items-center gap-3 rounded-sm border-l-[3px] border-transparent px-3 py-2 text-[13px] font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                            :class="collapsed ? 'lg:justify-center lg:border-l-0 lg:px-0' : ''"
                            @click.prevent
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                            </svg>
                            <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ item.label }}</span>
                        </a>
                    </template>
                </div>
            </div>
        </nav>
    </aside>
</template>
