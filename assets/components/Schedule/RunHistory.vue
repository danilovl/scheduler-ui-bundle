<template>
  <div class="run-history">
    <div class="panel-header">
      <h3 class="panel-title">
        <Icon name="history" :size="14" />
        {{ t('history') }}
        <span v-if="items.length" class="tag">{{ items.length }} / {{ store.config.historySize }}</span>
      </h3>
      <div class="panel-actions">
        <button
          type="button"
          class="btn btn-ghost btn-xs"
          :disabled="loading"
          :title="t('refresh')"
          @click="store.loadHistory(task.scheduleName, task.id)"
        >
          <Icon name="refresh" :size="14" :class="{ spin: loading }" />
          <span class="sr-only">{{ t('refresh') }}</span>
        </button>
        <button v-if="items.length" type="button" class="btn btn-ghost btn-xs btn-danger-text" @click="confirmClear">
          <Icon name="trash" :size="14" />
          {{ t('clearHistory') }}
        </button>
      </div>
    </div>

    <div v-if="loading && !loaded" class="history-loading">
      <div v-for="row in 3" :key="row" class="skeleton skeleton-line"></div>
    </div>

    <div v-else-if="items.length === 0" class="history-empty">
      <Icon name="inbox" :size="20" />
      <div>
        <strong>{{ t('historyEmpty') }}</strong>
        <p class="small text-muted">{{ t('historyHint') }}</p>
      </div>
    </div>

    <div v-else class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">{{ t('status') }}</th>
            <th scope="col">{{ t('source') }}</th>
            <th scope="col">{{ t('started') }}</th>
            <th scope="col">{{ t('scheduledFor') }}</th>
            <th scope="col">{{ t('duration') }}</th>
            <th scope="col">{{ t('error') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="record in items" :key="record.id" :class="`history-${record.status}`">
            <td><StatusBadge :state="record.status" kind="run" /></td>
            <td>
              <span class="tag">{{ record.source === 'manual' ? t('sourceManual') : t('sourceScheduler') }}</span>
              <div v-if="record.transport" class="cell-secondary mono">{{ record.transport }}</div>
            </td>
            <td>
              <div>{{ formatDateTime(record.startedAt, currentLocale) }}</div>
              <RelativeTime :value="record.startedAt" class="cell-secondary" />
            </td>
            <td>{{ record.scheduledAt ? formatDateTime(record.scheduledAt, currentLocale) : '—' }}</td>
            <td class="nowrap">{{ formatMilliseconds(record.durationMs) }}</td>
            <td class="history-error">
              <code v-if="record.error" class="mono error-text" :title="record.error">{{ record.error }}</code>
              <span v-else class="text-muted">—</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import StatusBadge from '@/components/UI/StatusBadge.vue'
import RelativeTime from '@/components/UI/RelativeTime.vue'
import { taskKey, useSchedulerStore } from '@/stores/useSchedulerStore'
import { useModalStore } from '@/stores/useModalStore'
import { useI18n } from '@/i18n/useI18n'
import { formatDateTime, formatMilliseconds } from '@/utils/format'
import type { Task } from '@/types'

const props = defineProps<{ task: Task }>()
const store = useSchedulerStore()
const modal = useModalStore()
const { t, currentLocale } = useI18n()

const key = computed(() => {
  return taskKey(props.task)
})

const items = computed(() => {
  return store.histories[key.value] ?? []
})

const loaded = computed(() => {
  return key.value in store.histories
})

const loading = computed(() => {
  return store.historyLoading.has(key.value)
})

async function confirmClear(): Promise<void> {
  const confirmed = await modal.confirm({
    title: t('confirmClearTitle'),
    message: t('confirmClearMessage', { task: props.task.title }),
    confirmText: t('clear'),
    cancelText: t('cancel'),
    type: 'danger',
  })

  if (confirmed) {
    await store.clearTaskHistory(props.task)
  }
}
</script>
