<script setup>
const props = defineProps({
  pagename: {
    type: null,
    required: true,
  },
  promotion : {
    type :null,
    required:true,
  },
  insCount : {
    type :null,
    required:true,
  },
  prospectsEleves : {
    type :null,
    required:true,
  },
})

const leadsLink = ref('')

onMounted(() => {
  leadsLink.value = document
    .querySelector("meta[name=base_api]")
    .getAttribute("content") + '../' + 'admin/crm/leads'
})
</script>

<template>
  <VCard>
    <VRow>
      <VCol cols="12">
        <VCardTitle>
          <h6 class="w-100 text-lg text-no-wrap font-weight-semibold mt-4 d-flex justify-space-between align-center">
            <p>{{ props.pagename }}</p> 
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
        <VCardText class="w-100">
          <!-- box -->
          <div class="d-flex align-center justify-space-between">
            <!-- content of box -->
            <div class="d-flex align-center mb-5">
              <VAvatar
                variant="tonal"
                size="42"
                class="me-3"
              >
                <VIcon
                  size="24"
                  icon="tabler-friends"
                />
              </VAvatar>
              <div>
                <h5 class="text-h5 font-weight-semibold text-primary  ">
                  {{ props.insCount }}
                </h5>
                <h6 style="color:#a4a6b8;font-size:13px">
                  Parents
                </h6>
              </div>
            </div>
            <div class="d-flex align-center mb-5">
              <VAvatar
                variant="tonal"
                size="42"
                class="me-3"
              >
                <VIcon
                  size="24"
                  icon="tabler-school"
                />
              </VAvatar>
              <div>
                <h5 class="text-h5 font-weight-semibold text-primary  ">
                  {{ props.prospectsEleves }}
                </h5>
                <h6 style="color:#a4a6b8;font-size:13px">
                  Elèves
                </h6>
              </div>
            </div>
            <div class="d-flex align-center mb-5">
              <div>
                <h5 class="text-h5 font-weight-semibold text-primary  " />
                <h6 style="color:#a4a6b8;font-size:13px" />
              </div>
            </div>
          </div>
          <a 
            link
            :href="leadsLink"
            class="text-button font-weight-bold text-decoration-underline  text-primary"
            target="_blank"
          >
            <VIcon
              size="24"
              icon="tabler-external-link"
            />
            Liste des inscrits 
          </a>
        </VCardText>
      </VCol>

      <!--
        <VCol cols="4">
        <VCardText class="pb-0 px-0 position-relative h-100">
        <VImg
        src="http://localhost/rr/congo-illustration.png"
        height="140"
        class="w-100 position-absolute"
        style="bottom: 0;"
        />
        </VCardText> 
      -->
      <!-- </VCol> -->
    </VRow>
  </VCard>
</template>
