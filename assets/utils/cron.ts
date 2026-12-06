import type { TranslationKey } from '@/i18n/translations'

type Translate = (key: TranslationKey, params?: Record<string, string | number>) => string

const MACROS: Record<string, string> = {
  '@yearly': '0 0 1 1 *',
  '@annually': '0 0 1 1 *',
  '@monthly': '0 0 1 * *',
  '@weekly': '0 0 * * 0',
  '@daily': '0 0 * * *',
  '@midnight': '0 0 * * *',
  '@hourly': '0 * * * *',
}

const NUMBER = /^\d+$/
const STEP = /^\*\/(\d+)$/

function formatClock(hour: number, minute: number, locale: string): string {
  const date = new Date(2024, 0, 1, hour, minute)

  return new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(date)
}

function weekdayName(day: number, locale: string): string {
  const date = new Date(2024, 0, 7 + (day % 7))

  return new Intl.DateTimeFormat(locale, { weekday: 'long' }).format(date)
}

function parseWeekdays(field: string): number[] | null {
  const days = new Set<number>()

  for (const part of field.split(',')) {
    const range = part.match(/^(\d)-(\d)$/)
    if (range) {
      for (let day = Number(range[1]); day <= Number(range[2]); day++) {
        days.add(day % 7)
      }
      continue
    }

    if (!NUMBER.test(part)) {
      return null
    }

    days.add(Number(part) % 7)
  }

  return [...days].sort((a, b) => {
    return a - b
  })
}

function formatList(items: string[], locale: string): string {
  return new Intl.ListFormat(locale, { style: 'long', type: 'conjunction' }).format(items)
}

export function humanizeCron(expression: string, locale: string, t: Translate): string | null {
  const normalized = MACROS[expression.trim().toLowerCase()] ?? expression.trim()
  const parts = normalized.split(/\s+/)

  if (parts.length !== 5) {
    return null
  }

  const [minute, hour, dayOfMonth, month, dayOfWeek] = parts

  if (
    parts.every((part) => {
      return part === '*'
    })
  ) {
    return t('cronEveryMinute')
  }

  const minuteStep = minute.match(STEP)
  if (minuteStep && hour === '*' && dayOfMonth === '*' && month === '*' && dayOfWeek === '*') {
    return t('cronEveryNMinutes', { n: minuteStep[1] })
  }

  if (!NUMBER.test(minute)) {
    return null
  }

  const minuteLabel = minute.padStart(2, '0')

  if (hour === '*' && dayOfMonth === '*' && month === '*' && dayOfWeek === '*') {
    return t('cronHourlyAt', { minute: minuteLabel })
  }

  const hourStep = hour.match(STEP)
  if (hourStep && dayOfMonth === '*' && month === '*' && dayOfWeek === '*') {
    return t('cronEveryNHours', { n: hourStep[1], minute: minuteLabel })
  }

  if (!NUMBER.test(hour)) {
    return null
  }

  const time = formatClock(Number(hour), Number(minute), locale)

  if (dayOfMonth === '*' && month === '*' && dayOfWeek === '*') {
    return t('cronDailyAt', { time })
  }

  if (dayOfMonth === '*' && month === '*') {
    const days = parseWeekdays(dayOfWeek)
    if (days === null) {
      return null
    }

    if (days.join(',') === '1,2,3,4,5') {
      return t('cronWeekdaysAt', { time })
    }

    const names = days.map((day) => {
      return weekdayName(day, locale)
    })

    return t('cronWeeklyAt', { days: formatList(names, locale), time })
  }

  if (NUMBER.test(dayOfMonth) && month === '*' && dayOfWeek === '*') {
    return t('cronMonthlyAt', { day: dayOfMonth, time })
  }

  if (NUMBER.test(dayOfMonth) && NUMBER.test(month) && dayOfWeek === '*') {
    const date = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'long' }).format(
      new Date(2024, Number(month) - 1, Number(dayOfMonth)),
    )

    return t('cronYearlyAt', { date, time })
  }

  return null
}
