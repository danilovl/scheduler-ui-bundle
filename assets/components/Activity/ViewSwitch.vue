<template>
  <div class="segmented" role="group" :aria-label="t('view')">
    <button type="button" :class="{ active: byTask }" :aria-pressed="byTask" @click="store.view = 'grouped'">
      <Icon name="layers" :size="14" />
      {{ t('byTask') }}
    </button>
    <button type="button" :class="{ active: !byTask }" :aria-pressed="!byTask" @click="store.view = 'table'">
      <Icon name="list" :size="14" />
      {{ t('byTime') }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'

const store = useSchedulerStore()
const { t } = useI18n()

const byTask = computed(() => {
  return store.view === 'grouped'
})
</script>
