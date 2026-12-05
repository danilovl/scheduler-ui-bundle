import { en, type TranslationKey, type TranslationMessages } from './en'
import { ru } from './ru'
import { de } from './de'
import { es } from './es'
import { fr } from './fr'
import { pt } from './pt'
import { zh } from './zh'
import { ja } from './ja'
import { ar } from './ar'
import { hi } from './hi'

export type Locale = 'en' | 'zh' | 'hi' | 'es' | 'fr' | 'ar' | 'pt' | 'ru' | 'ja' | 'de'

export type { TranslationKey, TranslationMessages }

export interface LocaleOption {
  code: Locale
  name: string
}

export const localeOptions: LocaleOption[] = [
  { code: 'en', name: 'English' },
  { code: 'zh', name: '中文' },
  { code: 'hi', name: 'हिन्दी' },
  { code: 'es', name: 'Español' },
  { code: 'fr', name: 'Français' },
  { code: 'ar', name: 'العربية' },
  { code: 'pt', name: 'Português' },
  { code: 'ru', name: 'Русский' },
  { code: 'ja', name: '日本語' },
  { code: 'de', name: 'Deutsch' },
]

export const translations: Record<Locale, TranslationMessages> = { en, ru, de, es, fr, pt, zh, ja, ar, hi }
