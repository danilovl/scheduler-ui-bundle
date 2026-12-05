<template>
  <div class="toolbar">
    <StateFilters />

    <div class="toolbar-controls">
      <label v-if="store.scheduleNames.length > 1" class="select-field">
        <span class="sr-only">{{ t('schedule') }}</span>
        <select v-model="store.scheduleFilter">
          <option value="">{{ t('allSchedules') }}</option>
          <option v-for="name in store.scheduleNames" :key="name" :value="name">{{ name }}</option>
        </select>
      </label>

      <label class="select-field">
        <span class="sr-only">{{ t('sortBy') }}</span>
        <select :value="store.sortKey" @change="onSortChange">
          <option v-for="option in sortOptions" :key="option.key" :value="option.key">{{ option.label }}</option>
        </select>
      </label>

      <button
        v-if="store.sortKey !== 'default'"
        type="button"
        class="btn btn-ghost btn-icon btn-sm"
        :title="store.sortDirection === 'asc' ? t('sortAscending') : t('sortDescending')"
        @click="store.sortDirection = store.sortDirection === 'asc' ? 'desc' : 'asc'"
      >
        <Icon :name="store.sortDirection === 'asc' ? 'arrowUp' : 'arrowDown'" :size="14" />
        <span class="sr-only">{{ store.sortDirection === 'asc' ? t('sortAscending') : t('sortDescending') }}</span>
      </button>

      <span class="toolbar-meta">{{ t('runMode', { mode: store.config.runMode }) }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import StateFilters from '@/components/Header/StateFilters.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import type { TranslationKey } from '@/i18n/translations'
import type { SortKey } from '@/types'

const store = useSchedulerStore()
const { t } = useI18n()

const SORT_LABELS: Record<SortKey, TranslationKey> = {
  default: 'sortDefault',
  name: 'sortName',
  status: 'sortStatus',
  nextRun: 'sortNextRun',
  lastRun: 'sortLastRun',
  duration: 'sortDuration',
  successRate: 'sortSuccessRate',
}

const sortOptions = computed(() => {
  return (Object.keys(SORT_LABELS) as SortKey[]).map((key) => {
    return { key, label: t(SORT_LABELS[key]) }
  })
})

function onSortChange(event: Event): void {
  store.setSort((event.target as HTMLSelectElement).value as SortKey)
}
</script>
