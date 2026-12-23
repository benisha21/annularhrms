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
  <oxd-dialog
    :style="{width: '92%', maxWidth: '680px'}"
    @update:show="$emit('close')"
  >
    <div class="orangehrm-modal-header">
      <oxd-text tag="h6" class="orangehrm-main-title">
        Payslip — {{ payslip.payrollRunTitle }}
      </oxd-text>
    </div>
    <oxd-divider />

    <div class="payroll-payslip-sheet">
      <div class="payroll-payslip-meta">
        <div>
          <oxd-text tag="p" class="payroll-meta-label">Employee</oxd-text>
          <oxd-text tag="p" class="payroll-meta-val">
            {{ payslip.employeeName }}
            <span v-if="payslip.employeeId">({{ payslip.employeeId }})</span>
          </oxd-text>
        </div>
        <div>
          <oxd-text tag="p" class="payroll-meta-label">Pay Period</oxd-text>
          <oxd-text tag="p" class="payroll-meta-val">
            {{ payslip.payPeriodStart }} to {{ payslip.payPeriodEnd }}
          </oxd-text>
        </div>
        <div>
          <oxd-text tag="p" class="payroll-meta-label">Pay Date</oxd-text>
          <oxd-text tag="p" class="payroll-meta-val">
            {{ payslip.payDate || '-' }}
          </oxd-text>
        </div>
        <div>
          <oxd-text tag="p" class="payroll-meta-label">Status</oxd-text>
          <oxd-text tag="p" class="payroll-meta-val">
            {{ payslip.status }}
          </oxd-text>
        </div>
      </div>

      <oxd-divider />

      <div class="payroll-payslip-columns">
        <div class="payroll-payslip-box">
          <oxd-text tag="p" class="payroll-box-title">Earnings</oxd-text>
          <div class="payroll-line-item">
            <span>Basic Salary</span>
            <span>{{ formatMoney(payslip.basicSalary) }}</span>
          </div>
          <div
            v-for="(item, idx) in earnings"
            :key="'e-' + idx"
            class="payroll-line-item"
          >
            <span>
              {{ item.name }}
              <small v-if="item.calculationType === 'percentage'">
                ({{ item.rate }}%)
              </small>
            </span>
            <span>{{ formatMoney(item.amount) }}</span>
          </div>
          <div class="payroll-line-total">
            <span>Gross Pay</span>
            <span>{{ formatMoney(payslip.grossPay) }}</span>
          </div>
        </div>

        <div class="payroll-payslip-box">
          <oxd-text tag="p" class="payroll-box-title">Deductions</oxd-text>
          <div v-if="deductions.length === 0" class="payroll-line-item">
            <span>No deductions</span>
            <span>{{ formatMoney(0) }}</span>
          </div>
          <div
            v-for="(item, idx) in deductions"
            :key="'d-' + idx"
            class="payroll-line-item"
          >
            <span>
              {{ item.name }}
              <small v-if="item.calculationType === 'percentage'">
                ({{ item.rate }}%)
              </small>
            </span>
            <span>{{ formatMoney(item.amount) }}</span>
          </div>
          <div class="payroll-line-total">
            <span>Total Deductions</span>
            <span>{{ formatMoney(payslip.totalDeductions) }}</span>
          </div>
        </div>
      </div>

      <div class="payroll-net-banner">
        <oxd-text tag="h6">Net Pay</oxd-text>
        <oxd-text tag="h5">
          {{ payslip.currencyId }} {{ formatMoney(payslip.netPay) }}
        </oxd-text>
      </div>

      <p v-if="payslip.notes" class="payroll-notes">
        <strong>Notes:</strong> {{ payslip.notes }}
      </p>
    </div>

    <oxd-divider />
    <oxd-form-actions>
      <oxd-button display-type="ghost" label="Close" @click="$emit('close')" />
      <oxd-button
        class="orangehrm-left-space"
        display-type="secondary"
        icon-name="printer"
        label="Print / Save PDF"
        @click="onPrint"
      />
    </oxd-form-actions>
  </oxd-dialog>
</template>

<script>
import {computed} from 'vue';
import {OxdDialog} from '@ohrm/oxd';

export default {
  name: 'PayslipModal',
  components: {
    'oxd-dialog': OxdDialog,
  },
  props: {
    payslip: {
      type: Object,
      required: true,
    },
  },
  emits: ['close'],
  setup(props) {
    const earnings = computed(() =>
      (props.payslip.breakdown || []).filter((item) => item.type === 'earning'),
    );
    const deductions = computed(() =>
      (props.payslip.breakdown || []).filter(
        (item) => item.type === 'deduction',
      ),
    );
    const formatMoney = (val) => Number(val || 0).toFixed(2);
    const onPrint = () => {
      window.print();
    };
    return {
      earnings,
      deductions,
      formatMoney,
      onPrint,
    };
  },
};
</script>

<style lang="scss" scoped>
.payroll-payslip-sheet {
  padding: 0.5rem 0;
}
.payroll-payslip-meta {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem 1.5rem;
  margin-bottom: 1rem;
}
.payroll-meta-label {
  font-size: 0.75rem;
  color: $oxd-interface-gray-color;
}
.payroll-meta-val {
  font-size: 0.875rem;
  font-weight: 600;
}
.payroll-payslip-columns {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
  margin: 1rem 0;
  @media (max-width: 640px) {
    grid-template-columns: 1fr;
  }
}
.payroll-payslip-box {
  border: 1px solid $oxd-interface-gray-lighten-2-color;
  border-radius: 0.75rem;
  padding: 0.85rem 1rem;
  background-color: $oxd-white-color;
}
.payroll-box-title {
  font-weight: 700;
  margin-bottom: 0.65rem;
}
.payroll-line-item,
.payroll-line-total {
  display: flex;
  justify-content: space-between;
  font-size: 0.85rem;
  padding: 0.3rem 0;
}
.payroll-line-total {
  margin-top: 0.5rem;
  padding-top: 0.5rem;
  border-top: 1px solid $oxd-interface-gray-lighten-2-color;
  font-weight: 700;
}
.payroll-net-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.9rem 1.1rem;
  border-radius: 0.75rem;
  background-color: var(--oxd-primary-one-alpha-10-color, #e0f2fe);
  color: var(--oxd-primary-one-color, #0ea5e9);
  margin-top: 0.75rem;
}
.payroll-notes {
  font-size: 0.8rem;
  margin-top: 0.75rem;
  color: $oxd-interface-gray-darken-1-color;
}
</style>
