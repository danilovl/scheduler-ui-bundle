<template>
  <header class="app-header">
    <div class="app-header-inner">
      <div class="brand">
        <span class="brand-logo"><Icon name="clock" :size="18" /></span>
        <div class="brand-text">
          <h1 class="brand-title">{{ t('appTitle') }}</h1>
          <p class="brand-subtitle">
            {{ t('appSubtitle') }}
            <span v-if="updatedLabel" class="brand-updated">· {{ updatedLabel }}</span>
          </p>
        </div>
      </div>

      <div class="header-search">
        <label class="search-field">
          <Icon name="search" :size="14" />
          <span class="sr-only">{{ t('search') }}</span>
          <input
            ref="searchInput"
            v-model="store.search"
            type="search"
            :placeholder="t('search')"
            autocomplete="off"
            spellcheck="false"
            @focus="store.tab = 'tasks'"
            @keydown.esc="clearSearch"
          />
          <kbd v-if="!store.search" class="kbd">/</kbd>
        </label>
      </div>

      <div class="header-actions">
        <RefreshCountdown
          :interval="store.config.refreshInterval"
          :busy="store.isLoading || store.isRefreshing"
          :reset-key="store.lastLoadedAt"
          @refresh="store.load(true)"
        />
        <label class="select-field select-field-compact">
          <span class="sr-only">{{ t('language') }}</span>
          <select :value="currentLocale" @change="onLocaleChange">
            <option v-for="option in localeOptions" :key="option.code" :value="option.code">{{ option.name }}</option>
          </select>
        </label>
        <button type="button" class="btn btn-ghost btn-icon" :title="t('toggleTheme')" @click="toggleTheme">
          <Icon :name="currentTheme === 'dark' ? 'sun' : 'moon'" :size="16" />
          <span class="sr-only">{{ t('toggleTheme') }}</span>
        </button>
        <button
          type="button"
          class="btn btn-ghost btn-icon hide-mobile"
          :title="t('shortcuts')"
          @click="emit('shortcuts')"
        >
          <Icon name="keyboard" :size="16" />
          <span class="sr-only">{{ t('shortcuts') }}</span>
        </button>
      </div>
    </div>

    <nav class="app-tabs" :aria-label="t('appTitle')">
      <div class="app-tabs-inner" role="tablist">
        <button
          v-for="item in tabs"
          :key="item.key"
          type="button"
          role="tab"
          :aria-selected="store.tab === item.key"
          :class="['app-tab', { active: store.tab === item.key }]"
          @click="store.tab = item.key"
        >
          <Icon :name="item.icon" :size="14" />
          {{ item.label }}
          <span v-if="item.badge" class="app-tab-badge">{{ item.badge }}</span>
        </button>
      </div>
    </nav>
  </header>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import RefreshCountdown from '@/components/UI/RefreshCountdown.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import { useI18n } from '@/i18n/useI18n'
import { useTheme } from '@/composables/useTheme'
import type { Locale } from '@/i18n/translations'
import type { AppTab } from '@/types'

const emit = defineEmits<{ shortcuts: [] }>()
const store = useSchedulerStore()
const { t, currentLocale, setLocale, localeOptions } = useI18n()
const { currentTheme, toggleTheme } = useTheme()
const searchInput = ref<HTMLInputElement | null>(null)

const tabs = computed<{ key: AppTab; icon: string; label: string; badge: number }[]>(() => {
  return [
    { key: 'tasks', icon: 'list', label: t('tabTasks'), badge: store.problemCount },
    { key: 'activity', icon: 'activity', label: t('tabActivity'), badge: 0 },
    { key: 'upcoming', icon: 'calendar', label: t('tabUpcoming'), badge: 0 },
  ]
})

const updatedLabel = computed(() => {
  if (store.lastLoadedAt === null) {
    return ''
  }

  const time = new Intl.DateTimeFormat(currentLocale.value, { timeStyle: 'medium', hourCycle: 'h23' }).format(
    store.lastLoadedAt,
  )

  return t('updatedAt', { time })
})

function onLocaleChange(event: Event): void {
  setLocale((event.target as HTMLSelectElement).value as Locale)
}

function clearSearch(): void {
  if (store.search) {
    store.search = ''

    return
  }

  searchInput.value?.blur()
}

function focusSearch(): void {
  searchInput.value?.focus()
  searchInput.value?.select()
}

defineExpose({ focusSearch })
</script>
