<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import IconInput from '@/Components/IconInput.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout title="Masuk ke KYRO" subtitle="Gunakan akun Anda untuk melanjutkan.">
        <Head title="Log in" />

        <div v-if="status" class="mb-4 rounded-sm bg-green-50 px-3 py-2 text-sm font-medium text-green-700">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="email" value="Email atau No. Telepon" />
                <IconInput
                    id="email"
                    icon="mail"
                    type="text"
                    class="mt-1"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Password" />
                <IconInput
                    id="password"
                    icon="lock"
                    type="password"
                    class="mt-1"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-slate-600">Ingat saya</span>
                </label>
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-sm font-medium text-primary hover:text-primary-hover"
                >
                    Lupa password?
                </Link>
            </div>

            <PrimaryButton class="w-full" :disabled="form.processing">Masuk</PrimaryButton>

            <p class="text-center text-sm text-slate-600">
                Belum punya akun?
                <Link :href="route('register')" class="font-medium text-primary hover:text-primary-hover">
                    Daftar
                </Link>
            </p>
        </form>
    </GuestLayout>
</template>
