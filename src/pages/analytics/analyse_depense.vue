<template>
    <VRow class="d-flex align-center justify-end">
        <VCol cols="3" v-if="filterLoaded && sites.length > 1">
            <VSelect v-if="filterLoaded && sites.length > 1" v-model="site" clearable :items="sites" label="Sites" />
        </VCol>
        <VCol cols="3">
            <VSelect v-model="promotion" :items="promotions" label="Promotion" />
        </VCol>
        <VCol cols="3">
            <VueDatePicker v-model="date" range :preset-ranges="presetRanges">
                <template #yearly="{ label, range, presetDateRange }">
                    <span @click="presetDateRange(range)">{{ label }}</span>
                </template>
            </VueDatePicker>
        </VCol>
        <VCol cols="1">
            <VBtn style="width: 100%" @click="getData">
                <VIcon v-if="true" size="24" icon="tabler-search" />
                <VProgressCircular v-else color="purple" size="24" indeterminate />

                <!-- Rechercher -->
            </VBtn>
        </VCol>
    </VRow>

    <VRow class="mt-15">
        <!-- 09/01/2025, 01:00  -  01/30/2026, 01:00 -->
        <VCol cols="12" lg="12" md="12" sm="12">
            <VCard style="min-height: 600px;">
                <VCardTitle class="pt-5">
                    <h3>Dépenses par rubrique</h3>
                </VCardTitle>
                <VCardText v-if="showCanalPie" class="pt-10">
                    <PieFullChart :series="rubrique_pro.series" :labels="rubrique_pro.labels"></PieFullChart>
                </VCardText>
                <VCardText class="pt-10" v-else>
                    <ImgEmpty style="height:300px"></ImgEmpty>
                </VCardText>
            </VCard>
        </VCol>

        <VCol cols="12" lg="12" md="12" sm="12">
            <VCard title="" style="min-height: 600px;">
                <VCardTitle class="pt-5">
                    <VRow>
                        <VCol cols="6">
                            <h3>Dépenses Par Sous Rubrique</h3>
                        </VCol>
                        <VCol cols="6">
                            <VSelect v-model="rubrique" clearable :items="rubriques" label="Rubrique" />
                        </VCol>
                    </VRow>

                </VCardTitle>
                <VCardText class="pt-10" v-if="showCanalPie2">
                    <PieFullChart :series="rubrique_sub_data.series" :labels="rubrique_sub_data.labels"></PieFullChart>
                </VCardText>
                <VCardText class="pt-10" v-else>
                    <ImgEmpty style="height:300px"></ImgEmpty>
                </VCardText>

            </VCard>
        </VCol>

        <VCol cols="12" lg="12" md="12" sm="12">
            <VCard title="" style="min-height: 600px;">
                <VCardTitle class="pt-5">
                    <VRow>
                        <VCol cols="6">
                            <h3>Dépenses par prestataire</h3>
                        </VCol>

                    </VRow>

                </VCardTitle>
                <VCardText class="pt-10" v-if="showCanalPie3">
                    <PieFullChart :series="prestatire_data.series" :labels="prestatire_data.labels"></PieFullChart>
                </VCardText>
                <VCardText class="pt-10" v-else>
                    <ImgEmpty style="height:300px"></ImgEmpty>
                </VCardText>

            </VCard>
        </VCol>

        <VCol cols="12" lg="12" md="12" sm="12">
            <VCard title="" style="min-height: 600px;">
                <VCardTitle class="pt-5">
                    <VRow>
                        <VCol cols="6">
                            <h3>Dépenses Par mode de paiement</h3>
                        </VCol>

                    </VRow>

                </VCardTitle>
                <VCardText class="pt-10" v-if="showCanalPie4">
                    <PieFullChart :series="modepaiement_data.series" :labels="modepaiement_data.labels"></PieFullChart>
                </VCardText>
                <VCardText class="pt-10" v-else>
                    <ImgEmpty style="height:300px"></ImgEmpty>
                </VCardText>
            </VCard>
        </VCol>

        <VCol cols="12" lg="12" md="12" sm="12">
            <VCard title="" style="min-height: 600px;">
                <VCardTitle class="pt-5">
                    <VRow>
                        <VCol cols="6">
                            <h3>Dépenses par jour</h3>
                        </VCol>

                    </VRow>

                </VCardTitle>
                <VCardText class="pt-10" v-if="showChart">
                    <LineChart :series="by_day_data.series" :labels="by_day_data.labels"></LineChart>
                </VCardText>
                <VCardText class="pt-10" v-else>
                    <ImgEmpty style="height:300px"></ImgEmpty>
                </VCardText>

            </VCard>
        </VCol>

    </VRow>

</template>



<script setup>
import { onMounted, watch } from 'vue';
import axiosIns from "@/plugins/axios"
import { useRouter } from 'vue-router'
import { endOfMonth, setMonth, startOfMonth, subMonths } from "date-fns"
import VueApexCharts from 'vue3-apexcharts'
import ImgEmpty from "@/pages/components/ImgEmpty.vue"
import PieFullChart from "@/views/analytics/charts/pie-full.vue"
import LineChart from "@/views/analytics/charts/chart-line.vue"
import { DatetimeFormat } from 'vue-i18n';


let showCanalPie = ref(false)
let showCanalPie2 = ref(false)
let showCanalPie3 = ref(false)
let showCanalPie4 = ref(false)
let showChart = ref(true)
let filterLoaded = ref(false)
let loaded = ref(false)
let router = useRouter()
let sites = ref([])
let site = ref(null)
let promotions = ref([])
let promotion = ref(null)


let tod = new Date()
tod.setMonth(tod.getMonth() - 1)


// let date = ref([new Date(), tod]);
let date = ref([new Date('2025-09-01'), new Date('2026-01-31')]);

const startDate = new Date();
const endDate = new Date(new Date().setDate(startDate.getDate() + 7));
const presetRanges = ref([
    { label: "Aujourd'hui", range: [new Date(), new Date()] },
    {
        label: "Ce mois",
        range: [startOfMonth(new Date()), endOfMonth(new Date())],
    },
    {
        label: "Le mois dernier",
        range: [
            startOfMonth(subMonths(new Date(), 1)),
            endOfMonth(subMonths(new Date(), 1)),
        ],
    },
    {
        label: "Période",
        range: [startDate, endDate],
    },
])

let rubrique_pro = ref({ series: [], labels: [] });
let rubrique_sub_data = ref({ series: [], labels: [] });
let prestatire_data = ref({ series: [], labels: [] });
let modepaiement_data = ref({ series: [], labels: [] });
let by_day_data = ref({
    series: [
        {
            'name': 'par jour',
            'data': []
        }
    ], labels: []
});


let optionPeriode = ref({
    chart: {
        height: 350,
        type: 'line',
        dropShadow: {
            enabled: true,
            color: '#000',
            top: 18,
            left: 7,
            blur: 10,
            opacity: 0.5
        },
        zoom: {
            enabled: false
        },
        toolbar: {
            show: false
        }
    },
    colors: ['#77B6EA', '#545454'],
    dataLabels: {
        enabled: true,
    },
    stroke: {
        curve: 'smooth'
    },
    title: {
        text: '',
        align: 'left'
    },
    grid: {
        borderColor: '#e7e7e7',
        row: {
            colors: ['#f3f3f3', 'transparent'], // takes an array which will be repeated on columns
            opacity: 0.5
        },
    },
    markers: {
        size: 1
    },
    xaxis: {
        categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
        title: {
            text: 'Month'
        }
    },
    yaxis: {
        title: {
            text: 'Temperature'
        },
        min: 5,
        max: 40
    },
    legend: {
        position: 'top',
        horizontalAlign: 'right',
        floating: true,
        offsetY: -25,
        offsetX: -5
    }
})


let optionModePaiement = ref({

    labels: [],
    responsive: [{
        breakpoint: 480,
        options: {
            chart: {
            },
            legend: {
                show: false,
                position: 'bottom'
            }
        }
    }],

    colors: ['#2c9aff', '#ffcf5c', '#4f5d70', '#105694', '#d4e157', '#28dac6', '#9e69fd', '#ff9800', '#26c6da', '#ff8131', '#28c76f', '#ff1f1f', '#84d0ff', '#edf1f4', '#ff9f43']

})

onMounted(() => {
    filterLoaded.value = false
    getSites()
    getPromotions()
    filterLoaded.value = true
    getData()
})

// let depense_by_rubrique = ref([])
let rubriques = ref([])
let rubrique = ref(null)

function getData() {

    formatDates(date.value)
    axiosIns.get('/rapport_depenses', {
        params: {
            'date': date.value,
            'promotion': promotion.value
        }
    }).then(({ data }) => {
        // ---------- init ---------------
        rubriques.value = data.rubriques
        // -------------------------------
        showCanalPie.value = false
        rubrique_pro.value = { series: [], labels: [] }
        rubrique_pro.value.labels = data.by_rubrique.label
        let totalseries = 0;
        Object.values(data.by_rubrique.data).forEach(element => {
            totalseries += parseInt(element)
            rubrique_pro.value.series.push(parseInt(element))
        });
        if (totalseries > 0) {
            setTimeout(() => {
                showCanalPie.value = true
            })
        }

    })
    // -------------------------------
    getByDay()
    // -------------------------------
    getBySub()
    // -------------------------------
    getByprestatire()
    // -------------------------------
    getMode()
}

// ################################
let depense_by_sub_rubrique = ref([])

watch(rubrique, () => {
    getBySub()
})

function getBySub() {

    formatDates(date.value)
    axiosIns.get('/rapport_depenses_sub', {
        params: {
            'date': date.value,
            'promotion': promotion.value,
            'rubrique': rubrique.value
        }
    }).then(({ data }) => {
        // ---------- init ---------------
        depense_by_sub_rubrique.value = []
        showCanalPie2.value = false

        rubrique_sub_data.value = { series: [], labels: [] }
        rubrique_sub_data.value.labels = data.by_sub_rubrique.label
        let totalseries = 0;

        Object.values(data.by_sub_rubrique.data).forEach(element => {
            totalseries += parseInt(element)
            rubrique_sub_data.value.series.push(parseInt(element))
        });

        if (totalseries > 0) {
            setTimeout(() => {
                showCanalPie2.value = true
            })
        }

    })

}

function getByprestatire() {
    axiosIns.get('/rapport_depenses_prestataire', {
        params: {
            'date': date.value,
            'promotion': promotion.value,
            'site': site.value
        }
    }).then(({ data }) => {

        showCanalPie3.value = false

        prestatire_data.value = { series: [], labels: [] }
        prestatire_data.value.labels = data.by_prestataire.labels
        let totalseries = 0;

        Object.values(data.by_prestataire.data).forEach(element => {
            totalseries += parseInt(element)
            prestatire_data.value.series.push(parseInt(element))
        });
        if (totalseries > 0) {
            setTimeout(() => {
                showCanalPie3.value = true
            })
        }
    })

}
function getMode() {
    axiosIns.get('/rapport_depenses_byMode', {
        params: {
            'date': date.value,
            'promotion': promotion.value,
            'site': site.value
        }
    }).then(({ data }) => {

        showCanalPie4.value = false
        modepaiement_data.value = { series: [], labels: [] }
        modepaiement_data.value.labels = data.by_mode.labels
        let totalseries = 0;

        Object.values(data.by_mode.data).forEach(element => {
            totalseries += parseInt(element)
            modepaiement_data.value.series.push(parseInt(element))
        });
        if (totalseries > 0) {
            setTimeout(() => {
                showCanalPie4.value = true
            })
        }
    })

}
let data_depenceperiode = ref(
    [
        {
            name: "High - 2013",
            data: [28, 29, 33, 36, 32, 32, 33]
        },
        {
            name: "Low - 2013",
            data: [12, 11, 14, 18, 17, 13, 13]
        }
    ]
)
function getByDay() {
    axiosIns.get('/rapport_depenses_byDay', {
        params: {
            'date': date.value,
            'promotion': promotion.value,
            'site': site.value
        }
    }).then(({ data }) => {

        showChart.value = false
        by_day_data.value = {
            series: [
                {
                    'name': 'par jour',
                    'data': []
                }
            ], labels: []
        }
        by_day_data.value.labels = data.by_day.labels

        let totalseries = 0;

        Object.values(data.by_day.data).forEach(element => {
            totalseries += parseInt(element)
            by_day_data.value.series[0].data.push(parseInt(element))
        });
        if (totalseries > 0) {
            setTimeout(() => {
                showChart.value = true
            }, 100);
        }
    })

}

// ################################

async function getPromotions() {
    let res = await axiosIns
        .get('getPromotions')
    const getPromo = res.data
    promotions.value = getPromo.promotions
    promotion.value = getPromo.promo_actuelle
    filterLoaded.value = true
}
async function getSites() {
    let res = await axiosIns
        .get('getSites')
    const getSites = res.data
    sites.value = getSites.sites
}

function formatDate(dt) {
    if (!dt)
        dt = new Date
    let n_dt = new Date(dt)
    let year = n_dt.getFullYear();
    let month = String(n_dt.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(n_dt.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
function formatDates(dates) {

    dates.forEach((element, index) => {
        date.value[index] = formatDate(element)
    });
}


// function getRandomInt(max) {
//   return Math.floor(Math.random() * max);
// }
</script>