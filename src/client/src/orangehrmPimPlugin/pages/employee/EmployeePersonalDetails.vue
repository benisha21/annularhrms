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
    :employee-id="empNumber"
    screen="personal"
    :edit-label="requiresApproval ? 'Request Update' : 'Edit Profile'"
  >
    <div class="emp-tab-canvas">
      <profile-update-request-banner
        ref="requestBanner"
        :emp-number="empNumber"
        section="personal_details"
        :requires-approval="requiresApproval"
        :can-approve-requests="canApproveRequests"
        @reviewed="onRequestReviewed"
      />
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
                    {{
                      requiresApproval
                        ? 'Changes submitted here go to Admin for approval before updating'
                        : 'Legal name, employee ID, and demographic profile'
                    }}
                  </p>
                </div>
              </div>
              <span v-if="requiresApproval" class="emp-readonly-pill">
                Admin Approval Required
              </span>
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
                <span class="emp-view-label">Blood Group</span>
                <span
                  class="emp-view-value"
                  :class="{'--muted': !employee.bloodGroup}"
                >
                  {{ employee.bloodGroup?.label || employee.bloodGroup || '—' }}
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
            </div>
          </div>

          <!-- Family / Dependents & Insurance Section (View Mode) -->
          <div class="emp-view-card">
            <div class="emp-card-head">
              <div class="emp-card-head-left">
                <span class="emp-card-icon --emerald">
                  <oxd-icon name="people" />
                </span>
                <div>
                  <h6 class="emp-view-card-title">
                    {{
                      isMarried
                        ? 'Spouse & Children Details (Insurance)'
                        : 'Dependents'
                    }}
                  </h6>
                  <p class="emp-view-card-sub">
                    Family members and dependent records for insurance coverage
                  </p>
                </div>
              </div>
            </div>
            <div v-if="dependents.length === 0" class="emp-dep-empty">
              No family members or dependents added yet.
            </div>
            <div v-else class="emp-dep-table-wrap">
              <table class="emp-dep-table">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Relationship</th>
                    <th>Date of Birth</th>
                    <th>Gender</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="dep in dependents" :key="dep.id">
                    <td>{{ dep.name }}</td>
                    <td>{{ formatDepRelationship(dep) }}</td>
                    <td>{{ dep.dateOfBirth || '—' }}</td>
                    <td>{{ dep.gender || '—' }}</td>
                  </tr>
                </tbody>
              </table>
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
              <oxd-grid :cols="3" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.employeeId"
                    :label="$t('general.employee_id')"
                    :rules="rules.employeeId"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <date-input
                    v-model="employee.birthday"
                    :label="$t('pim.date_of_birth')"
                    :rules="rules.birthday"
                    :disabled="!$can.update(`personal_sensitive_information`)"
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="employee.bloodGroup"
                    type="select"
                    label="Blood Group"
                    :options="bloodGroups"
                  />
                </oxd-grid-item>
              </oxd-grid>
              <oxd-grid
                v-if="showSsnField || showSinField"
                :cols="2"
                class="orangehrm-full-width-grid"
              >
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
              <oxd-grid :cols="3" class="orangehrm-full-width-grid">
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
            </oxd-form-row>

            <!-- Family / Spouse & Children Insurance Details (under Marital Status) -->
            <div class="emp-dep-section">
              <div class="emp-dep-section-head">
                <div>
                  <h6 class="emp-dep-title">
                    {{
                      isMarried
                        ? 'Spouse & Children Details (For Insurance)'
                        : 'Dependents & Family Details'
                    }}
                  </h6>
                  <p class="emp-dep-sub">
                    Add spouse, children, or dependent records directly under
                    marital profile
                  </p>
                </div>
                <button
                  v-if="
                    $can.create('dependents') ||
                    $can.update('personal_information')
                  "
                  type="button"
                  class="emp-dep-add-btn"
                  @click="openNewDependentForm"
                >
                  + Add {{ isMarried ? 'Spouse / Child' : 'Dependent' }}
                </button>
              </div>

              <div v-if="showDepForm" class="emp-dep-inline-form">
                <div class="emp-dep-form-grid">
                  <div class="emp-dep-field">
                    <label>Name *</label>
                    <input
                      v-model.trim="depForm.name"
                      type="text"
                      class="emp-dep-input"
                      placeholder="Full name"
                    />
                  </div>
                  <div class="emp-dep-field">
                    <label>Relationship *</label>
                    <select
                      v-model="depForm.relationshipType"
                      class="emp-dep-input"
                    >
                      <option v-if="isMarried" value="spouse">Spouse</option>
                      <option value="child">Child</option>
                      <option value="other">Other</option>
                    </select>
                  </div>
                  <div
                    v-if="depForm.relationshipType === 'other'"
                    class="emp-dep-field"
                  >
                    <label>Specify *</label>
                    <input
                      v-model.trim="depForm.relationship"
                      type="text"
                      class="emp-dep-input"
                      placeholder="Relationship"
                    />
                  </div>
                  <div class="emp-dep-field">
                    <label>Date of Birth</label>
                    <input
                      v-model="depForm.dateOfBirth"
                      type="date"
                      class="emp-dep-input"
                    />
                  </div>
                  <div class="emp-dep-field">
                    <label>Gender</label>
                    <select v-model="depForm.gender" class="emp-dep-input">
                      <option value="">-- Select --</option>
                      <option value="Male">Male</option>
                      <option value="Female">Female</option>
                      <option value="Other">Other</option>
                    </select>
                  </div>
                </div>
                <div class="emp-dep-form-actions">
                  <button
                    type="button"
                    class="emp-dep-btn --ghost"
                    @click="cancelDependentForm"
                  >
                    Cancel
                  </button>
                  <button
                    type="button"
                    class="emp-dep-btn --primary"
                    :disabled="depSaving"
                    @click="saveDependent"
                  >
                    {{
                      depSaving
                        ? 'Saving...'
                        : depForm.id
                        ? 'Update Member'
                        : 'Save Member'
                    }}
                  </button>
                </div>
              </div>

              <div v-if="dependents.length > 0" class="emp-dep-table-wrap">
                <table class="emp-dep-table">
                  <thead>
                    <tr>
                      <th>Name</th>
                      <th>Relationship</th>
                      <th>Date of Birth</th>
                      <th>Gender</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="dep in dependents" :key="dep.id">
                      <td>{{ dep.name }}</td>
                      <td>{{ formatDepRelationship(dep) }}</td>
                      <td>{{ dep.dateOfBirth || '—' }}</td>
                      <td>{{ dep.gender || '—' }}</td>
                      <td class="emp-dep-row-actions">
                        <button
                          type="button"
                          class="emp-dep-act"
                          @click="editDependent(dep)"
                        >
                          Edit
                        </button>
                        <button
                          type="button"
                          class="emp-dep-act --danger"
                          @click="deleteDependent(dep.id)"
                        >
                          Remove
                        </button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else-if="!showDepForm" class="emp-dep-empty">
                No spouse or dependents recorded.
              </div>
            </div>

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
import {navigate} from '@ohrm/core/util/helper/navigation';
import EditEmployeeLayout from '@/orangehrmPimPlugin/components/EditEmployeeLayout';
import FullNameInput from '@/orangehrmPimPlugin/components/FullNameInput';
import EmployeeUserRoleCard from '@/orangehrmPimPlugin/components/EmployeeUserRoleCard.vue';
import ProfileUpdateRequestBanner from '@/orangehrmPimPlugin/components/ProfileUpdateRequestBanner.vue';
import useEmployeeEditMode from '@/orangehrmPimPlugin/util/composable/useEmployeeEditMode';
import {
  required,
  shouldBeCurrentOrPreviousDate,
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
  bloodGroup: null,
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
    'profile-update-request-banner': ProfileUpdateRequestBanner,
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
    requiresApproval: {
      type: Boolean,
      default: false,
    },
    canApproveRequests: {
      type: Boolean,
      default: false,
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
        birthday: [
          validDateFormat(this.userDateFormat),
          shouldBeCurrentOrPreviousDate(),
        ],
        drivingLicenseExpiredDate: [validDateFormat(this.userDateFormat)],
      },
      maritalStatuses: [
        {id: 'Single', label: this.$t('pim.single')},
        {id: 'Married', label: this.$t('pim.married')},
        {id: 'Other', label: this.$t('pim.other')},
      ],
      bloodGroups: [
        {id: 'A+', label: 'A+'},
        {id: 'A-', label: 'A-'},
        {id: 'B+', label: 'B+'},
        {id: 'B-', label: 'B-'},
        {id: 'AB+', label: 'AB+'},
        {id: 'AB-', label: 'AB-'},
        {id: 'O+', label: 'O+'},
        {id: 'O-', label: 'O-'},
      ],
      dependents: [],
      showDepForm: false,
      depSaving: false,
      depForm: {
        id: null,
        name: '',
        relationshipType: 'child',
        relationship: '',
        dateOfBirth: '',
        gender: '',
      },
    };
  },

  computed: {
    hasUpdatePermissions() {
      return this.$can.update('personal_information');
    },
    isMarried() {
      return String(this.employee.maritalStatus?.id || '') === 'Married';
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
    this.loadDependents();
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
            bloodGroup:
              this.employee.bloodGroup?.id || this.employee.bloodGroup || null,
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
          const isPending = Boolean(response.data?.meta?.pendingApproval);
          this.updateModel(response);
          if (isPending) {
            this.setEditMode(false);
            this.$refs.requestBanner?.refresh();
            return this.$toast.success({
              title: 'Sent for Approval',
              message:
                'Your update request has been sent to Admin. Changes will apply once approved.',
            });
          }
          return this.$toast.updateSuccess();
        })
        .then(() => {
          this.isLoading = false;
          if (!this.requiresApproval && !this.isSelfRoute()) {
            navigate('/pim/viewEmployeeList');
          }
        })
        .finally(() => {
          this.isLoading = false;
        });
    },

    isSelfRoute() {
      return (
        typeof window !== 'undefined' &&
        window.location.pathname.includes('viewMyDetails')
      );
    },

    onRequestReviewed(action) {
      if (action === 'APPROVE') {
        this.http.getAll().then((response) => {
          this.updateModel(response);
        });
      }
    },

    loadDependents() {
      this.http
        .request({
          method: 'GET',
          url: `/api/v2/pim/employees/${this.empNumber}/dependents`,
          params: {limit: 50, offset: 0},
        })
        .then((res) => {
          this.dependents = res.data?.data || [];
        })
        .catch(() => {
          this.dependents = [];
        });
    },

    formatDepRelationship(dep) {
      if (dep.relationshipType === 'spouse') return 'Spouse';
      if (dep.relationshipType === 'child') return 'Child';
      return dep.relationship || 'Other';
    },

    openNewDependentForm() {
      this.depForm = {
        id: null,
        name: '',
        relationshipType: this.isMarried ? 'spouse' : 'child',
        relationship: '',
        dateOfBirth: '',
        gender: '',
      };
      this.showDepForm = true;
    },

    editDependent(dep) {
      this.depForm = {
        id: dep.id,
        name: dep.name || '',
        relationshipType: dep.relationshipType || 'child',
        relationship: dep.relationship || '',
        dateOfBirth: dep.dateOfBirth || '',
        gender: dep.gender || '',
      };
      this.showDepForm = true;
    },

    cancelDependentForm() {
      this.showDepForm = false;
    },

    saveDependent() {
      if (!this.depForm.name) {
        this.$toast.warn({title: 'Required', message: 'Please enter a name.'});
        return;
      }
      this.depSaving = true;
      const base = `/api/v2/pim/employees/${this.empNumber}/dependents`;
      const method = this.depForm.id ? 'PUT' : 'POST';
      const url = this.depForm.id ? `${base}/${this.depForm.id}` : base;
      this.http
        .request({
          method,
          url,
          data: {
            name: this.depForm.name,
            relationshipType: this.depForm.relationshipType,
            relationship:
              this.depForm.relationshipType === 'other'
                ? this.depForm.relationship
                : '',
            dateOfBirth: this.depForm.dateOfBirth || null,
            gender: this.depForm.gender || null,
          },
        })
        .then(() => {
          this.showDepForm = false;
          this.$toast.saveSuccess();
          this.loadDependents();
        })
        .finally(() => {
          this.depSaving = false;
        });
    },

    deleteDependent(id) {
      this.http
        .request({
          method: 'DELETE',
          url: `/api/v2/pim/employees/${this.empNumber}/dependents`,
          data: {ids: [id]},
        })
        .then(() => {
          this.$toast.deleteSuccess();
          this.loadDependents();
        });
    },

    updateModel(response) {
      const {data} = response.data;
      this.employee = {...employeeModel, ...data};
      this.employee.maritalStatus = this.maritalStatuses.find(
        (item) => item.id === data.maritalStatus,
      );
      this.employee.bloodGroup =
        this.bloodGroups.find((item) => item.id === data.bloodGroup) || null;
      this.employee.nationality = this.nationalities.find(
        (item) => item.id === data.nationality?.id,
      );
    },
  },
};
</script>

<style src="./employee.scss" lang="scss" scoped></style>

<style lang="scss" scoped>
.emp-dep-section {
  margin-top: 1.25rem;
  padding: 1rem;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background-color: #f8fafc;
}

.emp-dep-section-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.65rem;
  margin-bottom: 0.85rem;
}

.emp-dep-title {
  margin: 0;
  font-size: 13.5px;
  font-weight: 700;
  color: #0f172a;
}

.emp-dep-sub {
  margin: 0.15rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.emp-dep-add-btn {
  padding: 0.4rem 0.85rem;
  border-radius: 8px;
  border: 1px solid #0284c7;
  background-color: #ffffff;
  color: #0284c7;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;

  &:hover {
    background-color: #e0f2fe;
  }
}

.emp-dep-inline-form {
  padding: 0.85rem;
  border-radius: 10px;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  margin-bottom: 0.85rem;
}

.emp-dep-form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 0.65rem;
}

.emp-dep-field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;

  label {
    font-size: 11.5px;
    font-weight: 600;
    color: #334155;
  }
}

.emp-dep-input {
  height: 36px;
  padding: 0 0.6rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 12.5px;
  color: #0f172a;
  background-color: #ffffff;
}

.emp-dep-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 0.75rem;
}

.emp-dep-btn {
  padding: 0.4rem 0.9rem;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;

  &.--ghost {
    border-color: #cbd5e1;
    background: #ffffff;
    color: #475569;
  }

  &.--primary {
    background: #0284c7;
    color: #ffffff;
  }
}

.emp-dep-table-wrap {
  overflow-x: auto;
}

.emp-dep-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
  background: #ffffff;
  border-radius: 8px;
  overflow: hidden;

  th {
    text-align: left;
    padding: 0.5rem 0.7rem;
    background: #f1f5f9;
    color: #475569;
    font-weight: 600;
    font-size: 11.5px;
    border-bottom: 1px solid #e2e8f0;
  }

  td {
    padding: 0.5rem 0.7rem;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
  }
}

.emp-dep-row-actions {
  display: flex;
  gap: 0.5rem;
}

.emp-dep-act {
  border: none;
  background: transparent;
  color: #0284c7;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  padding: 0;

  &.--danger {
    color: #dc2626;
  }
}

.emp-dep-empty {
  padding: 0.75rem;
  font-size: 12.5px;
  color: #64748b;
  text-align: center;
}

.emp-readonly-pill {
  padding: 0.25rem 0.65rem;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
  background-color: #fef3c7;
  color: #b45309;
  border: 1px solid #fde68a;
}
</style>
