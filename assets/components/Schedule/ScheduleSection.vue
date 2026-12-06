<template>
  <section class="card schedule-card" :aria-labelledby="`schedule-${schedule.name}`">
    <header :class="['schedule-header', { collapsed: isCollapsed }]" @click="toggle">
      <div class="schedule-heading">
        <button
          type="button"
          class="btn btn-ghost btn-icon btn-sm btn-expand"
          :aria-expanded="!isCollapsed"
          :aria-controls="`schedule-body-${schedule.name}`"
          :title="isCollapsed ? t('expand') : t('collapse')"
          @click.stop="toggle"
        >
          <Icon name="chevron" :size="16" />
        </button>
        <h2 :id="`schedule-${schedule.name}`" class="schedule-name">{{ schedule.name }}</h2>
        <code class="tag tag-mono">{{ schedule.transport }}</code>
        <span class="schedule-meta">{{ t('tasksCount', { count: total }) }}</span>
        <span v-if="schedule.stateful" class="tag" :title="t('statefulHint')">{{ t('stateful') }}</span>
        <span v-if="schedule.lock" class="tag" :title="`${t('lockHint')} (${schedule.lock})`">{{ t('lock') }}</span>
        <span v-if="schedule.processOnlyLastMissedRun" class="tag" :title="t('onlyLastMissedHint')">
          {{ t('onlyLastMissed') }}
        </span>
      </div>
      <div class="schedule-summary">
        <span v-for="item in summary" :key="item.state" :class="['badge', `badge-${item.variant}`]">
          <span class="badge-dot"></span>
          {{ t(item.label) }} {{ item.count }}
        </span>
        <span v-if="nextRunAt" class="schedule-meta schedule-next">
          {{ t('nextRun') }}:
          <RelativeTime :value="nextRunAt" />
        </span>
        <WorkerBadge :worker="schedule.worker" />
      </div>
    </header>

    <div v-show="!isCollapsed" :id="`schedule-body-${schedule.name}`">
      <div v-if="schedule.error" class="notice notice-danger">
        <Icon name="alert" :size="14" />
        <div class="notice-content">
          <strong>{{ t('scheduleError') }}</strong>
          <span class="mono">{{ schedule.error }}</span>
        </div>
      </div>

      <div v-if="showWorkerHint" :class="['notice', hasOverdue ? 'notice-warning' : 'notice-muted']">
        <Icon :name="hasOverdue ? 'alert' : 'info'" :size="14" />
        <div class="notice-content">
          <span>{{ hasOverdue ? t('overdueWarning', { transport: schedule.transport }) : t('workerHint') }}</span>
          <span class="command-line">
            <code>{{ schedule.worker.command }}</code>
            <CopyButton :text="schedule.worker.command" />
          </span>
        </div>
      </div>

      <TaskList v-if="schedule.tasks.length" :tasks="schedule.tasks" :show-schedule="false" />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import CopyButton from '@/components/UI/CopyButton.vue'
import WorkerBadge from '@/components/Schedule/WorkerBadge.vue'
import TaskList from '@/components/Schedule/TaskList.vue'
import RelativeTime from '@/components/UI/RelativeTime.vue'
import { parseDate } from '@/utils/format'
import { STATUS_VARIANTS, TASK_LABELS } from '@/utils/labels'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import type { Schedule, TaskState } from '@/types'

const props = defineProps<{ schedule: Schedule }>()
const store = useSchedulerStore()
const { t } = useI18n()

const total = computed(() => {
  return store.findSchedule(props.schedule.name)?.tasks.length ?? props.schedule.tasks.length
})

const hasOverdue = computed(() => {
  return props.schedule.tasks.some((task) => {
    return task.overdue
  })
})

const SUMMARY_STATES: TaskState[] = ['error', 'failed', 'stalled', 'overdue', 'running', 'paused']

const isCollapsed = computed(() => {
  return !store.hasFilters && store.isScheduleCollapsed(props.schedule.name)
})

function toggle(): void {
  store.toggleScheduleCollapsed(props.schedule.name)
}

const summary = computed(() => {
  return SUMMARY_STATES.map((state) => {
    const count = props.schedule.tasks.filter((task) => {
      return task.state === state
    }).length

    return { state, count, label: TASK_LABELS[state], variant: STATUS_VARIANTS[state] }
  }).filter((item) => {
    return item.count > 0
  })
})

const nextRunAt = computed<string | null>(() => {
  let result: string | null = null
  let earliest = Number.POSITIVE_INFINITY

  props.schedule.tasks.forEach((task) => {
    const time = parseDate(task.nextRunAt)

    if (time !== null && time < earliest) {
      earliest = time
      result = task.nextRunAt
    }
  })

  return result
})

const showWorkerHint = computed(() => {
  return hasOverdue.value || (props.schedule.worker.state !== 'running' && props.schedule.tasks.length > 0)
})
</script>
