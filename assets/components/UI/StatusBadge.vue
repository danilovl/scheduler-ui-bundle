<template>
  <span :class="['badge', `badge-${variant}`]">
    <Icon v-if="state === 'paused'" name="pause" :size="10" class="badge-icon" />
    <span v-else class="badge-dot" :class="{ pulse: state === 'running' }"></span>
    {{ label }}
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useI18n } from '@/i18n/useI18n'
import { RUN_LABELS, STATUS_VARIANTS, TASK_LABELS } from '@/utils/labels'
import type { RunStatus, TaskState } from '@/types'

const props = defineProps<{ state: TaskState | RunStatus; kind?: 'task' | 'run' }>()
const { t } = useI18n()

const variant = computed(() => {
  return STATUS_VARIANTS[props.state] ?? 'muted'
})

const label = computed(() => {
  if (props.kind === 'run') {
    return t(RUN_LABELS[props.state as RunStatus] ?? 'statusRunning')
  }

  return t(TASK_LABELS[props.state as TaskState] ?? 'stateNever')
})
</script>
