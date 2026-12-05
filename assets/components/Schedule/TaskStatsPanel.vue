<template>
  <div class="stats-panel">
    <div class="panel-header">
      <h3 class="panel-title">{{ t('statistics') }}</h3>
      <span class="panel-meta">{{ t('statisticsScope', { count: stats.total }) }}</span>
    </div>

    <p v-if="stats.total === 0" class="text-muted small">{{ t('noRunsYet') }}</p>

    <template v-else>
      <dl class="stats-grid">
        <div class="stat">
          <dt>{{ t('successRate') }}</dt>
          <dd>{{ formatPercent(stats.successRate) }}</dd>
        </div>
        <div class="stat">
          <dt>{{ t('runsTotal') }}</dt>
          <dd>
            {{ stats.total }}
            <span class="stat-detail">
              {{ t('runsSummary', { success: stats.success, failed: stats.failed, skipped: stats.skipped }) }}
            </span>
          </dd>
        </div>
        <div class="stat">
          <dt>{{ t('averageDuration') }}</dt>
          <dd>{{ formatMilliseconds(stats.averageDurationMs) }}</dd>
        </div>
        <div class="stat">
          <dt>{{ t('maxDuration') }}</dt>
          <dd>{{ formatMilliseconds(stats.maxDurationMs) }}</dd>
        </div>
      </dl>

      <div class="stats-strip">
        <span class="stat-label">{{ t('recentRuns') }}</span>
        <RunStrip :stats="stats" :size="store.config.historySize" />
      </div>

      <div v-if="stats.lastFailure" class="last-failure">
        <div class="last-failure-head">
          <span class="stat-label">{{ t('lastFailure') }}</span>
          <span class="cell-secondary">
            {{ formatDateTime(stats.lastFailure.startedAt, currentLocale) }} ·
            <RelativeTime :value="stats.lastFailure.startedAt" />
          </span>
        </div>
        <div v-if="failureClass" class="failure-class mono">{{ failureClass }}</div>
        <pre class="failure-message mono">{{ failureMessage }}</pre>
        <CopyButton v-if="stats.lastFailure.error" :text="stats.lastFailure.error" class="failure-copy" />
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import CopyButton from '@/components/UI/CopyButton.vue'
import RelativeTime from '@/components/UI/RelativeTime.vue'
import RunStrip from '@/components/Schedule/RunStrip.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import { formatDateTime, formatMilliseconds, formatPercent } from '@/utils/format'
import type { Task } from '@/types'

const props = defineProps<{ task: Task }>()
const store = useSchedulerStore()
const { t, currentLocale } = useI18n()

const stats = computed(() => {
  return props.task.stats
})

const errorParts = computed(() => {
  const error = stats.value.lastFailure?.error ?? ''
  const separator = error.indexOf(': ')
  const candidate = separator > 0 ? error.slice(0, separator) : ''
  const isClass = /^[A-Za-z_\\][A-Za-z0-9_\\]*$/.test(candidate)

  return isClass ? { className: candidate, message: error.slice(separator + 2) } : { className: '', message: error }
})

const failureClass = computed(() => {
  return errorParts.value.className
})

const failureMessage = computed(() => {
  return errorParts.value.message || '—'
})
</script>
