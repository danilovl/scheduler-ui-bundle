<template>
  <button
    type="button"
    class="btn btn-ghost btn-icon refresh-button"
    :title="interval > 0 ? t('refreshIn', { seconds: remaining }) : t('refresh')"
    :aria-label="t('refresh')"
    :disabled="busy"
    @click="trigger"
  >
    <svg v-if="interval > 0" class="refresh-ring" viewBox="0 0 36 36" aria-hidden="true">
      <circle class="refresh-ring-track" cx="18" cy="18" r="16" />
      <circle class="refresh-ring-value" cx="18" cy="18" r="16" :style="{ strokeDashoffset: dashOffset }" />
    </svg>
    <Icon name="refresh" :size="16" :class="{ spin: busy }" />
  </button>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useI18n } from '@/i18n/useI18n'

const props = defineProps<{ interval: number; busy: boolean; resetKey: number | null }>()
const emit = defineEmits<{ refresh: [] }>()
const { t } = useI18n()

const CIRCUMFERENCE = 2 * Math.PI * 16
const remaining = ref(props.interval)
let timer: number | null = null

const dashOffset = computed(() => {
  if (props.interval <= 0) {
    return 0
  }

  return CIRCUMFERENCE * (1 - remaining.value / props.interval)
})

function trigger(): void {
  remaining.value = props.interval
  emit('refresh')
}

function tick(): void {
  if (props.interval <= 0 || props.busy || document.hidden) {
    return
  }

  remaining.value -= 1
  if (remaining.value <= 0) {
    trigger()
  }
}

watch(
  () => {
    return props.resetKey
  },
  () => {
    remaining.value = props.interval
  },
)

onMounted(() => {
  timer = window.setInterval(tick, 1000)
})

onBeforeUnmount(() => {
  if (timer !== null) {
    window.clearInterval(timer)
  }
})
</script>
