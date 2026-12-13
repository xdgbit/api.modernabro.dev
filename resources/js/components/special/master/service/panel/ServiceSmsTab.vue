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

const emit = defineEmits(['saved', 'close'])

const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100 disabled:cursor-not-allowed disabled:bg-slate-100'

const loading = ref(false)
const saving = ref(false)
const error = ref(null)

const smsTemplate = ref({preview: '', variables: []})
const supportPhone = ref('')

const form = ref({
    sms_notify_enabled: false,
    sms_phone_type: 'support',
    sms_notification_phone: '',
})

const isEdit = computed(() => !!props.serviceId)

const canSave = computed(() =>
    isEdit.value && !props.readOnly && !saving.value && !loading.value
)

async function getData()
{
    loading.value = true
    error.value = null

    try
    {
        const response = await axios.post(
            Routes.service.jspanel,
            {service_id: props.serviceId || null}
        )

        const data = response.data.data

        supportPhone.value = data.support_phone ?? ''
        smsTemplate.value = data.sms_template ?? smsTemplate.value

        if (!data.service)
        {
            return
        }

        form.value = {
            sms_notify_enabled: !!data.service.sms_notify_enabled,
            sms_phone_type: data.service.sms_phone_type ?? 'support',
            sms_notification_phone: data.service.sms_notification_phone ?? '',
        }
    } catch (err)
    {
        console.error('خطا در دریافت تنظیمات پیامک:', err)

        error.value =
            err?.response?.data?.message ??
            'خطا در دریافت تنظیمات پیامک.'
    } finally
    {
        loading.value = false
    }
}

function validate()
{
    error.value = null

    if (!form.value.sms_notify_enabled)
    {
        return true
    }

    if (form.value.sms_phone_type === 'support' && !supportPhone.value?.trim())
    {
        error.value = 'شماره پشتیبانی در تنظیمات سیستم تعریف نشده است.'
        return false
    }

    if (
        form.value.sms_phone_type === 'custom' &&
        !/^09\d{9}$/.test(form.value.sms_notification_phone.trim())
    )
    {
        error.value = 'شماره موبایل معتبر وارد کنید.'
        return false
    }

    return true
}

async function saveSms()
{
    if (!canSave.value || !validate())
    {
        return
    }

    saving.value = true
    error.value = null

    try
    {
        const payload = {
            sms_notify_enabled: !!form.value.sms_notify_enabled,
            sms_phone_type: form.value.sms_phone_type,
            sms_notification_phone: form.value.sms_phone_type === 'custom'
                ? form.value.sms_notification_phone.trim()
                : null,
        }

        await axios.patch(Routes.service.updateSms(props.serviceId), payload)
        $toast.success('تنظیمات پیامک با موفقیت ذخیره شد.')

        emit('saved', {id: props.serviceId})
    } catch (err)
    {
        console.error('خطا در ذخیره تنظیمات پیامک:', err)

        const errors = err?.response?.data?.errors
        const firstError = errors
            ? Object.values(errors)[0]?.[0]
            : null

        error.value =
            firstError ??
            err?.response?.data?.message ??
            'ذخیره تنظیمات پیامک انجام نشد.'
    } finally
    {
        saving.value = false
    }
}

onMounted(getData)
</script>

<template>
    <div>
        <div
            v-if="loading"
            class="flex min-h-[300px] items-center justify-center"
        >
            <i class="fa-solid fa-spinner fa-spin ml-2 text-xl text-teal-600"></i>
            <span class="text-sm text-slate-500">در حال بارگذاری...</span>
        </div>

        <div v-else class="mx-auto max-w-4xl space-y-5">
            <div
                v-if="error"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ error }}
            </div>

            <div
                v-if="!isEdit"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700"
            >
                ابتدا خدمت را در تب «اطلاعات خدمت» ثبت کنید، سپس تنظیمات پیامک را انجام دهید.
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5">
                    <h3 class="font-bold text-slate-800">
                        اطلاع‌رسانی پیامکی
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        ارسال پیامک هنگام ثبت درخواست جدید برای این خدمت
                    </p>
                </div>

                <div class="space-y-5">
                    <label
                        class="flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50/50 px-4 py-3 text-sm text-slate-700"
                        :class="readOnly || !isEdit ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'"
                    >
                        <span>
                            <strong class="block font-bold text-slate-800">
                                اطلاع‌رسانی درخواست از طریق پیامک
                            </strong>

                            <span class="text-xs text-slate-500">
                                با فعال بودن این گزینه، با هر درخواست جدید برای این خدمت، پیامک به شماره تماس ارسال می‌شود.
                            </span>
                        </span>

                        <input
                            v-model="form.sms_notify_enabled"
                            type="checkbox"
                            :disabled="readOnly || !isEdit"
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
                                :disabled="readOnly || !isEdit"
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
                                :disabled="readOnly || !isEdit"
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
                                inputmode="numeric"
                                dir="ltr"
                                maxlength="11"
                                placeholder="09********"
                                :disabled="readOnly || !isEdit"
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
                        @click="saveSms"
                    >
                        <i
                            v-if="saving"
                            class="fa-solid fa-spinner fa-spin ml-2"
                        ></i>

                        {{ saving ? 'در حال ذخیره...' : 'ذخیره تغییرات' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>