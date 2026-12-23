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
    icon="file-earmark-text"
    tone="docs"
    :loading="isLoading"
    :empty="documents.length === 0"
    empty-text="No company documents uploaded"
    title="Company Documents"
  >
    <template #action>
      <a
        :href="
          isAdmin
            ? '/web/index.php/documents/viewDocuments'
            : '/web/index.php/documents/myDocuments'
        "
        class="doc-header-link"
        @click.prevent="openDocsList"
      >
        {{ isAdmin ? 'View All' : 'My Docs' }}
      </a>
    </template>
    <div v-if="documents.length > 0">
      <div
        v-if="!isAdmin && employeePendingCount > 0"
        class="doc-emp-alert-bar"
      >
        <b>Action Needed:</b> {{ employeePendingCount }} document(s) pending
        review in Documents &rarr; My Documents
      </div>

      <div v-if="isAdmin" class="doc-admin-chart-body">
        <div class="doc-breakdown-header">
          <span class="doc-breakdown-subtitle">
            Employee acknowledgement breakdown
          </span>
          <div class="doc-legend-row">
            <span class="doc-legend-item">
              <span class="doc-dot --green"></span>Approved
            </span>
            <span class="doc-legend-item">
              <span class="doc-dot --red"></span>Rejected
            </span>
            <span class="doc-legend-item">
              <span class="doc-dot --amber"></span>Pending
            </span>
          </div>
        </div>

        <div class="doc-widget-list">
          <div
            v-for="doc in documents"
            :key="doc.id"
            class="doc-widget-item --clickable"
            @click="openDocApprovals(doc.id)"
          >
            <div class="doc-widget-item-top">
              <span class="doc-widget-item-title">{{ doc.title }}</span>
              <span class="doc-bar-counts">
                <span class="--complete">{{ doc.approvedCount }} Approved</span>
                <span v-if="doc.rejectedCount > 0" class="--rejected">
                  &middot; {{ doc.rejectedCount }} Rejected
                </span>
                <span class="--waiting">
                  &middot; {{ doc.pendingCount }} Pending
                </span>
              </span>
            </div>
            <div class="doc-stacked-bar">
              <div
                class="doc-seg --green"
                :style="{
                  width: segPercent(doc.approvedCount, doc.totalEmployees),
                }"
              ></div>
              <div
                class="doc-seg --red"
                :style="{
                  width: segPercent(doc.rejectedCount, doc.totalEmployees),
                }"
              ></div>
              <div
                class="doc-seg --amber"
                :style="{
                  width: segPercent(doc.pendingCount, doc.totalEmployees),
                }"
              ></div>
            </div>
          </div>
        </div>
      </div>

      <div v-else class="doc-emp-chart-body">
        <div class="doc-stats-grid --four">
          <div class="doc-stat-pill --blue">
            <span class="doc-stat-num">{{ documents.length }}</span>
            <span class="doc-stat-lbl">Total</span>
          </div>
          <div class="doc-stat-pill --green">
            <span class="doc-stat-num">{{ employeeApprovedCount }}</span>
            <span class="doc-stat-lbl">Approved</span>
          </div>
          <div class="doc-stat-pill --red">
            <span class="doc-stat-num">{{ employeeRejectedCount }}</span>
            <span class="doc-stat-lbl">Rejected</span>
          </div>
          <div class="doc-stat-pill --amber">
            <span class="doc-stat-num">{{ employeePendingCount }}</span>
            <span class="doc-stat-lbl">Pending</span>
          </div>
        </div>

        <div class="doc-emp-pie-wrap">
          <oxd-pie-chart
            :data="employeePieDataset"
            cutout="55%"
            :aspect-ratio="false"
            :custom-legend="true"
            :custom-tooltip="true"
            wrapper-classes="doc-emp-pie"
          ></oxd-pie-chart>
        </div>
      </div>
    </div>
  </base-widget>
</template>

<script>
import {computed, onMounted, ref} from 'vue';
import {OxdPieChart} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@/core/util/helper/navigation';
import {fetchAdminDocumentsOverview} from '@/core/util/services/documents-overview.service';
import BaseWidget from '@/orangehrmDashboardPlugin/components/BaseWidget.vue';

export default {
  name: 'PendingDocumentsWidget',
  components: {
    'base-widget': BaseWidget,
    'oxd-pie-chart': OxdPieChart,
  },
  props: {
    isAdmin: {
      type: Boolean,
      default: false,
    },
  },
  setup(props) {
    const endpoint = props.isAdmin
      ? '/api/v2/documents/documents'
      : '/api/v2/documents/my-documents';
    const http = new APIService(window.appGlobal.baseUrl, endpoint);
    const isLoading = ref(false);
    const documents = ref([]);

    const fetchDocuments = () => {
      isLoading.value = true;
      const req = props.isAdmin
        ? fetchAdminDocumentsOverview()
        : http.getAll().then(({data}) => data.data || []);

      req
        .then((list) => {
          documents.value = list;
        })
        .catch(() => {
          documents.value = [];
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const adminApprovedTotal = computed(() =>
      documents.value.reduce((acc, d) => acc + (d.approvedCount || 0), 0),
    );
    const adminRejectedTotal = computed(() =>
      documents.value.reduce((acc, d) => acc + (d.rejectedCount || 0), 0),
    );
    const adminPendingTotal = computed(() =>
      documents.value.reduce((acc, d) => acc + (d.pendingCount || 0), 0),
    );

    const employeeApprovedCount = computed(
      () => documents.value.filter((d) => d.status === 'APPROVED').length,
    );
    const employeeRejectedCount = computed(
      () => documents.value.filter((d) => d.status === 'REJECTED').length,
    );
    const employeePendingCount = computed(
      () => documents.value.filter((d) => d.status === 'PENDING').length,
    );

    const employeePieDataset = computed(() => {
      return [
        {
          value: employeeApprovedCount.value,
          label: 'Approved',
          color: '#16a34a',
        },
        {
          value: employeePendingCount.value,
          label: 'Pending',
          color: '#b45309',
        },
        {
          value: employeeRejectedCount.value,
          label: 'Rejected',
          color: '#ef4444',
        },
      ].filter((item) => item.value > 0);
    });

    const segPercent = (count, total) => {
      if (!total || !count) return '0%';
      return `${Math.min(100, Math.round((count / total) * 100))}%`;
    };

    const openDocApprovals = (id) => {
      navigate('/documents/viewDocument/id/{id}', {id});
    };

    const openDocsList = () => {
      navigate(
        props.isAdmin ? '/documents/viewDocuments' : '/documents/myDocuments',
      );
    };

    onMounted(fetchDocuments);

    return {
      isLoading,
      documents,
      adminApprovedTotal,
      adminRejectedTotal,
      adminPendingTotal,
      employeeApprovedCount,
      employeeRejectedCount,
      employeePendingCount,
      employeePieDataset,
      segPercent,
      openDocApprovals,
      openDocsList,
    };
  },
};
</script>

<style lang="scss" scoped>
.doc-header-link {
  font-size: 0.75rem;
  font-weight: 600;
  color: #0284c7;
  text-decoration: none;
  white-space: nowrap;

  &:hover {
    text-decoration: underline;
  }
}
.doc-emp-alert-bar {
  margin-bottom: 0.55rem;
  padding: 0.45rem 0.65rem;
  border-radius: 0.5rem;
  background-color: #fffbeb;
  border: 1px solid #f59e0b;
  color: #92400e;
  font-size: 0.72rem;
}
.doc-stats-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.45rem;
  margin-bottom: 0.6rem;

  &.--four {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    @media (max-width: 480px) {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
}
.doc-breakdown-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.35rem 0.5rem;
  margin-bottom: 0.6rem;
}
.doc-breakdown-subtitle {
  font-size: 0.74rem;
  font-weight: 600;
  color: #64748b;
}
.doc-stat-pill {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0.4rem 0.2rem;
  border-radius: 0.5rem;

  &.--blue {
    background-color: #e0f2fe;
    color: #0369a1;
  }
  &.--green {
    background-color: #dcfce7;
    color: #15803d;
  }
  &.--red {
    background-color: #fee2e2;
    color: #b91c1c;
  }
  &.--amber {
    background-color: #fef3c7;
    color: #b45309;
  }
}
.doc-stat-num {
  font-size: 1rem;
  font-weight: 800;
}
.doc-stat-lbl {
  font-size: 0.65rem;
  font-weight: 600;
}
.doc-legend-row {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  font-size: 0.68rem;
  font-weight: 600;
  color: #475569;
}
.doc-legend-item {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
.doc-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  &.--green {
    background-color: #16a34a;
  }
  &.--red {
    background-color: #ef4444;
  }
  &.--amber {
    background-color: #b45309;
  }
}
.doc-widget-list {
  display: flex;
  flex-direction: column;
  max-height: 280px;
  overflow-y: auto;
}
.doc-widget-item {
  padding: 0.65rem 0.35rem;
  border-bottom: 1px solid #f1f5f9;
  border-radius: 0.45rem;
  &:last-child {
    border-bottom: none;
  }
  &.--clickable {
    cursor: pointer;
    transition: background-color 0.12s ease;
    &:hover {
      background-color: #f8fafc;
    }
  }
}
.doc-widget-item-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.4rem;
}
.doc-widget-item-title {
  font-size: 0.8rem;
  font-weight: 600;
  color: #0f172a;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.doc-bar-counts {
  font-size: 0.7rem;
  font-weight: 600;
  flex-shrink: 0;
  font-variant-numeric: tabular-nums;
}
.--complete {
  color: #15803d;
}
.--waiting {
  color: #b45309;
}
.--rejected {
  color: #b91c1c;
}
.doc-stacked-bar {
  display: flex;
  width: 100%;
  height: 7px;
  border-radius: 999px;
  background-color: #f1f5f9;
  overflow: hidden;
}
.doc-seg {
  height: 100%;
  transition: width 0.25s ease;
  &.--green {
    background-color: #10b981;
  }
  &.--red {
    background-color: #ef4444;
  }
  &.--amber {
    background-color: #f59e0b;
  }
}
.doc-emp-pie-wrap {
  width: 100%;
  max-width: 340px;
  margin: 0 auto;
}
.doc-emp-pie {
  height: 195px;
}
</style>
