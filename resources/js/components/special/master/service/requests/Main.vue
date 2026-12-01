<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import Datatable from './Datatable.vue'
import {
    ClipboardList,
    Clock,
    PhoneCall,
    CheckCircle2,
    XCircle,
    Search,
} from 'lucide-vue-next'

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

const filters = ref({
    status: '',
    search: '',
})

const filteredDatatableUrl = computed(() =>
{
    const params = new URLSearchParams()

    Object.entries(filters.value).forEach(([key, value]) =>
    {
        if (value !== '' && value !== null) params.append(key, value)
    })

    const query = params.toString()

    return query
        ? `${Routes.service.requests.datatable}?${query}`
        : Routes.service.requests.datatable
})

const datatableRef = ref(null)

const statusOptions = [
    { value: '', label: 'همه وضعیت‌ها' },
    { value: 'new', label: 'جدید' },
    { value: 'contacted', label: 'در حال پیگیری' },
    { value: 'done', label: 'انجام شد' },
    { value: 'cancelled', label: 'لغو شد' },
]

/*
|--------------------------------------------------------------------------
| Stats
|--------------------------------------------------------------------------
*/

const stats = ref({
    total: 0,
    new: 0,
    contacted: 0,
    done: 0,
    cancelled: 0,
})

const statsLoading = ref(false)

async function loadStats()
{
    statsLoading.value = true

    try
    {
        const response = await axios.get(Routes.service.requests.stats)

        if (response.data.success)
        {
            stats.value = { ...stats.value, ...(response.data.data ?? {}) }
        }
    }
    catch (error)
    {
        console.error('خطا در دریافت آمار درخواست‌های خدمات:', error)
    }
    finally
    {
        statsLoading.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Actions
|--------------------------------------------------------------------------
*/

async function updateStatus(request, status)
{
    try
    {
        await axios.patch(Routes.service.requests.updateStatus.replace(':id', request.id), { status })
        datatableRef.value?.refreshGrid()
        loadStats()
    }
    catch (error)
    {
        console.error('خطا در تغییر وضعیت:', error)
    }
}

async function deleteRequest(request)
{
    if (!confirm('این درخواست حذف شود؟')) return

    try
    {
        await axios.delete(Routes.service.requests.destroy.replace(':id', request.id))
        datatableRef.value?.refreshGrid()
        loadStats()
    }
    catch (error)
    {
        console.error('خطا در حذف درخواست:', error)
    }
}

function formatNumber(value)
{
    return Number(value ?? 0).toLocaleString('fa-IR')
}

onMounted(() =>
{
    loadStats()
})
</script>

<template>
    <div class="space-y-5">

        <!-- Header -->
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 lg:text-2xl">
                درخواست‌های خدمات
            </h1>
            <p class="mt-1 text-sm text-slate-400">
                درخواست‌های ثبت‌شده از فرم خدمات سایت و وضعیت پیگیری آن‌ها
            </p>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <ClipboardList :size="15" />
                    کل درخواست‌ها
                </div>
                <div class="mt-2 text-lg font-bold text-slate-800">{{ formatNumber(stats.total) }}</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Clock :size="15" class="text-rose-500" />
                    جدید
                </div>
                <div class="mt-2 text-lg font-bold text-rose-600">{{ formatNumber(stats.new) }}</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <PhoneCall :size="15" class="text-amber-500" />
                    در حال پیگیری
                </div>
                <div class="mt-2 text-lg font-bold text-amber-600">{{ formatNumber(stats.contacted) }}</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <CheckCircle2 :size="15" class="text-emerald-500" />
                    انجام شد
                </div>
                <div class="mt-2 text-lg font-bold text-emerald-600">{{ formatNumber(stats.done) }}</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <XCircle :size="15" class="text-slate-400" />
                    لغو شد
                </div>
                <div class="mt-2 text-lg font-bold text-slate-500">{{ formatNumber(stats.cancelled) }}</div>
            </div>
        </div>

        <!-- Datatable -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-sm font-bold text-slate-800">فهرست درخواست‌ها</h2>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <div class="relative">
                        <Search :size="15" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="جستجوی نام یا شماره..."
                            class="h-9 w-full rounded-lg border border-slate-200 pr-9 pl-3 text-sm focus:border-teal-500 focus:outline-none sm:w-56"
                        />
                    </div>

                    <select
                        v-model="filters.status"
                        class="h-9 rounded-lg border border-slate-200 px-3 text-sm focus:border-teal-500 focus:outline-none"
                    >
                        <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="p-1">
                <Datatable
                    :key="filteredDatatableUrl"
                    ref="datatableRef"
                    :api-url="filteredDatatableUrl"
                    @update-status="updateStatus"
                    @delete-request="deleteRequest"
                />
            </div>

        </div>

    </div>
</template>