<template>
  <div class="empty-state" role="status">
    <div class="empty-state-icon">
      <Icon :name="icon" :size="28" />
    </div>
    <h2 class="empty-state-title">{{ title }}</h2>
    <p v-if="text" class="empty-state-text">{{ text }}</p>
    <div v-if="$slots.default" class="empty-state-actions">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import Icon from '@/components/UI/Icon.vue'

defineProps<{ icon: string; title: string; text?: string }>()
</script>
