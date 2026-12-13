<script setup>
import {ref, computed, onMounted} from 'vue'

const props = defineProps({
    serviceId: {
        type: [Number, String],
        default: null,
    },

    readOnly: {
        type: Boolean,
        default: false,
    },
})

const emit = defineEmits(['saved', 'loaded', 'close'])

const statusOptions = [
    {value: true, label: 'فعال'},
    {value: false, label: 'غیرفعال'},
]

const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100 disabled:cursor-not-allowed disabled:bg-slate-100'

const loading = ref(false)
const saving = ref(false)
const error = ref(null)

const categories = ref([])
const smsTemplate = ref({preview: '', variables: []})

const supportPhone = ref('')

const form = ref({
    title: '',
    slug: '',
    service_category_id: '',
    tag: '',
    phone: '',
    is_active: true,
    is_in_demand: false,
    sort_order: 0,
    short_description: '',
    description: '',
    sms_notify_enabled: false,
    sms_phone_type: 'support',
    sms_phone: '',
})

const canSave = computed(() =>
    !props.readOnly && !saving.value && !loading.value
)

const isEdit = computed(() => !!props.serviceId)

const statusBadge = computed(() =>
    form.value.is_active
        ? {label: 'منتشر شده', class: 'bg-emerald-100 text-emerald-700'}
        : {label: 'پیش‌نویس', class: 'bg-slate-200 text-slate-600'}
)

const slugPreview = computed(() =>
    form.value.slug
        ? `/services/detail/${form.value.slug}`
        : '—'
)


/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function formatNumber(value)
{
    return Number(value ?? 0).toLocaleString('fa-IR')
}

// تبدیل متن فارسی/انگلیسی به slug ساده
function slugify(text)
{
    return text
    .trim()
    .toLowerCase()
    .replace(/[\s_]+/g, '-')
    .replace(/[^\w\u0600-\u06FF-]+/g, '')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
}


/*
|--------------------------------------------------------------------------
| Data
|--------------------------------------------------------------------------
*/

async function getData()
{
    loading.value = true
    error.value = null

    try
    {
        const response = await axios.post(
            Routes.service.jspanel,
            {
                service_id: props.serviceId || null,
            }
        )

        const data = response.data.data

        categories.value = data.categories ?? []
        supportPhone.value = data.support_phone ?? ''
        if (!data.service)
        {
            return
        }

        const service = data.service

        form.value = {
            title: service.title ?? '',
            slug: service.slug ?? '',
            service_category_id: service.service_category_id ?? '',
            tag: service.tag ?? '',
            phone: service.phone ?? '',          // جایگزین icon
            is_active: !!service.is_active,
            is_in_demand: !!service.is_in_demand,
            sort_order: Number(service.sort_order ?? 0),
            sms_phone_type: service.sms_phone_type ?? 'support',
            sms_phone: service.sms_phone ?? '',
            short_description: service.short_description ?? '',
            description: service.description ?? '',
            sms_notify_enabled: !!service.sms_notify_enabled,
        }
        smsTemplate.value = data.sms_template ?? smsTemplate.value
        emit('loaded', {
            id: service.id,
            title: service.title ?? '',
        })
    } catch (err)
    {
        console.error('خطا در دریافت اطلاعات خدمت:', err)

        error.value =
            err?.response?.data?.message ??
            'خطا در دریافت اطلاعات خدمت.'
    } finally
    {
        loading.value = false
    }
}


/*
|--------------------------------------------------------------------------
| Validation & Save
|--------------------------------------------------------------------------
*/

function validate()
{
    error.value = null

    if (!form.value.title.trim())
    {
        error.value = 'عنوان خدمت را وارد کنید.'
        return false
    }

    if (!form.value.slug.trim())
    {
        error.value = 'نامک (Slug) را وارد کنید.'
        return false
    }

    if (Number(form.value.sort_order) < 0)
    {
        error.value = 'ترتیب نمایش نمی‌تواند منفی باشد.'
        return false
    }
    if (form.value.sms_notify_enabled)
    {
        if (form.value.sms_phone_type === 'support' && !supportPhone.value)
        {
            error.value = 'شماره پشتیبانی در تنظیمات سیستم تعریف نشده است.'
            return false
        }

        if (
            form.value.sms_phone_type === 'custom' &&
            !/^09\d{9}$/.test(form.value.sms_phone.trim())
        )
        {
            error.value = 'شماره موبایل معتبر وارد کنید.'
            return false
        }
    }
    return true
}

async function saveService()
{
    if (props.readOnly || !validate())
    {
        return
    }

    saving.value = true
    error.value = null

    try
    {
        const payload = {
            title: form.value.title.trim(),
            slug: slugify(form.value.slug),
            service_category_id: form.value.service_category_id || null,
            tag: form.value.tag.trim() || null,
            phone: form.value.phone.trim() || null,   // جایگزین icon
            is_active: !!form.value.is_active,
            is_in_demand: !!form.value.is_in_demand,
            sort_order: Number(form.value.sort_order),
            short_description: form.value.short_description.trim() || null,
            description: form.value.description || null,
            sms_notify_enabled: !!form.value.sms_notify_enabled,
            sms_phone_type: form.value.sms_phone_type,
            sms_phone: form.value.sms_phone_type === 'custom'
                ? form.value.sms_phone.trim()
                : null,
        }

        const response = isEdit.value
            ? await axios.patch(
                Routes.service.update(props.serviceId),
                payload
            )
            : await axios.post(
                Routes.service.store,
                payload
            )

        const id =
            response.data?.data?.service?.id ??
            response.data?.data?.id ??
            props.serviceId

        $toast.success(
            isEdit.value
                ? 'اطلاعات خدمت با موفقیت ویرایش شد.'
                : 'خدمت با موفقیت ثبت شد.'
        )

        emit('saved', {
            id,
            title: payload.title,
        })
    } catch (err)
    {
        console.error('خطا در ذخیره خدمت:', err)

        const errors = err?.response?.data?.errors
        const firstError = errors
            ? Object.values(errors)[0]?.[0]
            : null

        error.value =
            firstError ??
            err?.response?.data?.message ??
            'ذخیره خدمت انجام نشد.'
    } finally
    {
        saving.value = false
    }
}

onMounted(getData)
</script>

<template>
    <div>
        <!-- Loading -->
        <div
            v-if="loading"
            class="flex min-h-[400px] items-center justify-center"
        >
            <i class="fa-solid fa-spinner fa-spin ml-2 text-xl text-teal-600"></i>
            <span class="text-sm text-slate-500">در حال بارگذاری...</span>
        </div>

        <div v-else class="mx-auto max-w-4xl space-y-5">
            <!-- Error -->
            <div
                v-if="error"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ error }}
            </div>

            <!-- is_active header -->
            <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">
                    اطلاعات پایه، نمایش در سایت و تنظیمات خدمت
                </p>

                <span
                    class="shrink-0 rounded-lg px-3 py-1 text-xs font-bold"
                    :class="statusBadge.class"
                >
                    {{ statusBadge.label }}
                </span>
            </div>

            <!-- Basic info -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-5 font-bold text-slate-800">اطلاعات پایه</h3>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            عنوان خدمت
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="عنوان خدمت را وارد کنید"
                            :disabled="readOnly"
                            :class="inputClass"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            نامک (Slug)
                        </label>
                        <input
                            v-model="form.slug"
                            type="text"
                            dir="ltr"
                            placeholder="water-piping"
                            :disabled="readOnly"
                            :class="inputClass"
                        />
                        <p class="mt-1.5 text-[11px] text-slate-400" dir="ltr">
                            {{ slugPreview }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            وضعیت انتشار
                        </label>

                        <div class="flex items-center gap-6 rounded-xl border border-slate-300 bg-white px-4 py-3">
                            <label
                                v-for="option in statusOptions"
                                :key="option.value"
                                class="flex items-center gap-2 text-sm text-slate-700"
                                :class="readOnly ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'"
                            >
                                <input
                                    v-model="form.is_active"
                                    type="radio"
                                    name="service-is_active"
                                    :value="option.value"
                                    :disabled="readOnly"
                                    class="h-4 w-4 accent-teal-600"
                                />
                                {{ option.label }}
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            دسته‌بندی
                        </label>
                        <AppSelect
                            v-model="form.service_category_id"
                            field="service_category_id"
                            placeholder="انتخاب دسته‌بندی"
                            search-placeholder="جستجوی دسته‌بندی..."
                            :options="categories"
                            value-key="id"
                            :option-label="p => p.title"
                            :search-keys="['title']"
                            :disabled="readOnly"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            برچسب
                        </label>
                        <input
                            v-model="form.tag"
                            type="text"
                            placeholder="مثلاً: خدمت تخصصی"
                            :disabled="readOnly"
                            :class="inputClass"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            شماره تماس
                        </label>
                        <input
                            v-model="form.phone"
                            type="tel"
                            dir="ltr"
                            placeholder="09123456789"
                            :disabled="readOnly"
                            :class="inputClass"
                        />
                    </div>
                </div>
            </div>

            <!-- Display settings -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-5 font-bold text-slate-800">تنظیمات نمایش</h3>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            ترتیب نمایش
                        </label>
                        <input
                            v-model.number="form.sort_order"
                            type="number"
                            min="0"
                            dir="ltr"
                            :disabled="readOnly"
                            :class="inputClass"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50/50 px-4 py-3 text-sm text-slate-700"
                            :class="readOnly ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'"
                        >
                            <input
                                v-model="form.is_in_demand"
                                type="checkbox"
                                :disabled="readOnly"
                                class="h-4 w-4 accent-amber-500"
                            />
                            <span>
                                <strong class="block font-bold text-slate-800">خدمت پرتقاضا</strong>
                                <span class="text-xs text-slate-500">
                                    در بخش «خدمات پرتقاضا» صفحه اصلی نمایش داده می‌شود.
                                </span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>


            <!-- SMS settings -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5">
                    <h3 class="font-bold text-slate-800">اطلاع‌رسانی پیامکی</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        تعیین شماره دریافت‌کننده پیامک درخواست جدید
                    </p>
                </div>

                <div class="space-y-4">
                    <label
                        class="flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50/50 px-4 py-3 text-sm text-slate-700"
                        :class="readOnly ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'"
                    >
            <span>
                <strong class="block font-bold text-slate-800">
                    اطلاع‌رسانی درخواست از طریق پیامک
                </strong>
                <span class="text-xs text-slate-500">
                    با فعال‌سازی این گزینه، هنگام ثبت درخواست جدید پیامک ارسال می‌شود.
                </span>
            </span>

                        <input
                            v-model="form.sms_notify_enabled"
                            type="checkbox"
                            :disabled="readOnly"
                            class="h-5 w-5 accent-sky-600"
                        />
                    </label>

                    <div
                        v-if="form.sms_notify_enabled"
                        class="space-y-4 rounded-xl border border-slate-200 p-4"
                    >
                        <h4 class="text-sm font-bold text-slate-700">
                            شماره دریافت‌کننده پیامک
                        </h4>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-3"
                            :class="form.sms_phone_type === 'support'
                    ? 'border-teal-300 bg-teal-50/50'
                    : 'border-slate-200'"
                        >
                            <input
                                v-model="form.sms_phone_type"
                                type="radio"
                                value="support"
                                :disabled="readOnly"
                                class="mt-1 h-4 w-4 accent-teal-600"
                            />

                            <span>
                    <strong class="block text-sm text-slate-800">
                        استفاده از شماره تماس پشتیبانی
                    </strong>

                    <span class="mt-1 block text-xs text-slate-500">
                        شماره پیش‌فرض پشتیبانی
                    </span>

                    <span
                        v-if="supportPhone"
                        class="mt-2 block text-sm font-bold"
                        dir="ltr"
                    >
                        {{ supportPhone }}
                    </span>

                    <span
                        v-else
                        class="mt-2 block text-xs text-red-600"
                    >
                        شماره پشتیبانی تعریف نشده است.
                    </span>
                </span>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-3"
                            :class="form.sms_phone_type === 'custom'
                    ? 'border-teal-300 bg-teal-50/50'
                    : 'border-slate-200'"
                        >
                            <input
                                v-model="form.sms_phone_type"
                                type="radio"
                                value="custom"
                                :disabled="readOnly"
                                class="mt-1 h-4 w-4 accent-teal-600"
                            />

                            <span>
                    <strong class="block text-sm text-slate-800">
                        وارد کردن شماره دیگر
                    </strong>
                    <span class="mt-1 block text-xs text-slate-500">
                        شماره اختصاصی دریافت پیامک را وارد کنید.
                    </span>
                </span>
                        </label>

                        <div v-if="form.sms_phone_type === 'custom'">
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                شماره موبایل دریافت‌کننده
                            </label>

                            <input
                                v-model="form.sms_phone"
                                type="tel"
                                inputmode="numeric"
                                dir="ltr"
                                maxlength="11"
                                placeholder="09123456789"
                                :disabled="readOnly"
                                :class="inputClass"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            قالب پیامک (تعریف‌شده در سرویس پیامکی)
                        </label>

                        <div
                            dir="rtl"
                            class="whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-7 text-slate-700"
                        >
                            {{ smsTemplate.preview || 'قالبی تعریف نشده است.' }}
                        </div>

                        <div class="mt-2 flex flex-wrap gap-2">
                <span
                    v-for="variable in smsTemplate.variables"
                    :key="variable"
                    class="rounded-md bg-slate-100 px-2 py-1 text-[11px] text-slate-500"
                    dir="ltr"
                >
                    {{ variable }}
                </span>
                        </div>

                        <p class="mt-2 text-[11px] text-slate-400">
                            این قالب فقط نمایش داده می‌شود و از پنل سرویس پیامکی قابل ویرایش است.
                        </p>
                    </div>
                </div>
            </div>
            <!-- Description -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-5 font-bold text-slate-800">توضیحات</h3>

                <div class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            توضیح کوتاه
                        </label>
                        <textarea
                            v-model="form.short_description"
                            rows="2"
                            placeholder="توضیح کوتاه برای نمایش در کارت خدمت..."
                            :disabled="readOnly"
                            :class="inputClass"
                        ></textarea>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            توضیحات کامل
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="5"
                            placeholder="توضیحات کامل خدمت..."
                            :disabled="readOnly"
                            :class="inputClass"
                        ></textarea>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div v-if="!readOnly" class="sticky bottom-0 z-40 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">
                <div class="flex gap-3">
                    <button
                        type="button"
                        :disabled="saving"
                        class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
                        @click="emit('close')"
                    >
                        انصراف
                    </button>
                    <button
                        type="button"
                        :disabled="!canSave"
                        class="flex-1 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="saveService"
                    >
                        <i
                            v-if="saving"
                            class="fa-solid fa-spinner fa-spin ml-2"
                        ></i>

                        {{
                            saving
                                ? 'در حال ذخیره...'
                                : isEdit
                                    ? 'ذخیره تغییرات'
                                    : 'ثبت خدمت'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>