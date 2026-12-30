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
    <oxd-table-filter filter-title="Payroll Runs">
      <oxd-form @submit-valid="filterItems">
        <oxd-form-row>
          <oxd-grid :cols="3" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field v-model="filters.title" label="Payroll Title" />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.status"
                type="select"
                label="Status"
                :options="statusOptions"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>
        <oxd-divider />
        <oxd-form-actions>
          <oxd-button
            display-type="ghost"
            label="Reset"
            @click="onClickReset"
          />
          <oxd-button
            class="orangehrm-left-space"
            display-type="secondary"
            label="Search"
            type="submit"
          />
        </oxd-form-actions>
      </oxd-form>
    </oxd-table-filter>
    <br />
    <div class="orangehrm-paper-container">
      <div class="orangehrm-header-container">
        <oxd-button
          label="Run Payroll"
          icon-name="plus"
          display-type="secondary"
          @click="openCreateModal"
        />
      </div>
      <table-header
        :total="total"
        :loading="isLoading"
        :selected="checkedItems.length"
        @delete="onClickDeleteSelected"
      />
      <div class="orangehrm-container">
        <oxd-card-table
          v-model:selected="checkedItems"
          v-model:order="sortDefinition"
          :items="items.data"
          :headers="headers"
          :selectable="true"
          :clickable="false"
          :loading="isLoading"
          row-decorator="oxd-table-decorator-card"
        />
      </div>
      <div class="orangehrm-bottom-container">
        <oxd-pagination
          v-if="showPaginator"
          v-model:current="currentPage"
          :length="pages"
        />
      </div>
    </div>

    <oxd-dialog
      v-if="showCreateModal"
      :style="{width: '90%', maxWidth: '540px'}"
      @update:show="showCreateModal = false"
    >
      <div class="orangehrm-modal-header">
        <oxd-text tag="h6" class="orangehrm-main-title">
          Create Payroll Run
        </oxd-text>
      </div>
      <oxd-divider />
      <oxd-form :loading="isSaving" @submit-valid="onCreateRun">
        <oxd-form-row>
          <oxd-input-field
            v-model="form.title"
            label="Payroll Title"
            placeholder="e.g. December 2026 Payroll"
            :rules="rules.title"
            required
          />
        </oxd-form-row>
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <date-input
                v-model="form.payPeriodStart"
                label="Period Start"
                :rules="rules.payPeriodStart"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <date-input
                v-model="form.payPeriodEnd"
                label="Period End"
                :rules="rules.payPeriodEnd"
                required
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <date-input v-model="form.payDate" label="Pay Date" />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="form.currency"
                type="select"
                label="Default Currency"
                :options="currencies"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>
        <oxd-divider />
        <oxd-form-actions>
          <required-text />
          <oxd-button
            display-type="ghost"
            label="Cancel"
            @click="showCreateModal = false"
          />
          <submit-button />
        </oxd-form-actions>
      </oxd-form>
    </oxd-dialog>

    <delete-confirmation ref="deleteDialog" />
  </div>
</template>

<script>
import {computed, ref} from 'vue';
import {OxdDialog} from '@ohrm/oxd';
import {navigate} from '@ohrm/core/util/helper/navigation';
import useSort from '@ohrm/core/util/composable/useSort';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {APIService} from '@/core/util/services/api.service';
import {
  endDateShouldBeAfterStartDate,
  required,
  shouldNotExceedCharLength,
  validDateFormat,
} from '@ohrm/core/util/validation/rules';
import DeleteConfirmationDialog from '@ohrm/components/dialogs/DeleteConfirmationDialog.vue';

const defaultFilters = {
  title: '',
  status: null,
};

const defaultSortOrder = {
  'run.id': 'DESC',
};

export default {
  name: 'PayrollRuns',
  components: {
    'oxd-dialog': OxdDialog,
    'delete-confirmation': DeleteConfirmationDialog,
  },
  props: {
    currencies: {
      type: Array,
      default: () => [],
    },
  },
  setup(props) {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/payroll/runs',
    );
    const filters = ref({...defaultFilters});
    const checkedItems = ref([]);
    const showCreateModal = ref(false);
    const isSaving = ref(false);
    const deleteDialog = ref(null);

    const statusOptions = [
      {id: 'DRAFT', label: 'Draft'},
      {id: 'FINALIZED', label: 'Finalized'},
      {id: 'PAID', label: 'Paid'},
    ];

    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const lastDay = String(
      new Date(y, now.getMonth() + 1, 0).getDate(),
    ).padStart(2, '0');
    const defaultCurrency =
      props.currencies.find((c) => c.id === 'USD') ||
      props.currencies[0] ||
      null;

    const form = ref({
      title: `${now.toLocaleString('en-US', {month: 'long'})} ${y} Payroll`,
      payPeriodStart: `${y}-${m}-01`,
      payPeriodEnd: `${y}-${m}-${lastDay}`,
      payDate: `${y}-${m}-${lastDay}`,
      currency: defaultCurrency,
    });

    const rules = {
      title: [required, shouldNotExceedCharLength(150)],
      payPeriodStart: [required, validDateFormat('yyyy-MM-dd')],
      payPeriodEnd: [
        required,
        validDateFormat('yyyy-MM-dd'),
        endDateShouldBeAfterStartDate(
          () => form.value.payPeriodStart,
          'Period End should be on or after Period Start',
          {allowSameDate: true},
        ),
      ],
    };

    const {sortDefinition, sortField, sortOrder, onSort} = useSort({
      sortDefinition: defaultSortOrder,
    });

    const serializedFilters = computed(() => ({
      title: filters.value.title || undefined,
      status: filters.value.status ? filters.value.status.id : undefined,
      sortField: sortField.value,
      sortOrder: sortOrder.value,
    }));

    const {
      showPaginator,
      currentPage,
      total,
      pages,
      pageSize,
      response,
      isLoading,
      execQuery,
    } = usePaginate(http, {
      query: serializedFilters,
      normalizer: (data) =>
        data.map((item) => ({
          ...item,
          period: `${item.payPeriodStart} to ${item.payPeriodEnd}`,
          grossFormatted: `${item.currencyId} ${Number(item.totalGross).toFixed(
            2,
          )}`,
          netFormatted: `${item.currencyId} ${Number(item.totalNet).toFixed(
            2,
          )}`,
        })),
    });

    onSort(execQuery);

    const onClickView = (item) => {
      navigate('/payroll/viewPayrollRun/id/{id}', {id: item.id});
    };

    const onClickDelete = (item) => {
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids: [item.id]})
            .then(() => {
              checkedItems.value = [];
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const onClickDeleteSelected = () => {
      const ids = checkedItems.value.map((idx) => response.value.data[idx].id);
      if (ids.length === 0) return;
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids})
            .then(() => {
              checkedItems.value = [];
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const headers = [
      {
        name: 'title',
        title: 'Payroll Title',
        sortField: 'run.title',
        style: {flex: 2},
      },
      {
        name: 'period',
        title: 'Pay Period',
        sortField: 'run.payPeriodStart',
        style: {flex: 2},
      },
      {name: 'totalEmployees', title: 'Employees', style: {flex: 1}},
      {name: 'grossFormatted', title: 'Total Gross', style: {flex: 1.2}},
      {name: 'netFormatted', title: 'Total Net', style: {flex: 1.2}},
      {
        name: 'status',
        title: 'Status',
        sortField: 'run.status',
        style: {flex: 1},
      },
      {
        name: 'actions',
        slot: 'action',
        title: 'Actions',
        style: {flex: 1},
        cellType: 'oxd-table-cell-actions',
        cellConfig: {
          view: {
            onClick: onClickView,
            props: {name: 'eye-fill'},
          },
          delete: {
            onClick: onClickDelete,
            props: {name: 'trash'},
          },
        },
      },
    ];

    const openCreateModal = () => {
      showCreateModal.value = true;
    };

    const onCreateRun = () => {
      isSaving.value = true;
      http
        .create({
          title: form.value.title,
          payPeriodStart: form.value.payPeriodStart,
          payPeriodEnd: form.value.payPeriodEnd,
          payDate: form.value.payDate || null,
          currencyId: form.value.currency ? form.value.currency.id : 'USD',
        })
        .then((res) => {
          showCreateModal.value = false;
          const created = res.data?.data;
          if (created && created.id) {
            navigate('/payroll/viewPayrollRun/id/{id}', {id: created.id});
          } else {
            execQuery();
          }
        })
        .finally(() => {
          isSaving.value = false;
        });
    };

    const filterItems = () => {
      currentPage.value = 1;
      execQuery();
    };

    const onClickReset = () => {
      filters.value = {...defaultFilters};
      filterItems();
    };

    return {
      headers,
      items: response,
      isLoading,
      total,
      pages,
      pageSize,
      currentPage,
      showPaginator,
      checkedItems,
      sortDefinition,
      filters,
      statusOptions,
      showCreateModal,
      isSaving,
      form,
      rules,
      deleteDialog,
      openCreateModal,
      onCreateRun,
      filterItems,
      onClickReset,
      onClickDeleteSelected,
    };
  },
};
</script>
