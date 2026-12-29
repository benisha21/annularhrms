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
  <edit-employee-layout :employee-id="empNumber" screen="personal">
    <div class="emp-tab-canvas">
      <div class="emp-profile-split" :class="{'--single': !canManageUserRoles}">
        <div v-if="!isEditMode" class="emp-view-sections">
          <div class="emp-view-card">
            <div class="emp-card-head">
              <div class="emp-card-head-left">
                <span class="emp-card-icon --blue">
                  <oxd-icon name="person" />
                </span>
                <div>
                  <h6 class="emp-view-card-title">Basic Information</h6>
                  <p class="emp-view-card-sub">
                    Legal name, employee ID, and demographic profile
                  </p>
                </div>
              </div>
            </div>
            <div class="emp-view-grid">
              <div class="emp-view-item">
                <span class="emp-view-label">Full Name</span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !fullNameDisplay}"
                >
                  {{ fullNameDisplay || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">
                  {{ $t('general.employee_id') }}
                </span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.employeeId}"
                >
                  {{ employee.employeeId || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">{{
                  $t('pim.date_of_birth')
                }}</span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.birthday}"
                >
                  {{ employee.birthday || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">{{ $t('pim.gender') }}</span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !genderDisplay}"
                >
                  {{ genderDisplay || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">
                  {{ $t('general.nationality') }}
                </span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.nationality?.label}"
                >
                  {{ employee.nationality?.label || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">{{
                  $t('pim.marital_status')
                }}</span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.maritalStatus?.label}"
                >
                  {{ employee.maritalStatus?.label || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">{{ $t('pim.other_id') }}</span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.otherId}"
                >
                  {{ employee.otherId || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">
                  {{ $t('pim.driver_license_number') }}
                </span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.drivingLicenseNo}"
                >
                  {{ employee.drivingLicenseNo || '—' }}
                </span>
              </div>
              <div class="emp-view-item">
                <span class="emp-view-label">
                  {{ $t('pim.license_expiry_date') }}
                </span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.drivingLicenseExpiredDate}"
                >
                  {{ employee.drivingLicenseExpiredDate || '—' }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <div v-else class="emp-edit-card">
          <div class="emp-card-head">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --blue">
                <oxd-icon name="pencil-fill" />
              </span>
              <div>
                <h6 class="emp-view-card-title">Edit Personal Details</h6>
                <p class="emp-view-card-sub">
                  Update legal name, employee ID, and identification info
                </p>
              </div>
            </div>
          </div>
          <oxd-form :loading="isLoading" @submit-valid="onSave">
            <oxd-form-row>
              <oxd-grid :cols="1" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <full-name-input
                    v-model:firstName="employee.firstName"
                    v-model:middleName="employee.middleName"
                    v-model:lastName="employee.lastName"
                    :rules="rules"
                  />
                </oxd-grid-item>
              </oxd-grid>
              <oxd-grid
                v-if="showDeprecatedFields"
                :cols="3"
                class="orangehrm-full-width-grid"
              >
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.nickname"
                    :label="$t('pim.nickname')"
                    :rules="rules.nickname"
                  />
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <oxd-divider />
            <oxd-form-row>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.employeeId"
                    :label="$t('general.employee_id')"
                    :rules="rules.employeeId"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.otherId"
                    :label="$t('pim.other_id')"
                    :rules="rules.otherId"
                  />
                </oxd-grid-item>
              </oxd-grid>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.drivingLicenseNo"
                    :label="$t('pim.driver_license_number')"
                    :rules="rules.drivingLicenseNo"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <date-input
                    v-model="employee.drivingLicenseExpiredDate"
                    :rules="rules.drivingLicenseExpiredDate"
                    :label="$t('pim.license_expiry_date')"
                  />
                </oxd-grid-item>
              </oxd-grid>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item v-if="showSsnField">
                  <oxd-input-field
                    v-model="employee.ssnNumber"
                    :label="$t('pim.ssn_number')"
                    :rules="rules.ssnNumber"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
                <oxd-grid-item v-if="showSinField">
                  <oxd-input-field
                    v-model="employee.sinNumber"
                    :label="$t('pim.sin_number')"
                    :rules="rules.sinNumber"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <oxd-divider />
            <oxd-form-row>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.nationality"
                    type="select"
                    :label="$t('general.nationality')"
                    :clear="false"
                    :options="nationalities"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.maritalStatus"
                    type="select"
                    :label="$t('pim.marital_status')"
                    :clear="false"
                    :options="maritalStatuses"
                  />
                </oxd-grid-item>
              </oxd-grid>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <date-input
                    v-model="employee.birthday"
                    :label="$t('pim.date_of_birth')"
                    :rules="rules.birthday"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-group
                    :label="$t('pim.gender')"
                    :classes="{wrapper: '--gender-grouped-field'}"
                  >
                    <oxd-input-field
                      v-model="employee.gender"
                      type="radio"
                      :option-label="$t('general.male')"
                      value="1"
                    />
                    <oxd-input-field
                      v-model="employee.gender"
                      type="radio"
                      :option-label="$t('general.female')"
                      value="2"
                    />
                  </oxd-input-group>
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <oxd-divider v-if="showDeprecatedFields" />
            <oxd-form-row v-if="showDeprecatedFields">
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.militaryService"
                    :label="$t('pim.military_service')"
                    :rules="rules.militaryService"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.smoker"
                    type="checkbox"
                    :label="$t('pim.smoker')"
                    :option-label="$t('general.yes')"
                  />
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <oxd-divider />
            <oxd-form-actions>
              <required-text />
              <oxd-button
                display-type="ghost"
                :label="$t('general.cancel')"
                @click="setEditMode(false)"
              />
              <submit-button />
            </oxd-form-actions>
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
  </edit-employee-layout>
</template>

<script>
import {OxdIcon} from '@ohrm/oxd';
import {APIService} from '@ohrm/core/util/services/api.service';
import EditEmployeeLayout from '@/orangehrmPimPlugin/components/EditEmployeeLayout';
import FullNameInput from '@/orangehrmPimPlugin/components/FullNameInput';
import EmployeeUserRoleCard from '@/orangehrmPimPlugin/components/EmployeeUserRoleCard.vue';
import useEmployeeEditMode from '@/orangehrmPimPlugin/util/composable/useEmployeeEditMode';
import {
  required,
  shouldNotExceedCharLength,
  validDateFormat,
} from '@ohrm/core/util/validation/rules';
import useDateFormat from '@/core/util/composable/useDateFormat';

const employeeModel = {
  firstName: '',
  middleName: '',
  lastName: '',
  employeeId: '',
  otherId: '',
  drivingLicenseNo: '',
  drivingLicenseExpiredDate: '',
  ssnNumber: '',
  sinNumber: '',
  nationality: [],
  maritalStatus: [],
  birthday: '',
  gender: '',
  nickname: '',
  smoker: '',
  militaryService: '',
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'edit-employee-layout': EditEmployeeLayout,
    'full-name-input': FullNameInput,
    'employee-user-role-card': EmployeeUserRoleCard,
  },

  props: {
    empNumber: {
      type: String,
      required: true,
    },
    nationalities: {
      type: Array,
      default: () => [],
    },
    showDeprecatedFields: {
      type: Boolean,
      default: false,
    },
    showSsnField: {
      type: Boolean,
      default: false,
    },
    showSinField: {
      type: Boolean,
      default: false,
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
      `/api/v2/pim/employees/${props.empNumber}/personal-details`,
    );
    const {userDateFormat} = useDateFormat();
    const {isEditMode, setEditMode} = useEmployeeEditMode();

    return {
      http,
      userDateFormat,
      isEditMode,
      setEditMode,
    };
  },

  data() {
    return {
      isLoading: false,
      employee: {...employeeModel},
      rules: {
        firstName: [required, shouldNotExceedCharLength(30)],
        middleName: [shouldNotExceedCharLength(30)],
        lastName: [required, shouldNotExceedCharLength(30)],
        employeeId: [shouldNotExceedCharLength(10)],
        otherId: [shouldNotExceedCharLength(30)],
        drivingLicenseNo: [shouldNotExceedCharLength(30)],
        ssnNumber: [shouldNotExceedCharLength(30)],
        sinNumber: [shouldNotExceedCharLength(30)],
        nickname: [shouldNotExceedCharLength(30)],
        militaryService: [shouldNotExceedCharLength(30)],
        birthday: [validDateFormat(this.userDateFormat)],
        drivingLicenseExpiredDate: [validDateFormat(this.userDateFormat)],
      },
      maritalStatuses: [
        {id: 'Single', label: this.$t('pim.single')},
        {id: 'Married', label: this.$t('pim.married')},
        {id: 'Other', label: this.$t('pim.other')},
      ],
    };
  },

  computed: {
    hasUpdatePermissions() {
      return this.$can.update('personal_information');
    },
    fullNameDisplay() {
      return [
        this.employee.firstName,
        this.employee.middleName,
        this.employee.lastName,
      ]
        .filter(Boolean)
        .join(' ');
    },
    genderDisplay() {
      if (String(this.employee.gender) === '1') return this.$t('general.male');
      if (String(this.employee.gender) === '2')
        return this.$t('general.female');
      return '';
    },
  },

  beforeMount() {
    this.isLoading = true;
    this.http
      .getAll()
      .then((response) => {
        this.updateModel(response);
        return this.http.request({
          method: 'GET',
          url: '/api/v2/pim/employees',
        });
      })
      .then((response) => {
        const {data} = response.data;
        this.rules.employeeId.push((v) => {
          const index = data.findIndex(
            (item) =>
              item.employeeId?.trim() &&
              String(item.employeeId).toLowerCase() == String(v).toLowerCase(),
          );
          if (index > -1) {
            const {empNumber} = data[index];
            return empNumber != this.empNumber
              ? this.$t('pim.employee_id_exists')
              : true;
          } else {
            return true;
          }
        });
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
            lastName: this.employee.lastName,
            firstName: this.employee.firstName,
            middleName: this.employee.middleName,
            employeeId: this.employee.employeeId,
            otherId: this.employee.otherId,
            drivingLicenseNo: this.employee.drivingLicenseNo,
            drivingLicenseExpiredDate: this.employee.drivingLicenseExpiredDate,
            gender: this.employee.gender,
            maritalStatus: this.employee.maritalStatus?.id,
            birthday: this.employee.birthday,
            nationalityId: this.employee.nationality?.id,
            ssnNumber: this.showSsnField ? this.employee.ssnNumber : undefined,
            sinNumber: this.showSinField ? this.employee.sinNumber : undefined,
            nickname: this.showDeprecatedFields
              ? this.employee.nickname
              : undefined,
            smoker: this.showDeprecatedFields
              ? this.employee.smoker
              : undefined,
            militaryService: this.showDeprecatedFields
              ? this.employee.militaryService
              : undefined,
          },
        })
        .then((response) => {
          this.updateModel(response);
          return this.$toast.updateSuccess();
        })
        .then(() => {
          this.isLoading = false;
          this.setEditMode(false);
        });
    },

    updateModel(response) {
      const {data} = response.data;
      this.employee = {...employeeModel, ...data};
      this.employee.maritalStatus = this.maritalStatuses.find(
        (item) => item.id === data.maritalStatus,
      );
      this.employee.nationality = this.nationalities.find(
        (item) => item.id === data.nationality?.id,
      );
    },
  },
};
</script>

<style src="./employee.scss" lang="scss" scoped></style>
