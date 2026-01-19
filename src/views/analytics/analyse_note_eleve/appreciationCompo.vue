<template>
  <VCard class="mt-4">
    <VContainer class="pa-4 d-flex align-center justify-center">
      <v-chip size="x-large" color="#8F87EE" class="ms-0 me-2" label>
        <VIcon size="x-large" icon="tabler-thumb-up"> </VIcon>
      </v-chip>
      <h2>Appreciations et conseils</h2>
    </VContainer>
    <VContainer>
      <VTable class="text-no-wrap" fixed-header height="400px" width="100%">
        <thead>
          <tr>
            <th v-for="(val, index) in header" :key="index" class="text-start text-subtitle-1">
              {{ val }}
            </th>
          </tr>
        </thead>
        <tbody v-if="unitesList">
          <tr v-for="index in Object.keys(unitesList)" :key="index">
            <template v-if="val">

            </template>
            <td class="text-subtitle-1 font-weight-black">{{ unitesList[index] }}</td>
            <td>{{ notesList[index] }}</td>
            <td>{{ noteClasse[index] }}</td>
            <td>{{ appreciations[index].appreciation }}</td>
            <td>{{ appreciations[index].conseil }}</td>
          </tr>
        </tbody>
      </VTable>
    </VContainer>
    <VRow class="backgroundContai align-center ma-4 rounded-lg ">
      <VCol cols="4">
        <VCard>
          <h3 class="text-center pa-2">Moyenne générale {{ 'S' + semester }} : {{ moyGeneral }}</h3>
        </VCard>
        <VCard class="mt-3" v-if="moyenGeneralSP">
          <h3 class="text-center pa-2">Moyenne générale {{ 'S' + (semester - 1) }} : {{ moyenGeneralSP }}</h3>
        </VCard>
      </VCol>
      <VCol cols="5">
        <VContainer v-if="!showEdit" class="d-flex align-center justify-space-between">
          <h3>{{ global_apprc ? global_apprc : '--' }}</h3>
          <VBtn @click="() => showEdit = !showEdit"
            style="background-color: #ffffff !important ;  color:#8F87EE !important; border-radius: 5px;"
            icon="tabler-pencil"></VBtn>
        </VContainer>
        <VContainer v-else>
          <v-text-field class="eleveSearch" style="background-color: #ffffff "
            v-model="new_global_apprc"></v-text-field>
        </VContainer>
      </VCol>
      <VCol cols="3" class="text-start pa-0 pr-2">
        <div v-if="!showEdit"  class="d-flex align-center gap-1">
          <VSelect density="comfortable"   variant="solo" v-model="mention" :items="mentions" placeholder="Mention" />
          <a :href="linkPrint">
            <VBtn size="large"
              style="background-color: #ffffff !important ;  color:#8F87EE !important; text-transform: none; border-radius: 5px;  width: max-content !important;">
              <div class="d-flex align-center ">
                <VIcon icon="tabler-printer" size="xx-large" class="pr-2"></VIcon>
              </div>
            </VBtn>
          </a>
        </div>

        <div v-else>
          <VBtn size="large" @click="setNewApprc()">Enresgistrer</VBtn>
          <VBtn @click="() => showEdit = !showEdit"
            style="background-color: #ffffff !important ;  color:#ef233c !important; border-radius: 5px;" class="ml-1"
            icon="tabler-xbox-x"></VBtn>
        </div>

      </VCol>
    </VRow>
  </VCard>

  <v-dialog v-model="dialog" max-width="400">
    <template v-slot:activator="{ props: activatorProps }">
      <!-- <v-btn v-bind="activatorProps">
                    Open Dialog
                </v-btn> -->
    </template>

    <v-card class="pa-3 d-flex ">
      <h1 class="text-center">{{ alertData.title }}</h1>
      <div class="d-flex justify-center my-6">
        <VIcon size="50" :color="alertData.color" :icon="alertData.icon"></VIcon>
      </div>
    </v-card>
  </v-dialog>
</template>
<script setup>
import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch } from 'vue'
let dialog = ref(false);
const props = defineProps(['mention' ,'mentions' , 'unites', 'notes', 'noteClasse', 'appreciations', 'global_apprc', 'inscription', 'semester', 'moyGeneral', 'moyenGeneralSP', 'promo'])
const header = ref(['Unite', 'Moyenne Unite', 'Moyenne Classe', 'Appréciation', 'Conseil'])
const unitesList = ref([])
const notesList = ref([])
const noteClasse = ref([])
const appreciations = ref([])
const global_apprc = ref('')
const inscription = ref(null)
const semester = ref(null)
const moyGeneral = ref(null)
const moyenGeneralSP = ref(null)
const promo = ref(null)
// ###
const new_global_apprc = ref('')
const linkPrint = ref('')
// ###
let showEdit = ref(false)
let alertData = ref({})
let mention = ref(null)
let mentions = ref([])
onMounted(() => {
  // let lenght = Object.values(props.notes).length - 1
  unitesList.value = props.unites
  // notesList.value = props.notes.length > 0 ? Object.values(props.notes)[lenght] :[]
})

watch(props, (newVal, oldVal) => {
  let lenght = Object.values(props.notes) && Object.values(props.notes).length > 0 ? Object.values(props.notes)[0].length - 1 : 0
  // notesList.value = props.notes.length > 0 ? Object.values(props.notes).map(ele => ele[lenght]) : []
  notesList.value =  props.notes
  console.log('props.notes', notesList.value)
  mentions.value = props.mentions
  mention.value = props.mention
  unitesList.value = props.unites
  noteClasse.value = props.noteClasse
  appreciations.value = props.appreciations
  global_apprc.value = props.global_apprc ? props.global_apprc : '--'
  new_global_apprc.value = props.global_apprc
  inscription.value = props.inscription
  semester.value = props.semester
  console.log(semester.value)
  moyGeneral.value = props.moyGeneral
  moyenGeneralSP.value = props.moyenGeneralSP
  promo.value = props.promo
  console.log('unitesList' , unitesList.value)
  console.log('notesList' , notesList.value)
  console.log('noteClasse' , noteClasse.value)
  console.log('appreciations' , appreciations.value)
  linkPrint.value = document.querySelector("meta[name='school']")
    .getAttribute("content") + `admin/evaluations/impression?promotion=${promo.value}&c=16&s=${semester.value}&type=bulletin&inscription=${inscription.value}`
})

function setNewApprc() {
  // if(new_global_apprc.value.trim().length > 0){
  axiosIns.post('setNewApprc', {
    semester: semester.value,
    new_global_apprc: new_global_apprc.value,
    inscription: inscription.value,
  }).then(res => {
    alertData.value.icon = 'tabler-circle-check'
    alertData.value.title = 'Appréciation ajouter avec succés'
    alertData.value.color = '#63D447'

    // if (res.data.done) {
    dialog.value = true
    global_apprc.value = new_global_apprc.value
    setTimeout(() => {
      dialog.value = false
    }, 1500)
    // }

  }).catch(err => {
    console.log(ex)
  })
  showEdit.value = false

  // }else{
  //   alertData.value.icon = 'tabler-xbox-x' 
  //   alertData.value.title = 'Champ appréciation vide' 
  //   alertData.value.color = '#ef233c' 

  //   dialog.value = true

  //   setTimeout(() => {
  //     dialog.value = false
  //   }, 1500)
  // }  
}
watch(mention,(newVal ,oldVal)=>{
  let formData = new FormData()
  formData.append('mention' ,  mention.value)
  formData.append('semester' ,  semester.value)
  formData.append('inscription' ,  inscription.value)

  axiosIns.post('add_inscription_mention' , formData).then((res)=>{
    console.log(res.data)
  })

})


</script>

<style>
.backgroundContai {
  background-color: #F2F1FF;
}

.eleveSearch .v-field__input {
  text-align: start !important;
}
</style>