<template>

    <VCard class="ma-0 mb-6 ">
        <h3 class="pa-3 text-start mainTitle ">
            Analyse des notes par classe :
        </h3>
    </VCard>

    <VCard class="ma-0 mt-6 " v-if="filterLoaded">
        <VRow>
            <VCol cols="12">
                <div class="pa-4">
                    <!-- filter -->
                    <VRow justify="end">
                        <VCol v-if="sites.length > 1" cols="2">
                            <VSelect v-model="site" clearable :items="sites" label="Sites" />
                        </VCol>
                        <VCol cols="2">
                            <VSelect v-model="promotion" :items="promotions" label="Promotion" />

                        </VCol>
                        <VCol cols="3">
                            <VSelect v-model="cycle" :items="cycles" label="Cycle" />

                        </VCol>
                        <VCol cols="3">
                            <VSelect v-model="niveau" :items="niveaux" label="Niveaux" />
                        </VCol>
                        <VCol cols="3">
                            <VSelect v-model="semestre" :items="semestres" label="Semestre" />
                        </VCol>
                        <VCol cols="1">
                            <VBtn style="background: #03a9f4 !important;" @click="getData()">
                                <VIcon size="28" icon="tabler-search" />
                            </VBtn>
                        </VCol>
                    </VRow>
                </div>
            </VCol>
        </VRow>
    </VCard>

    <VCard class="mt-5 pa-3" v-if="loader && renderChart">
        <div class="d-flex align-center justify-space-between">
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
            <VCol cols="1">
                <button
                    class="v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated w-100">
                    <download-excel :name="`Analyse Graphique des Moyennes des Groupes ${formattedDate}`"
                        :data="dataExcel1" :fields="exportTB1fields">
                        <VIcon size="28" icon="tabler-file-spreadsheet" />
                    </download-excel>
                </button>
            </VCol>
        </VRow>

        <div v-if="loader && renderChart">
            <vue3-datatable :sortable="true" v-if="loader && renderChart" :rows="dataTB1" :columns="headerTB1"
                :pagination="false">
            </vue3-datatable>
        </div>

        <v-divider class="mt-2" :thickness="4"></v-divider>

        <div v-if="renderChart && loader">
            <VueApexCharts ref="my-input" v-if="renderChart && loader" height="300" :series="seriesControle"
                :options="chartControle" />
        </div>
        <v-divider :thickness="4"></v-divider>

        <div v-if="renderChart && loader">
            <VRow class="" no-gutters>
                <VCol cols="4" v-for="(item, index) in Object.values(dataTableUnite.classeLabels)" :key="index"
                    style="height: 400px; border-top: 2px solid #e9e9eb" class="border-e-lg check_radar_t1">
                    <VueApexCharts height="350" type="radar" :series="[seriesControle[index]]"
                        :options="chartOptionsRadarT1" />
                    <h3 class="labelClasse mt-6"> {{ item }} </h3>
                </VCol>
            </VRow>
        </div>
    </VCard>
    <VCard v-else class="mt-4 pa-4 text-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </VCard>

    <!-- table 2 -->
    <VCard class="mt-5 pa-3">
        <VRow class="justify-end pa-3">
            <VCol cols="4">
                <VSelect :items="unitesFilter" v-model="unite" label="Unite" />
            </VCol>
            <VCol cols="1">
                <button
                    class="v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated w-100">
                    <download-excel name="Comparatif des moyennes des groupes par type de contrôle" :data="dataTB2"
                        :fields="exportTB2fields">
                        <VIcon size="28" icon="tabler-file-spreadsheet" />
                    </download-excel>
                </button>
            </VCol>
        </VRow>

        <div v-if="loader && renderTb2">
            <vue3-datatable :sortable="true" id="tb2" v-if="loader && renderTb2" :rows="dataTB2" :columns="headerTB2"
                pageSize="100" :pagination="true">
            </vue3-datatable>
        </div>


        <v-divider class="mt-3" :thickness="4"></v-divider>

        <div v-if="renderChart2 && loader">
            <VueApexCharts v-if="renderChart2 && loader" height="300" :series="chartSeriesT2"
                :options="chartOptionsT2" />
        </div>

    </VCard>
    <!-- table 3 -->

    <VCard class="mt-5 pa-3">
        <div class="d-flex align-center justify-space-between pb-6">
            <h3>Suivi des Moyennes et Répartition des Scores </h3>
            <VTooltip location="start"
                text="Aperçu des notes maximales, minimales et moyennes par classe, avec une visualisation du pourcentage d’élèves sous les différents seuils de performance.">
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
            <VCol cols="3">
                <VSelect :items="unitesFilter" v-model="uniteScore" label="Unite" />
            </VCol>
            <VCol cols="3">
                <VSelect v-model="controleScore" :items="controlesScr" label="Evaluation" />
            </VCol>
            <VCol cols="3" class="d-flex align-center gap-1">
                <VSelect v-model="scoreSelected" :items="allScores" label="Scores" />
                <button @click="() => showNmbrs = !showNmbrs">
                    <VIcon size="28" class="rounded-lg" icon="tabler-dots" />
                </button>
            </VCol>
            <VCol cols="1">
                <v-avatar class="elevation-5 cursor-pointer" @click="getScoreTable">
                    <VIcon color="#28c76f" icon="tabler-refresh"></VIcon>
                </v-avatar>
            </VCol>
        </VRow>

        <div style="position: relative; overflow: visible;">

            <VCard v-if="showNmbrs" style="width:400px ; position: absolute; right: 0px ; top:0px ; z-index: 20000;"
                class="d-flex ">
                <v-container class="pa-3" style=" border-right: 2px solid #eeeeee ;">
                    <v-row v-for="item in allScores" class="pr-4">
                        <v-col cols="8">
                            {{ item }}
                        </v-col>
                        <v-col cols="4">
                            <span class="cursor-pointer" style="color:crimson" :data-value="item"
                                @click="deleteNbr">x</span>
                        </v-col>
                    </v-row>
                </v-container>
                <v-container class="pa-3">
                    <div class="d-flex align-center justify-end ">
                        <v-icon icon="tabler-xbox-x" size="30" class="pa-2"
                            @click="() => showNmbrs = !showNmbrs"></v-icon>
                    </div>
                    <v-sheet border="info md" class="pa-1" min-height="30px" width="100%" rounded>
                        <v-row justify="center" style="margin-top: 1px; padding: 1px;">
                            <v-col v-for="val in numberSelected" :key="n" cols="auto" class="px-1 py-1">
                                {{ val }}
                            </v-col>
                        </v-row>
                    </v-sheet>
                    <v-row justify="center" class="gap-1 pt-4">
                        <v-col v-for="n in numbers" :key="n" cols="auto" class="pa-1">
                            <button>
                                <v-card v-if="n > 0"
                                    :class="['d-flex justify-center align-center ', `elevation-2`, 'pa-1']"
                                    style="min-width: 30px;" :data-value="n" @click="addNbr">
                                    {{ n }}
                                </v-card>
                            </button>
                        </v-col>
                    </v-row>
                    <div class="pt-4 d-flex align-center justify-center">
                        <VBtn @click="addScore">Ajouter</VBtn>
                    </div>
                </v-container>

            </VCard>
        </div>
        <VTable v-if="loader" class="text-no-wrap invoice-list-table "
            style="width: 100% ; border:1px #f3f3f3 solid ; background-color: whitesmoke !important;" fixed-header
            height="max-content">
            <thead class="text-uppercase">
                <tr class="font-weight-black">
                    <th v-for="label in headerTableScore" style="color:white ;background-color:#00cbe3;">{{ label }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, rowIndex) in dataTableScore" :key="rowIndex">
                    <td v-for="(val, index) in row" :key="index">
                        <span class="text-subtitle-1 text-center font-weight-black" style="color:black !important"
                            v-html="val"></span>
                    </td>
                </tr>
            </tbody>
        </VTable>
        <div>
            <div v-if="renderChart3 === true && seriesT3.length > 0">
                <VueApexCharts v-if="renderChart3" height="300" :series="seriesT3" :options="optionT3" />
            </div>
        </div>
    </VCard>
    <!-- table 4 -->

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

                    <!-- <VIcon v-bind="props" size="28" icon="tabler-help">

                    </VIcon> -->

                </template>
            </VTooltip>
        </div>
        <VRow class="justify-end pa-3">
            <VCol cols="5" class="d-none">
                <VSelect v-model="typeEval" :items="typeEvals" label="Type evaluation" />
            </VCol>
        </VRow>
        <!-- classes Tabs -->
        <v-sheet>
            <VRow :class="['elevation-5', 'pa-0', 'ma-3', 'cursor-pointer']" justify="center">
                <VCol class="text-center pa-0 ma-0 " cols="2" v-for="(val, index) in dataTableUnite.classeLabels"
                    :key="index">
                    <div :class="activeCls == index ? 'text-center activeCls pa-2' : 'text-center pa-2'"
                        @click="() => activeCls = index">
                        <VIcon icon="tabler-certificate"></VIcon>
                        <div>{{ val }}</div>
                    </div>
                </VCol>
            </VRow>

            <div v-if="renderTB3">
                <vue3-datatable v-if="renderTB3" id="tb3" :sortable="true" :loading="!renderTB3" :rows="dataTB3"
                    :columns="headerTB3" pageSize="100" :pagination="true">
                    <template #chart="data">
                        <div style="width: 200px">
                            <VueApexCharts height="30" type="line" :options="small_chart_opt"
                                :series="data.value.chart"></VueApexCharts>
                        </div>
                    </template>
                </vue3-datatable>
            </div>
            <VRow v-if="false" class="pt-4" justify="end">
                <VCol cols="3">
                    <VSelect :items="[{ 'value': 'all', 'title': 'Tous' }, ...unitesFilter]" v-model="uniteChart"
                        multiple label="Unite" />
                </VCol>
            </VRow>
            <div v-if="renderLineUnite && lineCCUnite.length > 0 && false">
                <VueApexCharts v-if="renderLineUnite && lineCCUnite.length > 0" height="800" :series="lineCCUnite"
                    :options="lineOptionUn" />
            </div>
        </v-sheet>
    </VCard>

    <VCard v-if="loader && loadedTB4" class="mt-5 pa-3">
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
        <VRow class="justify-end pa-3">
            <VCol cols="3" class="d-flex align-center gap-1">
                <VSelect v-model="classeSelected" :items="classesSelected" label="Classe" />
            </VCol>
            <VCol cols="3">
                <VSelect :items="[{ value: 'all', title: 'Tous' }, ...unitesFilter]" v-model="uniteTBEleve"
                    label="Unite" />
            </VCol>
        </VRow>
        <vue3-datatable v-if="loadedTB4" classe="tb4" :sortable="true" :rows="dataTB4" :columns="headerTB4"
            pageSize="100" :pagination="false">
        </vue3-datatable>
        <div v-if="loadedTB4 && loader" class="mt-3">
            <VRow class="justify-end pa-3">
                <VCol cols="3" class="d-flex align-center gap-1">
                    <VSelect v-model="eleveSelected" :items="[{ 'title': 'Tous', 'value': 'all' }, ...eleves]"
                        label="Eleve" multiple />
                </VCol>
            </VRow>
            <div v-if="lineDataElv.length > 0 && renderLinechart" id="chart">
                <VueApexCharts v-if="lineDataElv.length > 0 && renderLinechart" height="800" :series="lineDataElv"
                    :options="lineOption" />
            </div>

            <div v-if="lineDataElv.length < 1">
                <h4 class="text-center pa-4"> Choisir un élève ou tous les élèves </h4>
            </div>

        </div>
    </VCard>

    <VCard v-else class="mt-4 pa-4 text-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </VCard>

    <!-- new chart 4 -->
    <!-- <div v-if="energie">
        <VueApexCharts v-if="energie" height="300" :series="lineDataElv" :options="chartOptionsT2" />
    </div>
    <VBtn @click="() => energie = !energie"></VBtn> -->
</template>

<script setup>

import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch, useTemplateRef } from "vue"
import { useRouter } from "vue-router"
import VueApexCharts from "vue3-apexcharts"

import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";
import { computed } from "vue";
import { shift } from "@floating-ui/dom";

const today = new Date();
const formattedDate = today.getFullYear() + '/' + (today.getMonth() + 1).toString().padStart(2, '0') + '/' + today.getDate().toString().padStart(2, '0');

// ########################### filter ##########################
const chartColors = [
    "#FF5733", "#33FF57", "#3357FF", "#FF33A1", "#A133FF",
    "#33FFF6", "#FF8C33", "#8C33FF", "#33FFA1", "#A1FF33",
    "#FF3333", "#33A1FF", "#FF5733", "#5733FF", "#FFC300",
    "#C70039", "#900C3F", "#581845", "#1ABC9C", "#2ECC71"
];

let $svgIncr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 9l-4 -4" /><path d="M8 9l4 -4" /></svg>';
let $svgdecr = '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-arrow-narrow-down"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M16 15l-4 4" /><path d="M8 15l4 4" /></svg>';
let sites = ref([])
let site = ref(null)

let promotions = ref([])
let promotion = ref(null)

let cycles = ref([])
let cycle = ref(null)

let semestres = ref([{ 'value': 1, 'title': 'Semestre 1' }, { 'value': 2, 'title': 'Semestre 2' }])
let semestre = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let controles = ref([])
let controlesScr = ref([])
let controle = ref(null)
let controleScore = ref(null)
let uniteScore = ref(null)

let filterLoaded = ref(false)

let loader = ref(false)

let typeEvals = ref([{ 'title': 'CC', 'value': '1_' }, { 'title': 'AI', 'value': '2_' }])
let typeEval = ref('1_')

let renderTB4 = ref(true)
let uniteChart = ref("all")
let classesSelected = ref([])
let classeSelected = ref(null)

const small_chart_opt = computed(() => {
    let option = {
        chart: { sparkline: { enabled: true } },
        stroke: { curve: 'smooth', width: 2 },
        markers: { size: [4, 7], strokeWidth: 0 },
        colors: ['#ffb61b'],
        grid: { padding: { top: 5, bottom: 5 } },
        tooltip: {
            x: { show: false },
            y: {
                title: {
                    formatter: () => {
                        return '';
                    },
                },
            },
        },
    };
    return option;
});


let getSite = async () => {
    axiosIns
        .get("/getSites")
        .then(res => {
            sites.value = res.data.sites
        })
        .catch(err => {
            console.log(err)
        })
}
let getPromotions = async () => {
    axiosIns
        .get("/getPromotions")
        .then(res => {
            promotions.value = res.data.promotions
            promotion.value = res.data.promo_actuelle
        })
        .catch(err => {
            console.log(err)
        })
}

let getCycle = async () => {
    axiosIns
        .get("/getCyclePro")
        .then(res => {
            cycles.value = res.data.cycles
            cycle.value = cycles.value[0].value
        })
        .catch(err => {
            console.log(err)
        })
}

watch(
    async () => cycle.value,
    async (first, second) => {
        if (first && second && first != second) {
            let link = "/filterNiveau?cycle=" + cycle.value
            await axiosIns
                .get(link)
                .then(res => {
                    niveaux.value = res.data.niveaux
                    niveau.value = niveaux.value[0].value
                })
                .catch(err => {
                    console.log(err)
                })
        }
    },
)

// #####################################################
onMounted(() => {
    // if (localStorage.getItem("allScores") !== null) {
    //     allScores.value = JSON.parse(localStorage.getItem("allScores"))
    // }else{
    //     allScores.value = ['5,10,16']
    //     scoreSelected.value  = '5,10,16'
    //     localStorage.setItem("allScores", JSON.stringify(allScores.value));
    // }
    filterLoaded.value = false
    getSite()
    getCycle()
    getPromotions()
    filterLoaded.value = true

    loader.value = false
    classe_note_unite()
    loader.value = true
})


// ####################################################
let aliasControlles = ref([])
let eleves = ref([])
let eleveSelected = ref([])

let pageSizeOptions = ref([100])
// ####################### Data ##############################
let showNmbrs = ref(false)

let dataTableUnite = ref([])
let dataNotes = ref([])
let unites = ref([])
let unitesFilter = ref([])
let unite = ref(null)

let dataTable2 = ref([])

let chartOptionsRadarT1 = ref({})
let chartControle = ref({})
let seriesControle = ref([])

let renderChart = ref(false)

let activeCls = ref() // for last table
let headerT3 = ref([]) // for last table
let exportTB1fields = ref({ 'Classe': 'alias' })
let dataTB1 = ref([])
let dataExcel1 = ref([])
let headerTB1 = ref([{ field: 'alias', title: 'Classe' }])
const numbers = ref([...Array(20)].map((_, i) => i + 1));
function classe_note_unite() {
    loader.value = false
    axiosIns
        .get("/classe_note_unite", {
            params: {
                site: site.value,
                niveau: niveau.value,
                semestre: semestre.value,
                promotion: promotion.value,
            },
        })
        .then(res => {
            loader.value = false
            dataTB1.value = []
            headerTB1.value = []
            dataNotes.value = []
            if (semestre.value == null) {
                semestre.value = res.data.semestre
            }
            dataTableUnite.value = res.data.dataTableUnite
            // ################################# first Table #################################
            unites.value = res.data.dataTableUnite.uniteLabels
            dataNotes.value = res.data.arrayNote

            // ###############################################################################

            controles.value = res.data.dataControles
            Object.values(res.data.dataControles).forEach(function (val) {
                if (val.value != 'all') {
                    aliasControlles.value.push(val.title)
                }
            })

            controlesScr.value = [...res.data.dataControles]
            // controlesScr.value.shift()
            controle.value = controles.value[0].value
            controleScore.value = '1_0'

            unitesFilter.value = Object.entries(unites.value).map(([index, ele] = value) => {
                return { 'value': index, 'title': ele }
            })

            unite.value = Object.keys(unites.value)[0]
            uniteScore.value = Object.keys(unites.value)[0]

            chartOptionsRadarT1.value = {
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
                    categories: Object.values(unites.value),
                },
            }
            headerTB1.value = [{ field: 'alias', title: 'Classe', sort: true }]
            for (let [key, value] of Object.entries(dataTableUnite.value.classeLabels)) {
                headerTB1.value.push({ field: value.toLowerCase().replace(' ', '_'), title: value, filter: true, sort: true, cellRenderer: (item) => { return ('<strong>' + item[value.toLowerCase().replace(' ', '_')] + '</strong>') } })
                exportTB1fields.value[value] = value.toLowerCase().replace(' ', '_')
            }

            getDataTB1()


            activeCls.value = Object.keys(dataTableUnite.value.classeLabels)[0]
            headerT3.value = controles.value.filter((ele) => { return ele.value.includes(typeEval.value) == true ? ele.title : false })
            headerT3.value = controles.value
            headerTB2.value = [{ field: 'alias', title: 'Type de contrôle ', html: true, filter: true, sort: true }]
            controle.value = controles.value[0].value

            getScoreTable()
            getTb2()
            fnTB3()
            classesSelected.value = []
            dataclassesTB4.value = []
            headerTB4.value = [{ field: 'alias', title: 'Eleve', sort: true }]
            getEleveClasse()

            renderChart.value = true
            loader.value = true

        })
    loader.value = true

}
function getData() {
    loader.value = false
    classe_note_unite()
    loader.value = true
}
// if(dataTableUnite.value.length < 1){
//     window.location.reload();
// }
let renderChart2 = ref(false)
let chartOptionsT2 = ref({})
let chartSeriesT2 = ref([])

let exportTB2fields = ref({ 'Type de contrôle': 'alias' })
let dataTB2 = ref([])
let headerTB2 = ref([{ field: 'alias', title: 'Type de contrôle', sort: true }])
let renderTb2 = ref(false)
function getTb2() {
    renderTb2.value = false
    chartSeriesT2.value = []
    let dataTB = []

    if (headerTB2.value.length < 2) {
        headerTB2.value = [{ field: 'alias', title: 'Type de contrôle', filter: true }]
        exportTB2fields.value = [{ 'Type de contrôle': 'alias' }]
        for (let [key, value] of Object.entries(dataTableUnite.value.classeLabels)) {
            headerTB2.value.push({ field: value.toLowerCase().replace(' ', '_'), title: value, sort: true, filter: true, cellRenderer: (item) => { return ('<strong> ' + item[value.toLowerCase().replace(' ', '_')] + ' </strong>') } })
            exportTB2fields.value[value] = value.toLowerCase().replace(' ', '_')
        }
    }

    renderChart2.value = false
    controles.value.forEach((ele, index) => {
        if (index != 0) {
            let $row = [ele.title]
            Object.keys(dataTableUnite.value.classeLabels).forEach((item) => {
                $row.push(dataTableUnite.value.data[unite.value][item][ele.value])
            })
            dataTB.push($row)
        }
    })

    dataTB.forEach((ele) => {
        chartSeriesT2.value.push({
            'name': ele[0],
            'data': (ele.filter((item, idx) => { return idx > 0 })).map((val) => { return !isNaN(val) ? val : 0 })
        })
    })


    dataTable2.value = dataTB

    dataTB2.value = []
    dataTable2.value.forEach((ele, idx) => {
        let row = { alias: controles.value[idx + 1].title }
        let scores = []
        headerTB2.value.forEach((item, index) => {
            if (index > 0) {
                scores.push((isNaN(ele[index]) ? 0 : parseFloat(ele[index])))
                row[item.field] = (isNaN(ele[index]) || ele[index] == 0 ? '-' : parseFloat(ele[index]))
            }
        })
        // let scores = Object.values(row)
        for (let [key, value] of Object.entries(row)) {
            // if (value > 0) {
            if (Math.max(...scores) == value) {
                row[key] = '<div class="greenchip"> ' + value + ' </div>'
            }
            if (Math.min(...scores) == value) {
                row[key] = '<div class="redchip"> ' + value + ' </div>'
            }
            // }
        }

        dataTB2.value.push(row)
    })



    chartOptionsT2.value = {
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
            categories: Object.values(dataTableUnite.value.classeLabels),
        },
        yaxis: {
            title: {
            }
        },
        fill: {
            opacity: 1
        },
    }

    renderChart2.value = true
    renderTb2.value = true

}

watch(unite, (newVa, oldVal) => {
    getTb2()
})

watch(controle, () => {
    getDataTB1()
})
function getDataTB1() {
    renderChart.value = false
    exportTB1fields.value = { 'Classe': 'alias' }
    dataTB1.value = []
    seriesControle.value = []
    chartControle.value = {}
    dataExcel1.value = []
    headerTB1.value = [{ field: 'alias', title: 'Classe', sort: true }]
    for (let [key, value] of Object.entries(dataTableUnite.value.classeLabels)) {
        headerTB1.value.push({ field: value.toLowerCase().replace(' ', '_'), title: value, filter: true, sort: true, cellRenderer: (item) => { return ('<strong>' + item[value.toLowerCase().replace(' ', '_')] + '</strong>') } })
        exportTB1fields.value[value] = value.toLowerCase().replace(' ', '_')
    }
    chartControle.value = {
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
            categories: Object.values(unites.value),
        },
        yaxis: {
            title: {
            }
        },
        fill: {
            opacity: 1
        },
    }
    Object.keys(dataTableUnite.value.classeLabels).forEach((ele, index) => {

        let items = {
            'name': dataTableUnite.value.classeLabels[ele],
            'data': [],
        }

        Object.values(dataTableUnite.value.data).forEach((item, idx) => {
            items.data.push(!isNaN(item[ele][controle.value]) ? item[ele][controle.value] : 0)
        })
        seriesControle.value.push(items)
    })
    let rowTB1 = []
    let rowExcel = []

    for (let [keyUnite, valueUnite] of Object.entries(dataTableUnite.value.data)) {
        rowTB1 = { 'alias': unites.value[keyUnite] }
        rowExcel = { 'alias': unites.value[keyUnite] }
        let scores = []

        for (let [classKey, classvalue] of Object.entries(valueUnite)) {
            scores.push(classvalue[controle.value])
            // rowTB1[dataTableUnite.value.classeLabels[classKey].toLowerCase().replace(' ', '_')] = classvalue[controle.value] > 0 ? classvalue[controle.value] : '-'
            // rowExcel[dataTableUnite.value.classeLabels[classKey].toLowerCase().replace(' ', '_')] =  classvalue[controle.value] : '-'
            rowTB1[dataTableUnite.value.classeLabels[classKey].toLowerCase().replace(' ', '_')] = classvalue[controle.value]
            rowExcel[dataTableUnite.value.classeLabels[classKey].toLowerCase().replace(' ', '_')] = classvalue[controle.value]
        }
        for (let [key, val] of Object.entries(rowTB1)) {
            // if(key != 'alias'){
            //     rowTB1[key] = '<div class="graychip"> ' + val + ' </div>'
            // }
            if (!isNaN(val) && val > 0 && val != '-') {
                if (Math.max(...scores) == val) {
                    rowTB1[key] = '<div class="greenchip"> ' + val + ' </div>'
                }
                if (Math.min(...scores) == val) {
                    rowTB1[key] = '<div class="redchip"> ' + val + ' </div>'
                }

                if (val == 0) {
                    rowTB1[key] = '-'
                }

            }
        }
        dataTB1.value.push(rowTB1)
        dataExcel1.value.push(rowExcel)
    }

    renderChart.value = true
}

let exportTB3fields = ref({ 'Type de contrôle': 'alias' })
let dataTB3 = ref([])
let headerTB3 = ref([{ field: 'alias', title: 'Unité', filter: true }])
let renderTB3 = ref(true)

// watch(typeEval, () => {
//     renderTB3.value = false
//     // headerT3.value = controles.value.filter((ele) => { return ele.value.includes(typeEval.value) == true ? ele.title : false })
//     headerT3.value = controles.value
//     headerTB3.value = [{ field: 'alias', title: 'Unité', filter: true, sort: true }]
//     catOpt.value = []
//     headerT3.value.forEach((ele) => {
//         catOpt.value.push(ele.title)
//         headerTB3.value.push({ field: ele.value, title: ele.title, filter: true, type: 'integer', sort: true, cellRenderer: (item) => { return ('<strong>' + item[ele.value] + '</strong>') } })
//     })
//     lineOptionUn.value = {
//         chart: {

//             type: 'line',
//             zoom: {
//                 enabled: false
//             }
//         },
//         dataLabels: {
//             enabled: false
//         },
//         stroke: {
//             curve: 'straight'
//         },
//         title: {
//             align: 'left'
//         },
//         grid: {
//             row: {
//                 colors: ['#f3f3f3', 'transparent'], // takes an array which will be repeated on columns
//                 opacity: 0.5
//             },
//         },
//         xaxis: {
//             categories: catOpt.value,
//         },
//         yaxis: {
//             min: 0,
//             max: 20,
//             decimalsInFloat: 1, // Ensures 0.5 precision,
//             tickAmount: 40, // Controls how many ticks appear

//         }
//     }
//     // headerTB3.value.push({ field: 'chart', title: 'Graph', sort: true })
//     fnTB3()
//     renderTB3.value = true

// })

watch(activeCls, () => {
    fnTB3()
})

function fnTB3() {
    headerT3.value = controles.value
    headerTB3.value = [{ field: 'alias', title: 'Unité', filter: true, sort: true }]
    headerT3.value.forEach((ele) => {
        if (ele.value != 'all') {
            headerTB3.value.push({ field: ele.value, title: ele.title, sort: true, cellRenderer: (item) => { return ('<strong>' + item[ele.value] + '</strong>') } })
        }
    })

    dataTB3.value = []
    let row = {}
    let chartDT = []
    for (const [key, value] of Object.entries(dataTableUnite.value.data)) {
        row = { 'alias': unites.value[key] }
        let checkScore = []
        chartDT = []
        headerTB3.value.forEach((item, index) => {
            if (index > 0) {
                chartDT.push(isNaN(value[activeCls.value][item.field]) ? 0 : value[activeCls.value][item.field])
                row[item.field] = value[activeCls.value][item.field] > 0 ? value[activeCls.value][item.field] : '-'
                if (value[activeCls.value][item.field] > 0) {
                    checkScore.push(isNaN(value[activeCls.value][item.field]) ? 0 : value[activeCls.value][item.field])
                }
            }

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
        dataTB3.value.push(row)
    }
    changeUntCC()
}

let allScores = ref([])
let scoreSelected = ref(null)
let numberSelected = ref([])

function addScore() {
    let exist = false
    allScores.value.forEach((ele, index) => {
        if (ele == numberSelected.value.join()) {
            exist = true
        }
    })
    if (!exist) {
        allScores.value.push(numberSelected.value.join())
        localStorage.setItem("allScores", JSON.stringify(allScores.value));

    }
    scoreSelected.value = numberSelected.value.join()
    numberSelected.value = []
    showNmbrs.value = false
}

function addNbr(event) {
    let nbr = event.target.dataset.value
    let index = numberSelected.value.indexOf(nbr)
    if (index < 0) {
        numberSelected.value.push(nbr)
    } else {
        numberSelected.value.splice(index, 1)
    }
}
function deleteNbr(event) {
    let nbr = event.target.dataset.value
    let index = allScores.value.indexOf(nbr)
    if (index >= 0) {
        allScores.value.splice(index, 1)
        localStorage.setItem("allScores", JSON.stringify(allScores.value));

    }
}

let dataTableScore = ref([])
let headerTableScore = ref(['Classe', 'Max', 'Min', 'Moy'])
let seriesT3 = ref([])
let optionT3 = ref({})
let renderChart3 = ref(false)

const input = useTemplateRef('my-input')

function getScoreTable() {
    if (localStorage.getItem("allScores") !== null) {
        allScores.value = JSON.parse(localStorage.getItem("allScores"))
        if (scoreSelected.value == null) {
            scoreSelected.value = '5,10,16'

        }
    } else {
        allScores.value = ['5,10,16']
        scoreSelected.value = '5,10,16'
        localStorage.setItem("allScores", JSON.stringify(allScores.value));
    }
    // example of series in another format

    dataTableScore.value = []
    renderChart3.value = false
    seriesT3.value = []
    optionT3.value = {}
    let brutScore = []
    // ###############
    headerTableScore.value = ['Classe', 'Max', 'Min', 'Moy']
    let dataAll = {}
    let notesforchart = {}
    let notes = []
    let classesName = []
    let countFooter = {}
    let totalFooter = {}
    let classeCount = 0
    let eleveCount = 0

    Object.keys(dataTableUnite.value.classeLabels).forEach((ele, idx) => {
        classeCount++;
        notes = Object.values(dataNotes.value[uniteScore.value][controleScore.value][ele])
        classesName.push(dataTableUnite.value.classeLabels[ele])
        eleveCount += notes.length;
        let sc = [dataTableUnite.value.classeLabels[ele] + ' <small class="pl-2 colorCiel">(' + notes.length + ' élèves)</small>', (notes.length > 0 ? Math.max(...notes).toFixed(2) : "--"), (notes.length > 0 ? Math.min(...notes).toFixed(2) : '--'), dataTableUnite.value.data[uniteScore.value][ele][controleScore.value]]
        let scores = scoreSelected.value.split(',')
        let prc = 0


        dataAll[ele] = []

        scores.forEach((scoresItem, index) => {
            let alias = 'M<' + scoresItem
            if (!notesforchart.hasOwnProperty(alias)) {
                notesforchart[alias] = []
            }
            if (idx == 0) {
                if (!totalFooter.hasOwnProperty(alias)) {
                    countFooter[alias] = 0
                    totalFooter[alias] = 0


                }
                headerTableScore.value.push('M < ' + scoresItem)
            }

            let v1 = []
            if (index == 0) {
                v1 = notes.filter((item) => {
                    return scoresItem >= parseFloat(item)
                })
            }
            else {
                v1 = notes.filter((item) => {
                    return ((parseFloat(item) <= scoresItem) && (parseFloat(item) > scoreSelected.value.split(',')[index - 1]))
                })
            }

            prc = (v1.length > 0 ? (v1.length / notes.length).toFixed(2) * 100 : 0)

            totalFooter[alias] = totalFooter[alias] + prc
            countFooter[alias] = countFooter[alias] + v1.length

            notesforchart[alias].push(v1.length)
            dataAll[ele].push(prc)

            sc.push(v1.length + ' <small class="pl-2 colorCiel">' + (v1.length > 0 ? Math.floor((v1.length / notes.length) * 100) : 0) + ' % </small>')

        })

        let lastV = notes.filter((item) => {
            return parseFloat(item) > scores[scores.length - 1]
        })

        if (!notesforchart.hasOwnProperty('M>' + scores[scores.length - 1])) {
            notesforchart['M>' + scores[scores.length - 1]] = []
        }
        notesforchart['M>' + scores[scores.length - 1]].push(lastV.length)

        if (idx == 0) {
            headerTableScore.value.push('M > ' + scores[scores.length - 1])
            totalFooter['M>' + scores[scores.length - 1]] = 0
            countFooter['M>' + scores[scores.length - 1]] = 0
        }

        prc = (lastV.length > 0 ? (lastV.length / notes.length).toFixed(2) * 100 : 0)

        totalFooter['M>' + scores[scores.length - 1]] = totalFooter['M>' + scores[scores.length - 1]] + lastV.length
        countFooter['M>' + scores[scores.length - 1]] = countFooter['M>' + scores[scores.length - 1]] + lastV.length

        sc.push(lastV.length + ' <small class="pl-2 colorCiel">' + (lastV.length > 0 ? Math.floor((lastV.length / notes.length) * 100) : 0) + ' % </small>')


        dataTableScore.value.push(sc)
    })

    //########### testing ###########
    //######################


    let totalLigne = ['Total ' + '<small class="pl-2 colorCiel">(' + eleveCount + ' élèves)</small>', '', '', '',]


    for (let [key, ele] of Object.entries(totalFooter)) {
        totalLigne.push(parseFloat(countFooter[key]).toFixed(2) + ' ' + '<small class="pl-2 colorCiel">' + parseFloat((countFooter[key] / eleveCount) * 100).toFixed(2) + ' % </small>')
    }
    let seriesTest = [];

    for (let [key, ele] of Object.entries(notesforchart)) {
        seriesTest.push({ 'name': key, 'data': ele })
    }

    dataTableScore.value.push(totalLigne)


    // ########################################################

    let len = Object.values(dataAll)
    let serie = null
    let tags = headerTableScore.value.slice(4)
    for (let i = 0; i < len[0].length; i++) {
        serie = { "name": tags[i], 'data': [] };
        let x = null
        for (let j = 0; j < len.length; j++) {
            x = len[j][i]
            serie.data.push(parseFloat(x).toFixed(2))
        }
        seriesT3.value.push(serie)
    }
    seriesT3.value = seriesTest
    optionT3.value = {
        chart: {
            type: 'bar',
            height: 350,
            stacked: true,
            stackType: '100%'
        },
        plotOptions: {
            bar: {
                columnWidth: '30%',
            },
        },
        responsive: [{
            breakpoint: 480,
            options: {
                legend: {
                    position: 'bottom',
                    offsetX: -10,
                    offsetY: 0

                }
            }
        }],
        xaxis: {
            categories: Object.values(dataTableUnite.value.classeLabels)
        },
        fill: {
            opacity: 1
        },
        legend: {
            position: 'right',
            offsetX: 0,
            offsetY: 50
        },
        tooltip: {
            y: {
                formatter: function (val, { series, seriesIndex, dataPointIndex, w }) {
                    return "total des notes est :  " + val
                },
            },
        }

    }
    rendering()
}
function rendering() {
    // input.value.updateOptions({
    //     series: seriesT3.value,
    //     xaxis: {
    //         position: 'top'
    //     }
    // })
    // input.value.hideSeries("M < 5")
    renderChart3.value = false
    setTimeout(() => {
        renderChart3.value = true
    }, 2000)


}
let headerTB4 = ref([{ field: 'alias', title: 'Eleve', sort: true }])
let dataTB4 = ref([])
let loadedTB4 = ref(false)
let uniteTBEleve = ref('all')

let dataclassesChart = ref([])
let dataclassesTB4 = ref([])
async function getEleveClasse() {


    if (classesSelected.value.length === 0) {
        for (const [index, element] of Object.entries(dataTableUnite.value.classeLabels)) {
            classesSelected.value.push({ 'title': element, 'value': index })
        }
        classeSelected.value = classesSelected.value[0].value
    }

    loadedTB4.value = false
    // ########################################################################

    let header = []
    if (headerTB4.value.length == 1) {
        controles.value.forEach((ele) => {
            if (ele.value != 'all') {
                header.push({ field: ele.value, title: ele.title, sort: true, cellRenderer: (item) => { return ('<strong>' + item[ele.value] + '</strong>') } })
            }
        });
        headerTB4.value.push(...header)
    }

    if (dataclassesTB4.value.length < 1) {
        await axiosIns.get("/getNoteEleveClasse", {
            params: {
                site: site.value,
                niveau: niveau.value,
                semestre: semestre.value,
                promotion: promotion.value,
            },
        })
            .then(res => {
                dataclassesChart.value = res.data.inscriptionsNotes
                dataclassesTB4.value = res.data.inscriptionsNotesTable
                dataTB4.value = Object.values(dataclassesTB4.value[classeSelected.value]['all'])

            })
            .finally(() => {
            })
    } else {
        dataTB4.value = Object.values(dataclassesTB4.value[classeSelected.value][uniteTBEleve.value])
    }

    eleves.value = []
    eleveSelected.value = []
    let elevesKeys = Object.keys(dataclassesTB4.value[classeSelected.value]['all'])
    elevesKeys.forEach((ele) => {
        elevesKeysVal.value[ele] = dataclassesTB4.value[classeSelected.value]['all'][ele]['alias']
        eleves.value.push({ value: ele, title: dataclassesTB4.value[classeSelected.value]['all'][ele]['alias'] })
    })

    loadedTB4.value = true
}
let lineDataElv = ref([])

// let lineOption = ref({


//     chart: {

//         type: 'line',
//         zoom: {
//             enabled: false
//         }
//     },
//     dataLabels: {
//         enabled: false
//     },
//     stroke: {
//         curve: 'straight'
//     },
//     title: {
//         align: 'left'
//     },
//     grid: {
//         row: {
//             colors: ['#f3f3f3', 'transparent'], // takes an array which will be repeated on columns
//             opacity: 0.5
//         },
//     },
//     xaxis: {
//         categories: ['CC1', 'CC2', 'CC3', 'CC4'],
//     },
//     yaxis: {
//         min: 0,
//         max: 20,
//         decimalsInFloat: 1, // Ensures 0.5 precision,
//         tickAmount: 40, // Controls how many ticks appear

//     }
// },

let lineOption = ref(
    {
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
            categories: aliasControlles.value,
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
    },
)

let catOpt = ref(['CC1', 'CC2', 'CC3', 'CC4'])

let lineOptionUn = ref({
    chart: {

        type: 'line',
        zoom: {
            enabled: false
        }
    },
    dataLabels: {
        enabled: false
    },
    stroke: {
        curve: 'straight'
    },
    title: {
        align: 'left'
    },
    grid: {
        row: {
            colors: ['#f3f3f3', 'transparent'], // takes an array which will be repeated on columns
            opacity: 0.5
        },
    },
    xaxis: {
        categories: catOpt.value,
    },
    yaxis: {
        min: 0,
        max: 20,
        decimalsInFloat: 1, // Ensures 0.5 precision,
        tickAmount: 40, // Controls how many ticks appear

    }
})
watch(classeSelected, (valNew, valOld) => {
    getEleveClasse()


})
watch(uniteTBEleve, (valNew, valOld) => {
    getEleveClasse()
})

let renderLinechart = ref(false)
let elevesKeysVal = ref({})
watch(eleveSelected, (newVal, oldVal) => {
    fillLine1()
})

function fillLine1() {
    renderLinechart.value = false
    lineDataElv.value = []

    if (eleveSelected.value && eleveSelected.value.length > 0) {
        if (eleveSelected.value == 'all') {
            for (let [indx, element] of Object.entries(dataclassesChart.value[classeSelected.value][uniteTBEleve.value])) {
                lineDataElv.value.push({ name: elevesKeysVal.value[indx], data: Object.values(element) })
            }
        } else {
            for (let item of eleveSelected.value) {
                lineDataElv.value.push({ name: elevesKeysVal.value[item], data: Object.values(dataclassesChart.value[classeSelected.value][uniteTBEleve.value][item]) })
            }
        }
        if (dataclassesChart.value.length > 0) {
            for (let item of eleveSelected.value) {
                lineDataElv.value.push({ name: elevesKeysVal.value[item], data: Object.values(dataclassesChart.value[classeSelected.value][uniteTBEleve.value][item]) })
            }
        }
    }
    renderLinechart.value = true
}

let energie = ref(false)
let renderLineUnite = ref(false)
let lineCCUnite = ref([])
watch(uniteChart, (newVal, oldVal) => {
    changeUntCC()
})

function changeUntCC() {
    renderLineUnite.value = false
    let tag = typeEval.value.slice(0, 2)
    if (uniteChart.value.length == 0) {
        uniteChart.value = 'all'
    }
    lineCCUnite.value = []
    if (uniteChart.value == 'all') {

        for (let [index, value] of Object.entries(dataTableUnite.value.data)) {
            let row = []
            for (let [id, item] of Object.entries(value[activeCls.value])) {
                // Object.values(item[])
                if (id.includes(tag)) {
                    row.push(isNaN(item) ? 0 : item)
                }
            }
            lineCCUnite.value.push({ name: unites.value[index], data: row })

        }


    } else {
        uniteChart.value.forEach((ele) => {
            if (ele != 'all') {
                let row = []
                let valueClass = dataTableUnite.value.data[ele]

                for (let [id, item] of Object.entries(valueClass[activeCls.value])) {
                    if (id.includes(tag)) {
                        row.push(isNaN(item) ? 0 : item)
                    }
                }
                lineCCUnite.value.push({ name: unites.value[ele], data: row })
            }

        })
    }
    renderLineUnite.value = true
}
</script>

<style scoped>
.mainTitle {
    background-color: #03A9F4 !important;
    color: white !important;
}

.td {
    color: black !important
}

.mainTitle h2 {
    color: white !important;
    font-size: 2.3rem !important;
    text-align: center;
}

tr:nth-child(even) {
    background-color: #f2f2f2;
}

.v-card--variant-elevated {
    overflow: visible !important;
}

.nbrActive {
    background-color: #03A9F4;
}

.labelClasse {
    color: #256e08;
    text-align: center;
    position: absolute;
    bottom: 15%;
    left: 50%;
    transform: translateX(-50%);
}
</style>
<style>
#tb3 .bh-pagination,
#tb2 .bh-pagination {
    display: none !important;
}

.colorCiel {
    color: #5f5f5f !important;
}

.colorGreen {
    color: #2dcb73
}

.colorRed {
    color: #ff6c6c
}

.activeCls {
    background-color: #e3ecf7;
    color: #1867c0;
}

.bh-table-responsive table tfoot tr th,
.bh-table-responsive table thead tr th {
    background-color: #5ec8e878;
    vertical-align: top;
    font-weight: 700;
}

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

.redchip {
    max-width: max-content !important;
    text-align: center;
    min-width: 50px !important;
    padding: 2px 3px;
    border-radius: 5px;
    color: red;
    background-color: #fde8e6;
}
</style>