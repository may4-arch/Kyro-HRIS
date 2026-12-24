<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import IconInput from '@/Components/IconInput.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    phone_number: '',
    password: '',
    password_confirmation: '',
});



const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout title="Buat Akun" subtitle="Daftar untuk mulai menggunakan KYRO.">
        <Head title="Register" />

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="name" value="Nama" />
                <IconInput
                    id="name"
                    icon="user"
                    type="text"
                    class="mt-1"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />
                <IconInput
                    id="email"
                    icon="mail"
                    type="email"
                    class="mt-1"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="phone_number" value="Phone Number" />
                <IconInput
                    id="phone_number"
                    icon="phone"
                    type="tel"
                    class="mt-1"
                    v-model="form.phone_number"
                    required
                    autocomplete="tel"
                />
                <InputError class="mt-1" :message="form.errors.phone_number" />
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
                    autocomplete="new-password"
                />
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Konfirmasi Password" />
                <IconInput
                    id="password_confirmation"
                    icon="lock"
                    type="password"
                    class="mt-1"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                />
                <InputError class="mt-1" :message="form.errors.password_confirmation" />
            </div>

            <PrimaryButton class="w-full" :disabled="form.processing">Daftar</PrimaryButton>

            <p class="text-center text-sm text-slate-600">
                Sudah punya akun?
                <Link :href="route('login')" class="font-medium text-primary hover:text-primary-hover">
                    Masuk
                </Link>
            </p>
        </form>
    </GuestLayout>
</template>
