<script setup>
const props = defineProps({
  pagename: {
    type: null,
    required: true,
  },
  promotion: {
    type: null,
    required: true,
  },
  insCount: {
    type: null,
    required: true,
  },
})

const leadsLink = ref("")

onMounted(() => {
  leadsLink.value =
    document.querySelector("meta[name=base_api]").getAttribute("content") +
    "../" +
    "admin/eleves/"
})
</script>

<template>
  <VCard style="height: 100%">
    <VRow
      no-gutters
      style="height: 100%"
    >
      <VCol cols="8">
        <VCardText>
          <!--
            <h6 class="text-lg text-no-wrap font-weight-semibold">
            {{ props.pagename }}
            </h6> 
          -->
          <h5 class="text-h4 font-weight-semibold  mb-2 pt-4 pb-6">
            <VIcon
              size="60"
              icon="tabler-school"
              class="text-primary"
            />
            <span class="ml-3 color">{{ props.insCount }} élèves</span>
          </h5>
          <VBtn :href="leadsLink">
            Voir liste des élèves
          </VBtn>
        </VCardText>
      </VCol>

      <VCol cols="4">
        <VCardText class="pb-0 px-0 position-relative h-100">
          <VImg
            src="http://localhost/rr/congo-illustration.png"
            height="140"
            class="w-100 position-absolute"
            style="bottom: 0"
          />
        </VCardText>
      </VCol>
    </VRow>
  </VCard>
</template>
