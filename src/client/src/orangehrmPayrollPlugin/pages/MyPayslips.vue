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
        <oxd-text tag="h6" class="orangehrm-main-title">My Payslips</oxd-text>
      </div>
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
      v-if="selectedPayslip"
      :payslip="selectedPayslip"
      @close="selectedPayslip = null"
    />
  </div>
</template>

<script>
import {ref} from 'vue';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {APIService} from '@/core/util/services/api.service';
import PayslipModal from '@/orangehrmPayrollPlugin/components/PayslipModal.vue';

export default {
  name: 'MyPayslips',
  components: {
    'payslip-modal': PayslipModal,
  },
  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/payroll/my-payslips',
    );
    const selectedPayslip = ref(null);
    const formatMoney = (val) => Number(val || 0).toFixed(2);

    const {showPaginator, currentPage, total, pages, response, isLoading} =
      usePaginate(http, {
        normalizer: (data) =>
          data.map((item) => ({
            ...item,
            period: `${item.payPeriodStart} to ${item.payPeriodEnd}`,
            grossFormatted: `${item.currencyId} ${formatMoney(item.grossPay)}`,
            deductionsFormatted: `${item.currencyId} ${formatMoney(
              item.totalDeductions,
            )}`,
            netFormatted: `${item.currencyId} ${formatMoney(item.netPay)}`,
          })),
      });

    const onView = (item) => {
      selectedPayslip.value = item;
    };

    const headers = [
      {name: 'payrollRunTitle', title: 'Payroll', style: {flex: 1.5}},
      {name: 'period', title: 'Pay Period', style: {flex: 1.5}},
      {name: 'grossFormatted', title: 'Gross Pay', style: {flex: 1}},
      {name: 'deductionsFormatted', title: 'Deductions', style: {flex: 1}},
      {name: 'netFormatted', title: 'Net Pay', style: {flex: 1}},
      {name: 'status', title: 'Status', style: {flex: 0.8}},
      {
        name: 'actions',
        slot: 'action',
        title: 'Actions',
        style: {flex: 0.8},
        cellType: 'oxd-table-cell-actions',
        cellConfig: {
          view: {onClick: onView, props: {name: 'eye-fill'}},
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
      selectedPayslip,
    };
  },
};
</script>
