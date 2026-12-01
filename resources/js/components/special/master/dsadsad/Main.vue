<script setup>
import { ref, onMounted } from 'vue'
import {
    RefreshCw,
    MessageSquareHeart,
    Clock,
    CheckCircle2,
    XCircle,
} from 'lucide-vue-next'
import FeedbackDatatable from './FeedbackDatatable.vue'

const datatableRef = ref(null)

const stats = ref({ total: 0, pending: 0, approved: 0, rejected: 0 })

const cards = [
    { key: 'total', title: 'کل بازخوردها', icon: MessageSquareHeart, box: 'bg-slate-100 text-slate-600' },
    { key: 'pending', title: 'در انتظار بررسی', icon: Clock, box: 'bg-amber-50 text-amber-600' },
    { key: 'approved', title: 'تأیید شده', icon: CheckCircle2, box: 'bg-emerald-50 text-emerald-600' },
    { key: 'rejected', title: 'رد شده', icon: XCircle, box: 'bg-rose-50 text-rose-600' },
]

const fetchStats = async () =>
{
    try
    {
        const response = await axios.get(Routes.feedbacks.stats)
        stats.value = { ...stats.value, ...response.data.data }
    } catch (error)
    {
        console.error('Error fetching feedback stats:', error)
    }
}

const refreshAll = () =>
{
    datatableRef.value?.refreshGrid()
    fetchStats()
}

onMounted(fetchStats)
</script>

<template>
    <div class="space-y-5">

        <!-- Header -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="flex items-center gap-2 text-xl font-bold tracking-tight text-slate-800 lg:text-2xl">
                    انتقادات و پیشنهادات
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    بررسی و مدیریت بازخوردهای ارسال‌شده توسط کاربران سایت
                </p>
            </div>

            <button
                type="button"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-teal-600"
                @click="refreshAll"
            >
                <RefreshCw :size="16" />
                بروزرسانی
            </button>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.key"
                class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
            >
                <div :class="['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', card.box]">
                    <component :is="card.icon" :size="20" :stroke-width="1.8" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-xs text-slate-400">{{ card.title }}</p>
                    <p class="mt-0.5 text-xl font-extrabold text-slate-800">
                        {{ Number(stats[card.key] ?? 0).toLocaleString('fa-IR') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Datatable -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">فهرست بازخوردها</h2>
            </div>

            <div class="p-1">
                <FeedbackDatatable ref="datatableRef" @changed="fetchStats" />
            </div>
        </div>

    </div>
</template>