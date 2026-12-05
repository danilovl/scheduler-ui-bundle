<template>
  <div class="toast-container" aria-live="polite" aria-atomic="false">
    <TransitionGroup name="toast">
      <div v-for="toast in toastStore.toasts" :key="toast.id" :class="['toast', `toast-${toast.type}`]" role="status">
        <span class="toast-icon">
          <Icon :name="ICONS[toast.type]" :size="18" />
        </span>
        <div class="toast-body">
          <div class="toast-message">{{ toast.message }}</div>
          <div v-if="toast.detail" class="toast-detail">{{ toast.detail }}</div>
        </div>
        <button type="button" class="toast-close" :aria-label="t('close')" @click="toastStore.remove(toast.id)">
          <Icon name="close" :size="14" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup lang="ts">
import Icon from '@/components/UI/Icon.vue'
import { useToastStore } from '@/stores/useToastStore'
import { useI18n } from '@/i18n/useI18n'

const toastStore = useToastStore()
const { t } = useI18n()

const ICONS: Record<string, string> = {
  success: 'check',
  error: 'alert',
  warning: 'alert',
  info: 'info',
}
</script>
