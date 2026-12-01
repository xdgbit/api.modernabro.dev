<template>
    <div dir="rtl" class="w-full p-4">

        <!-- Loading -->
        <div
            v-if="loading"
            class="flex min-h-[250px] items-center justify-center"
        >
            <i class="fa-solid fa-spinner fa-spin text-2xl text-[#e94b5f]"></i>
        </div>

        <!-- Error / Not found -->
        <div
            v-else-if="!feedback"
            class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
        >
            {{ error ?? 'اطلاعات بازخورد پیدا نشد.' }}
        </div>

        <!-- Detail -->
        <div v-else class="space-y-5">

            <!-- Badges -->
            <div class="flex flex-wrap gap-2">
                <span :class="['inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset', TYPES[feedback.type]?.cls]">
                    {{ TYPES[feedback.type]?.label ?? feedback.type }}
                </span>

                <span :class="['inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset', STATUSES[feedback.status]?.cls]">
                    {{ STATUSES[feedback.status]?.label ?? feedback.status }}
                </span>

                <span
                    v-if="feedback.anonymous"
                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500"
                >
                    <EyeOff :size="12"/>
                    نمایش عمومی به‌صورت ناشناس
                </span>
            </div>

            <!-- Info -->
            <dl class="grid grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
                <div>
                    <dt class="text-xs text-gray-500">نام</dt>
                    <dd class="mt-1 font-semibold text-gray-800">{{ feedback.name || '—' }}</dd>
                </div>

                <div>
                    <dt class="text-xs text-gray-500">موبایل</dt>
                    <dd class="mt-1 font-semibold text-gray-800" dir="ltr">
                        <span class="block text-right">{{ feedback.mobile }}</span>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-gray-500">تاریخ ثبت</dt>
                    <dd class="mt-1 text-gray-700">{{ formatDateTime(feedback.created_at) }}</dd>
                </div>

                <div>
                    <dt class="text-xs text-gray-500">تاریخ تأیید</dt>
                    <dd class="mt-1 text-gray-700">{{ formatDateTime(feedback.approved_at) }}</dd>
                </div>

                <div class="col-span-2">
                    <dt class="text-xs text-gray-500">آدرس IP</dt>
                    <dd class="mt-1 text-gray-700" dir="ltr">
                        <span class="block text-right">{{ feedback.ip_address || '—' }}</span>
                    </dd>
                </div>
            </dl>

            <!-- Message -->
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-gray-700">متن پیام</label>

                <div class="max-h-64 overflow-y-auto whitespace-pre-line rounded-lg border border-gray-200 bg-white p-4 text-sm leading-7 text-gray-700">
                    {{ feedback.message }}
                </div>
            </div>

            <!-- General Error -->
            <div
                v-if="error"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ error }}
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-between gap-2 border-t border-gray-100 pt-4">
                <button
                    type="button"
                    :disabled="busy"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2.5 text-sm text-red-600 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40"
                    @click="remove"
                >
                    <Trash2 :size="16"/>
                    حذف
                </button>

                <div class="flex gap-2">
                    <button
                        v-if="feedback.status !== 'rejected'"
                        type="button"
                        :disabled="busy"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                        @click="changeStatus('rejected')"
                    >
                        <X :size="16"/>
                        رد
                    </button>

                    <button
                        v-if="feedback.status !== 'approved'"
                        type="button"
                        :disabled="busy"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#14b8a6] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#0d9488] disabled:cursor-not-allowed disabled:bg-gray-400"
                        @click="changeStatus('approved')"
                    >
                        <i v-if="busy" class="fa-solid fa-spinner fa-spin"></i>
                        <Check v-else :size="16"/>
                        تأیید
                    </button>
                </div>
            </div>

        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import { toast as $toast } from 'vue-sonner'
import { Check, X, Trash2, EyeOff } from 'lucide-vue-next'

/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/

const props = defineProps({
    feedbackId: {
        type: [Number, String],
        required: true,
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
| State
|--------------------------------------------------------------------------
*/

const loading = ref(false)
const busy = ref(false)
const error = ref(null)
const feedback = ref(null)

const TYPES = {
    critique: { label: 'انتقاد', cls: 'bg-orange-50 text-orange-600 ring-orange-100' },
    suggestion: { label: 'پیشنهاد', cls: 'bg-sky-50 text-sky-600 ring-sky-100' },
    report: { label: 'گزارش', cls: 'bg-violet-50 text-violet-600 ring-violet-100' },
}

const STATUSES = {
    pending: { label: 'در انتظار', cls: 'bg-amber-50 text-amber-600 ring-amber-100' },
    approved: { label: 'تأیید شده', cls: 'bg-emerald-50 text-emerald-600 ring-emerald-100' },
    rejected: { label: 'رد شده', cls: 'bg-rose-50 text-rose-600 ring-rose-100' },
}

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

const formatDateTime = (value) =>
{
    if (!value)
    {
        return '—'
    }

    return new Date(value).toLocaleString('fa-IR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

const closePanel = () =>
{
    window[props.jsPanelVariableName]?.close()
}

/*
|--------------------------------------------------------------------------
| Load
|--------------------------------------------------------------------------
*/

const getData = async () =>
{
    loading.value = true
    error.value = null

    try
    {
        const response = await axios.post(Routes.feedbacks.jspanel, {
            feedback_id: props.feedbackId,
        })

        feedback.value = response.data?.data?.feedback ?? response.data?.data ?? null
    } catch (err)
    {
        error.value = err.response?.data?.message ?? 'خطا در دریافت اطلاعات بازخورد.'
        $toast.error(error.value)
    } finally
    {
        loading.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Actions
|--------------------------------------------------------------------------
*/

const changeStatus = async (status) =>
{
    const isApprove = status === 'approved'

    const result = await Swal.fire({
        title: isApprove ? 'تأیید بازخورد؟' : 'رد بازخورد؟',
        text: isApprove
            ? 'پس از تأیید، این بازخورد در سایت قابل نمایش خواهد بود.'
            : 'آیا از رد این بازخورد مطمئن هستید؟',
        icon: isApprove ? 'question' : 'warning',
        showCancelButton: true,
        confirmButtonText: isApprove ? 'بله، تأیید کن' : 'بله، رد کن',
        cancelButtonText: 'لغو',
        confirmButtonColor: isApprove ? '#14b8a6' : '#d33',
        reverseButtons: true,
    })

    if (!result.isConfirmed)
    {
        return
    }

    busy.value = true
    error.value = null

    try
    {
        const response = await axios.patch(Routes.feedbacks.status(props.feedbackId), { status })

        $toast.success(
            response.data?.message ??
            (isApprove ? 'بازخورد تأیید شد.' : 'بازخورد رد شد.')
        )

        props.onSaved?.(response.data)
        closePanel()
    } catch (err)
    {
        error.value = err.response?.data?.message ?? 'تغییر وضعیت با خطا مواجه شد.'
        $toast.error(error.value)
    } finally
    {
        busy.value = false
    }
}

const remove = async () =>
{
    const result = await Swal.fire({
        title: 'حذف بازخورد؟',
        text: 'آیا از حذف این بازخورد مطمئن هستید؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'بله، حذف کن',
        cancelButtonText: 'لغو',
        confirmButtonColor: '#d33',
        reverseButtons: true,
    })

    if (!result.isConfirmed)
    {
        return
    }

    busy.value = true
    error.value = null

    try
    {
        const response = await axios.delete(Routes.feedbacks.destroy(props.feedbackId))

        $toast.success(response.data?.message ?? 'بازخورد با موفقیت حذف شد.')

        props.onSaved?.(response.data)
        closePanel()
    } catch (err)
    {
        error.value = err.response?.data?.message ?? 'حذف بازخورد با خطا مواجه شد.'
        $toast.error(error.value)
    } finally
    {
        busy.value = false
    }
}

onMounted(() =>
{
    getData()
})
</script>