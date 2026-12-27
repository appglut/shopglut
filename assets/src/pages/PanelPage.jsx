import React, { useState } from 'react';
import { Button, Input, Popconfirm, Switch, Tag, Tooltip, message } from 'antd';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faEye, faImage, faPuzzlePiece } from '@fortawesome/free-solid-svg-icons';
import { __, sprintf } from '@wordpress/i18n';
import Header from '../components/Header';
import ModuleHeader from '../components/ModuleHeader';
import ModulesPanel from '../components/ModulesPanel';
import OriginalPreview from '../components/OriginalPreview';
import { _admin, _modules } from '../components/adminData';
import * as api from '../services/api';
import { applyFilters } from '../extend';

/**
 * Header of the layout editor: back to the list, name (rename in place), template, active switch
 * and preview. The options themselves are the AppGlut panel PHP prints under this header.
 */
function LayoutBar({ layout }) {
  const m = _modules[layout.module || _admin.module] || {};
  const [name, setName] = useState(layout.name);
  const [active, setActive] = useState(layout.status === 'active');
  const [busy, setBusy] = useState(false);
  const [modulesFor, setModulesFor] = useState(null);
  const [original, setOriginal] = useState(false);

  const save = async (changes) => {
    setBusy(true);
    try {
      await api.updateLayout(layout.id, changes);
      message.success(__( 'Saved.', 'shopglut' ));
      return true;
    } catch (e) {
      message.error(e.message);
      return false;
    } finally {
      setBusy(false);
    }
  };

  const rename = async () => {
    const next = name.trim();
    if (!next || next === layout.name) return setName(layout.name);
    if (await save({ name: next })) {
      layout.name = next;
      const title = document.querySelector('.sg-panel-wrap .agf-brand-title');
      if (title && title.firstChild) title.firstChild.nodeValue = next + ' ';
    }
  };

  const apply = async () => {
    setBusy(true);
    try {
      const { in_part } = await api.applyDesign(layout.module || _admin.module, { id: layout.id });
      setActive(true);
      message.success(in_part ? __( 'This design is now used where its Display Rules say.', 'shopglut' ) : __( 'This design is now used on your store.', 'shopglut' ));
    } catch (e) {
      message.error(e.message);
    }
    setBusy(false);
  };

  const reset = async () => {
    setBusy(true);
    try {
      await api.resetTemplate(layout.module || _admin.module, { id: layout.id, template: layout.template });
      // The unsaved changes are given up on purpose, so the page must not ask about them.
      document.querySelectorAll('.agf-dirty').forEach((el) => el.classList.remove('agf-dirty'));
      window.location.reload();
    } catch (e) {
      message.error(e.message);
      setBusy(false);
    }
  };

  const toggle = async (on) => {
    setActive(on);
    if (!(await save({ status: on ? 'active' : 'draft' }))) setActive(!on);
  };

  return (
    <div className="sg-layout-bar">
      <a href={m.module_url} className="sg-back-link"><FontAwesomeIcon icon={faArrowLeft} /> {m.title}</a>
      <Input className="sg-layout-name" value={name} onChange={(e) => setName(e.target.value)} onBlur={rename} onPressEnter={(e) => e.target.blur()} aria-label={__( 'Layout name', 'shopglut' )} />
      {name === layout.template_title ? null : <Tag title={layout.template_title}>{layout.template_title}</Tag>}
      <div className="sg-layout-bar-right">
        {applyFilters('shopglut.layoutEditor.actions', [], { layout })}
        {layout.module_areas ? <Button icon={<FontAwesomeIcon icon={faPuzzlePiece} />} onClick={() => setModulesFor({ title: sprintf( __( 'Modules for “%s”', 'shopglut' ), layout.name ), target: 'layout', id: layout.id })}>{__( 'Modules', 'shopglut' )}</Button> : null}
        <ModulesPanel request={modulesFor} onClose={() => setModulesFor(null)} />
        {layout.is_design ? (
          <Tooltip title={__( 'Save your changes first. This design then replaces the one in use; the others are kept as drafts.', 'shopglut' )}>
            <Button type="primary" loading={busy} onClick={apply}>{__( 'Apply to store', 'shopglut' )}</Button>
          </Tooltip>
        ) : null}
        {layout.original ? <Button icon={<FontAwesomeIcon icon={faImage} />} onClick={() => setOriginal(true)}>{__( 'Original design', 'shopglut' )}</Button> : null}
        <OriginalPreview item={original ? { title: layout.template_title, original: layout.original } : null} onClose={() => setOriginal(false)} />
        {layout.preview_url ? <Button href={layout.preview_url} target="_blank" icon={<FontAwesomeIcon icon={faEye} />}>{__( 'Preview my design', 'shopglut' )}</Button> : null}
        <Popconfirm title={__( 'Reset this template?', 'shopglut' )} description={__( 'Your saved and unsaved changes to its appearance are removed.', 'shopglut' )} okText={__( 'Reset', 'shopglut' )} onConfirm={reset}>
          <Button disabled={busy}>{__( 'Reset', 'shopglut' )}</Button>
        </Popconfirm>
        <Tooltip title={__( 'Active layouts are used on your store.', 'shopglut' )}>
          <label className="sg-active-toggle">
            <Switch checked={active} loading={busy} onChange={toggle} />
            <span>{active ? __( 'Active', 'shopglut' ) : __( 'Draft', 'shopglut' )}</span>
          </label>
        </Tooltip>
      </div>
    </div>
  );
}

/** Header above an AppGlut panel: Global Settings, a module's Settings, or the layout editor. */
export default function PanelPage() {
  const page = _admin.page;
  let sub = null;
  if (page === 'shopglut-layout' && _admin.layout) {
    sub = <LayoutBar layout={{ ..._admin.layout, module: _admin.module }} />;
  } else if (_admin.module) {
    sub = <div className="sg-body sg-body-tight"><ModuleHeader module={_admin.module} /></div>;
  }
  return (
    <>
      <Header />
      {sub}
    </>
  );
}
