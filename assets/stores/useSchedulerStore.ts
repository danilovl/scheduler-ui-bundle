import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import * as api from '@/services/api'
import { setServerTime, useNow } from '@/composables/useNow'
import { useToastStore } from '@/stores/useToastStore'
import { useI18n } from '@/i18n/useI18n'
import { parseDate, formatMilliseconds } from '@/utils/format'
import { readUrlState, writeUrlState } from '@/utils/urlState'
import type {
  Activity,
  AppConfig,
  AppTab,
  Overview,
  RunRecord,
  Schedule,
  SortDirection,
  SortKey,
  StateFilter,
  Task,
  TaskState,
  ViewMode,
} from '@/types'

const VIEW_STORAGE_KEY = 'danilovl.scheduler_ui.view'
const COLLAPSED_STORAGE_KEY = 'danilovl.scheduler_ui.collapsed'
const LEGACY_GROUP_STORAGE_KEY = 'danilovl.scheduler_ui.group'
const NEXT_RUN_REFRESH_DELAY = 3000
const MIN_REFRESH_GAP = 5000

export const STATE_ORDER: TaskState[] = [
  'failed',
  'overdue',
  'error',
  'stalled',
  'running',
  'queued',
  'paused',
  'ok',
  'never',
  'finished',
]

export const PROBLEM_STATES: TaskState[] = ['failed', 'overdue', 'error', 'stalled']

export const ACTIVITY_HOURS: number[] = [1, 6, 24, 72, 168]
export const MAX_ACTIVITY_HOURS = 168

export function taskKey(task: Pick<Task, 'scheduleName' | 'id'>): string {
  return `${task.scheduleName}/${task.id}`
}

function detectView(): ViewMode {
  const stored = localStorage.getItem(VIEW_STORAGE_KEY)
  if (stored === 'grouped' || stored === 'table') {
    return stored
  }

  return localStorage.getItem(LEGACY_GROUP_STORAGE_KEY) === '0' ? 'table' : 'grouped'
}

const STICKY_OFFSET = 124

function scrollToTaskRow(key: string, always: boolean): void {
  window.setTimeout(() => {
    const element = document.getElementById(`task-${key}`)
    if (!element) {
      return
    }

    const top = element.getBoundingClientRect().top
    const isHidden = top < STICKY_OFFSET || top > window.innerHeight

    if (always || isHidden) {
      const target = Math.max(0, window.scrollY + top - STICKY_OFFSET)
      window.scrollTo({ top: target, behavior: 'smooth' })
    }
  }, 50)
}

function readCollapsed(): string[] {
  try {
    const value: unknown = JSON.parse(localStorage.getItem(COLLAPSED_STORAGE_KEY) ?? '[]')

    return Array.isArray(value)
      ? value.filter((item): item is string => {
          return typeof item === 'string'
        })
      : []
  } catch {
    return []
  }
}

function compareNullable(first: number | null, second: number | null): number {
  if (first === null && second === null) {
    return 0
  }

  if (first === null) {
    return 1
  }

  if (second === null) {
    return -1
  }

  return first - second
}

export const useSchedulerStore = defineStore('scheduler', () => {
  const toast = useToastStore()
  const { t, isTranslationKey } = useI18n()
  const { now } = useNow()
  const initialUrlState = readUrlState()

  const config = ref<AppConfig>({
    allowManualRun: false,
    allowPause: false,
    runMode: 'sync',
    refreshInterval: 0,
    historySize: 20,
    nextRunsCount: 5,
    overdueTolerance: 60,
  })
  const overview = ref<Overview | null>(null)
  const isLoading = ref(false)
  const isRefreshing = ref(false)
  const loadError = ref<string | null>(null)
  const lastLoadedAt = ref<number | null>(null)

  const tab = ref<AppTab>(initialUrlState.tab)
  const search = ref(initialUrlState.search)
  const stateFilter = ref<StateFilter>(initialUrlState.state)
  const scheduleFilter = ref(initialUrlState.schedule)
  const view = ref<ViewMode>(initialUrlState.view ?? detectView())
  const sortKey = ref<SortKey>(initialUrlState.sort)
  const sortDirection = ref<SortDirection>(initialUrlState.direction)

  const expanded = ref<Set<string>>(new Set())
  const returnTab = ref<AppTab | null>(null)
  const runningTasks = ref<Set<string>>(new Set())
  const pausingTasks = ref<Set<string>>(new Set())
  const histories = ref<Record<string, RunRecord[]>>({})
  const historyLoading = ref<Set<string>>(new Set())

  const activity = ref<Activity | null>(null)
  const activityHours = ref(initialUrlState.hours)
  const activityLoading = ref(false)
  const activityError = ref<string | null>(null)

  watch(view, (value) => {
    localStorage.setItem(VIEW_STORAGE_KEY, value)
  })

  watch(
    [tab, search, stateFilter, scheduleFilter, view, sortKey, sortDirection, activityHours],
    () => {
      writeUrlState({
        tab: tab.value,
        search: search.value,
        state: stateFilter.value,
        schedule: scheduleFilter.value,
        view: view.value,
        sort: sortKey.value,
        direction: sortDirection.value,
        hours: activityHours.value,
      })
    },
    { immediate: true },
  )

  watch(tab, (value) => {
    if (value !== 'tasks') {
      void loadActivity()
    }
  })

  watch(activityHours, () => {
    void loadActivity()
  })

  const schedules = computed<Schedule[]>(() => {
    return overview.value?.schedules ?? []
  })

  const scheduleNames = computed<string[]>(() => {
    return schedules.value.map((schedule) => {
      return schedule.name
    })
  })

  const allTasks = computed<Task[]>(() => {
    return schedules.value.flatMap((schedule) => {
      return schedule.tasks
    })
  })

  const tasksByKey = computed<Map<string, Task>>(() => {
    return new Map(
      allTasks.value.map((task) => {
        return [taskKey(task), task]
      }),
    )
  })

  const scopedTasks = computed<Task[]>(() => {
    if (scheduleFilter.value === '') {
      return allTasks.value
    }

    return allTasks.value.filter((task) => {
      return task.scheduleName === scheduleFilter.value
    })
  })

  const stateCounts = computed<Record<TaskState, number>>(() => {
    const counts = Object.fromEntries(
      STATE_ORDER.map((state) => {
        return [state, 0]
      }),
    ) as Record<TaskState, number>

    scopedTasks.value.forEach((task) => {
      counts[task.state] += 1
    })

    return counts
  })

  const problemCount = computed(() => {
    return PROBLEM_STATES.reduce((total, state) => {
      return total + stateCounts.value[state]
    }, 0)
  })

  const collapsedSchedules = ref<string[]>(readCollapsed())

  function isScheduleCollapsed(name: string): boolean {
    return collapsedSchedules.value.includes(name)
  }

  function toggleScheduleCollapsed(name: string): void {
    collapsedSchedules.value = isScheduleCollapsed(name)
      ? collapsedSchedules.value.filter((item) => {
          return item !== name
        })
      : [...collapsedSchedules.value, name]
    localStorage.setItem(COLLAPSED_STORAGE_KEY, JSON.stringify(collapsedSchedules.value))
  }

  const hasFilters = computed(() => {
    return search.value.trim() !== '' || stateFilter.value !== 'all' || scheduleFilter.value !== ''
  })

  function matchesSearch(task: Task, schedule: Schedule, terms: string[]): boolean {
    if (terms.length === 0) {
      return true
    }

    const haystack = [
      task.title,
      task.id,
      task.provider,
      task.trigger.description,
      task.trigger.expression ?? '',
      schedule.name,
      schedule.transport,
      ...task.messages.flatMap((message) => {
        return [
          message.class,
          ...message.fields.map((field) => {
            return `${field.name} ${field.value}`
          }),
        ]
      }),
    ]
      .join(' ')
      .toLowerCase()

    return terms.every((term) => {
      return haystack.includes(term)
    })
  }

  function sortValue(task: Task): number | string | null {
    switch (sortKey.value) {
      case 'name':
        return task.title.toLowerCase()
      case 'status':
        return STATE_ORDER.indexOf(task.state)
      case 'nextRun':
        return parseDate(task.nextRunAt)
      case 'lastRun':
        return parseDate(task.lastRun?.startedAt ?? null)
      case 'duration':
        return task.stats.averageDurationMs
      case 'successRate':
        return task.stats.successRate
      default:
        return null
    }
  }

  function sortTasks(tasks: Task[]): Task[] {
    if (sortKey.value === 'default') {
      return tasks
    }

    const direction = sortDirection.value === 'asc' ? 1 : -1

    return [...tasks].sort((first, second) => {
      const firstValue = sortValue(first)
      const secondValue = sortValue(second)

      if (typeof firstValue === 'string' && typeof secondValue === 'string') {
        return firstValue.localeCompare(secondValue) * direction
      }

      const numericFirst = typeof firstValue === 'number' ? firstValue : null
      const numericSecond = typeof secondValue === 'number' ? secondValue : null
      const result = compareNullable(numericFirst, numericSecond)

      if (numericFirst === null || numericSecond === null) {
        return result
      }

      return result * direction
    })
  }

  const filteredSchedules = computed<Schedule[]>(() => {
    const terms = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean)

    return schedules.value
      .filter((schedule) => {
        return scheduleFilter.value === '' || schedule.name === scheduleFilter.value
      })
      .map((schedule) => {
        const tasks = schedule.tasks.filter((task) => {
          const stateMatches = stateFilter.value === 'all' || task.state === stateFilter.value

          return stateMatches && matchesSearch(task, schedule, terms)
        })

        return { ...schedule, tasks: sortTasks(tasks) }
      })
      .filter((schedule) => {
        const isUnfiltered = search.value.trim() === '' && stateFilter.value === 'all'

        return schedule.tasks.length > 0 || (isUnfiltered && (schedule.error !== null || schedule.tasks.length === 0))
      })
  })

  const filteredTasks = computed<Task[]>(() => {
    const tasks = filteredSchedules.value.flatMap((schedule) => {
      return schedule.tasks
    })

    return sortTasks(tasks)
  })

  function findSchedule(name: string): Schedule | undefined {
    return schedules.value.find((schedule) => {
      return schedule.name === name
    })
  }

  function findTask(scheduleName: string, taskId: string): Task | undefined {
    return tasksByKey.value.get(`${scheduleName}/${taskId}`)
  }

  function translateError(key: string): string {
    return isTranslationKey(key) ? t(key) : key
  }

  async function loadConfig(): Promise<void> {
    try {
      config.value = await api.fetchConfig()
    } catch {
      return
    }
  }

  async function load(silent = false): Promise<void> {
    if (isLoading.value || isRefreshing.value) {
      return
    }

    if (silent && overview.value !== null) {
      isRefreshing.value = true
    } else {
      isLoading.value = true
    }

    try {
      const data = await api.fetchOverview()
      overview.value = data
      loadError.value = null
      lastLoadedAt.value = Date.now()

      const serverTime = parseDate(data.generatedAt)
      if (serverTime !== null) {
        setServerTime(serverTime)
      }

      if (scheduleFilter.value !== '' && !scheduleNames.value.includes(scheduleFilter.value)) {
        scheduleFilter.value = ''
      }

      expanded.value.forEach((key) => {
        const [scheduleName, ...rest] = key.split('/')
        void loadHistory(scheduleName, rest.join('/'), true)
      })

      if (tab.value !== 'tasks') {
        void loadActivity(true)
      }
    } catch (error) {
      const key = api.getErrorKey(error)
      loadError.value = translateError(key)

      if (overview.value !== null) {
        toast.error(t('loadError'), loadError.value)
      }
    } finally {
      isLoading.value = false
      isRefreshing.value = false
    }
  }

  async function loadActivity(silent = false): Promise<void> {
    if (activityLoading.value) {
      return
    }

    activityLoading.value = true

    try {
      activity.value = await api.fetchActivity(activityHours.value)
      activityError.value = null
    } catch (error) {
      activityError.value = translateError(api.getErrorKey(error))

      if (!silent) {
        toast.error(t('loadError'), activityError.value)
      }
    } finally {
      activityLoading.value = false
    }
  }

  async function loadHistory(scheduleName: string, taskId: string, silent = false): Promise<void> {
    const key = `${scheduleName}/${taskId}`
    if (!silent) {
      historyLoading.value.add(key)
    }

    try {
      const history = await api.fetchHistory(scheduleName, taskId)
      histories.value = { ...histories.value, [key]: history.items }
    } catch (error) {
      if (!silent) {
        toast.error(translateError(api.getErrorKey(error)))
      }
    } finally {
      historyLoading.value.delete(key)
    }
  }

  function toggleExpanded(task: Task): void {
    const key = taskKey(task)
    if (expanded.value.has(key)) {
      expanded.value.delete(key)

      return
    }

    expanded.value.add(key)
    void loadHistory(task.scheduleName, task.id)
  }

  function openTask(scheduleName: string, taskId: string): void {
    const task = findTask(scheduleName, taskId)
    if (!task) {
      return
    }

    returnTab.value = tab.value === 'tasks' ? null : tab.value
    tab.value = 'tasks'
    search.value = ''
    stateFilter.value = 'all'
    scheduleFilter.value = ''

    if (isScheduleCollapsed(task.scheduleName)) {
      toggleScheduleCollapsed(task.scheduleName)
    }

    const key = taskKey(task)
    if (!expanded.value.has(key)) {
      expanded.value.add(key)
      void loadHistory(task.scheduleName, task.id)
    }

    scrollToTaskRow(key, true)
  }

  function collapseTask(task: Task): void {
    const key = taskKey(task)
    expanded.value.delete(key)
    scrollToTaskRow(key, false)
  }

  function collapseAll(): boolean {
    const hadExpanded = expanded.value.size > 0
    expanded.value.clear()

    return hadExpanded
  }

  function returnBack(task: Task): void {
    const target = returnTab.value
    collapseTask(task)
    returnTab.value = null

    if (target !== null) {
      tab.value = target
    }
  }

  function isExpanded(task: Task): boolean {
    return expanded.value.has(taskKey(task))
  }

  function isRunning(task: Task): boolean {
    return runningTasks.value.has(taskKey(task))
  }

  function isPausing(task: Task): boolean {
    return pausingTasks.value.has(taskKey(task))
  }

  async function run(task: Task): Promise<void> {
    const key = taskKey(task)
    if (runningTasks.value.has(key)) {
      return
    }

    runningTasks.value.add(key)

    try {
      const result = await api.runTask(task.scheduleName, task.id)
      const failed = result.records.find((record) => {
        return record.status === 'failed'
      })
      const queued = result.records.find((record) => {
        return record.status === 'queued'
      })

      if (failed) {
        toast.error(t('runFailed', { task: task.title }), failed.error ?? undefined)
      } else if (queued) {
        toast.info(t('runQueued', { task: task.title, transport: queued.transport ?? '' }))
      } else {
        const duration = result.records.reduce((total, record) => {
          return total + (record.durationMs ?? 0)
        }, 0)
        toast.success(t('runSuccess', { task: task.title, duration: formatMilliseconds(duration) }))
      }
    } catch (error) {
      toast.error(t('runFailed', { task: task.title }), translateError(api.getErrorKey(error)))
    } finally {
      runningTasks.value.delete(key)
    }

    await load(true)

    if (expanded.value.has(key)) {
      await loadHistory(task.scheduleName, task.id, true)
    }
  }

  async function togglePause(task: Task): Promise<void> {
    const key = taskKey(task)
    if (pausingTasks.value.has(key)) {
      return
    }

    pausingTasks.value.add(key)

    try {
      if (task.paused) {
        await api.resumeTask(task.scheduleName, task.id)
        toast.success(t('taskResumed', { task: task.title }))
      } else {
        await api.pauseTask(task.scheduleName, task.id)
        toast.info(t('taskPaused', { task: task.title }))
      }
    } catch (error) {
      toast.error(translateError(api.getErrorKey(error)))
    } finally {
      pausingTasks.value.delete(key)
    }

    await load(true)
  }

  async function clearTaskHistory(task: Task): Promise<void> {
    try {
      await api.clearHistory(task.scheduleName, task.id)
      histories.value = { ...histories.value, [taskKey(task)]: [] }
      toast.success(t('historyCleared'))
      await load(true)
    } catch (error) {
      toast.error(translateError(api.getErrorKey(error)))
    }
  }

  async function interruptRun(task: Task, record: RunRecord): Promise<void> {
    try {
      await api.interruptRun(task.scheduleName, task.id, record.id)
      toast.success(t('runInterrupted'))
    } catch (error) {
      toast.error(translateError(api.getErrorKey(error)))
    }

    await load(true)
    await loadHistory(task.scheduleName, task.id, true)
  }

  async function deleteRun(task: Task, record: RunRecord): Promise<void> {
    try {
      await api.deleteRun(task.scheduleName, task.id, record.id)
      toast.success(t('runDeleted'))
    } catch (error) {
      toast.error(translateError(api.getErrorKey(error)))
    }

    await load(true)
    await loadHistory(task.scheduleName, task.id, true)
  }

  function setSort(key: SortKey): void {
    if (sortKey.value === key && key !== 'default') {
      sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'

      return
    }

    sortKey.value = key
    sortDirection.value = key === 'lastRun' ? 'desc' : 'asc'
  }

  function resetFilters(): void {
    search.value = ''
    stateFilter.value = 'all'
    scheduleFilter.value = ''
  }

  const nearestPassedRun = computed<number | null>(() => {
    let nearest: number | null = null

    allTasks.value.forEach((task) => {
      const time = parseDate(task.nextRunAt)
      if (time !== null && !task.paused && (nearest === null || time < nearest)) {
        nearest = time
      }
    })

    return nearest
  })

  watch(now, (value) => {
    const nextRun = nearestPassedRun.value
    if (nextRun === null || lastLoadedAt.value === null || document.hidden) {
      return
    }

    const dueAt = nextRun + NEXT_RUN_REFRESH_DELAY
    const sinceLastLoad = Date.now() - lastLoadedAt.value

    if (value >= dueAt && sinceLastLoad > MIN_REFRESH_GAP) {
      void load(true)
    }
  })

  return {
    config,
    overview,
    isLoading,
    isRefreshing,
    loadError,
    lastLoadedAt,
    tab,
    search,
    stateFilter,
    scheduleFilter,
    view,
    sortKey,
    sortDirection,
    histories,
    historyLoading,
    activity,
    activityHours,
    activityLoading,
    activityError,
    schedules,
    scheduleNames,
    allTasks,
    scopedTasks,
    stateCounts,
    problemCount,
    hasFilters,
    filteredSchedules,
    isScheduleCollapsed,
    returnTab,
    collapseTask,
    collapseAll,
    returnBack,
    toggleScheduleCollapsed,
    filteredTasks,
    findSchedule,
    findTask,
    loadConfig,
    load,
    loadActivity,
    loadHistory,
    toggleExpanded,
    openTask,
    isExpanded,
    isRunning,
    isPausing,
    run,
    togglePause,
    clearTaskHistory,
    interruptRun,
    deleteRun,
    setSort,
    resetFilters,
  }
})
