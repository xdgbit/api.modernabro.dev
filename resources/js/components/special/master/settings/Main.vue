
<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'

import {
    Settings,
    Phone,
    Mail,
    MapPin,
    Globe,
    Save,
    Plus,
    Trash2,
    Clock,
    FileText,
    Instagram,
    Loader2,
} from 'lucide-vue-next'

const loading = ref(false)
const saving = ref(false)

const successMessage = ref(null)
const error = ref(null)


const form = ref({
    brand_name: '',
    brand_subtitle: '',
    logo_url: '',

    footer_description: '',
    trust_text: '',
    copyright_text: '',
    about_text: '',
    working_hours: '',

    contact_phone: '',
    contact_email: '',
    contact_address: '',
    contact_map_url: '',

    socials: [],
})

/*
|--------------------------------------------------------------------------
| Get Settings
|--------------------------------------------------------------------------
*/

async function getSettings() {
    loading.value = true
    error.value = null

    try {
        const response = await axios.get(
            Routes.settings.get_data
        )

        const data = response.data.data ?? {}

        form.value = {
            brand_name: data.brand_name ?? '',
            brand_subtitle: data.brand_subtitle ?? '',

            footer_description: data.footer_description ?? '',
            trust_text: data.trust_text ?? '',
            copyright_text: data.copyright_text ?? '',
            about_text: data.about_text ?? '',
            working_hours: data.working_hours ?? '',

            contact_phone: data.contact?.phone ?? '',
            contact_email: data.contact?.email ?? '',
            contact_address: data.contact?.address ?? '',
            contact_map_url: data.contact?.map_url ?? '',

            socials: Array.isArray(data.socials)
                ? data.socials.map(item => ({
                    title: item.title ?? '',
                    url: item.url ?? '',
                }))
                : [],
        }

    } catch (err) {
        console.error('خطا در دریافت تنظیمات:', err)

        error.value =
            err?.response?.data?.message ??
            'خطا در دریافت تنظیمات.'
    } finally {
        loading.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Logo Upload
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Socials
|--------------------------------------------------------------------------
*/

function addSocial() {
    form.value.socials.push({
        title: '',
        url: '',
    })
}

function removeSocial(index) {
    form.value.socials.splice(index, 1)
}

/*
|--------------------------------------------------------------------------
| Save Settings
|--------------------------------------------------------------------------
*/

async function saveSettings() {
    saving.value = true
    error.value = null
    successMessage.value = null

    try {
        const formData = new FormData()

        // Brand
        formData.append('brand_name', form.value.brand_name)
        formData.append('brand_subtitle', form.value.brand_subtitle ?? '')

        // Public texts
        formData.append('footer_description', form.value.footer_description ?? '')
        formData.append('trust_text', form.value.trust_text ?? '')
        formData.append('copyright_text', form.value.copyright_text ?? '')
        formData.append('about_text', form.value.about_text ?? '')
        formData.append('working_hours', form.value.working_hours ?? '')

        // Contact
        formData.append('contact_phone', form.value.contact_phone ?? '')
        formData.append('contact_email', form.value.contact_email ?? '')
        formData.append('contact_address', form.value.contact_address ?? '')
        formData.append('contact_map_url', form.value.contact_map_url ?? '')

        // Socials
        form.value.socials.forEach((item, index) => {
            formData.append(
                `socials[${index}][title]`,
                item.title ?? ''
            )

            formData.append(
                `socials[${index}][url]`,
                item.url ?? ''
            )
        })


        // Laravel Method Spoofing
        formData.append('_method', 'PUT')

        const response = await axios.post(
            Routes.settings.update,
            formData
        )

        successMessage.value =
            response.data.message ?? 'تنظیمات با موفقیت ذخیره شد.'

        // دریافت اطلاعات به‌روز شده
        await getSettings()

    } catch (err) {
        console.error('خطا در ذخیره تنظیمات:', err)

        const validationErrors = err?.response?.data?.errors

        if (validationErrors) {
            error.value = Object.values(validationErrors)
                                .flat()
                                .join(' | ')
        } else {
            error.value =
                err?.response?.data?.message ??
                'خطا در ذخیره تنظیمات.'
        }
    } finally {
        saving.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/

onMounted(() => {
    getSettings()
})
</script>

<template>
    <div class="space-y-6">

        <!-- Header -->

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                تنظیمات سایت
            </h1>

            <p class="mt-1 text-sm text-slate-400">
                مدیریت هویت برند، اطلاعات تماس و محتوای عمومی سایت
            </p>
        </div>

        <!-- Error -->

        <div
            v-if="error"
            class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
        >
            {{ error }}
        </div>

        <!-- Success -->

        <div
            v-if="successMessage"
            class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
        >
            {{ successMessage }}
        </div>

        <!-- Loading -->

        <div
            v-if="loading"
            class="flex items-center justify-center rounded-2xl border border-slate-200 bg-white py-16"
        >
            <Loader2 class="animate-spin text-teal-600" :size="30" />
        </div>

        <template v-else>

            <!-- Brand Information -->

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                            <Globe :size="21" />
                        </div>

                        <div>
                            <h2 class="font-bold text-slate-800">
                                هویت برند
                            </h2>

                            <p class="mt-1 text-xs text-slate-400">
                                نام، عنوان و لوگوی سایت
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 p-5 md:grid-cols-2">

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            نام برند
                        </label>

                        <input
                            v-model="form.brand_name"
                            type="text"
                            class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="نام سایت"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            زیرعنوان برند
                        </label>

                        <input
                            v-model="form.brand_subtitle"
                            type="text"
                            class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="توضیح کوتاه برند"
                        />
                    </div>


                </div>
            </div>

            <!-- Contact Information -->

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <Phone :size="21" />
                        </div>

                        <div>
                            <h2 class="font-bold text-slate-800">
                                اطلاعات تماس
                            </h2>

                            <p class="mt-1 text-xs text-slate-400">
                                اطلاعات ارتباطی مجموعه
                            </p>
                        </div>

                    </div>
                </div>

                <div class="grid gap-5 p-5 md:grid-cols-2">

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            شماره تماس
                        </label>

                        <input
                            v-model="form.contact_phone"
                            type="text"
                            dir="ltr"
                            class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="02112345678"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            ایمیل
                        </label>

                        <input
                            v-model="form.contact_email"
                            type="email"
                            dir="ltr"
                            class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="info@example.com"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            لینک نقشه
                        </label>

                        <input
                            v-model="form.contact_map_url"
                            type="url"
                            dir="ltr"
                            class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="https://maps.google.com/..."
                        />
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            آدرس
                        </label>

                        <textarea
                            v-model="form.contact_address"
                            rows="3"
                            class="w-full resize-none rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="آدرس کامل مجموعه"
                        />
                    </div>

                </div>
            </div>

            <!-- Public Content -->

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                            <FileText :size="21" />
                        </div>

                        <div>
                            <h2 class="font-bold text-slate-800">
                                محتوای عمومی سایت
                            </h2>

                            <p class="mt-1 text-xs text-slate-400">
                                متن‌های درباره ما، فوتر و ساعات کاری
                            </p>
                        </div>

                    </div>
                </div>

                <div class="grid gap-5 p-5">

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            درباره ما
                        </label>

                        <textarea
                            v-model="form.about_text"
                            rows="4"
                            class="w-full resize-none rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="متن درباره مجموعه"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            توضیحات فوتر
                        </label>

                        <textarea
                            v-model="form.footer_description"
                            rows="3"
                            class="w-full resize-none rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                            placeholder="توضیحات کوتاه درباره سایت"
                        />
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                متن اعتمادسازی
                            </label>

                            <input
                                v-model="form.trust_text"
                                type="text"
                                class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                                placeholder="مثلاً اعتماد شما سرمایه ماست"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                متن کپی‌رایت
                            </label>

                            <input
                                v-model="form.copyright_text"
                                type="text"
                                class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                                placeholder="تمامی حقوق محفوظ است"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 flex items-center gap-2 text-sm font-medium text-slate-700">
                                <Clock :size="16" />
                                ساعات کاری
                            </label>

                            <input
                                v-model="form.working_hours"
                                type="text"
                                class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-teal-400 focus:ring-2 focus:ring-teal-100"
                                placeholder="شنبه تا پنجشنبه: ۹ الی ۱۸"
                            />
                        </div>

                    </div>

                </div>
            </div>

            <!-- Social Networks -->

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">

                    <div class="flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-pink-50 text-pink-600">
                            <Instagram :size="21" />
                        </div>

                        <div>
                            <h2 class="font-bold text-slate-800">
                                شبکه‌های اجتماعی
                            </h2>

                            <p class="mt-1 text-xs text-slate-400">
                                لینک شبکه‌های اجتماعی مجموعه
                            </p>
                        </div>

                    </div>

                    <button
                        type="button"
                        @click="addSocial"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-50 px-3 py-2 text-sm font-medium text-teal-700 transition hover:bg-teal-100"
                    >
                        <Plus :size="17" />
                        افزودن
                    </button>

                </div>

                <div class="space-y-4 p-5">

                    <div
                        v-for="(social, index) in form.socials"
                        :key="index"
                        class="grid gap-3 rounded-xl border border-slate-100 bg-slate-50 p-4 md:grid-cols-[1fr_2fr_auto]"
                    >

                        <div>
                            <label class="mb-2 block text-xs font-medium text-slate-600">
                                عنوان شبکه
                            </label>

                            <input
                                v-model="social.title"
                                type="text"
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-400"
                                placeholder="Instagram"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-medium text-slate-600">
                                آدرس لینک
                            </label>

                            <input
                                v-model="social.url"
                                type="url"
                                dir="ltr"
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-teal-400"
                                placeholder="https://instagram.com/..."
                            />
                        </div>

                        <div class="flex items-end">
                            <button
                                type="button"
                                @click="removeSocial(index)"
                                class="flex h-10 w-10 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50"
                                title="حذف"
                            >
                                <Trash2 :size="18" />
                            </button>
                        </div>

                    </div>

                    <div
                        v-if="form.socials.length === 0"
                        class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-sm text-slate-400"
                    >
                        هنوز شبکه اجتماعی اضافه نشده است.
                    </div>

                </div>
            </div>

            <!-- Save Button -->

            <div class="flex justify-end">

                <button
                    type="button"
                    :disabled="saving || loading"
                    @click="saveSettings"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                >

                    <Loader2
                        v-if="saving"
                        :size="18"
                        class="animate-spin"
                    />

                    <Save
                        v-else
                        :size="18"
                    />

                    {{ saving ? 'در حال ذخیره...' : 'ذخیره تنظیمات' }}

                </button>

            </div>

        </template>

    </div>
</template>
