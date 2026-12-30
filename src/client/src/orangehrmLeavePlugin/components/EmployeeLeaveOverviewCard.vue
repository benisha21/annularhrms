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
  <div v-if="overview" class="elo-card">
    <div class="elo-accent"></div>

    <div class="elo-head">
      <div class="elo-emp">
        <div class="elo-badge">
          <oxd-icon name="person-check-fill" />
        </div>
        <div>
          <div class="elo-emp-row">
            <h3 class="elo-emp-name">
              {{ employeeName }}
            </h3>
            <span v-if="employeeId" class="elo-id-pill">
              ID: {{ employeeId }}
            </span>
            <span v-if="jobTitle" class="elo-role-pill">
              {{ jobTitle }}
            </span>
          </div>
          <p class="elo-emp-sub">
            Personal leave summary and assigned approval reporting line
          </p>
        </div>
      </div>

      <div class="elo-managers">
        <span class="elo-mgr-caption">Reporting Manager</span>
        <div v-if="reportingManagers.length > 0" class="elo-mgr-list">
          <span
            v-for="mgr in reportingManagers"
            :key="`${mgr.empNumber}-${mgr.reportingMethod}`"
            class="elo-mgr-chip"
          >
            <span class="elo-mgr-dot"></span>
            <span class="elo-mgr-name">{{ mgr.name }}</span>
            <span v-if="mgr.reportingMethod" class="elo-mgr-method">
              ({{ mgr.reportingMethod }})
            </span>
          </span>
        </div>
        <span v-else class="elo-mgr-empty">Not Assigned</span>
      </div>
    </div>

    <div class="elo-kpi-grid">
      <div class="elo-kpi-box">
        <span class="elo-kpi-label">Allocated Leave</span>
        <div class="elo-kpi-val">
          {{ formatDays(totals.allocated) }}
          <span class="elo-kpi-unit">days</span>
        </div>
      </div>

      <div class="elo-kpi-box">
        <span class="elo-kpi-label">Used / Taken</span>
        <div class="elo-kpi-val">
          {{ formatDays(totals.used) }}
          <span class="elo-kpi-unit">days</span>
        </div>
      </div>

      <div class="elo-kpi-box">
        <span class="elo-kpi-label">Pending Approval</span>
        <div class="elo-kpi-val" :class="{'--warn': totals.pending > 0}">
          {{ formatDays(totals.pending) }}
          <span class="elo-kpi-unit">days</span>
        </div>
      </div>

      <div class="elo-kpi-box --highlight">
        <span class="elo-kpi-label">Available Balance</span>
        <div class="elo-kpi-val --sky">
          {{ formatDays(totals.remaining) }}
          <span class="elo-kpi-unit">days</span>
        </div>
      </div>

      <div class="elo-kpi-box">
        <span class="elo-kpi-label">LOP / Unapproved</span>
        <div class="elo-kpi-val" :class="{'--warn': (totals.lopDays || 0) > 0}">
          {{ formatDays(totals.lopDays || 0) }}
          <span class="elo-kpi-unit">days</span>
        </div>
      </div>
    </div>

    <div v-if="byType.length > 0" class="elo-types-bar">
      <span class="elo-types-label">Leave Balance Breakdown:</span>
      <div class="elo-type-pills">
        <span
          v-for="item in byType"
          :key="item.leaveTypeId"
          class="elo-type-pill"
        >
          <span class="elo-type-name">{{ item.leaveTypeName }}:</span>
          <strong
            v-if="item.allowWithoutEntitlement && item.allocated == 0"
            class="elo-type-rem"
          >
            No Limit
          </strong>
          <strong v-else class="elo-type-rem">
            {{ formatDays(item.remaining) }} / {{ formatDays(item.allocated) }}
          </strong>
          <span class="elo-type-meta">
            ({{ formatDays(item.used) }} used<template v-if="item.pending > 0">
              &middot; {{ formatDays(item.pending) }} pending</template
            >)
          </span>
        </span>
      </div>
    </div>
  </div>
</template>

<script>
import {OxdIcon} from '@ohrm/oxd';

export default {
  name: 'EmployeeLeaveOverviewCard',
  components: {
    'oxd-icon': OxdIcon,
  },
  props: {
    overview: {
      type: Object,
      default: null,
    },
  },
  computed: {
    employeeName() {
      return this.overview?.employee?.fullName || 'Employee';
    },
    employeeId() {
      return this.overview?.employee?.employeeId || '';
    },
    jobTitle() {
      return this.overview?.employee?.jobTitle || '';
    },
    reportingManagers() {
      return this.overview?.reportingManagers || [];
    },
    totals() {
      return (
        this.overview?.leaveCounts?.totals || {
          allocated: 0,
          taken: 0,
          scheduled: 0,
          pending: 0,
          used: 0,
          remaining: 0,
        }
      );
    },
    byType() {
      return this.overview?.leaveCounts?.byType || [];
    },
  },
  methods: {
    formatDays(val) {
      const num = Number(val || 0);
      return Number.isNaN(num) ? '0.00' : num.toFixed(2);
    },
  },
};
</script>

<style lang="scss" scoped>
.elo-card {
  position: relative;
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 55%);
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  margin-bottom: 1rem;
  font-family: $oxd-font-family;
}

.elo-accent {
  height: 3px;
  width: 100%;
  background: linear-gradient(90deg, #0ea5e9 0%, #0284c7 65%, #38bdf8 100%);
}

.elo-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem 0.9rem;
  border-bottom: 1px solid #f1f5f9;
}

.elo-emp {
  display: flex;
  align-items: center;
  gap: 0.8rem;
}

.elo-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 11px;
  background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
  color: #ffffff;
  flex-shrink: 0;
  box-shadow: 0 3px 8px rgba(2, 132, 199, 0.22);
}

::v-deep(.elo-badge .oxd-icon) {
  color: #ffffff !important;
  font-size: 1.05rem;
}

.elo-emp-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.45rem;
}

.elo-emp-name {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #0f172a;
}

.elo-id-pill {
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.12rem 0.5rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #475569;
  border: 1px solid #e2e8f0;
}

.elo-role-pill {
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.12rem 0.55rem;
  border-radius: 999px;
  background-color: #e0f2fe;
  color: #0369a1;
}

.elo-emp-sub {
  margin: 0.18rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.elo-managers {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.3rem;

  @media (max-width: 768px) {
    align-items: flex-start;
  }
}

.elo-mgr-caption {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}

.elo-mgr-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.elo-mgr-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.32rem 0.75rem;
  border-radius: 999px;
  background-color: #ecfdf5;
  border: 1px solid #a7f3d0;
  font-size: 12.5px;
  color: #065f46;
}

.elo-mgr-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background-color: #10b981;
}

.elo-mgr-name {
  font-weight: 600;
}

.elo-mgr-method {
  font-size: 11.5px;
  color: #047857;
}

.elo-mgr-empty {
  display: inline-flex;
  align-items: center;
  padding: 0.28rem 0.7rem;
  border-radius: 999px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  font-size: 12px;
  color: #64748b;
}

.elo-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.75rem;
  padding: 0.95rem 1.25rem;

  @media (max-width: 900px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.elo-kpi-box {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.7rem 0.9rem;

  &.--highlight {
    background-color: #f0f9ff;
    border-color: #bae6fd;
  }
}

.elo-kpi-label {
  display: block;
  font-size: 11.5px;
  font-weight: 500;
  color: #64748b;
}

.elo-kpi-val {
  margin-top: 0.25rem;
  font-size: 19px;
  font-weight: 600;
  color: #0f172a;
  font-variant-numeric: tabular-nums;

  &.--sky {
    color: #0284c7;
  }

  &.--warn {
    color: #d97706;
  }
}

.elo-kpi-unit {
  font-size: 12px;
  font-weight: 400;
  color: #64748b;
}

.elo-types-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.55rem;
  padding: 0.7rem 1.25rem 0.9rem;
  border-top: 1px solid #f1f5f9;
  background-color: #ffffff;
}

.elo-types-label {
  font-size: 12px;
  font-weight: 500;
  color: #64748b;
}

.elo-type-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.elo-type-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  padding: 0.25rem 0.65rem;
  border-radius: 999px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  font-size: 12px;
  color: #334155;
  font-variant-numeric: tabular-nums;
}

.elo-type-name {
  color: #475569;
  font-weight: 500;
}

.elo-type-rem {
  color: #0284c7;
  font-weight: 600;
}

.elo-type-meta {
  color: #64748b;
  font-size: 11.5px;
}
</style>
