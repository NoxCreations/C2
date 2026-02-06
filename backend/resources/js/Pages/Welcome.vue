<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '../Components/LanguageSwitcher.vue';

const { t } = useI18n();

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});
</script>

<template>
    <Head :title="t('landing.title')" />

    <div class="min-h-screen bg-white">
        <!-- Navigation -->
        <nav class="fixed top-0 left-0 right-0 bg-white/90 backdrop-blur-md border-b border-gray-200 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center gap-2">
                        <div class="w-10 h-10 bg-gradient-to-br from-purple-600 to-purple-800 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                            </svg>
                        </div>
                        <span class="text-xl font-bold text-gray-900">C2 Platform</span>
                    </div>
                    
                    <div class="flex items-center gap-4">
                        <LanguageSwitcher />
                        <Link v-if="canLogin" href="/dashboard" class="pro-btn pro-btn-primary">
                            {{ t('landing.access_dashboard') }}
                        </Link>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero-gradient pt-32 pb-20 px-4">
            <div class="max-w-7xl mx-auto hero-content">
                <div class="text-center">
                    <h1 class="text-5xl md:text-6xl font-bold text-white mb-6 fade-in-up">
                        {{ t('landing.hero.title') }}
                    </h1>
                    <p class="text-xl md:text-2xl text-purple-100 mb-8 max-w-3xl mx-auto fade-in-up-delay-1">
                        {{ t('landing.hero.subtitle') }}
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center fade-in-up-delay-2">
                        <Link href="/dashboard" class="cta-primary">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                            {{ t('landing.hero.cta_primary') }}
                        </Link>
                        <a href="#features" class="cta-secondary">
                            {{ t('landing.hero.cta_secondary') }}
                        </a>
                    </div>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-20 max-w-4xl mx-auto">
                    <div class="stat-item bg-white/10 backdrop-blur-md rounded-xl border border-white/20">
                        <div class="stat-value text-white">99.9%</div>
                        <div class="stat-label text-purple-100">{{ t('landing.stats.uptime') }}</div>
                    </div>
                    <div class="stat-item bg-white/10 backdrop-blur-md rounded-xl border border-white/20">
                        <div class="stat-value text-white">&lt;50ms</div>
                        <div class="stat-label text-purple-100">{{ t('landing.stats.latency') }}</div>
                    </div>
                    <div class="stat-item bg-white/10 backdrop-blur-md rounded-xl border border-white/20">
                        <div class="stat-value text-white">24/7</div>
                        <div class="stat-label text-purple-100">{{ t('landing.stats.monitoring') }}</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="py-20 px-4 bg-gray-50">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-16">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">{{ t('landing.features.title') }}</h2>
                    <p class="text-xl text-gray-600 max-w-2xl mx-auto">{{ t('landing.features.subtitle') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <!-- Real-time Monitoring -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ t('landing.features.realtime.title') }}</h3>
                        <p class="text-gray-600">{{ t('landing.features.realtime.description') }}</p>
                    </div>

                    <!-- Remote Execution -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ t('landing.features.execution.title') }}</h3>
                        <p class="text-gray-600">{{ t('landing.features.execution.description') }}</p>
                    </div>

                    <!-- Multi-Agent -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ t('landing.features.multiagent.title') }}</h3>
                        <p class="text-gray-600">{{ t('landing.features.multiagent.description') }}</p>
                    </div>

                    <!-- Secure -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ t('landing.features.secure.title') }}</h3>
                        <p class="text-gray-600">{{ t('landing.features.secure.description') }}</p>
                    </div>

                    <!-- Cross-Platform -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ t('landing.features.crossplatform.title') }}</h3>
                        <p class="text-gray-600">{{ t('landing.features.crossplatform.description') }}</p>
                    </div>

                    <!-- Professional -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">{{ t('landing.features.professional.title') }}</h3>
                        <p class="text-gray-600">{{ t('landing.features.professional.description') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- How It Works -->
        <section class="py-20 px-4 bg-white">
            <div class="max-w-5xl mx-auto">
                <div class="text-center mb-16">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">{{ t('landing.how_it_works.title') }}</h2>
                    <p class="text-xl text-gray-600">{{ t('landing.how_it_works.subtitle') }}</p>
                </div>

                <div class="space-y-12">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <div class="step-connector"></div>
                        <h3 class="text-2xl font-semibold text-gray-900 mb-3">{{ t('landing.how_it_works.step1.title') }}</h3>
                        <p class="text-gray-600 text-lg">{{ t('landing.how_it_works.step1.description') }}</p>
                    </div>

                    <div class="step-card">
                        <div class="step-number">2</div>
                        <div class="step-connector"></div>
                        <h3 class="text-2xl font-semibold text-gray-900 mb-3">{{ t('landing.how_it_works.step2.title') }}</h3>
                        <p class="text-gray-600 text-lg">{{ t('landing.how_it_works.step2.description') }}</p>
                    </div>

                    <div class="step-card">
                        <div class="step-number">3</div>
                        <h3 class="text-2xl font-semibold text-gray-900 mb-3">{{ t('landing.how_it_works.step3.title') }}</h3>
                        <p class="text-gray-600 text-lg">{{ t('landing.how_it_works.step3.description') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tech Stack -->
        <section class="py-20 px-4 bg-gray-50">
            <div class="max-w-7xl mx-auto text-center">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">{{ t('landing.tech.title') }}</h2>
                <p class="text-lg text-gray-600 mb-12">{{ t('landing.tech.subtitle') }}</p>
                
                <div class="flex flex-wrap justify-center gap-4">
                    <span class="tech-badge">
                        <svg class="tech-badge-icon" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/></svg>
                        Laravel
                    </span>
                    <span class="tech-badge">Vue.js</span>
                    <span class="tech-badge">Python</span>
                    <span class="tech-badge">MySQL</span>
                    <span class="tech-badge">REST API</span>
                    <span class="tech-badge">WebSockets</span>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="py-20 px-4 bg-gradient-to-br from-purple-600 to-purple-800">
            <div class="max-w-4xl mx-auto text-center">
                <h2 class="text-4xl font-bold text-white mb-6">{{ t('landing.cta.title') }}</h2>
                <p class="text-xl text-purple-100 mb-8">{{ t('landing.cta.subtitle') }}</p>
                <Link href="/dashboard" class="cta-primary inline-flex">
                    {{ t('landing.cta.button') }}
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                    </svg>
                </Link>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-gray-900 text-gray-400 py-12 px-4">
            <div class="max-w-7xl mx-auto text-center">
                <div class="flex items-center justify-center gap-2 mb-4">
                    <div class="w-8 h-8 bg-gradient-to-br from-purple-600 to-purple-800 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                        </svg>
                    </div>
                    <span class="text-lg font-bold text-white">C2 Platform</span>
                </div>
                <p class="mb-4">{{ t('landing.footer.tagline') }}</p>
                <p class="text-sm">&copy; 2026 C2 Platform. {{ t('landing.footer.rights') }}</p>
            </div>
        </footer>
    </div>
</template>


