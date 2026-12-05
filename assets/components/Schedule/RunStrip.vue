<template>
  <div class="run-strip" :title="title">
    <span
      v-for="(status, index) in cells"
      :key="index"
      :class="['run-strip-cell', status ? `run-strip-${status}` : 'run-strip-empty']"
    ></span>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n/useI18n'
import type { RunStatus, TaskStats } from '@/types'

const props = withDefaults(defineProps<{ stats: TaskStats; size?: number }>(), { size: 12 })
const { t } = useI18n()

const cells = computed<(RunStatus | null)[]>(() => {
  const recent = props.stats.recentStatuses.slice(-props.size)
  const padding = Array.from({ length: props.size - recent.length }, () => {
    return null
  })

  return [...padding, ...recent]
})

const title = computed(() => {
  if (props.stats.total === 0) {
    return t('noRunsYet')
  }

  return t('runsSummary', {
    success: props.stats.success,
    failed: props.stats.failed,
    skipped: props.stats.skipped,
  })
})
</script>
