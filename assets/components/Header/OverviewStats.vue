<template>
  <section class="overview" :aria-label="t('statistics')">
    <div v-for="metric in metrics" :key="metric.key" :class="['metric', `metric-${metric.tone}`]">
      <span class="metric-icon"><Icon :name="metric.icon" :size="16" /></span>
      <span class="metric-text">
        <span class="metric-value">{{ metric.value }}</span>
        <span class="metric-label">{{ metric.label }}</span>
      </span>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import { formatPercent } from '@/utils/format'

const store = useSchedulerStore()
const { t } = useI18n()

const successRate = computed<number | null>(() => {
  let success = 0
  let completed = 0

  store.scopedTasks.forEach((task) => {
    success += task.stats.success
    completed += task.stats.success + task.stats.failed
  })

  return completed > 0 ? (success / completed) * 100 : null
})

const workers = computed(() => {
  const schedules = store.schedules.filter((schedule) => {
    return store.scheduleFilter === '' || schedule.name === store.scheduleFilter
  })
  const online = schedules.filter((schedule) => {
    return schedule.worker.state === 'running'
  }).length

  return { online, total: schedules.length }
})

const metrics = computed(() => {
  const counts = store.stateCounts
  const running = counts.running + counts.queued

  return [
    { key: 'tasks', icon: 'layers', value: String(store.scopedTasks.length), label: t('tasks'), tone: 'accent' },
    {
      key: 'problems',
      icon: 'alert',
      value: String(store.problemCount),
      label: t('problems'),
      tone: store.problemCount > 0 ? 'danger' : 'muted',
    },
    { key: 'running', icon: 'zap', value: String(running), label: t('stateRunning'), tone: 'muted' },
    { key: 'paused', icon: 'pause', value: String(counts.paused), label: t('statePaused'), tone: 'muted' },
    {
      key: 'success',
      icon: 'check',
      value: formatPercent(successRate.value === null ? null : Math.round(successRate.value * 10) / 10),
      label: t('successRate'),
      tone: 'success',
    },
    {
      key: 'workers',
      icon: 'server',
      value: `${workers.value.online}/${workers.value.total}`,
      label: t('workersOnline'),
      tone: workers.value.online < workers.value.total ? 'warning' : 'success',
    },
  ]
})
</script>
