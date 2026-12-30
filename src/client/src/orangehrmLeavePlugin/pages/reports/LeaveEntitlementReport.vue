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
  <div class="ld-page">
    <!-- Executive Header -->
    <div class="ld-hero">
      <div class="ld-hero-accent"></div>
      <div class="ld-hero-main">
        <div class="ld-brand">
          <div class="ld-badge-icon">
            <oxd-icon name="calendar-check" />
          </div>
          <div>
            <div class="ld-title-row">
              <h2 class="ld-title">Leave Dashboard</h2>
              <span class="ld-pill">{{ dashboardRows.length }} Employees</span>
            </div>
            <p class="ld-sub">
              Company-wide and individual employee leave balances, LOP tracking,
              recent applications, and approvals
            </p>
          </div>
        </div>

        <div class="ld-hero-actions">
          <button
            type="button"
            class="ld-btn --outline"
            :disabled="filteredRows.length === 0"
            @click="downloadBalancesCsv"
          >
            <oxd-icon name="download" />
            <span>Download Balance CSV</span>
          </button>
          <button
            type="button"
            class="ld-btn --primary"
            :disabled="recentLeaves.length === 0"
            @click="downloadRecentLeavesCsv"
          >
            <oxd-icon name="file-earmark-spreadsheet" />
            <span>Download Leave History CSV</span>
          </button>
        </div>
      </div>

      <!-- KPI Cards Strip -->
      <div class="ld-kpi-grid">
        <div class="ld-kpi-card">
          <span class="ld-kpi-label">Employees</span>
          <strong class="ld-kpi-val">{{ summary.employeesCount }}</strong>
        </div>
        <div class="ld-kpi-card">
          <span class="ld-kpi-label">Allocated Days</span>
          <strong class="ld-kpi-val --sky">{{
            formatNum(summary.allocatedTotal)
          }}</strong>
        </div>
        <div class="ld-kpi-card">
          <span class="ld-kpi-label">Pending Approval</span>
          <strong class="ld-kpi-val --amber">{{
            formatNum(summary.pendingTotal)
          }}</strong>
        </div>
        <div class="ld-kpi-card">
          <span class="ld-kpi-label">Approved</span>
          <strong class="ld-kpi-val --emerald">{{
            formatNum(summary.approvedTotal)
          }}</strong>
        </div>
        <div class="ld-kpi-card">
          <span class="ld-kpi-label">Taken</span>
          <strong class="ld-kpi-val --indigo">{{
            formatNum(summary.takenTotal)
          }}</strong>
        </div>
        <div class="ld-kpi-card">
          <span class="ld-kpi-label">LOP Days</span>
          <strong class="ld-kpi-val --rose">{{
            formatNum(summary.lopTotal)
          }}</strong>
        </div>
      </div>
    </div>

    <!-- Filters Bar -->
    <div class="ld-card">
      <div class="ld-filter-grid">
        <div class="ld-field">
          <label>Quick Search Employee</label>
          <input
            v-model.trim="searchQuery"
            type="text"
            class="ld-input"
            placeholder="Name, ID, manager..."
          />
        </div>
        <div class="ld-field">
          <label>Leave Period</label>
          <leave-period-dropdown
            v-model="filters.leavePeriod"
            :show-label="false"
            @update:model-value="loadDashboardData"
          />
        </div>
        <div class="ld-field">
          <label>Leave Type</label>
          <leave-type-dropdown
            v-model="filters.leaveType"
            :eligible-only="false"
            :empty-text="'All Leave Types'"
            @update:model-value="loadDashboardData"
          />
        </div>
        <div class="ld-field">
          <label>Location</label>
          <oxd-input-field
            v-model="filters.location"
            type="select"
            :options="locations"
            @update:model-value="loadDashboardData"
          />
        </div>
        <div class="ld-field">
          <label>Job Title</label>
          <jobtitle-dropdown
            v-model="filters.jobTitle"
            @update:model-value="loadDashboardData"
          />
        </div>
        <div class="ld-field ld-switch-cell">
          <label>Past Employees</label>
          <div class="ld-switch-wrap">
            <oxd-switch-input
              v-model="filters.includePastEmps"
              @update:model-value="loadDashboardData"
            />
          </div>
        </div>
      </div>

      <div class="ld-filter-footer">
        <div class="ld-mode-tabs">
          <button
            type="button"
            class="ld-tab-btn"
            :class="{'--active': activeSection === 'balances'}"
            @click="activeSection = 'balances'"
          >
            Employee Leave Balances &amp; Individual Report ({{
              filteredRows.length
            }})
          </button>
          <button
            type="button"
            class="ld-tab-btn"
            :class="{'--active': activeSection === 'requests'}"
            @click="activeSection = 'requests'"
          >
            Recent &amp; Pending Leave Applications ({{ recentLeaves.length }})
          </button>
        </div>

        <button type="button" class="ld-btn --ghost" @click="resetFilters">
          Reset Filters
        </button>
      </div>
    </div>

    <!-- Individual Employee Report Card (when employee row is selected) -->
    <div v-if="selectedEmployee" class="ld-card ld-ind-card">
      <div class="ld-ind-head">
        <div>
          <span class="ld-ind-kicker">Individual Employee Leave Report</span>
          <h3 class="ld-ind-name">
            {{ selectedEmployee.name }}
            <span v-if="selectedEmployee.employeeId" class="ld-id-tag">
              ID: {{ selectedEmployee.employeeId }}
            </span>
          </h3>
          <p class="ld-ind-meta">
            <span v-if="selectedEmployee.jobTitle">
              Role: {{ selectedEmployee.jobTitle }} &middot;
            </span>
            <span v-if="selectedEmployee.location">
              Location: {{ selectedEmployee.location }} &middot;
            </span>
            <span>
              Reporting Manager:
              {{ selectedEmployee.reportingManagers || 'Not Assigned' }}
            </span>
          </p>
        </div>

        <div class="ld-ind-actions">
          <button
            type="button"
            class="ld-btn --outline"
            @click="downloadIndividualCsv(selectedEmployee)"
          >
            <oxd-icon name="download" />
            <span>Download Employee CSV</span>
          </button>
          <button
            type="button"
            class="ld-btn --ghost"
            @click="selectedEmployee = null"
          >
            Close
          </button>
        </div>
      </div>

      <div class="ld-ind-stats">
        <div class="ld-ind-stat">
          <span>Allocated</span>
          <strong>{{ formatNum(selectedEmployee.allocated) }} Days</strong>
        </div>
        <div class="ld-ind-stat">
          <span>Approved</span>
          <strong>{{ formatNum(selectedEmployee.approved) }} Days</strong>
        </div>
        <div class="ld-ind-stat">
          <span>Pending</span>
          <strong>{{ formatNum(selectedEmployee.pending) }} Days</strong>
        </div>
        <div class="ld-ind-stat">
          <span>Taken</span>
          <strong>{{ formatNum(selectedEmployee.taken) }} Days</strong>
        </div>
        <div class="ld-ind-stat --highlight">
          <span>Available Balance</span>
          <strong>{{ formatNum(selectedEmployee.balance) }} Days</strong>
        </div>
        <div class="ld-ind-stat --lop">
          <span>LOP Days</span>
          <strong>{{ formatNum(selectedEmployee.lopDays) }} Days</strong>
        </div>
      </div>

      <div class="ld-table-wrap">
        <table class="ld-table">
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
            <tr v-for="lt in selectedEmployee.byType" :key="lt.leaveTypeId">
              <td>
                <strong>{{ lt.leaveTypeName }}</strong>
                <span v-if="lt.isLop" class="ld-lop-badge">LOP</span>
              </td>
              <td>{{ lt.isLop ? '—' : formatNum(lt.allocated) }}</td>
              <td>{{ formatNum(lt.pending) }}</td>
              <td>{{ formatNum(lt.approved) }}</td>
              <td>{{ formatNum(lt.taken) }}</td>
              <td>
                <span v-if="lt.isLop" class="ld-lop-note">
                  Loss of Pay (No Limit)
                </span>
                <strong v-else>{{ formatNum(lt.balance) }} Days</strong>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Section A: Master Employee Leave Balances Table -->
    <div v-show="activeSection === 'balances'" class="ld-card">
      <div class="ld-section-head">
        <div>
          <h4 class="ld-section-title">Master Employee Leave Summary</h4>
          <p class="ld-section-sub">
            Click any employee row to inspect their individual leave breakdown
          </p>
        </div>
      </div>

      <div v-if="isLoading" class="ld-loading">Loading Leave Dashboard...</div>
      <div v-else-if="filteredRows.length === 0" class="ld-empty">
        No employee leave records found for the selected filters.
      </div>
      <div v-else class="ld-table-wrap">
        <table class="ld-table --clickable">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Reporting Manager</th>
              <th>Allocated</th>
              <th>Pending</th>
              <th>Approved</th>
              <th>Taken</th>
              <th>Balance</th>
              <th>LOP</th>
              <th>Report</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in filteredRows"
              :key="row.empNumber"
              :class="{
                '--selected': selectedEmployee?.empNumber === row.empNumber,
              }"
              @click="selectedEmployee = row"
            >
              <td>
                <div class="ld-emp-cell">
                  <strong>{{ row.name }}</strong>
                  <span class="ld-emp-meta">
                    {{ row.employeeId || '—' }}
                    <template v-if="row.jobTitle">
                      &middot; {{ row.jobTitle }}
                    </template>
                  </span>
                </div>
              </td>
              <td>{{ row.reportingManagers || '—' }}</td>
              <td>{{ formatNum(row.allocated) }}</td>
              <td>
                <span v-if="row.pending > 0" class="ld-status-pill --amber">
                  {{ formatNum(row.pending) }}
                </span>
                <span v-else>0.00</span>
              </td>
              <td>{{ formatNum(row.approved) }}</td>
              <td>{{ formatNum(row.taken) }}</td>
              <td>
                <strong>{{ formatNum(row.balance) }}</strong>
              </td>
              <td>
                <span v-if="row.lopDays > 0" class="ld-status-pill --rose">
                  {{ formatNum(row.lopDays) }}
                </span>
                <span v-else>0.00</span>
              </td>
              <td @click.stop>
                <button
                  type="button"
                  class="ld-view-link"
                  @click="selectedEmployee = row"
                >
                  Individual Report
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Section B: Recent & Pending Leave Applications (Master List + Approve/Reject) -->
    <div v-show="activeSection === 'requests'" class="ld-card">
      <div class="ld-section-head">
        <div>
          <h4 class="ld-section-title">
            Recent &amp; Pending Leave Applications
          </h4>
          <p class="ld-section-sub">
            All applied, pending, approved, taken, and rejected leave requests
          </p>
        </div>

        <div class="ld-status-filter-row">
          <label
            v-for="opt in statusFilterOptions"
            :key="opt.id"
            class="ld-status-chip"
            :class="{
              '--active': selectedLeaveStatuses.includes(opt.id),
            }"
          >
            <input
              v-model="selectedLeaveStatuses"
              type="checkbox"
              :value="opt.id"
              @change="loadRecentLeaves"
            />
            <span>{{ opt.label }}</span>
          </label>
        </div>
      </div>

      <div v-if="isLeavesLoading" class="ld-loading">
        Loading recent leave applications...
      </div>
      <div v-else-if="filteredRecentLeaves.length === 0" class="ld-empty">
        No leave applications found for the selected status or search filters.
      </div>
      <div v-else class="ld-table-wrap">
        <table class="ld-table">
          <thead>
            <tr>
              <th>Date(s)</th>
              <th>Employee</th>
              <th>Leave Type</th>
              <th>Days</th>
              <th>Balance</th>
              <th>Status</th>
              <th>Comments</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="req in filteredRecentLeaves" :key="req.id">
              <td>{{ formatLeaveDates(req) }}</td>
              <td>
                <strong>{{ req.employeeName }}</strong>
              </td>
              <td>{{ req.leaveTypeName }}</td>
              <td>{{ req.noOfDays }}</td>
              <td>{{ req.leaveBalance }}</td>
              <td>
                <span class="ld-status-pill" :class="getLeaveTone(req.status)">
                  {{ req.status }}
                </span>
              </td>
              <td class="ld-comment-cell">{{ req.comment || '—' }}</td>
              <td>
                <div class="ld-action-row">
                  <button
                    v-if="hasLeaveAction(req, 'APPROVE')"
                    type="button"
                    class="ld-act-btn --approve"
                    @click="performLeaveAction(req, 'APPROVE')"
                  >
                    Approve
                  </button>
                  <button
                    v-if="hasLeaveAction(req, 'REJECT')"
                    type="button"
                    class="ld-act-btn --reject"
                    @click="performLeaveAction(req, 'REJECT')"
                  >
                    Reject
                  </button>
                  <button
                    v-if="hasLeaveAction(req, 'CANCEL')"
                    type="button"
                    class="ld-act-btn --cancel"
                    @click="performLeaveAction(req, 'CANCEL')"
                  >
                    Cancel
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import {computed, onBeforeMount, ref} from 'vue';
import {OxdIcon, OxdSwitchInput} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import useToast from '@/core/util/composable/useToast';
import JobtitleDropdown from '@/orangehrmPimPlugin/components/JobtitleDropdown';
import LeaveTypeDropdown from '@/orangehrmLeavePlugin/components/LeaveTypeDropdown';
import LeavePeriodDropdown from '@/orangehrmLeavePlugin/components/LeavePeriodDropdown';

export default {
  name: 'LeaveDashboard',
  components: {
    'oxd-icon': OxdIcon,
    'oxd-switch-input': OxdSwitchInput,
    'jobtitle-dropdown': JobtitleDropdown,
    'leave-type-dropdown': LeaveTypeDropdown,
    'leave-period-dropdown': LeavePeriodDropdown,
  },
  props: {
    locations: {
      type: Array,
      default: () => [],
    },
    subunits: {
      type: Array,
      default: () => [],
    },
    leavePeriod: {
      type: Object,
      required: false,
      default: () => null,
    },
  },
  setup(props) {
    const dashboardHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/leave/dashboard',
    );
    const leavesHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/leave/employees/leave-requests',
    );
    const toast = useToast();

    const isLoading = ref(false);
    const isLeavesLoading = ref(false);
    const searchQuery = ref('');
    const activeSection = ref('balances');
    const selectedEmployee = ref(null);
    const dashboardRows = ref([]);
    const recentLeaves = ref([]);
    const selectedLeaveStatuses = ref([1, 2, 3, -1, 0]);
    const summary = ref({
      employeesCount: 0,
      allocatedTotal: 0,
      pendingTotal: 0,
      approvedTotal: 0,
      takenTotal: 0,
      balanceTotal: 0,
      lopTotal: 0,
    });

    const filters = ref({
      leavePeriod: props.leavePeriod || null,
      leaveType: null,
      location: null,
      jobTitle: null,
      includePastEmps: false,
    });

    const statusFilterOptions = [
      {id: 1, label: 'Pending Approval'},
      {id: 2, label: 'Approved'},
      {id: 3, label: 'Taken'},
      {id: -1, label: 'Rejected'},
      {id: 0, label: 'Cancelled'},
    ];

    const formatNum = (val) => Number(val || 0).toFixed(2);

    const loadDashboardData = () => {
      isLoading.value = true;
      dashboardHttp
        .getAll({
          fromDate: filters.value.leavePeriod?.startDate,
          toDate: filters.value.leavePeriod?.endDate,
          leaveTypeId: filters.value.leaveType?.id,
          locationId: filters.value.location?.id,
          jobTitleId: filters.value.jobTitle?.id,
          includeEmployees: filters.value.includePastEmps
            ? 'currentAndPast'
            : 'onlyCurrent',
        })
        .then(({data}) => {
          dashboardRows.value = data?.data || [];
          if (data?.meta?.summary) {
            summary.value = data.meta.summary;
          }
          if (selectedEmployee.value) {
            selectedEmployee.value =
              dashboardRows.value.find(
                (r) => r.empNumber === selectedEmployee.value.empNumber,
              ) || null;
          }
        })
        .catch(() => {
          dashboardRows.value = [];
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const loadRecentLeaves = () => {
      isLeavesLoading.value = true;
      leavesHttp
        .getAll({
          limit: 100,
          offset: 0,
          fromDate: filters.value.leavePeriod?.startDate,
          toDate: filters.value.leavePeriod?.endDate,
          leaveTypeId: filters.value.leaveType?.id,
          includeEmployees: filters.value.includePastEmps
            ? 'currentAndPast'
            : 'onlyCurrent',
          'status[]': selectedLeaveStatuses.value,
        })
        .then(({data}) => {
          const list = data?.data || [];
          recentLeaves.value = list.map((item) => {
            const first = item.employee?.firstName || '';
            const last = item.employee?.lastName || '';
            const breakdown = (item.leaveBreakdown || [])
              .map((b) => {
                const name = b.name === 'Scheduled' ? 'Approved' : b.name;
                return `${name} (${Number(b.lengthDays || 0).toFixed(2)})`;
              })
              .join(', ');
            const rawStatus =
              item.leaveBreakdown?.[0]?.name === 'Scheduled'
                ? 'Approved'
                : item.leaveBreakdown?.[0]?.name || 'Pending Approval';
            const bal = (item.leaveBalances || [])
              .map((lb) => Number(lb.balance?.balance || 0).toFixed(2))
              .join(' / ');
            return {
              id: item.id,
              empNumber: item.employee?.empNumber,
              employeeName: `${first} ${last}`.trim(),
              leaveTypeName: item.leaveType?.name || '—',
              dates: item.dates || {},
              noOfDays: Number(item.noOfDays || 0).toFixed(2),
              leaveBalance: bal || '0.00',
              status: breakdown || rawStatus,
              comment: item.lastComment?.comment || '',
              allowedActions: item.allowedActions || [],
            };
          });
        })
        .catch(() => {
          recentLeaves.value = [];
        })
        .finally(() => {
          isLeavesLoading.value = false;
        });
    };

    const filteredRows = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      if (!q) return dashboardRows.value;
      return dashboardRows.value.filter(
        (r) =>
          String(r.name || '')
            .toLowerCase()
            .includes(q) ||
          String(r.employeeId || '')
            .toLowerCase()
            .includes(q) ||
          String(r.reportingManagers || '')
            .toLowerCase()
            .includes(q) ||
          String(r.jobTitle || '')
            .toLowerCase()
            .includes(q),
      );
    });

    const filteredRecentLeaves = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      if (!q) return recentLeaves.value;
      return recentLeaves.value.filter(
        (r) =>
          String(r.employeeName || '')
            .toLowerCase()
            .includes(q) ||
          String(r.leaveTypeName || '')
            .toLowerCase()
            .includes(q),
      );
    });

    const formatLeaveDates = (req) => {
      const from = req.dates?.fromDate || '';
      const to = req.dates?.toDate || '';
      if (to && to !== from) return `${from} to ${to}`;
      return from || '—';
    };

    const getLeaveTone = (status) => {
      const s = String(status || '').toLowerCase();
      if (s.includes('pending')) return '--amber';
      if (s.includes('approved') || s.includes('scheduled')) return '--emerald';
      if (s.includes('taken')) return '--indigo';
      if (s.includes('reject')) return '--rose';
      return '--slate';
    };

    const hasLeaveAction = (req, action) =>
      Array.isArray(req.allowedActions) &&
      req.allowedActions.some((a) => a.action === action);

    const performLeaveAction = (req, action) => {
      isLeavesLoading.value = true;
      leavesHttp
        .request({
          method: 'PUT',
          url: `/api/v2/leave/employees/leave-requests/${req.id}`,
          data: {action},
        })
        .then(() => {
          toast.updateSuccess();
          loadDashboardData();
          loadRecentLeaves();
        })
        .catch(() => {
          isLeavesLoading.value = false;
        });
    };

    const triggerCsvDownload = (filename, headers, rows) => {
      const escape = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
      const csv = [
        headers.map(escape).join(','),
        ...rows.map((r) => r.map(escape).join(',')),
      ].join('\n');
      const blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = filename;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    };

    const downloadBalancesCsv = () => {
      triggerCsvDownload(
        'leave-dashboard-balances.csv',
        [
          'Employee ID',
          'Employee Name',
          'Reporting Manager',
          'Job Title',
          'Location',
          'Allocated Days',
          'Pending Days',
          'Approved Days',
          'Taken Days',
          'Remaining Balance',
          'LOP Days',
        ],
        filteredRows.value.map((r) => [
          r.employeeId,
          r.name,
          r.reportingManagers,
          r.jobTitle,
          r.location,
          formatNum(r.allocated),
          formatNum(r.pending),
          formatNum(r.approved),
          formatNum(r.taken),
          formatNum(r.balance),
          formatNum(r.lopDays),
        ]),
      );
    };

    const downloadIndividualCsv = (emp) => {
      triggerCsvDownload(
        `leave-report-${emp.employeeId || emp.empNumber}.csv`,
        [
          'Employee',
          'Leave Type',
          'Is LOP',
          'Allocated',
          'Pending',
          'Approved',
          'Taken',
          'Remaining Balance',
        ],
        (emp.byType || []).map((lt) => [
          emp.name,
          lt.leaveTypeName,
          lt.isLop ? 'Yes' : 'No',
          lt.isLop ? 'N/A' : formatNum(lt.allocated),
          formatNum(lt.pending),
          formatNum(lt.approved),
          formatNum(lt.taken),
          lt.isLop ? 'Unlimited (LOP)' : formatNum(lt.balance),
        ]),
      );
    };

    const downloadRecentLeavesCsv = () => {
      triggerCsvDownload(
        'leave-applications-history.csv',
        [
          'Date(s)',
          'Employee',
          'Leave Type',
          'Days',
          'Balance',
          'Status',
          'Comments',
        ],
        filteredRecentLeaves.value.map((r) => [
          formatLeaveDates(r),
          r.employeeName,
          r.leaveTypeName,
          r.noOfDays,
          r.leaveBalance,
          r.status,
          r.comment,
        ]),
      );
    };

    const resetFilters = () => {
      searchQuery.value = '';
      filters.value = {
        leavePeriod: props.leavePeriod || null,
        leaveType: null,
        location: null,
        jobTitle: null,
        includePastEmps: false,
      };
      selectedLeaveStatuses.value = [1, 2, 3, -1, 0];
      loadDashboardData();
      loadRecentLeaves();
    };

    onBeforeMount(() => {
      loadDashboardData();
      loadRecentLeaves();
    });

    return {
      isLoading,
      isLeavesLoading,
      searchQuery,
      activeSection,
      selectedEmployee,
      dashboardRows,
      recentLeaves,
      selectedLeaveStatuses,
      summary,
      filters,
      statusFilterOptions,
      filteredRows,
      filteredRecentLeaves,
      formatNum,
      loadDashboardData,
      loadRecentLeaves,
      formatLeaveDates,
      getLeaveTone,
      hasLeaveAction,
      performLeaveAction,
      downloadBalancesCsv,
      downloadIndividualCsv,
      downloadRecentLeavesCsv,
      resetFilters,
    };
  },
};
</script>

<style lang="scss" scoped>
.ld-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  font-family: $oxd-font-family;
}

.ld-hero {
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 70%);
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}

.ld-hero-accent {
  height: 4px;
  background: linear-gradient(90deg, #0369a1 0%, #0284c7 52%, #38bdf8 100%);
}

.ld-hero-main {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  padding: 1.15rem 1.35rem;
}

.ld-brand {
  display: flex;
  align-items: center;
  gap: 0.9rem;
}

.ld-badge-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #0284c7, #0369a1);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
}

.ld-title-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.ld-title {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
}

.ld-pill {
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
  background: #e0f2fe;
  color: #0369a1;
}

.ld-sub {
  margin: 0.2rem 0 0;
  font-size: 12.5px;
  color: #64748b;
}

.ld-hero-actions {
  display: flex;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.ld-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  height: 36px;
  padding: 0 0.95rem;
  border-radius: 9px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;

  &.--primary {
    background: #0284c7;
    color: #ffffff;
  }

  &.--outline {
    background: #ffffff;
    border-color: #cbd5e1;
    color: #0f172a;
  }

  &.--ghost {
    background: #ffffff;
    border-color: #cbd5e1;
    color: #475569;
  }

  &:disabled {
    opacity: 0.55;
    cursor: not-allowed;
  }
}

.ld-kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.75rem;
  padding: 0 1.35rem 1.2rem;
}

.ld-kpi-card {
  padding: 0.75rem 0.9rem;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.ld-kpi-label {
  font-size: 11.5px;
  font-weight: 600;
  color: #64748b;
}

.ld-kpi-val {
  font-size: 19px;
  font-weight: 700;
  color: #0f172a;

  &.--sky {
    color: #0284c7;
  }
  &.--amber {
    color: #d97706;
  }
  &.--emerald {
    color: #059669;
  }
  &.--indigo {
    color: #4f46e5;
  }
  &.--rose {
    color: #dc2626;
  }
}

.ld-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.1rem 1.25rem;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
}

.ld-filter-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.75rem;
  align-items: start;
}

.ld-field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;

  label {
    font-size: 12px;
    font-weight: 600;
    color: #334155;
  }
}

.ld-input {
  height: 38px;
  padding: 0 0.75rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 13px;
  color: #0f172a;
}

.ld-switch-wrap {
  height: 38px;
  display: flex;
  align-items: center;
}

.ld-filter-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-top: 0.9rem;
  padding-top: 0.85rem;
  border-top: 1px solid #f1f5f9;
}

.ld-mode-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.ld-tab-btn {
  height: 34px;
  padding: 0 0.9rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #475569;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;

  &.--active {
    background: #0284c7;
    border-color: #0284c7;
    color: #ffffff;
  }
}

.ld-ind-card {
  border-left: 4px solid #0284c7;
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 45%);
}

.ld-ind-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 0.85rem;
  margin-bottom: 0.9rem;
}

.ld-ind-kicker {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #0284c7;
}

.ld-ind-name {
  margin: 0.15rem 0;
  font-size: 16.5px;
  font-weight: 700;
  color: #0f172a;
}

.ld-id-tag {
  margin-left: 0.4rem;
  font-size: 12px;
  padding: 0.15rem 0.5rem;
  border-radius: 6px;
  background: #e2e8f0;
  color: #334155;
}

.ld-ind-meta {
  margin: 0;
  font-size: 12.5px;
  color: #64748b;
}

.ld-ind-actions {
  display: flex;
  gap: 0.5rem;
}

.ld-ind-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  gap: 0.65rem;
  margin-bottom: 0.9rem;
}

.ld-ind-stat {
  padding: 0.6rem 0.75rem;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;

  span {
    font-size: 11px;
    color: #64748b;
    font-weight: 600;
  }

  strong {
    font-size: 14px;
    color: #0f172a;
  }

  &.--highlight strong {
    color: #0284c7;
  }

  &.--lop strong {
    color: #dc2626;
  }
}

.ld-section-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-bottom: 0.9rem;
}

.ld-section-title {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #0f172a;
}

.ld-section-sub {
  margin: 0.15rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.ld-status-filter-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.ld-status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.3rem 0.65rem;
  border-radius: 999px;
  border: 1px solid #cbd5e1;
  font-size: 11.5px;
  font-weight: 600;
  color: #475569;
  cursor: pointer;

  input {
    accent-color: #0284c7;
  }

  &.--active {
    background: #e0f2fe;
    border-color: #0284c7;
    color: #0369a1;
  }
}

.ld-table-wrap {
  overflow-x: auto;
}

.ld-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;

  th {
    text-align: left;
    padding: 0.65rem 0.75rem;
    background: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 700;
    border-bottom: 1px solid #e2e8f0;
  }

  td {
    padding: 0.65rem 0.75rem;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
  }

  &.--clickable tbody tr {
    cursor: pointer;

    &:hover {
      background: #f8fbff;
    }

    &.--selected {
      background: #eff6ff;
    }
  }
}

.ld-emp-cell {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.ld-emp-meta {
  font-size: 11.5px;
  color: #64748b;
}

.ld-view-link {
  border: none;
  background: transparent;
  color: #0284c7;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

.ld-status-pill {
  display: inline-block;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;

  &.--amber {
    background: #fef3c7;
    color: #b45309;
  }
  &.--emerald {
    background: #dcfce7;
    color: #15803d;
  }
  &.--indigo {
    background: #e0e7ff;
    color: #3730a3;
  }
  &.--rose {
    background: #fee2e2;
    color: #b91c1c;
  }
  &.--slate {
    background: #f1f5f9;
    color: #475569;
  }
}

.ld-lop-badge {
  margin-left: 0.4rem;
  padding: 0.1rem 0.4rem;
  border-radius: 6px;
  font-size: 10.5px;
  font-weight: 700;
  background: #fee2e2;
  color: #b91c1c;
}

.ld-lop-note {
  font-size: 11.5px;
  color: #dc2626;
  font-weight: 600;
}

.ld-action-row {
  display: flex;
  gap: 0.35rem;
}

.ld-act-btn {
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 600;
  border: none;
  cursor: pointer;

  &.--approve {
    background: #dcfce7;
    color: #15803d;
  }
  &.--reject {
    background: #fee2e2;
    color: #b91c1c;
  }
  &.--cancel {
    background: #f1f5f9;
    color: #475569;
  }
}

.ld-loading,
.ld-empty {
  padding: 1.5rem;
  text-align: center;
  color: #64748b;
  font-size: 13px;
}
</style>
