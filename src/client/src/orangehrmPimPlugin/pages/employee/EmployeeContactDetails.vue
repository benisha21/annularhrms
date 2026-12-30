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
    screen="contact"
    :edit-label="requiresApproval ? 'Request Update' : 'Edit Profile'"
  >
    <div class="emp-tab-canvas">
      <profile-update-request-banner
        ref="requestBanner"
        :emp-number="empNumber"
        section="contact_details"
        :requires-approval="requiresApproval"
        :can-approve-requests="canApproveRequests"
        @reviewed="onRequestReviewed"
      />
      <div v-if="!isEditMode" class="emp-two-col-cards">
        <div class="emp-view-card">
          <div class="emp-card-head">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --blue">
                <oxd-icon name="telephone" />
              </span>
              <div>
                <h6 class="emp-view-card-title">
                  {{ $t('general.email') }} &amp; {{ $t('pim.telephone') }}
                </h6>
                <p class="emp-view-card-sub">
                  Primary emails and direct contact numbers
                </p>
              </div>
            </div>
          </div>
          <div class="emp-view-grid">
            <div class="emp-view-item">
              <span class="emp-view-label">{{ $t('general.work_email') }}</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.workEmail}"
              >
                {{ contact.workEmail || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Personal Email</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.otherEmail}"
              >
                {{ contact.otherEmail || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">{{ $t('general.mobile') }}</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.mobile}"
              >
                {{ contact.mobile || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">{{ $t('pim.work') }}</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.workTelephone}"
              >
                {{ contact.workTelephone || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">{{ $t('pim.home') }}</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.homeTelephone}"
              >
                {{ contact.homeTelephone || '—' }}
              </span>
            </div>
          </div>
        </div>

        <div class="emp-view-card">
          <div class="emp-card-head">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --emerald">
                <oxd-icon name="geo-alt" />
              </span>
              <div>
                <h6 class="emp-view-card-title">Permanent Address</h6>
                <p class="emp-view-card-sub">
                  Address lines, pin code, city, state, and country
                </p>
              </div>
            </div>
          </div>
          <div class="emp-view-grid">
            <div class="emp-view-item">
              <span class="emp-view-label">Address Line 1</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.permStreet1}"
              >
                {{ contact.permStreet1 || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Address Line 2</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.permStreet2}"
              >
                {{ contact.permStreet2 || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Pin Code</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.permZipCode}"
              >
                {{ contact.permZipCode || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">City</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.permCity}"
              >
                {{ contact.permCity || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">State</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.permProvince}"
              >
                {{ contact.permProvince || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Country</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.permCountryCode?.label}"
              >
                {{ contact.permCountryCode?.label || '—' }}
              </span>
            </div>
          </div>

          <oxd-divider />
          <div class="emp-card-head" style="margin-top: 0.75rem">
            <div class="emp-card-head-left">
              <span class="emp-card-icon --blue">
                <oxd-icon name="house" />
              </span>
              <div>
                <h6 class="emp-view-card-title">Current Address</h6>
                <p class="emp-view-card-sub">
                  {{
                    contact.permSameAsCurrent
                      ? 'Same as Permanent Address'
                      : 'Present residential address'
                  }}
                </p>
              </div>
            </div>
          </div>
          <div class="emp-view-grid">
            <div class="emp-view-item">
              <span class="emp-view-label">Address Line 1</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.street1}"
              >
                {{ contact.street1 || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Address Line 2</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.street2}"
              >
                {{ contact.street2 || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Pin Code</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.zipCode}"
              >
                {{ contact.zipCode || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">City</span>
              <span class="emp-view-value" :class="{'--muted': !contact.city}">
                {{ contact.city || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">State</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.province}"
              >
                {{ contact.province || '—' }}
              </span>
            </div>
            <div class="emp-view-item">
              <span class="emp-view-label">Country</span>
              <span
                class="emp-view-value"
                :class="{'--muted': !contact.countryCode?.label}"
              >
                {{ contact.countryCode?.label || '—' }}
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
              <h6 class="emp-view-card-title">Edit Address &amp; Contact</h6>
              <p class="emp-view-card-sub">
                Update permanent/current address, phone numbers, and emails
              </p>
            </div>
          </div>
        </div>
        <oxd-form :loading="isLoading" @submit-valid="onSave">
          <oxd-text class="orangehrm-sub-title" tag="h6">
            Permanent Address
          </oxd-text>
          <oxd-divider />
          <oxd-form-row>
            <oxd-grid :cols="3" class="orangehrm-full-width-grid">
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.permStreet1"
                  label="Address Line 1"
                  :rules="rules.street1"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.permStreet2"
                  label="Address Line 2"
                  :rules="rules.street2"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.permZipCode"
                  label="Pin Code"
                  :rules="rules.zipCode"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.permCity"
                  label="City"
                  :rules="rules.city"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.permProvince"
                  label="State"
                  :rules="rules.province"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <searchable-select
                  v-model="contact.permCountryCode"
                  label="Country"
                  :options="countries"
                />
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <div
            style="
              display: flex;
              align-items: center;
              justify-content: space-between;
              flex-wrap: wrap;
              gap: 0.75rem;
              margin-top: 0.5rem;
            "
          >
            <oxd-text class="orangehrm-sub-title" tag="h6">
              Current Address
            </oxd-text>
            <label
              style="
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
                font-size: 12.5px;
                font-weight: 500;
                color: #0369a1;
                cursor: pointer;
              "
            >
              <input
                v-model="contact.permSameAsCurrent"
                type="checkbox"
                style="accent-color: #0284c7"
                @change="onToggleSameAsAbove"
              />
              Same as above (Permanent Address)
            </label>
          </div>
          <oxd-divider />
          <oxd-form-row>
            <oxd-grid :cols="3" class="orangehrm-full-width-grid">
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.street1"
                  label="Address Line 1"
                  :rules="rules.street1"
                  :disabled="contact.permSameAsCurrent"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.street2"
                  label="Address Line 2"
                  :rules="rules.street2"
                  :disabled="contact.permSameAsCurrent"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.zipCode"
                  label="Pin Code"
                  :rules="rules.zipCode"
                  :disabled="contact.permSameAsCurrent"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.city"
                  label="City"
                  :rules="rules.city"
                  :disabled="contact.permSameAsCurrent"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.province"
                  label="State"
                  :rules="rules.province"
                  :disabled="contact.permSameAsCurrent"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <searchable-select
                  v-model="contact.countryCode"
                  label="Country"
                  :options="countries"
                  :disabled="contact.permSameAsCurrent"
                />
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <oxd-text class="orangehrm-sub-title" tag="h6">{{
            $t('pim.telephone')
          }}</oxd-text>
          <oxd-divider />
          <oxd-form-row>
            <oxd-grid :cols="3" class="orangehrm-full-width-grid">
              <oxd-grid-item>
                <oxd-input-field
                  v-model.trim="contact.homeTelephone"
                  :label="$t('pim.home')"
                  :rules="rules.homeTelephone"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model.trim="contact.mobile"
                  :label="$t('general.mobile')"
                  :rules="rules.mobile"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model.trim="contact.workTelephone"
                  :label="$t('pim.work')"
                  :rules="rules.workTelephone"
                />
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <oxd-text class="orangehrm-sub-title" tag="h6">{{
            $t('general.email')
          }}</oxd-text>
          <oxd-divider />
          <oxd-form-row>
            <oxd-grid :cols="2" class="orangehrm-full-width-grid">
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.workEmail"
                  :label="$t('general.work_email')"
                  :rules="rules.workEmail"
                />
              </oxd-grid-item>
              <oxd-grid-item>
                <oxd-input-field
                  v-model="contact.otherEmail"
                  label="Personal Email"
                  :rules="rules.otherEmail"
                />
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <oxd-divider />
          <oxd-form-actions>
            <oxd-button
              display-type="ghost"
              :label="$t('general.cancel')"
              @click="setEditMode(false)"
            />
            <submit-button />
          </oxd-form-actions>
        </oxd-form>
      </div>
    </div>
  </edit-employee-layout>
</template>

<script>
import {APIService} from '@ohrm/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';
import EditEmployeeLayout from '@/orangehrmPimPlugin/components/EditEmployeeLayout';
import ProfileUpdateRequestBanner from '@/orangehrmPimPlugin/components/ProfileUpdateRequestBanner.vue';
import useEmployeeEditMode from '@/orangehrmPimPlugin/util/composable/useEmployeeEditMode';
import {
  shouldNotExceedCharLength,
  validPhoneNumberFormat,
  validEmailFormat,
} from '@ohrm/core/util/validation/rules';
import {OxdIcon, promiseDebounce} from '@ohrm/oxd';

const contactDetailsModel = {
  street1: '',
  street2: '',
  city: '',
  province: '',
  countryCode: [],
  zipCode: '',
  permStreet1: '',
  permStreet2: '',
  permCity: '',
  permProvince: '',
  permCountryCode: [],
  permZipCode: '',
  permSameAsCurrent: false,
  homeTelephone: '',
  workTelephone: '',
  mobile: '',
  workEmail: '',
  otherEmail: '',
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'edit-employee-layout': EditEmployeeLayout,
    'profile-update-request-banner': ProfileUpdateRequestBanner,
  },

  props: {
    empNumber: {
      type: String,
      required: true,
    },
    countries: {
      type: Array,
      default: () => [],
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
      `/api/v2/pim/employee/${props.empNumber}/contact-details`,
    );
    http.setIgnorePath(
      '/api/v2/pim/employees/[0-9]+/contact-details/validation/(work-emails|other-emails)',
    );
    const {isEditMode, setEditMode} = useEmployeeEditMode();

    return {
      http,
      isEditMode,
      setEditMode,
    };
  },

  data() {
    return {
      isLoading: false,
      contact: {...contactDetailsModel},
      rules: {
        street1: [shouldNotExceedCharLength(70)],
        street2: [shouldNotExceedCharLength(70)],
        city: [shouldNotExceedCharLength(70)],
        province: [shouldNotExceedCharLength(70)],
        zipCode: [shouldNotExceedCharLength(10)],
        homeTelephone: [shouldNotExceedCharLength(25), validPhoneNumberFormat],
        mobile: [shouldNotExceedCharLength(25), validPhoneNumberFormat],
        workTelephone: [shouldNotExceedCharLength(25), validPhoneNumberFormat],
        workEmail: [
          shouldNotExceedCharLength(50),
          validEmailFormat,
          this.createEmailRecipientValidator(
            this.$t('pim.work_email_invalid_characters'),
          ),
          promiseDebounce(this.validateWorkEmail, 500),
        ],
        otherEmail: [
          shouldNotExceedCharLength(50),
          validEmailFormat,
          promiseDebounce(this.validateOtherEmail, 500),
        ],
      },
    };
  },

  computed: {
    hasUpdatePermissions() {
      return this.$can.update('contact_details');
    },
  },

  beforeMount() {
    this.isLoading = true;
    this.http
      .getAll()
      .then((response) => {
        this.updateModel(response);
      })
      .finally(() => {
        this.isLoading = false;
      });
  },

  methods: {
    onSave() {
      if (this.contact.permSameAsCurrent) {
        this.syncPermanentToCurrent();
      }
      this.isLoading = true;
      this.http
        .request({
          method: 'PUT',
          data: {
            ...this.contact,
            countryCode: this.contact.countryCode?.id,
            permCountryCode: this.contact.permCountryCode?.id,
            permSameAsCurrent: Boolean(this.contact.permSameAsCurrent),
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
                'Your address & contact update request was sent to Admin. Changes will apply once approved.',
            });
          }
          return this.$toast.updateSuccess();
        })
        .then(() => {
          this.isLoading = false;
          if (
            !this.requiresApproval &&
            typeof window !== 'undefined' &&
            !window.location.pathname.includes('viewMyDetails')
          ) {
            navigate('/pim/viewEmployeeList');
          }
        })
        .finally(() => {
          this.isLoading = false;
        });
    },

    onRequestReviewed(action) {
      if (action === 'APPROVE') {
        this.http.getAll().then((response) => {
          this.updateModel(response);
        });
      }
    },

    onToggleSameAsAbove() {
      if (this.contact.permSameAsCurrent) {
        this.syncPermanentToCurrent();
      }
    },

    syncPermanentToCurrent() {
      this.contact.street1 = this.contact.permStreet1;
      this.contact.street2 = this.contact.permStreet2;
      this.contact.city = this.contact.permCity;
      this.contact.province = this.contact.permProvince;
      this.contact.zipCode = this.contact.permZipCode;
      this.contact.countryCode = this.contact.permCountryCode;
    },

    validateWorkEmail(contact) {
      return new Promise((resolve) => {
        if (contact) {
          const sameAsOtherEmail =
            this.contact.workEmail === this.contact.otherEmail;
          this.http
            .request({
              method: 'GET',
              url: `/api/v2/pim/employees/${this.empNumber}/contact-details/validation/work-emails`,
              params: {
                workEmail: this.contact.workEmail,
              },
            })
            .then((response) => {
              const {data} = response.data;
              if (data.valid === true) {
                return sameAsOtherEmail
                  ? resolve(
                      this.$t(
                        'pim.work_email_and_other_email_cannot_be_the_same',
                      ),
                    )
                  : resolve(true);
              }
              return resolve(this.$t('general.already_exists'));
            });
        } else {
          resolve(true);
        }
      });
    },

    validateOtherEmail(contact) {
      return new Promise((resolve) => {
        if (contact) {
          const sameAsWorkEmail =
            this.contact.otherEmail === this.contact.workEmail;
          this.http
            .request({
              method: 'GET',
              url: `/api/v2/pim/employees/${this.empNumber}/contact-details/validation/other-emails`,
              params: {
                otherEmail: this.contact.otherEmail,
              },
            })
            .then((response) => {
              const {data} = response.data;
              if (data.valid === true) {
                return sameAsWorkEmail
                  ? resolve(
                      this.$t(
                        'pim.work_email_and_other_email_cannot_be_the_same',
                      ),
                    )
                  : resolve(true);
              }
              return resolve(this.$t('general.already_exists'));
            });
        } else {
          resolve(true);
        }
      });
    },

    validateEmailDifferent(email) {
      return (v) => {
        const resolvedEmail = email();
        if (resolvedEmail === null || resolvedEmail === '') {
          return true;
        }
        return (
          v !== resolvedEmail ||
          this.$t('pim.work_email_and_other_email_cannot_be_the_same')
        );
      };
    },

    updateModel(response) {
      const {data} = response.data;
      this.contact = {...contactDetailsModel, ...data};
      this.contact.countryCode = this.countries.find(
        (item) => item.id === data.countryCode,
      );
      this.contact.permCountryCode = this.countries.find(
        (item) => item.id === data.permCountryCode,
      );
      this.contact.permSameAsCurrent = Boolean(data.permSameAsCurrent);
    },

    isValidEmailRecipient(email) {
      if (email === null || email === undefined || email === '') {
        return true;
      }
      if (/^\s*-/.test(email)) {
        return false;
      }
      return !/[\r\n]/.test(email);
    },

    createEmailRecipientValidator(message) {
      return (value) => {
        if (value === null || value === undefined || value === '') {
          return true;
        }
        return this.isValidEmailRecipient(value) || message;
      };
    },
  },
};
</script>

<style src="./employee.scss" lang="scss" scoped></style>
