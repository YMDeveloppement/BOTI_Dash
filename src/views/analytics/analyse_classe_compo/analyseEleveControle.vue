<template>
    <VCard class="mt-4 pa-2">
        <div class="d-flex align-center justify-space-between pb-6">
            <h3>Évolution des Résultats Individuels par Contrôle </h3>
            <VTooltip location="start"
                text="Comparaison des moyennes de chaque élève par matière et par contrôle, mettant en évidence les améliorations ou baisses de performance.">
                <template v-slot:activator="{ props }">
                    <span v-bind="props">
                        <svg width="28px" height="28px" viewBox="0 0 24 24" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                            <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                            <g id="SVGRepo_iconCarrier">
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M12 19.5C16.1421 19.5 19.5 16.1421 19.5 12C19.5 7.85786 16.1421 4.5 12 4.5C7.85786 4.5 4.5 7.85786 4.5 12C4.5 16.1421 7.85786 19.5 12 19.5ZM12 21C16.9706 21 21 16.9706 21 12C21 7.02944 16.9706 3 12 3C7.02944 3 3 7.02944 3 12C3 16.9706 7.02944 21 12 21ZM12.75 15V16.5H11.25V15H12.75ZM10.5 10.4318C10.5 9.66263 11.1497 9 12 9C12.8503 9 13.5 9.66263 13.5 10.4318C13.5 10.739 13.3151 11.1031 12.9076 11.5159C12.5126 11.9161 12.0104 12.2593 11.5928 12.5292L11.25 12.7509V14.25H12.75V13.5623C13.1312 13.303 13.5828 12.9671 13.9752 12.5696C14.4818 12.0564 15 11.3296 15 10.4318C15 8.79103 13.6349 7.5 12 7.5C10.3651 7.5 9 8.79103 9 10.4318H10.5Z"
                                    fill="#000000"></path>
                            </g>
                        </svg>
                    </span>
                </template>
            </VTooltip>
        </div>
        <VRow class="justify-end pa-3" v-if="loaded">
            <VCol cols="3" class="d-flex align-center gap-1">
                <VSelect v-model="classe" :items="classes" label="Classe" />
            </VCol>
            <VCol cols="3">
                <VSelect :items="unites" v-model="unite" label="Unite" />
            </VCol>
        </VRow>

        <vue3-datatable v-if="loaded" :sortable="true" :rows="dataTB" :columns="headerTB" :pagination="false">
        </vue3-datatable>

        <VRow class="justify-end pa-3" v-if="loaded">
            <VCol cols="3" class="d-flex align-center gap-1">
                <VSelect v-model="eleve" :items="[{ 'title': 'Tous', 'value': 'all' }, ...eleves]" label="Eleve"
                    multiple />
            </VCol>
        </VRow>
        <div v-if="loaded && renderChart">
            <v-divider class="mt-2" :thickness="4"></v-divider>
            <VueApexCharts height="700" :series="lineSeries" :options="lineOption" />
        </div>
    </VCard>
</template>

<script setup>
import { ref, watch, defineProps } from "vue"
import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";
import VueApexCharts from "vue3-apexcharts"

const props = defineProps(['data_api', 'semestre', 'data_api_eleve'])
const loaded = ref(false)
const renderChart = ref(false)
let data_api = ref(null)
let data_api_eleve = ref(null)
let data_api_chart = ref(null)

let headerTB = ref([{ field: 'alias', title: 'Elève' }])
let dataTB = ref([])

let unites = ref([{ value: 'all', title: 'Tous' }])
let unite = ref()

let classes = ref([])
let classe = ref()

let eleves = ref([])
let eleve = ref()

let controles = ref([])

let semestre = ref()

let lineOption = ref({})
let lineSeries = ref([])

let keyControle = ref([])

function init() {

    // ############# init unites ###################
    classes.value = []
    unites.value = [{ value: 'all', title: 'Tous' }]

    for (let [key, value] of Object.entries(data_api.value.uniteLabels)) {
        unites.value.push({ value: key, title: value })
    }
    for (let [key, value] of Object.entries(data_api.value.classeLabels)) {
        classes.value.push({ value: key, title: value })
    }
    if (classes.value && classes.value.length > 0) {
        classe.value = classes.value[0].value
    }

    unite.value = 'all'
    // ############# init evaluations Type ###################
    controles.value = []
    if (semestre.value.length > 1) {
        controles.value = Object.values(data_api.value.dataControlesSemestre['all'])
    } else {
        if (data_api.value.dataControlesSemestre[semestre.value]) {
            controles.value = Object.values(data_api.value.dataControlesSemestre[semestre.value].evaluations)
        }
    }

    lineOption.value = {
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
            categories: controles.value.map((ele) => {
                return ele.title
            }),
        },
        yaxis: {
            min: 0,
            max: 20,
            decimalsInFloat: 1, // Ensures 0.5 precision,
            tickAmount: 40, // Controls how many ticks appear

        },
        fill: {
            opacity: 1
        },
    }

}

watch(classe, () => {
    getDataTB4()
})
watch(unite, () => {
    getDataTB4()
})
watch(props, () => {
    data_api.value = props.data_api
    data_api_chart.value = props.data_api_eleve.inscriptionsNotes
    data_api_eleve.value = props.data_api_eleve.inscriptionsNotesTable
    semestre.value = props.semestre

    // #########################   intialisation  ###################
    if (data_api.value) {
        init()
        // #############################################   
        getDataTB4()
    }
})

function getDataTB4() {
    loaded.value = false
    headerTB.value = [{ field: 'alias', title: 'Elève', sort: true }]
    dataTB.value = []
    keyControle.value = []
    eleves.value = []
    eleve.value = null

    Object.values(controles.value).forEach((ele) => {
        keyControle.value.push(ele.value)
        headerTB.value.push({ field: ele.value, title: ele.title, sort: true, cellRenderer: (item) => { return ('<strong>' + item[ele.value] + '</strong>') } })
    })

    if (data_api_eleve.value && classe.value && unite.value) {

        if (Object.values(data_api_eleve.value).length > 0) {
            let data = null
            if (data_api_eleve.value[classe.value][unite.value] && Object.values(data_api_eleve.value[classe.value][unite.value])) {

                data = Object.values(data_api_eleve.value[classe.value][unite.value])
            }
            if (data) {
                data.forEach((ele) => {
                    let $row = { 'alias': ele['alias'] }
                    keyControle.value.forEach((cc) => {
                        if (ele[cc]) {
                            $row[cc] = ele[cc]
                        } else {
                            $row[cc] = '-'
                        }
                    })
                    dataTB.value.push($row)
                })
            }

            // #####################  eleves  ##################
            let elevesKeys = Object.keys(data_api_eleve.value[classe.value]['all'])
            elevesKeys.forEach((ele) => {
                eleves.value.push({ value: ele, title: data_api_eleve.value[classe.value]['all'][ele]['alias'] })
            })

            console.log('dataTB', dataTB.value)
            dataChart()
        }

    }
    setTimeout(() => {
        loaded.value = true
    }, 1000)
}
function dataChart() {
    if (data_api_eleve.value && data_api_chart.value && eleve.value) {
        renderChart.value = false
        lineSeries.value = []
        if (eleve.value == 'all') {
            let $data = Object.values(data_api_chart.value[classe.value][unite.value])
            $data.forEach((ele) => {
                let $row = { 'name': ele['alias'], data: [] }
                keyControle.value.forEach((cc) => {
                    let val = ele[cc] && !isNaN(ele[cc]) ? ele[cc] : 0
                    $row.data.push(val)
                })
                lineSeries.value.push($row)
            })

        } else {
            Object.values(eleve.value).forEach((item) => {
                

                let ele = data_api_eleve.value[classe.value][unite.value][item]
                let $row = { 'name': ele['alias'], data: [] }

                keyControle.value.forEach((cc) => {
                    let val = ele[cc] && !isNaN(ele[cc]) ? ele[cc] : 0
                    $row.data.push(val)
                })

                lineSeries.value.push($row)

            })


        }

        setTimeout(() => {
            renderChart.value = true
        }, 1000)

    } else {
        renderChart.value = false
        lineSeries.value = []
    }

    console.log('lineSeries' , lineSeries.value)
    console.log('lineOption' , lineOption.value)

}
watch(eleve, () => {
    dataChart()
})


</script>