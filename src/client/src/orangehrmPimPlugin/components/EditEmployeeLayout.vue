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
  <div class="orangehrm-background-container">
    <div class="orangehrm-card-container emp-profile-card">
      <div class="emp-profile-topbar">
        <div class="emp-profile-topbar-left">
          <button
            v-if="!isSelfProfile"
            type="button"
            class="emp-back-btn"
            @click="onBackToList"
          >
            <oxd-icon name="arrow-left" class="emp-back-icon" />
            <span>Employee List</span>
          </button>
          <div class="emp-profile-summary">
            <div
              class="emp-summary-avatar"
              title="Click to update photo"
              @click="onClickProfilePic"
            >
              <img
                alt="profile picture"
                class="emp-summary-img"
                :src="imgSrc"
              />
            </div>
            <div class="emp-summary-text">
              <div class="emp-summary-title-row">
                <h5 class="emp-summary-name">
                  {{ employeeName || 'Employee' }}
                </h5>
                <span v-if="employeeCode" class="emp-summary-id-pill">
                  ID: {{ employeeCode }}
                </span>
                <span
                  class="emp-summary-status-pill"
                  :class="isCurrentEmp ? '--active' : '--past'"
                >
                  {{ isCurrentEmp ? 'Active' : $t('general.past_employee') }}
                </span>
              </div>
              <p class="emp-summary-sub">
                {{
                  isEditMode
                    ? 'Editing employee profile — save changes per section'
                    : 'Viewing employee profile details'
                }}
              </p>
            </div>
          </div>
        </div>

        <div class="emp-profile-topbar-right">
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
              <span>Edit</span>
            </button>
          </div>
        </div>
      </div>

      <div class="orangehrm-edit-employee">
        <div class="orangehrm-edit-employee-navigation">
          <tabs-navigation :tabs="tabs"></tabs-navigation>
        </div>
        <div class="orangehrm-edit-employee-content">
          <slot></slot>
          <profile-custom-fields
            v-if="screen !== 'default'"
            :employee-id="employeeId"
            :screen="screen"
          ></profile-custom-fields>
          <profile-attachments
            v-if="screen !== 'default'"
            :employee-id="employeeId"
            :allowed-file-types="allowedFileTypes"
            :max-file-size="maxFileSize"
            :screen="screen"
          ></profile-attachments>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import {computed, provide, ref} from 'vue';
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import TabsNavigation from '@/orangehrmPimPlugin/components/TabsNavigation';
import ProfileAttachments from '@/orangehrmPimPlugin/components/ProfileAttachments';
import ProfileCustomFields from '@/orangehrmPimPlugin/components/ProfileCustomFields';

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
    const isCurrentEmp = ref(true);
    const initialMode =
      typeof window !== 'undefined' &&
      new URLSearchParams(window.location.search).get('mode') === 'edit';
    const isEditMode = ref(initialMode);

    const setEditMode = (value) => {
      const next = Boolean(value);
      isEditMode.value = next;
      if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        if (next) {
          url.searchParams.set('mode', 'edit');
        } else {
          url.searchParams.delete('mode');
        }
        window.history.replaceState({}, '', url.toString());
      }
    };

    provide('employeeEditMode', {
      isEditMode,
      setEditMode,
    });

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
      isCurrentEmp,
      isEditMode,
      setEditMode,
      isSelfProfile,
      onClickProfilePic,
      onBackToList,
    };
  },
};
</script>

<style lang="scss" scoped>
.emp-profile-card {
  padding: 0;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}

.emp-profile-topbar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.35rem;
  background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
  border-bottom: 1px solid #e2e8f0;
}

.emp-profile-topbar-left {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem;
  min-width: 0;
}

.emp-back-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.42rem 0.8rem;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #334155;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #0284c7;
  }
}

.emp-back-icon {
  font-size: 13px;
}

.emp-profile-summary {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  min-width: 0;
}

.emp-summary-avatar {
  width: 54px;
  height: 54px;
  border-radius: 50%;
  overflow: hidden;
  border: 2px solid #e2e8f0;
  background: #f1f5f9;
  cursor: pointer;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}

.emp-summary-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.emp-summary-text {
  min-width: 0;
}

.emp-summary-title-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
}

.emp-summary-name {
  margin: 0;
  font-size: 17px;
  font-weight: 600;
  color: #0f172a;
  line-height: 1.3;
}

.emp-summary-id-pill {
  font-size: 11.5px;
  font-weight: 500;
  color: #475569;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  padding: 0.12rem 0.5rem;
  border-radius: 6px;
  font-variant-numeric: tabular-nums;
}

.emp-summary-status-pill {
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.12rem 0.55rem;
  border-radius: 999px;

  &.--active {
    background: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }

  &.--past {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }
}

.emp-summary-sub {
  margin: 0.2rem 0 0;
  font-size: 12.5px;
  color: #64748b;
}

.emp-profile-topbar-right {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.emp-mode-switch {
  display: inline-flex;
  padding: 3px;
  border-radius: 9px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  gap: 2px;
}

.emp-mode-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.38rem 0.8rem;
  border-radius: 7px;
  border: none;
  background: transparent;
  color: #64748b;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;

  &.--active {
    background: #ffffff;
    color: #0284c7;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
  }

  &:not(.--active):hover {
    color: #0f172a;
  }
}

.emp-mode-icon {
  font-size: 12.5px;
}

.orangehrm-edit-employee {
  display: flex;
  @include oxd-respond-to('xs') {
    flex-direction: column;
  }
  @include oxd-respond-to('md') {
    flex-direction: row;
  }
  &-navigation {
    width: 100%;
    padding: 1rem 0.85rem;
    background: #fafbfc;
    box-sizing: border-box;
    @include oxd-respond-to('md') {
      width: 230px;
      border-right: 1px solid #e2e8f0;
    }
  }
  &-content {
    flex: 1;
    min-width: 0;
  }
}
</style>
