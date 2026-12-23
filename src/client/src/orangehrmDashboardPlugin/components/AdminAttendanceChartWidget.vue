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
    icon="pie-chart-fill"
    tone="punch"
    :loading="isLoading"
    :empty="dataset.length === 0"
    empty-text="No employee attendance data available"
    title="Today's Attendance Overview"
  >
    <template #action>
      <a
        href="/web/index.php/punchReport/viewDailyPunchReport"
        class="chart-header-link"
        @click.prevent="goTo('/punchReport/viewDailyPunchReport')"
      >
        Daily Report
      </a>
    </template>

    <div v-if="dataset.length > 0" class="chart-widget-wrap">
      <div class="chart-kpi-strip">
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ summary.totalEmployees }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --total"></span>Employees
          </span>
        </div>
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ summary.punchedInCount }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --in"></span>Punched In
          </span>
        </div>
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ summary.punchedOutCount }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --out"></span>Punched Out
          </span>
        </div>
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ notPunchedOnlyCount }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --missed"></span>Not Punched
          </span>
        </div>
      </div>

      <div class="admin-overview-pie-wrap">
        <oxd-pie-chart
          :data="dataset"
          cutout="55%"
          :aspect-ratio="false"
          :custom-legend="true"
          :custom-tooltip="true"
          wrapper-classes="admin-overview-pie"
        ></oxd-pie-chart>
      </div>
    </div>
  </base-widget>
</template>

<script>
import {computed, onMounted, ref} from 'vue';
import {OxdPieChart} from '@ohrm/oxd';
import {fetchAdminAttendanceMonitor} from '@/core/util/services/attendance-monitor.service';
import {navigate} from '@/core/util/helper/navigation';
import BaseWidget from '@/orangehrmDashboardPlugin/components/BaseWidget.vue';

export default {
  name: 'AdminAttendanceChartWidget',
  components: {
    'base-widget': BaseWidget,
    'oxd-pie-chart': OxdPieChart,
  },
  setup() {
    const isLoading = ref(false);
    const summary = ref({
      totalEmployees: 0,
      punchedInCount: 0,
      punchedOutCount: 0,
      notPunchedCount: 0,
    });
    const onLeaveCount = ref(0);

    const notPunchedOnlyCount = computed(() =>
      Math.max(0, (summary.value.notPunchedCount || 0) - onLeaveCount.value),
    );

    const dataset = computed(() => {
      const items = [
        {
          value: summary.value.punchedInCount || 0,
          label: 'Punched In',
          color: '#10b981',
        },
        {
          value: summary.value.punchedOutCount || 0,
          label: 'Punched Out',
          color: '#0ea5e9',
        },
        {
          value: onLeaveCount.value || 0,
          label: 'On Leave',
          color: '#f59e0b',
        },
        {
          value: notPunchedOnlyCount.value || 0,
          label: 'Not Punched',
          color: '#ef4444',
        },
      ];
      return items.filter((item) => item.value > 0);
    });

    const fetchChartData = () => {
      isLoading.value = true;
      fetchAdminAttendanceMonitor()
        .then((payload) => {
          if (payload) {
            summary.value = payload.summary || summary.value;
            const notPunched = payload.notPunchedEmployees || [];
            onLeaveCount.value = notPunched.filter((e) => e.onLeave).length;
          }
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const goTo = (path) => {
      navigate(path);
    };

    onMounted(fetchChartData);

    return {
      isLoading,
      summary,
      notPunchedOnlyCount,
      dataset,
      goTo,
    };
  },
};
</script>

<style lang="scss" scoped>
.chart-header-link {
  font-size: 0.75rem;
  font-weight: 600;
  color: #0284c7;
  text-decoration: none;
  white-space: nowrap;
  flex-shrink: 0;

  &:hover {
    text-decoration: underline;
  }
}
.chart-widget-wrap {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.chart-kpi-strip {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.5rem;
  @media (max-width: 480px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
.chart-kpi-pill {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0.5rem 0.25rem;
  border-radius: 0.55rem;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  color: #0f172a;
}
.kpi-num {
  font-size: 1.05rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.kpi-lbl {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  margin-top: 0.1rem;
  font-size: 0.68rem;
  font-weight: 600;
  color: #64748b;
}
.kpi-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  &.--total {
    background-color: #64748b;
  }
  &.--in {
    background-color: #10b981;
  }
  &.--out {
    background-color: #0ea5e9;
  }
  &.--missed {
    background-color: #ef4444;
  }
}
.admin-overview-pie-wrap {
  width: 100%;
  max-width: 440px;
  margin: 0 auto;
}
.admin-overview-pie {
  height: 215px;
}
</style>
