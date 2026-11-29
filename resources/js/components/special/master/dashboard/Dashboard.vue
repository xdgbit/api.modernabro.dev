
<script setup lang="ts">
import { ref, onMounted } from 'vue'
import axios from 'axios'

import {
    ClipboardList,
    Wallet,
    Clock,
    Wrench,
    Plus,
    Settings,
    Users,
    MapPin,
    ShoppingBag,
    Package,
    FolderKanban,
    MessageSquare,
    BriefcaseBusiness,
    ArrowLeft,
    Phone,
    Droplets,
    ChevronLeft,
} from 'lucide-vue-next'

const loading = ref(false)
const error = ref<string | null>(null)

const stats = ref({
    today_requests: 0,
    today_revenue: 0,
    pending_requests: 0,
    active_projects: 0,
})

const latestRequests = ref<any[]>([])

const serviceLinks = [
    {
        title: 'مدیریت خدمات',
        description: 'ثبت و مدیریت خدمات تأسیساتی',
        icon: Wrench,
        href: Routes.service.datatable,
    },
    {
        title: 'دسته‌بندی خدمات',
        description: 'مدیریت گروه‌های خدماتی',
        icon: Settings,
        href: Routes.service.categories.datatable,
    },
    {
        title: 'مدیریت مشتریان',
        description: 'مشاهده و مدیریت مشتریان',
        icon: Users,
        href: Routes.customer.datatable,
    },
    {
        title: 'پیام‌های تماس',
        description: 'مشاهده پیام‌های مشتریان',
        icon: MessageSquare,
        href: Routes.contact_message.datatable,
    },
    {
        title: 'مدیریت متخصصان',
        description: 'مدیریت نیروهای اجرایی',
        icon: BriefcaseBusiness,
        href: Routes.expert.datatable,
    },
    {
        title: 'مدیریت سفارش‌ها',
        description: 'پیگیری سفارش‌های فروشگاه',
        icon: ClipboardList,
        href: Routes.orders.datatable,
    },
]

const storeLinks = [
    {
        title: 'محصولات فروشگاه',
        description: 'مدیریت و ثبت محصولات',
        icon: ShoppingBag,
        href: Routes.product.datatable,
    },
    {
        title: 'افزودن محصول',
        description: 'ثبت محصول جدید',
        icon: Plus,
        href: Routes.product.store,
    },
    {
        title: 'موجودی انبار',
        description: 'بررسی موجودی محصولات',
        icon: Package,
        href: Routes.inventory.datatable,
    },
]

const serviceCategories = [
    'تشخیص ترکیدگی و نم‌زدگی',
    'لوله‌کشی آب سرد و گرم',
    'فاضلاب و تأسیسات ساختمان',
    'پکیج و آبگرمکن',
    'موتورخانه مرکزی',
    'پمپ آب و مخازن',
    'تصفیه آب',
    'شیرآلات و تجهیزات بهداشتی',
    'سیستم‌های گرمایشی و سرمایشی',
    'استخر، سونا و جکوزی',
    'حفر و تعمیر چاه',
    'تأسیسات کشاورزی و گلخانه',
]

function formatNumber(value: unknown) {
    return Number(value ?? 0).toLocaleString('fa-IR')
}

function formatAmount(value: unknown) {
    return `${formatNumber(value)} تومان`
}

async function loadDashboard() {
    loading.value = true
    error.value = null

    try {
        const response = await axios.get(
            Routes.dashboard.get_data
        )

        const data = response.data.data ?? {}

        stats.value = {
            today_requests: data.stats?.today_requests ?? 0,
            today_revenue: data.stats?.today_revenue ?? 0,
            pending_requests: data.stats?.pending_requests ?? 0,
            active_projects: data.stats?.active_projects ?? 0,
        }

        latestRequests.value = data.latest_requests ?? []

    } catch (err: any) {
        console.error('خطا در دریافت اطلاعات داشبورد:', err)

        error.value =
            err?.response?.data?.message ??
            'خطا در دریافت اطلاعات داشبورد.'
    } finally {
        loading.value = false
    }
}

onMounted(loadDashboard)
</script>

<template>
    <div class="space-y-6 pb-8" dir="rtl">

        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-800">
                    داشبورد مدیریت
                </h1>

                <p class="mt-2 text-sm text-slate-500">
                    مدیریت خدمات و فعالیت‌های تأسیساتی نسیم دشت مشهد
                </p>
            </div>

            <div class="flex items-center gap-2 rounded-xl border border-teal-100 bg-teal-50 px-4 py-2.5 text-sm font-semibold text-teal-700">
                <Droplets :size="18" />
                مرکز خدمات تأسیساتی
            </div>
        </div>

        <!-- Company Info -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-slate-900 via-slate-800 to-teal-900 p-6 text-white shadow-sm">
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-6">
                <div>
                    <div class="mb-3 flex items-center gap-2 text-sm text-teal-300">
                        <span class="h-2 w-2 rounded-full bg-teal-400"></span>
                        خدمات تخصصی تأسیسات مکانیکی آب ساختمان
                    </div>

                    <h2 class="text-xl font-black">
                        نسیم دشت مشهد
                    </h2>

                    <p class="mt-2 max-w-xl text-sm leading-7 text-slate-300">
                        اجرای تخصصی، تعمیرات و راه‌اندازی انواع تأسیسات
                        ساختمانی با بیش از ۲۵ سال سابقه مستقیم.
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <span class="rounded-lg bg-white/10 px-3 py-1.5 text-xs">
                            بیش از ۲۵ سال تجربه
                        </span>
                        <span class="rounded-lg bg-white/10 px-3 py-1.5 text-xs">
                            خدمات صفر تا صد
                        </span>
                        <span class="rounded-lg bg-white/10 px-3 py-1.5 text-xs">
                            مشهد و خراسان رضوی
                        </span>
                    </div>
                </div>

                <div class="flex flex-col gap-3 text-sm">
                    <a href="tel:09153213956"
                       class="flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 transition hover:bg-white/20">
                        <Phone :size="17" />
                        09153213956
                    </a>

                    <a href="tel:09055010051"
                       class="flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 transition hover:bg-white/20">
                        <Phone :size="17" />
                        09055010051
                    </a>
                </div>
            </div>

            <Droplets
                :size="180"
                class="absolute -bottom-14 -left-10 text-white/[0.04]"
            />
        </div>

        <!-- Error -->
        <div v-if="error"
             class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
            {{ error }}
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                        <ClipboardList :size="22" />
                    </div>
                    <span class="text-xs text-slate-400">امروز</span>
                </div>

                <p class="mt-4 text-sm text-slate-500">
                    درخواست‌های خدمات
                </p>

                <div class="mt-2 text-2xl font-black text-slate-800">
                    {{ loading ? '...' : formatNumber(stats.today_requests) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <Wallet :size="22" />
                    </div>
                    <span class="text-xs text-slate-400">امروز</span>
                </div>

                <p class="mt-4 text-sm text-slate-500">
                    درآمد خدمات
                </p>

                <div class="mt-2 text-xl font-black text-emerald-700">
                    {{ loading ? '...' : formatAmount(stats.today_revenue) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <Clock :size="22" />
                    </div>
                    <span class="text-xs text-slate-400">نیازمند پیگیری</span>
                </div>

                <p class="mt-4 text-sm text-slate-500">
                    درخواست‌های در انتظار
                </p>

                <div class="mt-2 text-2xl font-black text-amber-600">
                    {{ loading ? '...' : formatNumber(stats.pending_requests) }}
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <FolderKanban :size="22" />
                    </div>
                    <span class="text-xs text-slate-400">فعال</span>
                </div>

                <p class="mt-4 text-sm text-slate-500">
                    پروژه‌های در حال اجرا
                </p>

                <div class="mt-2 text-2xl font-black text-indigo-600">
                    {{ loading ? '...' : formatNumber(stats.active_projects) }}
                </div>
            </div>

        </div>

        <!-- Main Services -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="font-black text-slate-800">
                        مدیریت فعالیت‌ها
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        دسترسی به بخش‌های اصلی مجموعه
                    </p>
                </div>

                <Wrench :size="22" class="text-teal-600" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <a
                    v-for="link in serviceLinks"
                    :key="link.title"
                    :href="link.href"
                    class="group flex items-center gap-3 rounded-xl border border-slate-100 p-4 transition hover:border-teal-200 hover:bg-teal-50/50"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:bg-teal-100 group-hover:text-teal-700">
                        <component :is="link.icon" :size="20" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-700">
                            {{ link.title }}
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ link.description }}
                        </p>
                    </div>

                    <ChevronLeft :size="17" class="text-slate-300 group-hover:text-teal-600" />
                </a>
            </div>
        </div>

        <!-- Store -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-black text-slate-800">
                        مدیریت فروشگاه
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        بخش فروش محصولات و تجهیزات تأسیساتی
                    </p>
                </div>

                <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                    فاز دوم توسعه
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <a
                    v-for="link in storeLinks"
                    :key="link.title"
                    :href="link.href"
                    class="flex items-center gap-3 rounded-xl border border-slate-100 p-4 transition hover:border-blue-200 hover:bg-blue-50/50"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <component :is="link.icon" :size="20" />
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-700">
                            {{ link.title }}
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ link.description }}
                        </p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Coverage -->
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <MapPin :size="22" />
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-800">
                        مناطق تحت پوشش خدمات
                    </h3>
                    <p class="mt-1 text-xs text-slate-400">
                        مشهد، چناران، قوچان و سراسر خراسان رضوی
                    </p>
                </div>
            </div>

            <div class="text-xs font-semibold text-teal-700">
                ارائه خدمات در محل مشتری
            </div>
        </div>

    </div>
</template>
