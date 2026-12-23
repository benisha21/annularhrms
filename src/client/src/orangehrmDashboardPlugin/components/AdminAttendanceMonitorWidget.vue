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
    icon="clock-fill"
    tone="punch"
    :loading="isLoading"
    title="Live Punch &amp; Attendance"
  >
    <template #action>
      <a
        href="/web/index.php/attendance/viewAttendanceRecord"
        class="monitor-link"
        @click.prevent="goTo('/attendance/viewAttendanceRecord')"
      >
        View All
      </a>
    </template>

    <div class="monitor-tabs">
      <button
        type="button"
        class="monitor-tab"
        :class="{'--active': activeTab === 'all'}"
        @click="activeTab = 'all'"
      >
        <span>All</span>
        <span class="monitor-tab-count">{{
          monitor.summary.totalEmployees
        }}</span>
      </button>
      <button
        type="button"
        class="monitor-tab"
        :class="{'--active': activeTab === 'missed'}"
        @click="activeTab = 'missed'"
      >
        <span>Missing</span>
        <span class="monitor-tab-count">
          {{ monitor.notPunchedEmployees.length }}
        </span>
      </button>
      <button
        type="button"
        class="monitor-tab"
        :class="{'--active': activeTab === 'in'}"
        @click="activeTab = 'in'"
      >
        <span>In</span>
        <span class="monitor-tab-count">
          {{ monitor.punchedInEmployees.length }}
        </span>
      </button>
      <button
        type="button"
        class="monitor-tab"
        :class="{'--active': activeTab === 'out'}"
        @click="activeTab = 'out'"
      >
        <span>Out</span>
        <span class="monitor-tab-count">
          {{ monitor.punchedOutEmployees.length }}
        </span>
      </button>
    </div>

    <div class="monitor-scroll">
      <div
        v-if="
          (activeTab === 'all' || activeTab === 'missed') &&
          monitor.notPunchedEmployees.length > 0
        "
        class="monitor-group"
      >
        <p class="monitor-group-title">
          Not Punched In Today ({{ monitor.notPunchedEmployees.length }})
        </p>
        <div
          v-for="emp in monitor.notPunchedEmployees"
          :key="`miss-${emp.empNumber}`"
          class="monitor-row"
        >
          <span class="monitor-avatar --missed">
            {{ getInitials(emp.employeeName) }}
          </span>
          <div class="monitor-row-info">
            <p class="monitor-emp">{{ emp.employeeName }}</p>
            <p class="monitor-sub">ID: {{ emp.employeeId || emp.empNumber }}</p>
          </div>
          <span class="monitor-alert-badge" :class="`--${emp.alertLevel}`">
            {{ emp.reason }}
          </span>
        </div>
      </div>

      <div
        v-if="
          (activeTab === 'all' || activeTab === 'in') &&
          monitor.punchedInEmployees.length > 0
        "
        class="monitor-group"
      >
        <p class="monitor-group-title">
          Currently Punched In ({{ monitor.punchedInEmployees.length }})
        </p>
        <div
          v-for="emp in monitor.punchedInEmployees"
          :key="`in-${emp.empNumber}`"
          class="monitor-row"
        >
          <span class="monitor-avatar --in">
            {{ getInitials(emp.employeeName) }}
          </span>
          <div class="monitor-row-info">
            <p class="monitor-emp">{{ emp.employeeName }}</p>
            <p class="monitor-sub">In at {{ emp.punchInTime }}</p>
          </div>
          <span class="monitor-live-badge">
            {{ formatHms(emp.totalSecondsToday + tickOffset) }}
          </span>
        </div>
      </div>

      <div
        v-if="
          (activeTab === 'all' || activeTab === 'out') &&
          monitor.punchedOutEmployees.length > 0
        "
        class="monitor-group"
      >
        <p class="monitor-group-title">
          Completed Today ({{ monitor.punchedOutEmployees.length }})
        </p>
        <div
          v-for="emp in monitor.punchedOutEmployees"
          :key="`out-${emp.empNumber}`"
          class="monitor-row"
        >
          <span class="monitor-avatar">
            {{ getInitials(emp.employeeName) }}
          </span>
          <div class="monitor-row-info">
            <p class="monitor-emp">{{ emp.employeeName }}</p>
            <p class="monitor-sub">
              {{ emp.punchInTime }} - {{ emp.punchOutTime }}
            </p>
          </div>
          <span class="monitor-done-badge">
            {{ formatHm(emp.totalSecondsToday) }}
          </span>
        </div>
      </div>

      <div v-if="isCurrentTabEmpty" class="monitor-empty">
        No punch records in this view.
      </div>
    </div>
  </base-widget>
</template>

<script>
import {computed, onBeforeUnmount, onMounted, ref} from 'vue';
import {fetchAdminAttendanceMonitor} from '@/core/util/services/attendance-monitor.service';
import {navigate} from '@/core/util/helper/navigation';
import BaseWidget from '@/orangehrmDashboardPlugin/components/BaseWidget.vue';

export default {
  name: 'AdminAttendanceMonitorWidget',
  components: {
    'base-widget': BaseWidget,
  },
  setup() {
    const isLoading = ref(false);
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
    });

    const isCurrentTabEmpty = computed(() => {
      if (activeTab.value === 'missed') {
        return monitor.value.notPunchedEmployees.length === 0;
      }
      if (activeTab.value === 'in') {
        return monitor.value.punchedInEmployees.length === 0;
      }
      if (activeTab.value === 'out') {
        return monitor.value.punchedOutEmployees.length === 0;
      }
      return (
        monitor.value.notPunchedEmployees.length === 0 &&
        monitor.value.punchedInEmployees.length === 0 &&
        monitor.value.punchedOutEmployees.length === 0
      );
    });

    const fetchMonitor = (force = false) => {
      isLoading.value = true;
      fetchAdminAttendanceMonitor(force)
        .then((payload) => {
          if (payload) {
            monitor.value = payload;
            tickOffset.value = 0;
          }
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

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

    const formatHm = (totalSecs) => {
      const s = Math.max(0, Math.floor(totalSecs));
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      return `${h}h ${m}m`;
    };

    const goTo = (path) => {
      navigate(path);
    };

    let tickTimer = null;

    onMounted(() => {
      fetchMonitor();
      tickTimer = setInterval(() => {
        tickOffset.value += 1;
      }, 1000);
    });

    onBeforeUnmount(() => {
      if (tickTimer) clearInterval(tickTimer);
    });

    return {
      isLoading,
      activeTab,
      tickOffset,
      monitor,
      isCurrentTabEmpty,
      getInitials,
      fetchMonitor,
      formatHms,
      formatHm,
      goTo,
    };
  },
};
</script>

<style lang="scss" scoped>
.monitor-link {
  font-size: 0.75rem;
  font-weight: 600;
  color: #0284c7;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}
.monitor-tabs {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.2rem;
  padding: 0.2rem;
  border-radius: 0.55rem;
  background-color: #f1f5f9;
  margin-bottom: 0.65rem;
}
.monitor-tab {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.28rem;
  padding: 0.35rem 0.3rem;
  border-radius: 0.45rem;
  border: none;
  background-color: transparent;
  color: #64748b;
  font-size: 0.72rem;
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

    .monitor-tab-count {
      background-color: #e0f2fe;
      color: #0369a1;
    }
  }
}
.monitor-tab-count {
  font-size: 0.65rem;
  font-weight: 700;
  padding: 0.04rem 0.34rem;
  border-radius: 999px;
  background-color: #e2e8f0;
  color: #475569;
  font-variant-numeric: tabular-nums;
}
.monitor-scroll {
  max-height: 280px;
  overflow-y: auto;
  padding-right: 0.15rem;
}
.monitor-group {
  margin-bottom: 0.75rem;
  &:last-child {
    margin-bottom: 0;
  }
}
.monitor-group-title {
  margin: 0 0 0.25rem 0;
  padding: 0 0.35rem;
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}
.monitor-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.55rem 0.35rem;
  border-bottom: 1px solid #f1f5f9;

  &:last-child {
    border-bottom: none;
  }
}
.monitor-avatar {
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

  &.--missed {
    background-color: #fef2f2;
    color: #b91c1c;
  }
  &.--in {
    background-color: #ecfdf5;
    color: #15803d;
  }
}
.monitor-row-info {
  flex: 1;
  min-width: 0;
}
.monitor-emp {
  margin: 0;
  font-size: 0.8rem;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.monitor-sub {
  margin: 0.08rem 0 0 0;
  font-size: 0.7rem;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.monitor-live-badge {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 0.74rem;
  font-weight: 700;
  color: #15803d;
  background-color: #ecfdf5;
  border: 1px solid #bbf7d0;
  padding: 0.18rem 0.5rem;
  border-radius: 999px;
  flex-shrink: 0;
}
.monitor-done-badge {
  font-size: 0.7rem;
  font-weight: 600;
  color: #0369a1;
  background-color: #f0f9ff;
  border: 1px solid #bae6fd;
  padding: 0.18rem 0.5rem;
  border-radius: 999px;
  flex-shrink: 0;
}
.monitor-alert-badge {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.16rem 0.5rem;
  border-radius: 999px;
  flex-shrink: 0;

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
  &.--muted,
  &.--warning {
    background-color: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
  }
}
.monitor-empty {
  font-size: 0.78rem;
  color: #64748b;
  text-align: center;
  padding: 2rem 0.75rem;
}
</style>
