<script setup>
import { ref, computed, onMounted } from 'vue'

/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/

const props = defineProps({
    requestId: {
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
| Constants
|--------------------------------------------------------------------------
*/

const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100 disabled:cursor-not-allowed disabled:bg-slate-100'

const STATUS_OPTIONS = [
    { value: 'new', label: 'جدید', class: 'bg-rose-100 text-rose-700' },
    { value: 'contacted', label: 'در حال پیگیری', class: 'bg-amber-100 text-amber-700' },
    { value: 'done', label: 'انجام شد', class: 'bg-emerald-100 text-emerald-700' },
    { value: 'cancelled', label: 'لغو شد', class: 'bg-slate-200 text-slate-600' },
]


/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const loading = ref(false)
const saving = ref(false)
const error = ref(null)

const request = ref(null)

const form = ref({
    status: 'new',
    admin_note: '',
})


/*
|--------------------------------------------------------------------------
| Computed
|--------------------------------------------------------------------------
*/

const statusMeta = computed(() =>
    STATUS_OPTIONS.find((s) => s.value === form.value.status) ?? STATUS_OPTIONS[0]
)

const hasChanges = computed(() =>
    !!request.value &&
    (form.value.status !== request.value.status ||
        form.value.admin_note !== (request.value.admin_note ?? ''))
)

const canSave = computed(() => hasChanges.value && !saving.value && !loading.value)


/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function formatDate(value)
{
    if (!value) return '—'

    const date = new Date(value)
    if (isNaN(date.getTime())) return value

    return date.toLocaleString('fa-IR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    })
}


/*
|--------------------------------------------------------------------------
| Load Data
|--------------------------------------------------------------------------
*/

async function getData()
{
    loading.value = true
    error.value = null

    try
    {
        const response = await axios.get(
            Routes.service.requests.show(props.requestId)
        )

        const data = response.data.data

        request.value = data

        form.value = {
            status: data.status ?? 'new',
            admin_note: data.admin_note ?? '',
        }
    }
    catch (err)
    {
        console.error('خطا در دریافت درخواست خدمت:', err)

        error.value =
            err?.response?.data?.message ??
            'خطا در دریافت اطلاعات درخواست.'
    }
    finally
    {
        loading.value = false
    }
}


/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/

async function saveRequest()
{
    if (!canSave.value) return

    saving.value = true
    error.value = null

    try
    {
        const response = await axios.patch(
            Routes.service.requests.update(props.requestId),
            {
                status: form.value.status,
                admin_note: form.value.admin_note.trim() || null,
            }
        )

        props.onSaved?.(response.data)

        window[props.jsPanelVariableName]?.close()
    }
    catch (err)
    {
        console.error('خطا در ذخیره درخواست خدمت:', err)

        error.value =
            err?.response?.data?.message ??
            'ذخیره تغییرات انجام نشد.'
    }
    finally
    {
        saving.value = false
    }
}


/*
|--------------------------------------------------------------------------
| Close
|--------------------------------------------------------------------------
*/

function closePanel()
{
    window[props.jsPanelVariableName]?.close()
}


/*
|--------------------------------------------------------------------------
| Mount
|--------------------------------------------------------------------------
*/

onMounted(() =>
{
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
                v-else-if="request"
                class="space-y-5"
            >

                <!-- Header -->

                <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div>
                        <h2 class="text-xl font-bold text-slate-800">
                            درخواست خدمت
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            ثبت‌شده در {{ formatDate(request.created_at) }}
                        </p>
                    </div>

                    <span
                        class="inline-flex shrink-0 items-center rounded-md px-2.5 py-1 text-xs font-bold"
                        :class="statusMeta.class"
                    >
                        {{ statusMeta.label }}
                    </span>

                </div>


                <!-- Error -->

                <div
                    v-if="error"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
                >
                    {{ error }}
                </div>


                <!-- Customer Info -->

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <h3 class="mb-5 font-bold text-slate-800">
                        اطلاعات درخواست‌دهنده
                    </h3>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                نام و نام خانوادگی
                            </label>
                            <input
                                :value="request.name"
                                type="text"
                                disabled
                                :class="inputClass"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                شماره موبایل
                            </label>
                            <input
                                :value="request.phone"
                                type="text"
                                dir="ltr"
                                disabled
                                :class="inputClass"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                خدمت درخواستی
                            </label>
                            <input
                                :value="request.service?.title ?? request.service_slug"
                                type="text"
                                disabled
                                :class="inputClass"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                آدرس IP
                            </label>
                            <input
                                :value="request.ip_address ?? '—'"
                                type="text"
                                dir="ltr"
                                disabled
                                :class="inputClass"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                مرورگر / دستگاه
                            </label>
                            <div
                                dir="ltr"
                                class="break-all rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600"
                            >
                                {{ request.user_agent ?? '—' }}
                            </div>
                        </div>

                    </div>

                </div>


                <!-- Message -->

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <h3 class="mb-5 font-bold text-slate-800">
                        پیام کاربر
                    </h3>

                    <div class="min-h-[80px] whitespace-pre-line rounded-xl bg-slate-50 px-4 py-3 text-sm leading-7 text-slate-700">
                        {{ request.message || 'پیامی ثبت نشده است.' }}
                    </div>

                </div>


                <!-- Management -->

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <h3 class="mb-5 font-bold text-slate-800">
                        پیگیری
                    </h3>

                    <div class="space-y-4">

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                وضعیت
                            </label>
                            <select
                                v-model="form.status"
                                :class="inputClass"
                            >
                                <option
                                    v-for="opt in STATUS_OPTIONS"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                یادداشت داخلی
                            </label>
                            <textarea
                                v-model="form.admin_note"
                                rows="3"
                                placeholder="مثلاً: با مشتری تماس گرفته شد و منتظر پیش‌فاکتور است..."
                                :class="inputClass"
                            ></textarea>
                        </div>

                    </div>

                </div>


                <!-- Footer -->

                <div class="sticky bottom-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">

                    <div class="flex gap-3">

                        <button
                            type="button"
                            @click="closePanel"
                            :disabled="saving"
                            class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
                        >
                            انصراف
                        </button>

                        <button
                            type="button"
                            @click="saveRequest"
                            :disabled="!canSave"
                            class="flex-1 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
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

    </div>

</template>