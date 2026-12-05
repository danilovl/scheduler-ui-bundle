<template>
  <button type="button" class="btn btn-ghost btn-xs" :title="t('copy')" @click="copy">
    <Icon :name="copied ? 'check' : 'copy'" :size="14" />
    <span class="sr-only">{{ t('copy') }}</span>
  </button>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useI18n } from '@/i18n/useI18n'
import { useToastStore } from '@/stores/useToastStore'

const props = defineProps<{ text: string }>()
const { t } = useI18n()
const toast = useToastStore()
const copied = ref(false)

async function copy(): Promise<void> {
  try {
    await navigator.clipboard.writeText(props.text)
    copied.value = true
    toast.success(t('copied'))
    window.setTimeout(() => {
      copied.value = false
    }, 1500)
  } catch {
    toast.error(t('unknownError'))
  }
}
</script>
