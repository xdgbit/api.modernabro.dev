<script setup>
import { computed } from 'vue'
import { CheckCircle2, EyeOff } from 'lucide-vue-next'

const props = defineProps({
    params: {
        type: Object,
        required: true,
    },
})

const isActive = computed(() => !!props.params.data?.is_active)

const label = computed(() =>
    props.params.value || (isActive.value ? 'منتشر شده' : 'پیش‌نویس')
)

const badgeClass = computed(() =>
    isActive.value
        ? 'bg-emerald-50 text-emerald-700 border-emerald-100'
        : 'bg-slate-100 text-slate-600 border-slate-200'
)
</script>

<template>
    <div class="flex h-full items-center">
        <span
            class="inline-flex items-center gap-1.5 whitespace-nowrap text-sm font-semibold"
            :class="isActive ? 'text-emerald-700' : 'text-slate-600'"
        >
            <CheckCircle2
                v-if="isActive"
                :size="16"
                class="text-emerald-500"
            />
            <EyeOff
                v-else
                :size="16"
                class="text-slate-400"
            />
            {{ label }}
        </span>
    </div>
</template>