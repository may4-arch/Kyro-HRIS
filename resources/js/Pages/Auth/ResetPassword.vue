<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import IconInput from '@/Components/IconInput.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    phone_number: {
        type: String,
        default: '',
    },
    status: {
        type: String,
        default: null,
    },
});

const form = useForm({
    phone_number: props.phone_number,
    otp: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout
        title="Reset Password"
        subtitle="Masukkan kode OTP dari WhatsApp dan buat password baru."
    >
        <Head title="Reset Password" />

        <div
            v-if="status"
            class="mb-4 rounded-sm border border-green-200 bg-green-50 px-3 py-2 text-sm font-medium text-green-700"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="phone_number" value="No. WhatsApp" />
                <IconInput
                    id="phone_number"
                    icon="phone"
                    type="tel"
                    inputmode="numeric"
                    class="mt-1"
                    v-model="form.phone_number"
                    placeholder="081234567890"
                    required
                    autocomplete="tel"
                />
                <InputError class="mt-1" :message="form.errors.phone_number" />
            </div>

            <div>
                <InputLabel for="otp" value="Kode OTP (6 Digit)" />
                <TextInput
                    id="otp"
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    class="mt-1 block w-full tabular-nums tracking-widest"
                    v-model="form.otp"
                    placeholder="123456"
                    required
                    autofocus
                    autocomplete="one-time-code"
                />
                <InputError class="mt-1" :message="form.errors.otp" />
            </div>

            <div>
                <InputLabel for="password" value="Password Baru" />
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

            <PrimaryButton class="w-full" :disabled="form.processing">
                Reset Password
            </PrimaryButton>

            <p class="text-center text-sm text-slate-600">
                Belum menerima kode?
                <Link
                    :href="route('password.request')"
                    class="font-medium text-primary hover:text-primary-hover"
                >
                    Kirim ulang OTP
                </Link>
            </p>
        </form>
    </GuestLayout>
</template>
