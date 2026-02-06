<script setup>
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { setLanguage, getCurrentLanguage } from '../i18n';

const { locale } = useI18n();
const isOpen = ref(false);

const currentLanguage = computed(() => getCurrentLanguage());

const languages = [
    { code: 'en', name: 'English', flag: '🇺🇸' },
    { code: 'es', name: 'Español', flag: '🇪🇸' },
];

const currentLangData = computed(() => {
    return languages.find(lang => lang.code === currentLanguage.value) || languages[0];
});

const switchLanguage = (langCode) => {
    setLanguage(langCode);
    isOpen.value = false;
};

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
};

// Close dropdown when clicking outside
const closeDropdown = () => {
    isOpen.value = false;
};
</script>

<template>
    <div class="language-switcher" v-click-outside="closeDropdown">
        <button 
            @click="toggleDropdown"
            class="language-btn"
            :aria-label="'Change language'"
        >
            <span class="flag">{{ currentLangData.flag }}</span>
            <span class="lang-code">{{ currentLangData.code.toUpperCase() }}</span>
            <svg 
                class="chevron" 
                :class="{ 'rotate': isOpen }"
                fill="none" 
                stroke="currentColor" 
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <transition name="dropdown">
            <div v-if="isOpen" class="language-dropdown">
                <button
                    v-for="lang in languages"
                    :key="lang.code"
                    @click="switchLanguage(lang.code)"
                    class="language-option"
                    :class="{ 'active': lang.code === currentLanguage }"
                >
                    <span class="flag">{{ lang.flag }}</span>
                    <span class="lang-name">{{ lang.name }}</span>
                    <svg 
                        v-if="lang.code === currentLanguage"
                        class="check-icon" 
                        fill="none" 
                        stroke="currentColor" 
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </button>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.language-switcher {
    position: relative;
}

.language-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: #374151;
    cursor: pointer;
    transition: all 0.2s;
}

.language-btn:hover {
    background: #f9fafb;
    border-color: #d1d5db;
}

.flag {
    font-size: 1.25rem;
    line-height: 1;
}

.lang-code {
    font-weight: 600;
}

.chevron {
    width: 1rem;
    height: 1rem;
    transition: transform 0.2s;
}

.chevron.rotate {
    transform: rotate(180deg);
}

.language-dropdown {
    position: absolute;
    top: calc(100% + 0.5rem);
    right: 0;
    min-width: 10rem;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    overflow: hidden;
    z-index: 50;
}

.language-option {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    width: 100%;
    padding: 0.75rem 1rem;
    background: white;
    border: none;
    font-size: 0.875rem;
    color: #374151;
    cursor: pointer;
    transition: background 0.15s;
}

.language-option:hover {
    background: #f9fafb;
}

.language-option.active {
    background: #eff6ff;
    color: #2563eb;
}

.lang-name {
    flex: 1;
    text-align: left;
}

.check-icon {
    width: 1rem;
    height: 1rem;
    color: #2563eb;
}

/* Dropdown transition */
.dropdown-enter-active,
.dropdown-leave-active {
    transition: all 0.2s;
}

.dropdown-enter-from,
.dropdown-leave-to {
    opacity: 0;
    transform: translateY(-0.5rem);
}
</style>
