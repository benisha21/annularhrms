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
  <div class="orangehrm-background-container mle-page">
    <employee-leave-overview-card
      v-if="employeeOverview"
      :overview="employeeOverview"
    />

    <!-- Consolidated Individual Leave Report Table (matching Admin Dashboard Individual Report) -->
    <div v-if="overviewRows.length > 0" class="mle-report-card">
      <div class="mle-report-head">
        <div>
          <h6 class="mle-report-title">Individual Leave Report Summary</h6>
          <p class="mle-report-sub">
            Allocated, pending, approved, taken, balance, and special / LOP
            leave types
          </p>
        </div>
        <button
          type="button"
          class="mle-csv-btn"
          @click="downloadPersonalReportCsv"
        >
          Download My Report CSV
        </button>
      </div>
      <div class="mle-table-wrap">
        <table class="mle-table">
          <thead>
            <tr>
              <th>Leave Type</th>
              <th>Allocated</th>
              <th>Pending</th>
              <th>Approved</th>
              <th>Taken</th>
              <th>Remaining / Mode</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="lt in overviewRows" :key="lt.leaveTypeId">
              <td>
                <strong>{{ lt.leaveTypeName }}</strong>
                <span v-if="lt.isLop" class="mle-tag --lop">LOP</span>
                <span
                  v-else-if="lt.allowWithoutEntitlement"
                  class="mle-tag --special"
                >
                  Special
                </span>
              </td>
              <td>
                {{
                  lt.allowWithoutEntitlement && lt.allocated == 0
                    ? '—'
                    : formatNum(lt.allocated)
                }}
              </td>
              <td>{{ formatNum(lt.pending) }}</td>
              <td>{{ formatNum(lt.scheduled) }}</td>
              <td>{{ formatNum(lt.taken) }}</td>
              <td>
                <span
                  v-if="lt.allowWithoutEntitlement && lt.allocated == 0"
                  class="mle-nolimit"
                >
                  No entitlement limit
                </span>
                <strong v-else>{{ formatNum(lt.remaining) }} Days</strong>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Allocated Leave Entitlements -->
    <leave-entitlement-table
      :leave-type="leaveType"
      :leave-period="leavePeriod"
    >
      <template #default="{filters, filterItems}">
        <oxd-table-filter filter-title="My Entitlements">
          <oxd-form @submit-valid="filterItems">
            <oxd-form-row>
              <oxd-grid :cols="4" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <leave-type-dropdown
                    v-model="filters.leaveType"
                    :eligible-only="true"
                    :include-allocated="true"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <leave-period-dropdown
                    v-model="filters.leavePeriod"
                    :show-empty-selector="false"
                  />
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <oxd-divider />

            <oxd-form-actions>
              <oxd-button
                class="orangehrm-left-space"
                display-type="secondary"
                :label="$t('general.search')"
                type="submit"
              />
            </oxd-form-actions>
          </oxd-form>
        </oxd-table-filter>
      </template>
    </leave-entitlement-table>

    <!-- Consolidated My Leave History & Revoke -->
    <div class="mle-history-section">
      <leave-list-table :leave-statuses="leaveStatuses" :my-leave-list="true">
        <template #default="{filters, filterItems, rules, onReset}">
          <oxd-table-filter filter-title="My Leave History &amp; Revoke">
            <oxd-form @submit-valid="filterItems" @reset="onReset">
              <oxd-form-row>
                <oxd-grid :cols="4" class="orangehrm-full-width-grid">
                  <oxd-grid-item>
                    <date-input
                      v-model="filters.fromDate"
                      :label="$t('general.from_date')"
                      :rules="rules.fromDate"
                    />
                  </oxd-grid-item>
                  <oxd-grid-item>
                    <date-input
                      v-model="filters.toDate"
                      :label="$t('general.to_date')"
                      :rules="rules.toDate"
                    />
                  </oxd-grid-item>
                  <oxd-grid-item>
                    <oxd-input-field
                      v-model="filters.statuses"
                      value="Select"
                      type="multiselect"
                      :label="$t('leave.show_leave_with_status')"
                      :options="leaveStatuses"
                      :rules="rules.statuses"
                      required
                    />
                  </oxd-grid-item>
                  <oxd-grid-item>
                    <leave-type-dropdown
                      v-model="filters.leaveType"
                      :eligible-only="true"
                      :include-allocated="true"
                    />
                  </oxd-grid-item>
                </oxd-grid>
              </oxd-form-row>

              <oxd-divider />

              <oxd-form-actions>
                <required-text />
                <oxd-button
                  display-type="ghost"
                  :label="$t('general.reset')"
                  type="reset"
                />
                <oxd-button
                  class="orangehrm-left-space"
                  display-type="secondary"
                  :label="$t('general.search')"
                  type="submit"
                />
              </oxd-form-actions>
            </oxd-form>
          </oxd-table-filter>
        </template>
      </leave-list-table>
    </div>
  </div>
</template>

<script>
import {computed} from 'vue';
import LeaveEntitlementTable from '@/orangehrmLeavePlugin/components/LeaveEntitlementTable';
import LeaveTypeDropdown from '@/orangehrmLeavePlugin/components/LeaveTypeDropdown';
import LeavePeriodDropdown from '@/orangehrmLeavePlugin/components/LeavePeriodDropdown';
import LeaveListTable from '@/orangehrmLeavePlugin/components/LeaveListTable';
import EmployeeLeaveOverviewCard from '@/orangehrmLeavePlugin/components/EmployeeLeaveOverviewCard';

export default {
  components: {
    'leave-entitlement-table': LeaveEntitlementTable,
    'leave-type-dropdown': LeaveTypeDropdown,
    'leave-period-dropdown': LeavePeriodDropdown,
    'leave-list-table': LeaveListTable,
    'employee-leave-overview-card': EmployeeLeaveOverviewCard,
  },
  props: {
    leaveType: {
      type: Object,
      required: false,
      default: () => null,
    },
    leavePeriod: {
      type: Object,
      required: false,
      default: () => null,
    },
    employeeOverview: {
      type: Object,
      default: null,
    },
    leaveStatuses: {
      type: Array,
      default: () => [],
    },
  },
  setup(props) {
    const overviewRows = computed(
      () => props.employeeOverview?.leaveCounts?.byType || [],
    );
    const formatNum = (v) => Number(v || 0).toFixed(2);
    const downloadPersonalReportCsv = () => {
      const empName = props.employeeOverview?.employee?.fullName || 'Employee';
      const headers = [
        'Employee',
        'Leave Type',
        'Allocated',
        'Pending',
        'Approved',
        'Taken',
        'Remaining Balance',
      ];
      const rows = overviewRows.value.map((lt) => [
        empName,
        lt.leaveTypeName,
        lt.allowWithoutEntitlement && lt.allocated == 0
          ? 'No Limit'
          : formatNum(lt.allocated),
        formatNum(lt.pending),
        formatNum(lt.scheduled),
        formatNum(lt.taken),
        lt.allowWithoutEntitlement && lt.allocated == 0
          ? 'No entitlement limit'
          : formatNum(lt.remaining),
      ]);
      const escape = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
      const csv = [
        headers.map(escape).join(','),
        ...rows.map((r) => r.map(escape).join(',')),
      ].join('\n');
      const blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = 'my-leave-report.csv';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    };
    return {
      overviewRows,
      formatNum,
      downloadPersonalReportCsv,
    };
  },
};
</script>

<style lang="scss" scoped>
.mle-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.mle-report-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1rem 1.25rem;
}

.mle-report-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-bottom: 0.85rem;
}

.mle-report-title {
  margin: 0;
  font-size: 14.5px;
  font-weight: 700;
  color: #0f172a;
}

.mle-report-sub {
  margin: 0.15rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.mle-csv-btn {
  height: 34px;
  padding: 0 0.9rem;
  border-radius: 8px;
  border: 1px solid #0284c7;
  background: #e0f2fe;
  color: #0369a1;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.mle-table-wrap {
  overflow-x: auto;
}

.mle-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;

  th {
    text-align: left;
    padding: 0.55rem 0.7rem;
    background: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 700;
    border-bottom: 1px solid #e2e8f0;
  }

  td {
    padding: 0.55rem 0.7rem;
    border-bottom: 1px solid #f1f5f9;
    color: #0f172a;
  }
}

.mle-tag {
  margin-left: 0.4rem;
  padding: 0.1rem 0.45rem;
  border-radius: 6px;
  font-size: 10.5px;
  font-weight: 700;

  &.--lop {
    background: #fee2e2;
    color: #b91c1c;
  }

  &.--special {
    background: #e0f2fe;
    color: #0369a1;
  }
}

.mle-nolimit {
  font-size: 12px;
  font-weight: 600;
  color: #0369a1;
}

.mle-history-section {
  margin-top: 0.25rem;
}

::v-deep(.mle-history-section > .orangehrm-background-container),
::v-deep(.mle-page > .orangehrm-background-container) {
  padding: 0;
}
</style>
