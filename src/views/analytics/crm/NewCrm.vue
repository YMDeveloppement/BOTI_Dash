<template>

    <div v-if="!dataLoaded" class="d-flex align-center justify-center">
        <v-progress-circular size="30" color="primary" indeterminate></v-progress-circular>
    </div>

    <VRow class="py-5" v-if="dataLoaded">
        <VCol v-for="item in cardData" cols="3">
            <VCard class="pa-4 d-flex flex-column align-center justify-start " style="height: 140px;">
                <h1 class="text-center" style="color:#329ff5"> {{ item.value }}</h1>
                <h3 class="text-center">{{ item.text }} </h3>
            </VCard>
        </VCol>
    </VRow>

    <VRow>
        <VCol cols="6">
            <VCard class="pa-4" style="height:500px">
                <h3 class="text-center">Répartition Par Niveau</h3>
                <div v-if="showNiveauPie">
                    <VueApexCharts v-if="showNiveauPie" height="450px" type="pie" :options="optionNiveau"
                        :series="seriesNiveau">
                    </VueApexCharts>
                </div>
                <div v-else>
                    <ImgEmpty style="padding-top: 2rem  ; height:200px" />
                    <p class="pt-5 text-center"> Aucune prospecte n'existe ou les prospects étaient saisis sans
                        niveau.
                    </p>

                </div>
            </VCard>
        </VCol>
        <VCol cols="6">
            <VCard class="pa-4" style="height:500px" >
                <h3 class="text-center">Status des tests d'admission</h3>
                <div v-if="seriesChartPie.length > 0">
                    <VueApexCharts v-if="renderCharts" type="pie" height="450px" :options="optionChartPie" :series="seriesChartPie">
                    </VueApexCharts>
                </div>
                <div v-else>
                    <ImgEmpty style="height:200px" />
                    <p class="text-center pt-4">Aucun test d'admission </p>

                </div>
            </VCard>
        </VCol>
        <VCol cols="6">
            <VCard class="pa-4" style="height:500px">
                <h3 class="text-center">Répartition des prospects par canal</h3>
                <div v-if="showCanalPie">
                    <VueApexCharts v-if="showCanalPie" height="450px" type="pie" :options="optionCanal"
                        :series="seriesCanal">
                    </VueApexCharts>
                </div>
                <div v-else>
                    <ImgEmpty style="padding-top: 2rem  ; height:200px" />
                    <p class="pt-5 text-center"> Aucune prospecte n'existe ou aucun canal n'était utilisé</p>

                </div>
            </VCard>
        </VCol>
        <VCol cols="6">
            <VCard class="pa-4" style="height:500px">
                <h3 class="text-center">Répartition des inscriptions par canal</h3>
                <div v-if="showCanalPie">
                    <VueApexCharts v-if="showCanalPie" height="450px" type="pie" :options="optionCanalIns"
                        :series="seriesCanalIns">
                    </VueApexCharts>
                </div>
                <div v-else>
                    <ImgEmpty style="padding-top: 2rem  ; height:200px" />
                    <p class="pt-5 text-center"> Aucune prospecte n'existe ou aucun canal n'était utilisé</p>
                </div>
            </VCard>
        </VCol>
    </VRow>

    <VRow>
        <!-- old -->
        <VCol cols="4" v-if="false">
            <VCard class="pa-4" style="height:350px">
                <h3 class="text-center">Résultat des tests passées</h3>
                <div v-if="renderCharts">
                    <VueApexCharts height="300px" :options="optionChart2" :series="seriesChart2">
                    </VueApexCharts>
                </div>
            </VCard>
        </VCol>
        <!--   -->
        <VCol cols="6" v-if="true">
            <VCard class="pa-4" style="height:350px">
                <h3 class="text-center">Résultat des tests passées</h3>

                <div class="staticChart mt-10 mb-4">
                    <div class="adminBar">
                        Admis
                    </div>
                    <div>
                        {{ admission.admis ? admission.admis : 0 }}
                    </div>
                </div>
                <div class="staticChart">
                    <div class="nonAdminBar">
                        Non Admis
                    </div>
                    <div>
                        {{ admission.nonAdmis ? admission.nonAdmis : 0 }}
                    </div>
                </div>
                <div class="staticChart mt-4 ">
                    <div class="enAttente">
                        En attente
                    </div>
                    <div>
                        {{ admission.en_attente ? admission.en_attente : 0 }}
                    </div>
                </div>
            </VCard>
        </VCol>
        <!-- old -->
        <VCol cols="4" v-if="false">
            <VCard class="pa-4" style="height:350px">
                <h3 class="text-center">Sort des élèves admis</h3>
                <div v-if="renderCharts">
                    <VueApexCharts :options="optionChart3" :series="seriesChart3">
                    </VueApexCharts>
                </div>
            </VCard>
        </VCol>
        <!--   -->
        <VCol cols="6" v-if="true">
            <VCard class="pa-4" style="height:350px">
                <h3 class="text-center">Sort des élèves admis</h3>
                <div class="staticChart" style="align-items: end;gap: 30px; ">
                    <div>
                        <div class="text-center">{{ ins_nonIns.ins ? ins_nonIns.ins : 0 }}</div>
                        <div class="insBar"></div>
                        <div class="text-center" style="height: 30px;">Inscriptions confirmées</div>
                    </div>
                    <div>
                        <div class="text-center">{{ ins_nonIns.nonIns ? ins_nonIns.nonIns : 0 }}</div>
                        <div class="nonInsBar"></div>
                        <div class="text-center" style="height: 30px;">Non Ins</div>
                    </div>

                </div>
            </VCard>
        </VCol>
    </VRow>

    <div v-if="dataLoaded">
        <ActionByRespo :action_type_respo="action_type_respo"></ActionByRespo>
    </div>

    <VRow>
        <VCol cols="12" v-if="true">
            <VCard class="pa-4" style="height:350px">
                <h3 class="text-center">Répartition des prospects selon le tunnel commercial</h3>
                <div v-if="renderCharts">
                    <VueApexCharts v-if="dataLoaded" height="300px" :options="optionChart4" :series="seriesChart4" />
                </div>
            </VCard>
        </VCol>
    </VRow>

    <VRow>
        <VCol cols="12" v-if="dataLoaded">
            <VCard>

                <h3 class="text-center pa-3 mt-2">Répartition des canaux par état</h3>

                <div class="pa-3 mt-2 d-flex align-center justify-end">
                    <button style="max-width: 200px;"
                        class="v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated w-100">
                        <download-excel name="Répartition des canaux par état" :data="data_fields"
                            :fields="json_fields">
                            <VIcon size="28" icon="tabler-file-spreadsheet" /> Export excel
                        </download-excel>
                    </button>
                </div>

                <VTable v-if="dataLoaded" class=" my-4 text-no-wrap  pa-3" style="width: 100%" fixed-header
                    max-height="60vh">
                    <thead class="text-uppercase">
                        <tr>
                            <th v-for="(title, index) in tableauStatusHeader" :key="index" scope="col"
                                class="text-left">
                                {{ title }}
                            </th>
                        </tr>
                    </thead>
                    <tbody v-if="true">
                        <tr v-for="(row, index) in tableauStatusData" :key="index">
                            <td v-for="(value, key) in row" :key="key" style="text-align: center">
                                <span class="data-span" v-html="value" />
                            </td>
                        </tr>
                    </tbody>
                    <tfoot v-if="bodyData">
                        <tr>
                            <td colspan="8" class="text-center text-body-1">
                                Il n y'a aucune classe dans ce niveau
                            </td>
                        </tr>
                    </tfoot>
                </VTable>
            </VCard>
        </VCol>

    </VRow>

    <VRow>
        <VCol cols="12" v-if="dataLoaded">
            <VCard>

                <h3 class="text-center pa-3 mt-2">Répartition des actions CRM par canal</h3>

                <div class="pa-3 mt-2 d-flex align-center justify-end">
                    <button style="max-width: 200px;"
                        class="v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated w-100">
                        <download-excel name="Répartition des canaux par actions"
                            :data="export_excel_canalByAction.data" :fields="export_excel_canalByAction.header">
                            <VIcon size="28" icon="tabler-file-spreadsheet" /> Export excel
                        </download-excel>
                    </button>
                </div>

                <VTable v-if="dataLoaded" class=" my-4 text-no-wrap  pa-3" style="width: 100%" fixed-header
                    max-height="60vh">
                    <thead class="text-uppercase">
                        <tr>
                            <th v-for="(title, index) in tableauByActionsHeader" :key="index" scope="col"
                                class="text-left">
                                {{ title }}
                            </th>
                        </tr>
                    </thead>
                    <tbody v-if="true">
                        <tr v-for="(row, index) in tableauByActions" :key="index">
                            <td v-for="(value, key) in row" :key="key" style="text-align: center">
                                <!-- <span class="data-span" v-html="value" /> -->
                                {{ value }}
                            </td>
                            <!-- <td> {{row}} </td> -->
                        </tr>
                    </tbody>
                    <tfoot v-if="bodyData">
                        <tr>
                            <td colspan="8" class="text-center text-body-1">
                                Il n y'a aucune classe dans ce niveau
                            </td>
                        </tr>
                    </tfoot>
                </VTable>
            </VCard>
        </VCol>

    </VRow>



</template>

<script setup>
import { ref, watch, defineProps, onMounted } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import axiosIns from "@/plugins/axios"
import ImgEmpty from "@/pages/components/ImgEmpty.vue"
import ActionByRespo from "@/views/analytics/crm/ActionByRespo.vue"

let dataLoaded = ref(false)
let renderCharts = ref(false)
let props = defineProps(['periode'])
let periode = ref()

let cardData = ref([
    { 'text': 'Total des élèves (prospects)', 'value': 0 },
    { 'text': 'Tests d\'admissions programmés', 'value': 0 },
    // { 'text': 'Taux de transformation ', 'value': res.data.transforl_prc + '%' },
    { 'text': 'Tests d\'admissions admis', 'value': 0 },
    { 'text': 'Inscriptions validées', 'value': 0 },
])


let tableauStatusHeader = ref([])
let tableauStatusData = ref([])

let tableauByActions = ref([])
let tableauByActionsHeader = ref([])
let export_excel_canalByAction = ref([])

let showNiveauPie = ref(false)
let seriesNiveau = ref([])
let optionNiveau = ref({
    chart: {
        width: 380,
        type: 'pie',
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
    colors: ['#a76612', '#836af9', '#2c9aff', '#ffcf5c', '#4f5d70', '#105694', '#d4e157', '#28dac6', '#9e69fd', '#ff9800', '#26c6da', '#ff8131', '#28c76f', '#ff1f1f', '#84d0ff', '#edf1f4', '#ff9f43']
})

let showCanalPie = ref([])
let seriesCanal = ref([])
let seriesCanalIns = ref([])

let optionCanal = ref({
    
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

    colors: ['#2c9aff', '#ffcf5c', '#4f5d70', '#105694', '#d4e157', '#28dac6', '#9e69fd', '#ff9800', '#26c6da', '#ff8131', '#28c76f', '#ff1f1f', '#84d0ff', '#edf1f4', '#ff9f43']
    
})

let optionCanalIns = ref({
    chart: {
        width: 380,
        type: 'pie',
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
    colors: ['#2c9aff', '#ffcf5c', '#4f5d70', '#105694', '#d4e157', '#28dac6', '#9e69fd', '#ff9800', '#26c6da', '#ff8131', '#28c76f', '#ff1f1f', '#84d0ff', '#edf1f4', '#ff9f43']
}) 

let seriesChartPie = ref([])
let optionChartPie = ref({
    chart: {
        width: 380,
        type: 'pie',
    },
    legend: {
        position: 'bottom'
    },
    labels: ['Test passé', 'En attente'],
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
    colors: ['#105694', '#d4e157', '#28dac6', '#9e69fd', '#ff9800', '#26c6da', '#ff8131', '#28c76f', '#ff1f1f', '#84d0ff', '#edf1f4', '#ff9f43', '#a76612', '#836af9', '#2c9aff', '#ffcf5c', '#4f5d70']
})

let seriesChart2 = ref([])
let optionChart2 = ref({
    chart: {
        type: 'bar',
        height: 430
    },
    plotOptions: {
        bar: {
            horizontal: true,
            dataLabels: {
                position: 'top',
            },
        }
    },
    colors: ['#329ff5', '#6bbbfa'],

    dataLabels: {
        enabled: true,
        // offsetX: -100,
        enabled: true,
        // style: {
        //     fontSize: '18px',
        //     colors: ['white']
        // },
        // formatter: function (val, opts) {

        //     let labels = ['Admis', 'Nom admis']
        //     const index = opts.dataPointIndex;

        //     return `${val} ${labels[index]}`;
        // }
    },
    stroke: {
        show: true,
        width: 1,
        colors: ['#fff']
    },
    tooltip: {
        shared: true,
        intersect: false
    },
    xaxis: {
        categories: [],

        show: true,
        labels: {
            show: false
        },
        axisBorder: {
            show: false
        },
        axisTicks: {
            show: false
        }
    },
})

let seriesChart3 = ref([])
let optionChart3 = ref({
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
    colors: ['#329ff5', '#6bbbfa'],
    xaxis: {
        categories: ['Inscription confirmèes', 'Non Inscripts']
    },
    yaxis: {

    },
    fill: {
        opacity: 1
    },
    tooltip: {
        y: {
            formatter: function (val) {
                return val
            }
        }
    }
})

let optionChart4 = ref({
    chart: {
        type: 'bar',
        height: 350
    },
    plotOptions: {
        bar: {
            borderRadius: 4,
            borderRadiusApplication: 'end',
            horizontal: true,
        }
    },

    colors: ['#114d96', '#6bbbfa'],

    dataLabels: {
        enabled: true,
        offsetX: -1116,
        enabled: true,
        style: {
            fontSize: '18px',
            colors: ['white']
        },
        formatter: function (val, opts) {
            return `${val}`;
        }
    },
    xaxis: {
        categories: ['total Prospect', 'visite de l\'ecole ', 'Entretien réalisé', 'Test d\'admission affectué', 'Inscription Final'],
    }
})

let seriesChart4 = ref([])
let admission = ref([])
let ins_nonIns = ref([])
let json_fields = ref({})
let data_fields = ref([])


let action_type_respo = ref(null)

onMounted(() => {
    getData()
})

function getData() {

    dataLoaded.value = false
    renderCharts.value = false
    showNiveauPie.value = false
    showCanalPie.value = false

    axiosIns.get('/crm_data', {
        params: {
            'periode': periode.value
        }
    }).then((res) => {
        seriesNiveau.value = []
        seriesCanal.value = []
        seriesCanalIns.value = []
        optionCanal.value.labels = []
        optionNiveau.value.labels = []
        seriesChartPie.value = []
        admission.value = res.data.feedbackAdmin
        ins_nonIns.value = { 'ins': res.data.ins_confirmed, 'nonIns': res.data.non_ins }
        action_type_respo.value = res.data.action_type_respo
        cardData.value = [
            { 'text': 'Total des élèves (prospects)', 'value': res.data.total_prospect },
            { 'text': 'Tests d\'admissions programmés', 'value': res.data.total_test },
            // { 'text': 'Taux de transformation ', 'value': res.data.transforl_prc + '%' },
            { 'text': 'Tests d\'admissions admis', 'value': res.data.feedbackAdmin.admis },
            { 'text': 'Inscriptions validées', 'value': res.data.ins_confirmed },
        ]
        let dt = [res.data.statusTestAdmission.done, res.data.statusTestAdmission.holding]

        dt.forEach((ele) => {
            if (ele > 0)
                seriesChartPie.value.push(ele)
        })

        console.log('seriesChartPie', seriesChartPie.value)

        // ###
        seriesChart2.value = [{
            name: 'Admis',
            data: [res.data.feedbackAdmin.admis, null]
        }, {
            name: 'Non Admis',
            data: [null, res.data.feedbackAdmin.nonAdmis]
        }]
        // // ###        
        seriesChart3.value = [
            {
                name: 'Inscription confirmèes',
                data: [res.data.ins_confirmed, null]
            }, {
                name: 'Non Inscripts',
                data: [null, res.data.non_ins]
            }
        ]
        // ###  
        seriesChart4.value = [{
            data: [
                res.data.total_prospect,
                res.data.totalVisit,
                res.data.totalInterview,
                res.data.total_test,
                res.data.ins_confirmed,
            ]
        },
        ]
        // ###  by niveau
        let labelsList = []
        // seriesCanal.value = res.data.prospect_by_canal
        Object.values(res.data.prospect_by_niveau).forEach((ele) => {
            if (ele.total) {
                seriesNiveau.value.push(ele.total)
                labelsList.push(ele.label)
            }
        })
        console.log(optionNiveau.value)
        optionNiveau.value.labels = labelsList

        let labelsCanal = []
        let labelsCanalIns = []
        // seriesCanal.value = res.data.prospect_by_canal
        Object.values(res.data.prospect_by_canal).forEach((ele) => {
            if (ele.total) {
                seriesCanal.value.push(ele.total)
                labelsCanal.push(ele.label)
            }
        })
        Object.values(res.data.insc_by_canal).forEach((ele) => {
            if (ele.total) {
                seriesCanalIns.value.push(ele.total)
                labelsCanalIns.push(ele.label)
            }
        })
        console.log(optionCanal.value)
        optionCanal.value.labels = labelsCanal
        optionCanalIns.value.labels = labelsCanalIns
        setTimeout(() => {
            renderCharts.value = true
            if (seriesNiveau.value.length > 0) {
                showNiveauPie.value = true
            }
            if (seriesCanal.value.length > 0) {
                showCanalPie.value = true
            }
        })
        tableauStatusHeader.value = res.data.headerTableStatus

        tableauStatusData.value = res.data.tableauStatus
        json_fields.value = res.data.json_fields
        data_fields.value = res.data.data_fields

        tableauByActions.value = Object.values(res.data.tableauActions.rows)
        tableauByActionsHeader.value = Object.values(res.data.tableauActions.header)
        console.log('tableauActions', res.data.tableauActions.rows)

        export_excel_canalByAction.value = res.data.export_excel_canalByAction


        dataLoaded.value = true
    }).finally(() => {
    })

}

watch(props, (newVal, oldVal) => {
    periode.value = props.periode
    dataLoaded.value = false
    getData()
    dataLoaded.value = true
})

</script>


<style>
.staticChart {
    display: flex;
    align-items: center;
    justify-content: start;
    width: 100% !important;
}

.adminBar {
    width: 80%;
    background-color: #114d96;
    color: white;
}

.nonAdminBar {
    width: 60%;
    background-color: #114d96c7;
    color: white;
}

.enAttente {
    width: 40%;
    background-color: #5895e0c7;
    color: white;
}

.adminBar,
.nonAdminBar,
.enAttente {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 50px;
    margin-right: 30px;
}

/* ############################ */
.insBar {
    height: 150px;
    background-color: #114d96;
    color: white;
    margin-left: 30px;
}

.nonInsBar {
    height: 80px;
    background-color: #114d96c7;
    color: white;

}

.insBar,
.nonInsBar {
    width: 100px;
}
</style>