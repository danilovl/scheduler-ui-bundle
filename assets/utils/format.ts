const UNITS: [Intl.NumberFormatOptions['unit'], number][] = [
  ['day', 86400],
  ['hour', 3600],
  ['minute', 60],
  ['second', 1],
]

export function parseDate(value: string | null): number | null {
  if (!value) {
    return null
  }

  const time = Date.parse(value)

  return Number.isNaN(time) ? null : time
}

export function formatDateTime(value: string | null, locale: string): string {
  const time = parseDate(value)
  if (time === null) {
    return ''
  }

  return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'medium', hourCycle: 'h23' }).format(time)
}

export function formatTime(value: string | null, locale: string): string {
  const time = parseDate(value)
  if (time === null) {
    return ''
  }

  return new Intl.DateTimeFormat(locale, { timeStyle: 'medium', hourCycle: 'h23' }).format(time)
}

export function formatCompactDuration(totalSeconds: number): string {
  const seconds = Math.max(0, Math.floor(totalSeconds))
  const days = Math.floor(seconds / 86400)
  const hours = Math.floor((seconds % 86400) / 3600)
  const minutes = Math.floor((seconds % 3600) / 60)
  const rest = seconds % 60

  if (days > 0) {
    return `${days}d ${hours}h`
  }

  if (hours > 0) {
    return `${hours}h ${String(minutes).padStart(2, '0')}m`
  }

  if (minutes > 0) {
    return `${minutes}m ${String(rest).padStart(2, '0')}s`
  }

  return `${rest}s`
}

export function formatMilliseconds(value: number | null): string {
  if (value === null) {
    return '—'
  }

  if (value < 1000) {
    return `${Math.round(value)} ms`
  }

  if (value < 60000) {
    return `${(value / 1000).toFixed(2)} s`
  }

  return formatCompactDuration(value / 1000)
}

export function formatLongDuration(totalSeconds: number, locale: string): string {
  for (const [unit, size] of UNITS) {
    if (totalSeconds >= size && totalSeconds % size === 0) {
      return new Intl.NumberFormat(locale, { style: 'unit', unit, unitDisplay: 'long' }).format(totalSeconds / size)
    }
  }

  return new Intl.NumberFormat(locale, { style: 'unit', unit: 'second', unitDisplay: 'long' }).format(totalSeconds)
}

export function shortClassName(value: string | null): string {
  if (!value) {
    return ''
  }

  const parts = value.split('\\')

  return parts[parts.length - 1] || value
}

export function formatPercent(value: number | null): string {
  if (value === null) {
    return '—'
  }

  const rounded = Math.round(value * 10) / 10

  return `${rounded}%`
}
