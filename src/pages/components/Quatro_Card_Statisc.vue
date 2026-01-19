<template>


    <VCard  style="height: max-content !important; width: 100% !important;">
        <VRow class="ma-4">
            <VCol v-for="(item ,index) in props.counts_cards" 
                :class="[ 'd-flex','flex-column','justify-space-between','gap-5','pa-3' ,(index % 2 ? '' :'border-e'),(index < 2 ? 'border-b' :'')]"
                :cols="props.counts_cards.length <= 3 && index == 0 ?  12 : 6 " >
                <div class="d-flex align-center justify-space-between">
                    <h1 class="font-weight-medium" v-html="item.count"> </h1>
                    <VAvatar :color="item.color" variant="tonal" size="42">
                        <VIcon style="font-weight: bold;" :icon="item.icon" />
                    </VAvatar>
                </div>
                <div class="d-flex mt-auto flex-column ">
                    <h3 class=" font-weight-weight text-grey-800"> {{ item.label }} </h3>
                    <div class="d-flex align-center">
                        <h5 v-if="item.prc"  class="text-success fs-xs mb-0">
                            <i class="ri-arrow-right-up-line fs-sm align-middle"></i>{{ item.prc.value }}%
                        </h5>
                        <p v-if="item.prc"  class="text-muted mb-0 ml-1 ">{{ item.prc.label }}</p>
                    </div>
                </div>
            </VCol>
        </VRow>
    </VCard>


</template>

<script setup>
import { ref } from 'vue'

let props = defineProps(['counts_cards'])

</script>