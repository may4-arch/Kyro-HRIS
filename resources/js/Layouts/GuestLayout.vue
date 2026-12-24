<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: String,
    subtitle: String,
});
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-canvas px-4 py-8">
        <Link href="/">
            <img src="/images/logo-kyro.png" alt="KYRO" class="h-14 w-auto" />
        </Link>

        <div class="mt-6 w-full max-w-md rounded-sm border border-slate-200 bg-white p-8">
            <div v-if="title" class="mb-6">
                <h1 class="text-xl font-semibold text-slate-900">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 text-sm text-slate-600">{{ subtitle }}</p>
            </div>
            <slot />
        </div>
    </div>
</template>
