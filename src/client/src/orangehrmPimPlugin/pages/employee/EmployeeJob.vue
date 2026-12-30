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
  <edit-employee-layout
    screen="job"
    :employee-id="empNumber"
    :max-file-size="maxFileSize"
    :allowed-file-types="allowedFileTypes"
  >
    <div class="emp-tab-canvas">
      <div class="emp-profile-split" :class="{'--single': !canManageUserRoles}">
        <div v-if="!isEditMode" class="emp-view-sections">
          <div class="emp-two-col-cards">
            <div
              v-if="
                hasUpdatePermissions ||
                contract.startDate ||
                contract.endDate ||
                contract.oldAttachment
              "
              class="emp-view-card"
            >
              <div class="emp-card-head">
                <div class="emp-card-head-left">
                  <span class="emp-card-icon --indigo">
                    <oxd-icon name="briefcase" />
                  </span>
                  <div>
                    <h6 class="emp-view-card-title">
                      Role &amp; Employment Summary
                    </h6>
                    <p class="emp-view-card-sub">
                      Current position, joining date, and office location
                    </p>
                  </div>
                </div>
              </div>
              <div class="emp-view-grid">
                <div class="emp-view-item">
                  <span class="emp-view-label">{{
                    $t('general.job_title')
                  }}</span>
                  <span
                    class="emp-view-value"
                    :class="{'--muted': !job.jobTitleId?.label}"
                  >
                    {{ job.jobTitleId?.label || '—' }}
                  </span>
                </div>
                <div class="emp-view-item">
                  <span class="emp-view-label">
                    {{ $t('general.employment_status') }}
                  </span>
                  <span
                    class="emp-view-value"
                    :class="{'--muted': !job.empStatusId?.label}"
                  >
                    {{ job.empStatusId?.label || '—' }}
                  </span>
                </div>
                <div class="emp-view-item">
                  <span class="emp-view-label">Date of Joining (DOJ)</span>
                  <span
                    class="emp-view-value"
                    :class="{'--muted': !job.joinedDate}"
                  >
                    {{ job.joinedDate || '—' }}
                  </span>
                </div>
                <div class="emp-view-item">
                  <span class="emp-view-label">{{
                    $t('general.location')
                  }}</span>
                  <span
                    class="emp-view-value"
                    :class="{'--muted': !job.locationId?.label}"
                  >
                    {{ job.locationId?.label || '—' }}
                  </span>
                </div>
              </div>
            </div>

            <div
              v-if="
                hasUpdatePermissions ||
                contract.startDate ||
                contract.endDate ||
                contract.oldAttachment
              "
              class="emp-view-card"
            >
              <div class="emp-card-head">
                <div class="emp-card-head-left">
                  <span class="emp-card-icon --emerald">
                    <oxd-icon name="file-earmark-check" />
                  </span>
                  <div>
                    <h6 class="emp-view-card-title">Employment Contract</h6>
                    <p class="emp-view-card-sub">Contract validity duration</p>
                  </div>
                </div>
              </div>
              <div class="emp-view-grid">
                <div class="emp-view-item">
                  <span class="emp-view-label">
                    {{ $t('pim.contract_start_date') }}
                  </span>
                  <span
                    class="emp-view-value"
                    :class="{'--muted': !contract.startDate}"
                  >
                    {{ contract.startDate || '—' }}
                  </span>
                </div>
                <div class="emp-view-item">
                  <span class="emp-view-label">
                    {{ $t('pim.contract_end_date') }}
                  </span>
                  <span
                    class="emp-view-value"
                    :class="{'--muted': !contract.endDate}"
                  >
                    {{ contract.endDate || '—' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div v-else class="emp-edit-card">
          <div class="emp-card-head">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --indigo">
                <oxd-icon name="pencil-fill" />
              </span>
              <div>
                <h6 class="emp-view-card-title">Job Details</h6>
                <p class="emp-view-card-sub">
                  Assign job title, date of joining, location, and contract
                </p>
              </div>
            </div>
          </div>
          <oxd-form :loading="isLoading" @submit-valid="onSave">
            <oxd-form-row>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <date-input
                    v-model="job.joinedDate"
                    label="Date of Joining (DOJ)"
                    :rules="rules.joinedDate"
                    :disabled="!hasUpdatePermissions"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="job.jobTitleId"
                    type="select"
                    :label="$t('general.job_title')"
                    :options="normalizedJobTitles"
                    :disabled="!hasUpdatePermissions"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="job.locationId"
                    type="select"
                    :label="$t('general.location')"
                    :options="locations"
                    :disabled="!hasUpdatePermissions"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="job.empStatusId"
                    type="select"
                    :label="$t('general.employment_status')"
                    :options="employmentStatuses"
                    :disabled="!hasUpdatePermissions"
                  />
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>
            <template v-if="hasUpdatePermissions">
              <oxd-divider />

              <oxd-form-row class="user-form-header">
                <oxd-text class="user-form-header-text" tag="p">
                  {{ $t('pim.include_employment_contract_details') }}
                </oxd-text>
                <oxd-switch-input
                  v-model="showContractDetails"
                  :disabled="!hasUpdatePermissions"
                />
              </oxd-form-row>

              <template v-if="showContractDetails">
                <oxd-form-row>
                  <oxd-grid :cols="3" class="orangehrm-full-width-grid">
                    <oxd-grid-item>
                      <date-input
                        v-model="contract.startDate"
                        :label="$t('pim.contract_start_date')"
                        :rules="rules.startDate"
                        :disabled="!hasUpdatePermissions"
                      />
                    </oxd-grid-item>

                    <oxd-grid-item>
                      <date-input
                        v-model="contract.endDate"
                        :label="$t('pim.contract_end_date')"
                        :rules="rules.endDate"
                        :disabled="!hasUpdatePermissions"
                      />
                    </oxd-grid-item>
                  </oxd-grid>
                </oxd-form-row>
                <oxd-form-row>
                  <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                    <oxd-grid-item>
                      <file-upload-input
                        v-model:newFile="contract.newAttachment"
                        v-model:method="contract.method"
                        :label="$t('pim.contract_details')"
                        :button-label="$t('general.browse')"
                        :file="contract.oldAttachment"
                        :rules="rules.contractAttachment"
                        :url="`pim/viewAttachment/empNumber/${empNumber}/attachId`"
                        :hint="
                          $t('general.accepts_up_to_n_mb', {
                            count: formattedFileSize,
                          })
                        "
                        :disabled="!hasUpdatePermissions"
                      />
                    </oxd-grid-item>
                  </oxd-grid>
                </oxd-form-row>
              </template>
            </template>

            <template v-if="hasUpdatePermissions">
              <oxd-divider />
              <oxd-form-actions>
                <oxd-button
                  display-type="ghost"
                  :label="$t('general.cancel')"
                  @click="setEditMode(false)"
                />
                <submit-button />
              </oxd-form-actions>
            </template>
          </oxd-form>
        </div>

        <employee-user-role-card
          v-if="canManageUserRoles"
          :emp-number="empNumber"
          :user-roles="userRoles"
          :role-details="roleDetails"
          :permission-tree="permissionTree"
          :is-password-required="isPasswordRequired"
        />
      </div>
    </div>

    <div
      v-if="isEditMode && hasUpdatePermissions && !isLoading"
      class="emp-tab-canvas"
    >
      <div class="emp-edit-card">
        <profile-action-header
          icon-name=""
          :display-type="terminationActionType"
          :label="terminationActionLabel"
          :title="terminationActionLabel"
          class="--termination-button"
          @click="onClickTerminate"
        >
          {{ $t('pim.employee_termination_activation') }}
          <oxd-text
            v-if="termination && termination.id"
            tag="p"
            class="orangehrm-terminate-date"
            @click="openTerminateModal"
          >
            {{ $t('pim.terminated_on') }}: {{ terminationDate }}
          </oxd-text>
        </profile-action-header>
      </div>
    </div>
    <terminate-modal
      v-if="showTerminateModal"
      :employee-id="empNumber"
      :termination-reasons="terminationReasons"
      :termination-id="termination.id"
      @close="closeTerminateModal"
    ></terminate-modal>
  </edit-employee-layout>
</template>

<script>
import {APIService} from '@ohrm/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import FileUploadInput from '@/core/components/inputs/FileUploadInput';
import EditEmployeeLayout from '@/orangehrmPimPlugin/components/EditEmployeeLayout';
import EmployeeUserRoleCard from '@/orangehrmPimPlugin/components/EmployeeUserRoleCard.vue';
import ProfileActionHeader from '@/orangehrmPimPlugin/components/ProfileActionHeader';
import TerminateModal from '@/orangehrmPimPlugin/components/TerminateModal';
import useEmployeeEditMode from '@/orangehrmPimPlugin/util/composable/useEmployeeEditMode';
import {
  required,
  maxFileSize,
  validFileTypes,
  validDateFormat,
  endDateShouldBeAfterStartDate,
} from '@ohrm/core/util/validation/rules';
import useDateFormat from '@/core/util/composable/useDateFormat';
import {formatDate, parseDate} from '@/core/util/helper/datefns';
import useLocale from '@/core/util/composable/useLocale';
import {OxdIcon, OxdSwitchInput} from '@ohrm/oxd';

const jobDetailsModel = {
  joinedDate: '',
  jobTitleId: [],
  empStatusId: [],
  jobCategoryId: [],
  subunitId: [],
  locationId: [],
};

const contractDetailsModel = {
  startDate: '',
  endDate: '',
  oldAttachment: null,
  newAttachment: null,
  method: 'keepCurrent',
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'edit-employee-layout': EditEmployeeLayout,
    'oxd-switch-input': OxdSwitchInput,
    'employee-user-role-card': EmployeeUserRoleCard,
    'file-upload-input': FileUploadInput,
    'profile-action-header': ProfileActionHeader,
    'terminate-modal': TerminateModal,
  },

  props: {
    empNumber: {
      type: String,
      required: true,
    },
    locations: {
      type: Array,
      default: () => [],
    },
    jobTitles: {
      type: Array,
      default: () => [],
    },
    jobCategories: {
      type: Array,
      default: () => [],
    },
    subunits: {
      type: Array,
      default: () => [],
    },
    employmentStatuses: {
      type: Array,
      default: () => [],
    },
    terminationReasons: {
      type: Array,
      default: () => [],
    },
    allowedFileTypes: {
      type: Array,
      required: true,
    },
    maxFileSize: {
      type: Number,
      required: true,
    },
    canManageUserRoles: {
      type: Boolean,
      default: false,
    },
    userRoles: {
      type: Array,
      default: () => [],
    },
    roleDetails: {
      type: Array,
      default: () => [],
    },
    permissionTree: {
      type: Array,
      default: () => [],
    },
    isPasswordRequired: {
      type: Boolean,
      default: true,
    },
  },

  setup(props) {
    const http = new APIService(
      window.appGlobal.baseUrl,
      `/api/v2/pim/employees/${props.empNumber}/job-details`,
    );
    const {jsDateFormat, userDateFormat} = useDateFormat();
    const {locale} = useLocale();
    const {isEditMode, setEditMode} = useEmployeeEditMode();

    return {
      http,
      locale,
      jsDateFormat,
      userDateFormat,
      isEditMode,
      setEditMode,
    };
  },

  data() {
    return {
      isLoading: false,
      showContractDetails: false,
      job: {...jobDetailsModel},
      contract: {...contractDetailsModel},
      termination: null,
      showTerminateModal: false,
      rules: {
        joinedDate: [validDateFormat(this.userDateFormat)],
        startDate: [validDateFormat(this.userDateFormat)],
        endDate: [
          validDateFormat(this.userDateFormat),
          endDateShouldBeAfterStartDate(() => this.contract.startDate),
        ],
        contractAttachment: [
          (v) => {
            if (this.contract.method == 'replaceCurrent') {
              return required(v);
            } else {
              return true;
            }
          },
          validFileTypes(this.allowedFileTypes),
          maxFileSize(this.maxFileSize),
        ],
      },
    };
  },

  computed: {
    selectedJobTitleId() {
      const jobTitleId = this.job.jobTitleId?.id;
      return jobTitleId || 0;
    },
    terminationActionLabel() {
      return this.termination?.id
        ? this.$t('pim.activate_employment')
        : this.$t('pim.terminate_employment');
    },
    terminationActionType() {
      return this.termination?.id ? 'ghost-success' : 'label-danger';
    },
    hasUpdatePermissions() {
      return this.$can.update(`job_details`);
    },
    normalizedJobTitles() {
      return this.jobTitles.map((jobTitle) => {
        return {
          id: jobTitle.id,
          label: jobTitle?.deleted
            ? jobTitle.label + this.$t('general.deleted')
            : jobTitle.label,
        };
      });
    },
    terminationDate() {
      return this.termination?.date
        ? formatDate(parseDate(this.termination.date), this.jsDateFormat, {
            locale: this.locale,
          })
        : null;
    },
    formattedFileSize() {
      return Math.round((this.maxFileSize / (1024 * 1024)) * 100) / 100;
    },
  },

  beforeMount() {
    this.isLoading = true;
    this.http
      .getAll()
      .then((response) => {
        this.updateJobModel(response);
      })
      .then(() => {
        return this.http.request({
          method: 'GET',
          url: `/api/v2/pim/employees/${this.empNumber}/employment-contract`,
        });
      })
      .then((response) => {
        this.updateContractModel(response);
      })
      .finally(() => {
        this.isLoading = false;
      });
  },

  methods: {
    onSave() {
      this.isLoading = true;
      this.http
        .request({
          method: 'PUT',
          data: {
            ...this.job,
            jobTitleId: this.job.jobTitleId?.id,
            jobCategoryId: this.job.jobCategoryId?.id,
            subunitId: this.job.subunitId?.id,
            empStatusId: this.job.empStatusId?.id,
            locationId: this.job.locationId?.id,
          },
        })
        .then((response) => {
          this.updateJobModel(response);
          return this.http.request({
            method: 'PUT',
            url: `/api/v2/pim/employees/${this.empNumber}/employment-contract`,
            data: {
              startDate: this.contract.startDate,
              endDate: this.contract.endDate,
              currentContractAttachment: this.contract.oldAttachment
                ? this.contract.method
                : undefined,
              contractAttachment: this.contract.newAttachment
                ? this.contract.newAttachment
                : undefined,
            },
          });
        })
        .then((response) => {
          if (response) {
            this.updateContractModel(response);
          }
          return this.$toast.updateSuccess();
        })
        .then(() => {
          this.isLoading = false;
          navigate('/pim/viewEmployeeList');
        });
    },

    onClickTerminate() {
      if (this.termination?.id) {
        this.isLoading = true;
        this.http
          .request({
            method: 'DELETE',
            url: `/api/v2/pim/employees/${this.empNumber}/terminations`,
          })
          .then(() => {
            return this.$toast.updateSuccess();
          })
          .then(() => {
            location.reload();
          });
      } else {
        this.openTerminateModal();
      }
    },

    openTerminateModal() {
      this.showTerminateModal = true;
    },

    closeTerminateModal(reload) {
      this.showTerminateModal = false;
      if (reload) {
        location.reload();
      }
    },

    updateContractModel(response) {
      const {data} = response.data;
      this.contract.startDate = data.startDate;
      this.contract.endDate = data.endDate;
      this.contract.oldAttachment = data.contractAttachment?.id
        ? data.contractAttachment
        : null;
      this.contract.newAttachment = null;
      this.contract.method = 'keepCurrent';
      if (data.startDate || data.endDate || data.contractAttachment?.id) {
        this.showContractDetails = true;
      } else {
        this.showContractDetails = false;
      }
    },

    updateJobModel(response) {
      const {data} = response.data;
      this.job.joinedDate = data.joinedDate;
      this.job.jobTitleId = this.normalizedJobTitles.find(
        (item) => item.id === data.jobTitle?.id,
      );
      this.job.jobCategoryId = this.jobCategories.find(
        (item) => item.id === data.jobCategory?.id,
      );
      this.job.subunitId = this.subunits.find(
        (item) => item.id === data.subunit?.id,
      );
      this.job.empStatusId = this.employmentStatuses.find(
        (item) => item.id === data.empStatus?.id,
      );
      this.job.locationId = this.locations.find(
        (item) => item.id === data.location?.id,
      );
      this.termination = data.employeeTerminationRecord;
    },
  },
};
</script>

<style src="./employee.scss" lang="scss" scoped></style>
