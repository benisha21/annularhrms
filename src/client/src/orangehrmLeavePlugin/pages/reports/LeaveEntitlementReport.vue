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
      <oxd-form class="ld-filter-grid">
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
          <leave-period-dropdown
            v-model="filters.leavePeriod"
            @update:model-value="reload"
          />
        </div>
        <div class="ld-field">
          <leave-type-dropdown
            v-model="filters.leaveType"
            :eligible-only="false"
            :empty-text="'All Leave Types'"
            @update:model-value="reload"
          />
        </div>
        <div class="ld-field">
          <oxd-input-field
            v-model="filters.location"
            type="select"
            :label="$t('general.location')"
            :options="locations"
            @update:model-value="reload"
          />
        </div>
        <div class="ld-field">
          <jobtitle-dropdown
            v-model="filters.jobTitle"
            @update:model-value="reload"
          />
        </div>
        <div class="ld-field ld-switch-cell">
          <label>Past Employees</label>
          <div class="ld-switch-wrap">
            <oxd-switch-input
              v-model="filters.includePastEmps"
              @update:model-value="reload"
            />
          </div>
        </div>
        <div class="ld-filter-actions">
          <button type="button" class="ld-btn --ghost" @click="resetFilters">
            Reset Filters
          </button>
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
            :disabled="filteredRecentLeaves.length === 0"
            @click="downloadRecentLeavesCsv"
          >
            <oxd-icon name="file-earmark-spreadsheet" />
            <span>Download Leave History CSV</span>
          </button>
        </div>
      </oxd-form>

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
            Recent &amp; Pending Leave Applications ({{
              filteredRecentLeaves.length
            }})
          </button>
        </div>
      </div>
    </div>

    <!-- Individual Employee Report Card (when employee row is selected) -->
    <div
      v-if="selectedEmployee"
      ref="individualReport"
      class="ld-card ld-ind-card"
    >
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
            <span v-if="getEmployeeStatus(selectedEmployee)">
              &middot; Status: {{ getEmployeeStatus(selectedEmployee) }}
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
        <div class="ld-ind-stat">
          <span>Not Approved</span>
          <strong>{{ formatNum(selectedEmployee.notApproved) }} Days</strong>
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
              <th>Not Approved</th>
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
              <td>{{ formatNum(lt.notApproved) }}</td>
              <td>
                <span v-if="lt.isLop" class="ld-lop-note">
                  Loss of Pay (No Limit)
                </span>
                <span v-else-if="lt.noEntitlementLimit">
                  No entitlement limit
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
            Click any employee row to inspect their individual leave breakdown.
            Used includes approved, taken, and pending days.
            <template v-if="leaveColumns.length > 0">
              <br />
              {{
                leaveColumns
                  .map((col) => `${col.code} = ${col.name}`)
                  .join(', ')
              }}
            </template>
          </p>
        </div>
      </div>

      <div v-if="isLoading" class="ld-loading">Loading Leave Dashboard...</div>
      <div v-else-if="filteredRows.length === 0" class="ld-empty">
        No employee leave records found for the selected filters.
      </div>
      <div v-else class="ld-table-wrap">
        <table class="ld-table --clickable --compact">
          <thead>
            <tr>
              <th rowspan="2">Employee</th>
              <th rowspan="2">Emp ID</th>
              <th rowspan="2">Employee Status</th>
              <th rowspan="2">Reporting Manager</th>
              <template v-if="leaveColumns.length > 0">
                <th class="ld-group-head" :colspan="leaveColumns.length">
                  Available
                </th>
                <th class="ld-group-head" :colspan="leaveColumns.length">
                  Used
                </th>
              </template>
              <th rowspan="2" class="ld-num">LOP</th>
              <th rowspan="2" class="ld-num">Approved</th>
              <th rowspan="2" class="ld-num">Not Approved</th>
              <th rowspan="2" class="ld-num">Pending Approval</th>
              <th rowspan="2" class="ld-num">Total Leaves</th>
              <th rowspan="2">Report</th>
            </tr>
            <tr>
              <template v-for="group in ['available', 'used']" :key="group">
                <th
                  v-for="(col, index) in leaveColumns"
                  :key="`${group}-${col.id}`"
                  class="ld-num"
                  :class="{'ld-group-start': index === 0}"
                  :title="col.name"
                >
                  {{ col.code }}
                </th>
              </template>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in filteredRows"
              :key="row.empNumber"
              :class="{
                '--selected': selectedEmployee?.empNumber === row.empNumber,
              }"
              @click="selectEmployee(row)"
            >
              <td>
                <div class="ld-emp-cell">
                  <strong>{{ row.name }}</strong>
                  <span v-if="row.jobTitle" class="ld-emp-meta">
                    {{ row.jobTitle }}
                  </span>
                </div>
              </td>
              <td class="ld-nowrap">{{ row.employeeId || '—' }}</td>
              <td>{{ getEmployeeStatus(row) || '—' }}</td>
              <td>{{ row.reportingManagers || '—' }}</td>
              <td
                v-for="(col, index) in leaveColumns"
                :key="`available-${col.id}`"
                class="ld-num"
                :class="{
                  'ld-group-start': index === 0,
                  '--negative': getTypeDays(row, col.id, 'balance') < 0,
                }"
              >
                {{ formatDays(getTypeDays(row, col.id, 'balance')) }}
              </td>
              <td
                v-for="(col, index) in leaveColumns"
                :key="`used-${col.id}`"
                class="ld-num"
                :class="{'ld-group-start': index === 0}"
              >
                {{ formatDays(getTypeDays(row, col.id, 'used')) }}
              </td>
              <td class="ld-num ld-group-start">
                <span v-if="row.lopDays > 0" class="ld-status-pill --rose">
                  {{ formatDays(row.lopDays) }}
                </span>
                <span v-else>0</span>
              </td>
              <td class="ld-num">
                {{ formatDays(row.approved + row.taken) }}
              </td>
              <td class="ld-num">{{ formatDays(row.notApproved) }}</td>
              <td class="ld-num">
                <span v-if="row.pending > 0" class="ld-status-pill --amber">
                  {{ formatDays(row.pending) }}
                </span>
                <span v-else>0</span>
              </td>
              <td class="ld-num">
                <strong>{{ formatDays(row.totalLeaves) }}</strong>
              </td>
              <td @click.stop>
                <button
                  type="button"
                  class="ld-view-link"
                  title="Individual Report"
                  @click="selectEmployee(row)"
                >
                  View Report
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
              <td>
                {{ isLopType(req.leaveTypeId) ? '—' : req.leaveBalance }}
              </td>
              <td>
                <span class="ld-status-pill" :class="getLeaveTone(req.status)">
                  {{ req.status }}
                </span>
              </td>
              <td class="ld-comment-cell">{{ req.comment || '—' }}</td>
              <td>
                <div class="ld-action-row">
                  <button
                    type="button"
                    class="ld-act-btn --view"
                    @click="viewLeaveRequest(req)"
                  >
                    Details
                  </button>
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
import {computed, nextTick, onBeforeMount, ref} from 'vue';
import {OxdIcon, OxdSwitchInput} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@/core/util/helper/navigation';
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
    // 'Leave List' links are redirected here with ?view=requests
    const activeSection = ref(
      new URLSearchParams(window.location.search).get('view') === 'requests'
        ? 'requests'
        : 'balances',
    );
    const individualReport = ref(null);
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

    // 2.00 => 2, 0.50 => 0.5
    const formatDays = (val) => String(Number(formatNum(val)));

    const getTypeDays = (row, leaveTypeId, field) =>
      (row.byType || []).find((lt) => lt.leaveTypeId === leaveTypeId)?.[
        field
      ] || 0;

    const getEmployeeStatus = (row) =>
      [row.employmentStatus, row.isPastEmployee ? 'Past Employee' : '']
        .filter(Boolean)
        .join(' - ');

    const selectEmployee = (row) => {
      selectedEmployee.value = row;
      nextTick(() => {
        individualReport.value?.scrollIntoView({
          behavior: 'smooth',
          block: 'nearest',
        });
      });
    };

    const viewLeaveRequest = (req) => {
      navigate('/leave/viewLeaveRequest/{id}', {id: req.id});
    };

    // Leave types shown under 'Available' and 'Used'. LOP has its own column
    const leaveColumns = computed(() => {
      const types = new Map();
      dashboardRows.value.forEach((row) => {
        (row.byType || []).forEach((lt) => {
          if (lt.isLop) return;
          const inUse = lt.allocated > 0 || lt.used > 0 || lt.balance !== 0;
          const type = types.get(lt.leaveTypeId);
          types.set(lt.leaveTypeId, {
            id: lt.leaveTypeId,
            name: lt.leaveTypeName,
            inUse: inUse || Boolean(type?.inUse),
          });
        });
      });
      const all = Array.from(types.values());
      const used = all.filter((type) => type.inUse);
      const getCode = (name) =>
        name
          .split(/[^A-Za-z0-9]+/)
          .filter(Boolean)
          .map((word) => word[0].toUpperCase())
          .join('');
      const priority = ['EL', 'SL'];
      const getOrder = (code) =>
        priority.includes(code) ? priority.indexOf(code) : priority.length;
      const columns = (used.length > 0 ? used : all).map((type) => ({
        ...type,
        code: getCode(type.name) || type.name,
      }));
      return columns
        .map((col) => ({
          ...col,
          // Use the full name if the short code is ambiguous
          code:
            columns.filter((other) => other.code === col.code).length > 1
              ? col.name
              : col.code,
        }))
        .sort((a, b) => getOrder(a.code) - getOrder(b.code));
    });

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

    const isLopType = (leaveTypeId) =>
      dashboardRows.value.some((row) =>
        (row.byType || []).some(
          (lt) => lt.leaveTypeId === leaveTypeId && lt.isLop,
        ),
      );

    const loadRecentLeaves = () => {
      isLeavesLoading.value = true;
      leavesHttp
        .getAll({
          limit: 0,
          fromDate: filters.value.leavePeriod?.startDate,
          toDate: filters.value.leavePeriod?.endDate,
          leaveTypeId: filters.value.leaveType?.id,
          includeEmployees: filters.value.includePastEmps
            ? 'currentAndPast'
            : 'onlyCurrent',
          statuses: selectedLeaveStatuses.value,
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
              leaveTypeId: item.leaveType?.id,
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
      let leaves = recentLeaves.value;
      if (filters.value.location || filters.value.jobTitle) {
        const empNumbers = dashboardRows.value.map((row) => row.empNumber);
        leaves = leaves.filter((r) => empNumbers.includes(r.empNumber));
      }
      if (!q) return leaves;
      return leaves.filter(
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
          'Employee',
          'Emp ID',
          'Employee Status',
          'Reporting Manager',
          'Job Title',
          'Location',
          ...leaveColumns.value.map((col) => `Available ${col.code}`),
          ...leaveColumns.value.map((col) => `Used ${col.code}`),
          'LOP',
          'Approved',
          'Not Approved',
          'Pending Approval',
          'Total Leaves',
        ],
        filteredRows.value.map((r) => [
          r.name,
          r.employeeId,
          getEmployeeStatus(r),
          r.reportingManagers,
          r.jobTitle,
          r.location,
          ...leaveColumns.value.map((col) =>
            formatDays(getTypeDays(r, col.id, 'balance')),
          ),
          ...leaveColumns.value.map((col) =>
            formatDays(getTypeDays(r, col.id, 'used')),
          ),
          formatDays(r.lopDays),
          formatDays(r.approved + r.taken),
          formatDays(r.notApproved),
          formatDays(r.pending),
          formatDays(r.totalLeaves),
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
          'Not Approved',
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
          formatNum(lt.notApproved),
          lt.isLop
            ? 'Unlimited (LOP)'
            : lt.noEntitlementLimit
            ? 'No limit'
            : formatNum(lt.balance),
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
          isLopType(r.leaveTypeId) ? 'N/A' : r.leaveBalance,
          r.status,
          r.comment,
        ]),
      );
    };

    const reload = () => {
      loadDashboardData();
      loadRecentLeaves();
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
      isLopType,
      formatDays,
      getTypeDays,
      getEmployeeStatus,
      leaveColumns,
      individualReport,
      selectEmployee,
      viewLeaveRequest,
      reload,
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

  :deep(.oxd-icon) {
    color: #ffffff;
  }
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

.ld-filter-actions {
  grid-column: 2 / -1;
  align-self: end;
  justify-content: flex-end;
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

    :deep(.oxd-icon) {
      color: #ffffff;
    }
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
  height: 45px;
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

  .ld-num {
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;

    &.--negative {
      color: #dc2626;
      font-weight: 600;
    }
  }

  .ld-nowrap {
    white-space: nowrap;
  }

  .ld-group-head {
    text-align: center;
    border-left: 1px solid #e2e8f0;
  }

  .ld-group-start {
    border-left: 1px solid #e2e8f0;
  }

  &.--compact {
    th,
    td {
      padding: 0.6rem 0.55rem;
    }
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
  white-space: nowrap;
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

  &.--view {
    background: #e0f2fe;
    color: #0369a1;
  }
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

@media (max-width: 720px) {
  .ld-filter-actions {
    grid-column: 1 / -1;
    justify-content: flex-start;
  }
}
</style>
