<template>
    <h3 class="mb-5  mt-10">  Réclamations & Demandes Parents</h3>

    <div v-if="!loadedPage" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>

    <VCard v-if="loadedPage" class=" mt-5 pa-4">
        <h3 class="mb-6">Demandes en attente à ce jour</h3>
        <VRow v-if="loadedPage">
            <VCol v-for="item in counts_cards_3" cols="4" class="d-flex flex-column align-center gap-1 ">
                <VAvatar :color="item.color" variant="tonal" size="42">
                    <VIcon style="font-weight: bold" :icon="item.icon" />
                </VAvatar>
                <h2>{{ item.count }}</h2>
                <h3 class="text-grey-800">{{ item.label }}</h3>
            </VCol>
        </VRow>
    </VCard>

    <VRow v-if="loadedPage" class="mt-5">
        <VCol cols="6" md="6" sm="12">
            <VCard class="pa-5">
                <section>
                    <div class="d-flex align-center justify-space-between">
                        <div>
                            <h3>Demandes Enseignants</h3>
                            <h5 class="text-secondary font-weight-medium mt-1"> Le : {{ formatDate(date) }} </h5>
                        </div>

                        <v-chip color="info" size="40" class="pa-2 my-3" label>
                            <v-icon icon="mdi-human-male-board"></v-icon>
                        </v-chip>
                    </div>
                </section>
                <VRow class="mt-5 mb-3 ">
                    <VCol cols="7">
                        <h1> {{ counts_cards_2.total }}</h1>
                        <h3 style="color:var(--v-theme-grey-900)" class="font-weight-medium">Total Demandes</h3>
                        <section class="mt-6">
                            <div class="d-flex align-center gap-4 ">
                                <v-chip color="success" size="40" class="pa-2 my-3" label>
                                    <v-icon icon="tabler-check"></v-icon>
                                </v-chip>
                                <div>
                                    <p class="ma-0 font-weight-bold" style="color:#616161">{{ counts_cards_2.done }}</p>
                                    <p class="font-weight-bold ma-0" style="color:#424242">Demandes traitées </p>
                                </div>
                            </div>
                            <div class="d-flex align-center gap-4 ">
                                <v-chip color="warning" size="40" class="pa-2 my-3" label>
                                    <v-icon icon="tabler-progress"></v-icon>
                                </v-chip>
                                <div>
                                    <p class="ma-0 font-weight-bold" style="color:#616161">{{ counts_cards_2.progress }}
                                    </p>
                                    <p class="font-weight-bold ma-0" style="color:#424242">Demandes en attente </p>
                                </div>
                            </div>
                        </section>
                    </VCol>

                    <VCol cols="5" v-if="renderChart" class='d-flex flex-column align-end'>

                        <v-tooltip text="Prc % demandes enseignants par raport au total des demandes" location="start">
                            <template v-slot:activator="{ props }">
                                <v-icon icon="mdi-information-outline" v-bind="props"></v-icon>
                            </template>
                        </v-tooltip>
                        <VueApexCharts v-if="renderChart" height="250px" width="200px" :series="series_ens"
                            :options="chartOptions" />

                    </VCol>

                </VRow>

            </VCard>
        </VCol>
        <VCol cols="6" md="6" sm="12">
            <VCard class="pa-5">
                <section>
                    <div class="d-flex align-center justify-space-between">
                        <div>
                            <h3>Demandes parents</h3>
                            <h5 class="text-secondary font-weight-medium mt-1"> Le : {{ formatDate(date) }} </h5>
                        </div>
                        <v-chip color="success" size="40" class="pa-2 my-3" label>
                            <v-icon icon="mdi-human-male-boy"></v-icon>
                        </v-chip>
                    </div>
                </section>
                <VRow class="mt-5 mb-3 ">
                    <VCol cols="7">
                        <h1> {{ counts_cards_1.total }}</h1>
                        <h3 style="color:var(--v-theme-grey-900)" class="font-weight-medium">Total Demandes</h3>
                        <section class="mt-6">

                            <div class="d-flex align-center gap-4 ">
                                <v-chip color="success" size="40" class="pa-2 my-3" label>
                                    <v-icon icon="tabler-check"></v-icon>
                                </v-chip>
                                <div>
                                    <p class="ma-0 font-weight-bold" style="color:#616161">{{ counts_cards_1.done }}</p>
                                    <p class="font-weight-bold ma-0" style="color:#424242">Demandes traitées </p>
                                </div>
                            </div>
                            <div class="d-flex align-center gap-4 ">
                                <v-chip color="warning" size="40" class="pa-2 my-3" label>
                                    <v-icon icon="tabler-progress"></v-icon>
                                </v-chip>
                                <div>
                                    <p class="ma-0 font-weight-bold" style="color:#616161">{{ counts_cards_1.progress }}
                                    </p>
                                    <p class="font-weight-bold ma-0" style="color:#424242">Demandes en attente </p>
                                </div>
                            </div>
                        </section>
                    </VCol>

                    <VCol cols="5" v-if="renderChart" class="d-flex flex-column align-end">
                        <v-tooltip text="Prc % demandes parents par raport au total des demandes " location="start">
                            <template v-slot:activator="{ props }">
                                <v-icon icon="mdi-information-outline" v-bind="props"></v-icon>
                            </template>
                        </v-tooltip>
                        <VueApexCharts v-if="renderChart" width="200px" height="250px" :series="series_parent"
                            :options="chartOptions" />

                    </VCol>

                </VRow>

            </VCard>
        </VCol>
    </VRow>

    <VCard v-if="loadedPage" class="mt-5">
        <h3 class="pa-3 mt-3 text-grey-600">Réclamations détaillées :
            <v-chip v-if="table_details_t1.body.length > 0" class="ma-2" variant="outlined">
                <span>{{ table_details_t1.body.length + (' Réclamations ') }}</span>
            </v-chip>
        </h3>
        <VTable v-if="loadedPage" class="table-abs  my-4 text-no-wrap pa-3" style="width: 100%" fixed-header
            max-height="60vh">
            <thead class="text-uppercase">
                <tr style="background-color: #F4F4F4;">
                    <th style="background-color: #F4F4F4;" v-for="(title, index) in table_details_t1.header"
                        :key="index" scope="col" :class="[index == 0 ? 'text-left' : 'text-center']">
                        {{ title }}
                    </th>
                </tr>
            </thead>
            <tbody v-if="table_details_t1.body.length > 0">
                <tr v-for="(row, index) in table_details_t1.body" :key="index">
                    <td class="text-left">
                            <span v-html="row['nom']" />
                    </td>
                    <td class="text-center">
                            <span v-html="row['subject']" />
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" variant="outlined" :color="[row['status'] == 'Traitée' ? 'success' : 'primary']" >
                            <span v-html="row['status']" />
                        </v-chip>
                    </td>
                </tr>
            </tbody>
            <tfoot v-else>
                <tr>
                    <td colspan="8" class="text-center text-body-1">
                        Il n y'a aucune donnée
                    </td>
                </tr>
            </tfoot>
        </VTable>
    </VCard>
    <VCard v-if="loadedPage" class="mt-5">
        <h3 class="pa-3 mt-3 text-grey-600">Demandes Parents :
            <v-chip v-if="table_details_t2.body.length > 0" class="ma-2" variant="outlined">
                <span>{{ table_details_t2.body.length + (' Demandes Parents') }}</span>
            </v-chip>
        </h3>
        <VTable v-if="loadedPage" class="table-abs  my-4 text-no-wrap pa-3" style="width: 100%" fixed-header
            max-height="60vh">
            <thead class="text-uppercase">
                <tr style="background-color: #F4F4F4;">
                    <th style="background-color: #F4F4F4;" v-for="(title, index) in table_details_t2.header"
                        :key="index" scope="col" :class="[index == 0 ? 'text-left' : 'text-center']">
                        {{ title }}
                    </th>
                </tr>
            </thead>
            <tbody v-if="table_details_t2.body.length > 0">
                <tr v-for="(row, index) in table_details_t2.body" :key="index">
                    <td class="font-weight-bold text-left">
                        <span  v-html="row['type']" />
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" color="" label>
                            <span v-html="row['nombre']" />
                        </v-chip>
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" color="success" label>
                            <span v-html="row['done']" />
                        </v-chip>
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" color="primary" label>

                            <span v-html="row['progress']" />
                        </v-chip>

                    </td>
                </tr>
            </tbody>
            <tfoot v-else>
                <tr>
                    <td colspan="8" class="text-center text-body-1">
                        Il n y'a aucune donnée
                    </td>
                </tr>
            </tfoot>
        </VTable>
    </VCard>
</template>

<script setup>
import { onMounted, watch, shallowRef, toRef } from 'vue';
import axiosIns from "@/plugins/axios"
import { useRouter } from 'vue-router'
import VueApexCharts from "vue3-apexcharts"

const collapse = shallowRef(false)
const tooltipLocation = toRef(() => collapse.value ? 'bottom' : 'left')

const dialActions = [
    { color: 'success', icon: '$success', tooltip: 'Share feedback' },
    { color: 'warning', icon: 'mdi-alert', tooltip: 'Report problem' },
    { color: 'purple', icon: 'mdi-bell', tooltip: 'Open notifications' },
]

let props = defineProps(['site', 'date'])
let loadedPage = ref(false)
let renderChart = ref(false)
let router = useRouter()
let date = ref(null)
let site = ref(null)
let counts_cards_1 = ref({
    total: 0,
    done: 0,
    progress: 0,
})
let counts_cards_2 = ref({
    total: 0,
    done: 0,
    progress: 0,
})
let counts_cards_3 = ref([
    {
        'icon': "tabler-shield",
        'color': 'primary',
        'count': 0,
        'label': "Total Demandes",
    },
    {
        'icon': "tabler-shield-plus",
        'color': 'info',
        'count': 0,
        'label': "Demandes Parents  ",
    },
    {
        'icon': "tabler-shield-minus",
        'color': 'color-sweetred',
        'count': 0,
        'label': "Demandes Internes",
    }
])

let series_ens = ref([0])
let series_parent = ref([0])

let chartOptions = ref(
    {
        chart: {
            height: 350,
            type: 'radialBar',
            offsetY: -10
        },
        plotOptions: {
            radialBar: {
                startAngle: -135,
                endAngle: 135,
                dataLabels: {
                    name: {
                        fontSize: '16px',
                        color: undefined,
                        offsetY: 120
                    },
                    value: {
                        offsetY: 76,
                        fontSize: '22px',
                        color: undefined,
                        formatter: function (val) {
                            return val + "%";
                        }
                    }
                }
            }
        },
        fill: {
            type: 'gradient',
            gradient: {
                shade: 'dark',
                shadeIntensity: 0.15,
                inverseColors: false,
                opacityFrom: 1,
                opacityTo: 1,
                stops: [0, 50, 65, 91]
            },
        },
        stroke: {
            dashArray: 4
        },
        labels: [''],
    }
)
let table_details_t1 = ref({
    'header': [
        "Élève/Classe",
        "Sujet",
        "Statut",
    ],
    'body': []
})

let table_details_t2 = ref({
    'header': [
        "Type",
        "Nombre",
        "Résolu",
        "En attente",
    ],
    'body': []
})

function getData() {


    loadedPage.value = false
    renderChart.value = false

    axiosIns
        .get("dsk_rapport_journalie", {
            params: {
                site: site.value,
                date: date ? formatDate(date.value) : formatDate(new Date())
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }

            counts_cards_1.value = res.data.dsk_parent
            counts_cards_2.value = res.data.dsk_teacher
            let $total =  res.data.dsk_parent.total + res.data.dsk_teacher.total
            counts_cards_3.value[0].count = res.data.dsk_at_today.total
            counts_cards_3.value[1].count = res.data.dsk_at_today.interne
            counts_cards_3.value[2].count = res.data.dsk_at_today.parent
            series_parent.value = $total &&  counts_cards_1.value.total > 0 ? [((counts_cards_1.value.total / $total) * 100).toFixed(2)] : [0]
            console.log(series_ens.value, series_parent.value)
            series_ens.value = $total && counts_cards_2.value.total > 0  ? [((counts_cards_2.value.total / $total) * 100).toFixed(2)] : [0]
            table_details_t1.value.body = Object.values(res.data.reclam_list)
            table_details_t2.value.body = Object.values(res.data.group_dsk_parent)
            console.log(table_details_t1.value, table_details_t2.value)

            setTimeout(() => {
                renderChart.value = true
            }, 500)
        }).catch((ex) => {

        }).finally(() => {
            loadedPage.value = true

        })
    loadedPage.value = true


}
onMounted(() => {
    date.value = props.date
    site.value = props.site
    getData()
})
watch(() => {
    if ((date.value != props.date) || (site.value != props.site))
        date.value = props.date
    site.value = props.site
    console.log(date.value)
    getData()
})

function formatDate(date) {

    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
</script>