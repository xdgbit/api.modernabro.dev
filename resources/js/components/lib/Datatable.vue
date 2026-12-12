<script setup>
import {ref, computed, watch, onMounted, onBeforeUnmount} from 'vue'
import {AgGridVue} from 'ag-grid-vue3'
import {themeQuartz} from 'ag-grid-community'
// اگر axios به‌صورت global (window.axios) تنظیم شده، همین‌طور بماند.
// اگر نه: import axios from 'axios'

const props = defineProps({
    apiUrl: {type: String, required: true},
    columnDefs: {type: Array, required: true},
    extraParams: {type: Object, default: () => ({})},
    height: {type: [String, Number], default: 'auto'},
    rowHeight: {type: Number, default: 44},
    pageSize: {type: Number, default: 5},
    // عرضی (px) که زیر آن نمای کارتی فعال می‌شود
    mobileBreakpoint: {type: Number, default: 640},
})

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const currentPage = ref(1)
const pageSize = ref(props.pageSize)
const totalRows = ref(0)
const search = ref('')
const loading = ref(false)
const gridApi = ref(null)

let searchTimeout = null
watch(search, () =>
{
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => doSearch(), 500)
})

/*
|--------------------------------------------------------------------------
| Mobile detection
|--------------------------------------------------------------------------
*/

const mediaQuery =
    typeof window !== 'undefined'
        ? window.matchMedia(`(max-width: ${props.mobileBreakpoint}px)`)
        : null

const isMobile = ref(mediaQuery ? mediaQuery.matches : false)

const onMediaChange = (e) =>
{
    isMobile.value = e.matches
}

onMounted(() =>
{
    mediaQuery?.addEventListener('change', onMediaChange)
    if (isMobile.value)
    {
        fetchMobile()
    }
})

onBeforeUnmount(() =>
{
    clearTimeout(searchTimeout)
    mediaQuery?.removeEventListener('change', onMediaChange)
})

watch(isMobile, (mobile) =>
{
    currentPage.value = 1
    gridApi.value = null

    if (mobile)
    {
        fetchMobile()
    }
    // در دسکتاپ، گرید خودش با grid-ready داده را می‌گیرد
})

/*
|--------------------------------------------------------------------------
| API (مشترک بین گرید و کارت‌ها)
|--------------------------------------------------------------------------
*/

const requestData = async ({page, length, colId, dir}) =>
{
    const response = await axios.get(props.apiUrl, {
        params: {
            page,
            length,
            search: search.value,
            column_name: colId ?? 'id',
            dir: dir ?? 'desc',
            ...props.extraParams,
        },
    })

    return response.data
}

/*
|--------------------------------------------------------------------------
| Mobile (card view)
|--------------------------------------------------------------------------
*/

const mobileRows = ref([])
const sortCol = ref('id')
const sortDir = ref('desc')
let mobileRequestId = 0

const fetchMobile = async () =>
{
    const requestId = ++mobileRequestId
    loading.value = true

    try
    {
        const result = await requestData({
            page: currentPage.value,
            length: pageSize.value,
            colId: sortCol.value,
            dir: sortDir.value,
        })

        // اگر درخواست جدیدتری ارسال شده، این جواب را نادیده بگیر
        if (requestId !== mobileRequestId)
        {
            return
        }

        mobileRows.value = result.data || []
        totalRows.value = Number(result.meta?.total) || 0
        currentPage.value = Number(result.meta?.current_page) || currentPage.value
    } catch (error)
    {
        if (requestId !== mobileRequestId)
        {
            return
        }
        console.error('Datatable Error:', error)
        mobileRows.value = []
        totalRows.value = 0
    } finally
    {
        if (requestId === mobileRequestId)
        {
            loading.value = false
        }
    }
}

/*
 * ستون‌های کارت:
 *  - ستون‌های دارای field → فیلدهای کارت
 *  - ستون‌های بدون field ولی با cellRenderer (مثل «عملیات») → پایین کارت
 *  - برای مخفی کردن ستونی در موبایل: mobileHidden: true
 */
const usableColumns = computed(() =>
    (props.columnDefs ?? []).filter(
        (c) => !c.hide && !c.mobileHidden && !c.children
    )
)

const isActionColumn = (c) =>
    c.cellRenderer && (!c.field || c.field === 'actions')

const cardFields = computed(() =>
    usableColumns.value.filter((c) => c.field && !isActionColumn(c))
)

const cardActions = computed(() =>
    usableColumns.value.filter(isActionColumn)
)

const sortableColumns = computed(() =>
    (props.columnDefs ?? []).filter((c) => c.field && c.sortable)
)

const getByPath = (obj, path) =>
    path.split('.').reduce((acc, key) => acc?.[key], obj)

const getValue = (col, row) =>
{
    if (typeof col.valueGetter === 'function')
    {
        return col.valueGetter({data: row, colDef: col})
    }

    return getByPath(row, col.field)
}

const rendererParams = (col, row) => ({
    ...(col.cellRendererParams || {}),
    isMobile: isMobile.value,
    value: col.field ? getValue(col, row) : undefined,
    data: row,
    colDef: col,
})

const onFieldClick = (col, row) =>
{
    col.onCellClicked?.({
        value: getValue(col, row),
        data: row,
        colDef: col,
    })
}

const isComponentRenderer = (col) =>
    col.cellRenderer && typeof col.cellRenderer === 'object'

const isFunctionRenderer = (col) =>
    typeof col.cellRenderer === 'function'

const functionRendererResult = (col, row) =>
    col.cellRenderer(rendererParams(col, row))

const displayValue = (col, row) =>
{
    const value = getValue(col, row)

    if (typeof col.valueFormatter === 'function')
    {
        return col.valueFormatter({value, data: row, colDef: col})
    }

    return value === null || value === undefined || value === ''
        ? '—'
        : value
}

const onMobileSortChange = () =>
{
    currentPage.value = 1
    fetchMobile()
}

const toggleSortDir = () =>
{
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
    onMobileSortChange()
}

/*
|--------------------------------------------------------------------------
| Container
|--------------------------------------------------------------------------
*/

const containerStyle = computed(() => ({
    height:
        props.height === 'auto'
            ? 'auto'
            : typeof props.height === 'number'
                ? `${props.height}px`
                : props.height,
}))

/*
|--------------------------------------------------------------------------
| Grid Height (فقط دسکتاپ)
|--------------------------------------------------------------------------
*/

const gridHeight = computed(() =>
{
    const headerHeight = 46
    const border = 2
    const extra = 10

    if (totalRows.value === 0)
    {
        return '100px'
    }

    const rows = Math.min(totalRows.value, pageSize.value)

    return `${headerHeight + (rows * props.rowHeight) + border + extra}px`
})

const wrapperStyle = computed(() =>
    isMobile.value ? {} : {height: gridHeight.value}
)

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

const totalPages = computed(() =>
    Math.ceil(totalRows.value / pageSize.value)
)

const paginationFrom = computed(() =>
{
    if (totalRows.value === 0)
    {
        return 0
    }

    return ((currentPage.value - 1) * pageSize.value) + 1
})

const paginationTo = computed(() =>
    Math.min(currentPage.value * pageSize.value, totalRows.value)
)

/*
 * خروجی نمونه برای 155 رکورد (16 صفحه):
 * صفحه 1  →  1 2 3 ... 16
 * صفحه 8  →  1 ... 7 8 9 ... 16
 * صفحه 16 →  1 ... 14 15 16
 */
const pages = computed(() =>
{
    const total = totalPages.value
    const current = currentPage.value

    if (total <= 5)
    {
        return Array.from({length: total}, (_, i) => i + 1)
    }

    if (current <= 2)
    {
        return [1, 2, 3, '...', total]
    }

    if (current >= total - 1)
    {
        return [1, '...', total - 2, total - 1, total]
    }

    const middle = [current - 1, current, current + 1]
    const result = [1]

    if (middle[0] > 2)
    {
        result.push('...')
    }

    middle.forEach((p) =>
    {
        if (p > 1 && p < total)
        {
            result.push(p)
        }
    })

    if (middle[2] < total - 1)
    {
        result.push('...')
    }

    result.push(total)

    return result
})

/*
|--------------------------------------------------------------------------
| Actions
|--------------------------------------------------------------------------
*/

const changePageSize = () =>
{
    currentPage.value = 1

    if (isMobile.value)
    {
        fetchMobile()
    }
    // در دسکتاپ، :key="pageSize" روی گرید باعث ساخت دوباره‌ی آن می‌شود
}

const goToPage = (page) =>
{
    if (page < 1 || page > totalPages.value)
    {
        return
    }

    currentPage.value = page

    if (isMobile.value)
    {
        fetchMobile()
        return
    }

    if (!gridApi.value)
    {
        return
    }

    gridApi.value.paginationGoToPage(page - 1)
}

const doSearch = () =>
{
    currentPage.value = 1

    if (isMobile.value)
    {
        fetchMobile()
        return
    }

    if (!gridApi.value)
    {
        return
    }

    gridApi.value.paginationGoToFirstPage()
    gridApi.value.purgeInfiniteCache()
}

const refreshGrid = () =>
{
    if (isMobile.value)
    {
        fetchMobile()
        return
    }

    if (!gridApi.value)
    {
        return
    }

    gridApi.value.purgeInfiniteCache()
}

/*
|--------------------------------------------------------------------------
| Theme
|--------------------------------------------------------------------------
*/

const theme = themeQuartz.withParams({
    fontFamily: 'IRANSans, sans-serif',
    fontSize: 13,
    backgroundColor: '#ffffff',
    foregroundColor: '#334155',
    headerBackgroundColor: '#f8fafc',
    headerTextColor: '#334155',
    headerFontWeight: 600,
    borderColor: '#e2e8f0',
    rowHoverColor: '#f8fafc',
    rowHeight: props.rowHeight,
    headerHeight: 46,
    paginationPanelHeight: 52,
})

/*
|--------------------------------------------------------------------------
| Persian
|--------------------------------------------------------------------------
*/

const localeText = {
    page: 'صفحه',
    more: 'بیشتر',
    to: 'تا',
    of: 'از',
    next: 'بعدی',
    last: 'آخرین',
    first: 'اولین',
    previous: 'قبلی',
    pageSize: 'تعداد در صفحه',
    loadingOoo: 'در حال بارگذاری...',
    noRowsToShow: 'رکوردی برای نمایش وجود ندارد',
    filterOoo: 'فیلتر...',
    equals: 'برابر است با',
    notEqual: 'برابر نیست با',
    contains: 'شامل',
    notContains: 'شامل نیست',
    startsWith: 'شروع می‌شود با',
    endsWith: 'تمام می‌شود با',
    blank: 'خالی',
    notBlank: 'خالی نیست',
    resetFilter: 'حذف فیلتر',
    clearFilter: 'پاک کردن فیلتر',
    applyFilter: 'اعمال فیلتر',
}

/*
|--------------------------------------------------------------------------
| Datasource (دسکتاپ)
|--------------------------------------------------------------------------
*/

const createDatasource = () => ({
    getRows: async (params) =>
    {
        loading.value = true

        try
        {
            const length = pageSize.value
            const page = Math.floor(params.startRow / length) + 1
            const sort = params.sortModel?.[0]

            const result = await requestData({
                page,
                length,
                colId: sort?.colId,
                dir: sort?.sort,
            })

            totalRows.value = Number(result.meta?.total) || 0
            currentPage.value = Number(result.meta?.current_page) || page

            params.successCallback(result.data || [], totalRows.value)
        } catch (error)
        {
            console.error('Datatable Error:', error)
            totalRows.value = 0
            params.failCallback()
        } finally
        {
            loading.value = false
        }
    },
})

const onGridReadyWithDatasource = (params) =>
{
    gridApi.value = params.api
    params.api.setGridOption('datasource', createDatasource())
}

defineExpose({
    refreshGrid,
})
</script>

<template>
    <div
        class="data-table"
        :style="containerStyle"
    >

        <!-- Toolbar -->

        <div class="grid-toolbar">

            <div class="page-size-area">

                <span>نمایش</span>

                <select
                    v-model.number="pageSize"
                    class="page-size-select"
                    @change="changePageSize"
                >
                    <option :value="5">5</option>
                    <option :value="10">10</option>
                    <option :value="20">20</option>
                    <option :value="50">50</option>
                    <option :value="100">100</option>
                </select>

                <span>رکورد در صفحه</span>

            </div>

            <!-- Search -->

            <div class="search-area">
                <div class="search-box">
                    <i class="fa fa-search"></i>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="جستجو..."
                    />

                    <button
                        v-if="search"
                        type="button"
                        class="clear-search"
                        @click="search = ''"
                    >
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- Sort (فقط موبایل) -->

            <div
                v-if="isMobile && sortableColumns.length"
                class="mobile-sort"
            >
                <span>مرتب‌سازی</span>

                <select
                    v-model="sortCol"
                    class="page-size-select"
                    @change="onMobileSortChange"
                >
                    <option value="id">پیش‌فرض</option>
                    <option
                        v-for="col in sortableColumns"
                        :key="col.field"
                        :value="col.colId ?? col.field"
                    >
                        {{ col.headerName ?? col.field }}
                    </option>
                </select>

                <button
                    type="button"
                    class="page-button"
                    :title="sortDir === 'asc' ? 'صعودی' : 'نزولی'"
                    @click="toggleSortDir"
                >
                    <i
                        class="fa"
                        :class="sortDir === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down'"
                    ></i>
                </button>
            </div>

        </div>

        <!-- Grid / Cards -->

        <div
            class="grid-wrapper"
            :class="{ 'is-mobile': isMobile }"
            :style="wrapperStyle"
        >

            <!-- موبایل: کارت‌ها -->
            <div
                v-if="isMobile"
                class="card-list"
            >
                <div
                    v-if="!loading && mobileRows.length === 0"
                    class="card-empty"
                >
                    رکوردی برای نمایش وجود ندارد
                </div>

                <article
                    v-for="(row, rowIndex) in mobileRows"
                    :key="row.id ?? rowIndex"
                    class="data-card"
                >
                    <div
                        v-for="col in cardFields"
                        :key="col.field"
                        class="card-field"
                        :class="{ clickable: !!col.onCellClicked }"
                        @click="onFieldClick(col, row)"
                    >
                        <span class="card-label">
                            {{ col.headerName ?? col.field }}
                        </span>

                        <div class="card-value">
                            <component
                                :is="col.cellRenderer"
                                v-if="isComponentRenderer(col)"
                                :params="rendererParams(col, row)"
                            />

                            <span
                                v-else-if="isFunctionRenderer(col)"
                                v-html="functionRendererResult(col, row)"
                            ></span>

                            <span v-else>
                                {{ displayValue(col, row) }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="cardActions.length"
                        class="card-actions"
                    >
                        <template
                            v-for="(col, actionIndex) in cardActions"
                            :key="actionIndex"
                        >
                            <component
                                :is="col.cellRenderer"
                                v-if="isComponentRenderer(col)"
                                :params="rendererParams(col, row)"
                            />

                            <span
                                v-else-if="isFunctionRenderer(col)"
                                v-html="functionRendererResult(col, row)"
                            ></span>
                        </template>
                    </div>
                </article>
            </div>

            <!-- دسکتاپ: ag-grid -->
            <AgGridVue
                v-else
                :key="pageSize"
                class="admin-grid"
                :theme="theme"
                :columnDefs="columnDefs"
                :localeText="localeText"
                :enableRtl="true"
                rowModelType="infinite"
                :cacheBlockSize="pageSize"
                :pagination="true"
                :paginationPageSize="pageSize"
                :suppressPaginationPanel="true"
                :suppressMovableColumns="true"
                :suppressCellFocus="true"
                :row-height="props.rowHeight"
                @grid-ready="onGridReadyWithDatasource"
            />

            <!-- Loading -->

            <Transition name="loading-fade">

                <div
                    v-if="loading"
                    class="grid-loading"
                >
                    <div class="loading-box">
                        <div class="spinner"></div>
                        <div class="loading-title">در حال بارگذاری</div>
                        <div class="loading-text">لطفاً منتظر بمانید...</div>
                    </div>
                </div>

            </Transition>

        </div>

        <!-- Pagination -->

        <div class="pagination-footer">

            <div class="record-info">
                نمایش
                <strong>{{ paginationFrom }}</strong>
                تا
                <strong>{{ paginationTo }}</strong>
                از
                <strong>{{ totalRows }}</strong>
                رکورد
            </div>

            <!-- موبایل: نوار پیشرفت -->
            <div
                v-if="isMobile && totalPages > 1"
                class="page-progress"
            >
                <span :style="{ width: `${(currentPage / totalPages) * 100}%` }"></span>
            </div>

            <div
                v-if="!(isMobile && totalPages <= 1)"
                class="pagination"
                :class="{ 'is-mobile': isMobile }"
            >

                <!-- قبلی -->
                <button
                    type="button"
                    class="page-button"
                    :class="{ 'page-nav': isMobile }"
                    :disabled="currentPage <= 1"
                    @click="goToPage(currentPage - 1)"
                >
                    <i class="fa fa-chevron-right"></i>
                    <span v-if="isMobile">قبلی</span>
                </button>

                <!-- موبایل: «صفحه ۳ از ۱۶» -->
                <span
                    v-if="isMobile"
                    class="page-compact"
                >
                    صفحه
                    <strong>{{ currentPage.toLocaleString('fa-IR') }}</strong>
                    از
                    {{ (totalPages || 1).toLocaleString('fa-IR') }}
                </span>

                <!-- دسکتاپ: شماره صفحه‌ها -->
                <template v-else>
                    <template
                        v-for="(page, index) in pages"
                        :key="index"
                    >
                        <span
                            v-if="page === '...'"
                            class="page-dots"
                        >
                            ...
                        </span>

                        <button
                            v-else
                            type="button"
                            class="page-button"
                            :class="{ active: page === currentPage }"
                            @click="goToPage(page)"
                        >
                            {{ page }}
                        </button>
                    </template>
                </template>

                <!-- بعدی -->
                <button
                    type="button"
                    class="page-button"
                    :class="{ 'page-nav': isMobile }"
                    :disabled="currentPage >= totalPages"
                    @click="goToPage(currentPage + 1)"
                >
                    <span v-if="isMobile">بعدی</span>
                    <i class="fa fa-chevron-left"></i>
                </button>

            </div>

        </div>

    </div>
</template>

<style scoped>
.page-dots {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    color: #94a3b8;
    user-select: none;
}

.page-compact {
    text-align: center;
    font-size: 13px;
    color: #64748b;
    white-space: nowrap;
}

.page-compact strong {
    color: #0f766e;
    font-weight: 700;
    font-size: 15px;
}

.page-progress {
    width: 100%;
    height: 4px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
}

.page-progress span {
    display: block;
    height: 100%;
    border-radius: 999px;
    background: #14b8a6;
    transition: width .25s ease;
}

/* جلوگیری از زوم خودکار iOS روی input */
.page-size-select,
.search-box input {
    font-size: 16px;
}

/* ---------- Mobile sort ---------- */

.mobile-sort {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #475569;
}

.mobile-sort .page-size-select {
    flex: 1;
    height: 40px;
}

/* ---------- Cards ---------- */

.grid-wrapper.is-mobile {
    position: relative;
    height: auto;
    min-height: 120px;
}

.card-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.data-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 4px 14px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}

.data-card {
    overflow: hidden;
}

.card-field {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 0;
}

.card-field + .card-field {
    border-top: 1px dashed #e2e8f0;
}

.card-field.clickable {
    cursor: pointer;
}

.card-field.clickable:active {
    background: #f8fafc;
}

.card-label {
    flex-shrink: 0;
    font-size: 12px;
    color: #64748b;
}

.card-value {
    min-width: 0;
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    text-align: left;
    word-break: break-word;
}

/*
 * نوار عملیات: سه ستون هم‌عرض.
 * در RTL اولین دکمه سمت راست است، پس ترتیب DOM باید این باشد:
 * ویرایش (راست) ← مشاهده (وسط) ← حذف (چپ)
 */
.card-actions {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    direction: rtl;
    /* تمام‌عرض شدن نوار پایین کارت */
    margin: 6px -14px 0;
    padding: 10px 14px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
}

/* اگر کامپوننت عملیات یک ریشه (div) دارد، خودِ آن گرید سه‌ستونه شود */
.card-actions > :deep(:only-child) {
    grid-column: 1 / -1;
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    width: 100%;
    direction: rtl;
}

.card-actions :deep(button),
.card-actions :deep(a) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    height: 44px;
    padding: 0 8px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #ffffff;
    font-family: IRANSans, sans-serif;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    white-space: nowrap;
    cursor: pointer;
    text-decoration: none;
}

.card-actions :deep(button:active),
.card-actions :deep(a:active) {
    background: #f1f5f9;
}

/*
 * رنگ دکمه‌ها
 * اولویت با کلاس (action-edit / action-view / action-delete) یا data-action است.
 * اگر کلاس نداشتند، بر اساس ترتیب: اول = ویرایش، دوم = مشاهده، سوم = حذف
 */

/* ویرایش (سبز-فیروزه‌ای هم‌رنگ قالب) */
.card-actions :deep(button:nth-of-type(1)),
.card-actions :deep(a:nth-of-type(1)) {
    color: #0f766e;
    border-color: #99f6e4;
    background: #f0fdfa;
}

/* مشاهده (آبی) */
.card-actions :deep(button:nth-of-type(2)),
.card-actions :deep(a:nth-of-type(2)) {
    color: #0369a1;
    border-color: #bae6fd;
    background: #f0f9ff;
}

/* حذف (قرمز) */
.card-actions :deep(button:nth-of-type(3)),
.card-actions :deep(a:nth-of-type(3)) {
    color: #dc2626;
    border-color: #fecaca;
    background: #fef2f2;
}

/* انتخاب صریح با کلاس یا data-action (اولویت بالاتر از ترتیب) */
.card-actions :deep(button.action-edit),
.card-actions :deep(a.action-edit),
.card-actions :deep(button[data-action="edit"]) {
    color: #0f766e;
    border-color: #99f6e4;
    background: #f0fdfa;
}

.card-actions :deep(button.action-view),
.card-actions :deep(a.action-view),
.card-actions :deep(button[data-action="view"]) {
    color: #0369a1;
    border-color: #bae6fd;
    background: #f0f9ff;
}

.card-actions :deep(button.action-delete),
.card-actions :deep(a.action-delete),
.card-actions :deep(button[data-action="delete"]) {
    color: #dc2626;
    border-color: #fecaca;
    background: #fef2f2;
}

.card-actions :deep(.action-edit:active),
.card-actions :deep([data-action="edit"]:active) {
    background: #ccfbf1;
}

.card-actions :deep(.action-view:active),
.card-actions :deep([data-action="view"]:active) {
    background: #e0f2fe;
}

.card-actions :deep(.action-delete:active),
.card-actions :deep([data-action="delete"]:active) {
    background: #fee2e2;
}

/* اگر دکمه فقط آیکون و title دارد، title به‌عنوان برچسب نمایش داده شود */
.card-actions :deep([title]:not(:has(span)))::after {
    content: attr(title);
}

.card-empty {
    padding: 32px 12px;
    text-align: center;
    font-size: 13px;
    color: #94a3b8;
}

/* ---------- Mobile layout ---------- */

@media (max-width: 640px) {

    .grid-toolbar {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }

    .search-area {
        order: -1;
        width: 100%;
    }

    .search-box {
        width: 100%;
    }

    .search-box input {
        width: 100%;
        height: 44px;
    }

    .page-size-area {
        justify-content: space-between;
        font-size: 12px;
    }

    .page-size-select {
        height: 40px;
    }

    /* فوتر: کارت جمع‌وجور با نوار پیشرفت، دکمه‌ها و توضیح رکورد */
    .pagination-footer {
        flex-direction: column;
        align-items: stretch;
        justify-content: flex-start;
        gap: 12px;
        height: auto;
        min-height: 0;
        margin-top: 12px;
        padding: 14px;
        direction: rtl;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }

    .page-progress {
        order: 0;
    }

    .pagination {
        order: 1;
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 10px;
        width: 100%;
    }

    .record-info {
        order: 2;
        font-size: 12px;
        text-align: center;
        color: #94a3b8;
    }

    .page-button {
        min-width: 44px;
        height: 44px;
    }

    .page-button.page-nav {
        width: 100%;
        gap: 8px;
        padding: 0 12px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }

    .page-button.page-nav:disabled {
        background: transparent;
    }
}
</style>