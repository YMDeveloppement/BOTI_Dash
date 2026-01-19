<script setup>
const props = defineProps({
    cardname: {
        type: null,
        required: true,
    },
    data: {
        type: null,
        required: true,
    },
    icon: {
        type: null,
        required: true,
    },
    color: {
        type: null,
        required: true,
    },
    promotion: {
        type: null,
        required: false,
    },
    supinfo: {
        type: null,
        required: false,
    },
})

</script>

<template>
    <VCard height="100%" :style="{ borderBottom: '5px solid' + (props.color ? props.color : 'red') }">
        <VCardText>
            <div style="height:100px" class="d-flex flex-column justify-space-between">
                <div class="d-flex justify-space-between align-center">
                    <span class="text-h4 bg-dark text-bolder" style="font-size: 20px">{{ props.data }}
                    </span>
                    <VAvatar :color="props.color" variant="tonal" size="42" >
                        <VIcon style="font-weight: bold;" :icon="props.icon" />
                    </VAvatar>
                </div>
                <div class="d-flex align-end justify-space-between mt-4">
                    <h6 class="text-h6">
                        {{ props.cardname }}
                    </h6>
                </div>
            </div>
        </VCardText>
    </VCard>
</template>
