<script setup>

import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch } from "vue"
import { useRouter } from "vue-router"
import VueApexCharts from "vue3-apexcharts"

// ########################### filter ##########################
let options = ref({

    chart: {
        height: 350,
        type: "line",
        stacked: false
    },
    dataLabels: {
        enabled: false
    },
    stroke: {
        width: 2
    },
    xaxis: {
        categories: [2009, 2010, 2011, 2012, 2013]
    },
    yaxis: [
        {
            seriesName: "Serie 1",
            min: 0,
            max: 200,
            axisTicks: {
                show: true
            },
            axisBorder: {
                show: true,
                color: "#008FFB"
            },
            labels: {
                style: {
                    colors: ["#008FFB"]
                }
            },
            title: {
                text: "Axe 1",
                style: {
                    color: "#008FFB"
                }
            },
            tooltip: {
                enabled: true
            }
        },
        {
            seriesName: "Serie 2",
            opposite: true,
            min: 0,
            max: 1,
            axisTicks: {
                show: true
            },
            axisBorder: {
                show: true,
                color: "#FEB019"
            },
            labels: {
                style: {
                    colors: ["#FEB019"]
                }
            },
            title: {
                text: "Axe 2",
                style: {
                    color: "#FEB019"
                }
            },
            tooltip: {
                enabled: true
            }
        },
        {
            seriesName: "Serie 3",
            min: 0,
            max: 200,
            axisTicks: {
                show: true,
            },
            axisBorder: {
                show: false
            },
            labels: {
                show: false,
            },
            title: {
                text: "",
            },
            tooltip: {
                enabled: false
            }
        }
    ],
    legend: {
        horizontalAlign: "left",
        offsetX: 40
    }
});

let series = ref([
    {
        name: "Serie 1",
        type: "line",
        data: [10, 12, 14, 15, 16]
    },
    {
        name: "Serie 2",
        type: "line",
        data: [0.3, 0.4, 0.6, 0.7, 0.4]
    },
    {
        name: "Serie 3",
        type: "line",
        data: [131, 127, 150, 129, 144]
    }
])
let sites = ref([])
let site = ref(null)

let cycles = ref([])
let cycle = ref(null)

let semestres = ref([{ 'value': 1, 'title': 'Semestre 1' }, { 'value': 2, 'title': 'Semestre 2' }])
let semestre = ref(1)

let niveaux = ref([])
let niveau = ref(null)

let controles = ref([])
let controle = ref(null)
let controleScore = ref(null)
let uniteScore = ref(null)

let filterLoaded = ref(false)

let loader = ref(false)

let typeEvals = ref([{ 'title': 'CC', 'value': '1_' }, { 'title': 'AI', 'value': '2_' }])
let typeEval = ref('1_')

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

    classe_note_unite()

    loader.value = true
})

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

const numbers = ref([...Array(20)].map((_, i) => i + 1));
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

            seriesControle.value = []
            dataNotes.value = []

            dataTableUnite.value = res.data.dataTableUnite
            unites.value = res.data.dataTableUnite.uniteLabels
            dataNotes.value = res.data.arrayNote
            controles.value = res.data.dataControles
            controle.value = controles.value[0].value
            controleScore.value = '1_0'

            unitesFilter.value = Object.entries(unites.value).map(([index, ele] = value) => {
                return { 'value': index, 'title': ele }
            })

            unite.value = Object.keys(unites.value)[0]
            uniteScore.value = Object.keys(unites.value)[0]
            chartControle.value = {}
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



            Object.keys(dataTableUnite.value.classeLabels).forEach((ele, index) => {
                let items = {
                    'name': dataTableUnite.value.classeLabels[ele],
                    'data': [],
                }
                Object.values(dataTableUnite.value.data).forEach((item, idx) => {
                    items.data.push(item[ele][controle.value])
                })
                seriesControle.value.push(items)
            })

            renderChart.value = true

            getTb2()
            getScoreTable()
            activeCls.value = Object.keys(dataTableUnite.value.classeLabels)[0]
            headerT3.value = controles.value.filter((ele) => { return ele.value.includes(typeEval.value) == true ? ele.title : false })
        })

}
function getData() {
    loader.value = false

    classe_note_unite()

    loader.value = true

}
let renderChart2 = ref(false)
let chartOptionsT2 = ref({})
let chartSeriesT2 = ref([])
function getTb2() {
    chartSeriesT2.value = []
    let dataTB = []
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
}
watch(unite, (newVa, oldVal) => {
    getTb2()
})
watch(controle, () => {
    renderChart.value = false

    seriesControle.value = []
    chartControle.value = {}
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
            items.data.push(item[ele][controle.value])
        })
        seriesControle.value.push(items)
    })
    renderChart.value = true

})
watch(typeEval, () => {
    headerT3.value = controles.value.filter((ele) => { return ele.value.includes(typeEval.value) == true ? ele.title : false })
})

let allScores = ref(['5,10,16'])
let scoreSelected = ref('5,10,16')
let numberSelected = ref([])

function addScore() {
    allScores.value.push({ 'title': numberSelected.value.join(), 'value': numberSelected.value.join() })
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

let dataTableScore = ref([])
let headerTableScore = ref(['Classe', 'Max', 'Min', 'Moy'])
let seriesT3 = ref([])
let optionT3 = ref({})
let renderChart3 = ref(false)

function getScoreTable() {

    dataTableScore.value = []
    renderChart3.value = false
    seriesT3.value = []

    // ###############
    headerTableScore.value = ['Classe', 'Max', 'Min', 'Moy']
    let dataAll = {}
    let notes = []
    let classesName = []
    Object.keys(dataTableUnite.value.classeLabels).forEach((ele, idx) => {

        notes = Object.values(dataNotes.value[uniteScore.value][controleScore.value][ele])

        classesName.push(dataTableUnite.value.classeLabels[ele])

        let sc = [dataTableUnite.value.classeLabels[ele] + ' <small class="pl-2 colorCiel">(' + notes.length + ' eleves)</small>', Math.max(...notes), Math.min(...notes), dataTableUnite.value.data[uniteScore.value][ele][controleScore.value]]
        let scores = scoreSelected.value.split(',')
        let prc = 0

        dataAll[ele] = []

        scores.forEach((scoresItem, index) => {
            if (idx == 0) {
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

            dataAll[ele].push(prc)
            sc.push(v1.length + ' <small class="pl-2 colorCiel">' + (v1.length > 0 ? Math.ceil((v1.length / notes.length) * 100) : 0) + ' % </small>')
        })
        let lastV = notes.filter((item) => {
            return parseFloat(item) > scores[scores.length - 1]
        })

        if (idx == 0) {
            headerTableScore.value.push('M > ' + scores[scores.length - 1])
        }
        prc = (lastV.length > 0 ? (lastV.length / notes.length).toFixed(2) * 100 : 0)
        dataAll[ele].push(prc)
        sc.push(lastV.length + ' <small class="pl-2 colorCiel">' + (lastV.length > 0 ? Math.ceil((lastV.length / notes.length) * 100) : 0) + ' % </small>')

        dataTableScore.value.push(sc)
    })
    // ########################################################
    optionT3.value = {
        chart: {
            type: 'bar',
            height: 350,
            stacked: true,
            stackType: '100%'
        },
        plotOptions: {
            bar: {
                columnWidth: '30%'
            }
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
    }

    console.log(dataAll)
    let len = Object.values(dataAll)
    let serie = null
    let tags = headerTableScore.value.slice(4)
    for (let i = 0; i < len[0].length; i++) {
        serie = { "name": tags[i], 'data': [] };
        for (let j = 0; j < len.length; j++) {
            console.log(len[j][i])
            serie.data.push(len[j][i])
        }
        seriesT3.value.push(serie)
    }

    console.log(seriesT3.value)
    renderChart3.value = true
}
const items = [
    {
      name: 'African Elephant',
      species: 'Loxodonta africana',
      diet: 'Herbivore',
      habitat: 'Savanna, Forests',
    },
    // ... more items
  ]
</script>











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
        <VRow class="justify-end pa-3">
            <VCol cols="4">
                <VSelect v-model="controle" :items="controles" label="Evaluation" />
            </VCol>
        </VRow>
        <VTable v-if="loader" class="text-no-wrap invoice-list-table "
            style="width: 100% ; border:1px #f3f3f3 solid;  background-color: whitesmoke !important;" fixed-header
            height="max-content">
            <thead class="text-uppercase">
                <tr class="font-weight-black" style="color:black">
                    <th style="color:white ;background-color:#4bb2ff;">Classe</th>
                    <th style="color:white ;background-color:#4bb2ff;"
                        v-for="(val, index) in dataTableUnite.classeLabels" :key="index" class="border text-center">
                        {{ val }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, rowIndex) in dataTableUnite.data" :key="rowIndex" style="color:black">

                    <td class="text-subtitle-1  font-weight-black" style="color:black">
                        {{ unites[rowIndex] }}
                    </td>
                    <td class="text-center" v-for="(val, index) in row" :key="index">
                        {{ val[controle] }}
                    </td>

                </tr>
            </tbody>
        </VTable>
        <v-divider class="mt-2" :thickness="4"></v-divider>

        <div v-if="renderChart && loader">
            <VueApexCharts v-if="renderChart && loader" height="300" :series="seriesControle"
                :options="chartControle" />
        </div>
        <v-divider :thickness="4"></v-divider>

        <div v-if="renderChart && loader">
            <VRow class="pa-3" no-gutters>
                <VCol v-for="(item, index) in Object.values(dataTableUnite.classeLabels)" :key="index"
                    class="border-e-lg">
                    <VueApexCharts height="350" type="radar" :series="[seriesControle[index]]"
                        :options="chartOptionsRadarT1" />

                    <h3 class="labelClasse"> {{ item }} </h3>
                </VCol>
            </VRow>
        </div>
    </VCard>
    <VCard v-else class="mt-4 pa-4 text-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </VCard>

    <VCard class="mt-5 pa-3">
        <VRow class="justify-end pa-3">
            <VCol cols="4">
                <VSelect :items="unitesFilter" v-model="unite" label="Unite" />
            </VCol>
        </VRow>
        <VTable v-if="loader" class="text-no-wrap invoice-list-table "
            style="width: 100% ; border:1px #f3f3f3 solid ; background-color: whitesmoke !important;" fixed-header
            height="max-content">
            <thead class="text-uppercase">
                <tr class="font-weight-black">
                    <th style="color:white ;background-color:#000;">Classe</th>
                    <th style="color:white ;background-color:#000;" v-for="(val, index) in dataTableUnite.classeLabels"
                        :key="index" class="border text-center">
                        {{ val }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, rowIndex) in dataTable2" :key="rowIndex">
                    <td v-for="(val, indx) in row" :key="indx">
                        <span v-if="indx == 0" class="text-subtitle-1 text-center font-weight-black"
                            style="color:black !important">{{ val }}</span>
                        <span v-else class="text-center" style="color:black !important">{{ val }}</span>
                    </td>
                </tr>
            </tbody>
        </VTable>

        <v-divider class="mt-3" :thickness="4"></v-divider>

        <div v-if="renderChart2 && loader">
            <VueApexCharts v-if="renderChart2 && loader" height="300" :series="chartSeriesT2"
                :options="chartOptionsT2" />
        </div>
    </VCard>

    <VCard class="mt-5 pa-3">
        <VRow class="justify-end pa-3">
            <VCol cols="3">
                <VSelect :items="unitesFilter" v-model="uniteScore" label="Unite" />
            </VCol>
            <VCol cols="3">
                <VSelect v-model="controleScore" :items="controles" label="Evaluation" />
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
            <VCard v-if="showNmbrs" style="width:200px ; position: absolute; right: 0px ; top:0px ; z-index: 20000;">
                <v-container class="pa-3">
                    <v-sheet border="info md" class="pa-1" min-height="30px" width="100%" rounded>
                        <v-row justify="center" style="margin-top: 1px; padding: 1px;">
                            <v-col v-for="val in numberSelected " :key="n" cols="auto" class="px-1 py-1">
                                {{ val }}
                            </v-col>
                        </v-row>
                    </v-sheet>
                    <v-row justify="center" class="gap-1 pt-4">
                        <v-col v-for="n in numbers " :key="n" cols="auto" class="pa-1">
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
                    <th v-for="label in headerTableScore " style="color:white ;background-color:#00cbe3;">{{ label }}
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
            <div v-if="renderChart3 && loader">
                <VueApexCharts v-if="renderChart3 && loader" height="300" :series="seriesT3" :options="optionT3" />
            </div>
        </div>
    </VCard>

    <!-- waiting -->

    <VCard class="mt-5 pa-3">
        <VRow class="justify-end pa-3">
            <VCol cols="3" class="d-flex align-center gap-1">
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
            <VTable v-if="loader" class="text-no-wrap invoice-list-table ma-3" style="width: 100% ; " fixed-header
                height="max-content">
                <thead class="text-uppercase">
                    <tr class="font-weight-black">
                        <th style="color:#1867c0 ;background-color:#e3ecf7;">Unités</th>
                        <th v-for="title in headerT3 " style="color:#1867c0 ;background-color:#e3ecf7;">
                            <span>{{ title.title }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(val, index) in dataTableUnite.uniteLabels" :key="index" class="font-weight-black">
                        <td>
                            <span>{{ val }}</span>
                        </td>
                        <td v-for="title in headerT3">
                            {{ dataTableUnite.data[index][activeCls][title.value] }}
                        </td>
                    </tr>
                </tbody>
            </VTable>
        </v-sheet>
    </VCard>
    <VDataTable :items="items"></VDataTable>

</template>





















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
.colorCiel {
    color: #5f5f5f !important;
}

.activeCls {
    background-color: #e3ecf7;
    color: #1867c0;
}
</style>