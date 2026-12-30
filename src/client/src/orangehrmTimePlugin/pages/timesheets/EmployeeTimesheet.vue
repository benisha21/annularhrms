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
  <div class="tsm-page">
    <!-- Executive Header -->
    <div class="tsm-hero">
      <div class="tsm-hero-accent"></div>
      <div class="tsm-hero-main">
        <div class="tsm-brand">
          <div class="tsm-badge-icon">
            <oxd-icon name="clock-history" />
          </div>
          <div>
            <div class="tsm-title-row">
              <h2 class="tsm-title">Time Sheet Master List</h2>
              <span class="tsm-pill">{{ rows.length }} Employees</span>
            </div>
            <p class="tsm-sub">
              Unified timesheet submission, approvals, attendance hours, and
              reporting across all employees
            </p>
          </div>
        </div>

        <div class="tsm-hero-actions">
          <button
            type="button"
            class="tsm-btn --outline"
            :disabled="filteredRows.length === 0"
            @click="downloadCsv"
          >
            <oxd-icon name="download" />
            <span>Download CSV Report</span>
          </button>
        </div>
      </div>

      <!-- KPI Cards Strip -->
      <div class="tsm-kpi-grid">
        <div class="tsm-kpi-card">
          <span class="tsm-kpi-label">Employees</span>
          <strong class="tsm-kpi-val">{{ summary.totalEmployees }}</strong>
        </div>
        <div class="tsm-kpi-card">
          <span class="tsm-kpi-label">Pending Approval</span>
          <strong class="tsm-kpi-val --amber">{{ summary.submitted }}</strong>
        </div>
        <div class="tsm-kpi-card">
          <span class="tsm-kpi-label">Approved</span>
          <strong class="tsm-kpi-val --emerald">{{ summary.approved }}</strong>
        </div>
        <div class="tsm-kpi-card">
          <span class="tsm-kpi-label">Not Submitted</span>
          <strong class="tsm-kpi-val --slate">
            {{ summary.notSubmitted + summary.notCreated }}
          </strong>
        </div>
        <div class="tsm-kpi-card">
          <span class="tsm-kpi-label">Total Timesheet Hrs</span>
          <strong class="tsm-kpi-val --sky">{{
            summary.totalTimesheetHours
          }}</strong>
        </div>
        <div class="tsm-kpi-card">
          <span class="tsm-kpi-label">Total Attendance Hrs</span>
          <strong class="tsm-kpi-val --indigo">{{
            summary.totalAttendanceHours
          }}</strong>
        </div>
      </div>
    </div>

    <!-- Filters Bar -->
    <div class="tsm-card">
      <oxd-form class="tsm-filter-grid">
        <div class="tsm-field">
          <label>Quick Search</label>
          <input
            v-model.trim="searchQuery"
            type="text"
            class="tsm-input"
            placeholder="Employee name, ID, job title..."
          />
        </div>
        <div class="tsm-field">
          <label>From Date</label>
          <date-input
            v-model="filters.fromDate"
            @update:model-value="loadMasterList"
          />
        </div>
        <div class="tsm-field">
          <label>To Date</label>
          <date-input
            v-model="filters.toDate"
            @update:model-value="loadMasterList"
          />
        </div>
        <div class="tsm-field">
          <label>Timesheet Status</label>
          <select
            v-model="filters.state"
            class="tsm-input"
            @change="loadMasterList"
          >
            <option value="ALL">All Statuses</option>
            <option value="SUBMITTED">Submitted (Pending Approval)</option>
            <option value="APPROVED">Approved</option>
            <option value="REJECTED">Rejected</option>
            <option value="NOT SUBMITTED">Not Submitted</option>
            <option value="NOT CREATED">Not Created</option>
          </select>
        </div>
        <div class="tsm-field tsm-quick-presets">
          <label>Period Presets</label>
          <div class="tsm-preset-btns">
            <button type="button" class="tsm-preset-btn" @click="setThisWeek">
              This Week
            </button>
            <button type="button" class="tsm-preset-btn" @click="setPrevWeek">
              Last Week
            </button>
            <button type="button" class="tsm-preset-btn" @click="setThisMonth">
              This Month
            </button>
          </div>
        </div>
      </oxd-form>
    </div>

    <!-- Master Table -->
    <div class="tsm-card">
      <div v-if="isLoading" class="tsm-loading">
        Loading Time Sheet Master List...
      </div>
      <div v-else-if="filteredRows.length === 0" class="tsm-empty">
        No employee timesheet records match the selected filters.
      </div>
      <div v-else class="tsm-table-wrap">
        <table class="tsm-table">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Role</th>
              <th>Timesheet Period</th>
              <th>Submission &amp; Approval Status</th>
              <th>Logged Hours</th>
              <th>Attendance Hours</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filteredRows" :key="row.empNumber">
              <td>
                <div class="tsm-emp-cell">
                  <strong>{{ row.name }}</strong>
                  <span class="tsm-emp-meta">
                    {{ row.employeeId || '—' }}
                    <template v-if="row.jobTitle">
                      &middot; {{ row.jobTitle }}
                    </template>
                  </span>
                </div>
              </td>
              <td>{{ row.userRole || '—' }}</td>
              <td>{{ row.startDate }} to {{ row.endDate }}</td>
              <td>
                <span class="tsm-status-pill" :class="getStateTone(row.state)">
                  {{ formatStateLabel(row.state) }}
                </span>
              </td>
              <td>
                <strong>{{ row.timesheetHours }}</strong> hrs
              </td>
              <td>
                <div class="tsm-att-cell">
                  <strong>{{ row.attendanceHours }}</strong> hrs
                  <span class="tsm-emp-meta">
                    ({{ row.punchCount }} punch{{
                      row.punchCount === 1 ? '' : 'es'
                    }})
                    <template v-if="row.isPunchedIn">
                      &middot; Live In
                    </template>
                  </span>
                </div>
              </td>
              <td>
                <div class="tsm-action-row">
                  <button
                    type="button"
                    class="tsm-act-btn --view"
                    @click="viewEmployeeTimesheet(row)"
                  >
                    View Timesheet
                  </button>
                  <button
                    v-if="row.canApprove"
                    type="button"
                    class="tsm-act-btn --approve"
                    @click="performTimesheetAction(row, 'APPROVE')"
                  >
                    Approve
                  </button>
                  <button
                    v-if="row.canReject"
                    type="button"
                    class="tsm-act-btn --reject"
                    @click="performTimesheetAction(row, 'REJECT')"
                  >
                    Reject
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
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import useToast from '@/core/util/composable/useToast';
import {formatDate} from '@ohrm/core/util/helper/datefns';

const getWeekRange = (offsetDays = 0) => {
  const now = new Date();
  now.setDate(now.getDate() + offsetDays);
  const day = now.getDay();
  const diffToMonday = day === 0 ? -6 : 1 - day;
  const mon = new Date(now);
  mon.setDate(now.getDate() + diffToMonday);
  const sun = new Date(mon);
  sun.setDate(mon.getDate() + 6);
  return {
    fromDate: formatDate(mon, 'yyyy-MM-dd'),
    toDate: formatDate(sun, 'yyyy-MM-dd'),
  };
};

export default {
  name: 'TimeSheetMasterList',
  components: {
    'oxd-icon': OxdIcon,
  },
  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/time/master-list',
    );
    const toast = useToast();
    const isLoading = ref(false);
    const searchQuery = ref('');
    const rows = ref([]);
    const initialWeek = getWeekRange(0);

    const filters = ref({
      fromDate: initialWeek.fromDate,
      toDate: initialWeek.toDate,
      state: 'ALL',
    });

    const summary = ref({
      totalEmployees: 0,
      submitted: 0,
      approved: 0,
      rejected: 0,
      notSubmitted: 0,
      notCreated: 0,
      totalTimesheetHours: '00:00',
      totalAttendanceHours: '00:00',
    });

    const loadMasterList = () => {
      isLoading.value = true;
      http
        .getAll({
          fromDate: filters.value.fromDate || undefined,
          toDate: filters.value.toDate || undefined,
          state: filters.value.state || 'ALL',
        })
        .then(({data}) => {
          rows.value = data?.data || [];
          if (data?.meta?.summary) {
            summary.value = data.meta.summary;
          }
        })
        .catch(() => {
          rows.value = [];
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const filteredRows = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      if (!q) return rows.value;
      return rows.value.filter(
        (r) =>
          String(r.name || '')
            .toLowerCase()
            .includes(q) ||
          String(r.employeeId || '')
            .toLowerCase()
            .includes(q) ||
          String(r.jobTitle || '')
            .toLowerCase()
            .includes(q) ||
          String(r.userRole || '')
            .toLowerCase()
            .includes(q),
      );
    });

    const setThisWeek = () => {
      const w = getWeekRange(0);
      filters.value.fromDate = w.fromDate;
      filters.value.toDate = w.toDate;
      loadMasterList();
    };

    const setPrevWeek = () => {
      const w = getWeekRange(-7);
      filters.value.fromDate = w.fromDate;
      filters.value.toDate = w.toDate;
      loadMasterList();
    };

    const setThisMonth = () => {
      const now = new Date();
      const first = new Date(now.getFullYear(), now.getMonth(), 1);
      const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
      filters.value.fromDate = formatDate(first, 'yyyy-MM-dd');
      filters.value.toDate = formatDate(last, 'yyyy-MM-dd');
      loadMasterList();
    };

    const formatStateLabel = (state) => {
      if (state === 'SUBMITTED') return 'Pending Approval';
      if (state === 'APPROVED') return 'Approved';
      if (state === 'REJECTED') return 'Rejected';
      if (state === 'NOT SUBMITTED') return 'Not Submitted';
      return 'Not Created';
    };

    const getStateTone = (state) => {
      if (state === 'SUBMITTED') return '--amber';
      if (state === 'APPROVED') return '--emerald';
      if (state === 'REJECTED') return '--rose';
      return '--slate';
    };

    const viewEmployeeTimesheet = (row) => {
      navigate(
        '/time/viewTimesheet/employeeId/{id}',
        {id: row.empNumber},
        {startDate: row.startDate || filters.value.fromDate},
      );
    };

    const performTimesheetAction = (row, action) => {
      if (!row.timesheetId) return;
      isLoading.value = true;
      http
        .request({
          method: 'PUT',
          url: `/api/v2/time/employees/${row.empNumber}/timesheets/${row.timesheetId}`,
          data: {action},
        })
        .then(() => {
          toast.updateSuccess();
          loadMasterList();
        })
        .catch(() => {
          isLoading.value = false;
        });
    };

    const downloadCsv = () => {
      const escape = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
      const headers = [
        'Employee ID',
        'Employee Name',
        'Role',
        'Job Title',
        'Period Start',
        'Period End',
        'Timesheet Status',
        'Logged Hours',
        'Attendance Hours',
        'Punch Count',
      ];
      const csvRows = filteredRows.value.map((r) => [
        r.employeeId,
        r.name,
        r.userRole,
        r.jobTitle,
        r.startDate,
        r.endDate,
        formatStateLabel(r.state),
        r.timesheetHours,
        r.attendanceHours,
        r.punchCount,
      ]);
      const csv = [
        headers.map(escape).join(','),
        ...csvRows.map((r) => r.map(escape).join(',')),
      ].join('\n');
      const blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = `timesheet-master-list-${filters.value.fromDate}-to-${filters.value.toDate}.csv`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    };

    onBeforeMount(() => {
      loadMasterList();
    });

    return {
      isLoading,
      searchQuery,
      rows,
      filters,
      summary,
      filteredRows,
      loadMasterList,
      setThisWeek,
      setPrevWeek,
      setThisMonth,
      formatStateLabel,
      getStateTone,
      viewEmployeeTimesheet,
      performTimesheetAction,
      downloadCsv,
    };
  },
};
</script>

<style lang="scss" scoped>
.tsm-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  font-family: $oxd-font-family;
}

.tsm-hero {
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 70%);
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}

.tsm-hero-accent {
  height: 4px;
  background: linear-gradient(90deg, #0369a1 0%, #0284c7 52%, #38bdf8 100%);
}

.tsm-hero-main {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  padding: 1.15rem 1.35rem;
}

.tsm-brand {
  display: flex;
  align-items: center;
  gap: 0.9rem;
}

.tsm-badge-icon {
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

.tsm-title-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.tsm-title {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
}

.tsm-pill {
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
  background: #e0f2fe;
  color: #0369a1;
}

.tsm-sub {
  margin: 0.2rem 0 0;
  font-size: 12.5px;
  color: #64748b;
}

.tsm-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  height: 36px;
  padding: 0 0.95rem;
  border-radius: 9px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #0f172a;

  &:disabled {
    opacity: 0.55;
    cursor: not-allowed;
  }
}

.tsm-kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.75rem;
  padding: 0 1.35rem 1.2rem;
}

.tsm-kpi-card {
  padding: 0.75rem 0.9rem;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.tsm-kpi-label {
  font-size: 11.5px;
  font-weight: 600;
  color: #64748b;
}

.tsm-kpi-val {
  font-size: 19px;
  font-weight: 700;
  color: #0f172a;

  &.--amber {
    color: #d97706;
  }
  &.--emerald {
    color: #059669;
  }
  &.--sky {
    color: #0284c7;
  }
  &.--indigo {
    color: #4f46e5;
  }
  &.--slate {
    color: #475569;
  }
}

.tsm-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.1rem 1.25rem;
}

.tsm-filter-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.75rem;
  align-items: start;
}

.tsm-field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;

  label {
    font-size: 12px;
    font-weight: 600;
    color: #334155;
  }
}

.tsm-input {
  height: 45px;
  padding: 0 0.75rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 13px;
  color: #0f172a;
  background: #ffffff;
}

.tsm-preset-btns {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.tsm-preset-btn {
  height: 38px;
  padding: 0 0.65rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  color: #334155;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;

  &:hover {
    border-color: #0284c7;
    color: #0369a1;
    background: #e0f2fe;
  }
}

.tsm-table-wrap {
  overflow-x: auto;
}

.tsm-table {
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
}

.tsm-emp-cell,
.tsm-att-cell {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.tsm-emp-meta {
  font-size: 11.5px;
  color: #64748b;
}

.tsm-status-pill {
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
  &.--rose {
    background: #fee2e2;
    color: #b91c1c;
  }
  &.--slate {
    background: #f1f5f9;
    color: #475569;
  }
}

.tsm-action-row {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.tsm-act-btn {
  padding: 0.3rem 0.65rem;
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
}

.tsm-loading,
.tsm-empty {
  padding: 1.5rem;
  text-align: center;
  color: #64748b;
  font-size: 13px;
}
</style>
