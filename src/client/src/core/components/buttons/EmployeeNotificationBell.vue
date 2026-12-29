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
  <div ref="bellRef" class="emp-bell-wrapper">
    <button
      v-if="canAccessPunch && needsPunchIn"
      type="button"
      class="emp-punch-alert-pill"
      title="You have not Punched In today — click to Punch In"
      @click="goToPunchIn"
    >
      <oxd-icon name="exclamation-triangle-fill" class="emp-punch-pill-icon" />
      <span>Not Punched In</span>
    </button>
    <button
      type="button"
      class="emp-bell-button"
      :class="{
        '--needs-punch': needsPunchIn,
        '--has-pending': !needsPunchIn && totalAlerts > 0,
      }"
      title="Leave, Punch &amp; Document Alerts"
      @click="togglePopover"
    >
      <oxd-icon name="bell-fill" class="emp-bell-icon" />
      <span v-if="totalAlerts > 0" class="emp-bell-badge">
        {{ totalAlerts }}
      </span>
    </button>

    <div v-if="isOpen" class="emp-bell-popover">
      <div class="emp-bell-header">
        <div>
          <p class="emp-bell-title">Notifications</p>
          <p class="emp-bell-sub">
            {{
              totalAlerts > 0
                ? `${totalAlerts} pending action(s) require attention`
                : 'All caught up today'
            }}
          </p>
        </div>
        <button
          type="button"
          class="emp-bell-refresh"
          :disabled="isRefreshing"
          @click="fetchAlerts"
        >
          <oxd-icon
            name="arrow-clockwise"
            class="emp-bell-refresh-icon"
            :class="{'--spin': isRefreshing}"
          />
          <span>Refresh</span>
        </button>
      </div>

      <div class="emp-bell-tabs">
        <button
          type="button"
          class="emp-bell-tab"
          :class="{'--active': activeTab === 'all'}"
          @click="activeTab = 'all'"
        >
          <span>All</span>
          <span class="emp-bell-tab-count">{{ totalAlerts }}</span>
        </button>
        <button
          v-if="canAccessLeave"
          type="button"
          class="emp-bell-tab"
          :class="{'--active': activeTab === 'leave'}"
          @click="activeTab = 'leave'"
        >
          <span>Leave</span>
          <span class="emp-bell-tab-count">
            {{ pendingTeamLeaves + pendingMyLeavesCount }}
          </span>
        </button>
        <button
          v-if="canAccessPunch"
          type="button"
          class="emp-bell-tab"
          :class="{'--active': activeTab === 'punch'}"
          @click="activeTab = 'punch'"
        >
          <span>Punch</span>
          <span class="emp-bell-tab-count">{{ needsPunchIn ? 1 : 0 }}</span>
        </button>
        <button
          v-if="canAccessDocuments"
          type="button"
          class="emp-bell-tab"
          :class="{'--active': activeTab === 'docs'}"
          @click="activeTab = 'docs'"
        >
          <span>Docs</span>
          <span class="emp-bell-tab-count">{{ pendingDocs.length }}</span>
        </button>
      </div>

      <div class="emp-bell-body">
        <!-- 1. Leave Alerts -->
        <div
          v-if="
            canAccessLeave && (activeTab === 'all' || activeTab === 'leave')
          "
          class="emp-bell-section"
        >
          <div class="emp-bell-section-head">
            <span class="emp-bell-sec-title">Leave Alerts</span>
            <a
              href="/web/index.php/leave/viewMyLeaveList"
              class="emp-bell-sec-action"
              @click.prevent="goToMyLeaves"
            >
              My Leave
            </a>
          </div>

          <div
            v-if="pendingTeamLeaves > 0"
            class="emp-bell-row --clickable"
            @click="goToTeamLeaves"
          >
            <span class="emp-bell-avatar --info">
              <oxd-icon name="calendar-plus" />
            </span>
            <div class="emp-bell-row-info">
              <p class="emp-bell-doc">Team Leave Approval</p>
              <p class="emp-bell-meta">
                {{ pendingTeamLeaves }} request(s) awaiting approval
              </p>
            </div>
            <button type="button" class="emp-bell-act-btn">Review</button>
          </div>

          <div
            v-for="req in leaveRequests"
            :key="`my-leave-${req.id}`"
            class="emp-bell-row --clickable"
            @click="goToMyLeaves"
          >
            <span class="emp-bell-avatar">
              <oxd-icon name="calendar-plus" />
            </span>
            <div class="emp-bell-row-info">
              <p class="emp-bell-doc">
                {{ req.leaveType?.name || 'Leave' }}
              </p>
              <p class="emp-bell-meta">{{ formatLeaveDates(req) }}</p>
            </div>
            <span class="emp-bell-leave-pill" :class="getLeaveStatusClass(req)">
              {{ getLeaveStatusLabel(req) }}
            </span>
          </div>

          <div
            v-if="pendingTeamLeaves === 0 && leaveRequests.length === 0"
            class="emp-bell-empty"
          >
            No recent leave requests.
          </div>
        </div>

        <!-- 2. Punch Alerts -->
        <div
          v-if="
            canAccessPunch && (activeTab === 'all' || activeTab === 'punch')
          "
          class="emp-bell-section"
        >
          <div class="emp-bell-section-head">
            <span class="emp-bell-sec-title">Attendance Punch</span>
            <a
              href="/web/index.php/attendance/punchIn"
              class="emp-bell-sec-action"
              @click.prevent="goToPunchIn"
            >
              Punch In/Out
            </a>
          </div>

          <div
            v-if="needsPunchIn"
            class="emp-bell-row --clickable"
            @click="goToPunchIn"
          >
            <span class="emp-bell-avatar --danger">
              <oxd-icon name="clock-fill" />
            </span>
            <div class="emp-bell-row-info">
              <p class="emp-bell-doc">Not Punched In Today</p>
              <p class="emp-bell-meta">Click to record your Punch In</p>
            </div>
            <button type="button" class="emp-bell-punch-btn">Punch In</button>
          </div>
          <div v-else class="emp-bell-row">
            <span class="emp-bell-avatar --ok">
              <oxd-icon name="clock-fill" />
            </span>
            <div class="emp-bell-row-info">
              <p class="emp-bell-doc">
                {{
                  punchState === 'PUNCHED IN'
                    ? 'Currently Punched In'
                    : 'Punched Out Today'
                }}
              </p>
              <p class="emp-bell-meta">Last punch: {{ lastPunchTimeLabel }}</p>
            </div>
            <span class="emp-bell-ok-pill">
              {{ punchState === 'PUNCHED IN' ? 'Active' : 'Done' }}
            </span>
          </div>
        </div>

        <!-- 3. Document Alerts -->
        <div
          v-if="
            canAccessDocuments && (activeTab === 'all' || activeTab === 'docs')
          "
          class="emp-bell-section"
        >
          <div class="emp-bell-section-head">
            <span class="emp-bell-sec-title">
              Pending Documents ({{ pendingDocs.length }})
            </span>
            <a
              href="/web/index.php/documents/myDocuments"
              class="emp-bell-sec-action"
              @click.prevent="goToMyDocs"
            >
              My Docs
            </a>
          </div>

          <div
            v-for="doc in pendingDocs"
            :key="doc.id"
            class="emp-bell-row --clickable"
            @click="goToMyDocs"
          >
            <span class="emp-bell-avatar --info">
              <oxd-icon name="file-earmark-text" />
            </span>
            <div class="emp-bell-row-info">
              <p class="emp-bell-doc">{{ doc.title }}</p>
              <p class="emp-bell-meta">
                {{ doc.category || 'Document' }} &middot; Pending Approve /
                Reject
              </p>
            </div>
            <button type="button" class="emp-bell-act-btn">Review</button>
          </div>

          <div v-if="pendingDocs.length === 0" class="emp-bell-empty">
            No pending documents awaiting your action.
          </div>
        </div>
      </div>

      <div class="emp-bell-footer">
        <button
          v-if="canAccessLeave"
          type="button"
          class="emp-bell-foot-btn"
          @click="goToMyLeaves"
        >
          My Leave
        </button>
        <button
          v-if="canAccessPunch"
          type="button"
          class="emp-bell-foot-btn"
          @click="goToPunchIn"
        >
          Punch In / Out
        </button>
        <button
          v-if="canAccessDocuments"
          type="button"
          class="emp-bell-foot-btn"
          @click="goToMyDocs"
        >
          My Documents
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import {
  computed,
  getCurrentInstance,
  onBeforeUnmount,
  onMounted,
  ref,
} from 'vue';
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';

export default {
  name: 'EmployeeNotificationBell',
  components: {
    'oxd-icon': OxdIcon,
  },
  props: {
    accessFlags: {
      type: Object,
      default: () => ({}),
    },
  },
  setup(props) {
    const canAccessLeave = computed(
      () => props.accessFlags?.canAccessLeave !== false,
    );
    const canAccessPunch = computed(
      () => props.accessFlags?.canAccessPunch !== false,
    );
    const canAccessDocuments = computed(
      () => props.accessFlags?.canAccessDocuments !== false,
    );
    const instance = getCurrentInstance();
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
    const actionSummaryHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/dashboard/employees/action-summary',
    );
    const bellRef = ref(null);
    const isOpen = ref(false);
    const isRefreshing = ref(false);
    const activeTab = ref('all');
    const docs = ref([]);
    const leaveRequests = ref([]);
    const pendingTeamLeaves = ref(0);
    const attendanceLoaded = ref(false);
    const punchState = ref(null);
    const lastPunchDate = ref(null);
    const lastPunchTime = ref(null);
    const todayMinutes = ref(0);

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

    const pendingDocs = computed(() =>
      docs.value.filter((d) => d.status === 'PENDING'),
    );

    const getLeaveStatusLabel = (req) => {
      const breakdown = req?.leaveBreakdown;
      if (Array.isArray(breakdown) && breakdown.length > 0) {
        return breakdown[0].name || 'Leave';
      }
      return 'Leave';
    };

    const getLeaveStatusClass = (req) => {
      const label = getLeaveStatusLabel(req).toLowerCase();
      if (label.includes('pending')) return '--pending';
      if (label.includes('scheduled') || label.includes('taken')) {
        return '--approved';
      }
      if (label.includes('reject') || label.includes('cancel')) {
        return '--rejected';
      }
      return '--pending';
    };

    const formatLeaveDates = (req) => {
      const from = req?.dates?.fromDate;
      const to = req?.dates?.toDate;
      if (!from) return '';
      return !to || from === to ? from : `${from} → ${to}`;
    };

    const pendingMyLeavesCount = computed(
      () =>
        leaveRequests.value.filter((r) =>
          getLeaveStatusLabel(r).toLowerCase().includes('pending'),
        ).length,
    );

    const needsPunchIn = computed(() => {
      if (!attendanceLoaded.value) return false;
      if (punchState.value === 'PUNCHED IN') return false;
      const todayYmd = getLocalYmd();
      if (lastPunchDate.value === todayYmd || todayMinutes.value > 0) {
        return false;
      }
      return true;
    });

    const lastPunchTimeLabel = computed(() => {
      if (!lastPunchDate.value || !lastPunchTime.value) return 'Today';
      return `${lastPunchDate.value} ${lastPunchTime.value}`;
    });

    const totalAlerts = computed(
      () =>
        (canAccessDocuments.value ? pendingDocs.value.length : 0) +
        (canAccessPunch.value && needsPunchIn.value ? 1 : 0) +
        (canAccessLeave.value ? pendingTeamLeaves.value : 0),
    );

    const notifyOnceIfPending = (count) => {
      if (count <= 0) return;
      const alertKey = `ohrm_pending_doc_alert_${count}`;
      if (sessionStorage.getItem('ohrm_pending_doc_alerted') !== alertKey) {
        sessionStorage.setItem('ohrm_pending_doc_alerted', alertKey);
        const toast = instance?.appContext?.config?.globalProperties?.$toast;
        if (toast) {
          toast.warn({
            title: 'Document Action Required',
            message: `You have ${count} document(s) pending your Approve or Reject action under Documents → My Documents.`,
          });
        }
      }
    };

    const notifyOnceIfNotPunchedIn = (shouldNotify) => {
      if (!shouldNotify) return;
      const todayKey = `ohrm_punch_alert_${getLocalYmd()}`;
      if (sessionStorage.getItem('ohrm_punch_alerted') !== todayKey) {
        sessionStorage.setItem('ohrm_punch_alerted', todayKey);
        const toast = instance?.appContext?.config?.globalProperties?.$toast;
        if (toast) {
          toast.error({
            title: 'Punch In Required (Not Punched In)',
            message:
              'You have not Punched In yet today. Click the red "Not Punched In" alert in the top bar or go to Time → Attendance → Punch In.',
          });
        }
      }
    };

    const fetchAlerts = () => {
      const tasks = [];
      if (canAccessDocuments.value) {
        tasks.push(
          docHttp.getAll().then(({data}) => {
            docs.value = data.data || [];
            notifyOnceIfPending(pendingDocs.value.length);
          }),
        );
      }
      if (canAccessPunch.value) {
        const now = new Date();
        const timezoneOffset = (now.getTimezoneOffset() / 60) * -1;
        tasks.push(
          punchHttp
            .getAll({
              timezoneOffset,
              currentDate: getLocalYmd(),
              currentTime: getLocalHm(),
            })
            .then(({data}) => {
              const meta = data.meta || {};
              const last = meta.lastAction || {};
              const curDay = meta.currentDay?.totalTime || {};
              punchState.value = last.state || null;
              lastPunchDate.value = last.userDate || null;
              lastPunchTime.value = last.userTime || null;
              todayMinutes.value =
                (curDay.hours || 0) * 60 + (curDay.minutes || 0);
              attendanceLoaded.value = true;
              notifyOnceIfNotPunchedIn(needsPunchIn.value);
            }),
        );
      }
      if (canAccessLeave.value) {
        tasks.push(
          leaveHttp.getAll({limit: 4, sortOrder: 'DESC'}).then(({data}) => {
            leaveRequests.value = data.data || [];
          }),
          actionSummaryHttp.getAll().then(({data}) => {
            const groups = data.data || [];
            const leaveGroup = groups.find(
              (g) =>
                g.id === 1 ||
                (typeof g.group === 'string' &&
                  g.group.toLowerCase().includes('leave')),
            );
            pendingTeamLeaves.value = leaveGroup?.pendingActionCount || 0;
          }),
        );
      }
      if (tasks.length === 0) {
        return;
      }
      isRefreshing.value = true;
      Promise.allSettled(tasks).finally(() => {
        isRefreshing.value = false;
      });
    };

    const togglePopover = () => {
      isOpen.value = !isOpen.value;
      if (isOpen.value) {
        fetchAlerts();
      }
    };

    const goToMyDocs = () => {
      isOpen.value = false;
      navigate('/documents/myDocuments');
    };

    const goToPunchIn = () => {
      isOpen.value = false;
      navigate('/attendance/punchIn');
    };

    const goToMyLeaves = () => {
      isOpen.value = false;
      navigate('/leave/viewMyLeaveList');
    };

    const goToTeamLeaves = () => {
      isOpen.value = false;
      navigate('/leave/viewLeaveList');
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

    const onDocsUpdated = () => {
      fetchAlerts();
    };

    onMounted(() => {
      fetchAlerts();
      document.addEventListener('mousedown', onClickOutside);
      window.addEventListener('ohrm:documents-updated', onDocsUpdated);
    });

    onBeforeUnmount(() => {
      document.removeEventListener('mousedown', onClickOutside);
      window.removeEventListener('ohrm:documents-updated', onDocsUpdated);
    });

    return {
      bellRef,
      isOpen,
      isRefreshing,
      activeTab,
      pendingDocs,
      leaveRequests,
      pendingTeamLeaves,
      pendingMyLeavesCount,
      needsPunchIn,
      punchState,
      lastPunchTimeLabel,
      totalAlerts,
      getLeaveStatusLabel,
      getLeaveStatusClass,
      formatLeaveDates,
      fetchAlerts,
      togglePopover,
      goToMyDocs,
      goToPunchIn,
      goToMyLeaves,
      goToTeamLeaves,
      canAccessLeave,
      canAccessPunch,
      canAccessDocuments,
    };
  },
};
</script>

<style lang="scss" scoped>
.emp-bell-wrapper {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  margin-left: auto;
  margin-right: 0.75rem;
}
.emp-punch-alert-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.32rem 0.75rem;
  border-radius: 999px;
  border: 1px solid #fecaca;
  background-color: #dc2626;
  color: #ffffff;
  font-size: 0.74rem;
  font-weight: 700;
  white-space: nowrap;
  cursor: pointer;

  &:hover {
    background-color: #b91c1c;
  }
}
.emp-punch-pill-icon {
  font-size: 0.8rem;
}
.emp-bell-button {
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

  &:hover {
    background-color: rgba(255, 255, 255, 0.35);
  }
  &.--needs-punch {
    background-color: #dc2626;
    border-color: #fecaca;
  }
  &.--has-pending {
    background-color: rgba(245, 158, 11, 0.9);
    border-color: #fef3c7;
  }
}
.emp-bell-icon {
  font-size: 1rem;
  color: #ffffff;
}
::v-deep(.emp-bell-icon),
::v-deep(.emp-punch-pill-icon) {
  color: #ffffff !important;
}
.emp-bell-badge {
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
.emp-bell-popover {
  position: absolute;
  top: 46px;
  right: 0;
  width: 390px;
  max-width: calc(100vw - 24px);
  background-color: #ffffff;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
  z-index: 2000;
  color: #0f172a;
  overflow: hidden;
}
.emp-bell-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1rem;
  background-color: #ffffff;
  border-bottom: 1px solid #f1f5f9;
}
.emp-bell-title {
  margin: 0;
  font-size: 0.9rem;
  font-weight: 700;
  color: #0f172a;
}
.emp-bell-sub {
  margin: 0.1rem 0 0 0;
  font-size: 0.72rem;
  color: #64748b;
}
.emp-bell-refresh {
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

  &:hover {
    background-color: #f8fafc;
  }
}
.emp-bell-refresh-icon {
  font-size: 0.75rem;
  &.--spin {
    animation: emp-bell-spin 0.8s linear infinite;
  }
}
@keyframes emp-bell-spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
.emp-bell-tabs {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.25rem;
  margin: 0.55rem 0.85rem;
  padding: 0.2rem;
  border-radius: 0.55rem;
  background-color: #f1f5f9;
}
.emp-bell-tab {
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

    .emp-bell-tab-count {
      background-color: #e0f2fe;
      color: #0369a1;
    }
  }
}
.emp-bell-tab-count {
  font-size: 0.66rem;
  font-weight: 700;
  padding: 0.04rem 0.35rem;
  border-radius: 999px;
  background-color: #e2e8f0;
  color: #475569;
  font-variant-numeric: tabular-nums;
}
.emp-bell-body {
  max-height: 350px;
  overflow-y: auto;
  padding: 0.25rem 0.85rem 0.75rem;
  background-color: #ffffff;
}
.emp-bell-section {
  margin-bottom: 0.85rem;
  &:last-child {
    margin-bottom: 0;
  }
}
.emp-bell-section-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.25rem;
  padding: 0.25rem 0.2rem 0;
}
.emp-bell-sec-title {
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}
.emp-bell-sec-action {
  font-size: 0.72rem;
  font-weight: 600;
  color: #0284c7;
  text-decoration: none;
  &:hover {
    text-decoration: underline;
  }
}
.emp-bell-row {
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
.emp-bell-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background-color: #f1f5f9;
  color: #334155;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;

  &.--danger {
    background-color: #fef2f2;
    color: #b91c1c;
  }
  &.--ok {
    background-color: #ecfdf5;
    color: #15803d;
  }
  &.--info {
    background-color: #f0f9ff;
    color: #0284c7;
  }
}
.emp-bell-row-info {
  flex: 1;
  min-width: 0;
}
.emp-bell-doc {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.emp-bell-meta {
  margin: 0.08rem 0 0 0;
  font-size: 0.7rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.emp-bell-act-btn {
  border: 1px solid #bae6fd;
  background-color: #f0f9ff;
  color: #0369a1;
  font-size: 0.7rem;
  font-weight: 600;
  padding: 0.24rem 0.6rem;
  border-radius: 999px;
  cursor: pointer;
  flex-shrink: 0;
}
.emp-bell-punch-btn {
  border: 1px solid #fecaca;
  background-color: #fef2f2;
  color: #b91c1c;
  font-size: 0.7rem;
  font-weight: 600;
  padding: 0.24rem 0.6rem;
  border-radius: 999px;
  cursor: pointer;
  flex-shrink: 0;
}
.emp-bell-leave-pill {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.16rem 0.5rem;
  border-radius: 999px;
  flex-shrink: 0;

  &.--pending {
    background-color: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  &.--approved {
    background-color: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  &.--rejected {
    background-color: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }
}
.emp-bell-ok-pill {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.16rem 0.5rem;
  border-radius: 999px;
  background-color: #ecfdf5;
  color: #15803d;
  border: 1px solid #bbf7d0;
  flex-shrink: 0;
}
.emp-bell-empty {
  font-size: 0.78rem;
  color: #64748b;
  text-align: center;
  padding: 1.1rem 0.75rem;
}
.emp-bell-footer {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.35rem;
  padding: 0.55rem 0.75rem;
  background-color: #f8fafc;
  border-top: 1px solid #e5e7eb;
}
.emp-bell-foot-btn {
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
