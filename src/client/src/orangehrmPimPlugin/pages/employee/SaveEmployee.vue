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
    <div class="orangehrm-card-container emp-add-card">
      <div class="emp-add-header">
        <div class="emp-add-header-left">
          <button type="button" class="emp-add-back-btn" @click="onCancel">
            <oxd-icon name="arrow-left" class="emp-add-back-icon" />
            <span>Back to Directory</span>
          </button>
          <div>
            <h5 class="emp-add-title">{{ $t('general.add_employee') }}</h5>
            <p class="emp-add-sub">
              Create an employee profile and optionally assign login credentials
              and role permissions
            </p>
          </div>
        </div>
      </div>

      <oxd-form
        :loading="isLoading"
        class="emp-add-body"
        @submit-valid="onSave"
      >
        <div class="emp-view-card">
          <div class="emp-card-head">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --blue">
                <oxd-icon name="person-plus" />
              </span>
              <div>
                <h6 class="emp-view-card-title">Employee Identity</h6>
                <p class="emp-view-card-sub">
                  Full legal name, employee ID, and profile photo
                </p>
              </div>
            </div>
          </div>

          <div class="orangehrm-employee-container">
            <div class="orangehrm-employee-image">
              <profile-image-input
                v-model="employee.empPicture"
                :rules="rules.empPicture"
                :img-src="profilePicUrl"
              />
            </div>
            <div class="orangehrm-employee-form">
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

                <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                  <oxd-grid-item>
                    <oxd-input-field
                      v-model="employee.employeeId"
                      :label="$t('general.employee_id')"
                      :rules="rules.employeeId"
                    />
                  </oxd-grid-item>
                </oxd-grid>
              </oxd-form-row>
            </div>
          </div>
        </div>

        <div v-if="canAssignUserRole" class="emp-view-card emp-add-login-card">
          <div class="emp-card-head emp-add-login-head">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --indigo">
                <oxd-icon name="shield-lock" />
              </span>
              <div>
                <h6 class="emp-view-card-title">
                  {{ $t('pim.create_login_details') }}
                </h6>
                <p class="emp-view-card-sub">
                  Enable login access and select a role for this employee
                </p>
              </div>
            </div>
            <oxd-switch-input v-model="createLogin" />
          </div>

          <template v-if="createLogin">
            <oxd-form-row>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="user.username"
                    :label="$t('general.username')"
                    :rules="rules.username"
                    required
                    autocomplete="off"
                  />
                </oxd-grid-item>

                <oxd-grid-item>
                  <oxd-input-field
                    v-model="user.role"
                    type="select"
                    :label="$t('general.user_role')"
                    :rules="rules.role"
                    :options="userRoles"
                    required
                  />
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <role-access-preview
              :role-id="user.role?.id"
              :role-details="roleDetails"
              :permission-tree="permissionTree"
            />

            <oxd-form-row>
              <oxd-grid :cols="2" class="orangehrm-full-width-grid">
                <oxd-grid-item>
                  <oxd-input-group
                    :label="$t('general.status')"
                    :classes="{wrapper: '--status-grouped-field'}"
                  >
                    <oxd-input-field
                      v-model="user.status"
                      type="radio"
                      :option-label="$t('general.enabled')"
                      value="1"
                    />
                    <oxd-input-field
                      v-model="user.status"
                      type="radio"
                      :option-label="$t('general.disabled')"
                      value="2"
                    />
                  </oxd-input-group>
                </oxd-grid-item>
              </oxd-grid>
            </oxd-form-row>

            <password-input
              v-model:password="user.password"
              v-model:passwordConfirm="user.passwordConfirm"
              :is-password-required="isPasswordRequired"
            />
          </template>
        </div>

        <div class="emp-add-actions">
          <required-text />
          <div class="emp-add-action-btns">
            <oxd-button
              display-type="ghost"
              :label="$t('general.cancel')"
              @click="onCancel"
            />
            <submit-button />
          </div>
        </div>
      </oxd-form>
    </div>
  </div>
</template>

<script>
import {ref} from 'vue';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import ProfileImageInput from '@/orangehrmPimPlugin/components/ProfileImageInput';
import FullNameInput from '@/orangehrmPimPlugin/components/FullNameInput';
import PasswordInput from '@/core/components/inputs/PasswordInput';
import RoleAccessPreview from '@/orangehrmAdminPlugin/components/RoleAccessPreview.vue';
import {
  maxFileSize,
  required,
  shouldNotExceedCharLength,
  shouldNotLessThanCharLength,
  validFileTypes,
} from '@ohrm/core/util/validation/rules';
import {OxdIcon, OxdSwitchInput} from '@ohrm/oxd';
import useServerValidation from '@/core/util/composable/useServerValidation';

const defaultPic = `${window.appGlobal.publicPath}/images/default-photo.png`;

const employeeModel = {
  firstName: '',
  middleName: '',
  lastName: '',
  empPicture: null,
  employeeId: '',
};

const userModel = {
  username: '',
  role: null,
  empNumber: 0,
  status: '1',
  password: '',
  passwordConfirm: '',
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'oxd-switch-input': OxdSwitchInput,
    'profile-image-input': ProfileImageInput,
    'full-name-input': FullNameInput,
    'password-input': PasswordInput,
    'role-access-preview': RoleAccessPreview,
  },

  props: {
    empId: {
      type: String,
      required: true,
    },
    allowedImageTypes: {
      type: Array,
      required: true,
    },
    isPasswordRequired: {
      type: Boolean,
      default: true,
    },
    canAssignUserRole: {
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
  },

  setup(props) {
    const employee = ref({
      ...employeeModel,
      employeeId: props.empId ? props.empId : '',
    });

    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/pim/employees',
    );

    const {createUniqueValidator} = useServerValidation(http);
    const employeeIdUniqueValidation = createUniqueValidator(
      'Employee',
      'employeeId',
      {translateKey: 'pim.employee_id_exists'},
    );
    const usernameUniqueValidation = createUniqueValidator('User', 'userName', {
      matchByField: 'deleted',
      matchByValue: 'false',
      translateKey: 'pim.username_already_exists',
    });

    return {
      http,
      employee,
      employeeIdUniqueValidation,
      usernameUniqueValidation,
    };
  },

  data() {
    return {
      isLoading: false,
      createLogin: false,
      user: {...userModel},
      empNumber: null,
      rules: {
        firstName: [required, shouldNotExceedCharLength(30)],
        middleName: [shouldNotExceedCharLength(30)],
        lastName: [required, shouldNotExceedCharLength(30)],
        employeeId: [
          this.employeeIdUniqueValidation,
          shouldNotExceedCharLength(10),
        ],
        empPicture: [
          maxFileSize(1024 * 1024),
          validFileTypes(this.allowedImageTypes),
        ],
        username: [
          required,
          this.usernameUniqueValidation,
          shouldNotLessThanCharLength(5),
          shouldNotExceedCharLength(40),
        ],
        role: [required],
        status: [required],
      },
    };
  },

  computed: {
    profilePicUrl() {
      if (this.employee.empPicture) {
        const file = this.employee.empPicture.base64;
        const type = this.employee.empPicture.type;
        const isPicture = this.allowedImageTypes.findIndex(
          (item) => item === type,
        );
        return isPicture > -1 ? `data:${type};base64,${file}` : defaultPic;
      } else {
        return defaultPic;
      }
    },
  },

  created() {
    this.isLoading = true;
    this.http.getAll().finally(() => {
      this.isLoading = false;
    });
  },

  methods: {
    onCancel() {
      navigate('/pim/viewEmployeeList');
    },
    onSave() {
      this.isLoading = true;
      this.http
        .create({
          ...this.employee,
        })
        .then((response) => {
          const {data} = response;
          if (data?.data) {
            this.empNumber = data.data.empNumber;
          }
          if (this.createLogin && data?.data) {
            return this.http.request({
              method: 'POST',
              url: '/api/v2/admin/users',
              data: {
                username: this.user.username,
                password: this.user.password,
                status: this.user.status == '1',
                userRoleId: this.user.role?.id,
                empNumber: data.data.empNumber,
              },
            });
          } else {
            return;
          }
        })
        .then(() => {
          return this.$toast.saveSuccess();
        })
        .then(() => {
          this.employee = {...employeeModel};
          this.user = {...userModel};
          if (this.empNumber) {
            navigate(`/pim/viewPersonalDetails/empNumber/${this.empNumber}`);
          } else {
            this.onCancel();
          }
        });
    },
  },
};
</script>

<style src="./employee.scss" lang="scss" scoped></style>

<style lang="scss" scoped>
.emp-add-card {
  padding: 0;
  border-radius: 14px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
  overflow: hidden;
  background: #ffffff;
}

.emp-add-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.25rem 1.5rem;
  background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 55%, #f8fafc 100%);
  border-top: 3px solid #0284c7;
  border-bottom: 1px solid #e2e8f0;
}

.emp-add-header-left {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem;
}

.emp-add-back-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.46rem 0.9rem;
  border-radius: 9px;
  border: 1px solid #dbeafe;
  background: #ffffff;
  color: #1e293b;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.16s ease;

  &:hover {
    background: #f0f9ff;
    border-color: #7dd3fc;
    color: #0284c7;
  }
}

.emp-add-back-icon {
  font-size: 13px;
  color: #0284c7;
}

.emp-add-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #0f172a;
}

.emp-add-sub {
  margin: 0.15rem 0 0;
  font-size: 12.5px;
  color: #64748b;
}

.emp-add-body {
  padding: 1.35rem 1.5rem;
  background: #f8fafc;
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.emp-add-login-head {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.emp-add-login-card {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.emp-add-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 0.25rem;
}

.emp-add-action-btns {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}
</style>
