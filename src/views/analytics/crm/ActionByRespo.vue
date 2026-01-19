<template>
    <VCard class="my-2 pt-8">
        <VRow style="height:400px ">
            <VCol cols="5" class="ma-0 pa-0">
                <h3 class="text-center ">Action de prospects</h3>
                <div v-if="seriesChartPie.length > 0">
                    <VueApexCharts v-if="renderCharts" height="300px" type="pie" :options="optionChartPie"
                        :series="seriesChartPie" @dataPointMouseEnter="onHoverPoint"
                        @dataPointMouseLeave="onLeavePoint">
                    </VueApexCharts>
                </div>
                <div v-else class="d-flex flex-column align-center justify-center">
                    <ImgEmpty class="pt-10" style="height:200px" />
                    <div>
                        <p class="text-center pt-4">Aucun Type d'action n'existe</p>
                    </div>
                </div>
            </VCol>
            <VCol cols="1" class="d-flex align-center justify-center ">
                <!-- <VIcon icon="tabler-circle-arrow-right" size="30px" color="#114d96"></VIcon> -->
            </VCol>

            <VCol cols="5" class="ma-0 pa-0">
                <h3 class="text-center ">Responsable Par Type d'action</h3>
                <div v-if="loadedRespo && seriesChartPie.length > 0" style="height:300px">
                    <div v-if="loadedRespo" class="pt-5 mr-2">
                        <vue3-datatable :sortable="true" v-if="loadedRespo" :rows="dataTBRespo" :columns="headerTB"
                        :pageSize="5"
                        :pageSizeOptions="[5]"    
                        >
                        </vue3-datatable>
                    </div>
                </div>
                <div v-else class="d-flex flex-column align-center justify-center">
                    <ImgEmpty class="pt-10" style="height:200px" />
                    <div>
                        <p class="text-center">Faire passer la sourie sur un type d'action pour avoir un tableau des
                            responsables par type. </p>
                    </div>
                </div>
            </VCol>

        </VRow>
    </VCard>

</template>

<script setup>

import { ref, watch, defineProps, onMounted } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";

let dataTBRespo = ref([])
let headerTB = ref([{ field: 'alias', title: 'Responsable' }, { field: 'total', title: 'Total' }, { field: 'prc', title: 'Pourcentage' }, { field: 'transform', title: 'Taux de transformation' }])
let loadedRespo = ref(false)
let props = defineProps(['action_type_respo'])
let action_type_respo = ref(null)

let renderCharts = ref(false)
let seriesChartPie = ref([])
let optionChartPie = ref({
    chart: {
        type: 'pie',
        events: {
            click: function (event, chartContext, opts) {
                console.log(chartContext)
            },
            dataPointMouseEnter: (event, chartContext, opts) => {
                onHoverPoint(event, chartContext, opts)
            },
            dataPointMouseLeave: (event, chartContext, opts) => {
                onLeavePoint(event, chartContext, opts)

            }
        }
    },
    legend: {
        position: 'bottom'
    },
    labels: [],
    responsive: [{
        breakpoint: 480,
        options: {
            chart: {
                width: 200
            },
            legend: {
                show: false,
                position: 'bottom'
            }
        }
    }],
    colors: ['#a76612','#836af9','#2c9aff','#ffcf5c','#4f5d70','#105694','#d4e157','#28dac6','#9e69fd','#ff9800','#26c6da','#ff8131','#28c76f','#ff1f1f','#84d0ff','#edf1f4','#ff9f43']
})
onMounted(() => {
    action_type_respo.value = props.action_type_respo
    setChartData()
})
watch(props, (newVal, oldVal) => {
    action_type_respo.value = props.action_type_respo
    setChartData()
})

function setChartData() {
    renderCharts.value = false
    if (action_type_respo.value != null && action_type_respo.value != undefined) {
        seriesChartPie.value = []
        optionChartPie.value.labels = []
        let data = Object.values(action_type_respo.value)
        let labelsList = []
        data.forEach(ele => {
            if (ele.total) {
                seriesChartPie.value.push(ele.total)
                labelsList.push(ele.label)
            }
        })
        optionChartPie.value.labels = labelsList
        console.log('labels', labelsList)
        console.log('series', seriesChartPie.value)

        setTimeout(() => {
            renderCharts.value = true
        })
    }
}

function onHoverPoint(event, chartCtx, opts) {
    loadedRespo.value = false
    dataTBRespo.value = []
    if (action_type_respo.value != null && action_type_respo.value != undefined) {

        let data = Object.values(action_type_respo.value)
        console.log(data)

        if (data.length) {
            data = data[opts.dataPointIndex]
            let respo = Object.values(data.respo)
            let total = respo.map((ele) => ele.total).reduce((total, num) => total + num)
            console.log('total', total)
            let row = {}
            respo.forEach((ele) => {
                if (ele.total > 0) {
                    row = { "alias": ele.name, 'total': ele.total, 'prc': (data.total > 0 ? (ele.total / total) * 100 : 0).toFixed(2) + '%', 'transform' : (data.total > 0 ? (ele.nbr_transform / ele.total) * 100 : 0).toFixed(2) + '%' }
                    dataTBRespo.value.push(row)
                }
            })

        }
        setTimeout(() => {
            loadedRespo.value = true
        })
    }

    // e.g., show a custom tooltip, highlight another component, etc.
}


</script>
