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

import {
  ComponentPublicInstance,
  computed,
  nextTick,
  onBeforeUnmount,
  onBeforeUpdate,
  onMounted,
  ref,
  watch,
} from 'vue';
import {OxdLayout} from '@ohrm/oxd';

interface MenuItem {
  id?: number;
  name: string;
  url: string;
  active?: boolean;
  children?: MenuItem[];
}

interface OverlaySelectionInstance {
  selectionStoreService?: unknown;
  autoFillService?: unknown;
}

let patched = false;

function getElementWidth(el?: Element | null): number {
  if (!el) return 0;
  const style = window.getComputedStyle(el);
  const marginRight = parseInt(style.marginRight || '0', 10) || 0;
  return (el.clientWidth || 0) + marginRight;
}

type NavComponentSetup = (
  props: {menuItems: MenuItem[]},
  ctx: {slots: Record<string, (() => unknown) | undefined>},
) => unknown;

function patchTopbarNavigation(): void {
  const layout = OxdLayout as {
    components?: Record<
      string,
      {
        components?: Record<string, {setup?: NavComponentSetup}>;
      }
    >;
  };

  const navComponent =
    layout?.components?.['oxd-top-bar']?.components?.['oxd-navigation'];
  if (!navComponent) return;

  navComponent.setup = (
    props: {menuItems: MenuItem[]},
    {slots}: {slots: Record<string, (() => unknown) | undefined>},
  ) => {
    const lastOverflowWidth = ref(0);
    const navbar = ref<HTMLElement | null>(null);
    const visibleMenuItems = ref<MenuItem[]>([...(props.menuItems || [])]);
    const hiddenMenuItems = ref<MenuItem[]>([]);
    const menuItemsRefs = ref<ComponentPublicInstance[]>([]);
    const width = ref(0);

    const setMenuItem = (el: unknown) => {
      if (el) {
        menuItemsRefs.value.push(el as ComponentPublicInstance);
      }
    };

    const menuClasses = computed(() =>
      visibleMenuItems.value.map((item) => ({
        'oxd-topbar-body-nav-tab': true,
        '--parent': (item.children?.length || 0) > 0,
        '--visited': Boolean(item.active),
      })),
    );

    const updateWidth = () => {
      if (navbar.value) {
        width.value = navbar.value.clientWidth || 0;
      }
    };

    const calcOverflow = () => {
      if (!navbar.value || width.value <= 0) {
        return;
      }

      const validRefs = menuItemsRefs.value.filter(
        (item): item is ComponentPublicInstance => Boolean(item && item.$el),
      );

      let navWidth = hiddenMenuItems.value.length > 0 ? 80 : 0;
      if (slots.default && slots.default()) {
        navWidth += 35;
      }

      const totalWidth = validRefs.reduce(
        (acc, item) => acc + getElementWidth(item.$el as Element),
        navWidth,
      );

      if (
        totalWidth > width.value &&
        visibleMenuItems.value.length > 0 &&
        validRefs.length > 0
      ) {
        const lastEl = validRefs[validRefs.length - 1].$el as Element;
        lastOverflowWidth.value = getElementWidth(lastEl);
        const popped = visibleMenuItems.value.pop();
        if (popped) {
          hiddenMenuItems.value.unshift(popped);
        }
        return;
      }

      if (
        hiddenMenuItems.value.length > 0 &&
        width.value > totalWidth + (lastOverflowWidth.value || 80)
      ) {
        const shifted = hiddenMenuItems.value.shift();
        if (shifted) {
          visibleMenuItems.value.push(shifted);
        }
      }
    };

    watch(
      () => props.menuItems,
      (items) => {
        visibleMenuItems.value = [...(items || [])];
        hiddenMenuItems.value = [];
        lastOverflowWidth.value = 0;
        nextTick(calcOverflow);
      },
    );

    watch([width, () => visibleMenuItems.value.length], () => {
      nextTick(calcOverflow);
    });

    let resizeObserver: ResizeObserver | null = null;

    onMounted(async () => {
      await nextTick();
      updateWidth();
      window.addEventListener('resize', updateWidth);
      if (typeof ResizeObserver !== 'undefined' && navbar.value) {
        resizeObserver = new ResizeObserver(() => {
          updateWidth();
        });
        resizeObserver.observe(navbar.value);
      }
      await nextTick();
      calcOverflow();
    });

    onBeforeUpdate(() => {
      menuItemsRefs.value = [];
    });

    onBeforeUnmount(() => {
      window.removeEventListener('resize', updateWidth);
      if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
      }
    });

    return {
      width,
      navbar,
      setMenuItem,
      menuClasses,
      menuItemsRefs,
      hiddenMenuItems,
      visibleMenuItems,
    };
  };
}

type OverlaySelectionProto = {
  __ohrmGuarded?: boolean;
  onMouseMove?: (this: OverlaySelectionInstance, e: MouseEvent) => unknown;
  onMouseOut?: (this: OverlaySelectionInstance) => unknown;
  onMouseUp?: (this: OverlaySelectionInstance) => unknown;
};

function patchRevoGridOverlaySelection(): void {
  if (typeof customElements === 'undefined') return;

  const applyGuard = () => {
    const OverlaySelection = customElements.get('revogr-overlay-selection') as
      | {prototype: OverlaySelectionProto}
      | undefined;
    const proto = OverlaySelection?.prototype;
    if (!proto || proto.__ohrmGuarded) return;

    proto.__ohrmGuarded = true;

    const origMouseMove = proto.onMouseMove;
    if (typeof origMouseMove === 'function') {
      proto.onMouseMove = function (
        this: OverlaySelectionInstance,
        e: MouseEvent,
      ) {
        if (!this.selectionStoreService || !this.autoFillService) return;
        return origMouseMove.call(this, e);
      };
    }

    const origMouseOut = proto.onMouseOut;
    if (typeof origMouseOut === 'function') {
      proto.onMouseOut = function (this: OverlaySelectionInstance) {
        if (!this.autoFillService) return;
        return origMouseOut.call(this);
      };
    }

    const origMouseUp = proto.onMouseUp;
    if (typeof origMouseUp === 'function') {
      proto.onMouseUp = function (this: OverlaySelectionInstance) {
        if (!this.autoFillService) return;
        return origMouseUp.call(this);
      };
    }
  };

  applyGuard();
  customElements.whenDefined('revogr-overlay-selection').then(applyGuard);
}

interface LayoutComponentInstance {
  collapse?: boolean;
  __ohrmResizeHandler?: () => void;
}

interface MainMenuItemInstance {
  $el?: HTMLElement | null;
  name?: string;
}

function patchSidepanelAndLayout(): void {
  const layout = OxdLayout as {
    mounted?: (this: LayoutComponentInstance) => void;
    beforeUnmount?: (this: LayoutComponentInstance) => void;
    components?: Record<
      string,
      {
        components?: Record<
          string,
          {
            components?: Record<
              string,
              {
                mounted?: (this: MainMenuItemInstance) => void;
                updated?: (this: MainMenuItemInstance) => void;
              }
            >;
          }
        >;
      }
    >;
  };

  const origLayoutMounted = layout.mounted;
  const origLayoutUnmount = layout.beforeUnmount;

  layout.mounted = function (this: LayoutComponentInstance) {
    if (typeof origLayoutMounted === 'function') {
      origLayoutMounted.call(this);
    }
    let wasMobile = window.innerWidth < 800;
    const onResize = () => {
      const isMobile = window.innerWidth < 800;
      if (isMobile !== wasMobile) {
        wasMobile = isMobile;
        this.collapse = false;
      }
    };
    this.__ohrmResizeHandler = onResize;
    window.addEventListener('resize', onResize);
  };

  layout.beforeUnmount = function (this: LayoutComponentInstance) {
    if (this.__ohrmResizeHandler) {
      window.removeEventListener('resize', this.__ohrmResizeHandler);
      delete this.__ohrmResizeHandler;
    }
    if (typeof origLayoutUnmount === 'function') {
      origLayoutUnmount.call(this);
    }
  };

  const mainMenuComponent =
    layout?.components?.['oxd-side-panel']?.components?.['oxd-main-menu'];

  if (mainMenuComponent) {
    type SideMenuSubItem = {name?: string; url?: string};
    type SideMenuItem = {
      name?: string;
      url?: string;
      icon?: string;
      active?: boolean;
      subItems?: SideMenuSubItem[];
    };
    type MainMenuVm = {
      searchTerm?: string;
      menuItems?: SideMenuItem[];
    };
    const origComputed = (
      mainMenuComponent as {
        computed?: Record<string, (this: MainMenuVm) => unknown>;
      }
    ).computed;
    if (origComputed) {
      origComputed.filteredMenuItems = function (this: MainMenuVm) {
        const items = Array.isArray(this.menuItems) ? this.menuItems : [];
        const term = String(this.searchTerm || '')
          .trim()
          .toLowerCase();
        if (!term) {
          return items;
        }
        const results: SideMenuItem[] = [];
        const seenUrls = new Set<string>();
        items.forEach((mod) => {
          const modName = String(mod.name || '');
          const modMatches = modName.toLowerCase().includes(term);
          if (modMatches) {
            results.push(mod);
            if (mod.url) seenUrls.add(mod.url);
          }
          const subItems = Array.isArray(mod.subItems) ? mod.subItems : [];
          subItems.forEach((sub) => {
            const subName = String(sub.name || '');
            const subUrl = String(sub.url || '');
            if (
              subUrl &&
              subUrl !== '#' &&
              !seenUrls.has(subUrl) &&
              subName.toLowerCase().includes(term)
            ) {
              seenUrls.add(subUrl);
              results.push({
                name: `${modName} › ${subName}`,
                url: subUrl,
                icon: mod.icon || 'chevron-right',
                active: false,
              });
            }
          });
        });
        return results;
      };
    }
  }

  const menuItemComponent =
    mainMenuComponent?.components?.['oxd-main-menu-item'];

  if (menuItemComponent) {
    const syncMenuItemA11y = (vm: MainMenuItemInstance) => {
      const anchor = vm.$el?.querySelector('a.oxd-main-menu-item');
      if (anchor && vm.name) {
        anchor.setAttribute('aria-label', vm.name);
        anchor.setAttribute('title', vm.name);
      }
    };
    const origMounted = menuItemComponent.mounted;
    const origUpdated = menuItemComponent.updated;
    menuItemComponent.mounted = function (this: MainMenuItemInstance) {
      if (typeof origMounted === 'function') origMounted.call(this);
      syncMenuItemA11y(this);
    };
    menuItemComponent.updated = function (this: MainMenuItemInstance) {
      if (typeof origUpdated === 'function') origUpdated.call(this);
      syncMenuItemA11y(this);
    };
  }
}

function patchPasswordVisibilityToggle(): void {
  if (typeof document === 'undefined') return;

  const ensurePasswordStyles = (input: HTMLInputElement) => {
    const parent = input.parentElement;
    if (!parent) return;
    if (!input.classList.contains('ohrm-pwd-input')) {
      input.classList.add('ohrm-pwd-input');
    }
    if (!parent.classList.contains('ohrm-pwd-parent')) {
      parent.classList.add('ohrm-pwd-parent');
    }
    if (parent.style.position !== 'relative') {
      parent.style.position = 'relative';
    }
    if (!input.style.paddingRight) {
      input.style.setProperty('padding-right', '2.6rem', 'important');
    }
  };

  const enhancePasswordInput = (input: HTMLInputElement) => {
    const parent = input.parentElement;
    if (!parent) return;
    ensurePasswordStyles(input);

    const existingBtn = parent.querySelector<HTMLButtonElement>(
      ':scope > button.ohrm-pwd-eye-btn',
    );
    if (input.dataset.ohrmPwdToggle === '1' && existingBtn) {
      return;
    }

    input.dataset.ohrmPwdToggle = '1';

    const btn = existingBtn || document.createElement('button');
    if (!existingBtn) {
      btn.type = 'button';
      btn.className = 'ohrm-pwd-eye-btn';
      btn.tabIndex = -1;
      btn.setAttribute('aria-label', 'Show password');
      btn.setAttribute('aria-pressed', 'false');
      btn.setAttribute('title', 'Show password');

      const icon = document.createElement('i');
      icon.className = 'oxd-icon bi-eye';
      btn.appendChild(icon);

      const syncIcon = (revealed: boolean) => {
        icon.className = revealed ? 'oxd-icon bi-eye-slash' : 'oxd-icon bi-eye';
        const label = revealed ? 'Hide password' : 'Show password';
        btn.setAttribute('aria-label', label);
        btn.setAttribute('aria-pressed', revealed ? 'true' : 'false');
        btn.setAttribute('title', label);
      };

      btn.addEventListener('mousedown', (e) => {
        e.preventDefault();
      });

      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const revealed = input.dataset.ohrmPwdRevealed !== '1';
        input.dataset.ohrmPwdRevealed = revealed ? '1' : '0';
        input.type = revealed ? 'text' : 'password';
        syncIcon(revealed);
        ensurePasswordStyles(input);
      });

      input.insertAdjacentElement('afterend', btn);
    }
  };

  const scanRoot = (root: ParentNode | Element | Document) => {
    if (root instanceof HTMLInputElement && root.type === 'password') {
      enhancePasswordInput(root);
      return;
    }
    if ('querySelectorAll' in root) {
      root
        .querySelectorAll<HTMLInputElement>('input[type="password"]')
        .forEach(enhancePasswordInput);
      root
        .querySelectorAll<HTMLInputElement>('input[data-ohrm-pwd-toggle="1"]')
        .forEach(ensurePasswordStyles);
    }
  };

  scanRoot(document);
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => scanRoot(document), {
      once: true,
    });
  } else {
    requestAnimationFrame(() => scanRoot(document));
  }

  const observer = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
      if (mutation.type === 'childList') {
        mutation.addedNodes.forEach((node) => {
          if (node instanceof Element) {
            scanRoot(node);
          }
        });
      } else if (mutation.type === 'attributes') {
        if (mutation.target instanceof HTMLInputElement) {
          const target = mutation.target;
          if (
            target.dataset.ohrmPwdToggle === '1' &&
            target.dataset.ohrmPwdRevealed === '1' &&
            target.type === 'password'
          ) {
            target.type = 'text';
          }
          if (
            target.type === 'password' ||
            target.dataset.ohrmPwdToggle === '1'
          ) {
            enhancePasswordInput(target);
          }
        } else if (mutation.target instanceof Element) {
          const pwdInput = mutation.target.querySelector<HTMLInputElement>(
            ':scope > input[data-ohrm-pwd-toggle="1"], :scope > input[type="password"]',
          );
          if (pwdInput) {
            enhancePasswordInput(pwdInput);
          }
        }
      }
    }
  });

  const targetNode = document.body || document.documentElement;
  if (targetNode) {
    observer.observe(targetNode, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['type', 'class'],
    });
  }
}

export function patchOxdComponents(): void {
  if (patched) return;
  patched = true;
  patchTopbarNavigation();
  patchSidepanelAndLayout();
  patchRevoGridOverlaySelection();
  patchPasswordVisibilityToggle();
}
