<script setup>
import { computed } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import { toast as $toast } from 'vue-sonner'
import { Eye, Check, X, Trash2 } from 'lucide-vue-next'

const props = defineProps({
    params: { type: Object, required: true },
})

const feedbackId = computed(() => props.params.data?.id)
const status = computed(() => props.params.data?.status)

function refresh()
{
    props.params.refresh?.()
}

function openDetail()
{
    if (!feedbackId.value) return

    props.params.openDetail?.(feedbackId.value)
}

async function changeStatus(newStatus)
{
    if (!feedbackId.value) return

    const isApprove = newStatus === 'approved'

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

    if (!result.isConfirmed) return

    try
    {
        const response = await axios.patch(Routes.feedbacks.status(feedbackId.value), {
            status: newStatus,
        })

        $toast.success(
            response.data?.message ??
            (isApprove ? 'بازخورد تأیید شد.' : 'بازخورد رد شد.')
        )

        refresh()
    }
    catch (error)
    {
        console.error('خطا در تغییر وضعیت بازخورد:', error)

        $toast.error(
            error.response?.data?.message ??
            'تغییر وضعیت با خطا مواجه شد.'
        )
    }
}

async function remove()
{
    if (!feedbackId.value) return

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

    if (!result.isConfirmed) return

    try
    {
        await axios.delete(Routes.feedbacks.destroy(feedbackId.value))

        $toast.success('بازخورد با موفقیت حذف شد.')

        refresh()
    }
    catch (error)
    {
        console.error('خطا در حذف بازخورد:', error)

        $toast.error(
            error.response?.data?.message ??
            'حذف بازخورد با خطا مواجه شد.'
        )
    }
}
</script>

<template>
    <div class="flex items-center justify-center whitespace-nowrap mt-2">
        <button
            type="button"
            title="مشاهده"
            @click="openDetail"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-teal-600"
        >
            <Eye :size="20"/>
        </button>

        <button
            v-if="status !== 'approved'"
            type="button"
            title="تأیید"
            @click="changeStatus('approved')"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-emerald-50 hover:text-emerald-600"
        >
            <Check :size="20"/>
        </button>

        <button
            v-if="status !== 'rejected'"
            type="button"
            title="رد"
            @click="changeStatus('rejected')"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-amber-50 hover:text-amber-600"
        >
            <X :size="20"/>
        </button>

        <button
            type="button"
            title="حذف"
            @click="remove"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600"
        >
            <Trash2 :size="20"/>
        </button>
    </div>
</template>