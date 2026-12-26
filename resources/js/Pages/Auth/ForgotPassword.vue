<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import IconInput from '@/Components/IconInput.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    phone_number: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout
        title="Lupa Password"
        subtitle="Masukkan nomor WhatsApp yang terdaftar untuk menerima kode OTP reset password."
    >
        <Head title="Lupa Password" />

        <div
            v-if="status"
            class="mb-4 rounded-sm bg-green-50 px-3 py-2 text-sm font-medium text-green-700"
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
                    autofocus
                    autocomplete="tel"
                />
                <InputError class="mt-1" :message="form.errors.phone_number" />
            </div>

            <PrimaryButton class="w-full" :disabled="form.processing">
                Kirim Kode OTP
            </PrimaryButton>

            <p class="text-center text-sm text-slate-600">
                <Link
                    :href="route('login')"
                    class="font-medium text-primary hover:text-primary-hover"
                >
                    Kembali ke halaman masuk
                </Link>
            </p>
        </form>
    </GuestLayout>
</template>
