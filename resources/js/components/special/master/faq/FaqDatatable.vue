<script setup>
import { ref } from 'vue'
import FaqPanel from './FaqPanel.vue'
import FaqActions from './FaqActions.vue'

const dataTable_ref = ref(null)
const API_URL = Routes.faq.datatable

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function escapeHtml(value)
{
    return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')
}

function truncate(text, max = 100)
{
    const str = String(text ?? '')
    return str.length > max ? str.slice(0, max) + '…' : str
}

const formatNumber = (params) =>
{
    if (params.value === null || params.value === undefined || params.value === '')
    {
        return '—'
    }

    return Number(params.value).toLocaleString('fa-IR')
}


/*
|--------------------------------------------------------------------------
| Renderers
|--------------------------------------------------------------------------
*/

const questionRenderer = (params) =>
{
    if (!params.value)
    {
        return '—'
    }

    return `
        <span class="cursor-pointer font-medium text-teal-600 transition-colors hover:text-teal-800">
            ${escapeHtml(params.value)}
        </span>
    `
}

const answerRenderer = (params) =>
{
    return `
        <span class="text-xs text-slate-500">
            ${escapeHtml(truncate(params.value))}
        </span>
    `
}

const statusRenderer = (params) =>
{
    return params.value
        ? `<span class="rounded-md bg-emerald-100 px-2 py-1 text-[11px] font-bold text-emerald-700">فعال</span>`
        : `<span class="rounded-md bg-slate-200 px-2 py-1 text-[11px] font-bold text-slate-700">غیرفعال</span>`
}


/*
|--------------------------------------------------------------------------
| Column Definitions
|--------------------------------------------------------------------------
*/

const columnDefs = ref([
    {
        field: 'question',
        headerName: 'سوال',
        minWidth: 280,
        flex: 2,
        sortable: true,
        cellClass: 'selectable-cell',
        cellRenderer: questionRenderer,
        onCellClicked: (params) => openEditPanel(params.data?.id),
    },
    {
        field: 'answer',
        headerName: 'پاسخ',
        minWidth: 300,
        flex: 2.5,
        sortable: false,
        filter: false,
        cellClass: 'selectable-cell',
        cellRenderer: answerRenderer,
        onCellClicked: (params) => openEditPanel(params.data?.id),
    },
    {
        field: 'sort_order',
        headerName: 'ترتیب نمایش',
        minWidth: 120,
        flex: 0.8,
        sortable: true,
        valueFormatter: formatNumber,
    },
    {
        field: 'is_active',
        headerName: 'وضعیت',
        minWidth: 120,
        flex: 0.8,
        sortable: true,
        cellRenderer: statusRenderer,
    },
    {
        headerName: 'عملیات',
        field: 'actions',
        minWidth: 110,
        width: 110,
        sortable: false,
        filter: false,
        cellRenderer: FaqActions,
        cellRendererParams: {
            refresh: () => dataTable_ref.value?.refreshGrid(),
            openEdit: (faqId) => openEditPanel(faqId),
        },
    },
])


/*
|--------------------------------------------------------------------------
| Panel
|--------------------------------------------------------------------------
*/

const openPanel = ({ faqId = null, name, title }) =>
{
    window.JsPanelV4({
        component: FaqPanel,
        modal: false,
        reload: true,
        variableName: name,
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'در حال بارگذاری ...',
        headerTitle: title,
        ajaxData: {},
        props: {
            faqId,
            jsPanelVariableName: name,
            onSaved: () =>
            {
                dataTable_ref.value?.refreshGrid()
            },
        },
        onclose_function: false,
        just_one_panel: true,
        container: 'window',
    })
}

function openNew()
{
    openPanel({
        faqId: null,
        name: 'jsPanelVariableNewFaq',
        title: 'سوال جدید',
    })
}

function openEditPanel(faqId)
{
    if (!faqId)
    {
        return
    }

    openPanel({
        faqId,
        name: `jsPanelVariableEditFaq${faqId}`,
        title: 'ویرایش سوال',
    })
}

defineExpose({
    openNew,
    refreshGrid: () => dataTable_ref.value?.refreshGrid(),
})
</script>

<template>
    <Datatable
        ref="dataTable_ref"
        :api-url="API_URL"
        :column-defs="columnDefs"
        :row-height="58"
    />
</template>

<style>
.ag-cell.selectable-cell {
    user-select: text;
    -webkit-user-select: text;
    cursor: text;
}
</style>