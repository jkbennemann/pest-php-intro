<template>
  <div class="slidev-layout default tb-default">
    <slot />
    <footer class="tb-footer">
      <TeamBlue />
      <span class="tb-footer-meta">PHP Guild · {{ $page }} / {{ $slidev.nav.total }}</span>
    </footer>
  </div>
</template>
