<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getCarouselChatConfig } from "@core/libs/apex-chart/apexChartSlideConfig"
import BarChart from "@core/libs/chartjs/components/BarChart"
import { useTheme } from "vuetify"

const props = defineProps({
  traited: {
    type: null,
    required: true,
  },
  inProgress: {
    type: null,
    required: true,
  },
  colors: {
    type: null,
    required: true,
  },
  labels: {
    type: null,
    required: true,
  },
})

const data = {
  labels: props.labels,
  datasets: [
    {
      maxBarThickness: 15,
      label: "En cours",
      backgroundColor: props.colors.warningShade,
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.inProgress,
    },

    {
      maxBarThickness: 15,
      backgroundColor: props.colors.horizontalBarInfo,
      label: "Traitées",
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.traited,
    },
  ],
}

const vuetifyTheme = useTheme()


const expenseRationChartConfig = computed(() =>
  getCarouselChatConfig(vuetifyTheme.current.value, props.labels),
)
</script>

<template>
  <BarChart
    height="100"
    type="bar"
    :chart-data="data"
    :chart-options="expenseRationChartConfig"
  />
</template>
