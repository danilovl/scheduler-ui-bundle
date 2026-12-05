<template>
  <span :class="['worker-badge', `worker-${worker.state}`]" :title="title">
    <span class="worker-dot" :class="{ pulse: worker.state === 'running' }"></span>
    {{ label }}
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n/useI18n'
import { useNow } from '@/composables/useNow'
import { formatCompactDuration, parseDate } from '@/utils/format'
import type { TranslationKey } from '@/i18n/translations'
import type { Worker, WorkerState } from '@/types'

const props = defineProps<{ worker: Worker }>()
const { t } = useI18n()
const { now } = useNow()

const LABELS: Record<WorkerState, TranslationKey> = {
  running: 'workerRunning',
  stopped: 'workerStopped',
  stale: 'workerStale',
  unknown: 'workerUnknown',
}

const label = computed(() => {
  return t(LABELS[props.worker.state])
})

const title = computed(() => {
  const lastSeen = parseDate(props.worker.lastSeenAt)
  if (lastSeen === null) {
    return props.worker.transport
  }

  const ago = t('agoTime', { time: formatCompactDuration((now.value - lastSeen) / 1000) })
  const pid = props.worker.pid ? ` · PID ${props.worker.pid}` : ''

  return `${props.worker.transport} · ${t('lastSeen', { time: ago })}${pid}`
})
</script>
