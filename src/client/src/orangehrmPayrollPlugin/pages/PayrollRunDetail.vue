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
    <div class="orangehrm-card-container">
      <div class="payroll-detail-header">
        <div>
          <oxd-text tag="h6" class="orangehrm-main-title">
            {{ run?.title || 'Payroll Run' }}
          </oxd-text>
          <oxd-text v-if="run" tag="p" class="payroll-subtitle">
            Period: {{ run.payPeriodStart }} to {{ run.payPeriodEnd }}
            <span v-if="run.payDate"> • Pay Date: {{ run.payDate }}</span>
            • Status: <strong>{{ run.status }}</strong>
          </oxd-text>
        </div>
        <div class="payroll-detail-actions">
          <oxd-button display-type="ghost" label="Back" @click="onBack" />
          <oxd-button
            v-if="run && run.status === 'DRAFT'"
            display-type="ghost"
            label="Recalculate"
            @click="onRecalculate"
          />
          <oxd-button
            v-if="run && run.status === 'DRAFT'"
            display-type="secondary"
            label="Finalize Payroll"
            @click="onChangeStatus('FINALIZED')"
          />
          <oxd-button
            v-if="run && run.status === 'FINALIZED'"
            display-type="secondary"
            label="Mark as Paid"
            @click="onChangeStatus('PAID')"
          />
        </div>
      </div>

      <oxd-divider />

      <div v-if="run" class="payroll-summary-grid">
        <div class="payroll-stat-card">
          <oxd-text tag="p" class="payroll-stat-label">Employees</oxd-text>
          <oxd-text tag="h5">{{ run.totalEmployees }}</oxd-text>
        </div>
        <div class="payroll-stat-card">
          <oxd-text tag="p" class="payroll-stat-label">Total Gross</oxd-text>
          <oxd-text tag="h5">
            {{ run.currencyId }} {{ formatMoney(run.totalGross) }}
          </oxd-text>
        </div>
        <div class="payroll-stat-card">
          <oxd-text tag="p" class="payroll-stat-label">
            Total Deductions
          </oxd-text>
          <oxd-text tag="h5">
            {{ run.currencyId }} {{ formatMoney(run.totalDeductions) }}
          </oxd-text>
        </div>
        <div class="payroll-stat-card --highlight">
          <oxd-text tag="p" class="payroll-stat-label">Total Net Pay</oxd-text>
          <oxd-text tag="h5">
            {{ run.currencyId }} {{ formatMoney(run.totalNet) }}
          </oxd-text>
        </div>
      </div>
    </div>

    <br />

    <div class="orangehrm-paper-container">
      <table-header :total="total" :loading="isLoading" :selected="0" />
      <div class="orangehrm-container">
        <oxd-card-table
          :items="items.data"
          :headers="headers"
          :selectable="false"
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

    <payslip-modal
      v-if="viewingPayslip"
      :payslip="viewingPayslip"
      @close="viewingPayslip = null"
    />

    <oxd-dialog
      v-if="editingPayslip"
      :style="{width: '92%', maxWidth: '620px'}"
      @update:show="editingPayslip = null"
    >
      <div class="orangehrm-modal-header">
        <oxd-text tag="h6" class="orangehrm-main-title">
          Edit Payslip — {{ editingPayslip.employeeName }}
        </oxd-text>
      </div>
      <oxd-divider />
      <oxd-form :loading="isSaving" @submit-valid="onSavePayslip">
        <oxd-form-row>
          <oxd-input-field
            v-model="editForm.basicSalary"
            label="Basic Salary"
            :rules="rules.amount"
            required
          />
        </oxd-form-row>
        <div
          v-for="(line, idx) in editForm.breakdown"
          :key="idx"
          class="payroll-edit-row"
        >
          <oxd-input-field
            v-model="line.name"
            label="Component Name"
            required
          />
          <oxd-input-field
            v-model="line.typeObj"
            type="select"
            label="Type"
            :options="typeOptions"
          />
          <oxd-input-field
            v-model="line.amount"
            label="Amount"
            :rules="rules.amount"
            required
          />
          <oxd-icon-button name="trash" @click="removeLine(idx)" />
        </div>
        <div class="payroll-add-line">
          <oxd-button
            display-type="ghost"
            icon-name="plus"
            label="Add Earning / Deduction"
            @click="addLine"
          />
        </div>
        <oxd-form-row>
          <oxd-input-field
            v-model="editForm.notes"
            type="textarea"
            label="Notes"
          />
        </oxd-form-row>
        <oxd-divider />
        <oxd-form-actions>
          <oxd-button
            display-type="ghost"
            label="Cancel"
            @click="editingPayslip = null"
          />
          <submit-button />
        </oxd-form-actions>
      </oxd-form>
    </oxd-dialog>
  </div>
</template>

<script>
import {ref, onBeforeMount} from 'vue';
import {OxdDialog} from '@ohrm/oxd';
import {navigate} from '@ohrm/core/util/helper/navigation';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {APIService} from '@/core/util/services/api.service';
import {
  required,
  digitsOnlyWithDecimalPoint,
} from '@ohrm/core/util/validation/rules';
import PayslipModal from '@/orangehrmPayrollPlugin/components/PayslipModal.vue';

export default {
  name: 'PayrollRunDetail',
  components: {
    'oxd-dialog': OxdDialog,
    'payslip-modal': PayslipModal,
  },
  props: {
    runId: {
      type: Number,
      required: true,
    },
  },
  setup(props) {
    const runHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/payroll/runs',
    );
    const payslipHttp = new APIService(
      window.appGlobal.baseUrl,
      `/api/v2/payroll/runs/${props.runId}/payslips`,
    );

    const run = ref(null);
    const viewingPayslip = ref(null);
    const editingPayslip = ref(null);
    const isSaving = ref(false);

    const typeOptions = [
      {id: 'earning', label: 'Earning'},
      {id: 'deduction', label: 'Deduction'},
    ];

    const editForm = ref({
      basicSalary: '0',
      breakdown: [],
      notes: '',
    });

    const rules = {
      amount: [required, digitsOnlyWithDecimalPoint],
    };

    const loadRun = () => {
      runHttp.get(props.runId).then((res) => {
        run.value = res.data?.data || null;
      });
    };

    onBeforeMount(loadRun);

    const formatMoney = (val) => Number(val || 0).toFixed(2);

    const {
      showPaginator,
      currentPage,
      total,
      pages,
      response,
      isLoading,
      execQuery,
    } = usePaginate(payslipHttp, {
      normalizer: (data) =>
        data.map((item) => ({
          ...item,
          basicFormatted: `${item.currencyId} ${formatMoney(item.basicSalary)}`,
          earningsFormatted: `${item.currencyId} ${formatMoney(
            item.totalEarnings,
          )}`,
          deductionsFormatted: `${item.currencyId} ${formatMoney(
            item.totalDeductions,
          )}`,
          grossFormatted: `${item.currencyId} ${formatMoney(item.grossPay)}`,
          netFormatted: `${item.currencyId} ${formatMoney(item.netPay)}`,
        })),
    });

    const openView = (item) => {
      viewingPayslip.value = item;
    };

    const openEdit = (item) => {
      editingPayslip.value = item;
      editForm.value = {
        basicSalary: String(item.basicSalary ?? 0),
        breakdown: (item.breakdown || []).map((line) => ({
          name: line.name,
          typeObj:
            typeOptions.find((t) => t.id === line.type) || typeOptions[0],
          amount: String(line.amount ?? 0),
        })),
        notes: item.notes || '',
      };
    };

    const addLine = () => {
      editForm.value.breakdown.push({
        name: 'Bonus / Adjustment',
        typeObj: typeOptions[0],
        amount: '0',
      });
    };

    const removeLine = (idx) => {
      editForm.value.breakdown.splice(idx, 1);
    };

    const onSavePayslip = () => {
      isSaving.value = true;
      payslipHttp
        .update(editingPayslip.value.id, {
          basicSalary: Number(editForm.value.basicSalary),
          breakdown: editForm.value.breakdown.map((line) => ({
            name: line.name,
            type: line.typeObj ? line.typeObj.id : 'earning',
            calculationType: 'fixed',
            rate: Number(line.amount),
            amount: Number(line.amount),
          })),
          notes: editForm.value.notes || null,
        })
        .then(() => {
          editingPayslip.value = null;
          loadRun();
          execQuery();
        })
        .finally(() => {
          isSaving.value = false;
        });
    };

    const onChangeStatus = (status) => {
      isLoading.value = true;
      runHttp
        .update(props.runId, {status})
        .then((res) => {
          run.value = res.data?.data || run.value;
          execQuery();
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const onRecalculate = () => {
      isLoading.value = true;
      runHttp
        .update(props.runId, {action: 'RECALCULATE'})
        .then((res) => {
          run.value = res.data?.data || run.value;
          execQuery();
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const onBack = () => {
      navigate('/payroll/viewPayrollRuns');
    };

    const headers = [
      {name: 'employeeName', title: 'Employee', style: {flex: 1.5}},
      {name: 'basicFormatted', title: 'Basic Salary', style: {flex: 1}},
      {name: 'earningsFormatted', title: 'Earnings', style: {flex: 1}},
      {name: 'deductionsFormatted', title: 'Deductions', style: {flex: 1}},
      {name: 'grossFormatted', title: 'Gross Pay', style: {flex: 1}},
      {name: 'netFormatted', title: 'Net Pay', style: {flex: 1}},
      {
        name: 'actions',
        slot: 'action',
        title: 'Actions',
        style: {flex: 1},
        cellType: 'oxd-table-cell-actions',
        cellConfig: {
          view: {
            onClick: openView,
            props: {name: 'eye-fill'},
          },
          modify: {
            onClick: openEdit,
            props: {name: 'pencil-fill'},
          },
        },
      },
    ];

    return {
      run,
      items: response,
      headers,
      isLoading,
      total,
      pages,
      currentPage,
      showPaginator,
      viewingPayslip,
      editingPayslip,
      isSaving,
      editForm,
      typeOptions,
      rules,
      formatMoney,
      addLine,
      removeLine,
      onSavePayslip,
      onChangeStatus,
      onRecalculate,
      onBack,
    };
  },
};
</script>

<style lang="scss" scoped>
.payroll-detail-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
}
.payroll-subtitle {
  font-size: 0.85rem;
  color: $oxd-interface-gray-color;
  margin-top: 0.25rem;
}
.payroll-detail-actions {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.payroll-summary-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1rem;
  @media (max-width: 900px) {
    grid-template-columns: repeat(2, 1fr);
  }
}
.payroll-stat-card {
  padding: 1rem;
  border-radius: 0.75rem;
  border: 1px solid $oxd-interface-gray-lighten-2-color;
  background-color: $oxd-white-color;
  &.--highlight {
    background-color: var(--oxd-primary-one-alpha-10-color, #e0f2fe);
    border-color: var(--oxd-primary-one-color, #0ea5e9);
  }
}
.payroll-stat-label {
  font-size: 0.75rem;
  color: $oxd-interface-gray-color;
  margin-bottom: 0.25rem;
}
.payroll-edit-row {
  display: grid;
  grid-template-columns: 2fr 1.2fr 1.2fr auto;
  gap: 0.5rem;
  align-items: center;
  margin-bottom: 0.5rem;
}
.payroll-add-line {
  margin-bottom: 0.75rem;
}
</style>
