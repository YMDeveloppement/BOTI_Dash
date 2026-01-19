<script setup>
import VueApexCharts from 'vue3-apexcharts'
let loaded = ref(false)

const props = defineProps(['series', 'labelsOptions' , 'orientation'])

const options = ref({
    chart: {
        type: 'bar',
        height: 350
    },
    plotOptions: {
        bar: {
            colors: {
                ranges: [{
                        from: 0,
                        to: 1000,
                        color: '#29b768'
                    }, {
                        from: -1000,
                        to: -1,
                        color: '#ff6c6c'
                    }]
            },
            columnWidth: '30%',
            columnHeight: '30%',
            horizontal: props.orientation,

        }
    },
    dataLabels: {
        enabled: false,
    },
    yaxis: {
        title: {

        },
        labels: {
            // formatter: function (y) {
            //     return y.toFixed(0) + "%";
            // }
        }
    },
    xaxis: {
        categories: [
            props.labelsOptions
        ],
        labels: {
            rotate: -90
        }
    }
})

const series = ref(props.series)
function setdata() {

    loaded.value = false

    options.value = {
        chart: {
            type: 'bar',
            height: 350
        },
        plotOptions: {
            bar: {
                colors: {
                    ranges: [{
                        from: 0,
                        to: 1000,
                        color: '#29b768'
                    }, {
                        from: -1000,
                        to: -1,
                        color: '#ff6c6c'
                    }]
                },
                columnHeight: '30%',
                columnWidth: '30%',
                horizontal: props.orientation, borderRadius: 4 ,
                height: '250px'

            }
        },
        dataLabels: {
            enabled: false,
        },
        yaxis: {
            title: {
            },
            labels: {
                // formatter: function (y) {
                //     return y.toFixed(0) + "%";
                // }
            }
        },
        xaxis: {
            categories: props.labelsOptions,
            labels: {
                rotate: -90
            }
        }
    }

    series.value = props.series

    loaded.value = true
    console.log(props.series, props.labelsOptions)

}
onMounted(() => {
    setdata()
})

watch(props, (newVal, oldVal) => {
    setdata()
})

</script>

<template>
    <div v-if="loaded">
        <VueApexCharts v-if="loaded" height="500" :options="options" :series="series" />
    </div>
</template>
