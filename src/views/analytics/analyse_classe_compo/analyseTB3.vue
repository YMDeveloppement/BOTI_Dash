<template>
    <VCard class="mt-5 pa-3">
        <div class="d-flex align-center justify-space-between pb-6">
            <h3>Évolution des Moyennes des Contrôles par Classe </h3>
            <VTooltip location="start"
                text="Visualisation des moyennes des élèves par matière et par contrôle, avec des indicateurs de progression ou de régression.">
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

        <VRow v-if="loaded" :class="['elevation-5', 'pa-0', 'ma-3', 'cursor-pointer']" justify="center">
            <VCol v-if ="data_api && data_api.classeLabels " class="text-center pa-0 ma-0 " cols="2" v-for="(val, index) in data_api.classeLabels" :key="index">
                <div :class="activeCls == index ? 'text-center activeCls pa-2' : 'text-center pa-2'"
                    @click="() => activeCls = index">
                    <VIcon icon="tabler-certificate"></VIcon>
                    <div>{{ val }}</div>
                </div>
            </VCol>
        </VRow>

        <vue3-datatable v-if="loaded" :sortable="true" :rows="dataTB" :columns="headerTB" :pagination="false">
        </vue3-datatable>

    </VCard>
</template>

<script setup>
import { ref, watch, defineProps } from "vue"
import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";
import VueApexCharts from "vue3-apexcharts";

const props = defineProps(['data_api', 'semestre'])
const loaded = ref(false)
const renderChart = ref(false)

let data_api = ref(null)
let semestre = ref()

let activeCls = ref() // for last table

let headerTB = ref([{ field: 'alias', title: 'Unité' }])
let dataTB = ref([])

let controles = ref([])

let $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
let $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';

function init() {

    controles.value = []

    if (semestre.value.length > 1) {
        controles.value = Object.values(data_api.value.dataControlesSemestre['all'])
    } else {
        if (data_api.value.dataControlesSemestre[semestre.value]) {
            controles.value = Object.values(data_api.value.dataControlesSemestre[semestre.value].evaluations)
        }
    }

    // ################
    if (data_api.value.classeLabels && Object.keys(data_api.value.classeLabels).length > 0) {
        activeCls.value = Object.keys(data_api.value.classeLabels)[0]
    }

}

watch(props, (newVal, oldVal) => {

    data_api.value = props.data_api
    semestre.value = props.semestre

    if (data_api.value && semestre.value) {
        init()
        getDataTB3()
    }

})

function getDataTB3() {
    loaded.value = false

    let keyEval = []
    dataTB.value = []
    headerTB.value = [{ field: 'alias', title: 'Unité', sort: true }]

    Object.values(controles.value).forEach((ele) => {
        keyEval.push(ele.value)
        headerTB.value.push({ field: ele.value, title: ele.title, sort: true, cellRenderer: (item) => { return ('<strong>' + item[ele.value] + '</strong>') } })
    })

    // #############
    for (let [unite, value] of Object.entries(data_api.value.uniteLabels)) {

        let row = { 'alias': value }
        let scores = []

        keyEval.forEach(type => {
            let $note = data_api.value.data[unite][activeCls.value][type]
            !isNaN($note) && $note > 0 ? scores.push($note) : null
            row[type] = $note ? $note : '-'

        })

        let lastKey = null
        for (let [key2, value2] of Object.entries(row)) {
            if (lastKey != null && !isNaN(value2) && value2 > 0) {
                if (value2 > row[lastKey]) {
                    row[key2] = value2 + ' <span class="colorGreen"> ' + $svgIncr + '</span>'
                }
                else {
                    row[key2] = value2 + ' <span class="colorRed"> ' + $svgdecr + '</span>'
                }
            } else {
                row[key2] = value2
            }
            if (key2 != 'alias' && !isNaN(value2)) {
                lastKey = key2;
            }
        }
        dataTB.value.push(row)

    }

    loaded.value = true
}

watch(activeCls, () => {
    getDataTB3()
})
</script>


<style scoped>
.activeCls {
    background-color: #e3ecf7;
    color: #1867c0;
}
</style>