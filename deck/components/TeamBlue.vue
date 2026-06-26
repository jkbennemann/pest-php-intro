<script setup lang="ts">
defineProps<{ light?: boolean }>()
</script>

<template>
  <span class="tb-logo" :class="{ 'tb-logo--light': light }">team<span class="tb-dot">.</span>blue</span>
</template>

<style scoped>
.tb-logo {
  font-family: 'Nunito', ui-sans-serif, system-ui, sans-serif;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: #1c3f6e;
  line-height: 1;
  white-space: nowrap;
}
.tb-logo--light {
  color: #ffffff;
}
.tb-dot {
  color: #16ace2;
}
</style>
