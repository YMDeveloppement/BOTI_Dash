<script setup>
import axiosIns from "@/plugins/axios"
import EvolutionCompo from "@/views/analytics/analyse_evaluation_classe/evolutionCompo.vue"
import MinMaxMoyClasses from "@/views/analytics/analyse_evaluation_classe/min_max_moy_classes.vue"
import MoyClasseMatiere from "@/views/analytics/analyse_evaluation_classe/moyClasseMatiere.vue"
import ScoreNotesClasse from "@/views/analytics/analyse_evaluation_classe/score_notes_classe.vue"
import { ref } from "vue"
import { useRouter } from "vue-router"
import VueApexCharts from "vue3-apexcharts"

const router = useRouter()
let loaded = ref(false)
const authorised = ref(false)
let siteLoaded = ref(false)
let loadedT1 = ref(false)

let tabActive = ref(1)
let tab = ref(null)

// variable filter
let sites = ref([])
let site = ref(null)
let site_ens = ref(null)

let cycles = ref([])
let cycle = ref(null)

let evaluations = ref([])
let evaluation = ref(null)

let semestres = ref([])
let semestre = ref(null)
let chartOptions = ref({})
let series = ref({})

// table1
let table1 = ref({})
let graphData = ref([])
let graphLabel = ref({})

//
let niveaux = ref([])
let niveau = ref(null)
const realtimeChart = ref(null)

let hasClasse = ref(false)

let labels = ref([])

let showMoyClasse = ref(true)
function showTab(event){
    tabActive.value = event.target.getAttribute('data-value') 
}
onMounted(async () => {
    router.push("/analytics/new_classe_eval")

    getSite()
    getCycle()
    //   getNiveaux()
    getClasseMoyennes()
})

let getNiveaux = async () => {
    axiosIns
        .get("/getNiveauxPro")
        .then(res => {
            niveaux.value = res.data.niveaux
            niveau.value = niveaux.value[0].value
            siteLoaded.value = true
        })
        .catch(err => {
            console.log(err)
        })
}
let getSite = async () => {
    axiosIns
        .get("/getSites")
        .then(res => {
            sites.value = res.data.sites
            siteLoaded.value = true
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
function forceRerender() {
    this.componentKey += 1
}
let label = ref()
let componentKey = ref(0)
async function getClasseMoyennes() {
    axiosIns
        .get("/getClasseMoyennes", {
            params: {
                site: site.value,
                niveau: niveau.value,
                semestre: semestre.value,
            },
        })
        .then(async res => {
            if (res.data.authorised === false) {
                authorised.value = false
                router.push("/")
            }
            loadedT1.value = false
            if (semestres.value.length < 1) {
                semestres.value = res.data.semestres
            }

            // table
            table1.value.headers = res.data.headers
            table1.value.body = res.data.body

            // graph
            graphLabel.value = res.data.graphtb1.labels
            graphData.value = res.data.graphtb1.data
            console.log(semestre.value)

            // semestre.value = res.data.semestreSelected
            authorised.value = true

            labels.value = {
                chart: {
                    id: "basic-bar",
                },
                xaxis: {
                    categories: graphLabel.value,
                },

                legend: {
                    position: "top",
                    horizontalAlign: "right",
                    floating: true,
                    offsetY: -25,
                    offsetX: -5,
                },
            }

            chartOptions.value = {
                chart: {
                    id: "basic-bar",
                    dropShadow: {
                        enabled: true,
                        color: "#000",
                        top: 18,
                        left: 7,
                        blur: 10,
                        opacity: 0.5,
                    },
                    zoom: {
                        enabled: false,
                    },
                    toolbar: {
                        show: false,
                    },
                },
                colors: [
                    "#02d871",
                    "#1e3d73",
                    "#309cf3",
                    "#ff00ff",
                    "#f9ae02",
                    "#99a7ca",
                    "#fa7c04",
                    "#00d5ab",
                    "#fb1f4c",
                    "#1e7fe4",
                ],
                dataLabels: {
                    enabled: true,
                },
                stroke: {
                    curve: "smooth",
                },
                title: {
                    text: "",
                    align: "left",
                },
                grid: {
                    borderColor: "#e7e7e7",
                    row: {
                        colors: ["#f3f3f3", "transparent"], // takes an array which will be repeated on columns
                        opacity: 0.5,
                    },
                },
                markers: {
                    size: 1,
                },
                stroke: {
                    curve: "smooth",
                },
                xaxis: {
                    categories: graphLabel.value,
                },
                legend: {
                    position: "top",
                    horizontalAlign: "right",
                    floating: true,
                    offsetY: -25,
                    offsetX: -5,
                },
            }

            series.value = graphData.value

            // await realtimeChart.value.refresh()
            label.value = label.value + " " + label.value
            loadedT1.value = true

            // loaded.value = true
        })
        .catch(err => {
            console.log(err)
        })
}
</script>

<template>
    <div>
        <!-- Main Title -->
        <VRow>
            <VCol cols="12">
                <VCard class="pa-4 mainTitle ">
                    <!-- title -->
                    <VRow>
                        <VCol cols="12">
                            <h1 class="text-h5 font-weight-black" style="color : white">
                                Analyse des notes par classe :
                            </h1>
                        </VCol>
                    </VRow>
                </VCard>
            </VCol>
        </VRow>

        <!-- compo 1  -->
        <VCard class="mt-5">
            <!-- filter tb1 -->

            <VRow>
                <VCol cols="12">
                    <VCard class="pa-3 ">
                        <!-- title -->
                        <VRow>
                            <VCol cols="11">
                                <h4 class="text-start">
                                    Suivi des moyennes par évaluation : {{ tab }}
                                </h4>
                            </VCol>
                            <VCol cols="1">
                                <VIcon
                                    :icon="showMoyClasse ? 'tabler-chevron-compact-up' : 'tabler-chevron-compact-down'"
                                    color="secondary" @click="() => showMoyClasse = !showMoyClasse" />
                            </VCol>
                        </VRow>
                    </VCard>
                </VCol>
            </VRow>
            <div v-if="showMoyClasse" class="pa-3 boxData">
                <VRow>
                    <VCol cols="12">
                        <div class="pa-4 mt-5 ">
                            <!-- filter -->
                            <VRow justify="end">
                                <VCol cols="2">
                                    <VSelect v-if="siteLoaded && sites.length > 1" v-model="site" clearable
                                        :items="sites" label="Sites" />
                                </VCol>
                                <VCol cols="3">
                                    <VSelect  v-model="cycle" :items="cycles" label="Cycle" />

                                </VCol>
                                <VCol cols="3">
                                    <VSelect  v-model="niveau" :items="niveaux" label="Niveaux" />
                                </VCol>
                                <VCol cols="3">
                                    <VSelect  v-model="semestre" :items="semestres" label="Semestre" />
                                </VCol>
                                <VCol cols="1">
                                    <VBtn @click="getClasseMoyennes">
                                        <VIcon size="28" icon="tabler-search" />
                                    </VBtn>
                                </VCol>
                            </VRow>
                        </div>
                    </VCol>
                </VRow>
                <div class="d-flex gap-3 justify-center mt-7">
                   <v-btn style="background-color: transparent !important;"><p data-value = '1' :class="(tabActive == 1 ? 'borderActive ' : ' ')+'text-subtitle-1 pointer font-weight-black ma-0' " @click="showTab">Tableau de données</p></v-btn>
                   <v-btn style="background-color: transparent !important;"><p data-value = '2' :class="(tabActive == 2 ? 'borderActive ' : ' ')+'text-subtitle-1 pointer font-weight-black ma-0' " @click="showTab">Analyse en graphique</p></v-btn>
                </div>
                <!-- * -->
                 <div v-if="showMoyClasse">
                     <VRow v-show="tabActive == 1">
                         <VCol cols="12">
                             <VCard v-if="loadedT1" class="mt-2 pa-2">
                                 <VTable v-if="table1.body.length > 0" class="text-no-wrap invoice-list-table"
                                     style="width: 100%" fixed-header height="max-content">
                                     <thead class="text-uppercase">
                                         <tr>
                                             <th v-for="(val, index) in table1.headers" :key="index"
                                                 class="border text-center" :colspan="val.colspan">
                                                 {{ val }}
                                             </th>
                                         </tr>
                                     </thead>
                                     <tbody>
                                         <tr v-for="(row, rowIndex) in table1.body" :key="rowIndex">
                                             <td v-for="(val, index) in row" :key="index"
                                                 :class="(val > 0 ? ' text-subtitle-1 font-weight-black black ' : '') + 'text-center'"
                                                 :colspan="val.colspan">
                                                 {{ val }}
                                             </td>
                                         </tr>
                                     </tbody>
                                 </VTable>
                                 <div v-else class="pa-6 text-center">
                                     <h4>
                                         Ce niveau ne contient aucune classe (choisissez un autre niveau)
                                     </h4>
                                 </div>
                             </VCard>
                             <VCard v-else class="pa-6 text-center">
                                 <VProgressCircular indeterminate />
                             </VCard>
                         </VCol>
                     </VRow>
                     <!-- * -->
                     <VRow v-show="tabActive == 2">
                         <VCol cols="12">
                             <VCard v-if="series.length > 0" class="mt-2 pa-2">
                                 <VueApexCharts height="300" type="line" :series="series" :options="chartOptions" />
                             </VCard>
                         </VCol>
                     </VRow>
                 </div>
            </div>
        </VCard>

        <!-- compo 2  -->
        <VRow>
            <VCol class="">
                <ScoreNotesClasse />
            </VCol>
        </VRow>

        <!-- compo 3  -->
        <VRow>
            <VCol cols="12">
                <MinMaxMoyClasses />
            </VCol>
        </VRow>

        <!-- compo 4  -->
        <VRow>
            <VCol cols="12">
                <MoyClasseMatiere />
            </VCol>

            <VCol cols="12">
                <EvolutionCompo />
            </VCol>
        </VRow>
    </div>
</template>

<style scoped>
td {
    border: 0.6px solid #efefef !important;
}

table tbody tr:nth-child(even) {
    background-color: #545a7a50 !important;
}

.mainTitle {
    background-color: #03A9F4 !important;
    color: white !important;
}

.mainTitle h2 {
    color: white !important;
    font-size: 2.3rem !important;
    text-align: center;
}

.borderBlue {
    border: 2px solid transparent
}

.borderMain {
    border: 2px solid transparent
}

.boxData {
    /* background-color: white !important; */
    border-radius: 0 0 10px 10px;
}

.black {
    color: black !important;
}

.borderActive{
    /* border-bottom:  3px solid #2196f3 ; */
    font-weight: bold;
    color: #2196f3;
}
.colorCiel{
    color: #2196f3;
}
</style>
