import { parseDate } from '@/utils/format'

export interface DayGroup<T> {
  key: string
  label: string
  items: T[]
}

const DAY_MS = 86400000

function startOfDay(time: number): number {
  const date = new Date(time)
  date.setHours(0, 0, 0, 0)

  return date.getTime()
}

export function dayLabel(time: number, locale: string): string {
  const today = startOfDay(Date.now())
  const offset = Math.round((startOfDay(time) - today) / DAY_MS)
  const date = new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short' }).format(time)

  if (Math.abs(offset) > 1) {
    return date
  }

  const relative = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' }).format(offset, 'day')
  const capitalized = relative.charAt(0).toLocaleUpperCase(locale) + relative.slice(1)

  return `${capitalized} · ${date}`
}

export function groupByDay<T>(items: T[], getValue: (item: T) => string | null, locale: string): DayGroup<T>[] {
  const groups: DayGroup<T>[] = []

  items.forEach((item) => {
    const time = parseDate(getValue(item))
    const key = time === null ? '' : String(startOfDay(time))
    const last = groups[groups.length - 1]

    if (last && last.key === key) {
      last.items.push(item)

      return
    }

    groups.push({ key, label: time === null ? '' : dayLabel(time, locale), items: [item] })
  })

  return groups
}

export function dayStarts(start: number, end: number): number[] {
  const result: number[] = []
  let day = startOfDay(start) + DAY_MS

  while (day < end) {
    result.push(day)
    day = startOfDay(day + DAY_MS + 3600000)
  }

  return result
}

export function formatShortTime(value: string | null, locale: string): string {
  const time = parseDate(value)
  if (time === null) {
    return ''
  }

  return new Intl.DateTimeFormat(locale, { timeStyle: 'short', hourCycle: 'h23' }).format(time)
}
