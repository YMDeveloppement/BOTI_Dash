<script setup>
const props = defineProps({

  newStatistics: {
    type: null,
    required: true,
  },
  promotion : {
    type :null,
    required:true,
  },
})

const $icons ={
  "call" : "Appels" ,
  "test" : "Tests" ,
  "send_email" : "Envoie des emails" ,
  "email" : "Emails" ,
  "interview" : "Entretiens" ,
  "visite" : "Visites" ,
  "else" : "Autres" ,
}

const chartJsCustomColors = [
  "#299aff",
  "#836af9",
  "#2c9aff",
  "#ff9f43",
  "#ffcf5c",
  "#9e69fd",
  "#d4e157",
  "#4f5d70",
  "#28dac6",
  "#ff9800",
  "#26c6da",
  "#ff8131",
  "#28c76f",
  "#ffbd1f",
  "#84d0ff",
  "#edf1f4",
  "#ffe802",
  "#fff",
]

watch(props , (nexVal , oldVal)=>{
  console.log('--------> ' , props.newStatistics)
})
</script>

<template>
  <VCard>
    <VCardTitle>
      <h6 class="w-100 text-lg text-no-wrap font-weight-semibold mt-4 d-flex justify-space-between align-center">
        <p>Actions de prospection : </p> 
        <p
          class="text-Body-2 d-flex  align-center"
          style="font-size:16px"
        >
          <VIcon
            size="24"
            icon="tabler-calendar-stats"
            class="mr-1"
          />

          {{ props.promotion }}
        </p>
      </h6>
    </VCardTitle>

    <VCardText
      v-if="props.newStatistics.length > 0"
      class="pt-6"
    >
      <VRow>
        <VCol
          v-for="(value, key) in newStatistics "
          :key="key"
          cols="6"
          md="3"
        >
          <div class="d-flex">
            <VAvatar
              variant="tonal"
              size="42"
              class="me-3"
              color
            >
              <VIcon
                size="24"
                :icon="value.icons"
                :color="chartJsCustomColors[key]"
              />
            </VAvatar>

            <div class="d-flex flex-column">
              <span class="text-h4 font-weight-medium">{{ value.Count }}</span>
              <span class="text-caption">
                {{ value.Title }}
              </span>
            </div>
          </div>
        </VCol>
      </VRow>
    </VCardText>
    <VCardText
      v-else
      class="pt-6"
    >
      Il n'existe aucune action dans le CRM.
    </VCardText>
  </VCard>
</template>
