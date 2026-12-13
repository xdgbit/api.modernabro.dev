<script setup>
import {ref, computed, watch, onMounted, onBeforeUnmount} from 'vue'
import {useRoute} from 'vue-router'
import {
    LayoutDashboard,
    ShoppingCart,
    Package,
    Tags,
    Boxes,
    Users,
    Star,
    Truck,
    Wallet,
    Settings,
    Headset,
    ShieldCheck,
    ChevronDown,
    MessageSquareText,
    Layers,
    CircleHelp,
    ClipboardList,
    MessageSquareHeart,
    MessageSquare,
    MessagesSquare,
    Menu,
    X,
} from 'lucide-vue-next'
import {subscribeExpertBadgeUpdates} from '@/services/pushEvent'

const route = useRoute()

const isSuperAdmin = window.authUserExpert?.is_super_admin === true

/* ----------------------------------------------------------
   بج سفارش‌ها و درخواست‌های خدمات
---------------------------------------------------------- */
const badges = ref({
    orders: 0,
    serviceRequests: 0,
})

const isBadgeLoading = ref(false)

const getBadges = async () =>
{
    isBadgeLoading.value = true

    try
    {
        const response = await axios.post(Routes.dashboard.get_badge_data)
        const data = response.data.data

        badges.value = {
            orders: Number(data.order_badge ?? 0),
            serviceRequests: Number(data.service_request_badge ?? 0),
        }
    } catch (error)
    {
        console.error('Error fetching badges:', error)
    } finally
    {
        isBadgeLoading.value = false
    }
}

let unsubscribeBadgeUpdates = null

const getBadge = (key) => badges.value[key] ?? 0

const formatBadge = (count) =>
    count > 99 ? '۹۹+' : count.toLocaleString('fa-IR')

const badgeText = (key) => formatBadge(getBadge(key))

/* ----------------------------------------------------------
   ساختار منو (به ترتیب نمایش)
   type: 'link'  => لینک مستقیم
   type: 'group' => منوی کشویی
---------------------------------------------------------- */
const menuItems = [
    {type: 'link', title: 'داشبورد', path: '/dashboard', icon: LayoutDashboard},
    {
        type: 'group',
        key: 'services',
        title: 'خدمات',
        icon: Package,
        children: [
            {title: 'خدمات', path: '/services', icon: Package},
            {title: 'دسته‌بندی خدمات', path: '/service/categories', icon: Layers},
            {title: 'درخواست‌های خدمات', path: '/service/requests', icon: ClipboardList, badgeKey: 'serviceRequests'},
        ],
    },
    {
        type: 'group',
        key: 'communication',
        title: 'ارتباط با مشتریان',
        icon: MessagesSquare,
        children: [
            {title: 'انتقادات و پیشنهادات', path: '/feedback', icon: MessageSquareHeart},
            {title: 'پیام‌های تماس با ما', path: '/contact-messages', icon: MessageSquareText},
            {title: 'سؤالات متداول', path: '/faq', icon: CircleHelp},
        ],
    },
    {type: 'link', title: 'مشتریان', path: '/customers', icon: Users},
    {
        type: 'group',
        key: 'store',
        title: 'مدیریت فروشگاه',
        icon: ShoppingCart,
        children: [
            {title: 'سفارش‌ها', path: '/orders', icon: ShoppingCart, badgeKey: 'orders'},
            {title: 'محصولات', path: '/products', icon: Package},
            {title: 'دسته‌بندی محصولات', path: '/product/categories', icon: Layers},
            {title: 'موجودی انبار', path: '/inventory', icon: Boxes},
            {title: 'نظرات محصولات', path: '/product/reviews', icon: Star},
        ],
    },
    {
        type: 'group',
        key: 'settings',
        title: 'تنظیمات و پیکربندی',
        icon: Settings,
        children: [
            {title: 'کارشناسان', path: '/experts', icon: Headset, superAdminOnly: true},
            {title: 'برندها', path: '/brands', icon: Tags},
            {title: 'روش‌های ارسال', path: '/shipping-methods', icon: Truck},
            {title: 'روش‌های پرداخت', path: '/payment-methods', icon: Wallet},
            {title: 'تنظیمات', path: '/settings', icon: Settings},
            {title: 'نقش‌ها و دسترسی‌ها', path: '/roles-permissions', icon: ShieldCheck, superAdminOnly: true},
            {title: 'مدیریت پنل‌های پیامکی', path: '/sms-providers', icon: MessageSquare},
        ],
    },
]

// فیلتر آیتم‌های مخصوص سوپر ادمین و حذف گروه‌هایی که خالی شده‌اند
const visibleItems = computed(() =>
    menuItems
    .filter((item) => !item.superAdminOnly || isSuperAdmin)
    .map((item) =>
        item.type === 'group'
            ? {...item, children: item.children.filter((c) => !c.superAdminOnly || isSuperAdmin)}
            : item
    )
    .filter((item) => item.type === 'link' || item.children.length > 0)
)

/* ----------------------------------------------------------
   وضعیت فعال بودن
---------------------------------------------------------- */
const isActivePath = (path) => route.path === path || route.path.startsWith(path + '/')

const isGroupActive = (menu) => menu.children.some((child) => isActivePath(child.path))

const groupBadge = (menu) =>
    menu.children.reduce((sum, child) => sum + getBadge(child.badgeKey), 0)

const groupBadgeText = (menu) => formatBadge(groupBadge(menu))

// عنوان صفحه فعلی برای نوار موبایل
const currentTitle = computed(() =>
{
    const all = visibleItems.value.flatMap((item) =>
        item.type === 'group' ? item.children : [item]
    )
    return all.find((item) => isActivePath(item.path))?.title ?? 'پنل مدیریت'
})

/* ----------------------------------------------------------
   دراپ‌دان دسکتاپ
---------------------------------------------------------- */
const DROPDOWN_WIDTH = 256 // w-64

const openMenu = ref(null) // کلید منوی باز (null یعنی هیچ‌کدام)
const dropdownPos = ref({top: 0, left: 0})

const closeMenus = () =>
{
    openMenu.value = null
}

const toggleMenu = (key, event) =>
{
    if (openMenu.value === key)
    {
        closeMenus()
        return
    }

    const rect = event.currentTarget.getBoundingClientRect()
    const maxLeft = window.innerWidth - DROPDOWN_WIDTH - 8
    // لبه راست دراپ‌دان هم‌تراز لبه راست دکمه، بدون بیرون‌زدن از صفحه
    const left = Math.min(Math.max(rect.right - DROPDOWN_WIDTH, 8), maxLeft)

    dropdownPos.value = {top: rect.bottom + 6, left}
    openMenu.value = key
}

const activeDropdown = computed(() =>
    visibleItems.value.find((item) => item.type === 'group' && item.key === openMenu.value) ?? null
)

/* ----------------------------------------------------------
   دراور موبایل
---------------------------------------------------------- */
const isMobileOpen = ref(false)
const mobileOpenGroup = ref(null)

const openMobile = () =>
{
    closeMenus()
    // گروهِ صفحه فعلی را خودکار باز کن
    mobileOpenGroup.value =
        visibleItems.value.find((item) => item.type === 'group' && isGroupActive(item))?.key ?? null
    isMobileOpen.value = true
}

const closeMobile = () =>
{
    isMobileOpen.value = false
}

const toggleMobileGroup = (key) =>
{
    mobileOpenGroup.value = mobileOpenGroup.value === key ? null : key
}

watch(isMobileOpen, (open) =>
{
    document.body.style.overflow = open ? 'hidden' : ''
})

// با تغییر مسیر همه چیز بسته شود
watch(
    () => route.path,
    () =>
    {
        closeMenus()
        closeMobile()
    }
)

/* ----------------------------------------------------------
   رویدادهای全局 → رویدادهای عمومی
---------------------------------------------------------- */
const handleClickOutside = (event) =>
{
    if (!event.target.closest('[data-dropdown]'))
    {
        closeMenus()
    }
}

const handleKeydown = (event) =>
{
    if (event.key === 'Escape')
    {
        closeMenus()
        closeMobile()
    }
}

const handleResize = () =>
{
    closeMenus()
    // اگر از موبایل به دسکتاپ رفتیم دراور بسته شود
    if (window.innerWidth >= 1024) closeMobile()
}

onMounted(() =>
{
    document.addEventListener('click', handleClickOutside)
    document.addEventListener('keydown', handleKeydown)
    window.addEventListener('resize', handleResize)
    window.addEventListener('scroll', closeMenus, {passive: true})

    getBadges()

    unsubscribeBadgeUpdates = subscribeExpertBadgeUpdates(() =>
    {
        getBadges()
    })
})

onBeforeUnmount(() =>
{
    document.removeEventListener('click', handleClickOutside)
    document.removeEventListener('keydown', handleKeydown)
    window.removeEventListener('resize', handleResize)
    window.removeEventListener('scroll', closeMenus)
    document.body.style.overflow = ''
    unsubscribeBadgeUpdates?.()
})
</script>

<template>
    <nav class="relative border-b border-slate-200 bg-white shadow-sm">

        <!-- ======================= موبایل / تبلت ======================= -->
        <div class="flex h-14 items-center gap-3 px-3 lg:hidden">
            <button
                type="button"
                class="relative flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 active:scale-95"
                aria-label="باز کردن منو"
                :aria-expanded="isMobileOpen"
                @click="openMobile"
            >
                <Menu :size="22" :stroke-width="1.8"/>

                <!-- بج سفارش‌های در انتظار -->
                <span
                    v-if="getBadge('orders') > 0"
                    class="absolute -left-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[11px] font-bold leading-none text-white ring-2 ring-white"
                >
                    {{ badgeText('orders') }}
                </span>
            </button>

            <span class="truncate text-sm font-semibold text-slate-700">{{ currentTitle }}</span>
        </div>

        <!-- ======================= دسکتاپ ======================= -->
        <div class="mx-auto hidden h-14 max-w-screen-2xl items-center gap-1 px-4 lg:flex xl:px-6">
            <template v-for="item in visibleItems" :key="item.type === 'group' ? item.key : item.path">

                <!-- لینک مستقیم -->
                <router-link
                    v-if="item.type === 'link'"
                    :to="item.path"
                    :aria-current="isActivePath(item.path) ? 'page' : undefined"
                    :class="[
                        'flex h-10 shrink-0 items-center gap-2 rounded-lg px-3.5 text-sm transition',
                        isActivePath(item.path)
                            ? 'bg-teal-50 font-semibold text-teal-700'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                    ]"
                >
                    <component :is="item.icon" :size="18" :stroke-width="1.8"/>
                    <span class="whitespace-nowrap">{{ item.title }}</span>
                </router-link>

                <!-- منوی کشویی -->
                <div v-else data-dropdown class="relative shrink-0">
                    <button
                        type="button"
                        aria-haspopup="menu"
                        :aria-expanded="openMenu === item.key"
                        @click="toggleMenu(item.key, $event)"
                        :class="[
                            'flex h-10 items-center gap-2 rounded-lg px-3.5 text-sm transition',
                            isGroupActive(item)
                                ? 'bg-teal-50 font-semibold text-teal-700'
                                : openMenu === item.key
                                    ? 'bg-slate-100 text-slate-900'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                        ]"
                    >
                        <component :is="item.icon" :size="18" :stroke-width="1.8"/>
                        <span class="whitespace-nowrap">{{ item.title }}</span>

                        <span
                            v-if="groupBadge(item) > 0"
                            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[11px] font-bold leading-none text-white"
                        >
                            {{ groupBadgeText(item) }}
                        </span>

                        <ChevronDown
                            :size="15"
                            :stroke-width="2"
                            :class="['transition-transform duration-200', openMenu === item.key ? 'rotate-180' : '']"
                        />
                    </button>
                </div>
            </template>
        </div>

        <!-- ======================= پنل دراپ‌دان دسکتاپ (Teleport) ======================= -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-1"
            >
                <div
                    v-if="activeDropdown"
                    data-dropdown
                    role="menu"
                    class="fixed z-[99999] hidden w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl lg:block"
                    :style="{top: dropdownPos.top + 'px', left: dropdownPos.left + 'px'}"
                >
                    <router-link
                        v-for="child in activeDropdown.children"
                        :key="child.path"
                        :to="child.path"
                        role="menuitem"
                        :aria-current="isActivePath(child.path) ? 'page' : undefined"
                        @click="closeMenus"
                        :class="[
                            'flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm transition',
                            isActivePath(child.path)
                                ? 'bg-teal-50 font-semibold text-teal-700'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                        ]"
                    >
                        <span
                            :class="[
                                'flex h-8 w-8 shrink-0 items-center justify-center rounded-md',
                                isActivePath(child.path) ? 'bg-white text-teal-600' : 'bg-slate-100 text-slate-500'
                            ]"
                        >
                            <component :is="child.icon" :size="16" :stroke-width="1.8"/>
                        </span>

                        <span class="flex-1">{{ child.title }}</span>

                        <span
                            v-if="child.badgeKey && (getBadge(child.badgeKey) > 0 || isBadgeLoading)"
                            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[11px] font-bold leading-none text-white"
                        >
                            <span
                                v-if="isBadgeLoading"
                                class="block h-3 w-3 animate-spin rounded-full border-2 border-white/30 border-t-white"
                            />
                            <template v-else>{{ badgeText(child.badgeKey) }}</template>
                        </span>
                    </router-link>
                </div>
            </Transition>
        </Teleport>

        <!-- ======================= دراور موبایل (Teleport) ======================= -->
        <Teleport to="body">
            <!-- پس‌زمینه تیره -->
            <Transition
                enter-active-class="transition-opacity duration-200"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-200"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="isMobileOpen"
                    class="fixed inset-0 z-[99998] bg-slate-900/50 backdrop-blur-[2px] lg:hidden"
                    @click="closeMobile"
                />
            </Transition>

            <!-- خود دراور (از سمت راست) -->
            <Transition
                enter-active-class="transition-transform duration-300 ease-out"
                enter-from-class="translate-x-full"
                leave-active-class="transition-transform duration-200 ease-in"
                leave-to-class="translate-x-full"
            >
                <aside
                    v-if="isMobileOpen"
                    class="fixed inset-y-0 right-0 z-[99999] flex w-[85%] max-w-sm flex-col bg-white shadow-2xl lg:hidden"
                    role="dialog"
                    aria-modal="true"
                    aria-label="منوی اصلی"
                >
                    <!-- هدر دراور -->
                    <div class="flex h-14 shrink-0 items-center justify-between border-b border-slate-200 px-4">
                        <span class="text-sm font-bold text-slate-800">منوی مدیریت</span>
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 active:scale-95"
                            aria-label="بستن منو"
                            @click="closeMobile"
                        >
                            <X :size="20" :stroke-width="1.8"/>
                        </button>
                    </div>

                    <!-- محتوای قابل اسکرول -->
                    <div class="flex-1 space-y-1 overflow-y-auto overscroll-contain p-2 pb-8">
                        <template v-for="item in visibleItems" :key="item.type === 'group' ? item.key : item.path">

                            <!-- لینک مستقیم -->
                            <router-link
                                v-if="item.type === 'link'"
                                :to="item.path"
                                :aria-current="isActivePath(item.path) ? 'page' : undefined"
                                :class="[
                                    'flex items-center gap-3 rounded-lg px-3 py-3 text-sm transition active:bg-slate-100',
                                    isActivePath(item.path)
                                        ? 'bg-teal-50 font-semibold text-teal-600'
                                        : 'text-slate-600 hover:bg-slate-50'
                                ]"
                            >
                                <component :is="item.icon" :size="20" :stroke-width="1.8"/>
                                <span class="flex-1">{{ item.title }}</span>
                            </router-link>

                            <!-- گروه آکاردئونی -->
                            <div v-else>
                                <button
                                    type="button"
                                    :aria-expanded="mobileOpenGroup === item.key"
                                    @click="toggleMobileGroup(item.key)"
                                    :class="[
                                        'flex w-full items-center gap-3 rounded-lg px-3 py-3 text-sm transition active:bg-slate-100',
                                        isGroupActive(item) ? 'font-semibold text-teal-600' : 'text-slate-600 hover:bg-slate-50'
                                    ]"
                                >
                                    <component :is="item.icon" :size="20" :stroke-width="1.8"/>
                                    <span class="flex-1 text-start">{{ item.title }}</span>

                                    <span
                                        v-if="groupBadge(item) > 0"
                                        class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[11px] font-bold leading-none text-white"
                                    >
                                        {{ groupBadgeText(item) }}
                                    </span>

                                    <ChevronDown
                                        :size="16"
                                        :stroke-width="1.8"
                                        :class="['transition-transform duration-200', mobileOpenGroup === item.key ? 'rotate-180' : '']"
                                    />
                                </button>

                                <div
                                    v-if="mobileOpenGroup === item.key"
                                    class="mr-5 mt-1 space-y-0.5 border-r-2 border-slate-100 pr-2"
                                >
                                    <router-link
                                        v-for="child in item.children"
                                        :key="child.path"
                                        :to="child.path"
                                        :aria-current="isActivePath(child.path) ? 'page' : undefined"
                                        :class="[
                                            'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition active:bg-slate-100',
                                            isActivePath(child.path)
                                                ? 'bg-teal-50 font-semibold text-teal-600'
                                                : 'text-slate-600 hover:bg-slate-50'
                                        ]"
                                    >
                                        <component :is="child.icon" :size="18" :stroke-width="1.8"/>
                                        <span class="flex-1">{{ child.title }}</span>

                                        <span
                                            v-if="child.badgeKey && (getBadge(child.badgeKey) > 0 || isBadgeLoading)"
                                            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[11px] font-bold leading-none text-white"
                                        >
                                            <span
                                                v-if="isBadgeLoading"
                                                class="block h-3 w-3 animate-spin rounded-full border-2 border-white/30 border-t-white"
                                            />
                                            <template v-else>{{ badgeText(child.badgeKey) }}</template>
                                        </span>
                                    </router-link>
                                </div>
                            </div>
                        </template>
                    </div>
                </aside>
            </Transition>
        </Teleport>
    </nav>
</template>
