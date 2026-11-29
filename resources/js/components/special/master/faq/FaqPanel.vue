<template>
    <div dir="rtl" class="w-full p-4">

        <!-- Loading -->
        <div
            v-if="loading"
            class="flex min-h-[250px] items-center justify-center"
        >
            <i class="fa-solid fa-spinner fa-spin text-2xl text-[#e94b5f]"></i>
        </div>

        <!-- Form -->
        <form
            v-else
            @submit.prevent="save"
            class="space-y-5"
        >

            <!-- Question -->
            <AppInput
                v-model="form.question"
                label="سوال"
                placeholder="سوال متداول را وارد کنید"
                :required="true"
                :max-length="500"
                :error="getError('question')"
                :validated="validationStarted"
                @update:model-value="
                    onFieldInput('question', $event, 'متن سوال را وارد کنید.')
                "
            />

            <!-- Answer -->
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-gray-700">
                    پاسخ <span class="text-red-500">*</span>
                </label>

                <textarea
                    v-model="form.answer"
                    rows="6"
                    placeholder="پاسخ سوال را وارد کنید"
                    class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                    :class="getError('answer') ? 'border-red-400' : 'border-gray-300'"
                    @input="onFieldInput('answer', $event.target.value, 'متن پاسخ را وارد کنید.')"
                ></textarea>

                <p v-if="getError('answer')" class="text-xs text-red-500">
                    {{ getError('answer') }}
                </p>
            </div>

            <!-- Sort Order -->
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-gray-700">
                    ترتیب نمایش
                </label>

                <input
                    v-model.number="form.sort_order"
                    type="number"
                    min="0"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                />

                <p class="text-xs text-gray-500">
                    عدد کمتر، بالاتر نمایش داده می‌شود.
                </p>
            </div>

            <!-- Active -->
            <label
                class="flex cursor-pointer items-center justify-between rounded-xl border border-gray-200 bg-gray-50 p-4 transition hover:border-gray-300"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <div class="text-sm font-medium text-gray-800">سوال فعال باشد</div>
                        <div class="mt-1 text-xs text-gray-500">سوال در سایت نمایش داده شود</div>
                    </div>
                </div>

                <div class="relative">
                    <input v-model="form.is_active" type="checkbox" class="peer sr-only">
                    <div class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-[#14b8a6]"></div>
                    <div class="absolute right-1 top-1 h-4 w-4 rounded-full bg-white shadow transition peer-checked:-translate-x-5"></div>
                </div>
            </label>

            <!-- General Error -->
            <div
                v-if="error"
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"
            >
                {{ error }}
            </div>

            <!-- Submit -->
            <button
                type="submit"
                :disabled="saving"
                class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-medium text-white transition disabled:cursor-not-allowed"
                :class="saving ? 'bg-gray-400' : 'bg-[#14b8a6] hover:bg-[#0d9488]'"
            >
                <i v-if="saving" class="fa-solid fa-spinner fa-spin"></i>
                <span>
                    {{ saving ? 'در حال ذخیره...' : isEdit ? 'ویرایش سوال' : 'ثبت سوال' }}
                </span>
            </button>

        </form>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import axios from 'axios'
import { toast as $toast } from 'vue-sonner'
import { useFormValidation } from '@/composables/useFormValidation'

/*
|--------------------------------------------------------------------------
| Props
|--------------------------------------------------------------------------
*/

const props = defineProps({
    faqId: {
        type: [Number, String],
        default: null,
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
const saving = ref(false)
const error = ref(null)

const form = ref({
    question: '',
    answer: '',
    sort_order: 0,
    is_active: true,
})

const isEdit = computed(() => Boolean(props.faqId))

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

const {
    validationStarted,
    getError,
    validateRequired,
    onFieldInput,
    startValidation,
    setApiErrors,
    clearAll,
} = useFormValidation()

const scrollToTop = async () =>
{
    await nextTick()

    const panelContent = document.querySelector('.jsPanel-content')

    if (panelContent)
    {
        panelContent.scrollTo({ top: 0, behavior: 'smooth' })
        return
    }

    window.scrollTo({ top: 0, behavior: 'smooth' })
}

const validate = async () =>
{
    startValidation()
    clearAll()

    let valid = true

    if (!validateRequired('question', form.value.question, 'متن سوال را وارد کنید.'))
    {
        valid = false
    }

    if (!validateRequired('answer', form.value.answer, 'متن پاسخ را وارد کنید.'))
    {
        valid = false
    }

    if (!valid)
    {
        $toast.error('لطفاً خطاهای فرم را برطرف کنید.')
        await scrollToTop()
        return false
    }

    return true
}

/*
|--------------------------------------------------------------------------
| Load
|--------------------------------------------------------------------------
*/

const getData = async () =>
{
    if (!props.faqId)
    {
        return
    }

    loading.value = true
    error.value = null

    try
    {
        const response = await axios.post(Routes.faq.jspanel, {
            faq_id: props.faqId,
        })

        const faq = response.data?.data?.faq ?? response.data?.data

        if (faq)
        {
            form.value = {
                question: faq.question ?? '',
                answer: faq.answer ?? '',
                sort_order: faq.sort_order ?? 0,
                is_active: !!faq.is_active,
            }
        }
    } catch (err)
    {
        error.value = err.response?.data?.message ?? 'خطا در دریافت اطلاعات سوال.'
        $toast.error(error.value)
    } finally
    {
        loading.value = false
    }
}

/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/

const save = async () =>
{
    const valid = await validate()
    if (!valid)
    {
        return
    }

    saving.value = true
    error.value = null

    const payload = {
        question: form.value.question.trim(),
        answer: form.value.answer.trim(),
        sort_order: Number(form.value.sort_order) || 0,
        is_active: form.value.is_active,
    }

    try
    {
        let response

        if (props.faqId)
        {
            response = await axios.patch(Routes.faq.update(props.faqId), payload)
        }
        else
        {
            response = await axios.post(Routes.faq.store, payload)
        }

        $toast.success(response.data?.message ?? 'سوال با موفقیت ذخیره شد.')

        if (props.onSaved)
        {
            props.onSaved(response.data)
        }

        window[props.jsPanelVariableName]?.close()
    } catch (err)
    {
        if (err.response?.status === 422)
        {
            setApiErrors(err.response.data?.errors ?? {})
            startValidation()
            $toast.error(err.response.data?.message ?? 'اطلاعات وارد شده صحیح نیست.')
            await scrollToTop()
            return
        }

        error.value = err.response?.data?.message ?? 'خطا در ذخیره سوال.'
        $toast.error(error.value)
    } finally
    {
        saving.value = false
    }
}

onMounted(() =>
{
    getData()
})
</script>