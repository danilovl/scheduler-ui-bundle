import type { Trigger } from '@/types'
import type { TranslationKey } from '@/i18n/translations'
import { humanizeCron } from '@/utils/cron'
import { formatLongDuration } from '@/utils/format'

type Translate = (key: TranslationKey, params?: Record<string, string | number>) => string

const SINGLE_UNITS: Record<number, TranslationKey> = {
  1: 'everySecond',
  60: 'everyMinute',
  3600: 'everyHour',
  86400: 'everyDay',
}

export function humanizeTrigger(trigger: Trigger, locale: string, t: Translate): string {
  if (trigger.type === 'cron' && trigger.expression) {
    return humanizeCron(trigger.expression, locale, t) ?? trigger.expression
  }

  if (trigger.type === 'periodic' && trigger.intervalSeconds) {
    const seconds = trigger.intervalSeconds
    const singleKey = SINGLE_UNITS[seconds]
    if (singleKey) {
      return t(singleKey)
    }

    if (Number.isInteger(seconds)) {
      return t('everyDuration', { duration: formatLongDuration(seconds, locale) })
    }
  }

  if (trigger.type === 'callback') {
    return t('callbackTrigger')
  }

  return trigger.description
}
