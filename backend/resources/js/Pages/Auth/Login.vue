<script setup>
import { Head, useForm, Link } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import LanguageSwitcher from "../../Components/LanguageSwitcher.vue";

const { t } = useI18n();

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

const submit = () => {
    form.post("/login");
};
</script>

<template>
    <Head title="C2 Access" />

    <div
        class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-50 bg-login-pattern overflow-hidden"
    >
        <!-- Logo/Header -->
        <div class="mb-8 flex flex-col items-center">
            <Link href="/" class="flex flex-col items-center gap-3">
                <div
                    class="w-16 h-16 bg-gradient-to-br from-purple-600 to-purple-800 rounded-2xl flex items-center justify-center shadow-lg shadow-purple-500/30"
                >
                    <svg
                        class="w-10 h-10 text-white"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"
                        ></path>
                    </svg>
                </div>
                <h1
                    class="text-3xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-purple-600 to-purple-800"
                >
                    C2 Platform
                </h1>
            </Link>
        </div>

        <!-- Login Card -->
        <div
            class="w-full sm:max-w-md px-8 py-10 bg-white shadow-2xl shadow-purple-100 rounded-3xl border border-purple-50 relative z-10 transition-all duration-300 hover:shadow-purple-200/50"
        >
            <div class="mb-8 text-center">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">
                    System Access
                </h2>
                <p class="text-gray-500">
                    Enter your credentials to manage your agents
                </p>
            </div>

            <form @submit.prevent="submit">
                <div class="space-y-6">
                    <div>
                        <label
                            class="block text-sm font-semibold text-gray-700 mb-2"
                            >Email Address</label
                        >
                        <div class="relative group">
                            <div
                                class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 group-focus-within:text-purple-600 transition-colors"
                            >
                                <svg
                                    class="w-5 h-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                    ></path>
                                </svg>
                            </div>
                            <input
                                type="email"
                                v-model="form.email"
                                class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-600 focus:border-transparent outline-none transition-all placeholder:text-gray-400"
                                placeholder="name@company.com"
                                required
                                autofocus
                                autocomplete="username"
                            />
                        </div>
                        <p
                            v-if="form.errors.email"
                            class="mt-2 text-sm text-red-600 font-medium"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label
                                class="block text-sm font-semibold text-gray-700"
                                >Access Key</label
                            >
                        </div>
                        <div class="relative group">
                            <div
                                class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 group-focus-within:text-purple-600 transition-colors"
                            >
                                <svg
                                    class="w-5 h-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                    ></path>
                                </svg>
                            </div>
                            <input
                                type="password"
                                v-model="form.password"
                                class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-600 focus:border-transparent outline-none transition-all placeholder:text-gray-400"
                                placeholder="••••••••"
                                required
                                autocomplete="current-password"
                            />
                        </div>
                    </div>

                    <div class="flex items-center">
                        <input
                            type="checkbox"
                            v-model="form.remember"
                            id="remember"
                            class="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500"
                        />
                        <label
                            for="remember"
                            class="ml-2 block text-sm text-gray-600 cursor-pointer"
                            >Stay logged in</label
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full py-4 px-6 bg-gradient-to-r from-purple-600 to-purple-800 text-white font-bold rounded-xl shadow-lg shadow-purple-500/30 hover:shadow-purple-500/50 hover:-translate-y-0.5 transition-all focus:ring-4 focus:ring-purple-500/50 disabled:opacity-70 disabled:pointer-events-none"
                        :disabled="form.processing"
                    >
                        <span
                            v-if="form.processing"
                            class="flex items-center justify-center gap-2"
                        >
                            <svg
                                class="animate-spin h-5 w-5 text-white"
                                viewBox="0 0 24 24"
                            >
                                <circle
                                    class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"
                                    fill="none"
                                ></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                ></path>
                            </svg>
                            Authorizing...
                        </span>
                        <span v-else>Initiate Session</span>
                    </button>

                    <div class="text-center pt-2">
                        <Link
                            href="/"
                            class="text-sm font-medium text-gray-400 hover:text-purple-600 transition-colors"
                        >
                            &larr; Back to landing page
                        </Link>
                    </div>
                </div>
            </form>
        </div>

        <!-- Decorative Elements -->
        <div
            class="fixed -bottom-32 -left-32 w-96 h-96 bg-purple-200/30 rounded-full blur-3xl pointer-events-none"
        ></div>
        <div
            class="fixed -top-32 -right-32 w-96 h-96 bg-indigo-200/30 rounded-full blur-3xl pointer-events-none"
        ></div>

        <!-- Language Switcher -->
        <div class="fixed bottom-6 right-6 z-20">
            <LanguageSwitcher />
        </div>
    </div>
</template>

<style scoped>
.bg-login-pattern {
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%239370db' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
</style>
