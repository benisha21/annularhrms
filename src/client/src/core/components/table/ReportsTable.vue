<!--
/**
 * OrangeHRM is a comprehensive Human Resource Management (HRM) System that captures
 * all the essential functionalities required for any enterprise.
 * Copyright (C) 2006 OrangeHRM Inc., http://www.orangehrm.com
 *
 * OrangeHRM is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either
 * version 3 of the License, or (at your option) any later version.
 *
 * OrangeHRM is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with OrangeHRM.
 * If not, see <https://www.gnu.org/licenses/>.
 */
 -->

<template>
  <div class="orangehrm-background-container">
    <slot :generate-report="generateReport"></slot>
    <div
      v-if="hasGenerated || headers.length !== 0"
      class="orangehrm-paper-container"
    >
      <oxd-report-table
        ref="reportTableRef"
        :items="items"
        :headers="headers"
        :loading="isLoading || isLoadingHeaders"
        :column-count="colCount"
        :can-focus="canFocus"
        :range="range"
      >
        <template #pagination>
          <oxd-text class="oxd-text--count" tag="span">
            {{ $t('general.n_records_found', {count: total}) }}
          </oxd-text>
          <oxd-pagination
            v-if="showPaginator"
            v-model:current="currentPage"
            :length="pages"
          />
        </template>
        <template #footer>
          <oxd-text class="oxd-text--footer" tag="span">
            <slot name="footer" :data="response"></slot>
          </oxd-text>
        </template>
      </oxd-report-table>
    </div>
  </div>
</template>

<script>
import {computed, nextTick, onBeforeMount, ref, watch} from 'vue';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {CellAdapter, OxdMultilineCell, OxdReportTable} from '@ohrm/oxd';

export default {
  name: 'ReportsTable',

  components: {
    'oxd-report-table': OxdReportTable,
  },

  props: {
    name: {
      type: String,
      required: true,
    },
    module: {
      type: String,
      required: true,
    },
    prefetch: {
      type: Boolean,
      default: false,
    },
    filters: {
      type: Object,
      default: () => ({}),
    },
    columnCount: {
      type: Number,
      default: null,
      required: false,
    },
    canFocus: {
      type: Boolean,
      default: false,
      required: false,
    },
    range: {
      type: Boolean,
      default: false,
      required: false,
    },
  },

  setup(props) {
    const http = new APIService(
      window.appGlobal.baseUrl,
      `/api/v2/${props.module}/reports/data`,
    );

    const reportTableRef = ref(null);
    const hasGenerated = ref(props.prefetch);
    const isLoadingHeaders = ref(false);
    const headers = ref([]);
    const colCount = ref(props.columnCount ? props.columnCount : 0);
    const serializedFilters = computed(() => {
      return {...props.filters, name: props.name, _dateFormattingEnabled: true};
    });

    const {
      total,
      pages,
      response,
      isLoading,
      currentPage,
      showPaginator,
      execQuery: fetchTableData,
    } = usePaginate(http, {
      query: serializedFilters,
      prefetch: false,
    });

    const items = computed(() => {
      const _items = Array.isArray(response.value.data)
        ? response.value.data
        : [];
      return _items.map((item) => {
        let _rows = 0;
        for (const key in item) {
          const value = item[key];
          if (Array.isArray(value) && value.length > _rows)
            _rows = value.length;
        }
        return {...item, _rows};
      });
    });

    const setupTableHeaders = (header) => {
      delete header['size'];
      const {type, ...rest} = header.cellProperties ?? {};
      const cellProperties = function ({prop, model}) {
        const url = model?._url ? model?._url[prop] : undefined;
        return {
          ...rest,
          onClick: url ? () => navigate(url) : undefined,
        };
      };
      return {
        ...header,
        cellProperties,
        cellTemplate:
          type === 'list' ? CellAdapter(OxdMultilineCell) : undefined,
      };
    };

    const fetchTableHeaders = async () => {
      isLoadingHeaders.value = true;
      try {
        const res = await http.request({
          method: 'GET',
          url: `/api/v2/${props.module}/reports`,
          params: {
            name: serializedFilters.value.name,
            reportId: serializedFilters.value?.reportId,
          },
        });
        const {data, meta} = res.data;
        headers.value = data.headers.map((header) => {
          if (header?.children && Array.isArray(header.children)) {
            header.children = header.children.map((child) =>
              setupTableHeaders(child),
            );
            return header;
          } else {
            return setupTableHeaders(header);
          }
        });
        if (meta.headers?.columnCount) {
          colCount.value = meta.headers.columnCount;
        }
      } finally {
        isLoadingHeaders.value = false;
      }
    };

    const syncReportViewport = () => {
      nextTick(() => {
        setTimeout(() => {
          const tableEl = reportTableRef.value?.$el;
          if (!tableEl) return;
          const scrollEls = tableEl.querySelectorAll('revogr-viewport-scroll');
          scrollEls.forEach((scrollEl) => {
            const rect = scrollEl.getBoundingClientRect();
            const headerWrapper = scrollEl.querySelector('.header-wrapper');
            const footerWrapper = scrollEl.querySelector('.footer-wrapper');
            const headerHeight = headerWrapper?.clientHeight || 0;
            const footerHeight = footerWrapper?.clientHeight || 0;
            const rowViewportHeight = Math.max(
              0,
              rect.height - headerHeight - footerHeight,
            );
            if (scrollEl.classList.contains('rgCol') && rect.width > 0) {
              scrollEl.dispatchEvent(
                new CustomEvent('resizeViewport', {
                  bubbles: true,
                  composed: true,
                  detail: {dimension: 'rgCol', size: rect.width},
                }),
              );
              if (rowViewportHeight > 0) {
                scrollEl.dispatchEvent(
                  new CustomEvent('resizeViewport', {
                    bubbles: true,
                    composed: true,
                    detail: {dimension: 'rgRow', size: rowViewportHeight},
                  }),
                );
              }
            }
          });
          window.dispatchEvent(new Event('resize'));
        }, 80);
      });
    };

    const generateReport = async () => {
      hasGenerated.value = true;
      if (headers.value.length === 0) {
        await fetchTableHeaders();
      }
      await fetchTableData();
      syncReportViewport();
    };

    watch(
      () => props.name,
      () => {
        headers.value = [];
        hasGenerated.value = props.prefetch;
      },
    );

    watch([() => isLoading.value, () => isLoadingHeaders.value], ([d, h]) => {
      if (!d && !h && headers.value.length > 0) {
        syncReportViewport();
      }
    });

    props.prefetch && onBeforeMount(() => generateReport());

    return {
      reportTableRef,
      hasGenerated,
      total,
      pages,
      items,
      headers,
      colCount,
      response,
      isLoading,
      isLoadingHeaders,
      currentPage,
      showPaginator,
      generateReport,
    };
  },
};
</script>

<style src="./reports-table.scss" lang="scss" scoped></style>
