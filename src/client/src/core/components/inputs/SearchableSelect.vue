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
  <oxd-input-group
    :label="label"
    :classes="groupClasses"
    :label-icon="labelIcon"
    :message="message || ''"
    class="oxd-input-field-bottom-space"
  >
    <div ref="wrapperRef" class="oxd-searchable-select-wrapper">
      <div
        :tabindex="disabled ? -1 : 0"
        :class="triggerClasses"
        role="combobox"
        :aria-expanded="isOpen"
        @click="toggleDropdown"
        @keydown.enter.prevent="toggleDropdown"
        @keydown.space.prevent="toggleDropdown"
        @keydown.down.prevent="openAndFocus"
        @keydown.esc="closeDropdown"
      >
        <div class="oxd-searchable-select-text-input">
          {{ displayText }}
        </div>
        <div v-if="!disabled" class="oxd-searchable-select-text--after">
          <oxd-icon
            :name="isOpen ? 'caret-up-fill' : 'caret-down-fill'"
            class="oxd-searchable-select-arrow"
          />
        </div>
      </div>

      <div
        v-if="isOpen && !disabled"
        class="oxd-searchable-select-dropdown"
        role="listbox"
      >
        <div class="oxd-searchable-select-search" @mousedown.stop>
          <input
            ref="searchInputRef"
            v-model="searchQuery"
            type="text"
            class="oxd-searchable-select-search-input"
            :placeholder="$t('general.type_for_hints')"
            @keydown.down.prevent="movePointer(1)"
            @keydown.up.prevent="movePointer(-1)"
            @keydown.enter.prevent="selectHighlighted"
            @keydown.esc.prevent="closeDropdown"
          />
        </div>

        <div
          v-if="showEmptySelector && !trimmedQuery"
          class="oxd-searchable-select-option"
          :class="{'--selected': !modelValue || !modelValue.label}"
          role="option"
          @mousedown.prevent="selectOption(null)"
        >
          {{ placeholderText }}
        </div>

        <div
          v-if="filteredOptions.length === 0"
          class="oxd-searchable-select-option --empty"
        >
          {{ $t('general.no_records_found') }}
        </div>

        <div
          v-for="(option, index) in filteredOptions"
          :key="option.id ?? option.label"
          :ref="(el) => setOptionRef(el, index)"
          class="oxd-searchable-select-option"
          :class="{
            '--selected': isSelected(option),
            '--focused': index === pointer,
          }"
          role="option"
          @mousedown.prevent="selectOption(option)"
        >
          <span>{{ option.label }}</span>
        </div>
      </div>
    </div>
  </oxd-input-group>
</template>

<script>
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  ref,
  toRef,
  watch,
} from 'vue';
import {OxdIcon, OxdInputGroup, useField} from '@ohrm/oxd';

export default {
  name: 'SearchableSelect',
  components: {
    'oxd-icon': OxdIcon,
    'oxd-input-group': OxdInputGroup,
  },
  props: {
    modelValue: {
      type: Object,
      required: false,
      default: null,
    },
    label: {
      type: String,
      required: false,
      default: null,
    },
    labelIcon: {
      type: String,
      required: false,
      default: null,
    },
    required: {
      type: Boolean,
      required: false,
      default: false,
    },
    disabled: {
      type: Boolean,
      required: false,
      default: false,
    },
    rules: {
      type: Array,
      required: false,
      default: () => [],
    },
    options: {
      type: Array,
      required: true,
    },
    placeholder: {
      type: String,
      required: false,
      default: null,
    },
    showEmptySelector: {
      type: Boolean,
      required: false,
      default: true,
    },
  },
  emits: ['update:modelValue'],
  setup(props, {emit}) {
    const isOpen = ref(false);
    const searchQuery = ref('');
    const pointer = ref(-1);
    const wrapperRef = ref(null);
    const searchInputRef = ref(null);
    const optionRefs = ref([]);

    const disabledRef = toRef(props, 'disabled');
    const modelValueRef = toRef(props, 'modelValue');
    const initialValue = modelValueRef.value;

    const onReset = async () => {
      emit('update:modelValue', initialValue);
      await nextTick();
    };

    const {hasError, message} = useField({
      fieldLabel: props.label ? props.label : '',
      rules: props.rules,
      modelValue: modelValueRef,
      onReset,
      disabled: disabledRef,
    });

    const trimmedQuery = computed(() => searchQuery.value.trim().toLowerCase());

    const filteredOptions = computed(() => {
      if (!trimmedQuery.value) {
        return props.options;
      }
      return props.options.filter(
        (opt) =>
          opt &&
          typeof opt.label === 'string' &&
          opt.label.toLowerCase().includes(trimmedQuery.value),
      );
    });

    watch(filteredOptions, () => {
      pointer.value =
        filteredOptions.value.length > 0 && trimmedQuery.value ? 0 : -1;
      optionRefs.value = [];
    });

    const setOptionRef = (el, index) => {
      if (el) {
        optionRefs.value[index] = el;
      }
    };

    const openDropdown = async () => {
      if (props.disabled) return;
      isOpen.value = true;
      searchQuery.value = '';
      pointer.value = -1;
      await nextTick();
      searchInputRef.value?.focus();
    };

    const closeDropdown = () => {
      isOpen.value = false;
      searchQuery.value = '';
      pointer.value = -1;
    };

    const toggleDropdown = () => {
      if (isOpen.value) {
        closeDropdown();
      } else {
        openDropdown();
      }
    };

    const openAndFocus = () => {
      if (!isOpen.value) {
        openDropdown();
      }
    };

    const selectOption = (option) => {
      emit('update:modelValue', option);
      closeDropdown();
    };

    const movePointer = (step) => {
      const len = filteredOptions.value.length;
      if (len === 0) return;
      if (pointer.value === -1) {
        pointer.value = step > 0 ? 0 : len - 1;
      } else {
        pointer.value = (pointer.value + step + len) % len;
      }
      nextTick(() => {
        optionRefs.value[pointer.value]?.scrollIntoView({block: 'nearest'});
      });
    };

    const selectHighlighted = () => {
      if (pointer.value >= 0 && filteredOptions.value[pointer.value]) {
        selectOption(filteredOptions.value[pointer.value]);
      } else if (filteredOptions.value.length > 0) {
        selectOption(filteredOptions.value[0]);
      }
    };

    const handleClickOutside = (event) => {
      if (
        isOpen.value &&
        wrapperRef.value &&
        !wrapperRef.value.contains(event.target)
      ) {
        closeDropdown();
      }
    };

    onMounted(() => {
      document.addEventListener('mousedown', handleClickOutside);
    });

    onBeforeUnmount(() => {
      document.removeEventListener('mousedown', handleClickOutside);
    });

    return {
      isOpen,
      searchQuery,
      trimmedQuery,
      pointer,
      wrapperRef,
      searchInputRef,
      hasError,
      message,
      filteredOptions,
      setOptionRef,
      toggleDropdown,
      openAndFocus,
      closeDropdown,
      selectOption,
      movePointer,
      selectHighlighted,
    };
  },
  computed: {
    groupClasses() {
      return {
        label: {
          'oxd-input-field-required': this.required,
        },
        message: {
          'oxd-input-field-error-message': this.hasError,
        },
      };
    },
    triggerClasses() {
      return {
        'oxd-searchable-select-text': true,
        '--active': !this.isOpen && !this.hasError,
        '--focus': this.isOpen && !this.hasError,
        '--error': this.hasError,
        '--disabled': this.disabled,
      };
    },
    placeholderText() {
      return this.placeholder ?? this.$t('general.select');
    },
    displayText() {
      return this.modelValue && this.modelValue.label
        ? this.modelValue.label
        : this.placeholderText;
    },
  },
  methods: {
    isSelected(option) {
      return (
        this.modelValue &&
        option &&
        this.modelValue.id === option.id &&
        this.modelValue.label === option.label
      );
    },
  },
};
</script>

<style lang="scss" scoped>
.oxd-searchable-select-wrapper {
  width: 100%;
  position: relative;
}

.oxd-searchable-select-text {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  min-height: 45px;
  padding: 0.45rem 0.75rem;
  border-radius: 0.65rem;
  background-color: #ffffff;
  font-family: Nunito Sans, sans-serif;
  font-size: 0.875rem;
  color: #64728c;
  cursor: pointer;
  box-sizing: border-box;
  border: 1px solid #e8eaef;

  &.--active {
    border: 1px solid #e8eaef;
  }

  &.--focus {
    border: 1px solid #cfd3de;
    box-shadow: 1px 1px 6px rgba(35, 35, 36, 0.12);
    outline: 0;
  }

  &.--error {
    border: 1px solid #eb0910;
    box-shadow: 0 0 5px 0.2rem rgba(223, 9, 16, 0.1);
  }

  &.--disabled {
    cursor: unset;
    background-color: #f0f0fc;
  }
}

.oxd-searchable-select-text-input {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  padding-right: 0.5rem;
}

.oxd-searchable-select-text--after {
  display: flex;
  align-items: center;
  flex-shrink: 0;
}

.oxd-searchable-select-arrow {
  font-size: 0.75rem;
  color: #64728c;
}

.oxd-searchable-select-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  width: 100%;
  margin-top: 5px;
  background-color: #ffffff;
  border-radius: 0.65rem;
  border: 1px solid #e8eaef;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
  z-index: 1000;
  max-height: 240px;
  overflow-y: auto;
  padding: 0.45rem;
  box-sizing: border-box;
}

.oxd-searchable-select-search {
  position: sticky;
  top: -0.45rem;
  background-color: #ffffff;
  padding: 0.25rem 0 0.45rem 0;
  z-index: 2;
}

.oxd-searchable-select-search-input {
  width: 100%;
  height: 36px;
  padding: 0.35rem 0.65rem;
  border: 1px solid #cfd3de;
  border-radius: 0.5rem;
  font-family: Nunito Sans, sans-serif;
  font-size: 0.85rem;
  color: #64728c;
  outline: none;
  box-sizing: border-box;

  &:focus {
    border-color: var(--oxd-primary-one-color, #0ea5e9);
  }
}

.oxd-searchable-select-option {
  padding: 0.45rem 0.75rem;
  border-radius: 0.5rem;
  font-size: 0.82rem;
  color: #64728c;
  cursor: pointer;

  &:hover,
  &.--focused {
    background-color: #f6f7f9;
  }

  &.--selected {
    color: var(--oxd-primary-one-color, #0ea5e9);
    font-weight: 600;
    background-color: #f0f9ff;
  }

  &.--empty {
    color: #929baa;
    cursor: default;
    text-align: center;

    &:hover {
      background-color: transparent;
    }
  }
}
</style>
