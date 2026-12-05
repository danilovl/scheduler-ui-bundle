<template>
  <div class="skeleton-wrapper" aria-busy="true" :aria-label="label">
    <section v-for="section in 2" :key="section" class="card schedule-card">
      <div class="schedule-header">
        <div class="skeleton skeleton-title"></div>
        <div class="skeleton skeleton-chip"></div>
      </div>
      <div v-for="row in 3" :key="row" class="skeleton-row">
        <div class="skeleton skeleton-badge"></div>
        <div class="skeleton skeleton-text"></div>
        <div class="skeleton skeleton-text short"></div>
        <div class="skeleton skeleton-text short"></div>
        <div class="skeleton skeleton-button"></div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
defineProps<{ label: string }>()
</script>
