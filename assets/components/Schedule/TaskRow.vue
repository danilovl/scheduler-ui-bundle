<template>
  <div
    :id="`task-${task.scheduleName}/${task.id}`"
    :class="['task', `task-${task.state}`, { expanded: isExpanded, 'task-paused': task.paused }]"
    role="rowgroup"
  >
    <div class="task-row" role="row" @click="onRowClick">
      <div class="task-cell task-status" role="cell">
        <StatusBadge :state="task.state" />
      </div>

      <div class="task-cell task-main" role="cell">
        <div class="task-title" :title="primaryMessage?.class ?? task.provider">{{ task.title }}</div>
        <div v-if="fieldsPreview" class="task-subtitle mono" :title="fieldsPreview">{{ fieldsPreview }}</div>
        <div v-else class="task-subtitle mono">#{{ task.id }}</div>
      </div>

      <div v-if="showSchedule" class="task-cell task-schedule" role="cell">
        <span class="cell-label">{{ t('schedule') }}</span>
        <span class="mono">{{ task.scheduleName }}</span>
      </div>

      <div class="task-cell task-trigger" role="cell">
        <span class="cell-label">{{ t('trigger') }}</span>
        <div class="trigger-human">{{ humanTrigger }}</div>
        <div v-if="rawTrigger || task.trigger.jitterSeconds" class="cell-secondary mono">
          {{ rawTrigger }}
          <span v-if="task.trigger.jitterSeconds" :title="t('jitter', { seconds: task.trigger.jitterSeconds })">
            ±{{ task.trigger.jitterSeconds }}s
          </span>
        </div>
      </div>

      <div class="task-cell task-next" role="cell">
        <span class="cell-label">{{ t('nextRun') }}</span>
        <template v-if="task.paused">
          <span class="text-muted">{{ t('statePaused') }}</span>
          <div v-if="task.pausedAt" class="cell-secondary">
            {{ t('pausedSince', { time: formatDateTime(task.pausedAt, currentLocale) }) }}
          </div>
        </template>
        <template v-else-if="task.nextRunAt">
          <RelativeTime :value="task.nextRunAt" class="countdown" />
          <div class="cell-secondary">{{ formatDateTime(task.nextRunAt, currentLocale) }}</div>
        </template>
        <span v-else class="text-muted">{{ t('noNextRun') }}</span>
        <div
          v-if="task.overdue && task.expectedRunAt && task.expectedRunAt !== task.nextRunAt"
          class="cell-secondary tone-warning"
        >
          <RelativeTime :value="task.expectedRunAt" overdue-tone />
        </div>
      </div>

      <div class="task-cell task-last" role="cell">
        <span class="cell-label">{{ t('lastRun') }}</span>
        <template v-if="task.lastRun">
          <div class="last-run-line">
            <StatusBadge :state="task.lastRun.status" kind="run" />
            <span v-if="task.lastRun.source === 'manual'" class="tag">{{ t('sourceManual') }}</span>
          </div>
          <div class="cell-secondary">
            <RelativeTime :value="task.lastRun.startedAt" />
            <span v-if="task.lastRun.durationMs !== null"> · {{ formatMilliseconds(task.lastRun.durationMs) }}</span>
          </div>
        </template>
        <span v-else class="text-muted">{{ t('never') }}</span>
      </div>

      <div class="task-cell task-recent" role="cell">
        <span class="cell-label">{{ t('recentRuns') }}</span>
        <RunStrip :stats="task.stats" />
        <div class="cell-secondary">
          <template v-if="task.stats.successRate !== null">{{ formatPercent(task.stats.successRate) }}</template>
          <template v-else>—</template>
          <span v-if="task.stats.averageDurationMs !== null">
            · ⌀ {{ formatMilliseconds(task.stats.averageDurationMs) }}
          </span>
        </div>
      </div>

      <div class="task-cell task-actions" role="cell">
        <button
          v-if="store.config.allowManualRun"
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="isRunning"
          :title="t('runNow')"
          @click.stop="confirmRun"
        >
          <Icon :name="isRunning ? 'refresh' : 'play'" :size="12" :class="{ spin: isRunning }" />
          <span class="hide-narrow">{{ isRunning ? t('runningNow') : t('runNow') }}</span>
        </button>
        <button
          v-if="store.config.allowPause"
          type="button"
          :class="['btn', 'btn-sm', task.paused ? 'btn-secondary' : ['btn-ghost', 'btn-icon'], { active: task.paused }]"
          :disabled="isPausing"
          :title="task.paused ? t('resume') : t('pause')"
          :aria-pressed="task.paused"
          @click.stop="confirmPause"
        >
          <Icon :name="task.paused ? 'play' : 'pause'" :size="14" />
          <span v-if="task.paused" class="hide-narrow">{{ t('resume') }}</span>
          <span v-else class="sr-only">{{ t('pause') }}</span>
        </button>
        <button
          type="button"
          class="btn btn-ghost btn-icon btn-sm btn-expand"
          :aria-expanded="isExpanded"
          :aria-controls="detailsId"
          :title="t('details')"
          @click.stop="store.toggleExpanded(task)"
        >
          <Icon name="chevron" :size="16" />
          <span class="sr-only">{{ t('details') }}</span>
        </button>
      </div>
    </div>

    <div v-if="task.error" class="task-error">
      <Icon name="alert" :size="14" />
      <span class="mono">{{ task.error }}</span>
    </div>

    <div v-if="stalledRun" class="task-stalled-hint">
      <Icon name="alert" :size="14" />
      <span>{{ t('stalledHint') }}</span>
      <button type="button" class="btn btn-secondary btn-xs" @click.stop="confirmInterrupt">
        {{ t('markInterrupted') }}
      </button>
    </div>

    <TaskDetails v-if="isExpanded" :id="detailsId" :task="task" />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import StatusBadge from '@/components/UI/StatusBadge.vue'
import RelativeTime from '@/components/UI/RelativeTime.vue'
import RunStrip from '@/components/Schedule/RunStrip.vue'
import TaskDetails from '@/components/Schedule/TaskDetails.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useModalStore } from '@/stores/useModalStore'
import { useI18n } from '@/i18n/useI18n'
import { humanizeTrigger } from '@/utils/trigger'
import { messageSummary } from '@/utils/message'
import { formatDateTime, formatMilliseconds, formatPercent } from '@/utils/format'
import type { Task } from '@/types'

const props = defineProps<{ task: Task; showSchedule: boolean }>()
const store = useSchedulerStore()
const modal = useModalStore()
const { t, currentLocale } = useI18n()

const detailsId = computed(() => {
  return `task-details-${props.task.scheduleName}-${props.task.id}`
})

const isExpanded = computed(() => {
  return store.isExpanded(props.task)
})

const isRunning = computed(() => {
  return store.isRunning(props.task)
})

const isPausing = computed(() => {
  return store.isPausing(props.task)
})

const stalledRun = computed(() => {
  return props.task.stalled ? props.task.lastRun : null
})

const primaryMessage = computed(() => {
  return props.task.messages[0] ?? null
})

const fieldsPreview = computed(() => {
  return messageSummary(primaryMessage.value)
})

const humanTrigger = computed(() => {
  return humanizeTrigger(props.task.trigger, currentLocale.value, t)
})

const rawTrigger = computed(() => {
  const trigger = props.task.trigger
  const raw = trigger.expression ?? trigger.description

  return raw === humanTrigger.value ? '' : raw
})

function onRowClick(event: MouseEvent): void {
  const selection = window.getSelection()?.toString()
  if (selection || (event.target as HTMLElement).closest('a, button')) {
    return
  }

  store.toggleExpanded(props.task)
}

async function confirmRun(): Promise<void> {
  const details = props.task.messages.map((message) => {
    return message.class
  })

  const confirmed = await modal.confirm({
    title: t('confirmRunTitle'),
    message: store.config.runMode === 'sync' ? t('confirmRunSync') : t('confirmRunAsync'),
    details: [`${props.task.scheduleName} · ${props.task.title}`, ...details],
    confirmText: t('runNow'),
    cancelText: t('cancel'),
    type: 'primary',
  })

  if (confirmed) {
    await store.run(props.task)
  }
}

async function confirmInterrupt(): Promise<void> {
  const record = stalledRun.value
  if (!record) {
    return
  }

  const confirmed = await modal.confirm({
    title: t('confirmInterruptTitle'),
    message: t('confirmInterruptMessage', {
      task: props.task.title,
      time: formatDateTime(record.startedAt, currentLocale.value),
    }),
    confirmText: t('markInterrupted'),
    cancelText: t('cancel'),
    type: 'danger',
  })

  if (confirmed) {
    await store.interruptRun(props.task, record)
  }
}

async function confirmPause(): Promise<void> {
  if (props.task.paused) {
    await store.togglePause(props.task)

    return
  }

  const confirmed = await modal.confirm({
    title: t('confirmPauseTitle'),
    message: t('confirmPauseMessage', { task: props.task.title }),
    details: [`${props.task.scheduleName} · ${props.task.title}`],
    confirmText: t('pause'),
    cancelText: t('cancel'),
    type: 'primary',
    icon: 'pause',
  })

  if (confirmed) {
    await store.togglePause(props.task)
  }
}
</script>
