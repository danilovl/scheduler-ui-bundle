import type { AppTab, SortDirection, SortKey, StateFilter, ViewMode } from '@/types'

export interface UrlState {
  tab: AppTab
  search: string
  state: StateFilter
  schedule: string
  view: ViewMode | null
  sort: SortKey
  direction: SortDirection
  hours: number
}

const TABS: AppTab[] = ['tasks', 'activity', 'upcoming']
const STATES: StateFilter[] = [
  'all',
  'ok',
  'failed',
  'running',
  'queued',
  'overdue',
  'never',
  'finished',
  'error',
  'paused',
  'stalled',
]
const VIEWS: ViewMode[] = ['grouped', 'table']
const SORTS: SortKey[] = ['default', 'name', 'status', 'nextRun', 'lastRun', 'duration', 'successRate']
const DEFAULT_HOURS = 24
const MAX_HOURS = 168

function pick<T extends string>(value: string | null, allowed: T[], fallback: T): T {
  return value !== null && (allowed as string[]).includes(value) ? (value as T) : fallback
}

export function readUrlState(): UrlState {
  const params = new URLSearchParams(window.location.search)
  const view = params.get('view')
  const hours = Number(params.get('hours'))

  return {
    tab: pick(params.get('tab'), TABS, 'tasks'),
    search: params.get('q') ?? '',
    state: pick(params.get('state'), STATES, 'all'),
    schedule: params.get('schedule') ?? '',
    view: view === 'grouped' || view === 'table' ? view : null,
    sort: pick(params.get('sort'), SORTS, 'default'),
    direction: params.get('dir') === 'desc' ? 'desc' : 'asc',
    hours: Number.isInteger(hours) && hours > 0 ? Math.min(hours, MAX_HOURS) : DEFAULT_HOURS,
  }
}

export function writeUrlState(state: UrlState): void {
  const params = new URLSearchParams(window.location.search)
  const values: Record<string, string> = {
    tab: state.tab === 'tasks' ? '' : state.tab,
    q: state.search.trim(),
    state: state.state === 'all' ? '' : state.state,
    schedule: state.schedule,
    view: state.view === null || !VIEWS.includes(state.view) ? '' : state.view,
    sort: state.sort === 'default' ? '' : state.sort,
    dir: state.sort === 'default' || state.direction === 'asc' ? '' : state.direction,
    hours: state.hours === DEFAULT_HOURS ? '' : String(state.hours),
  }

  Object.entries(values).forEach(([name, value]) => {
    if (value === '') {
      params.delete(name)
    } else {
      params.set(name, value)
    }
  })

  const query = params.toString()
  const url = `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`

  if (url !== `${window.location.pathname}${window.location.search}${window.location.hash}`) {
    window.history.replaceState(window.history.state, '', url)
  }
}
