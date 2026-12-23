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
  <base-widget
    icon="calendar-plus"
    tone="leave"
    :loading="isLoading"
    :title="isAdmin ? 'Leave Approvals & Today' : 'My Leave & Team Today'"
  >
    <template #action>
      <div class="leave-widget-actions">
        <a
          :href="
            isAdmin
              ? '/web/index.php/leave/viewLeaveList'
              : '/web/index.php/leave/applyLeave'
          "
          class="leave-header-link"
          @click.prevent="
            goTo(isAdmin ? '/leave/viewLeaveList' : '/leave/applyLeave')
          "
        >
          {{ isAdmin ? 'View All' : 'Apply Leave' }}
        </a>
        <oxd-icon
          v-if="$can.update('dashboard_employees_on_leave_today_config')"
          class="leave-config-icon"
          name="gear-fill"
          title="Configure On Leave Today"
          @click="showConfigModal = true"
        />
      </div>
    </template>

    <div class="leave-tabs">
      <button
        type="button"
        class="leave-tab"
        :class="{'--active': activeTab === 'primary'}"
        @click="activeTab = 'primary'"
      >
        <span>{{ isAdmin ? 'Pending Approval' : 'My Leaves' }}</span>
        <span class="leave-tab-count">
          {{ isAdmin ? pendingLeaves.length : myLeaves.length }}
        </span>
      </button>
      <button
        type="button"
        class="leave-tab"
        :class="{'--active': activeTab === 'today'}"
        @click="activeTab = 'today'"
      >
        <span>On Leave Today</span>
        <span class="leave-tab-count">{{ onLeaveToday.length }}</span>
      </button>
    </div>

    <div v-if="activeTab === 'primary'" class="leave-scroll">
      <template v-if="isAdmin">
        <div
          v-for="leave in pendingLeaves"
          :key="`pending-${leave.id}`"
          class="leave-row --clickable"
          @click="goTo(`/leave/viewLeaveRequest/${leave.id}`)"
        >
          <span class="leave-avatar">
            {{ getInitials(leave.employeeName) }}
          </span>
          <div class="leave-row-info">
            <p class="leave-row-name">{{ leave.employeeName }}</p>
            <p class="leave-row-meta">
              {{ leave.leaveType }} &middot;
              {{
                leave.fromDate === leave.toDate
                  ? leave.fromDate
                  : `${leave.fromDate} → ${leave.toDate}`
              }}
            </p>
          </div>
          <span class="leave-pill --pending">
            {{ Number(leave.noOfDays).toFixed(1) }}d &middot; Review
          </span>
        </div>
        <div v-if="pendingLeaves.length === 0" class="leave-empty">
          No leave requests pending approval.
        </div>
      </template>

      <template v-else>
        <div
          v-for="req in myLeaves"
          :key="`my-leave-${req.id}`"
          class="leave-row --clickable"
          @click="goTo('/leave/viewMyLeaveList')"
        >
          <span class="leave-avatar">
            <oxd-icon name="calendar-plus" />
          </span>
          <div class="leave-row-info">
            <p class="leave-row-name">
              {{ req.leaveType?.name || 'Leave' }}
            </p>
            <p class="leave-row-meta">
              {{ formatMyLeaveDates(req) }} &middot;
              {{ Number(req.noOfDays || 0).toFixed(1) }}d
            </p>
          </div>
          <span class="leave-pill" :class="getMyLeaveClass(req)">
            {{ getMyLeaveStatus(req) }}
          </span>
        </div>
        <div v-if="myLeaves.length === 0" class="leave-empty">
          No leave requests yet.
        </div>
      </template>
    </div>

    <div v-else class="leave-scroll">
      <div
        v-for="leave in onLeaveToday"
        :key="`today-${leave.empNumber}-${leave.leaveType}`"
        class="leave-row"
      >
        <img
          alt="profile picture"
          class="leave-photo"
          :src="`../pim/viewPhoto/empNumber/${leave.empNumber}`"
        />
        <div class="leave-row-info">
          <p class="leave-row-name">{{ leave.empName }}</p>
          <p class="leave-row-meta">{{ leave.leaveType }}</p>
        </div>
        <span class="leave-pill --info">{{ leave.employeeId || 'Today' }}</span>
      </div>
      <div v-if="onLeaveToday.length === 0" class="leave-empty">
        {{
          leavePeriod
            ? $t('dashboard.no_employees_are_on_leave_today')
            : $t('dashboard.leave_period_not_defined')
        }}
      </div>
    </div>
  </base-widget>

  <employees-on-leave-config-modal
    v-if="showConfigModal"
    @close="onConfigModalClose"
  ></employees-on-leave-config-modal>
</template>

<script>
import {onMounted, ref} from 'vue';
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {freshDate, formatDate} from '@ohrm/core/util/helper/datefns';
import {navigate} from '@ohrm/core/util/helper/navigation';
import {fetchAdminAttendanceMonitor} from '@/core/util/services/attendance-monitor.service';
import useEmployeeNameTranslate from '@/core/util/composable/useEmployeeNameTranslate';
import BaseWidget from '@/orangehrmDashboardPlugin/components/BaseWidget.vue';
import EmployeesOnLeaveConfigModal from '@/orangehrmDashboardPlugin/components/EmployeesOnLeaveConfigModal.vue';

export default {
  name: 'LeaveOverviewWidget',
  components: {
    'oxd-icon': OxdIcon,
    'base-widget': BaseWidget,
    'employees-on-leave-config-modal': EmployeesOnLeaveConfigModal,
  },
  props: {
    isAdmin: {
      type: Boolean,
      default: false,
    },
  },
  setup(props) {
    const isLoading = ref(false);
    const activeTab = ref('primary');
    const pendingLeaves = ref([]);
    const myLeaves = ref([]);
    const onLeaveToday = ref([]);
    const leavePeriod = ref(true);
    const showConfigModal = ref(false);

    const {$tEmpName} = useEmployeeNameTranslate();
    const onLeaveHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/dashboard/employees/leaves',
    );
    const myLeaveHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/leave/leave-requests',
    );

    const fetchLeaveData = () => {
      isLoading.value = true;
      const primaryReq = props.isAdmin
        ? fetchAdminAttendanceMonitor().then((payload) => {
            pendingLeaves.value = payload?.leaveSummary?.pendingLeaves || [];
          })
        : myLeaveHttp.getAll({limit: 6, sortOrder: 'DESC'}).then(({data}) => {
            myLeaves.value = data.data || [];
          });

      const todayReq = onLeaveHttp
        .getAll({
          date: formatDate(freshDate(), 'yyyy-MM-dd'),
        })
        .then((response) => {
          const {data, meta} = response.data;
          onLeaveToday.value = (data || []).map((item) => {
            const {employee, leaveType, duration} = item;
            let _leaveType = leaveType?.name || '';
            if (_leaveType && duration === 'half_day_morning') {
              _leaveType += ' (Half Day - Morning)';
            } else if (_leaveType && duration === 'half_day_afternoon') {
              _leaveType += ' (Half Day - Afternoon)';
            } else if (_leaveType && duration === 'specify_time') {
              _leaveType += ` (${item.startTime} - ${item.endTime})`;
            }
            return {
              leaveType: _leaveType,
              empNumber: employee.empNumber,
              employeeId: employee.employeeId,
              empName: $tEmpName(employee, {
                includeMiddle: false,
                excludePastEmpTag: false,
              }),
            };
          });
          leavePeriod.value = meta?.leavePeriodDefined ?? true;
        })
        .catch(() => {
          onLeaveToday.value = [];
        });

      Promise.allSettled([primaryReq, todayReq]).finally(() => {
        isLoading.value = false;
      });
    };

    const getInitials = (name) => {
      if (!name) return '?';
      const parts = String(name).trim().split(/\s+/);
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
      return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    };

    const getMyLeaveStatus = (req) => {
      const breakdown = req?.leaveBreakdown;
      if (Array.isArray(breakdown) && breakdown.length > 0) {
        return breakdown[0].name || 'Leave';
      }
      return 'Leave';
    };

    const getMyLeaveClass = (req) => {
      const label = getMyLeaveStatus(req).toLowerCase();
      if (label.includes('pending')) return '--pending';
      if (label.includes('scheduled') || label.includes('taken')) {
        return '--approved';
      }
      if (label.includes('reject') || label.includes('cancel')) {
        return '--rejected';
      }
      return '--pending';
    };

    const formatMyLeaveDates = (req) => {
      const from = req?.dates?.fromDate;
      const to = req?.dates?.toDate;
      if (!from) return '';
      return !to || from === to ? from : `${from} → ${to}`;
    };

    const goTo = (path) => {
      navigate(path);
    };

    const onConfigModalClose = () => {
      showConfigModal.value = false;
      fetchLeaveData();
    };

    onMounted(fetchLeaveData);

    return {
      isLoading,
      activeTab,
      pendingLeaves,
      myLeaves,
      onLeaveToday,
      leavePeriod,
      showConfigModal,
      getInitials,
      getMyLeaveStatus,
      getMyLeaveClass,
      formatMyLeaveDates,
      goTo,
      onConfigModalClose,
    };
  },
};
</script>

<style lang="scss" scoped>
.leave-widget-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  flex-shrink: 0;
}
.leave-header-link {
  font-size: 0.75rem;
  font-weight: 600;
  color: #0284c7;
  text-decoration: none;
  white-space: nowrap;

  &:hover {
    text-decoration: underline;
  }
}
.leave-config-icon {
  cursor: pointer;
  color: #64748b;
  font-size: 0.85rem;
  &:hover {
    color: #0f172a;
  }
}
.leave-tabs {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.25rem;
  padding: 0.2rem;
  border-radius: 0.55rem;
  background-color: #f1f5f9;
  margin-bottom: 0.65rem;
}
.leave-tab {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.36rem 0.5rem;
  border-radius: 0.45rem;
  border: none;
  background-color: transparent;
  color: #64748b;
  font-size: 0.74rem;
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

    .leave-tab-count {
      background-color: #e0f2fe;
      color: #0369a1;
    }
  }
}
.leave-tab-count {
  font-size: 0.68rem;
  font-weight: 700;
  padding: 0.05rem 0.38rem;
  border-radius: 999px;
  background-color: #e2e8f0;
  color: #475569;
  font-variant-numeric: tabular-nums;
}
.leave-scroll {
  display: flex;
  flex-direction: column;
  max-height: 280px;
  overflow-y: auto;
}
.leave-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.6rem 0.35rem;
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
.leave-avatar {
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
}
.leave-photo {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}
.leave-row-info {
  flex: 1;
  min-width: 0;
}
.leave-row-name {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.leave-row-meta {
  margin: 0.1rem 0 0 0;
  font-size: 0.7rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.leave-pill {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.18rem 0.55rem;
  border-radius: 999px;
  white-space: nowrap;
  flex-shrink: 0;
  font-variant-numeric: tabular-nums;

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
  &.--info {
    background-color: #f0f9ff;
    color: #0369a1;
    border: 1px solid #bae6fd;
  }
}
.leave-empty {
  font-size: 0.78rem;
  color: #64748b;
  text-align: center;
  padding: 2rem 0.75rem;
}
</style>
