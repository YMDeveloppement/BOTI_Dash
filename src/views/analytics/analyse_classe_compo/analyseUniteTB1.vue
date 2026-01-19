<template>
    <VCard class="mt-10">
        <div class="d-flex align-center justify-space-between pa-2">
            <h3>Analyse Graphique des Moyennes des Groupes </h3>
            <VTooltip location="start"
                text="Représentation des moyennes des groupes selon les matières avec des graphiques comparatifs (barres et araignée) pour une analyse claire des tendances.">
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
                    <!-- <VIcon v-bind="props" size="28" icon="tabler-help">
                      </VIcon> -->

                </template>
            </VTooltip>
        </div>
        <VRow class="justify-end pa-3">
            <VCol cols="4">
                <VSelect v-model="controle" :items="controles" label="Evaluation" />
            </VCol>

        </VRow>
        <div>
            <vue3-datatable v-if="loaded" :sortable="true" :rows="dataTB1" :columns="headerTB1" :pagination="false">
            </vue3-datatable>

        </div>

        <div v-if="renderChart">
            <v-divider class="mt-2" :thickness="4"></v-divider>
            <VueApexCharts height="300" :series="seriesChart" :options="OptionChart" />
        </div>


        <div v-if="renderChart">
            <v-divider class="mt-2" :thickness="4"></v-divider>
            <VRow class="" no-gutters>
                <VCol cols="6" v-for="item in Object.values(seriesChart)" :key="index"
                    style=" border-top: 2px solid #e9e9eb" class="border-e-lg check_radar_t1">
                    <VCard flat class="pa-0">
                        <v-card-text class="pa-1">
                            <VueApexCharts height="400" type="radar" :series="[item]" :options="OptionPie" />
                        </v-card-text>
                        <v-card-actions>
                            <h3 class="labelClasse pb-1 border-b-lg text-center w-100"> {{ item.name }} </h3>
                        </v-card-actions>
                    </VCard>
                </VCol>
            </VRow>
            <v-divider class="mt-2" :thickness="4"></v-divider>
        </div>
    </VCard>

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

let headerTB1 = ref([{ field: 'alias', title: 'Classe' }])
let dataTB1 = ref([])

let listUnite = ref([])

let controles = ref([])
let controle = ref(null)

let semestre = ref()

// chart 1
let seriesChart = ref([])
let OptionChart = ref({})

// chart 2
let seriesAllPie = ref({})
let OptionPie = ref({})
function init() {
    
    // ############# init unites ###################
    listUnite.value = data_api.value.uniteLabels
    // #############################################
    // ############# init evaluations Type ###################
    controles.value = []
    console.log(Array.isArray(semestre.value) && semestre.value.length > 1)
    if (Array.isArray(semestre.value) && semestre.value.length > 1) {
        controles.value = Object.values(data_api.value.dataControlesSemestre['all'])
    } else {
        if(data_api.value.dataControlesSemestre[semestre.value]){
            controles.value = Object.values(data_api.value.dataControlesSemestre[semestre.value].evaluations)
        }
    }

    controles.value.unshift({ value: 'all', title: 'Tous' })
    controle.value = 'all'
}

watch(props, () => {
    
    data_api.value = props.data_api
    semestre.value = props.semestre
    console.log( 'TB1 ' , semestre.value )
    // #########################   intialisation  ###################
    if (data_api.value && semestre.value) {
        console.log( 'TB1 ' , semestre.value , 'getDAta' )
        init()
        // #############################################   
        getDataTB1()
    }
    
})

watch(controle, () => {
    getDataTB1()
})

function getDataTB1() {
    loaded.value = false
    renderChart.value = false

    if (data_api.value) {

        let keyClasses = []
        dataTB1.value = []
        headerTB1.value = [{ field: 'alias', title: 'Classe', sort: true }]

        for (let [key, value] of Object.entries(data_api.value.classeLabels)) {
            keyClasses.push(key)
            headerTB1.value.push({ field: key, title: value, filter: true, sort: true, cellRenderer: (item) => { return ('<strong>' + item[key] + '</strong>') } })
        }
        let chartdata = {}
        for (let [unite, value] of Object.entries(listUnite.value)) {

            let row = { 'alias': value }
            let scores = []

            keyClasses.forEach(cls => {
                let $note = data_api.value.data[unite][cls][controle.value]

                if (!chartdata[cls]) {
                    chartdata[cls] = {
                        data: [$note],
                        name: data_api.value.classeLabels[cls],
                    }

                } else {
                    chartdata[cls].data.push($note)
                }

                !isNaN($note) && $note > 0 ? scores.push($note) : null
                row[cls] = $note ? data_api.value.data[unite][cls][controle.value] : '-'

            })

            // style chip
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

            dataTB1.value.push(row)
        }

        // chart 1
        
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
                categories: Object.values(listUnite.value),
            },
            yaxis: {
                title: {
                }
            },
            fill: {
                opacity: 1
            },
        }

        seriesChart.value = Object.values(chartdata)
        // ############    

        // chart 2

        OptionPie.value = {
            chart: {
                type: 'radar',
                dropShadow: {
                    enabled: true,
                    blur: 1,
                    left: 1,
                    top: 1,
                },
            },
            stroke: {
                width: 2,
                colors: ['#256e08']

            },
            fill: {
                opacity: 0.1,
                colors: ['#256e08']
            },
            markers: {
                size: 5,
                hover: {
                    size: 10
                },
                colors: ['#256e08']

            },
            yaxis: {
                stepSize: 20,
            },
            xaxis: {
                categories: Object.values(listUnite.value),
            },
        }
    }
    setTimeout(() => {
        renderChart.value = true
    }, 500)

    loaded.value = true
}
</script>

<style scoped>
.greenchip {
    text-align: center;
    min-width: 50px !important;
    max-width: max-content !important;
    padding: 2px 3px;
    border-radius: 5px;
    color: #2dcb73;
    background-color: #e9f5ea;
}

.grayChip {
    text-align: center;
    min-width: 50px !important;
    max-width: max-content !important;
    padding: 2px 3px;
    border-radius: 5px;
    color: #353535;
    background-color: #a19f9f;
}

.labelClasse {
    text-align: center;
    color: #256e08;
    /* position: absolute;
    bottom: 15%;
    left: 50%;
    transform: translateX(-50%); */
}
</style>