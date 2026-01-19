<template>
    <h3 v-if="loaded" class="mb-5  mt-10">Ressources Humaines </h3>
    <div v-if="!loaded" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    <VRow v-if="loaded">
        <VCol cols="6" lg="6" md="6" sm="12">
            <VRow v-if="loaded">
                <VCol v-if="counts_cards.present" cols="12" lg="6" md="6" sm="6">
                    <DashCardPrc cardname="Total ressources humaines" :data="counts_cards.present.total" color="#3f51b5"
                        icon="tabler-user-check" />
                </VCol>
                <VCol v-if="counts_cards.present" cols="12" lg="6" md="6" sm="6">
                    <DashCardPrc cardname="Présents" :supinfo="counts_cards.present.prc"
                        :data="counts_cards.present.total_present" color="#2dcb73" icon="tabler-user-share" />
                </VCol>
                <VCol v-if="counts_cards.present" cols="12" lg="12" md="12" sm="12">
                    <DashCardPrc cardname="Absences répétés" :data="counts_cards.repeat_absence" color="#f6b749"
                        icon="tabler-user-share" />
                </VCol>
            </VRow>
        </VCol>
        <!-- $data['absents'] = ['total_absents' => 42  , 'justif' => 48 , 'not_justif' => 48 , 'retard' => 87.5 . '%' , 'sum_total' => 35 , 'moy_retard' => 10]; //moy is sum/count   -->


        <VCol v-if="counts_cards.absents" cols="6" lg="6" md="6" sm="12">
            <VCard style="height: 100%;">
                <VRow style="height: 100%;">
                    <VCol class='border-e border-b d-flex flex-column px-6 pt-6 pb-3' cols="6" lg="6" md="6" sm="12">
                        <div class="d-flex align-center justify-space-between">
                            <h1 class="font-weight-medium"> {{ counts_cards.absents.total_absents }} </h1>
                            <VAvatar color="color-sweetred" variant="tonal" size="42">
                                <VIcon style="font-weight: bold;" icon="tabler-user-cancel" />
                            </VAvatar>
                        </div>
                        <h3 class=" pt-8 font-weight-weight text-grey-800"> Total Absents </h3>
                        <div class="d-flex align-center gap-2 mt-auto">
                            <h5 class="text-success fs-xs mb-0">
                                <i class="ri-arrow-right-up-line fs-sm align-middle"></i>{{ ((counts_cards.present.total
                                    ? counts_cards.absents.total_absents / counts_cards.present.total : 0) * 100
                                ).toFixed(2) }}%
                            </h5>
                            <p class="text-muted mb-0 ">Absences/personel</p>
                        </div>
                    </VCol>
                    <VCol class='px-6 pt-6 pb-3 border-b d-flex flex-column ' cols="6" lg="6" md="6" sm="12">
                        <div class="d-flex align-center justify-space-between">
                            <h1 class="font-weight-medium"> {{ counts_cards.absents.justif }} </h1>
                            <VAvatar color="color-sweetred" variant="tonal" size="42">
                                <VIcon style="font-weight: bold;" icon="tabler-user-x" />
                            </VAvatar>
                        </div>
                        <h3 class=" pt-8 font-weight-weight text-grey-800"> Total Absents justifiés </h3>
                        <div class="d-flex align-center gap-2 mt-auto">
                            <h5 class="text-success fs-xs mb-0">
                                <i class="ri-arrow-right-up-line fs-sm align-middle"></i> {{
                                    (counts_cards.absents.total_absents > 0 ? (counts_cards.absents.justif /
                                        counts_cards.absents.total_absents) * 100 : 0).toFixed(2) }}%
                            </h5>
                            <p class="text-muted mb-0 ">Absents justifiés</p>
                        </div>
                    </VCol>
                    <VCol class='border-e d-flex flex-column px-6 pt-6 pb-3' cols="6" lg="6" md="6" sm="12">
                        <div class="d-flex align-center justify-space-between">
                            <h1 class="font-weight-medium"> {{ counts_cards.absents.not_justif }} </h1>
                            <VAvatar color="color-sweetred" variant="tonal" size="42">
                                <VIcon style="font-weight: bold;" icon="tabler-user-check" />
                            </VAvatar>
                        </div>
                        <h3 class=" pt-8 font-weight-weight text-grey-800"> Total Absents non justifiés </h3>
                        <div class="d-flex align-center gap-2 mt-auto">
                            <h5 class="text-success fs-xs mb-0">
                                <i class="ri-arrow-right-up-line fs-sm align-middle"></i> {{
                                    (counts_cards.absents.total_absents > 0 ? (counts_cards.absents.not_justif /
                                        counts_cards.absents.total_absents) * 100 : 0).toFixed(2) }}%
                            </h5>
                            <p class="text-muted mb-0 ">Absents non justifiés</p>
                        </div>
                    </VCol>
                    <VCol class=' px-6 pt-6 pb-3 d-flex flex-column' cols="6" lg="6" md="6" sm="12">
                        <div class="d-flex align-center justify-space-between">
                            <h1 class="font-weight-medium"> {{ counts_cards.absents.retard }} </h1>
                            <VAvatar color="warning" variant="tonal" size="42">
                                <VIcon style="font-weight: bold;" icon="tabler-clock-pause" />
                            </VAvatar>

                        </div>
                        <h3 class=" pt-8 font-weight-weight text-grey-800"> Total Retards </h3>
                        <div class="d-flex align-center gap-2 mt-auto">
                            <h5 class="text-success fs-xs mb-0">
                                <i class="ri-arrow-right-up-line fs-sm align-middle"></i>{{ ((counts_cards.present.total
                                    ? counts_cards.absents.retard / counts_cards.present.total : 0) * 100).toFixed(2) }}%
                            </h5>
                            <p class="text-muted mb-0 ">Retards/personel</p>
                        </div>
                    </VCol>
                </VRow>
            </VCard>
        </VCol>
    </VRow>

    <VCard v-if="loaded" class="mt-5">
        <h3 class="pa-3 mt-3 text-grey-600">Détails : </h3>
        <VTable v-if="loaded" class=" my-4 text-no-wrap pa-3" style="width: 100%" fixed-header max-height="60vh">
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
                    <td :class="['text-left']">
                        <span v-html="row['nom']" />
                    </td>
                    <td :class="'text-center'">
                        <span v-html="row['status']" />
                    </td>
                    <td :class="'text-center'">
                        <v-chip class="ma-2" color="primary" label>
                            <span v-html="row['comule']" />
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
import CommunicationHead from "@/views/analytics/communication/CommunicationHead.vue"
import DashCardPrc from "@/pages/components/dashCard_with_prc.vue"
let props = defineProps(['site', 'date'])
let loaded = ref(false)
let router = useRouter()
let date = ref(null)
let site = ref(null)
let counts_cards = ref({})
let table_details_t1 = ref({
    'header': [
        "Enseignant/Personnel",
        "Statut",
        "Absence cumulé ",
    ],
    'body': [

    ]
})
// let table_details_t1 = ref({
//     'header': [
//         "Titre note",
//         "Contenu résumé",
//         "Destinataires",
//         "Vues",
//         "Lien",
//     ],
//     'body': [

//     ]
// })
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
        .get("journalier_rh", {
            params: {
                site: site.value,
                date: date ? formatDate(date.value) : formatDate(new Date())
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }
            table_details_t1.value.body = Object.values(res.data.listPerso)

            counts_cards.value['present'] = res.data.presents
            counts_cards.value['absents'] = res.data.absents

            counts_cards.value['repeat_absence'] = res.data.repeat_absence

        }).catch((ex) => {

        })

    loaded.value = true
}
function formatDate(date) {

    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
</script>