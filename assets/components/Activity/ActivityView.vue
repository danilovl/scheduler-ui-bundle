<template>
  <section ref="card" class="card activity-card">
    <header class="card-header">
      <div class="card-heading">
        <h2 class="card-title">{{ t('activityTitle') }}</h2>
        <span class="schedule-meta">{{ t('runsInPeriod', { count: visibleRuns.length }) }}</span>
      </div>
      <div class="card-controls">
        <ViewSwitch />
        <div class="segmented" role="group" :aria-label="t('status')">
          <button
            v-for="option in filters"
            :key="option.value"
            type="button"
            :class="{ active: statusFilter === option.value }"
            :aria-pressed="statusFilter === option.value"
            @click="statusFilter = option.value"
          >
            {{ option.label }}
            <span class="filter-count">{{ option.count }}</span>
          </button>
        </div>
      </div>
    </header>

    <div v-if="store.activityLoading && !store.activity" class="history-loading">
      <div v-for="row in 5" :key="row" class="skeleton skeleton-line"></div>
    </div>

    <EmptyState
      v-else-if="store.activityError && !store.activity"
      icon="alert"
      :title="t('loadError')"
      :text="store.activityError"
    />

    <EmptyState v-else-if="visibleRuns.length === 0" icon="inbox" :title="t('historyEmpty')" :text="t('historyHint')" />

    <template v-else>
      <div v-if="filterTitle" class="filter-bar">
        <button type="button" class="filter-chip active" :title="t('showAllTasks')" @click="clearTaskFilter">
          {{ t('onlyTask', { task: filterTitle }) }}
          <Icon name="close" :size="12" />
        </button>
        <button type="button" class="btn btn-ghost btn-sm" @click="clearTaskFilter">
          {{ t('showAllTasks') }}
        </button>
      </div>

      <div v-if="byTask" class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col" class="expand-cell">
                <span class="sr-only">{{ t('details') }}</span>
              </th>
              <th scope="col">{{ t('task') }}</th>
              <th scope="col">{{ t('lastRun') }}</th>
              <th scope="col" class="hide-mobile">{{ t('recentRuns') }}</th>
              <th scope="col" class="align-end">{{ t('runsTotal') }}</th>
              <th scope="col" class="align-end">{{ t('successRate') }}</th>
              <th scope="col" class="align-end hide-mobile">{{ t('averageDuration') }}</th>
              <th scope="col" class="hide-mobile">{{ t('lastFailure') }}</th>
            </tr>
          </thead>
          <tbody v-for="summary in summaries" :key="summary.key">
            <tr :class="['summary-row', { expanded: isOpen(summary.key) }]" @click="toggleOpen(summary.key)">
              <td class="expand-cell">
                <button
                  type="button"
                  class="btn btn-ghost btn-icon btn-sm btn-expand"
                  :aria-expanded="isOpen(summary.key)"
                  :title="t('details')"
                  @click.stop="toggleOpen(summary.key)"
                >
                  <Icon name="chevron" :size="16" />
                </button>
              </td>
              <td>
                <button
                  type="button"
                  class="link-button"
                  @click.stop="store.openTask(summary.last.scheduleName, summary.last.taskId)"
                >
                  {{ summary.title }}
                </button>
                <div class="cell-secondary mono">{{ summary.last.scheduleName }}</div>
              </td>
              <td class="nowrap">
                <StatusBadge :state="summary.last.status" kind="run" />
                <RelativeTime :value="summary.last.startedAt" class="cell-secondary inline-secondary" />
              </td>
              <td class="hide-mobile">
                <div class="run-strip activity-strip" :title="summaryTitle(summary)">
                  <span
                    v-for="(status, index) in summary.recent"
                    :key="index"
                    :class="['run-strip-cell', `run-strip-${status}`]"
                  ></span>
                </div>
              </td>
              <td class="nowrap align-end">
                <button type="button" class="link-button count-link" @click.stop="toggleOpen(summary.key)">
                  {{ summary.total }}
                </button>
              </td>
              <td :class="['nowrap', 'align-end', { 'text-danger': summary.failed > 0 }]">
                {{ formatPercent(summary.successRate) }}
              </td>
              <td class="nowrap align-end hide-mobile">{{ formatMilliseconds(summary.averageMs) }}</td>
              <td class="history-error hide-mobile">
                <template v-if="summary.lastFailure">
                  <code class="mono error-text" :title="summary.lastFailure.error ?? ''">
                    {{ summary.lastFailure.error || t('statusFailed') }}
                  </code>
                  <RelativeTime :value="summary.lastFailure.startedAt" class="cell-secondary" />
                </template>
                <span v-else class="text-muted">—</span>
              </td>
            </tr>
            <tr v-if="isOpen(summary.key)" class="summary-details">
              <td colspan="8">
                <table class="data-table nested-table">
                  <thead>
                    <tr>
                      <th scope="col">{{ t('started') }}</th>
                      <th scope="col">{{ t('status') }}</th>
                      <th scope="col" class="hide-mobile">{{ t('source') }}</th>
                      <th scope="col" class="align-end">{{ t('duration') }}</th>
                      <th scope="col" class="hide-mobile">{{ t('error') }}</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="record in summary.records.slice(0, DETAILS_SIZE)" :key="record.id">
                      <td class="nowrap">
                        {{ formatDateTime(record.startedAt, currentLocale) }}
                        <RelativeTime :value="record.startedAt" class="cell-secondary inline-secondary" />
                      </td>
                      <td><StatusBadge :state="record.status" kind="run" /></td>
                      <td class="hide-mobile">
                        {{ record.source === 'manual' ? t('sourceManual') : t('sourceScheduler') }}
                      </td>
                      <td class="nowrap align-end">{{ formatMilliseconds(record.durationMs) }}</td>
                      <td class="history-error hide-mobile">
                        <code v-if="record.error" class="mono error-text" :title="record.error">
                          {{ record.error }}
                        </code>
                        <span v-else class="text-muted">—</span>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <div class="nested-more">
                  <button type="button" class="btn btn-secondary" @click="toggleOpen(summary.key)">
                    <Icon name="arrowUp" :size="14" />
                    {{ t('collapse') }}
                  </button>
                  <button
                    v-if="summary.total > DETAILS_SIZE"
                    type="button"
                    class="btn btn-ghost"
                    @click="showTaskRuns(summary.key)"
                  >
                    {{ t('showAllRuns', { count: summary.total }) }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <template v-else>
        <div v-if="dayGroups.length > 1" class="groups-bar">
          <button type="button" class="btn btn-ghost btn-sm" @click="groups.openAll(dayKeys)">
            <Icon name="arrowDown" :size="14" />
            {{ t('expandAll') }}
          </button>
          <button type="button" class="btn btn-ghost btn-sm" @click="groups.closeAll()">
            <Icon name="arrowUp" :size="14" />
            {{ t('collapseAll') }}
          </button>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">{{ t('started') }}</th>
                <th scope="col">{{ t('status') }}</th>
                <th scope="col">{{ t('task') }}</th>
                <th scope="col" class="hide-mobile">{{ t('source') }}</th>
                <th scope="col" class="align-end">{{ t('duration') }}</th>
                <th scope="col" class="hide-mobile">{{ t('error') }}</th>
              </tr>
            </thead>
            <tbody v-for="group in dayGroups" :key="group.key">
              <tr :class="['day-row', { collapsed: !groups.isOpen(group.key) }]">
                <th scope="colgroup" colspan="6">
                  <button
                    type="button"
                    class="day-toggle"
                    :aria-expanded="groups.isOpen(group.key)"
                    @click="groups.toggle(group.key)"
                  >
                    <Icon name="chevron" :size="14" class="day-chevron" />
                    {{ group.label }}
                    <span class="filter-count">{{ group.items.length }}</span>
                  </button>
                </th>
              </tr>
              <tr
                v-for="record in group.items.slice(0, groupLimit(group.key))"
                v-show="groups.isOpen(group.key)"
                :key="record.id"
              >
                <td class="nowrap">
                  <span class="time-cell">{{ formatShortTime(record.startedAt, currentLocale) }}</span>
                  <RelativeTime :value="record.startedAt" class="cell-secondary inline-secondary" />
                </td>
                <td><StatusBadge :state="record.status" kind="run" /></td>
                <td>
                  <button type="button" class="link-button" @click="store.openTask(record.scheduleName, record.taskId)">
                    {{ taskTitle(record) }}
                  </button>
                  <div class="cell-secondary mono">{{ record.scheduleName }}</div>
                </td>
                <td class="hide-mobile">{{ record.source === 'manual' ? t('sourceManual') : t('sourceScheduler') }}</td>
                <td class="nowrap align-end">{{ formatMilliseconds(record.durationMs) }}</td>
                <td class="history-error hide-mobile">
                  <code v-if="record.error" class="mono error-text" :title="record.error">{{ record.error }}</code>
                  <span v-else class="text-muted">—</span>
                </td>
              </tr>
              <tr v-if="groups.isOpen(group.key) && group.items.length > groupLimit(group.key)" class="more-row">
                <td :colspan="6">
                  <button type="button" class="btn btn-secondary btn-sm" @click="showMoreInGroup(group.key)">
                    {{ t('showMore', { count: group.items.length - groupLimit(group.key) }) }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </template>
  </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import ViewSwitch from '@/components/Activity/ViewSwitch.vue'
import EmptyState from '@/components/UI/EmptyState.vue'
import Icon from '@/components/UI/Icon.vue'
import RelativeTime from '@/components/UI/RelativeTime.vue'
import StatusBadge from '@/components/UI/StatusBadge.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import { useCollapsibleGroups } from '@/composables/useCollapsibleGroups'
import { taskDisplayName } from '@/utils/message'
import { formatShortTime, groupByDay } from '@/utils/dayGroups'
import { formatDateTime, formatMilliseconds, formatPercent, shortClassName } from '@/utils/format'
import type { RunRecord, RunStatus } from '@/types'

type ActivityFilter = 'all' | RunStatus

interface TaskSummary {
  key: string
  title: string
  last: RunRecord
  total: number
  success: number
  failed: number
  skipped: number
  successRate: number | null
  averageMs: number | null
  recent: RunStatus[]
  lastFailure: RunRecord | null
  records: RunRecord[]
}

const PAGE_SIZE = 50
const STRIP_SIZE = 20
const DETAILS_SIZE = 15

const store = useSchedulerStore()
const { t, currentLocale } = useI18n()
const statusFilter = ref<ActivityFilter>('all')
const taskFilter = ref<string | null>(null)
const groupLimits = ref<Record<string, number>>({})

function groupLimit(key: string): number {
  return groupLimits.value[key] ?? PAGE_SIZE
}

function showMoreInGroup(key: string): void {
  const next = groupLimit(key) + PAGE_SIZE
  groupLimits.value = { ...groupLimits.value, [key]: next }
}
const openKeys = ref<string[]>([])

function isOpen(key: string): boolean {
  return openKeys.value.includes(key)
}

function onKeydown(event: KeyboardEvent): void {
  const hasOpen = openKeys.value.length > 0

  if (event.key === 'Escape' && hasOpen) {
    openKeys.value = []
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', onKeydown)
})

function toggleOpen(key: string): void {
  if (isOpen(key)) {
    openKeys.value = openKeys.value.filter((item) => {
      return item !== key
    })

    return
  }

  openKeys.value = [...openKeys.value, key]
}

const byTask = computed(() => {
  return store.view === 'grouped'
})

const runs = computed<RunRecord[]>(() => {
  return store.activity?.runs ?? []
})

function recordKey(record: RunRecord): string {
  return `${record.scheduleName}/${record.taskId}`
}

const taskRuns = computed<RunRecord[]>(() => {
  if (taskFilter.value === null) {
    return runs.value
  }

  return runs.value.filter((record) => {
    return recordKey(record) === taskFilter.value
  })
})

function countStatus(status: RunStatus): number {
  return taskRuns.value.filter((record) => {
    return record.status === status
  }).length
}

const filters = computed(() => {
  return [
    { value: 'all' as ActivityFilter, label: t('filterAll'), count: taskRuns.value.length },
    { value: 'failed' as ActivityFilter, label: t('statusFailed'), count: countStatus('failed') },
    { value: 'success' as ActivityFilter, label: t('statusSuccess'), count: countStatus('success') },
    { value: 'skipped' as ActivityFilter, label: t('statusSkipped'), count: countStatus('skipped') },
  ]
})

const visibleRuns = computed<RunRecord[]>(() => {
  if (statusFilter.value === 'all') {
    return taskRuns.value
  }

  return taskRuns.value.filter((record) => {
    return record.status === statusFilter.value
  })
})

const groups = useCollapsibleGroups('activity')

const dayKeys = computed<string[]>(() => {
  return dayGroups.value.map((group) => {
    return group.key
  })
})

const dayGroups = computed(() => {
  const records = visibleRuns.value

  return groupByDay(
    records,
    (record) => {
      return record.startedAt
    },
    currentLocale.value,
  )
})

watch(
  [
    taskFilter,
    statusFilter,
    () => {
      return store.view
    },
  ],
  () => {
    groupLimits.value = {}
  },
)

const summaries = computed<TaskSummary[]>(() => {
  const groups = new Map<string, RunRecord[]>()

  visibleRuns.value.forEach((record) => {
    const key = recordKey(record)
    const group = groups.get(key) ?? []
    group.push(record)
    groups.set(key, group)
  })

  const result = Array.from(groups.entries()).map(([key, records]): TaskSummary => {
    const success = records.filter((record) => {
      return record.status === 'success'
    }).length
    const failed = records.filter((record) => {
      return record.status === 'failed'
    }).length
    const skipped = records.filter((record) => {
      return record.status === 'skipped'
    }).length
    const finished = success + failed
    const durations = records
      .map((record) => {
        return record.durationMs
      })
      .filter((value): value is number => {
        return value !== null
      })
    const totalDuration = durations.reduce((sum, value) => {
      return sum + value
    }, 0)
    const recent = records
      .slice(0, STRIP_SIZE)
      .map((record) => {
        return record.status
      })
      .reverse()

    return {
      key,
      title: taskTitle(records[0]),
      last: records[0],
      total: records.length,
      success,
      failed,
      skipped,
      successRate: finished > 0 ? (success / finished) * 100 : null,
      averageMs: durations.length > 0 ? totalDuration / durations.length : null,
      recent,
      records,
      lastFailure:
        records.find((record) => {
          return record.status === 'failed'
        }) ?? null,
    }
  })

  return result.sort((first, second) => {
    const firstFailed = first.last.status === 'failed' ? 1 : 0
    const secondFailed = second.last.status === 'failed' ? 1 : 0

    if (firstFailed !== secondFailed) {
      return secondFailed - firstFailed
    }

    return second.last.startedAt.localeCompare(first.last.startedAt)
  })
})

const filterTitle = computed<string | null>(() => {
  const record = runs.value.find((item) => {
    return recordKey(item) === taskFilter.value
  })

  return record ? taskTitle(record) : null
})

const returnToTasks = ref(false)

const card = ref<HTMLElement | null>(null)

function scrollToCard(): void {
  void nextTick(() => {
    if (!card.value) {
      return
    }

    const top = card.value.getBoundingClientRect().top
    const margin = parseFloat(getComputedStyle(card.value).scrollMarginTop) || 0

    if (top < margin) {
      const target = Math.max(0, window.scrollY + top - margin)
      window.scrollTo({ top: target, behavior: 'smooth' })
    }
  })
}

function showTaskRuns(key: string): void {
  returnToTasks.value = store.view === 'grouped'
  taskFilter.value = key
  store.view = 'table'
  scrollToCard()
}

function clearTaskFilter(): void {
  taskFilter.value = null

  if (returnToTasks.value) {
    store.view = 'grouped'
  }

  returnToTasks.value = false
  scrollToCard()
}

function summaryTitle(summary: TaskSummary): string {
  return t('runsSummary', { success: summary.success, failed: summary.failed, skipped: summary.skipped })
}

function taskTitle(record: RunRecord): string {
  const task = store.findTask(record.scheduleName, record.taskId)

  return (task ? taskDisplayName(task) : '') || shortClassName(record.messageClass) || record.taskId
}
</script>
