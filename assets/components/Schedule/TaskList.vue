<template>
  <div :class="['task-list', { 'task-list-with-schedule': showSchedule }]" role="table" :aria-label="t('tasks')">
    <div class="task-list-head" role="row">
      <SortHeader sort="status" :label="t('status')" />
      <SortHeader sort="name" :label="t('task')" />
      <span v-if="showSchedule" role="columnheader">{{ t('schedule') }}</span>
      <span role="columnheader">{{ t('trigger') }}</span>
      <SortHeader sort="nextRun" :label="t('nextRun')" />
      <SortHeader sort="lastRun" :label="t('lastRun')" />
      <SortHeader sort="successRate" :label="t('recentRuns')" />
      <span role="columnheader" class="align-end">{{ t('actions') }}</span>
    </div>
    <TaskRow
      v-for="task in tasks"
      :key="`${task.scheduleName}/${task.id}`"
      :task="task"
      :show-schedule="showSchedule"
    />
  </div>
</template>

<script setup lang="ts">
import TaskRow from '@/components/Schedule/TaskRow.vue'
import SortHeader from '@/components/Schedule/SortHeader.vue'
import { useI18n } from '@/i18n/useI18n'
import type { Task } from '@/types'

defineProps<{ tasks: Task[]; showSchedule: boolean }>()
const { t } = useI18n()
</script>
