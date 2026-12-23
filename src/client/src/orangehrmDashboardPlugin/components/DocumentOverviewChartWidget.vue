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
    tone="docs"
    :loading="isLoading"
    :empty="documents.length === 0"
    empty-text="No company documents uploaded yet"
    title="Document Approvals Analytics"
  >
    <template #action>
      <a
        href="/web/index.php/documents/viewDocuments"
        class="chart-header-link"
        @click.prevent="goTo('/documents/viewDocuments')"
      >
        Manage Docs
      </a>
    </template>
    <div v-if="documents.length > 0" class="chart-widget-wrap">
      <div class="chart-kpi-strip">
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ documents.length }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --total"></span>Documents
          </span>
        </div>
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ totals.approved }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --approved"></span>Approved
          </span>
        </div>
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ totals.rejected }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --rejected"></span>Rejected
          </span>
        </div>
        <div class="chart-kpi-pill">
          <span class="kpi-num">{{ totals.pending }}</span>
          <span class="kpi-lbl">
            <span class="kpi-dot --pending"></span>Pending
          </span>
        </div>
      </div>

      <div class="admin-doc-chart-wrap">
        <oxd-pie-chart
          :data="dataset"
          cutout="55%"
          :aspect-ratio="false"
          :custom-legend="true"
          :custom-tooltip="true"
          wrapper-classes="admin-doc-pie-chart"
        ></oxd-pie-chart>
      </div>
    </div>
  </base-widget>
</template>

<script>
import {computed, onMounted, ref} from 'vue';
import {OxdPieChart} from '@ohrm/oxd';
import {fetchAdminDocumentsOverview} from '@/core/util/services/documents-overview.service';
import {navigate} from '@/core/util/helper/navigation';
import BaseWidget from '@/orangehrmDashboardPlugin/components/BaseWidget.vue';

export default {
  name: 'DocumentOverviewChartWidget',
  components: {
    'base-widget': BaseWidget,
    'oxd-pie-chart': OxdPieChart,
  },
  setup() {
    const isLoading = ref(false);
    const documents = ref([]);

    const totals = computed(() => {
      return documents.value.reduce(
        (acc, doc) => {
          acc.approved += doc.approvedCount || 0;
          acc.rejected += doc.rejectedCount || 0;
          acc.pending += doc.pendingCount || 0;
          return acc;
        },
        {approved: 0, rejected: 0, pending: 0},
      );
    });

    const dataset = computed(() => {
      if (documents.value.length === 0) return [];
      const items = [
        {
          value: totals.value.approved,
          label: 'Approved',
          color: '#10b981',
        },
        {
          value: totals.value.pending,
          label: 'Pending',
          color: '#f59e0b',
        },
        {
          value: totals.value.rejected,
          label: 'Rejected',
          color: '#ef4444',
        },
      ];
      return items.filter((item) => item.value > 0);
    });

    const fetchDocs = () => {
      isLoading.value = true;
      fetchAdminDocumentsOverview()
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

    const goTo = (path) => {
      navigate(path);
    };

    onMounted(fetchDocs);

    return {
      isLoading,
      documents,
      totals,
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
  &.--approved {
    background-color: #10b981;
  }
  &.--rejected {
    background-color: #ef4444;
  }
  &.--pending {
    background-color: #f59e0b;
  }
}
.admin-doc-chart-wrap {
  width: 100%;
  max-width: 440px;
  margin: 0 auto;
}
.admin-doc-pie-chart {
  height: 215px;
}
</style>
