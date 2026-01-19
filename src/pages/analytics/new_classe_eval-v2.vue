<template>

    <VCard class="ma-0 mb-6 ">
        <h3 class="pa-3 text-start mainTitle ">
            Analyse des notes par classe :
        </h3>
    </VCard>

    <!-- Global filter -->
    <VCard class="ma-0 mt-6 " v-if="filterLoaded">
        <VRow>
            <VCol cols="12">
                <div class="pa-4">
                    <!-- filter -->
                    <VRow justify="end">
                        <VCol cols="2">
                            <VSelect v-if="sites.length > 1" v-model="site" clearable :items="sites" label="Sites" />
                        </VCol>
                        <VCol cols="3">
                            <VSelect v-model="cycle" :items="cycles" label="Cycle" />
                        </VCol>
                        <VCol cols="3">
                            <VSelect v-model="niveau" :items="niveaux" label="Niveaux" />
                        </VCol>
                        <VCol cols="3">
                            <VSelect v-model="semestre" :items="semestres" label="Semestre" multiple />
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

    <v-sheet v-if="loader && semestre">
        <AnalyseUniteTB1 :semestre="semestre" :data_api="dataControlesSemestre"></AnalyseUniteTB1>
        <!-- table 2 -->
        <AnalyseByControle :semestre="semestre" :data_api="dataControlesSemestre"></AnalyseByControle>
        <!-- table 3 -->
        <AnalyseTB3 :semestre="semestre" :data_api="dataControlesSemestre"></AnalyseTB3>
        <!-- table 4 -->
        <div v-if="loadedTB4">
            <AnalyseEleveControle :semestre="semestre" :data_api="dataControlesSemestre"
                :data_api_eleve="data_api_eleve_classe"></AnalyseEleveControle>
        </div>
    </v-sheet>

    <!-- Table 5 ==> scores -->
    <VCard class="mt-5 pa-3" v-if="showScore">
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
        <VTable class="text-no-wrap invoice-list-table "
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

</template>

<script setup>

import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch, useTemplateRef } from "vue"
import VueApexCharts from "vue3-apexcharts"

import "@bhplugin/vue3-datatable/dist/style.css";
import { computed } from "vue";
import AnalyseUniteTB1 from '@/views/analytics/analyse_classe_compo/analyseUniteTB1.vue'
import AnalyseByControle from '@/views/analytics/analyse_classe_compo/analyseByControle.vue'
import AnalyseEleveControle from '@/views/analytics/analyse_classe_compo/analyseEleveControle.vue'
import AnalyseTB3 from '@/views/analytics/analyse_classe_compo/analyseTB3.vue'

let sites = ref([])
let site = ref(null)

let cycles = ref([])
let cycle = ref(null)

let semestres = ref([{ 'value': 1, 'title': 'Semestre 1' }, { 'value': 2, 'title': 'Semestre 2' }])
let semestre = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let controles = ref([])
let controle = ref(null)

let controleScore = ref(null)

let filterLoaded = ref(false)

let loader = ref(false)

let typeEval = ref('1_')

let dataControlesSemestre = ref(null)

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

    filterLoaded.value = false
    getSite()
    getCycle()
    filterLoaded.value = true

    loader.value = false
    classe_note_unite()
    classe_note_unite_pro()
    getEleveClasseSemestre()
    loader.value = true

})


// ####################################################
let aliasControlles = ref([])


// ####################### Data ##############################
let showNmbrs = ref(false)

let dataNotes = ref([])
let unites = ref([])
let unitesFilter = ref([])
let unite = ref(null)


let chartOptionsRadarT1 = ref({})

let renderChart = ref(false)



const numbers = ref([...Array(20)].map((_, i) => i + 1));
function classe_note_unite_pro() {
    axiosIns
        .get("/classe_note_unite_semestre", {
            params: {
                site: site.value,
                niveau: niveau.value,
                semestre: semestre.value,
            },
        })
        .then(res => {

            dataControlesSemestre.value = res.data.dataTableUniteSemestre
        })

}

function classe_note_unite() {

    axiosIns
        .get("/classe_note_unite", {
            params: {
                site: site.value,
                niveau: niveau.value,
                semestre: semestre.value,
            },
        })
        .then(res => {
            dataNotes.value = []

            if (semestre.value == null) {
                semestre.value = res.data.semestre
            }

            dataControlesSemestre.value = res.data.dataControlesSemestre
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
            controle.value = controles.value[0].value
            controleScore.value = '1_0'
            unitesFilter.value = Object.entries(unites.value).map(([index, ele] = value) => {
                return { 'value': index, 'title': ele }
            })
            console.log('unitesFilter', unitesFilter.value)
            console.log('controlesScr', controlesScr.value)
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

            controle.value = controles.value[0].value

            getScoreTable()
            renderChart.value = true
        })


}

function getData() {
    loader.value = false
    classe_note_unite()
    classe_note_unite_pro()
    getEleveClasseSemestre()

    loader.value = true
}
let allScores = ref([])
let scoreSelected = ref(null)
let numberSelected = ref([])

// ##############   verified  ###############################################################
let data_api_eleve_classe = ref({})
let loadedTB4 = ref(false)
function getEleveClasseSemestre() {
    loadedTB4.value = false

    axiosIns.get("/getNoteEleveClasseSemestre", {
        params: {
            site: site.value,
            niveau: niveau.value,
            semestre: semestre.value,
        },
    })
        .then(res => {
            data_api_eleve_classe.value = res.data
        })
        .finally(() => {
        })


    loadedTB4.value = true
}
// ##############   scores  Code  ###############################################################

let uniteScore = ref(null)
let controlesScr = ref([])
let showScore = ref(false)

let dataTableUnite = ref([])

let dataTableScore = ref([])
let headerTableScore = ref(['Classe', 'Max', 'Min', 'Moy'])
let seriesT3 = ref([])
let optionT3 = ref({})
let renderChart3 = ref(false)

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

function getScoreTable() {
    showScore.value = false
    if (Array.isArray(semestre.value) && semestre.value.length > 1) {
        return
    } else {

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
        console.log(dataNotes.value)
        Object.keys(dataTableUnite.value.classeLabels).forEach((ele, idx) => {
            classeCount++;
            console.log('dataNotes', dataNotes.value[parseInt(uniteScore.value)], uniteScore.value)
            console.log(controleScore.value, uniteScore.value)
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

                sc.push(v1.length + ' <small class="pl-2 colorCiel">' + (v1.length > 0 ? Math.ceil((v1.length / notes.length) * 100) : 0) + ' % </small>')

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
            countFooter['M>' + scores[scores.length - 1]] = countFooter['M>' + scores[scores.length - 1]] + prc

            sc.push(lastV.length + ' <small class="pl-2 colorCiel">' + (lastV.length > 0 ? Math.ceil((lastV.length / notes.length) * 100) : 0) + ' % </small>')

            dataTableScore.value.push(sc)
            console.log(lastV.length)
            
        })
        let totalLigne = ['Total ' + '<small class="pl-2 colorCiel">(' + eleveCount + ' élèves)</small>', '', '', '',]
        consle.log('totalFooter' , totalFooter)
        for (let [key, ele] of Object.entries(totalFooter)) {
            totalLigne.push(parseFloat(countFooter[key]).toFixed(2) + ' ' + '<small class="pl-2 colorCiel">' + parseFloat(ele / classeCount).toFixed(2) + ' % </small>')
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
                        return "total des notes est :  " + Object.values(notesforchart)[seriesIndex][dataPointIndex] + ' et le pourcentage est : ' + val + " % "
                    },
                },
            }

        }
        showScore.value = true
    }
    console.log('dataTableScore' , dataTableScore.value)
    rendering()
}
function rendering() {
    renderChart3.value = false
    setTimeout(() => {
        renderChart3.value = true
    }, 2000)
}

// #############################################################################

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
#tb3 .bh-pagination {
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