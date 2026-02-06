import { createI18n } from 'vue-i18n';
import en from './locales/en.json';
import es from './locales/es.json';

// Get saved language from localStorage or browser language
const getSavedLanguage = () => {
    const saved = localStorage.getItem('c2_language');
    if (saved && ['en', 'es'].includes(saved)) {
        return saved;
    }
    
    // Detect browser language
    const browserLang = navigator.language.split('-')[0];
    return ['en', 'es'].includes(browserLang) ? browserLang : 'en';
};

const i18n = createI18n({
    legacy: false, // Use Composition API mode
    locale: getSavedLanguage(),
    fallbackLocale: 'en',
    messages: {
        en,
        es
    },
    globalInjection: true,
});

// Export function to change language
export const setLanguage = (lang) => {
    if (['en', 'es'].includes(lang)) {
        i18n.global.locale.value = lang;
        localStorage.setItem('c2_language', lang);
        document.documentElement.lang = lang;
    }
};

// Export function to get current language
export const getCurrentLanguage = () => {
    return i18n.global.locale.value;
};

export default i18n;
