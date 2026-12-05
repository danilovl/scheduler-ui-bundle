<template>
  <time v-if="time !== null" :datetime="value ?? ''" :title="absolute" class="relative-time" :class="toneClass">
    {{ label }}
  </time>
  <span v-else class="text-muted">{{ fallback }}</span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n/useI18n'
import { useNow } from '@/composables/useNow'
import { formatCompactDuration, formatDateTime, parseDate } from '@/utils/format'

const props = withDefaults(defineProps<{ value: string | null; fallback?: string; overdueTone?: boolean }>(), {
  fallback: '—',
  overdueTone: false,
})

const { t, currentLocale } = useI18n()
const { now } = useNow()

const time = computed(() => {
  return parseDate(props.value)
})

const absolute = computed(() => {
  return formatDateTime(props.value, currentLocale.value)
})

const diffSeconds = computed(() => {
  return time.value === null ? 0 : Math.round((time.value - now.value) / 1000)
})

const label = computed(() => {
  const diff = diffSeconds.value
  if (Math.abs(diff) < 2) {
    return t('justNow')
  }

  const duration = formatCompactDuration(Math.abs(diff))

  if (diff > 0) {
    return t('inTime', { time: duration })
  }

  return props.overdueTone ? t('overdueBy', { time: duration }) : t('agoTime', { time: duration })
})

const toneClass = computed(() => {
  if (props.overdueTone && diffSeconds.value < 0) {
    return 'tone-warning'
  }

  return diffSeconds.value > 0 && diffSeconds.value <= 60 ? 'tone-soon' : ''
})
</script>
