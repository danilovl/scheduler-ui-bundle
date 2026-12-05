<template>
  <span role="columnheader" :aria-sort="ariaSort">
    <button type="button" :class="['sort-header', { active: isActive }]" @click="store.setSort(sort)">
      {{ label }}
      <Icon v-if="isActive" :name="store.sortDirection === 'asc' ? 'arrowUp' : 'arrowDown'" :size="11" />
    </button>
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import type { SortKey } from '@/types'

const props = defineProps<{ sort: SortKey; label: string }>()
const store = useSchedulerStore()

const isActive = computed(() => {
  return store.sortKey === props.sort
})

const ariaSort = computed(() => {
  if (!isActive.value) {
    return 'none'
  }

  return store.sortDirection === 'asc' ? 'ascending' : 'descending'
})
</script>
