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
  <div class="orangehrm-dashboard-page">
    <!-- Executive Header Row -->
    <div class="dash-page-header">
      <div>
        <h2 class="dash-page-title">
          {{ isAdminMonitor ? 'Operations Overview' : 'My Workspace' }}
        </h2>
        <p class="dash-page-sub">
          {{ currentDateLabel }} &middot; {{ dayContextLabel }}
        </p>
      </div>

      <div class="dash-page-actions">
        <button
          v-if="isAdminMonitor || canAccessLeave"
          type="button"
          class="dash-action-btn"
          @click="
            goTo(
              isAdminMonitor
                ? '/leave/viewLeaveBalanceReport'
                : '/leave/applyLeave',
            )
          "
        >
          {{ isAdminMonitor ? 'Leave Dashboard' : 'Apply Leave' }}
        </button>
        <button
          v-if="isAdminMonitor || canAccessPunch"
          type="button"
          class="dash-action-btn"
          @click="
            goTo(
              isAdminMonitor
                ? '/time/viewEmployeeTimesheet'
                : '/attendance/punchIn',
            )
          "
        >
          {{ isAdminMonitor ? 'Time sheet' : 'Punch In / Out' }}
        </button>
        <button
          v-if="isAdminMonitor || canAccessDocuments"
          type="button"
          class="dash-action-btn"
          @click="
            goTo(
              isAdminMonitor || canAccessAdminDocuments
                ? '/documents/viewDocuments'
                : '/documents/myDocuments',
            )
          "
        >
          {{
            isAdminMonitor || canAccessAdminDocuments
              ? 'Documents'
              : 'My Documents'
          }}
        </button>
        <button
          v-if="!isAdminMonitor && canAccessAdmin"
          type="button"
          class="dash-action-btn"
          @click="goTo(adminDefaultPath)"
        >
          Admin &amp; Config
        </button>
        <button
          v-if="!isAdminMonitor && canAccessPim"
          type="button"
          class="dash-action-btn"
          @click="goTo(pimDefaultPath)"
        >
          Employee Details
        </button>
        <button
          type="button"
          class="dash-action-btn --refresh"
          :disabled="isSummaryLoading"
          @click="refreshDashboard"
        >
          <oxd-icon
            name="arrow-clockwise"
            class="dash-refresh-icon"
            :class="{'--spin': isSummaryLoading}"
          />
          <span>Refresh</span>
        </button>
      </div>
    </div>

    <!-- 3 Executive Summary Cards (Leave · Punch · Documents) -->
    <div
      v-if="
        isAdminMonitor || canAccessLeave || canAccessPunch || canAccessDocuments
      "
      class="dash-kpi-grid"
    >
      <!-- 1. Leave Alerts -->
      <div
        v-if="isAdminMonitor || canAccessLeave"
        class="dash-kpi-card"
        @click="
          goTo(
            isAdminMonitor
              ? '/leave/viewLeaveBalanceReport'
              : empSummary.teamLeavesPending > 0
              ? '/leave/viewLeaveList'
              : '/leave/myLeaveList',
          )
        "
      >
        <div class="dash-kpi-top">
          <span class="dash-kpi-label">Leave Approvals</span>
          <span
            class="dash-kpi-badge"
            :class="leaveAlertCount > 0 ? '--warn' : '--ok'"
          >
            <span class="dash-kpi-dot"></span>
            {{
              leaveAlertCount > 0 ? `${leaveAlertCount} Pending` : 'All Clear'
            }}
          </span>
        </div>
        <p class="dash-kpi-value">
          <template v-if="isAdminMonitor">
            {{ leaveAlertCount }}
            <span class="dash-kpi-unit">
              {{ leaveAlertCount === 1 ? 'request' : 'requests' }}
            </span>
          </template>
          <template v-else-if="empSummary.teamLeavesPending > 0">
            {{ empSummary.teamLeavesPending }}
            <span class="dash-kpi-unit">team to approve</span>
          </template>
          <template v-else>
            {{ empSummary.myPendingLeaves }}
            <span class="dash-kpi-unit">pending</span>
          </template>
        </p>
        <p class="dash-kpi-meta">{{ leaveAlertSubtitle }}</p>
      </div>

      <!-- 2. Punch Alerts -->
      <div
        v-if="isAdminMonitor || canAccessPunch"
        class="dash-kpi-card"
        @click="
          goTo(
            isAdminMonitor
              ? '/attendance/viewAttendanceRecord'
              : '/attendance/punchIn',
          )
        "
      >
        <div class="dash-kpi-top">
          <span class="dash-kpi-label">Today's Attendance</span>
          <span
            class="dash-kpi-badge"
            :class="punchNeedsAttention ? '--danger' : '--ok'"
          >
            <span class="dash-kpi-dot"></span>
            <template v-if="isAdminMonitor">
              {{
                adminSummary.notPunchedCount > 0
                  ? `${adminSummary.notPunchedCount} Missing`
                  : 'All Punched'
              }}
            </template>
            <template v-else>
              {{ empSummary.needsPunchIn ? 'Not Punched' : 'Recorded' }}
            </template>
          </span>
        </div>
        <p class="dash-kpi-value">
          <template v-if="isAdminMonitor">
            {{ adminSummary.punchedInCount }}
            <span class="dash-kpi-unit">
              punched in &middot; {{ adminSummary.notPunchedCount }} missing
            </span>
          </template>
          <template v-else>
            {{
              empSummary.needsPunchIn
                ? 'Punch In Required'
                : empSummary.punchState === 'PUNCHED IN'
                ? 'Punched In'
                : 'Punched Out'
            }}
          </template>
        </p>
        <p class="dash-kpi-meta">{{ punchAlertSubtitle }}</p>
      </div>

      <!-- 3. Document Alerts -->
      <div
        v-if="isAdminMonitor || canAccessDocuments"
        class="dash-kpi-card"
        @click="
          goTo(
            isAdminMonitor
              ? '/documents/viewDocuments'
              : '/documents/myDocuments',
          )
        "
      >
        <div class="dash-kpi-top">
          <span class="dash-kpi-label">Document Acceptance</span>
          <span
            class="dash-kpi-badge"
            :class="docAlertCount > 0 ? '--info' : '--ok'"
          >
            <span class="dash-kpi-dot"></span>
            {{
              docAlertCount > 0 ? `${docAlertCount} Pending` : 'All Accepted'
            }}
          </span>
        </div>
        <p class="dash-kpi-value">
          <template v-if="isAdminMonitor">
            {{ docAlertCount }}
            <span class="dash-kpi-unit">
              {{ docAlertCount === 1 ? 'document' : 'documents' }}
            </span>
          </template>
          <template v-else>
            {{ docAlertCount }}
            <span class="dash-kpi-unit">pending review</span>
          </template>
        </p>
        <p class="dash-kpi-meta">{{ docAlertSubtitle }}</p>
      </div>
    </div>

    <!-- Admin Dashboard Grid -->
    <template v-if="isAdminMonitor">
      <div class="orangehrm-dashboard-row --three-col">
        <div class="orangehrm-dashboard-widget">
          <leave-overview-widget
            :key="`admin-leave-${refreshCounter}`"
            :is-admin="true"
          />
        </div>
        <div class="orangehrm-dashboard-widget">
          <admin-attendance-monitor-widget
            :key="`admin-punch-${refreshCounter}`"
          />
        </div>
        <div class="orangehrm-dashboard-widget">
          <pending-documents-widget
            :key="`admin-docs-${refreshCounter}`"
            :is-admin="true"
          />
        </div>
      </div>

      <div class="orangehrm-dashboard-row --two-col">
        <div class="orangehrm-dashboard-widget">
          <admin-attendance-chart-widget
            :key="`admin-att-chart-${refreshCounter}`"
          />
        </div>
        <div class="orangehrm-dashboard-widget">
          <document-overview-chart-widget
            :key="`admin-doc-chart-${refreshCounter}`"
          />
        </div>
      </div>
    </template>

    <!-- Employee Leave Count & Reporting Manager Summary -->
    <employee-leave-overview-card
      v-if="!isAdminMonitor && employeeOverview"
      :overview="employeeOverview"
    />

    <!-- Employee Dashboard Grid -->
    <div
      v-else-if="canAccessLeave || canAccessPunch || canAccessDocuments"
      class="orangehrm-dashboard-row --three-col"
    >
      <div
        v-if="$can.read('dashboard_leave_widget') && canAccessLeave"
        class="orangehrm-dashboard-widget"
      >
        <leave-overview-widget
          :key="`emp-leave-${refreshCounter}`"
          :is-admin="false"
        />
      </div>
      <div
        v-if="$can.read('dashboard_time_widget') && canAccessPunch"
        class="orangehrm-dashboard-widget"
      >
        <employee-attendance-widget :key="`emp-punch-${refreshCounter}`" />
      </div>
      <div v-if="canAccessDocuments" class="orangehrm-dashboard-widget">
        <pending-documents-widget
          :key="`emp-docs-${refreshCounter}`"
          :is-admin="canAccessAdminDocuments && !canAccessMyDocuments"
        />
      </div>
    </div>

    <!-- Scoped Role Workspace Card (when Leave/Punch/Docs are disabled) -->
    <div v-else class="dash-kpi-grid">
      <div
        v-if="canAccessAdmin"
        class="dash-kpi-card"
        @click="goTo(adminDefaultPath)"
      >
        <div class="dash-kpi-top">
          <span class="dash-kpi-label">Admin Module</span>
          <span class="dash-kpi-badge --info">
            <span class="dash-kpi-dot"></span>
            Enabled
          </span>
        </div>
        <p class="dash-kpi-value">Admin Workspace</p>
        <p class="dash-kpi-meta">
          Open Admin pages permitted for your assigned role
        </p>
      </div>
      <div
        v-if="canAccessPim"
        class="dash-kpi-card"
        @click="goTo(pimDefaultPath)"
      >
        <div class="dash-kpi-top">
          <span class="dash-kpi-label">Employee Details</span>
          <span class="dash-kpi-badge --info">
            <span class="dash-kpi-dot"></span>
            Enabled
          </span>
        </div>
        <p class="dash-kpi-value">Directory</p>
        <p class="dash-kpi-meta">
          View and manage employee records permitted for your role
        </p>
      </div>
    </div>
  </div>
</template>

<script>
import {computed, ref} from 'vue';
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import {fetchAdminAttendanceMonitor} from '@/core/util/services/attendance-monitor.service';
import LeaveOverviewWidget from '@/orangehrmDashboardPlugin/components/LeaveOverviewWidget.vue';
import EmployeeAttendanceWidget from '@/orangehrmDashboardPlugin/components/EmployeeAttendanceWidget.vue';
import AdminAttendanceMonitorWidget from '@/orangehrmDashboardPlugin/components/AdminAttendanceMonitorWidget.vue';
import PendingDocumentsWidget from '@/orangehrmDashboardPlugin/components/PendingDocumentsWidget.vue';
import AdminAttendanceChartWidget from '@/orangehrmDashboardPlugin/components/AdminAttendanceChartWidget.vue';
import DocumentOverviewChartWidget from '@/orangehrmDashboardPlugin/components/DocumentOverviewChartWidget.vue';
import EmployeeLeaveOverviewCard from '@/orangehrmLeavePlugin/components/EmployeeLeaveOverviewCard.vue';

export default {
  components: {
    'oxd-icon': OxdIcon,
    'leave-overview-widget': LeaveOverviewWidget,
    'employee-attendance-widget': EmployeeAttendanceWidget,
    'admin-attendance-monitor-widget': AdminAttendanceMonitorWidget,
    'pending-documents-widget': PendingDocumentsWidget,
    'admin-attendance-chart-widget': AdminAttendanceChartWidget,
    'document-overview-chart-widget': DocumentOverviewChartWidget,
    'employee-leave-overview-card': EmployeeLeaveOverviewCard,
  },
  props: {
    canAccessLeave: {
      type: Boolean,
      default: false,
    },
    canAccessPunch: {
      type: Boolean,
      default: false,
    },
    canAccessDocuments: {
      type: Boolean,
      default: false,
    },
    canAccessMyDocuments: {
      type: Boolean,
      default: false,
    },
    canAccessAdminDocuments: {
      type: Boolean,
      default: false,
    },
    canAccessAdmin: {
      type: Boolean,
      default: false,
    },
    canAccessPim: {
      type: Boolean,
      default: false,
    },
    adminDefaultPath: {
      type: String,
      default: '/admin/viewSystemUsers',
    },
    employeeOverview: {
      type: Object,
      default: null,
    },
    pimDefaultPath: {
      type: String,
      default: '/pim/viewEmployeeList',
    },
  },
  setup(props) {
    const isSummaryLoading = ref(false);
    const adminSummary = ref({
      currentDate: '',
      dayContext: 'Working Day',
      punchedInCount: 0,
      punchedOutCount: 0,
      notPunchedCount: 0,
      leavePendingCount: 0,
      latestPendingLeaveText: 'No pending leave approvals',
      docsPendingCount: 0,
      latestPendingDocText: 'All company documents accepted',
    });

    const empSummary = ref({
      myPendingLeaves: 0,
      teamLeavesPending: 0,
      latestLeaveText: 'No recent leave requests',
      needsPunchIn: false,
      punchState: null,
      lastPunchText: 'Click to record punch',
      docsPendingCount: 0,
      latestDocText: 'No pending documents',
    });

    const getLocalYmd = () => {
      const now = new Date();
      const y = now.getFullYear();
      const m = String(now.getMonth() + 1).padStart(2, '0');
      const d = String(now.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    };

    const getLocalHm = () => {
      const now = new Date();
      const hh = String(now.getHours()).padStart(2, '0');
      const mm = String(now.getMinutes()).padStart(2, '0');
      return `${hh}:${mm}`;
    };

    const loadAdminSummary = (force = false) => {
      isSummaryLoading.value = true;
      fetchAdminAttendanceMonitor(force)
        .then((payload) => {
          if (!payload) return;
          const pendingLeaves = payload.leaveSummary?.pendingLeaves || [];
          const pendingDocs = payload.documentsSummary?.pendingDocuments || [];
          adminSummary.value = {
            currentDate: payload.currentDate || getLocalYmd(),
            dayContext: payload.dayContext || 'Working Day',
            punchedInCount: payload.summary?.punchedInCount || 0,
            punchedOutCount: payload.summary?.punchedOutCount || 0,
            notPunchedCount: payload.summary?.notPunchedCount || 0,
            leavePendingCount: payload.leaveSummary?.pendingApprovalCount || 0,
            latestPendingLeaveText:
              pendingLeaves.length > 0
                ? `${pendingLeaves[0].employeeName} · ${pendingLeaves[0].leaveType} (${pendingLeaves[0].fromDate})`
                : 'No pending leave approvals',
            docsPendingCount:
              payload.documentsSummary?.documentsWithPending || 0,
            latestPendingDocText:
              pendingDocs.length > 0
                ? `${pendingDocs[0].title} (${pendingDocs[0].pendingCount} employees pending)`
                : 'All company documents accepted',
          };
        })
        .finally(() => {
          isSummaryLoading.value = false;
        });
    };

    const loadEmployeeSummary = () => {
      const tasks = [];
      const docHttp = new APIService(
        window.appGlobal.baseUrl,
        '/api/v2/documents/my-documents',
      );
      const punchHttp = new APIService(
        window.appGlobal.baseUrl,
        '/api/v2/dashboard/employees/time-at-work',
      );
      const leaveHttp = new APIService(
        window.appGlobal.baseUrl,
        '/api/v2/leave/leave-requests',
      );
      const actionHttp = new APIService(
        window.appGlobal.baseUrl,
        '/api/v2/dashboard/employees/action-summary',
      );
      const tzOffset = (new Date().getTimezoneOffset() / 60) * -1;

      if (props.canAccessMyDocuments) {
        tasks.push(
          docHttp.getAll().then(({data}) => {
            const pending = (data.data || []).filter(
              (d) => d.status === 'PENDING',
            );
            empSummary.value.docsPendingCount = pending.length;
            empSummary.value.latestDocText =
              pending.length > 0
                ? `${pending[0].title} requires your Approve / Reject`
                : 'No pending documents awaiting action';
          }),
        );
      }

      if (props.canAccessPunch) {
        tasks.push(
          punchHttp
            .getAll({
              timezoneOffset: tzOffset,
              currentDate: getLocalYmd(),
              currentTime: getLocalHm(),
            })
            .then(({data}) => {
              const meta = data.meta || {};
              const last = meta.lastAction || {};
              const curDay = meta.currentDay?.totalTime || {};
              const mins = (curDay.hours || 0) * 60 + (curDay.minutes || 0);
              const isTodayPunch = last.userDate === getLocalYmd() || mins > 0;
              empSummary.value.punchState = last.state || null;
              empSummary.value.needsPunchIn =
                last.state !== 'PUNCHED IN' && !isTodayPunch;
              empSummary.value.lastPunchText =
                last.userDate && last.userTime
                  ? `Last action: ${last.userDate} ${last.userTime}`
                  : 'Click to open Punch In / Out';
            }),
        );
      }

      if (props.canAccessLeave) {
        tasks.push(
          leaveHttp.getAll({limit: 4, sortOrder: 'DESC'}).then(({data}) => {
            const list = data.data || [];
            const pending = list.filter((r) =>
              String(r?.leaveBreakdown?.[0]?.name || '')
                .toLowerCase()
                .includes('pending'),
            );
            empSummary.value.myPendingLeaves = pending.length;
            if (list.length > 0) {
              const first = list[0];
              const status = first?.leaveBreakdown?.[0]?.name || 'Leave';
              empSummary.value.latestLeaveText = `${
                first.leaveType?.name || 'Leave'
              } · ${first.dates?.fromDate || ''} (${status})`;
            }
          }),
          actionHttp.getAll().then(({data}) => {
            const groups = data.data || [];
            const leaveGroup = groups.find(
              (g) =>
                g.id === 1 ||
                (typeof g.group === 'string' &&
                  g.group.toLowerCase().includes('leave')),
            );
            empSummary.value.teamLeavesPending =
              leaveGroup?.pendingActionCount || 0;
          }),
        );
      }

      if (tasks.length === 0) {
        return;
      }

      isSummaryLoading.value = true;
      Promise.allSettled(tasks).finally(() => {
        isSummaryLoading.value = false;
      });
    };

    const goTo = (path) => {
      navigate(path);
    };

    return {
      isSummaryLoading,
      adminSummary,
      empSummary,
      getLocalYmd,
      loadAdminSummary,
      loadEmployeeSummary,
      goTo,
      todayYmd: computed(() => getLocalYmd()),
    };
  },
  data() {
    return {
      refreshCounter: 0,
    };
  },
  computed: {
    isAdminMonitor() {
      return this.$can.read('dashboard_admin_attendance_monitor');
    },
    currentDateLabel() {
      return this.adminSummary.currentDate || this.todayYmd;
    },
    dayContextLabel() {
      if (this.isAdminMonitor) {
        return this.adminSummary.dayContext;
      }
      return this.canAccessLeave ||
        this.canAccessPunch ||
        this.canAccessDocuments
        ? 'Employee Self Service'
        : 'Authorized Role Workspace';
    },
    leaveAlertCount() {
      return this.isAdminMonitor
        ? this.adminSummary.leavePendingCount
        : this.empSummary.teamLeavesPending + this.empSummary.myPendingLeaves;
    },
    leaveAlertSubtitle() {
      return this.isAdminMonitor
        ? this.adminSummary.latestPendingLeaveText
        : this.empSummary.latestLeaveText;
    },
    punchNeedsAttention() {
      return this.isAdminMonitor
        ? this.adminSummary.notPunchedCount > 0
        : this.empSummary.needsPunchIn;
    },
    punchAlertSubtitle() {
      return this.isAdminMonitor
        ? `${this.adminSummary.punchedOutCount} completed shift today`
        : this.empSummary.lastPunchText;
    },
    docAlertCount() {
      return this.isAdminMonitor
        ? this.adminSummary.docsPendingCount
        : this.empSummary.docsPendingCount;
    },
    docAlertSubtitle() {
      return this.isAdminMonitor
        ? this.adminSummary.latestPendingDocText
        : this.empSummary.latestDocText;
    },
  },
  mounted() {
    const http = new APIService(window.appGlobal.baseUrl, '/events/push');
    http.create();
    if (this.isAdminMonitor) {
      this.loadAdminSummary();
    } else {
      this.loadEmployeeSummary();
    }
  },
  methods: {
    refreshDashboard() {
      this.refreshCounter += 1;
      if (this.isAdminMonitor) {
        this.loadAdminSummary(true);
      } else {
        this.loadEmployeeSummary();
      }
    },
  },
};
</script>

<style lang="scss" scoped>
.orangehrm-dashboard-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1.1rem;
}

.dash-page-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.15rem 0.1rem;
}

.dash-page-title {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 700;
  color: #0f172a;
  letter-spacing: -0.02em;
}

.dash-page-sub {
  margin: 0.15rem 0 0 0;
  font-size: 0.78rem;
  color: #64748b;
}

.dash-page-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.45rem;
}

.dash-action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.42rem 0.85rem;
  border-radius: 0.5rem;
  border: 1px solid #e2e8f0;
  background-color: #ffffff;
  color: #334155;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  transition: all 0.15s ease;

  &:hover {
    background-color: #f8fafc;
    border-color: #cbd5e1;
    color: #0284c7;
  }

  &.--refresh {
    color: #0284c7;
    border-color: #bae6fd;
    background-color: #f0f9ff;

    &:hover {
      background-color: #e0f2fe;
    }
  }
}

.dash-refresh-icon {
  font-size: 0.78rem;
  &.--spin {
    animation: dash-spin 0.8s linear infinite;
  }
}
@keyframes dash-spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.dash-kpi-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.1rem;

  @media (max-width: 960px) {
    grid-template-columns: 1fr;
  }
}

.dash-kpi-card {
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  padding: 1rem 1.15rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  cursor: pointer;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;

  &:hover {
    border-color: #7dd3fc;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.08);
  }
}

.dash-kpi-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.dash-kpi-label {
  font-size: 0.72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}

.dash-kpi-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.16rem 0.55rem;
  border-radius: 999px;
  white-space: nowrap;

  &.--warn {
    background-color: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
    .dash-kpi-dot {
      background-color: #f59e0b;
    }
  }
  &.--danger {
    background-color: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    .dash-kpi-dot {
      background-color: #ef4444;
    }
  }
  &.--info {
    background-color: #f0f9ff;
    color: #0369a1;
    border: 1px solid #bae6fd;
    .dash-kpi-dot {
      background-color: #0ea5e9;
    }
  }
  &.--ok {
    background-color: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;
    .dash-kpi-dot {
      background-color: #10b981;
    }
  }
}

.dash-kpi-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.dash-kpi-value {
  margin: 0.45rem 0 0 0;
  font-size: 1.35rem;
  font-weight: 700;
  color: #0f172a;
  letter-spacing: -0.02em;
  font-variant-numeric: tabular-nums;
}

.dash-kpi-unit {
  font-size: 0.82rem;
  font-weight: 500;
  color: #64748b;
  margin-left: 0.15rem;
}

.dash-kpi-meta {
  margin: 0.25rem 0 0 0;
  font-size: 0.74rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.orangehrm-dashboard-row {
  display: grid;
  gap: 1.1rem;
  width: 100%;

  &.--two-col {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  &.--three-col {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  @media (max-width: 1100px) {
    &.--three-col {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 768px) {
    &.--two-col,
    &.--three-col {
      grid-template-columns: 1fr;
    }
  }
}

.orangehrm-dashboard-widget {
  min-width: 0;
}
</style>
