<template>
    <h3 class=" mt-10">Vie Scolaire – Élèves</h3>
    <div v-if="!loaded" class="mt-5 w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    <VRow v-if="loaded" height="100%">
        <VCol cols="6">
            <QuatroCardStatisc class="mt-6" v-if="loaded" :counts_cards="counts_cards" />
        </VCol>

        <VCol cols="6">
            <TriCardStatisc class="mt-6" v-if="loaded" :counts_cards="counts_cards_2" />
        </VCol>
    </VRow>
    <VCard v-if="loaded" class=" mt-10 pa-4">
        <VRow >
            <VCol v-for="item in counts_cards_3" cols="4" class="d-flex flex-column align-center gap-1 ">
                <VAvatar :color="item.color" variant="tonal" size="42">
                    <VIcon style="font-weight: bold" :icon="item.icon" />
                </VAvatar>
                <h2>{{ item.count }}</h2>
                <h3 class="text-grey-800">{{ item.label }}</h3>
            </VCol>
        </VRow>
    </VCard>
    <VCard v-if="loaded" class="mt-5">
        <h3 class="pa-3 mt-3 text-grey-600">Détails : <v-chip v-if="table_details_t1.body.length > 0" class="ma-2"
                variant="outlined">
                <span>{{ table_details_t1.body.length + (' Absences et retards')}}</span>
            </v-chip></h3>
        <VTable v-if="loaded" class="table-abs  my-4 text-no-wrap pa-3" style="width: 100%" fixed-header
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
                        <span v-html="row['eleve']" />
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" variant="outlined" >
                            <span v-html="row['classe']" />
                        </v-chip>
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" :color="[row['type'] == 'Absence' ? 'color-sweetred' : 'warning']">
                            <span v-html="row['type']" />
                        </v-chip>
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" :color="[row['motif'] == 'Non justifiée' ? 'color-sweetred' : 'primary']"
                            variant="outlined">

                            <span v-html="row['motif']" />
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

import { onMounted, watch } from 'vue';
import axiosIns from "@/plugins/axios"
import { useRouter } from 'vue-router'
import QuatroCardStatisc from "@/pages/components/Quatro_Card_Statisc.vue"
import TriCardStatisc from "@/pages/components/Tri_Card_Statisc.vue"

let props = defineProps(['site', 'date'])
let loaded = ref(false)
let date = ref(null)
let site = ref(null)
let counts_cards = ref([])
let counts_cards_2 = ref([])
let counts_cards_3 = ref([])
let table_details_t1 = ref({
    'header': [
        "Élève",
        "Classe",
        "Type",
        "Motif",
    ],
    'body': [
    ]
})

onMounted(() => {
    date.value = props.date
    site.value = props.site
    getData()
})
watch(() => {
    date.value = props.date
    site.value = props.site
    getData()
})

function getData() {
    loaded.value = false

    axiosIns
        .get("vie_scolaire_eleve", {
            params: {
                site: site.value,
                date: date ? formatDate(date.value) : formatDate(new Date())
            }
        })
        .then(res => {
            table_details_t1.value.body = Object.values(res.data.absence_retard)
            counts_cards.value = [
                {
                    'icon': "tabler-user-cancel",
                    'color': 'warning',
                    'count': res.data.absences.total,
                    'prc': null,
                    'label': "Absences totales",
                },
                {
                    'icon': "tabler-user-check",
                    'color': 'success',
                    'count': res.data.absences.justifier,
                    'prc': null,
                    'label': "Absences justifiées",
                },
                {
                    'icon': "tabler-user-x",
                    'color': 'color-sweetred',
                    'count': res.data.absences.non_justifier,
                    'prc': null,
                    'label': "Absences non justifiées",
                },
                {
                    'icon': "tabler-repeat",
                    'color': '',
                    'count': res.data.absences.successive,
                    'prc': null,
                    'label': "Absences successives",
                }
            ]
            counts_cards_2.value = [

                {
                    'icon': "tabler-clock-pause",
                    'color': 'warning',
                    'count': res.data.retards.total,
                    'prc': null,
                    'label': "Total Retards",
                },
                {
                    'icon': "tabler-sum",
                    'color': 'color-gold',
                    'count': res.data.retards.cumule + '<span style="font-size:medium"> min </span> ',
                    'prc': null,
                    'label': "Comule Retards",
                },
                {
                    'icon': "tabler-circle-percentage",
                    'color': 'error',
                    'count': (res.data.retards.moyenne).toFixed(2) + '<span style="font-size:medium"> min </span> ',
                    'prc': null,
                    'label': "Moyenne Retards",
                }
            ]
            counts_cards_3.value = [
                {
                    'icon': "tabler-shield",
                    'color': 'primary',
                    'count': res.data.discipline.total,
                    'label': "Actions disciplinaires",
                },
                {
                    'icon': "tabler-shield-plus",
                    'color': 'info',
                    'count': res.data.discipline.positive,
                    'label': "Actions positives ",
                },
                {
                    'icon': "tabler-shield-minus",
                    'color': 'color-sweetred',
                    'count': res.data.discipline.negative,
                    'label': "Actions négatives",
                }
            ]
        }).catch((ex) => {
            
        }).finally(()=>{
            loaded.value = true
        })


    // table_details_t1.value = []
}
function formatDate(date) {

    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
</script>


<style>
.table-abs.v-table .v-table__wrapper table thead tr th {
    position: sticky !important;
    top: 0 !important;
    /* color so header is visible */
    z-index: 2 !important;
    /* keep header on top */
}

.table-abs.v-table {
    max-height: 300px;
    overflow: auto;
}
</style>