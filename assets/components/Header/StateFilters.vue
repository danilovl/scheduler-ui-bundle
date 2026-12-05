<template>
  <div class="state-filters" role="toolbar" :aria-label="t('status')">
    <button
      type="button"
      :class="['filter-chip', { active: store.stateFilter === 'all' }]"
      :aria-pressed="store.stateFilter === 'all'"
      @click="store.stateFilter = 'all'"
    >
      {{ t('filterAll') }}
      <span class="filter-count">{{ store.scopedTasks.length }}</span>
    </button>
    <button
      v-for="state in visibleStates"
      :key="state"
      type="button"
      :class="['filter-chip', `filter-chip-${state}`, { active: store.stateFilter === state }]"
      :aria-pressed="store.stateFilter === state"
      @click="toggle(state)"
    >
      <span class="filter-dot"></span>
      {{ t(TASK_LABELS[state]) }}
      <span class="filter-count">{{ store.stateCounts[state] }}</span>
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { STATE_ORDER, useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import { TASK_LABELS } from '@/utils/labels'
import type { TaskState } from '@/types'

const store = useSchedulerStore()
const { t } = useI18n()

const visibleStates = computed(() => {
  return STATE_ORDER.filter((state) => {
    return store.stateCounts[state] > 0 || store.stateFilter === state
  })
})

function toggle(state: TaskState): void {
  store.stateFilter = store.stateFilter === state ? 'all' : state
}
</script>
