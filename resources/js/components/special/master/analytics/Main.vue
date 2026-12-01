
<script setup>
import { ref, computed, onMounted } from 'vue'
import { RefreshCw, ChartNoAxesCombined, Users, Eye } from 'lucide-vue-next'
import { Line } from 'vue-chartjs'
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler,
} from 'chart.js'

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler
)

const loading = ref(false)
const reports = ref([])

const getDate = (date) => {
    const d = new Date(date)
    return [
        d.getFullYear(),
        String(d.getMonth() + 1).padStart(2, '0'),
        String(d.getDate()).padStart(2, '0'),
    ].join('-')
}

const today = getDate(new Date())
const fromDate = ref(
    getDate(new Date(Date.now() - 29 * 86400000))
)
const toDate = ref(today)

const totalViews = computed(() =>
    reports.value.reduce((sum, item) => sum + Number(item.total_views), 0)
)

const totalVisitors = computed(() =>
    reports.value.reduce((sum, item) => sum + Number(item.unique_visitors), 0)
)

const chartData = computed(() => ({
    labels: reports.value.map(item => item.report_date),
    datasets: [
        {
            label: 'بازدید روزانه',
            data: reports.value.map(item => Number(item.total_views)),
            borderColor: '#0d9488',
            backgroundColor: 'rgba(13, 148, 136, 0.10)',
            fill: true,
            tension: 0.35,
            pointRadius: 3,
            pointHoverRadius: 6,
        },
    ],
}))

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: true,
            position: 'top',
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                precision: 0,
            },
        },
    },
}

const fetchReports = async () => {
    loading.value = true

    try {
        const response = await axios.get(Routes.visits.reports, {
            params: {
                from: fromDate.value,
                to: toDate.value,
            },
        })

        reports.value = response.data.data ?? []
    } catch (error) {
        console.error('Error fetching visit reports:', error)
    } finally {
        loading.value = false
    }
}

const refreshReports = async () => {
    loading.value = true

    try {
        await axios.post(Routes.visits.rebuild, {
            from: fromDate.value,
            to: toDate.value,
        })

        await fetchReports()
    } catch (error) {
        console.error('Error rebuilding visit reports:', error)
    } finally {
        loading.value = false
    }
}

onMounted(fetchReports)
</script>

<template>
    <div class="space-y-5">

        <!-- Header -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-800 lg:text-2xl">
                    آمار بازدید سایت
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    گزارش بازدیدهای روزانه سایت
                </p>
            </div>

            <button
                type="button"
                :disabled="loading"
                @click="refreshReports"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-teal-600 disabled:opacity-50"
            >
                <RefreshCw :size="16" :class="{ 'animate-spin': loading }" />
                بروزرسانی و محاسبه مجدد
            </button>
        </div>

        <!-- Date Filter -->
        <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div>
                <label class="mb-1 block text-xs text-slate-500">از تاریخ</label>
                <input
                    v-model="fromDate"
                    type="date"
                    class="h-10 rounded-lg border border-slate-200 px-3 text-sm"
                />
            </div>

            <div>
                <label class="mb-1 block text-xs text-slate-500">تا تاریخ</label>
                <input
                    v-model="toDate"
                    type="date"
                    class="h-10 rounded-lg border border-slate-200 px-3 text-sm"
                />
            </div>

            <button
                @click="fetchReports"
                :disabled="loading"
                class="h-10 rounded-lg bg-teal-600 px-5 text-sm font-semibold text-white hover:bg-teal-700 disabled:opacity-50"
            >
                نمایش گزارش
            </button>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <Eye :size="21" />
                </div>
                <div>
                    <p class="text-xs text-slate-400">مجموع بازدیدها</p>
                    <p class="mt-1 text-xl font-extrabold text-slate-800">
                        {{ totalViews.toLocaleString('fa-IR') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <Users :size="21" />
                </div>
                <div>
                    <p class="text-xs text-slate-400">مجموع بازدیدکنندگان یکتا</p>
                    <p class="mt-1 text-xl font-extrabold text-slate-800">
                        {{ totalVisitors.toLocaleString('fa-IR') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Chart -->
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="mb-5 flex items-center gap-2">
                <ChartNoAxesCombined :size="19" class="text-teal-600" />
                <h2 class="text-sm font-bold text-slate-800">
                    نمودار بازدید روزانه
                </h2>
            </div>

            <div class="h-80">
                <Line
                    v-if="reports.length"
                    :data="chartData"
                    :options="chartOptions"
                />
                <div
                    v-else
                    class="flex h-full items-center justify-center text-sm text-slate-400"
                >
                    گزارشی برای نمایش وجود ندارد
                </div>
            </div>
        </div>

        <!-- Reports Table -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">
                    گزارش روزانه
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-right">تاریخ</th>
                        <th class="px-5 py-3 text-right">تعداد بازدید</th>
                        <th class="px-5 py-3 text-right">بازدیدکننده یکتا</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                    <tr v-for="item in reports" :key="item.report_date">
                        <td class="px-5 py-3 text-slate-700">
                            {{ item.report_date }}
                        </td>
                        <td class="px-5 py-3 font-semibold text-slate-800">
                            {{ Number(item.total_views).toLocaleString('fa-IR') }}
                        </td>
                        <td class="px-5 py-3 text-slate-600">
                            {{ Number(item.unique_visitors).toLocaleString('fa-IR') }}
                        </td>
                    </tr>

                    <tr v-if="!reports.length">
                        <td colspan="3" class="px-5 py-8 text-center text-slate-400">
                            گزارشی ثبت نشده است
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>
