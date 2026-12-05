<template>
  <div class="app">
    <AppHeader ref="header" @shortcuts="shortcutsOpen = true" />

    <main class="app-main">
      <template v-if="store.tab === 'tasks'">
        <OverviewStats v-if="store.overview && store.allTasks.length" />
        <TaskToolbar v-if="store.overview && store.allTasks.length" />

        <SkeletonList v-if="store.isLoading && !store.overview" :label="t('loading')" />

        <EmptyState
          v-else-if="store.loadError && !store.overview"
          icon="alert"
          :title="t('loadError')"
          :text="store.loadError"
        >
          <button type="button" class="btn btn-secondary" @click="store.load()">
            <Icon name="refresh" :size="14" /> {{ t('retry') }}
          </button>
        </EmptyState>

        <EmptyState
          v-else-if="store.overview && store.schedules.length === 0"
          icon="clock"
          :title="t('emptyTitle')"
          :text="t('emptyText')"
        />

        <EmptyState
          v-else-if="store.overview && store.filteredSchedules.length === 0"
          icon="filterOff"
          :title="t('noResultsTitle')"
          :text="t('noResultsText')"
        >
          <button type="button" class="btn btn-secondary" @click="store.resetFilters()">{{ t('clearFilters') }}</button>
        </EmptyState>

        <template v-else-if="store.overview">
          <ScheduleSection v-for="schedule in store.filteredSchedules" :key="schedule.name" :schedule="schedule" />
        </template>
      </template>

      <ActivityView v-else-if="store.tab === 'activity'" />
      <UpcomingView v-else />
    </main>

    <ConfirmModal />
    <ShortcutsModal :open="shortcutsOpen" @close="shortcutsOpen = false" />
    <ToastContainer />
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import AppHeader from '@/components/Header/AppHeader.vue'
import TaskToolbar from '@/components/Header/TaskToolbar.vue'
import OverviewStats from '@/components/Header/OverviewStats.vue'
import ActivityView from '@/components/Activity/ActivityView.vue'
import UpcomingView from '@/components/Activity/UpcomingView.vue'
import ScheduleSection from '@/components/Schedule/ScheduleSection.vue'
import Icon from '@/components/UI/Icon.vue'
import EmptyState from '@/components/UI/EmptyState.vue'
import SkeletonList from '@/components/UI/SkeletonList.vue'
import ConfirmModal from '@/components/UI/ConfirmModal.vue'
import ShortcutsModal from '@/components/UI/ShortcutsModal.vue'
import ToastContainer from '@/components/UI/ToastContainer.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useModalStore } from '@/stores/useModalStore'
import { useI18n } from '@/i18n/useI18n'
import { useTheme } from '@/composables/useTheme'
import type { AppTab } from '@/types'

const store = useSchedulerStore()
const modal = useModalStore()
const { t } = useI18n()
const { toggleTheme } = useTheme()
const header = ref<InstanceType<typeof AppHeader> | null>(null)
const shortcutsOpen = ref(false)

const TAB_KEYS: Record<string, AppTab> = { '1': 'tasks', '2': 'activity', '3': 'upcoming' }

function isTyping(target: EventTarget | null): boolean {
  const element = target as HTMLElement | null
  if (!element) {
    return false
  }

  return ['INPUT', 'TEXTAREA', 'SELECT'].includes(element.tagName) || element.isContentEditable
}

function onKeydown(event: KeyboardEvent): void {
  if (event.ctrlKey || event.metaKey || event.altKey) {
    return
  }

  if (modal.isOpen) {
    if (event.key === 'Enter' && !(event.target instanceof HTMLButtonElement)) {
      event.preventDefault()
      modal.close(true)
    } else if (event.key === 'Escape') {
      modal.close(false)
    }

    return
  }

  if (event.key === 'Escape') {
    if (shortcutsOpen.value) {
      shortcutsOpen.value = false
    } else if (store.tab === 'tasks' && !isTyping(event.target) && store.collapseAll()) {
      return
    } else if (store.hasFilters && !isTyping(event.target)) {
      store.resetFilters()
    }

    return
  }

  if (isTyping(event.target)) {
    return
  }

  const actions: Record<string, () => void> = {
    '/': () => {
      header.value?.focusSearch()
    },
    r: () => {
      void store.load(true)
    },
    g: () => {
      store.view = store.view === 'grouped' ? 'table' : 'grouped'
    },
    t: () => {
      toggleTheme()
    },
    '?': () => {
      shortcutsOpen.value = !shortcutsOpen.value
    },
  }

  const tabKey = TAB_KEYS[event.key]
  if (tabKey) {
    event.preventDefault()
    store.tab = tabKey

    return
  }

  const action = actions[event.key.toLowerCase()] ?? actions[event.key]
  if (action) {
    event.preventDefault()
    action()
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>
