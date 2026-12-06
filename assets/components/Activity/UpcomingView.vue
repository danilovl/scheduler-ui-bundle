<template>
  <section ref="card" class="card upcoming-card">
    <header class="card-header">
      <div class="card-heading">
        <h2 class="card-title">{{ t('upcomingTitle') }}</h2>
        <span class="schedule-meta">{{ t('runsInPeriod', { count: filteredRuns.length }) }}</span>
      </div>
      <div class="card-controls">
        <ViewSwitch />
        <div class="segmented" role="group" :aria-label="t('period')">
          <button
            v-for="hours in ACTIVITY_HOURS"
            :key="hours"
            type="button"
            :class="{ active: store.activityHours === hours }"
            :aria-pressed="store.activityHours === hours"
            @click="store.activityHours = hours"
          >
            {{ t('nextHours', { hours }) }}
          </button>
          <label :class="['hours-field', { active: isCustomHours }]" :title="t('customHours')">
            <input
              type="number"
              min="1"
              :max="MAX_ACTIVITY_HOURS"
              step="1"
              inputmode="numeric"
              :value="isCustomHours ? store.activityHours : ''"
              :placeholder="t('customHoursShort')"
              :aria-label="t('customHours')"
              @change="applyCustomHours"
              @keydown.enter="applyCustomHours"
            />
            <span>{{ t('hoursUnit') }}</span>
          </label>
        </div>
      </div>
    </header>

    <div v-if="store.activityLoading && !store.activity" class="history-loading">
      <div v-for="row in 5" :key="row" class="skeleton skeleton-line"></div>
    </div>

    <EmptyState v-else-if="upcoming.length === 0" icon="calendar" :title="t('upcomingEmpty')" />

    <template v-else>
      <div class="timeline" role="img" :aria-label="t('timeline')">
        <div class="timeline-overlay" aria-hidden="true">
          <span></span>
          <div class="timeline-overlay-track">
            <span class="timeline-past" :style="{ width: `${nowPosition}%` }"></span>
            <span class="timeline-now" :style="{ left: `${nowPosition}%` }">
              <span class="timeline-now-label">{{ nowLabel }}</span>
            </span>
          </div>
        </div>
        <div class="timeline-axis">
          <span class="timeline-label-spacer"></span>
          <div class="timeline-track timeline-ticks">
            <span
              v-for="tick in visibleTicks"
              :key="tick.time"
              class="timeline-tick"
              :style="{ left: `${tick.position}%` }"
            >
              {{ tick.label }}
            </span>
          </div>
        </div>
        <div
          v-for="lane in lanes"
          :key="lane.key"
          :class="['timeline-lane', { dimmed: taskFilter !== null && taskFilter !== lane.key }]"
        >
          <button
            type="button"
            class="timeline-label link-button"
            :title="lane.title"
            :aria-pressed="taskFilter === lane.key"
            @click="toggleTaskFilter(lane.key)"
          >
            <span class="timeline-title">{{ lane.title }}</span>
            <span class="timeline-count">{{ lane.countdown }}</span>
          </button>
          <div class="timeline-track">
            <span
              v-for="boundary in boundaries"
              :key="boundary"
              class="timeline-day"
              :style="{ left: `${boundary}%` }"
            ></span>
            <span
              v-if="lane.nextPosition !== null"
              class="timeline-gap"
              :style="{ left: `${nowPosition}%`, width: `${lane.nextPosition - nowPosition}%` }"
            ></span>
            <span
              v-for="point in lane.points"
              :key="point.time"
              :class="['timeline-point', { next: point.isNext, past: point.isPast }]"
              :style="{ left: `${point.position}%` }"
              :title="point.label"
            ></span>
          </div>
        </div>
      </div>

      <p v-if="store.activity?.upcomingTruncated" class="text-muted small upcoming-note">
        {{ t('upcomingTruncated', { count: upcoming.length }) }}
      </p>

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
              <th scope="col">{{ t('task') }}</th>
              <th scope="col" class="hide-mobile">{{ t('trigger') }}</th>
              <th scope="col">{{ t('nextRun') }}</th>
              <th scope="col" class="align-end">{{ t('runsTotal') }}</th>
              <th scope="col" class="hide-mobile">{{ t('followingRuns') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="lane in visibleLanes" :key="lane.key">
              <td>
                <button type="button" class="link-button" @click="store.openTask(lane.scheduleName, lane.taskId)">
                  {{ lane.title }}
                </button>
                <div class="cell-secondary mono">{{ lane.scheduleName }}</div>
              </td>
              <td class="text-muted hide-mobile">{{ triggerLabel(lane.scheduleName, lane.taskId) }}</td>
              <td class="nowrap">
                <div>{{ chipLabel(lane.next) }}</div>
                <RelativeTime :value="lane.next" class="cell-secondary" />
              </td>
              <td class="nowrap align-end">
                <button type="button" class="link-button count-link" @click="showTaskRuns(lane.key)">
                  {{ lane.count }}
                </button>
              </td>
              <td class="hide-mobile">
                <div class="time-chips">
                  <span v-for="time in lane.following" :key="time" class="time-chip">
                    {{ chipLabel(time) }}
                  </span>
                  <span v-if="lane.rest > 0" class="cell-secondary"> +{{ lane.rest }} </span>
                  <span v-if="lane.following.length === 0" class="text-muted">—</span>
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
                <th scope="col">{{ t('nextRun') }}</th>
                <th scope="col">{{ t('task') }}</th>
                <th scope="col" class="hide-mobile">{{ t('schedule') }}</th>
                <th scope="col" class="hide-mobile">{{ t('trigger') }}</th>
              </tr>
            </thead>
            <tbody v-for="group in dayGroups" :key="group.key">
              <tr :class="['day-row', { collapsed: !groups.isOpen(group.key) }]">
                <th scope="colgroup" colspan="4">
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
                v-for="run in group.items.slice(0, groupLimit(group.key))"
                v-show="groups.isOpen(group.key)"
                :key="`${run.scheduleName}/${run.taskId}/${run.runAt}`"
              >
                <td class="nowrap">
                  <span class="time-cell">{{ formatShortTime(run.runAt, currentLocale) }}</span>
                  <RelativeTime :value="run.runAt" class="cell-secondary inline-secondary" />
                </td>
                <td>
                  <button type="button" class="link-button" @click="store.openTask(run.scheduleName, run.taskId)">
                    {{ taskTitle(run.scheduleName, run.taskId) }}
                  </button>
                </td>
                <td class="mono hide-mobile">{{ run.scheduleName }}</td>
                <td class="text-muted hide-mobile">{{ triggerLabel(run.scheduleName, run.taskId) }}</td>
              </tr>
              <tr v-if="groups.isOpen(group.key) && group.items.length > groupLimit(group.key)" class="more-row">
                <td :colspan="4">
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
import { ACTIVITY_HOURS, MAX_ACTIVITY_HOURS, useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import { useCollapsibleGroups } from '@/composables/useCollapsibleGroups'
import { taskDisplayName } from '@/utils/message'
import { dayStarts, formatShortTime, groupByDay } from '@/utils/dayGroups'
import { formatCompactDuration, formatDateTime, parseDate } from '@/utils/format'
import { humanizeTrigger } from '@/utils/trigger'
import type { UpcomingRun } from '@/types'

const PAGE_SIZE = 50
const FOLLOWING_COUNT = 4
const MIN_TICK_GAP = 7
const PAST_SHARE = 0.04
const HOUR_MS = 3600000
const MINUTE_MS = 60000

const store = useSchedulerStore()
const { t, currentLocale } = useI18n()
const taskFilter = ref<string | null>(null)
const groupLimits = ref<Record<string, number>>({})

function groupLimit(key: string): number {
  return groupLimits.value[key] ?? PAGE_SIZE
}

function showMoreInGroup(key: string): void {
  const next = groupLimit(key) + PAGE_SIZE
  groupLimits.value = { ...groupLimits.value, [key]: next }
}
const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | null = null
let reloadedFor: string | null = null

function tick(): void {
  now.value = Date.now()

  const first = upcoming.value[0]
  const firstTime = first ? parseDate(first.runAt) : null

  if (first && firstTime !== null && firstTime < now.value - 1000 && reloadedFor !== first.runAt) {
    reloadedFor = first.runAt
    void store.loadActivity(true)
  }
}

onMounted(() => {
  clock = setInterval(tick, 1000)
})

onUnmounted(() => {
  if (clock !== null) {
    clearInterval(clock)
  }
})

const byTask = computed(() => {
  return store.view === 'grouped'
})

const upcoming = computed<UpcomingRun[]>(() => {
  return store.activity?.upcoming ?? []
})

function runKey(run: UpcomingRun): string {
  return `${run.scheduleName}/${run.taskId}`
}

const filteredRuns = computed<UpcomingRun[]>(() => {
  if (taskFilter.value === null) {
    return upcoming.value
  }

  return upcoming.value.filter((run) => {
    return runKey(run) === taskFilter.value
  })
})

const groups = useCollapsibleGroups('upcoming')

const dayKeys = computed<string[]>(() => {
  return dayGroups.value.map((group) => {
    return group.key
  })
})

const dayGroups = computed(() => {
  const runs = filteredRuns.value

  return groupByDay(
    runs,
    (run) => {
      return run.runAt
    },
    currentLocale.value,
  )
})

watch(
  [
    taskFilter,
    () => {
      return store.activityHours
    },
    () => {
      return store.view
    },
  ],
  () => {
    groupLimits.value = {}
  },
)

const range = computed(() => {
  const span = store.activityHours * HOUR_MS
  const past = span * PAST_SHARE
  const start = now.value - past

  return { start, end: now.value + span, span: span + past }
})

const nowPosition = computed(() => {
  return position(now.value)
})

const nowLabel = computed(() => {
  return new Intl.DateTimeFormat(currentLocale.value, { timeStyle: 'medium', hourCycle: 'h23' }).format(now.value)
})

function position(time: number): number {
  const value = ((time - range.value.start) / range.value.span) * 100

  return Math.min(100, Math.max(0, value))
}

const boundaries = computed<number[]>(() => {
  return dayStarts(range.value.start, range.value.end).map(position)
})

function tickStepMinutes(hours: number): number {
  if (hours <= 1) {
    return 10
  }

  if (hours <= 3) {
    return 30
  }

  if (hours <= 8) {
    return 60
  }

  if (hours <= 16) {
    return 120
  }

  return 180
}

const ticks = computed(() => {
  if (store.activityHours > 36) {
    const formatter = new Intl.DateTimeFormat(currentLocale.value, { weekday: 'short', day: 'numeric' })

    return dayStarts(range.value.start, range.value.end).map((day) => {
      return { time: day, position: position(day), label: formatter.format(day) }
    })
  }

  const stepMinutes = tickStepMinutes(store.activityHours)
  const stepHours = Math.max(1, stepMinutes / 60)
  const cursorStep = Math.min(stepMinutes, 60) * MINUTE_MS
  const formatter = new Intl.DateTimeFormat(currentLocale.value, { timeStyle: 'short', hourCycle: 'h23' })
  const cursor = new Date(range.value.start)
  const flooredMinutes = stepMinutes < 60 ? Math.floor(cursor.getMinutes() / stepMinutes) * stepMinutes : 0
  cursor.setMinutes(flooredMinutes, 0, 0)
  const result: { time: number; position: number; label: string }[] = []

  while (cursor.getTime() < range.value.end) {
    const time = cursor.getTime()
    const isAligned = stepMinutes < 60 || cursor.getHours() % stepHours === 0

    if (time > range.value.start && isAligned) {
      result.push({ time, position: position(time), label: formatter.format(time) })
    }

    cursor.setTime(time + cursorStep)
  }

  return result
})

const isCustomHours = computed(() => {
  return !ACTIVITY_HOURS.includes(store.activityHours)
})

function applyCustomHours(event: Event): void {
  const input = event.target as HTMLInputElement
  const value = Math.round(Number(input.value))

  if (!Number.isFinite(value) || value < 1) {
    input.value = isCustomHours.value ? String(store.activityHours) : ''

    return
  }

  const hours = Math.min(value, MAX_ACTIVITY_HOURS)
  input.value = String(hours)
  store.activityHours = hours
}

const visibleTicks = computed(() => {
  return ticks.value.filter((item) => {
    return Math.abs(item.position - nowPosition.value) >= MIN_TICK_GAP && item.position <= 100 - MIN_TICK_GAP / 2
  })
})

const lanes = computed(() => {
  const groups = new Map<string, UpcomingRun[]>()

  upcoming.value.forEach((run) => {
    const key = runKey(run)
    const group = groups.get(key) ?? []
    group.push(run)
    groups.set(key, group)
  })

  return Array.from(groups.entries()).map(([key, runs]) => {
    const first = runs[0]
    const times = runs.map((run) => {
      return parseDate(run.runAt) ?? range.value.start
    })
    const foundIndex = times.findIndex((time) => {
      return time >= now.value
    })
    const nextIndex = foundIndex === -1 ? runs.length - 1 : foundIndex
    const nextTime = foundIndex === -1 ? null : times[foundIndex]
    const points = runs
      .map((run, index) => {
        return {
          time: run.runAt,
          position: position(times[index]),
          label: formatDateTime(run.runAt, currentLocale.value),
          isNext: index === foundIndex,
          isPast: times[index] < now.value,
          isInRange: times[index] <= range.value.end,
        }
      })
      .filter((point) => {
        return point.isInRange
      })
    const countdown =
      nextTime === null ? '' : t('inTime', { time: formatCompactDuration((nextTime - now.value) / 1000) })

    return {
      key,
      scheduleName: first.scheduleName,
      taskId: first.taskId,
      title: taskTitle(first.scheduleName, first.taskId),
      count: runs.length,
      next: runs[nextIndex].runAt,
      nextPosition: nextTime === null ? null : position(nextTime),
      countdown,
      rest: Math.max(0, runs.length - nextIndex - 1 - FOLLOWING_COUNT),
      following: runs.slice(nextIndex + 1, nextIndex + FOLLOWING_COUNT + 1).map((run) => {
        return run.runAt
      }),
      points,
    }
  })
})

const visibleLanes = computed(() => {
  if (taskFilter.value === null) {
    return lanes.value
  }

  return lanes.value.filter((lane) => {
    return lane.key === taskFilter.value
  })
})

const filterTitle = computed<string | null>(() => {
  const lane = lanes.value.find((item) => {
    return item.key === taskFilter.value
  })

  return lane ? lane.title : null
})

function toggleTaskFilter(key: string): void {
  taskFilter.value = taskFilter.value === key ? null : key
}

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

function chipLabel(value: string): string {
  const time = parseDate(value)
  if (time === null) {
    return ''
  }

  const isSameDay = new Date(time).toDateString() === new Date().toDateString()
  const options: Intl.DateTimeFormatOptions = isSameDay
    ? { timeStyle: 'short', hourCycle: 'h23' }
    : { weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }

  return new Intl.DateTimeFormat(currentLocale.value, options).format(time)
}

function taskTitle(scheduleName: string, taskId: string): string {
  const task = store.findTask(scheduleName, taskId)

  return task ? taskDisplayName(task) : taskId
}

function triggerLabel(scheduleName: string, taskId: string): string {
  const task = store.findTask(scheduleName, taskId)

  return task ? humanizeTrigger(task.trigger, currentLocale.value, t) : ''
}
</script>
