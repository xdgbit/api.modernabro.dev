<script setup>
import { ref, computed, onMounted } from 'vue'

const props = defineProps({
    categoryId: {
        type: [Number, String],
        default: null,
    },

    readOnly: {
        type: Boolean,
        default: false,
    },

    jsPanelVariableName: {
        type: String,
        required: true,
    },

    onSaved: {
        type: Function,
        default: null,
    },
})

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100 disabled:cursor-not-allowed disabled:bg-slate-100'

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const loading = ref(false)
const saving = ref(false)
const error = ref(null)

const activeTab = ref('general')

// شناسه فعلی؛ بعد از ایجاد موفق مقدار می‌گیرد و فرم به حالت ویرایش می‌رود
const currentId = ref(props.categoryId)

const parentOptions = ref([])
const imagePreview = ref(null)
const removeImage = ref(false)

const smsTemplate = ref('')
const supportPhone = ref('')

const form = ref({
    parent_id: '',
    title: '',
    slug: '',
    description: '',
    image: null,
    sort_order: 0,

    show_on_homepage: false,
    homepage_display_type: 'card',
    homepage_display_size: 'medium',
    homepage_sort_order: 0,
    request_type: '',

    sms_notification_phone: '',
    sms_phone_type: 'support',
    sms_notify_enabled: false,
})

/*
|--------------------------------------------------------------------------
| Computed
|--------------------------------------------------------------------------
*/

const isEdit = computed(() => !!currentId.value)

const availableParents = computed(() =>
    parentOptions.value.filter(
        (item) =>
            !item.parent_id &&
            String(item.id) !== String(currentId.value ?? '')
    )
)

const canSave = computed(() =>
    !props.readOnly &&
    !saving.value &&
    !loading.value
)

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function fillForm(category) {
    form.value = {
        parent_id: category.parent_id ?? '',
        title: category.title ?? '',
        slug: category.slug ?? '',
        description: category.description ?? '',
        image: null,
        sort_order: category.sort_order ?? 0,

        show_on_homepage: Boolean(category.show_on_homepage),

        homepage_display_type:
            category.homepage_display_type ?? 'card',

        homepage_display_size:
            category.homepage_display_size ?? 'medium',

        homepage_sort_order:
            category.homepage_sort_order ?? 0,

        request_type: category.request_type ?? '',

        sms_notification_phone: category.sms_notification_phone ?? '',
        // سازگاری با اطلاعات قبلی: اگر قبلاً شماره‌ای ذخیره شده، آن را اختصاصی در نظر می‌گیریم.
        sms_phone_type:
            category.sms_phone_type ??
            (category.sms_notification_phone ? 'custom' : 'support'),
        sms_notify_enabled: Boolean(category.sms_notify_enabled),
    }

    imagePreview.value = category.image_url ?? null
}

/*
|--------------------------------------------------------------------------
| Get Initial Data
|--------------------------------------------------------------------------
*/

async function getData() {
    loading.value = true
    error.value = null

    try {
        const response = await axios.post(
            Routes.service.categories.jspanel,
            {
                category_id: props.categoryId || null,
            }
        )

        const data = response.data.data

        parentOptions.value = data.parents ?? []
        smsTemplate.value = data.sms_template ?? ''
        supportPhone.value = data.support_phone ?? ''

        if (!data.category) {
            return
        }

        fillForm(data.category)
    }
    catch (err) {
        console.error(
            'خطا در دریافت اطلاعات دسته‌بندی خدمات:',
            err
        )

        error.value =
            err?.response?.data?.message ??
            'خطا در دریافت اطلاعات دسته‌بندی خدمات.'
    }
    finally {
        loading.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

function validate() {
    error.value = null

    if (!form.value.title?.trim()) {
        activeTab.value = 'general'
        error.value = 'نام دسته‌بندی خدمات را وارد کنید.'
        return false
    }

    const sortOrder = Number(form.value.sort_order)

    if (!Number.isInteger(sortOrder) || sortOrder < 0) {
        activeTab.value = 'general'
        error.value = 'ترتیب دسته‌بندی باید عدد صحیح و غیرمنفی باشد.'
        return false
    }

    if (
        form.value.sms_notify_enabled &&
        form.value.sms_phone_type === 'custom' &&
        !form.value.sms_notification_phone?.trim()
    ) {
        activeTab.value = 'sms'
        error.value = 'برای استفاده از شماره اختصاصی، شماره تماس را وارد کنید.'
        return false
    }

    if (
        form.value.sms_notify_enabled &&
        form.value.sms_phone_type === 'support' &&
        !supportPhone.value?.trim()
    ) {
        activeTab.value = 'sms'
        error.value = 'شماره تماس پشتیبانی در تنظیمات تعریف نشده است.'
        return false
    }

    const homepageSortOrder = Number(form.value.homepage_sort_order)

    if (
        !Number.isInteger(homepageSortOrder) ||
        homepageSortOrder < 0
    ) {
        activeTab.value = 'homepage'
        error.value = 'ترتیب نمایش صفحه اصلی معتبر نیست.'
        return false
    }

    const allowedTypes = [
        'card',
        'banner',
        'featured',
        'service_form',
    ]

    const allowedSizes = [
        'small',
        'medium',
        'large',
    ]

    if (!allowedTypes.includes(form.value.homepage_display_type)) {
        activeTab.value = 'homepage'
        error.value = 'نوع نمایش انتخاب‌شده معتبر نیست.'
        return false
    }

    if (!allowedSizes.includes(form.value.homepage_display_size)) {
        activeTab.value = 'homepage'
        error.value = 'اندازه نمایش انتخاب‌شده معتبر نیست.'
        return false
    }

    if (
        form.value.homepage_display_type === 'service_form' &&
        !form.value.request_type?.trim()
    ) {
        activeTab.value = 'homepage'
        error.value = 'نوع درخواست را وارد کنید.'
        return false
    }

    return true
}

/*
|--------------------------------------------------------------------------
| Save Category
|--------------------------------------------------------------------------
*/

async function saveCategory() {
    if (props.readOnly || !validate()) {
        return
    }

    saving.value = true
    error.value = null

    try {
        const formData = new FormData()

        // General information
        formData.append('title', form.value.title.trim())

        formData.append(
            'slug',
            (form.value.slug ?? '').trim()
        )

        formData.append(
            'description',
            form.value.description ?? ''
        )

        formData.append(
            'parent_id',
            form.value.parent_id ?? ''
        )

        formData.append(
            'sort_order',
            String(Number(form.value.sort_order))
        )

        // SMS settings
        formData.append(
            'sms_phone_type',
            form.value.sms_phone_type
        )

        formData.append(
            'sms_notification_phone',
            form.value.sms_phone_type === 'custom'
                ? (form.value.sms_notification_phone ?? '').trim()
                : ''
        )

        formData.append(
            'sms_notify_enabled',
            form.value.sms_notify_enabled ? '1' : '0'
        )

        // Homepage settings
        formData.append(
            'show_on_homepage',
            form.value.show_on_homepage ? '1' : '0'
        )

        formData.append(
            'homepage_display_type',
            form.value.homepage_display_type
        )

        formData.append(
            'homepage_display_size',
            form.value.homepage_display_size
        )

        formData.append(
            'homepage_sort_order',
            String(Number(form.value.homepage_sort_order))
        )

        formData.append(
            'request_type',
            form.value.request_type ?? ''
        )

        // Image
        if (form.value.image instanceof File) {
            formData.append('image', form.value.image)
        }

        if (removeImage.value) {
            formData.append('remove_image', '1')
        }

        let response

        if (isEdit.value) {
            formData.append('_method', 'PATCH')

            response = await axios.post(
                Routes.service.categories.update(currentId.value),
                formData
            )
        }
        else {
            response = await axios.post(
                Routes.service.categories.store,
                formData
            )

            // بعد از ایجاد، فرم به حالت ویرایش می‌رود تا رکورد تکراری ساخته نشود
            const newId =
                response?.data?.data?.id ??
                response?.data?.id ??
                null

            if (newId) {
                currentId.value = newId
            }
        }

        // به‌روزرسانی پیش‌نمایش تصویر از پاسخ سرور (در صورت وجود)
        const savedCategory = response?.data?.data
        if (savedCategory && savedCategory.image_url !== undefined) {
            imagePreview.value = savedCategory.image_url
        }

        // ریست وضعیت تصویر بعد از ذخیره
        removeImage.value = false
        form.value.image = null

        if (props.onSaved) {
            props.onSaved(response.data)
        }

        $toast.success('دسته‌بندی خدمات با موفقیت ذخیره شد.')

        // پنل عمداً بسته نمی‌شود
    }
    catch (err) {
        console.error(
            'خطا در ذخیره دسته‌بندی خدمات:',
            err
        )

        const errors = err?.response?.data?.errors

        if (errors) {
            const firstError = Object.values(errors).flat()[0]
            error.value = firstError ?? 'اطلاعات واردشده معتبر نیست.'
        }
        else {
            error.value =
                err?.response?.data?.message ??
                'ذخیره دسته‌بندی خدمات انجام نشد.'
        }
    }
    finally {
        saving.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Image Events
|--------------------------------------------------------------------------
*/

function handleRemoveImage() {
    imagePreview.value = null
    removeImage.value = true
}

function handleImageChange() {
    removeImage.value = false
}

/*
|--------------------------------------------------------------------------
| Close
|--------------------------------------------------------------------------
*/

function closePanel() {
    window[props.jsPanelVariableName]?.close()
}

/*
|--------------------------------------------------------------------------
| Mount
|--------------------------------------------------------------------------
*/

onMounted(() => {
    getData()
})
</script>

<template>
    <div
        class="min-h-full bg-slate-50 p-5"
        dir="rtl"
    >
        <div class="mx-auto max-w-3xl">

            <!-- Loading -->

            <div
                v-if="loading"
                class="flex min-h-[300px] items-center justify-center"
            >
                <i class="fa-solid fa-spinner fa-spin ml-2 text-xl text-teal-600"></i>

                <span class="text-sm text-slate-500">
                    در حال بارگذاری...
                </span>
            </div>

            <div
                v-else
                class="space-y-5"
            >

                <!-- Header -->

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-xl font-bold text-slate-800">
                        {{
                            readOnly
                                ? 'مشاهده دسته‌بندی خدمات'
                                : isEdit
                                    ? 'ویرایش دسته‌بندی خدمات'
                                    : 'دسته‌بندی خدمات جدید'
                        }}
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        مدیریت اطلاعات و نحوه نمایش دسته‌بندی در سایت
                    </p>
                </div>

                <!-- Error -->

                <div
                    v-if="error"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
                >
                    {{ error }}
                </div>

                <!-- Tabs -->

                <div class="flex gap-2 rounded-xl border border-slate-200 bg-white p-2 shadow-sm">

                    <button
                        type="button"
                        @click="activeTab = 'general'"
                        :class="activeTab === 'general'
                            ? 'bg-teal-600 text-white shadow-sm'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="flex-1 rounded-lg px-3 py-3 text-sm font-semibold transition"
                    >
                        <i class="fa-solid fa-list ml-2"></i>
                        اطلاعات دسته‌بندی
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'sms'"
                        :class="activeTab === 'sms'
                            ? 'bg-teal-600 text-white shadow-sm'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="flex-1 rounded-lg px-3 py-3 text-sm font-semibold transition"
                    >
                        <i class="fa-solid fa-message ml-2"></i>
                        اطلاع‌رسانی پیامکی
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'homepage'"
                        :class="activeTab === 'homepage'
                            ? 'bg-teal-600 text-white shadow-sm'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="flex-1 rounded-lg px-3 py-3 text-sm font-semibold transition"
                    >
                        <i class="fa-solid fa-house ml-2"></i>
                        تنظیمات صفحه اصلی
                    </button>

                </div>

                <!-- General Tab -->

                <div
                    v-if="activeTab === 'general'"
                    class="space-y-5"
                >

                    <!-- Basic Info -->

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                        <h3 class="mb-5 font-bold text-slate-800">
                            اطلاعات پایه
                        </h3>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    نام دسته‌بندی خدمات
                                </label>

                                <input
                                    v-model="form.title"
                                    type="text"
                                    placeholder="نام دسته‌بندی خدمات را وارد کنید"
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
                                    placeholder="خالی بگذارید تا خودکار ساخته شود"
                                    :disabled="readOnly"
                                    :class="inputClass"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    دسته والد
                                </label>

                                <select
                                    v-model="form.parent_id"
                                    :disabled="readOnly"
                                    :class="inputClass"
                                >
                                    <option value="">
                                        دسته اصلی (بدون والد)
                                    </option>

                                    <option
                                        v-for="parent in availableParents"
                                        :key="parent.id"
                                        :value="parent.id"
                                    >
                                        {{ parent.title }}
                                    </option>
                                </select>

                                <p class="mt-2 text-xs text-slate-400">
                                    فقط دسته‌های اصلی قابل انتخاب هستند.
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    ترتیب دسته‌بندی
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

                        </div>
                    </div>

                    <!-- Details -->

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                        <h3 class="mb-5 font-bold text-slate-800">
                            تصویر و توضیحات
                        </h3>

                        <div class="space-y-4">

                            <div>
                                <template v-if="!readOnly">
                                    <AppUploadFile
                                        v-model="form.image"
                                        :initial-preview="imagePreview"
                                        label="تصویر دسته‌بندی خدمات"
                                        accept="image/jpeg,image/png,image/webp"
                                        :max-size="2 * 1024 * 1024"
                                        @remove-initial-preview="handleRemoveImage"
                                        @update:model-value="handleImageChange"
                                    />
                                </template>

                                <div
                                    v-else-if="imagePreview"
                                    class="mt-2"
                                >
                                    <img
                                        :src="imagePreview"
                                        alt="تصویر دسته‌بندی خدمات"
                                        class="h-40 w-40 rounded-xl border border-slate-200 object-cover"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    توضیحات
                                </label>

                                <textarea
                                    v-model="form.description"
                                    rows="5"
                                    placeholder="توضیحات درباره دسته‌بندی خدمات..."
                                    :disabled="readOnly"
                                    :class="inputClass"
                                ></textarea>
                            </div>

                        </div>
                    </div>

                </div>

                <!-- SMS Tab -->

                <div
                    v-else-if="activeTab === 'sms'"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >

                    <div class="mb-5">
                        <h3 class="font-bold text-slate-800">
                            اطلاع‌رسانی پیامکی
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            ارسال پیامک هنگام ثبت درخواست جدید در این دسته‌بندی
                        </p>
                    </div>

                    <div class="space-y-5">

                        <label
                            class="flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50/50 px-4 py-3 text-sm text-slate-700"
                            :class="readOnly ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'"
                        >
                            <span>
                                <strong class="block font-bold text-slate-800">
                                    اطلاع‌رسانی درخواست از طریق پیامک
                                </strong>

                                <span class="text-xs text-slate-500">
                                    با فعال بودن این گزینه، با هر درخواست جدید در این دسته‌بندی، پیامک به شماره تماس ارسال می‌شود.
                                </span>
                            </span>

                            <input
                                v-model="form.sms_notify_enabled"
                                type="checkbox"
                                :disabled="readOnly"
                                class="h-5 w-5 accent-sky-600"
                            />
                        </label>

                        <div v-if="form.sms_notify_enabled" class="space-y-4 rounded-xl border border-slate-200 p-4">
                            <div>
                                <h4 class="text-sm font-semibold text-slate-800">
                                    شماره دریافت‌کننده پیامک
                                </h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    مشخص کنید پیامک درخواست‌های جدید به کدام شماره ارسال شود.
                                </p>
                            </div>

                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3"
                                :class="form.sms_phone_type === 'support' ? 'border-sky-300 bg-sky-50' : 'bg-white'"
                            >
                                <input
                                    v-model="form.sms_phone_type"
                                    type="radio"
                                    value="support"
                                    :disabled="readOnly"
                                    class="mt-1 h-4 w-4 accent-sky-600"
                                />
                                <span class="min-w-0 flex-1">
                                    <strong class="block text-sm text-slate-800">
                                        استفاده از شماره تماس پشتیبانی
                                    </strong>
                                    <span class="mt-1 block text-xs text-slate-500">
                                        شماره از تنظیمات مرکزی پشتیبانی دریافت می‌شود.
                                    </span>
                                    <span class="mt-2 block text-sm font-semibold text-slate-700" dir="ltr">
                                        {{ supportPhone || 'شماره پشتیبانی در تنظیمات تعریف نشده است.' }}
                                    </span>
                                </span>
                            </label>

                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3"
                                :class="form.sms_phone_type === 'custom' ? 'border-sky-300 bg-sky-50' : 'bg-white'"
                            >
                                <input
                                    v-model="form.sms_phone_type"
                                    type="radio"
                                    value="custom"
                                    :disabled="readOnly"
                                    class="mt-1 h-4 w-4 accent-sky-600"
                                />
                                <span class="text-sm font-semibold text-slate-800">
                                    وارد کردن شماره دیگر
                                </span>
                            </label>

                            <div v-if="form.sms_phone_type === 'custom'">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    شماره دریافت‌کننده
                                </label>
                                <input
                                    v-model="form.sms_notification_phone"
                                    type="tel"
                                    inputmode="tel"
                                    dir="ltr"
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
                                {{ smsTemplate || 'قالبی تعریف نشده است.' }}
                            </div>

                            <p class="mt-2 text-[11px] text-slate-400">
                                این قالب فقط نمایش داده می‌شود و از پنل سرویس پیامکی قابل ویرایش است.
                            </p>
                        </div>

                    </div>
                </div>

                <!-- Homepage Tab -->

                <div
                    v-else
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >

                    <div class="mb-5">
                        <h3 class="font-bold text-slate-800">
                            تنظیمات نمایش در صفحه اصلی
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            نحوه نمایش این دسته‌بندی را در صفحه اصلی تعیین کنید.
                        </p>
                    </div>

                    <div class="space-y-5">

                        <!-- Show on Homepage -->

                        <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-4">
                            <div>
                                <span class="block text-sm font-semibold text-slate-700">
                                    نمایش در صفحه اصلی
                                </span>

                                <span class="mt-1 block text-xs text-slate-400">
                                    این دسته‌بندی در صفحه اصلی سایت نمایش داده شود.
                                </span>
                            </div>

                            <input
                                v-model="form.show_on_homepage"
                                type="checkbox"
                                :disabled="readOnly"
                                class="h-5 w-5 accent-teal-600"
                            />
                        </label>

                        <!-- Display Type -->

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                نوع نمایش
                            </label>

                            <select
                                v-model="form.homepage_display_type"
                                :disabled="readOnly"
                                :class="inputClass"
                            >
                                <option value="card">
                                    کارت
                                </option>

                                <option value="banner">
                                    بنر
                                </option>

                                <option value="featured">
                                    بخش ویژه
                                </option>

                                <option value="service_form">
                                    فرم ثبت درخواست
                                </option>
                            </select>
                        </div>

                        <!-- Display Size -->

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                اندازه نمایش
                            </label>

                            <select
                                v-model="form.homepage_display_size"
                                :disabled="readOnly"
                                :class="inputClass"
                            >
                                <option value="small">
                                    کوچک
                                </option>

                                <option value="medium">
                                    متوسط
                                </option>

                                <option value="large">
                                    بزرگ
                                </option>
                            </select>
                        </div>

                        <!-- Homepage Sort -->

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                ترتیب نمایش در صفحه اصلی
                            </label>

                            <input
                                v-model.number="form.homepage_sort_order"
                                type="number"
                                min="0"
                                dir="ltr"
                                :disabled="readOnly"
                                :class="inputClass"
                            />

                            <p class="mt-2 text-xs text-slate-400">
                                عدد کوچک‌تر، اولویت نمایش بالاتری دارد.
                            </p>
                        </div>

                        <!-- Request Type -->

                        <div
                            v-if="form.homepage_display_type === 'service_form'"
                            class="rounded-xl border border-teal-100 bg-teal-50 p-4"
                        >
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                نوع درخواست
                            </label>

                            <input
                                v-model="form.request_type"
                                type="text"
                                dir="ltr"
                                placeholder="مثلاً leakage_detection"
                                :disabled="readOnly"
                                :class="inputClass"
                            />

                            <p class="mt-2 text-xs text-slate-500">
                                این مقدار برای تشخیص نوع درخواست ارسالی به API استفاده می‌شود.
                            </p>
                        </div>

                    </div>
                </div>

                <!-- Footer -->

                <div class="sticky bottom-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">

                    <div class="flex gap-3">

                        <template v-if="readOnly">

                            <button
                                type="button"
                                @click="closePanel"
                                class="w-full rounded-xl bg-slate-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800"
                            >
                                بستن
                            </button>

                        </template>

                        <template v-else>

                            <button
                                type="button"
                                @click="closePanel"
                                :disabled="saving"
                                class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
                            >
                                بستن
                            </button>

                            <button
                                type="button"
                                @click="saveCategory"
                                :disabled="!canSave"
                                class="flex-1 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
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
                                            : 'ثبت دسته‌بندی خدمات'
                                }}
                            </button>

                        </template>

                    </div>
                </div>

            </div>
        </div>
    </div>
</template>