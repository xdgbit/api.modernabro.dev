<script setup>
import axios from 'axios'
import Swal from 'sweetalert2'
import { toast as $toast } from 'vue-sonner'
import { Pencil, Trash2 } from 'lucide-vue-next'

const props = defineProps({
    params: { type: Object, required: true },
})

const faqId = props.params.data?.id

function refresh()
{
    props.params.refresh?.()
}

function editFaq()
{
    if (!faqId) return

    props.params.openEdit?.(faqId)
}

async function remove()
{
    if (!faqId) return

    const result = await Swal.fire({
        title: 'حذف سوال؟',
        text: 'آیا از حذف این سوال مطمئن هستید؟',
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
        await axios.delete(Routes.faq.destroy(faqId))

        $toast.success('سوال با موفقیت حذف شد.')

        refresh()
    }
    catch (error)
    {
        console.error('خطا در حذف سوال:', error)

        $toast.error(
            error.response?.data?.message ??
            'حذف سوال با خطا مواجه شد.'
        )
    }
}
</script>

<template>
    <div class="flex items-center justify-center whitespace-nowrap mt-2">
        <button
            type="button"
            title="ویرایش"
            @click="editFaq"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-amber-50 hover:text-amber-600"
        >
            <Pencil :size="20"/>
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