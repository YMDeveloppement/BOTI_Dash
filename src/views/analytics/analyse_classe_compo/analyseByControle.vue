<template>
    <v-card class="mt-4">
        <VRow class="justify-end pa-3">
            <VCol cols="4">
                <VSelect :items="unites" v-model="unite" label="Unite" />
            </VCol>
        </VRow>
        <div v-if="loaded" class="tb3">
            <vue3-datatable :sortable="true" :pageSize="100" :rows="dataTB" :columns="headerTB" :pagination="true">
            </vue3-datatable>
        </div>

        <div v-if="renderChart">
            <v-divider class="mt-2" :thickness="4"></v-divider>
            <VueApexCharts height="300" :series="seriesChart"  :options="OptionChart" />
        </div>

    </v-card>
</template>

<script setup>

import { ref, watch, defineProps } from "vue"
import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";
import VueApexCharts from "vue3-apexcharts"

const props = defineProps(['data_api', 'semestre'])
const loaded = ref(false)
const renderChart = ref(false)

let data_api = ref(null)
let semestre = ref()

let unites = ref([])
let unite = ref(null)

let headerTB = ref([])
let dataTB = ref([])

let controles = ref([])

// 
let seriesChart = ref([])
let OptionChart = ref({})

function init() {
    unites.value = Object.entries(data_api.value.uniteLabels).map(([index, ele] = value) => {
        return { 'value': index, 'title': ele }
    })
    unite.value = unites.value[0].value

    // ###############################

    controles.value = []
    if(data_api.value != null && data_api.value.dataControlesSemestre){
        
        if (semestre.value && Array.isArray(semestre.value) &&  semestre.value.length > 1  ) {
            controles.value = Object.values(data_api.value.dataControlesSemestre['all'])
        } else {
            if (data_api.value.dataControlesSemestre[semestre.value]) {
                controles.value = Object.values(data_api.value.dataControlesSemestre[semestre.value].evaluations)
            }
        }
    }
}

watch(props, () => {
    data_api.value = props.data_api
    semestre.value = props.semestre
    // #########################   intialisation  ###################
    if (data_api.value) {
        init()
        // #############################################   
        getDataTB2()
    }
})

watch(unite, () => {
    getDataTB2()
})

function getDataTB2() {
    loaded.value = false
    renderChart.value = false
    console.log('semestre 1' , semestre.value , data_api.value)
    if (data_api.value) {
        console.log('semestre 2' , semestre.value , data_api.value)
        dataTB.value = []
        let keyClasses = []
        headerTB.value = [{ field: 'alias', title: 'Type de contrôle', sort: true }]

        for (let [key, value] of Object.entries(data_api.value.classeLabels)) {
            keyClasses.push(key)
            headerTB.value.push({ field: key, title: value, filter: true, sort: true, cellRenderer: (item) => { return ('<strong>' + item[key] + '</strong>') } })
        }
        
        if (unite.value && data_api.value.data[unite.value]) {
            console.log(unite.value  ,data_api.value.data , data_api.value.data[unite.value] )
            let dataChart = {}
            for (let [cc, value] of Object.entries(controles.value)) {
                let row = { 'alias': value.title }
                let scores = []

                keyClasses.forEach((ele) => {

                    let $note = data_api.value.data[unite.value][ele][value.value]

                    if (!dataChart[value.value]) {
                        dataChart[value.value] = {
                            data: [$note],
                            name: value.title,
                        }
                    } else {
                        dataChart[value.value].data.push($note)
                    }
                    !isNaN($note) && $note > 0 ? scores.push($note) : null
                    row[ele] = $note ? $note : '-'

                })

                for (let [key, val] of Object.entries(row)) {
                    if (!isNaN(val) && val > 0 && val != '-') {
                        if (Math.max(...scores) == val) {
                            row[key] = '<div class="greenchip"> ' + val + ' </div>'
                        }

                        if (Math.min(...scores) == val) {
                            row[key] = '<div class="redchip"> ' + val + ' </div>'
                        }
                        
                        if (val == 0) {
                            row[key] = '-'
                        }
                    }
                }

                dataTB.value.push(row)

            }
            seriesChart.value = Object.values(dataChart);
            
            OptionChart.value = {
                chart: {
                    type: 'bar',
                    height: 350
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '55%',
                        borderRadius: 5,
                        borderRadiusApplication: 'end'
                    },
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    show: true,
                    width: 2,
                    colors: ['transparent']
                },
                xaxis: {
                    // categories: Object.values(controles.value).map((ele) => {
                    //     return ele.title
                    // }),
                    categories: Object.values(data_api.value.classeLabels).map((ele) => {
                        return ele
                    }),
                },
                yaxis: {
                    title: {
                    }
                },
                fill: {
                    opacity: 1
                },
            }
            console.log('dataTB' , dataTB.value)
        
        }
        
        setTimeout(() => {
            renderChart.value = true
        },)

    }

    loaded.value = true
}

</script>

<style>
.tb3 .bh-pagination.bh-py-5{
    display: none;
}
</style>