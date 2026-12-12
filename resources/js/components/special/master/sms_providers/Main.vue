<script setup>
import {onMounted, ref} from 'vue'
import Swal from 'sweetalert2'
import {
    MessageSquare,
    Save,
    ShieldCheck,
    CheckCircle2,
    AlertCircle,
    Loader2,
    KeyRound,
    Server,
    Plus,
    Trash2,
    Settings2,
    FileText,
} from 'lucide-vue-next'
import axios from 'axios'

// ======================================================
// State
// ======================================================

const loading = ref(false)
const saving = ref(false)

const templatesLoading = ref(false)
const templateAdding = ref(false)

// تب فعال: 'providers' | 'templates'
const activeTab = ref('providers')

const tabs = [
    {key: 'providers', label: 'تنظیمات پنل‌ها', icon: Settings2},
    {key: 'templates', label: 'قالب‌های پیامکی', icon: FileText},
]

// وضعیت هر ردیف: { [id]: 'saving' | 'deleting' }
const rowState = ref({})

const message = ref({
    type: '',
    text: '',
})

const errors = ref({})

const activeProvider = ref('sms_ir')

// مجوز اینماد (enemad)
const enemad = ref(false)

const providers = ref([
    {
        provider: 'sms_ir',
        title: 'SMS.ir',
        api_url: '',
        api_key: '',
        has_api_key: false,
        is_active: false,
    },
    {
        provider: 'melipayamak',
        title: 'ملی پیامک',
        api_url: '',
        api_key: '',
        secret_key: '',
        username: '',
        password: '',
        sender_number: '',
        has_api_key: false,
        has_secret_key: false,
        has_password: false,
        is_active: false,
    },
])

// ======================================================
// SMS Templates
// ======================================================

const smsTemplates = ref([])

const newTemplate = ref({
    name: '',
    title: '',
    body: '',
    sms_ir_template_id: '',
    melipayamak_body_id: '',
    is_active: true,
})

// ======================================================
// Computed
// ======================================================

const smsIr = {
    get value()
    {
        return providers.value.find(
            item => item.provider === 'sms_ir'
        )
    }
}

const meliPayamak = {
    get value()
    {
        return providers.value.find(
            item => item.provider === 'melipayamak'
        )
    }
}

// ======================================================
// Helpers
// ======================================================

let messageTimeout = null

function showMessage(type, text)
{
    message.value = {type, text}

    if (messageTimeout)
    {
        clearTimeout(messageTimeout)
    }

    if (type === 'success')
    {
        messageTimeout = setTimeout(() =>
        {
            message.value = {type: '', text: ''}
        }, 4000)
    }
}

function getProvider(key)
{
    return providers.value.find(
        item => item.provider === key
    )
}

/**
 * آدرس روت را می‌سازد (برای Route Model Binding لاراول، با id رکورد).
 * هر دو حالت پشتیبانی می‌شود:
 *  - تابع:  update: id => `/admin/sms-templates/${id}`
 *  - رشته:  '/admin/sms-templates/{id}'  یا  '/admin/sms-templates/:id'
 */
function routeUrl(route, id)
{
    if (typeof route === 'function')
    {
        return route(id)
    }

    return String(route)
    .replace('{id}', encodeURIComponent(id))
    .replace(':id', encodeURIComponent(id))
}

function normalizeTemplate(item)
{
    return {
        ...item,
        body: item.body ?? '',
        sms_ir_template_id: item.sms_ir_template_id ?? '',
        melipayamak_body_id: item.melipayamak_body_id ?? '',
        is_active: !!item.is_active,
    }
}

function templatePayload(item, withName = true)
{
    return {
        ...(withName ? {name: item.name} : {}),
        title: item.title.trim(),
        body: item.body?.trim() ?? '',
        sms_ir_template_id:
            item.sms_ir_template_id?.toString().trim() || null,
        melipayamak_body_id:
            item.melipayamak_body_id?.toString().trim() || null,
        is_active: !!item.is_active,
    }
}

function setRowState(id, state)
{
    if (state)
    {
        rowState.value = {...rowState.value, [id]: state}
        return
    }

    const copy = {...rowState.value}
    delete copy[id]
    rowState.value = copy
}

function errorMessage(error, fallback)
{
    if (error.response?.status === 422)
    {
        const first = Object.values(error.response.data?.errors ?? {})[0]

        return (
            (Array.isArray(first) ? first[0] : first) ??
            error.response.data?.message ??
            'اطلاعات واردشده معتبر نیست'
        )
    }

    return error.response?.data?.message ?? fallback
}

// ======================================================
// Get Provider Data
// ======================================================

async function getData() {
    loading.value = true

    try {
        const response = await axios.get(
            Routes.smsProviders.getData
        )

        if (!response.data.success) {
            showMessage(
                'error',
                response.data.message ?? 'خطا در دریافت تنظیمات'
            )
            return
        }

        const data = response.data.data ?? {}

        // پنل انتخاب‌شده در تنظیمات
        activeProvider.value = data.active_provider ?? 'sms_ir'

        // وضعیت اینماد
        enemad.value = Boolean(data.enemad)

        // دریافت اطلاعات پنل‌ها
        if (Array.isArray(data.providers)) {
            data.providers.forEach(item => {
                const provider = getProvider(item.provider)

                if (!provider) {
                    return
                }

                provider.title = item.title ?? provider.title
                provider.api_url = item.api_url ?? ''

                // وضعیت فعال بودن از دیتابیس
                provider.is_active = Boolean(item.is_active)

                if (provider.provider === 'sms_ir') {
                    provider.has_api_key = Boolean(item.has_api_key)
                    provider.api_key = ''
                    return
                }

                // اطلاعات ملی پیامک
                provider.username = item.username ?? ''
                provider.sender_number = item.sender_number ?? ''

                provider.has_api_key = Boolean(item.has_api_key)
                provider.has_secret_key = Boolean(item.has_secret_key)
                provider.has_password = Boolean(item.has_password)

                // اطلاعات محرمانه از سرور دریافت نمی‌شوند
                provider.api_key = ''
                provider.secret_key = ''
                provider.password = ''
            })
        }

    } catch (error) {
        console.error('خطا در دریافت تنظیمات پیامک:', error)

        showMessage(
            'error',
            error.response?.data?.message ??
            'خطا در دریافت اطلاعات پنل‌های پیامکی'
        )

    } finally {
        loading.value = false
    }
}

// ======================================================
// Provider Validation
// ======================================================

function validate()
{
    const e = {}

    providers.value.forEach(provider =>
    {
        const key = provider.provider

        if (key === 'sms_ir' && enemad.value)
        {
            if (!provider.api_url.trim())
            {
                e.sms_ir_api_url = 'آدرس API را وارد کنید'
            }

            if (!provider.has_api_key && !provider.api_key.trim())
            {
                e.sms_ir_api_key = 'کلید API را وارد کنید'
            }
        }

        if (key === 'melipayamak')
        {
            if (!provider.username.trim())
            {
                e.melipayamak_username = 'نام کاربری را وارد کنید'
            }

            if (!provider.has_password && !provider.password.trim())
            {
                e.melipayamak_password = 'رمز عبور را وارد کنید'
            }

            if (!provider.sender_number.trim())
            {
                e.melipayamak_sender_number =
                    'شماره فرستنده را وارد کنید'
            }
        }
    })

    errors.value = e

    return Object.keys(e).length === 0
}

// ======================================================
// Server Validation Errors
// ======================================================

function handleServerErrors(serverErrors)
{
    const e = {}

    Object.entries(serverErrors).forEach(([key, messages]) =>
    {
        const match = key.match(/^providers\.(\d+)\.(.+)$/)

        if (match)
        {
            const index = Number(match[1])
            const field = match[2]
            const provider = providers.value[index]

            if (provider)
            {
                e[`${provider.provider}_${field}`] =
                    Array.isArray(messages) ? messages[0] : messages
            }
        }
        else
        {
            e[key] = Array.isArray(messages) ? messages[0] : messages
        }
    })

    errors.value = e
}

// ======================================================
// Save Providers
// ======================================================

async function saveSettings()
{
    message.value = {type: '', text: ''}
    errors.value = {}

    if (activeProvider.value === 'sms_ir' && !enemad.value)
    {
        showMessage(
            'error',
            'استفاده از SMS.ir نیازمند مجوز اینماد است؛ ابتدا اینماد را فعال کنید یا پنل دیگری را انتخاب کنید'
        )
        return
    }

    if (!validate())
    {
        showMessage(
            'error',
            'لطفاً اطلاعات ضروری پنل‌ها را تکمیل کنید'
        )
        return
    }

    saving.value = true

    try
    {
        const payload = {
            active_provider: activeProvider.value,
            enemad: enemad.value,

            providers: providers.value.map(provider =>
            {
                if (provider.provider === 'sms_ir')
                {
                    return {
                        provider: provider.provider,
                        api_url: provider.api_url.trim() || null,
                        api_key: provider.api_key.trim() || null,
                    }
                }

                return {
                    provider: provider.provider,
                    api_url: provider.api_url?.trim() || null,
                    api_key: provider.api_key?.trim() || null,
                    secret_key: provider.secret_key?.trim() || null,
                    username: provider.username.trim() || null,
                    password: provider.password || null,
                    sender_number: provider.sender_number.trim() || null,
                }
            }),
        }

        const response = await axios.post(
            Routes.smsProviders.save,
            payload
        )

        if (!response.data.success)
        {
            showMessage(
                'error',
                response.data.message ?? 'ذخیره تنظیمات انجام نشد'
            )
            return
        }

        showMessage(
            'success',
            response.data.message ?? 'تنظیمات با موفقیت ذخیره شد'
        )

        await getData()

    } catch (error)
    {
        console.error('خطا در ذخیره تنظیمات پیامک:', error)

        if (error.response?.status === 422)
        {
            handleServerErrors(error.response.data.errors ?? {})

            showMessage(
                'error',
                error.response.data.message ??
                'اطلاعات واردشده معتبر نیست'
            )
        }
        else
        {
            showMessage(
                'error',
                error.response?.data?.message ??
                'خطا در ارتباط با سرور'
            )
        }
    } finally
    {
        saving.value = false
    }
}

// ======================================================
// Get SMS Templates
// ======================================================

async function getSmsTemplates()
{
    templatesLoading.value = true

    try
    {
        const response = await axios.get(
            Routes.smsTemplates.getData
        )

        if (!response.data.success)
        {
            showMessage(
                'error',
                response.data.message ?? 'خطا در دریافت قالب‌ها'
            )
            return
        }

        smsTemplates.value = (
            response.data.data?.templates ?? []
        ).map(normalizeTemplate)

    } catch (error)
    {
        console.error('خطا در دریافت قالب‌های پیامکی:', error)

        showMessage(
            'error',
            error.response?.data?.message ??
            'خطا در دریافت قالب‌های پیامکی'
        )
    } finally
    {
        templatesLoading.value = false
    }
}

// ======================================================
// Add SMS Template  (POST  Routes.smsTemplates.store)
// ======================================================

async function addSmsTemplate()
{
    message.value = {type: '', text: ''}

    const template = {
        name: newTemplate.value.name.trim(),
        title: newTemplate.value.title.trim(),
        body: newTemplate.value.body.trim(),
        sms_ir_template_id: newTemplate.value.sms_ir_template_id.trim(),
        melipayamak_body_id: newTemplate.value.melipayamak_body_id.trim(),
        is_active: newTemplate.value.is_active,
    }

    if (!template.name || !template.title || !template.body)
    {
        showMessage('error', 'نام، عنوان و متن قالب الزامی است')
        return
    }

    if (!/^[a-z][a-z0-9_]*$/.test(template.name))
    {
        showMessage(
            'error',
            'نام قالب باید با حروف انگلیسی کوچک شروع شود و فقط شامل حروف کوچک، عدد و زیرخط باشد'
        )
        return
    }

    if (smsTemplates.value.some(item => item.name === template.name))
    {
        showMessage('error', 'این نام قالب قبلاً ثبت شده است')
        return
    }

    templateAdding.value = true

    try
    {
        const response = await axios.post(
            Routes.smsTemplates.store,
            templatePayload(template)
        )

        if (!response.data.success)
        {
            showMessage(
                'error',
                response.data.message ?? 'افزودن قالب انجام نشد'
            )
            return
        }

        newTemplate.value = {
            name: '',
            title: '',
            body: '',
            sms_ir_template_id: '',
            melipayamak_body_id: '',
            is_active: true,
        }

        showMessage(
            'success',
            response.data.message ?? 'قالب با موفقیت اضافه شد'
        )

        await getSmsTemplates()

    } catch (error)
    {
        console.error('خطا در افزودن قالب:', error)

        showMessage('error', errorMessage(error, 'خطا در افزودن قالب'))
    } finally
    {
        templateAdding.value = false
    }
}

// ======================================================
// Update SMS Template  (PUT  Routes.smsTemplates.update)
// ======================================================

async function updateSmsTemplate(template)
{
    message.value = {type: '', text: ''}

    if (!template.title?.trim())
    {
        showMessage('error', 'عنوان قالب نمی‌تواند خالی باشد')
        return
    }

    setRowState(template.id, 'saving')

    try
    {
        const response = await axios.put(
            routeUrl(Routes.smsTemplates.update, template.id),
            templatePayload(template, false)
        )

        if (!response.data.success)
        {
            showMessage(
                'error',
                response.data.message ?? 'ویرایش قالب انجام نشد'
            )
            return
        }

        showMessage(
            'success',
            response.data.message ?? 'قالب با موفقیت ویرایش شد'
        )

        await getSmsTemplates()

    } catch (error)
    {
        console.error('خطا در ویرایش قالب:', error)

        showMessage('error', errorMessage(error, 'خطا در ویرایش قالب'))
    } finally
    {
        setRowState(template.id, null)
    }
}

// ======================================================
// Delete SMS Template  (DELETE  Routes.smsTemplates.destroy)
// ======================================================

async function deleteSmsTemplate(template)
{
    if (!template?.id)
    {
        return
    }

    // مرحله اول تأیید
    const firstConfirm = await Swal.fire({
        title: 'حذف قالب؟',
        text: `آیا از حذف «${template.title}» مطمئن هستید؟`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ادامه حذف',
        cancelButtonText: 'انصراف',
        confirmButtonColor: '#d97706',
        reverseButtons: true,
    })

    if (!firstConfirm.isConfirmed)
    {
        return
    }

    // مرحله دوم تأیید نهایی
    const finalConfirm = await Swal.fire({
        title: 'هشدار نهایی!',
        html: `
            <div style="text-align:center">
                <div style="font-size:55px;color:#dc2626;margin-bottom:12px">
                    ⚠
                </div>
                <p style="font-size:15px;color:#dc2626;font-weight:bold">
                    این عمل غیرقابل بازگشت می‌باشد!
                </p>
                <p style="font-size:13px;color:#64748b;margin-top:10px">
                    آیا واقعاً مطمئن هستید که می‌خواهید این قالب را برای همیشه حذف کنید؟
                </p>
            </div>
        `,
        icon: 'error',
        showCancelButton: true,
        confirmButtonText: 'بله، حذف دائمی',
        cancelButtonText: 'بازگشت',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        reverseButtons: true,
        focusCancel: true,
    })

    if (!finalConfirm.isConfirmed)
    {
        return
    }

    // اجرای حذف
    setRowState(template.id, 'deleting')

    try
    {
        const response = await axios.delete(
            routeUrl(Routes.smsTemplates.destroy, template.id)
        )

        showMessage(
            'success',
            response.data?.message ?? 'قالب با موفقیت حذف شد.'
        )

        await getSmsTemplates()
    } catch (error)
    {
        console.error('خطا در حذف قالب:', error)

        showMessage(
            'error',
            errorMessage(error, 'حذف قالب با خطا مواجه شد.')
        )
    } finally
    {
        setRowState(template.id, null)
    }
}

// ======================================================
// Mounted
// ======================================================

onMounted(() =>
{
    getData()
    getSmsTemplates()
})
</script>

<template>
    <div dir="rtl" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                    مدیریت پنل‌های پیامکی
                </h1>

                <p class="mt-2 text-sm text-slate-400">
                    مدیریت پنل‌های ارسال پیامک و قالب‌های پیامکی سامانه
                </p>
            </div>

            <button
                v-if="activeTab === 'providers'"
                type="button"
                :disabled="saving || loading"
                @click="saveSettings"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <Loader2 v-if="saving" :size="18" class="animate-spin"/>
                <Save v-else :size="18"/>

                {{ saving ? 'در حال ذخیره ...' : 'ذخیره تنظیمات' }}
            </button>
        </div>

        <!-- Message -->
        <div
            v-if="message.text"
            :class="[
                'flex items-center gap-3 rounded-xl p-4 text-sm',
                message.type === 'success'
                    ? 'bg-emerald-50 text-emerald-800'
                    : 'bg-red-50 text-red-800'
            ]"
        >
            <CheckCircle2
                v-if="message.type === 'success'"
                :size="20"
                class="shrink-0"
            />

            <AlertCircle
                v-else
                :size="20"
                class="shrink-0"
            />

            <span>{{ message.text }}</span>
        </div>

        <!-- Tabs -->
        <div class="border-b border-slate-200">
            <nav class="-mb-px flex gap-1 overflow-x-auto" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === tab.key"
                    @click="activeTab = tab.key"
                    :class="[
                        'inline-flex shrink-0 items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition',
                        activeTab === tab.key
                            ? 'border-teal-600 text-teal-700'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700'
                    ]"
                >
                    <component :is="tab.icon" :size="18"/>
                    {{ tab.label }}
                </button>
            </nav>
        </div>

        <!-- ================= Tab: Providers ================= -->
        <div v-show="activeTab === 'providers'" class="space-y-6">


            <!-- Active Provider -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <MessageSquare :size="21"/>
                    </div>

                    <div>
                        <h2 class="font-bold text-slate-800">
                            پنل فعال سامانه
                        </h2>

                        <p class="mt-1 text-xs text-slate-400">
                            تمام پیامک‌های سامانه از پنل انتخاب‌شده ارسال خواهند شد.
                        </p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">

                    <label
                        v-for="provider in providers"
                        :key="provider.provider"
                        :class="[
                            'flex cursor-pointer items-center justify-between rounded-xl border p-4 transition',
                            activeProvider === provider.provider
                                ? 'border-teal-500 bg-teal-50/50'
                                : 'border-slate-200 hover:border-slate-300'
                        ]"
                    >
                        <div class="flex items-center gap-3">
                            <input
                                v-model="activeProvider"
                                type="radio"
                                :value="provider.provider"
                                class="h-4 w-4 border-slate-300 text-teal-600 focus:ring-teal-500"
                            />

                            <div>
                                <div class="font-semibold text-slate-800">
                                    {{ provider.title }}
                                </div>

                                <div class="mt-1 text-xs text-slate-400">
                                    {{
                                        provider.provider === 'sms_ir'
                                            ? 'پنل پیامکی SMS.ir'
                                            : 'پنل پیامکی ملی پیامک'
                                    }}
                                </div>
                            </div>
                        </div>

                        <!--                        <span-->
                        <!--                            v-if="activeProvider === provider.provider"-->
                        <!--                            class="rounded-full bg-teal-100 px-2.5 py-1 text-xs font-semibold text-teal-700"-->
                        <!--                        >-->
                        <!--                            انتخاب شده-->
                        <!--                        </span>-->
                        <span
                            v-if="provider.is_active"
                            class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700"
                        >
                            فعال
                        </span>

                        <span
                            v-else
                            class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500"
                        >
                            غیرفعال
                        </span>
                        <!--                        <span-->
                        <!--                            v-else-if="provider.provider === 'sms_ir' && !enemad"-->
                        <!--                            class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"-->
                        <!--                        >-->
                        <!--                            نیازمند اینماد-->
                        <!--                        </span>-->
                    </label>

                </div>
            </div>

            <!-- Loading Providers -->
            <div
                v-if="loading"
                class="flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white py-12 text-sm text-slate-500"
            >
                <Loader2 :size="20" class="animate-spin"/>
                در حال دریافت تنظیمات ...
            </div>

            <template v-else>

                <!-- SMS.ir -->
                <div v-if="activeProvider === 'sms_ir'" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex items-center justify-between border-b border-slate-100 p-5">

                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <Server :size="22"/>
                            </div>

                            <div>
                                <h2 class="font-bold text-slate-800">
                                    تنظیمات SMS.ir
                                </h2>

                                <p class="mt-1 text-xs text-slate-400">
                                    اطلاعات اتصال به سرویس ارسال سریع
                                </p>
                            </div>
                        </div>
                        <span
                            v-if="smsIr.value.is_active"
                            class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                        >
                            پنل فعال
                        </span>
                        <span
                            v-else
                            class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500"
                        >
                            پنل غیرفعال
                        </span>
                    </div>
                    <div class="space-y-5 p-5">
                        <div
                            v-if="!enemad"
                            class="flex items-center gap-2 rounded-xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"
                        >
                            <ShieldCheck :size="18" class="shrink-0"/>
                            نیازمند مجوز اینماد می‌باشد
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2" :class="!enemad && 'pointer-events-none select-none opacity-50'">

                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    آدرس API
                                </label>

                                <input
                                    v-model="smsIr.value.api_url"
                                    :disabled="!enemad"
                                    type="url"
                                    dir="ltr"
                                    placeholder="https://..."
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />

                                <p v-if="errors.sms_ir_api_url" class="mt-1 text-xs text-red-600">
                                    {{ errors.sms_ir_api_url }}
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    API Key
                                </label>

                                <input
                                    v-model="smsIr.value.api_key"
                                    :disabled="!enemad"
                                    type="password"
                                    dir="ltr"
                                    autocomplete="new-password"
                                    :placeholder="smsIr.value.has_api_key
                                        ? 'کلید ذخیره شده است؛ برای تغییر وارد کنید'
                                        : 'API Key'"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />

                                <p v-if="errors.sms_ir_api_key" class="mt-1 text-xs text-red-600">
                                    {{ errors.sms_ir_api_key }}
                                </p>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Meli Payamak -->
                <div v-if="activeProvider === 'melipayamak'" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex items-center justify-between border-b border-slate-100 p-5">

                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                                <KeyRound :size="22"/>
                            </div>

                            <div>
                                <h2 class="font-bold text-slate-800">
                                    تنظیمات ملی پیامک
                                </h2>

                                <p class="mt-1 text-xs text-slate-400">
                                    اطلاعات ورود و شماره خط ارسال
                                </p>
                            </div>
                        </div>

                        <span
                            v-if="activeProvider === 'melipayamak'"
                            class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                        >
                            پنل فعال
                        </span>
                    </div>

                    <div class="space-y-5 p-5">
                        <div class="grid gap-4 sm:grid-cols-2">

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    نام کاربری
                                </label>

                                <input
                                    v-model="meliPayamak.value.username"
                                    type="text"
                                    dir="ltr"
                                    autocomplete="off"
                                    placeholder="Username"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />

                                <p v-if="errors.melipayamak_username" class="mt-1 text-xs text-red-600">
                                    {{ errors.melipayamak_username }}
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    رمز عبور
                                </label>

                                <input
                                    v-model="meliPayamak.value.password"
                                    type="password"
                                    dir="ltr"
                                    autocomplete="new-password"
                                    :placeholder="meliPayamak.value.has_password
                                        ? 'رمز ذخیره شده است؛ برای تغییر وارد کنید'
                                        : 'Password'"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />

                                <p v-if="errors.melipayamak_password" class="mt-1 text-xs text-red-600">
                                    {{ errors.melipayamak_password }}
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    آدرس API
                                </label>

                                <input
                                    v-model="meliPayamak.value.api_url"
                                    type="url"
                                    dir="ltr"
                                    placeholder="https://rest.payamak-panel.com/api/"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    شماره فرستنده
                                </label>

                                <input
                                    v-model="meliPayamak.value.sender_number"
                                    type="text"
                                    dir="ltr"
                                    placeholder="شماره خط ارسال پیامک"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />

                                <p v-if="errors.melipayamak_sender_number" class="mt-1 text-xs text-red-600">
                                    {{ errors.melipayamak_sender_number }}
                                </p>
                            </div>

                        </div>
                    </div>
                </div>

            </template>

        </div>

        <!-- ================= Tab: Templates ================= -->
        <div v-show="activeTab === 'templates'" class="space-y-6">

            <!-- SMS Templates -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex items-center gap-3 border-b border-slate-100 p-5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                        <MessageSquare :size="22"/>
                    </div>

                    <div>
                        <h2 class="font-bold text-slate-800">
                            مدیریت قالب‌های پیامکی
                        </h2>

                        <p class="mt-1 text-xs text-slate-400">
                            شناسه قالب‌های هر پنل را مدیریت کنید.
                        </p>
                    </div>
                </div>

                <div class="space-y-5 p-5">

                    <!-- New Template -->
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">

                        <h3 class="mb-4 text-sm font-bold text-slate-700">
                            افزودن قالب جدید
                        </h3>

                        <div class="grid gap-4 sm:grid-cols-2">

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    نام ثابت قالب
                                </label>

                                <input
                                    v-model="newTemplate.name"
                                    type="text"
                                    dir="ltr"
                                    placeholder="verify_mobile"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />

                                <p class="mt-1 text-xs text-slate-400">
                                    فقط حروف انگلیسی کوچک، عدد و زیرخط
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    عنوان قالب
                                </label>

                                <input
                                    v-model="newTemplate.title"
                                    type="text"
                                    placeholder="کد تأیید موبایل"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    متن پیامک
                                </label>

                                <textarea
                                    v-model="newTemplate.body"
                                    rows="4"
                                    placeholder="متن پیامک را وارد کنید. مثال: مشتری گرامی {0}، درخواست شما در مدرن آبرو ثبت شد."
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                ></textarea>

                                <p class="mt-1 text-xs text-slate-400">
                                    متغیرها را با فرمت {0}، {1} و ... وارد کنید.
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    شناسه قالب SMS.ir
                                </label>

                                <input
                                    v-model="newTemplate.sms_ir_template_id"
                                    type="text"
                                    dir="ltr"
                                    placeholder="42296"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    شناسه الگو ملی پیامک
                                </label>

                                <input
                                    v-model="newTemplate.melipayamak_body_id"
                                    type="text"
                                    dir="ltr"
                                    placeholder="12345"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                                />
                            </div>

                        </div>

                        <div class="mt-4 flex justify-end">
                            <button
                                type="button"
                                @click="addSmsTemplate"
                                :disabled="templateAdding || templatesLoading"
                                class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <Loader2 v-if="templateAdding" :size="17" class="animate-spin"/>
                                <Plus v-else :size="17"/>

                                {{ templateAdding ? 'در حال افزودن...' : 'افزودن قالب' }}
                            </button>
                        </div>

                    </div>

                    <!-- Templates Loading -->
                    <div
                        v-if="templatesLoading"
                        class="flex items-center justify-center gap-2 py-8 text-sm text-slate-500"
                    >
                        <Loader2 :size="20" class="animate-spin"/>
                        در حال دریافت قالب‌ها...
                    </div>

                    <!-- Templates List -->
                    <div v-else-if="smsTemplates.length" class="space-y-4">

                        <div
                            v-for="template in smsTemplates"
                            :key="template.id"
                            class="rounded-xl border border-slate-200 p-4"
                        >

                            <div class="mb-4 flex items-center justify-between gap-3">

                                <div>
                                    <h3 class="font-bold text-slate-800">
                                        {{ template.title }}
                                    </h3>

                                    <p class="mt-1 text-xs text-slate-400" dir="ltr">
                                        {{ template.name }}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    @click="deleteSmsTemplate(template)"
                                    :disabled="!!rowState[template.id]"
                                    class="inline-flex items-center gap-1 rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-600 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <Loader2
                                        v-if="rowState[template.id] === 'deleting'"
                                        :size="15"
                                        class="animate-spin"
                                    />
                                    <Trash2 v-else :size="15"/>

                                    {{ rowState[template.id] === 'deleting' ? 'در حال حذف...' : 'حذف' }}
                                </button>

                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">

                                <div>
                                    <label class="mb-2 block text-xs font-medium text-slate-600">
                                        عنوان قالب
                                    </label>

                                    <input
                                        v-model="template.title"
                                        type="text"
                                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-teal-500"
                                    />
                                </div>



                                <div v-if="smsIr.value.is_active">
                                    <label class="mb-2 block text-xs font-medium text-slate-600">
                                        شناسه SMS.ir
                                    </label>

                                    <input
                                        v-model="template.sms_ir_template_id"
                                        type="text"
                                        dir="ltr"
                                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-left text-sm outline-none focus:border-teal-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-2 block text-xs font-medium text-slate-600">
                                        شناسه ملی پیامک
                                    </label>

                                    <input
                                        v-model="template.melipayamak_body_id"
                                        type="text"
                                        dir="ltr"
                                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-left text-sm outline-none focus:border-teal-500"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-medium text-slate-600">
                                        نام ثابت
                                    </label>

                                    <input
                                        :value="template.name"
                                        type="text"
                                        disabled
                                        dir="ltr"
                                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-left text-sm text-slate-500"
                                    />
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-2 block text-xs font-medium text-slate-600">
                                        متن پیامک
                                    </label>

                                    <textarea
                                        v-model="template.body"
                                        rows="4"
                                        placeholder="متن پیامک"
                                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-teal-500"
                                    ></textarea>

                                    <p class="mt-1 text-xs text-slate-400">
                                        متغیرها مانند {0} و {1} بدون تغییر ذخیره می‌شوند.
                                    </p>
                                </div>

                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">

                                <label class="inline-flex cursor-pointer items-center gap-2">
                                    <input
                                        v-model="template.is_active"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                    />

                                    <span
                                        :class="template.is_active
                                            ? 'text-emerald-600'
                                            : 'text-slate-400'"
                                        class="text-sm font-medium"
                                    >
                                        {{ template.is_active ? 'فعال' : 'غیرفعال' }}
                                    </span>
                                </label>

                                <button
                                    type="button"
                                    @click="updateSmsTemplate(template)"
                                    :disabled="!!rowState[template.id]"
                                    class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <Loader2
                                        v-if="rowState[template.id] === 'saving'"
                                        :size="15"
                                        class="animate-spin"
                                    />
                                    <Save v-else :size="15"/>

                                    {{ rowState[template.id] === 'saving' ? 'در حال ذخیره...' : 'ذخیره تغییرات' }}
                                </button>

                            </div>

                        </div>

                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-slate-200 py-8 text-center text-sm text-slate-400"
                    >
                        هنوز قالبی ثبت نشده است.
                    </div>

                </div>
            </div>

        </div>

        <!-- Security Notice (بیرون از تب‌ها، همیشه نمایش داده می‌شود) -->
        <div class="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-amber-800">
            <ShieldCheck :size="20" class="mt-0.5 shrink-0"/>

            <p class="text-sm leading-6">
                اطلاعات محرمانه پنل‌ها در سمت سرور رمزنگاری می‌شوند.
                برای حفظ امنیت، کلیدها و رمزهای ذخیره‌شده مجدداً در فرم نمایش داده نمی‌شوند.
                برای تغییر آن‌ها مقدار جدید وارد کنید.
            </p>
        </div>

    </div>
</template>