<script setup>
import { computed } from 'vue'
import { Star } from 'lucide-vue-next'

const props = defineProps({
    params: {
        type: Object,
        required: true,
    },
})

const isInDemand = computed(() => !!props.params.value)
</script>

<template>
    <div class="flex h-full items-center">
        <span
            v-if="isInDemand"
            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-amber-100 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700"
        >
            <Star :size="13" class="fill-amber-400 text-amber-500" />
            پرتقاضا
        </span>

        <span
            v-else
            class="text-[11px] text-slate-400"
        >
            —
        </span>
    </div>
</template>