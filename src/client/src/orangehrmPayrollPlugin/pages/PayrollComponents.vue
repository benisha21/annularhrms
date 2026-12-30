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
    <div class="orangehrm-paper-container">
      <div class="orangehrm-header-container">
        <oxd-text tag="h6" class="orangehrm-main-title">
          Payroll Salary Components
        </oxd-text>
        <oxd-button
          label="Add"
          icon-name="plus"
          display-type="secondary"
          @click="openCreate"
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
      v-if="showModal"
      :style="{width: '90%', maxWidth: '500px'}"
      @update:show="showModal = false"
    >
      <div class="orangehrm-modal-header">
        <oxd-text tag="h6" class="orangehrm-main-title">
          {{ editingId ? 'Edit Payroll Component' : 'Add Payroll Component' }}
        </oxd-text>
      </div>
      <oxd-divider />
      <oxd-form :loading="isSaving" @submit-valid="onSave">
        <oxd-form-row>
          <oxd-input-field
            v-model="form.name"
            label="Component Name"
            :rules="rules.name"
            required
          />
        </oxd-form-row>
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="form.type"
                type="select"
                label="Type"
                :options="typeOptions"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="form.calculationType"
                type="select"
                label="Calculation"
                :options="calcOptions"
                required
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>
        <oxd-form-row>
          <oxd-input-field
            v-model="form.defaultValue"
            :label="
              form.calculationType && form.calculationType.id === 'percentage'
                ? 'Percentage (% of Basic)'
                : 'Fixed Amount'
            "
            :rules="rules.defaultValue"
            required
          />
        </oxd-form-row>
        <oxd-form-row>
          <div class="orangehrm-sm-field">
            <oxd-text tag="p" class="orangehrm-sm-field-label">
              Active
            </oxd-text>
            <oxd-switch-input v-model="form.isActive" />
          </div>
        </oxd-form-row>
        <oxd-divider />
        <oxd-form-actions>
          <required-text />
          <oxd-button
            display-type="ghost"
            label="Cancel"
            @click="showModal = false"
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
import {OxdDialog, OxdSwitchInput} from '@ohrm/oxd';
import useSort from '@ohrm/core/util/composable/useSort';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {APIService} from '@/core/util/services/api.service';
import {
  required,
  shouldNotExceedCharLength,
  digitsOnlyWithDecimalPoint,
} from '@ohrm/core/util/validation/rules';
import DeleteConfirmationDialog from '@ohrm/components/dialogs/DeleteConfirmationDialog.vue';

export default {
  name: 'PayrollComponents',
  components: {
    'oxd-dialog': OxdDialog,
    'oxd-switch-input': OxdSwitchInput,
    'delete-confirmation': DeleteConfirmationDialog,
  },
  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/payroll/components',
    );
    const checkedItems = ref([]);
    const showModal = ref(false);
    const editingId = ref(null);
    const isSaving = ref(false);
    const deleteDialog = ref(null);

    const typeOptions = [
      {id: 'earning', label: 'Earning'},
      {id: 'deduction', label: 'Deduction'},
    ];
    const calcOptions = [
      {id: 'fixed', label: 'Fixed Amount'},
      {id: 'percentage', label: 'Percentage of Basic'},
    ];

    const form = ref({
      name: '',
      type: typeOptions[0],
      calculationType: calcOptions[0],
      defaultValue: '0',
      isActive: true,
    });

    const rules = {
      name: [required, shouldNotExceedCharLength(100)],
      defaultValue: [
        required,
        digitsOnlyWithDecimalPoint,
        (v) =>
          form.value.calculationType?.id !== 'percentage' ||
          Number(v) <= 100 ||
          'Percentage should not be more than 100',
      ],
    };

    const {sortDefinition, sortField, sortOrder, onSort} = useSort({
      sortDefinition: {'component.name': 'ASC'},
    });

    const serializedQuery = computed(() => ({
      sortField: sortField.value,
      sortOrder: sortOrder.value,
    }));

    const {
      showPaginator,
      currentPage,
      total,
      pages,
      response,
      isLoading,
      execQuery,
    } = usePaginate(http, {
      query: serializedQuery,
      normalizer: (data) =>
        data.map((item) => ({
          ...item,
          typeLabel: item.type === 'deduction' ? 'Deduction' : 'Earning',
          valueLabel:
            item.calculationType === 'percentage'
              ? `${Number(item.defaultValue).toFixed(2)}%`
              : Number(item.defaultValue).toFixed(2),
          activeLabel: item.isActive ? 'Enabled' : 'Disabled',
        })),
    });

    onSort(execQuery);

    const openCreate = () => {
      editingId.value = null;
      form.value = {
        name: '',
        type: typeOptions[0],
        calculationType: calcOptions[0],
        defaultValue: '0',
        isActive: true,
      };
      showModal.value = true;
    };

    const openEdit = (item) => {
      editingId.value = item.id;
      form.value = {
        name: item.name,
        type: typeOptions.find((t) => t.id === item.type) || typeOptions[0],
        calculationType:
          calcOptions.find((c) => c.id === item.calculationType) ||
          calcOptions[0],
        defaultValue: String(item.defaultValue),
        isActive: Boolean(item.isActive),
      };
      showModal.value = true;
    };

    const onSave = () => {
      isSaving.value = true;
      const payload = {
        name: form.value.name,
        type: form.value.type.id,
        calculationType: form.value.calculationType.id,
        defaultValue: Number(form.value.defaultValue),
        isActive: Boolean(form.value.isActive),
      };
      const req = editingId.value
        ? http.update(editingId.value, payload)
        : http.create(payload);

      req
        .then(() => {
          showModal.value = false;
          execQuery();
        })
        .finally(() => {
          isSaving.value = false;
        });
    };

    const onDeleteOne = (item) => {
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
        name: 'name',
        title: 'Component Name',
        sortField: 'component.name',
        style: {flex: 2},
      },
      {
        name: 'typeLabel',
        title: 'Type',
        sortField: 'component.type',
        style: {flex: 1},
      },
      {name: 'valueLabel', title: 'Rate / Amount', style: {flex: 1}},
      {
        name: 'activeLabel',
        title: 'Status',
        sortField: 'component.isActive',
        style: {flex: 1},
      },
      {
        name: 'actions',
        slot: 'action',
        title: 'Actions',
        style: {flex: 1},
        cellType: 'oxd-table-cell-actions',
        cellConfig: {
          modify: {onClick: openEdit, props: {name: 'pencil-fill'}},
          delete: {onClick: onDeleteOne, props: {name: 'trash'}},
        },
      },
    ];

    return {
      headers,
      items: response,
      isLoading,
      total,
      pages,
      currentPage,
      showPaginator,
      checkedItems,
      sortDefinition,
      showModal,
      editingId,
      isSaving,
      form,
      typeOptions,
      calcOptions,
      rules,
      deleteDialog,
      openCreate,
      onSave,
      onClickDeleteSelected,
    };
  },
};
</script>

<style lang="scss" scoped>
.orangehrm-sm-field {
  display: flex;
  align-items: center;
  gap: 1rem;
}
</style>
