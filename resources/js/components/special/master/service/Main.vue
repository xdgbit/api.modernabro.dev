<script setup>
import {
    ref,
    onMounted,
    computed,
} from 'vue'
import axios from 'axios'
import Datatable from './Datatable.vue'
import ServiceFilters from './ServiceFilters.vue'
import ServicePanel from './panel/ServicePanel.vue'
import {
    Plus,
    CheckCircle2,
    AlertTriangle,
    EyeOff,
    Wrench,
    Layers,
    Star,
    Clock,
} from 'lucide-vue-next'


/*
|--------------------------------------------------------------------------
| Filters & Datatable
|--------------------------------------------------------------------------
*/

const serviceFilters = ref({})

function applyServiceFilters(filters)
{
    serviceFilters.value = filters
}

const filteredDatatableUrl = computed(() =>
{
    const params = new URLSearchParams()

    Object.entries(serviceFilters.value).forEach(([key, value]) =>
    {
        params.append(key, value)
    })

    const query = params.toString()

    return query
        ? `${Routes.service.datatable}?${query}`
        : Routes.service.datatable
})

const panelVariable = 'jsPanelVariableNewService'
const service_datatable_ref = ref(null)


/*
|--------------------------------------------------------------------------
| Stats
|--------------------------------------------------------------------------
*/

const stats = ref({
    total: 0,
    active: 0,
    inactive: 0,
    featured: 0,
    in_demand: 0,
    categories_count: 0,
    attention_count: 0,
    fa_attention_count: 0,
})

const attentionServices = ref([])
const statsLoading = ref(false)

async function loadStats()
{
    statsLoading.value = true

    try
    {
        const response = await axios.get(Routes.service.stats)

        if (response.data.success)
        {
            const data = response.data.data ?? {}

            stats.value = {
                total: data.total ?? 0,
                active: data.active ?? 0,
                inactive: data.inactive ?? 0,
                featured: data.featured ?? 0,
                in_demand: data.in_demand ?? 0,
                categories_count: data.categories_count ?? 0,
                attention_count: data.attention_count ?? 0,
                fa_attention_count: data.fa_attention_count ?? 0,
            }

            attentionServices.value = data.attention_services ?? []
        }
    } catch (error)
    {
        console.error(
            'خطا در دریافت آمار خدمات:',
            error
        )
    } finally
    {
        statsLoading.value = false
    }
}


/*
|--------------------------------------------------------------------------
| Format Helpers
|--------------------------------------------------------------------------
*/

function formatNumber(value)
{
    return Number(value ?? 0).toLocaleString('fa-IR')
}


/*
|--------------------------------------------------------------------------
| Attention Status
|--------------------------------------------------------------------------
*/

function attentionStatusClass(service)
{
    if (!service.is_active)
    {
        return {
            wrapper: 'border-slate-200 bg-slate-50',
            icon: 'bg-white text-slate-500',
            badge: 'bg-slate-200 text-slate-700',
            iconComponent: EyeOff,
        }
    }

    if (!service.has_detail_page)
    {
        return {
            wrapper: 'border-amber-100 bg-amber-50',
            icon: 'bg-white text-amber-600',
            badge: 'bg-amber-100 text-amber-700',
            iconComponent: AlertTriangle,
        }
    }

    return {
        wrapper: 'border-sky-100 bg-sky-50',
        icon: 'bg-white text-sky-600',
        badge: 'bg-sky-100 text-sky-700',
        iconComponent: Clock,
    }
}

function attentionStatusLabel(service)
{
    if (!service.is_active)
    {
        return 'غیرفعال'
    }

    if (!service.has_detail_page)
    {
        return 'بدون صفحه جزئیات'
    }

    return 'نیاز به بازبینی'
}


/*
|--------------------------------------------------------------------------
| Open Panels
|--------------------------------------------------------------------------
*/

function openService(service)
{
    if (!service?.id)
    {
        return
    }

    window.JsPanelV4({
        component: ServicePanel,
        modal: false,
        reload: true,
        variableName: panelVariable,
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'درحال بارگذاری ...',
        headerTitle: 'جزئیات خدمت',
        ajaxData: {},
        props: {
            serviceId: service.id,
            jsPanelVariableName: panelVariable,
            onSaved: () =>
            {
                service_datatable_ref.value?.refreshGrid()
                loadStats()
            },
        },
        onclose_function: false,
        just_one_panel: true,
        container: 'window',
    })
}

function open_new_service()
{
    window.JsPanelV4({
        component: ServicePanel,
        modal: false,
        reload: true,
        variableName: panelVariable,
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'درحال بارگذاری ...',
        headerTitle: 'خدمت جدید',
        ajaxData: {},
        props: {
            serviceId: null,
            jsPanelVariableName: panelVariable,
            onSaved: () =>
            {
                service_datatable_ref.value?.refreshGrid()
                loadStats()
            },
        },
        onclose_function: false,
        just_one_panel: true,
        container: 'window',
    })
}


/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() =>
{
    loadStats()
})
</script>


<template>

    <div class="space-y-5">

        <!-- Header -->

        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            <div>

                <h1 class="text-xl font-bold tracking-tight text-slate-800 lg:text-2xl">
                    مدیریت خدمات
                </h1>

                <p class="mt-1 text-sm text-slate-400">
                    مدیریت خدمات تأسیساتی، دسته‌بندی‌ها و صفحات جزئیات نسیم دشت
                </p>

            </div>

            <button
                type="button"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700"
                @click="open_new_service"
            >
                <Plus :size="17"/>
                خدمت جدید
            </button>

        </div>


        <!-- Stats -->

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Wrench :size="15"/>
                    کل خدمات
                </div>
                <div class="mt-2 text-lg font-bold text-slate-800">
                    {{ formatNumber(stats.total) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-400">
                    فعال: {{ formatNumber(stats.active) }} | غیرفعال: {{ formatNumber(stats.inactive) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Star :size="15" class="text-amber-500"/>
                    خدمات پرتقاضا
                </div>
                <div class="mt-2 text-lg font-bold text-amber-600">
                    {{ formatNumber(stats.in_demand) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <Layers :size="15" class="text-teal-600"/>
                    دسته‌بندی‌ها
                </div>
                <div class="mt-2 text-lg font-bold text-slate-800">
                    {{ formatNumber(stats.categories_count) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <EyeOff :size="15" class="text-slate-500"/>
                    خدمات غیرفعال
                </div>
                <div class="mt-2 text-lg font-bold text-slate-600">
                    {{ formatNumber(stats.inactive) }}
                </div>
            </div>

        </div>


        <!-- Required Actions -->

        <div
            v-if="stats.attention_count > 0"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm"
            :class="attentionServices.length ? 'p-3' : 'px-5 py-3'"
        >

            <div
                class="flex items-center justify-between"
                :class="attentionServices.length ? 'mb-2' : ''"
            >

                <div>

                    <div class="flex items-center gap-2">

                        <h2 class="text-base font-bold text-slate-800">
                            نیازمند بازبینی
                        </h2>

                        <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-amber-100 px-2 text-xs font-bold text-amber-700">
                            {{ stats.fa_attention_count }}
                        </span>

                    </div>

                    <p
                        v-if="attentionServices.length"
                        class="mt-1.5 text-xs text-slate-400"
                    >
                        خدماتی که غیرفعال هستند یا صفحه جزئیات ندارند
                    </p>

                </div>

                <div
                    v-if="!attentionServices.length"
                    class="flex items-center gap-2 text-xs text-slate-400"
                >
                    <CheckCircle2 :size="18" class="text-emerald-500"/>
                    <span>موردی برای پیگیری وجود ندارد</span>
                </div>

            </div>


            <div
                v-if="attentionServices.length"
                class="max-h-[220px] overflow-y-auto overflow-x-hidden pr-1"
            >
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                    <button
                        v-for="service in attentionServices"
                        :key="service.id"
                        type="button"
                        class="group w-full min-w-0 rounded-lg border p-2.5 text-right transition-all duration-200 hover:shadow-sm"
                        :class="attentionStatusClass(service).wrapper"
                        @click="openService(service)"
                    >

                        <div class="flex flex-col gap-1.5">

                            <!-- Icon + Status -->

                            <div class="flex items-center justify-between gap-2">

                                <div
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg shadow-sm"
                                    :class="attentionStatusClass(service).icon"
                                >
                                    <component
                                        :is="attentionStatusClass(service).iconComponent"
                                        :size="15"
                                        :stroke-width="2"
                                    />
                                </div>

                                <span
                                    class="max-w-[75%] truncate rounded-md px-2 py-1 text-[10px] font-bold"
                                    :class="attentionStatusClass(service).badge"
                                >
                                    {{ attentionStatusLabel(service) }}
                                </span>

                            </div>


                            <!-- Title + Category -->

                            <div class="min-w-0">

                                <div class="truncate text-xs font-bold text-slate-800">
                                    {{ service.title || 'بدون عنوان' }}
                                </div>

                                <div class="mt-1 flex min-w-0 items-center justify-between gap-2">

                                    <span
                                        dir="ltr"
                                        class="shrink-0 text-[10px] font-semibold text-slate-500"
                                    >
                                        {{ service.slug }}
                                    </span>

                                    <div class="flex min-w-0 items-center gap-1 text-[10px] font-medium text-slate-600">
                                        <Layers :size="11" class="shrink-0 text-slate-400"/>
                                        <span class="truncate">{{ service.category || 'بدون دسته' }}</span>
                                    </div>

                                </div>

                            </div>


                            <!-- Sort order -->

                            <div class="flex items-center justify-between rounded-md border border-slate-200 bg-white px-2 py-1">

                                <span class="text-[10px] font-bold text-slate-600">
                                    ترتیب نمایش
                                </span>

                                <span class="text-xs font-extrabold text-slate-800">
                                    {{ formatNumber(service.sort_order) }}
                                </span>

                            </div>

                        </div>

                    </button>

                </div>
            </div>

        </div>


        <!-- Datatable -->

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">
                        فهرست خدمات
                    </h2>
                </div>
            </div>

            <div class="p-1">

                <ServiceFilters @apply="applyServiceFilters"/>

                <Datatable
                    :key="filteredDatatableUrl"
                    ref="service_datatable_ref"
                    :api-url="filteredDatatableUrl"
                />

            </div>

        </div>

    </div>

</template>