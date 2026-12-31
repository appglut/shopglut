import React, { useLayoutEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { __ } from '@wordpress/i18n';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { _admin, _modules, _pg } from './adminData';
import { faStar } from '@fortawesome/free-solid-svg-icons';
import { applyFilters } from '../extend';

/**
 * Tabs row of a module page (Layouts | Settings | tabs added by add-ons).
 */
export default function ModuleHeader({ module, actions = null }) {
  // On a settings panel the Pro button sits in the panel header, just before "Save Changes".
  const [slot, setSlot] = useState(null);
  // Layout effect: moved before the first paint, so the button never flashes in its old place.
  useLayoutEffect(() => {
    const save = document.querySelector('.sg-panel-wrap .agf-header-actions .agf-save');
    if (!save) return undefined;
    const el = document.createElement('span');
    save.parentNode.insertBefore(el, save);
    setSlot(el);
    return () => el.remove();
  }, []);

  const m = _modules[module] || { title: module };
  const hasAttributes = module === 'product-swatches';
  let tab = _admin.tab === 'settings' || !m.layouts ? 'settings' : 'layouts';
  if (hasAttributes && _admin.tab !== 'settings') tab = _admin.tab === 'templates' || /-templates$/.test(_admin.page) ? 'templates' : 'attributes';

  const screens = m.screens || [];
  if (screens.some((s) => s.key === _admin.tab)) tab = _admin.tab;
  const asTab = (s) => ({ key: s.key, label: s.label, href: s.url });
  // Settings first, then the module's own list, reports and tools after its templates.
  const isMain = (s) => !!m.list_label && s.url === m.url;

  const settingsTab = m.has_settings && !_admin.limited ? [{ key: 'settings', label: __( 'Settings', 'shopglut' ), href: m.settings_url }] : [];

  const tabs = applyFilters('shopglut.module.tabs', [
    ...settingsTab,
    ...(hasAttributes ? [
      { key: 'attributes', label: __( 'Attributes', 'shopglut' ), href: m.module_url + '&tab=attributes' },
      { key: 'templates', label: __( 'Templates', 'shopglut' ), href: m.module_url + '&tab=templates' },
    ] : []),
    ...screens.filter(isMain).map(asTab),
    ...(m.layouts && !hasAttributes && !_admin.limited ? [{ key: 'layouts', label: __( 'Templates', 'shopglut' ), href: m.module_url + '&tab=templates' }] : []),
    ...screens.filter((s) => !isMain(s)).map(asTab),
  ], { module });

  // No title section: only what is needed to move around the module, and nothing at all without it.
  const showTabs = tabs.length > 1;
  // Modules with a button to the list of their Pro features, with or without Pro.
  const showPro = ['wishlist', 'product-swatches'].includes(module);
  const proLink = showPro ? (
    <a className="sg-pro-link" href={_pg.pro_page + '&module=' + module}><FontAwesomeIcon icon={faStar} /> {__( 'Pro Features', 'shopglut' )}</a>
  ) : null;
  const moved = slot && proLink ? createPortal(proLink, slot) : null;
  if (!showTabs && !actions && (!proLink || slot)) return moved;

  return (
    <div className="sg-module-head">
      <div className="sg-module-side">
        {showTabs ? (
          <div className="sg-tabs">
            {tabs.map((t) => <a key={t.key} href={t.href} className={t.key === tab ? 'active' : ''}>{t.label}</a>)}
          </div>
        ) : null}
        {slot ? moved : proLink}
        {actions}
      </div>
    </div>
  );
}
