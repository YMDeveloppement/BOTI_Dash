<script setup>
import { useThemeConfig } from "@core/composable/useThemeConfig"
import { hexToRgb } from "@layouts/utils"
import "vue-select/dist/vue-select.css"
import { useTheme } from "vuetify"

const {
  syncInitialLoaderTheme,
  syncVuetifyThemeWithTheme: syncConfigThemeWithVuetifyTheme,
  isAppRtl,
} = useThemeConfig()

const { global } = useTheme()

// ℹ️ Sync current theme with initial loader theme
syncInitialLoaderTheme()
syncConfigThemeWithVuetifyTheme()
</script>

<template>
  <VLocaleProvider :rtl="isAppRtl"> 
    <!-- ℹ️ This is required to set the background color of active nav link based on currently active global theme's primary -->
    <VApp
      :style="`--v-global-theme-primary: ${hexToRgb(
        global.current.value.colors.primary
      )}`"
    >
      <RouterView />
    </VApp>
  </VLocaleProvider>
</template>

<style>
@media print {
  .layout-vertical-nav,
  .layout-navbar {
    display: none !important;
  }

  .layout-wrapper.layout-nav-type-vertical .layout-content-wrapper {
    padding: 0 !important;
  }

  .page-content-container {
    inline-size: 130%;
  }
}
</style>
