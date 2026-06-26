import { defineShikiSetup } from '@slidev/types'

// High-contrast code themes. Slidev's default (vitesse) renders comments and
// punctuation very faintly — hard to read on a projector. light-plus / dark-plus
// (VS Code's defaults) have strong, familiar token contrast.
export default defineShikiSetup(() => ({
  themes: {
    light: 'light-plus',
    dark: 'dark-plus',
  },
}))
