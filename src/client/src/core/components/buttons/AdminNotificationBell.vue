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
  <div ref="bellRef" class="admin-bell-wrapper">
    <button
      type="button"
      class="admin-bell-button"
      title="Leave, Punch &amp; Document Alerts"
      @click="togglePopover"
    >
      <oxd-icon name="bell-fill" class="admin-bell-icon" />
      <span v-if="alertBadgeCount > 0" class="admin-bell-badge">
        {{ alertBadgeCount }}
      </span>
    </button>

    <div v-if="isOpen" class="admin-bell-popover">
      <div class="admin-bell-header">
        <div>
          <p class="admin-bell-title">Notifications</p>
          <p class="admin-bell-sub">
            {{ monitor.currentDate || 'Today' }} &middot;
            {{ monitor.dayContext || 'Working Day' }}
          </p>
        </div>
        <button
          type="button"
          class="admin-bell-refresh"
          :disabled="isRefreshing"
          title="Refresh alerts"
          @click="fetchMonitor(true)"
        >
          <oxd-icon
            name="arrow-clockwise"
            class="admin-bell-refresh-icon"
            :class="{'--spin': isRefreshing}"
          />
          <span>Refresh</span>
        </button>
      </div>

      <div class="admin-bell-tabs">
        <button
          type="button"
          class="admin-bell-tab"
          :class="{'--active': activeTab === 'all'}"
          @click="activeTab = 'all'"
        >
          <span>All</span>
          <span class="admin-bell-tab-count">{{ alertBadgeCount }}</span>
        </button>
        <button
          type="button"
          class="admin-bell-tab"
          :class="{'--active': activeTab === 'leave'}"
          @click="activeTab = 'leave'"
        >
          <span>Leave</span>
          <span class="admin-bell-tab-count">{{ leavePendingCount }}</span>
        </button>
        <button
          type="button"
          class="admin-bell-tab"
          :class="{'--active': activeTab === 'punch'}"
          @click="activeTab = 'punch'"
        >
          <span>Punch</span>
          <span class="admin-bell-tab-count">{{ punchAlertCount }}</span>
        </button>
        <button
          type="button"
          class="admin-bell-tab"
          :class="{'--active': activeTab === 'docs'}"
          @click="activeTab = 'docs'"
        >
          <span>Docs</span>
          <span class="admin-bell-tab-count">{{ docsPendingCount }}</span>
        </button>
      </div>

      <div class="admin-bell-body">
        <!-- 1. Leave Approval Alerts -->
        <div
          v-if="showLeaveSection && leavePendingCount > 0"
          class="admin-bell-section"
        >
          <div class="admin-bell-section-head">
            <span class="admin-bell-section-title">
              Leave Pending Approval ({{ leavePendingCount }})
            </span>
            <a
              href="/web/index.php/leave/viewLeaveList"
              class="admin-bell-sec-action"
              @click.prevent="goTo('/leave/viewLeaveList')"
            >
              View all
            </a>
          </div>
          <div
            v-for="leave in pendingLeaves"
            :key="`leave-${leave.id}`"
            class="admin-bell-row --clickable"
            @click="goTo(`/leave/viewLeaveRequest/${leave.id}`)"
          >
            <span class="admin-bell-avatar">
              {{ getInitials(leave.employeeName) }}
            </span>
            <div class="admin-bell-row-info">
              <p class="admin-bell-emp">{{ leave.employeeName }}</p>
              <p class="admin-bell-meta">
                {{ leave.leaveType }} &middot;
                {{
                  leave.fromDate === leave.toDate
                    ? leave.fromDate
                    : `${leave.fromDate} → ${leave.toDate}`
                }}
              </p>
            </div>
            <span class="admin-bell-pill --warn">
              {{ Number(leave.noOfDays).toFixed(1) }}d &middot; Review
            </span>
          </div>
        </div>
        <div v-else-if="activeTab === 'leave'" class="admin-bell-empty">
          No pending leave approvals right now.
        </div>

        <!-- 2. Punch Alerts -->
        <div v-if="showPunchSection" class="admin-bell-section">
          <div
            v-if="monitor.notPunchedEmployees.length > 0"
            class="admin-bell-subblock"
          >
            <div class="admin-bell-section-head">
              <span class="admin-bell-section-title">
                Not Punched In Today ({{ monitor.notPunchedEmployees.length }})
              </span>
              <a
                href="/web/index.php/attendance/viewAttendanceRecord"
                class="admin-bell-sec-action"
                @click.prevent="goTo('/attendance/viewAttendanceRecord')"
              >
                Records
              </a>
            </div>
            <div
              v-for="emp in monitor.notPunchedEmployees"
              :key="`np-${emp.empNumber}`"
              class="admin-bell-row"
            >
              <span class="admin-bell-avatar --danger">
                {{ getInitials(emp.employeeName) }}
              </span>
              <div class="admin-bell-row-info">
                <p class="admin-bell-emp">{{ emp.employeeName }}</p>
                <p class="admin-bell-meta">Missing today's punch-in</p>
              </div>
              <span class="admin-bell-pill" :class="`--${emp.alertLevel}`">
                {{ emp.reason }}
              </span>
            </div>
          </div>

          <div
            v-if="monitor.punchedInEmployees.length > 0"
            class="admin-bell-subblock"
          >
            <div class="admin-bell-section-head">
              <span class="admin-bell-section-title">
                Currently Punched In ({{ monitor.punchedInEmployees.length }})
              </span>
            </div>
            <div
              v-for="emp in monitor.punchedInEmployees"
              :key="`pi-${emp.empNumber}`"
              class="admin-bell-row"
            >
              <span class="admin-bell-avatar --live">
                {{ getInitials(emp.employeeName) }}
              </span>
              <div class="admin-bell-row-info">
                <p class="admin-bell-emp">{{ emp.employeeName }}</p>
                <p class="admin-bell-meta">In at {{ emp.punchInTime }}</p>
              </div>
              <span class="admin-bell-timer">
                {{ formatHms(emp.totalSecondsToday + tickOffset) }}
              </span>
            </div>
          </div>

          <div
            v-if="
              activeTab === 'punch' &&
              monitor.notPunchedEmployees.length === 0 &&
              monitor.punchedInEmployees.length === 0
            "
            class="admin-bell-empty"
          >
            No punch alerts right now.
          </div>
        </div>

        <!-- 3. Document Approval Alerts -->
        <div
          v-if="showDocsSection && docsPendingCount > 0"
          class="admin-bell-section"
        >
          <div class="admin-bell-section-head">
            <span class="admin-bell-section-title">
              Pending Documents ({{ docsPendingCount }})
            </span>
            <a
              href="/web/index.php/documents/viewDocuments"
              class="admin-bell-sec-action"
              @click.prevent="goTo('/documents/viewDocuments')"
            >
              View all
            </a>
          </div>
          <div
            v-for="doc in pendingDocuments"
            :key="`doc-${doc.id}`"
            class="admin-bell-row --clickable"
            @click="goTo(`/documents/viewDocument/id/${doc.id}`)"
          >
            <span class="admin-bell-avatar --info">
              <oxd-icon name="file-earmark-text" />
            </span>
            <div class="admin-bell-row-info">
              <p class="admin-bell-emp">{{ doc.title }}</p>
              <p class="admin-bell-meta">Awaiting employee approval</p>
            </div>
            <span class="admin-bell-pill --info">
              {{ doc.pendingCount }} pending
            </span>
          </div>
        </div>
        <div v-else-if="activeTab === 'docs'" class="admin-bell-empty">
          All employee documents are approved.
        </div>

        <div
          v-if="
            activeTab === 'all' &&
            leavePendingCount === 0 &&
            monitor.notPunchedEmployees.length === 0 &&
            monitor.punchedInEmployees.length === 0 &&
            docsPendingCount === 0
          "
          class="admin-bell-empty"
        >
          All caught up — no alerts right now.
        </div>
      </div>

      <div class="admin-bell-footer">
        <button
          type="button"
          class="admin-bell-foot-btn"
          @click="goTo('/leave/viewLeaveBalanceReport')"
        >
          Leave Dashboard
        </button>
        <button
          type="button"
          class="admin-bell-foot-btn"
          @click="goTo('/attendance/viewAttendanceRecord')"
        >
          Attendance
        </button>
        <button
          type="button"
          class="admin-bell-foot-btn"
          @click="goTo('/documents/viewDocuments')"
        >
          Documents
        </button>
        <button
          type="button"
          class="admin-bell-foot-btn"
          @click="goTo('/dashboard/index')"
        >
          Dashboard
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import {computed, onBeforeUnmount, onMounted, ref} from 'vue';
import {OxdIcon} from '@ohrm/oxd';
import {fetchAdminAttendanceMonitor} from '@/core/util/services/attendance-monitor.service';
import {navigate} from '@ohrm/core/util/helper/navigation';

export default {
  name: 'AdminNotificationBell',
  components: {
    'oxd-icon': OxdIcon,
  },
  setup() {
    const bellRef = ref(null);
    const isOpen = ref(false);
    const isRefreshing = ref(false);
    const activeTab = ref('all');
    const tickOffset = ref(0);
    const monitor = ref({
      currentDate: '',
      dayContext: '',
      isWorkingDay: true,
      summary: {
        totalEmployees: 0,
        punchedInCount: 0,
        punchedOutCount: 0,
        notPunchedCount: 0,
        workingDayMissingCount: 0,
      },
      punchedInEmployees: [],
      punchedOutEmployees: [],
      notPunchedEmployees: [],
      documentsSummary: {
        totalDocuments: 0,
        documentsWithPending: 0,
        pendingDocuments: [],
      },
      leaveSummary: {
        pendingApprovalCount: 0,
        pendingLeaves: [],
      },
    });

    const fetchMonitor = (force = false) => {
      isRefreshing.value = true;
      fetchAdminAttendanceMonitor(force)
        .then((payload) => {
          if (payload) {
            monitor.value = payload;
            tickOffset.value = 0;
          }
        })
        .catch(() => {
          // Silently ignore transient network/auth errors in header widget
        })
        .finally(() => {
          isRefreshing.value = false;
        });
    };

    const pendingLeaves = computed(
      () => monitor.value.leaveSummary?.pendingLeaves || [],
    );
    const pendingDocuments = computed(
      () => monitor.value.documentsSummary?.pendingDocuments || [],
    );
    const leavePendingCount = computed(
      () => monitor.value.leaveSummary?.pendingApprovalCount || 0,
    );
    const punchAlertCount = computed(
      () => monitor.value.summary?.notPunchedCount || 0,
    );
    const docsPendingCount = computed(
      () => monitor.value.documentsSummary?.documentsWithPending || 0,
    );

    const alertBadgeCount = computed(
      () =>
        leavePendingCount.value +
        punchAlertCount.value +
        docsPendingCount.value,
    );

    const showLeaveSection = computed(
      () => activeTab.value === 'all' || activeTab.value === 'leave',
    );
    const showPunchSection = computed(
      () => activeTab.value === 'all' || activeTab.value === 'punch',
    );
    const showDocsSection = computed(
      () => activeTab.value === 'all' || activeTab.value === 'docs',
    );

    const getInitials = (name) => {
      if (!name) return '?';
      const parts = String(name).trim().split(/\s+/);
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
      return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    };

    const formatHms = (totalSecs) => {
      const s = Math.max(0, Math.floor(totalSecs));
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      const sec = s % 60;
      return `${String(h).padStart(2, '0')}:${String(m).padStart(
        2,
        '0',
      )}:${String(sec).padStart(2, '0')}`;
    };

    const togglePopover = () => {
      isOpen.value = !isOpen.value;
      if (isOpen.value) {
        fetchMonitor(true);
      }
    };

    const goTo = (path) => {
      isOpen.value = false;
      navigate(path);
    };

    const onClickOutside = (event) => {
      if (
        isOpen.value &&
        bellRef.value &&
        !bellRef.value.contains(event.target)
      ) {
        isOpen.value = false;
      }
    };

    let tickTimer = null;

    onMounted(() => {
      fetchMonitor();
      document.addEventListener('mousedown', onClickOutside);
      tickTimer = setInterval(() => {
        tickOffset.value += 1;
      }, 1000);
    });

    onBeforeUnmount(() => {
      document.removeEventListener('mousedown', onClickOutside);
      if (tickTimer) clearInterval(tickTimer);
    });

    return {
      bellRef,
      isOpen,
      isRefreshing,
      activeTab,
      tickOffset,
      monitor,
      pendingLeaves,
      pendingDocuments,
      leavePendingCount,
      punchAlertCount,
      docsPendingCount,
      alertBadgeCount,
      showLeaveSection,
      showPunchSection,
      showDocsSection,
      getInitials,
      fetchMonitor,
      formatHms,
      togglePopover,
      goTo,
    };
  },
};
</script>

<style lang="scss" scoped>
.admin-bell-wrapper {
  position: relative;
  display: inline-flex;
  align-items: center;
  margin-left: auto;
  margin-right: 0.75rem;
}
.admin-bell-button {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.35);
  background-color: rgba(255, 255, 255, 0.22);
  color: #ffffff;
  cursor: pointer;
  transition: background-color 0.15s ease;

  &:hover {
    background-color: rgba(255, 255, 255, 0.35);
  }
}
.admin-bell-icon {
  font-size: 1rem;
  color: #ffffff;
}
::v-deep(.admin-bell-icon) {
  color: #ffffff !important;
}
.admin-bell-badge {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background-color: #ef4444;
  border: 1.5px solid #ffffff;
  color: #ffffff;
  font-size: 0.65rem;
  font-weight: 700;
  line-height: 15px;
  text-align: center;
}
.admin-bell-popover {
  position: absolute;
  top: 46px;
  right: 0;
  width: 400px;
  max-width: calc(100vw - 24px);
  background-color: #ffffff;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
  z-index: 2000;
  color: #0f172a;
  overflow: hidden;
}
.admin-bell-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1rem;
  background-color: #ffffff;
  border-bottom: 1px solid #f1f5f9;
}
.admin-bell-title {
  margin: 0;
  font-size: 0.9rem;
  font-weight: 700;
  color: #0f172a;
}
.admin-bell-sub {
  margin: 0.1rem 0 0 0;
  font-size: 0.72rem;
  color: #64748b;
}
.admin-bell-refresh {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #0284c7;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.28rem 0.6rem;
  border-radius: 0.45rem;
  cursor: pointer;
  transition: background-color 0.15s ease;

  &:hover {
    background-color: #f8fafc;
  }
}
.admin-bell-refresh-icon {
  font-size: 0.75rem;
  &.--spin {
    animation: admin-bell-spin 0.8s linear infinite;
  }
}
@keyframes admin-bell-spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
.admin-bell-tabs {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.25rem;
  margin: 0.55rem 0.85rem;
  padding: 0.2rem;
  border-radius: 0.55rem;
  background-color: #f1f5f9;
}
.admin-bell-tab {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.35rem 0.35rem;
  border-radius: 0.45rem;
  border: none;
  background-color: transparent;
  color: #64748b;
  font-size: 0.73rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    color: #0f172a;
  }
  &.--active {
    background-color: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);

    .admin-bell-tab-count {
      background-color: #e0f2fe;
      color: #0369a1;
    }
  }
}
.admin-bell-tab-count {
  font-size: 0.66rem;
  font-weight: 700;
  padding: 0.04rem 0.35rem;
  border-radius: 999px;
  background-color: #e2e8f0;
  color: #475569;
  font-variant-numeric: tabular-nums;
}
.admin-bell-body {
  max-height: 350px;
  overflow-y: auto;
  padding: 0.25rem 0.85rem 0.75rem;
  background-color: #ffffff;
}
.admin-bell-section {
  margin-bottom: 0.85rem;
  &:last-child {
    margin-bottom: 0;
  }
}
.admin-bell-subblock {
  margin-bottom: 0.75rem;
  &:last-child {
    margin-bottom: 0;
  }
}
.admin-bell-section-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.25rem;
  padding: 0.25rem 0.2rem 0;
}
.admin-bell-section-title {
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}
.admin-bell-sec-action {
  font-size: 0.72rem;
  font-weight: 600;
  color: #0284c7;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}
.admin-bell-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.52rem 0.35rem;
  border-bottom: 1px solid #f1f5f9;
  border-radius: 0.45rem;
  transition: background-color 0.12s ease;

  &:last-child {
    border-bottom: none;
  }
  &.--clickable {
    cursor: pointer;
    &:hover {
      background-color: #f8fafc;
    }
  }
}
.admin-bell-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background-color: #f1f5f9;
  color: #334155;
  font-size: 0.7rem;
  font-weight: 700;
  flex-shrink: 0;

  &.--danger {
    background-color: #fef2f2;
    color: #b91c1c;
  }
  &.--live {
    background-color: #ecfdf5;
    color: #15803d;
  }
  &.--info {
    background-color: #f0f9ff;
    color: #0284c7;
  }
}
.admin-bell-row-info {
  flex: 1;
  min-width: 0;
}
.admin-bell-emp {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.admin-bell-meta {
  margin: 0.08rem 0 0 0;
  font-size: 0.7rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.admin-bell-pill {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.16rem 0.5rem;
  border-radius: 999px;
  white-space: nowrap;
  flex-shrink: 0;
  font-variant-numeric: tabular-nums;

  &.--danger {
    background-color: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }
  &.--info {
    background-color: #f0f9ff;
    color: #0369a1;
    border: 1px solid #bae6fd;
  }
  &.--warn {
    background-color: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  &.--muted,
  &.--warning {
    background-color: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
  }
}
.admin-bell-timer {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 0.74rem;
  font-weight: 700;
  color: #15803d;
  background-color: #ecfdf5;
  border: 1px solid #bbf7d0;
  padding: 0.16rem 0.5rem;
  border-radius: 999px;
  flex-shrink: 0;
}
.admin-bell-empty {
  font-size: 0.78rem;
  color: #64748b;
  text-align: center;
  padding: 1.4rem 0.75rem;
}
.admin-bell-footer {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.35rem;
  padding: 0.55rem 0.75rem;
  background-color: #f8fafc;
  border-top: 1px solid #e5e7eb;
}
.admin-bell-foot-btn {
  border: 1px solid #e2e8f0;
  background-color: #ffffff;
  color: #334155;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.32rem 0.25rem;
  border-radius: 0.45rem;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    border-color: #7dd3fc;
    color: #0284c7;
  }
}
</style>
