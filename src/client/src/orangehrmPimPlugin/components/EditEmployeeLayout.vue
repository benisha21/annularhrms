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
  <div class="orangehrm-background-container emp-shell">
    <div v-if="!isSelfProfile" class="emp-breadcrumb-bar">
      <button type="button" class="emp-crumb-back" @click="onBackToList">
        <oxd-icon name="arrow-left" class="emp-crumb-icon" />
        <span>Employee Directory</span>
      </button>
      <span class="emp-crumb-sep">/</span>
      <span class="emp-crumb-current">
        {{ employeeName || 'Employee Profile' }}
      </span>
    </div>

    <div class="emp-hero-card">
      <div class="emp-hero-banner">
        <div class="emp-hero-banner-pattern"></div>
      </div>

      <div class="emp-hero-body">
        <div class="emp-hero-identity">
          <div
            class="emp-summary-avatar-wrap"
            title="Click to update photo"
            @click="onClickProfilePic"
          >
            <div class="emp-summary-avatar">
              <img
                v-if="hasCustomPhoto && !photoLoadError"
                alt="profile picture"
                class="emp-summary-img"
                :src="imgSrc"
                @error="photoLoadError = true"
              />
              <span v-else class="emp-summary-initials">
                {{ employeeInitials }}
              </span>
            </div>
            <span class="emp-avatar-cam-badge">
              <oxd-icon name="camera-fill" />
            </span>
          </div>

          <div class="emp-summary-text">
            <div class="emp-summary-title-row">
              <h4 class="emp-summary-name">
                {{ employeeName || 'Employee Profile' }}
              </h4>
              <span
                class="emp-summary-status-pill"
                :class="isCurrentEmp ? '--active' : '--past'"
              >
                <span class="emp-status-dot"></span>
                {{ isCurrentEmp ? 'Active' : $t('general.past_employee') }}
              </span>
            </div>
            <div class="emp-summary-meta-row">
              <span v-if="employeeCode" class="emp-summary-meta-chip">
                <oxd-icon name="person-badge" class="emp-meta-icon" />
                <span>ID {{ employeeCode }}</span>
              </span>
              <span v-if="jobTitleLabel" class="emp-summary-meta-chip">
                <oxd-icon name="briefcase" class="emp-meta-icon" />
                <span>{{ jobTitleLabel }}</span>
              </span>
              <span v-if="workEmailLabel" class="emp-summary-meta-chip">
                <oxd-icon name="envelope" class="emp-meta-icon" />
                <span>{{ workEmailLabel }}</span>
              </span>
            </div>
          </div>
        </div>

        <div v-if="canEditScreen" class="emp-hero-actions">
          <div class="emp-mode-switch">
            <button
              type="button"
              class="emp-mode-btn"
              :class="{'--active': !isEditMode}"
              @click="setEditMode(false)"
            >
              <oxd-icon name="eye" class="emp-mode-icon" />
              <span>View</span>
            </button>
            <button
              type="button"
              class="emp-mode-btn"
              :class="{'--active': isEditMode}"
              @click="setEditMode(true)"
            >
              <oxd-icon name="pencil-fill" class="emp-mode-icon" />
              <span>{{ editLabel }}</span>
            </button>
          </div>
        </div>
      </div>

      <div class="emp-hero-tabs">
        <tabs-navigation :tabs="tabs"></tabs-navigation>
      </div>
    </div>

    <div class="emp-main-canvas">
      <div :class="{'emp-slot-panel': !usesCustomCards}">
        <slot></slot>
      </div>
      <profile-custom-fields
        v-if="screen !== 'default'"
        :employee-id="employeeId"
        :screen="screen"
      ></profile-custom-fields>
      <profile-attachments
        v-if="screen !== 'default' && screen !== 'qualifications'"
        :employee-id="employeeId"
        :allowed-file-types="allowedFileTypes"
        :max-file-size="maxFileSize"
        :screen="screen"
      ></profile-attachments>
    </div>
  </div>
</template>

<script>
import {computed, ref} from 'vue';
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import TabsNavigation from '@/orangehrmPimPlugin/components/TabsNavigation';
import ProfileAttachments from '@/orangehrmPimPlugin/components/ProfileAttachments';
import ProfileCustomFields from '@/orangehrmPimPlugin/components/ProfileCustomFields';
import useEmployeeEditMode from '@/orangehrmPimPlugin/util/composable/useEmployeeEditMode';

const defaultPic = `${window.appGlobal.publicPath}/images/default-photo.png`;

export default {
  name: 'EditEmployeeLayout',
  components: {
    'oxd-icon': OxdIcon,
    'tabs-navigation': TabsNavigation,
    'profile-attachments': ProfileAttachments,
    'profile-custom-fields': ProfileCustomFields,
  },
  props: {
    employeeId: {
      type: String,
      required: true,
    },
    tabs: {
      type: Array,
      required: true,
    },
    allowedFileTypes: {
      type: Array,
      required: true,
    },
    maxFileSize: {
      type: Number,
      required: true,
    },
    editLabel: {
      type: String,
      default: 'Edit Profile',
    },
    screen: {
      type: String,
      default: 'default',
      validator(value) {
        return [
          'default',
          'personal',
          'contact',
          'emergency',
          'dependents',
          'immigration',
          'qualifications',
          'tax',
          'salary',
          'job',
          'report-to',
          'membership',
        ].includes(value);
      },
    },
  },
  setup(props) {
    const employeeName = ref('');
    const employeeCode = ref('');
    const jobTitleLabel = ref('');
    const workEmailLabel = ref('');
    const isCurrentEmp = ref(true);
    const hasCustomPhoto = ref(false);
    const photoLoadError = ref(false);
    const {isEditMode, setEditMode} = useEmployeeEditMode();

    const employeeInitials = computed(() => {
      const parts = String(employeeName.value || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
      if (parts.length === 0) return 'EM';
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
      return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    });

    const usesCustomCards = computed(() =>
      ['personal', 'contact', 'job'].includes(props.screen),
    );

    const isSelfProfile = computed(
      () =>
        (typeof window !== 'undefined' &&
          window.location.pathname.includes('viewMyDetails')) ||
        (props.tabs || []).some((t) =>
          String(t?.url || '').includes('viewMyDetails'),
        ),
    );

    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/pim/employees',
    );

    http.get(props.employeeId).then(({data}) => {
      const d = data.data || {};
      employeeName.value = [d.firstName, d.middleName, d.lastName]
        .filter(Boolean)
        .join(' ');
      employeeCode.value = d.employeeId || '';
      isCurrentEmp.value = d.terminationId ? false : true;
    });

    const imgSrc = computed(() => {
      return props.employeeId
        ? `${window.appGlobal.baseUrl}/pim/viewPhoto/empNumber/${props.employeeId}`
        : defaultPic;
    });

    if (props.employeeId && typeof window !== 'undefined') {
      fetch(imgSrc.value, {method: 'HEAD', credentials: 'same-origin'})
        .then((res) => {
          hasCustomPhoto.value =
            res.ok && res.headers.get('X-Is-Default-Photo') !== '1';
        })
        .catch(() => {
          hasCustomPhoto.value = false;
        });
    }

    const onClickProfilePic = () => {
      navigate('/pim/viewPhotograph/empNumber/{empNumber}', {
        empNumber: props.employeeId,
      });
    };

    const onBackToList = () => {
      navigate('/pim/viewEmployeeList');
    };

    return {
      imgSrc,
      employeeName,
      employeeCode,
      jobTitleLabel,
      workEmailLabel,
      employeeInitials,
      hasCustomPhoto,
      photoLoadError,
      isCurrentEmp,
      isEditMode,
      setEditMode,
      usesCustomCards,
      isSelfProfile,
      onClickProfilePic,
      onBackToList,
    };
  },
  computed: {
    canEditScreen() {
      const canChange = (group) =>
        this.$can.create(group) ||
        this.$can.update(group) ||
        this.$can.delete(group);
      switch (this.screen) {
        case 'personal':
          return this.$can.update('personal_information') || this.isSelfProfile;
        case 'job':
          return this.$can.update('job_details');
        case 'report-to':
          return canChange('supervisor') || canChange('subordinates');
        default:
          return true;
      }
    },
  },
};
</script>

<style lang="scss" scoped>
.emp-shell {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding-bottom: 1.5rem;
}

.emp-breadcrumb-bar {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0 0.15rem;
}

.emp-crumb-back {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.34rem 0.72rem;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #334155;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  transition: all 0.15s ease;

  &:hover {
    border-color: #7dd3fc;
    color: #0284c7;
    background: #f0f9ff;
  }
}

.emp-crumb-icon {
  font-size: 12.5px;
  color: #0284c7;
}

.emp-crumb-sep {
  color: #cbd5e1;
  font-size: 13px;
}

.emp-crumb-current {
  font-size: 13px;
  font-weight: 500;
  color: #64748b;
}

.emp-hero-card {
  background: #ffffff;
  border-radius: 16px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
  overflow: hidden;
}

.emp-hero-banner {
  position: relative;
  height: 76px;
  background: linear-gradient(120deg, #0369a1 0%, #0284c7 52%, #38bdf8 100%);
  overflow: hidden;
}

.emp-hero-banner-pattern {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(
      circle at 82% 28%,
      rgba(255, 255, 255, 0.24) 0,
      transparent 34%
    ),
    radial-gradient(
      circle at 18% 90%,
      rgba(255, 255, 255, 0.16) 0,
      transparent 28%
    );
}

.emp-hero-body {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  padding: 0 1.6rem 1.25rem;
}

.emp-hero-identity {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 1.15rem;
  min-width: 0;
}

.emp-summary-avatar-wrap {
  position: relative;
  margin-top: -36px;
  cursor: pointer;
  flex-shrink: 0;

  &:hover .emp-avatar-cam-badge {
    background: #0284c7;
    color: #ffffff;
    transform: scale(1.06);
  }
}

.emp-summary-avatar {
  width: 84px;
  height: 84px;
  border-radius: 50%;
  overflow: hidden;
  border: 4px solid #ffffff;
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.14);
  background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%);
  display: flex;
  align-items: center;
  justify-content: center;
}

.emp-summary-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.emp-summary-initials {
  color: #ffffff;
  font-size: 26px;
  font-weight: 600;
  letter-spacing: 0.03em;
}

.emp-avatar-cam-badge {
  position: absolute;
  right: 0;
  bottom: 0;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: #ffffff;
  color: #0284c7;
  border: 1.5px solid #e2e8f0;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.14);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11.5px;
  transition: all 0.16s ease;
}

.emp-summary-text {
  padding-top: 0.55rem;
  min-width: 0;
}

.emp-summary-title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem;
}

.emp-summary-name {
  margin: 0;
  font-size: 21px;
  font-weight: 600;
  color: #0f172a;
  letter-spacing: -0.02em;
  line-height: 1.25;
}

.emp-summary-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.18rem 0.65rem;
  border-radius: 999px;

  .emp-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
  }

  &.--active {
    background: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;
    .emp-status-dot {
      background: #10b981;
    }
  }

  &.--past {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    .emp-status-dot {
      background: #ef4444;
    }
  }
}

.emp-summary-meta-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  margin-top: 0.35rem;
}

.emp-summary-meta-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 12px;
  font-weight: 500;
  color: #475569;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  padding: 0.16rem 0.58rem;
  border-radius: 6px;
  font-variant-numeric: tabular-nums;
}

.emp-meta-icon {
  font-size: 12px;
  color: #0284c7;
}

.emp-hero-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding-top: 0.5rem;
}

.emp-mode-switch {
  display: inline-flex;
  padding: 4px;
  border-radius: 10px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  gap: 3px;
}

.emp-mode-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.38rem;
  padding: 0.44rem 1rem;
  border-radius: 7px;
  border: none;
  background: transparent;
  color: #64748b;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.16s ease;

  &.--active {
    background: #ffffff;
    color: #0284c7;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
  }

  &:not(.--active):hover {
    color: #0f172a;
  }
}

.emp-mode-icon {
  font-size: 12.5px;
}

.emp-hero-tabs {
  padding: 0 1.4rem;
  border-top: 1px solid #f1f5f9;
  background: #ffffff;
}

.emp-main-canvas {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;

  .emp-slot-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    padding-bottom: 0.5rem;

    :deep(.orangehrm-horizontal-padding) {
      padding: 1.15rem 1.35rem 0.65rem;
    }

    :deep(.orangehrm-container) {
      padding: 0 1rem 0.85rem;
    }
  }

  :deep(.orangehrm-attachment),
  :deep(.orangehrm-custom-fields) {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;

    > .oxd-divider {
      display: none;
    }

    .orangehrm-horizontal-padding {
      padding: 1.05rem 1.35rem 0.6rem;
    }

    .orangehrm-container {
      padding: 0 1rem 1rem;
    }
  }
}
</style>
