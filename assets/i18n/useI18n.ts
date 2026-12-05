import { ref, watchEffect } from 'vue'
import { translations, localeOptions, type Locale, type TranslationKey } from './translations'

const STORAGE_KEY = 'danilovl.scheduler_ui.locale'

function detectLocale(): Locale {
  const stored = localStorage.getItem(STORAGE_KEY)
  if (stored && stored in translations) {
    return stored as Locale
  }

  const browser = (navigator.language || 'en').slice(0, 2)

  return browser in translations ? (browser as Locale) : 'en'
}

const currentLocale = ref<Locale>(detectLocale())

watchEffect(() => {
  document.documentElement.lang = currentLocale.value
  document.documentElement.dir = currentLocale.value === 'ar' ? 'rtl' : 'ltr'
})

function t(key: TranslationKey, params?: Record<string, string | number>): string {
  const messages = translations[currentLocale.value] || translations.en
  let text = messages[key] || translations.en[key] || key

  if (params) {
    Object.entries(params).forEach(([name, value]) => {
      text = text.split(`{${name}}`).join(String(value))
    })
  }

  return text
}

function isTranslationKey(key: string): key is TranslationKey {
  return key in translations.en
}

function setLocale(locale: Locale): void {
  currentLocale.value = locale
  localStorage.setItem(STORAGE_KEY, locale)
}

export function useI18n() {
  return {
    t,
    isTranslationKey,
    currentLocale,
    setLocale,
    localeOptions,
  }
}
