import React, { useCallback, useEffect, useState } from 'react';
import { Button, Modal, Popconfirm, Segmented, Spin, message } from 'antd';
import { __, sprintf } from '@wordpress/i18n';
import Header from '../components/Header';
import ModuleHeader from '../components/ModuleHeader';
import SwatchAttributes, { SwatchPreview } from './SwatchAttributes';
import DesignGrid from '../components/DesignGrid';
import { _admin, _modules, _pg } from '../components/adminData';
import * as api from '../services/api';

/** The templates of a module: customize, apply to the store, or stop using. */
function TemplateGallery({ module, title, cards, onChanged, templatesOnly = false }) {
  const hasFree = cards.some((c) => !c.pro);
  const hasPro = cards.some((c) => c.pro);
  const [tier, setTier] = useState(hasFree ? 'free' : 'pro');
  const [busy, setBusy] = useState('');
  const wide = !!(_modules[module] && _modules[module].wide_cards);

  // Variation Swatches: each card is drawn live with one example attribute, not a picture of two.
  const [live, setLive] = useState(null);
  useEffect(() => {
    if (!templatesOnly || module !== 'product-swatches') return;
    api.request('shopglut_swatch_template_previews', {}, 'GET').then(setLive).catch(() => setLive({ previews: {}, styles: [] }));
  }, [templatesOnly, module, cards.map((c) => c.customized).join('')]);
  const thumb = live ? (d) => (live.previews[d.id] ? <SwatchPreview preview={live.previews[d.id]} styles={live.styles} /> : null) : null;

  const [showing, setShowing] = useState(null);

  const current = cards.filter((c) => c.in_use);
  const inTier = cards.filter((c) => (hasFree && hasPro ? (tier === 'pro' ? c.pro : !c.pro) : true));

  const customize = async (d) => {
    setBusy(d.id);
    try {
      const { edit_url } = await api.customizeDesign(module, { template: d.id });
      window.location.href = edit_url;
    } catch (e) {
      message.error(e.message);
      setBusy('');
    }
  };

  const reset = async (d) => {
    setBusy(d.id);
    try {
      await api.resetTemplate(module, { template: d.id });
      message.success(sprintf( __( '“%s” is back to how it came.', 'shopglut' ), d.title ));
      await onChanged();
    } catch (e) {
      message.error(e.message);
    }
    setBusy('');
  };

  const stop = async (d) => {
    setBusy(d.id);
    try {
      await api.stopTemplate(module, { template: d.id });
      message.success(sprintf( __( '“%s” is no longer used on your store.', 'shopglut' ), d.title ));
      await onChanged();
    } catch (e) {
      message.error(e.message);
    }
    setBusy('');
  };

  const apply = async (d) => {
    setBusy(d.id);
    try {
      await api.applyDesign(module, { template: d.id });
      message.success(sprintf( __( '“%s” is now used on your store.', 'shopglut' ), d.title ));
      await onChanged();
    } catch (e) {
      message.error(e.message);
    }
    setBusy('');
  };

  return (
    <section className="sg-designs">
      <div className="sg-designs-head">
        <div>
          <h2>{title}</h2>
          {templatesOnly ? null : <p className="sg-muted">{current.length ? sprintf( __( 'In use: %s', 'shopglut' ), current.map((c) => c.own_name || c.title).join(', ') ) : __( 'No template is in use.', 'shopglut' )}</p>}
        </div>
        {hasFree && hasPro ? (
          <Segmented value={tier} onChange={setTier} options={[
            { label: sprintf( __( 'Free (%d)', 'shopglut' ), cards.filter((c) => !c.pro).length ), value: 'free' },
            { label: sprintf( __( 'Pro (%d)', 'shopglut' ), cards.filter((c) => c.pro).length ), value: 'pro' },
          ]} />
        ) : null}
      </div>
      <DesignGrid wide={wide} cards={inTier} renderThumb={thumb} onPreview={templatesOnly || wide ? setShowing : null} resetKey={tier} actions={(d) => (d.locked ? (
        _pg.pro ? <Button size="small" href={_pg.pro}>{__( 'Needs ShopGlut Pro', 'shopglut' )}</Button> : null
      ) : (
        <>
          <Button size="small" type={d.in_use || templatesOnly ? 'primary' : 'default'} loading={busy === d.id} onClick={() => customize(d)}>{__( 'Customize', 'shopglut' )}</Button>
          <Popconfirm title={__( 'Reset this template?', 'shopglut' )} description={templatesOnly ? __( 'Your changes to it are removed. Styles already applied to attributes keep theirs.', 'shopglut' ) : __( 'Your changes to its appearance are removed.', 'shopglut' )} okText={__( 'Reset', 'shopglut' )} onConfirm={() => reset(d)} disabled={!d.customized}>
            <Button size="small" disabled={!d.customized || !!busy}>{__( 'Reset', 'shopglut' )}</Button>
          </Popconfirm>
          {templatesOnly ? null : d.in_use
            ? <Button size="small" disabled={!!busy} onClick={() => stop(d)}>{__( 'Stop using', 'shopglut' )}</Button>
            : <Button size="small" disabled={!!busy} onClick={() => apply(d)}>{__( 'Apply', 'shopglut' )}</Button>}
        </>
      ))} />
      <Modal open={!!showing} onCancel={() => setShowing(null)} footer={null} width={wide ? 820 : 420} title={showing ? showing.title : ''} destroyOnClose>
        {showing && live && live.previews[showing.id] ? <SwatchPreview preview={live.previews[showing.id]} styles={live.styles} /> : showing && showing.image ? <img src={showing.image} alt="" style={{ width: '100%', borderRadius: 10 }} /> : null}
        {showing ? <p className="sg-muted">{showing.description}</p> : null}
      </Modal>
    </section>
  );
}

export default function Layouts() {
  // Variation Swatches has a second list on this page: the store's attributes.
  if (_admin.module === 'product-swatches') {
    // Its Templates tab (earlier a page, …-templates) shows only the ready-made templates; the main page is the Attributes tab.
    return _admin.tab === 'templates' || /-templates$/.test(_admin.page) ? <TemplateList templatesOnly /> : <SwatchAttributes />;
  }
  return <TemplateList />;
}

/** A module page: its templates only. Each is customized, saved and switched on from its card. */
function TemplateList({ templatesOnly = false }) {
  const module = _admin.module;
  const [data, setData] = useState(null);

  const load = useCallback(async () => {
    try {
      // Only the template cards are shown, so ask for as few layouts as possible.
      setData(await api.getLayouts(module, { per_page: 1 }));
    } catch (e) {
      message.error(e.message);
    }
  }, [module]);

  useEffect(() => { load(); }, [load]);

  const cards = data ? data.cards : [];
  const designs = cards.filter((c) => c.is_design);
  const others = cards.filter((c) => !c.is_design);

  return (
    <div className="sg-page">
      <Header />
      <div className="sg-body">
        <ModuleHeader module={module} description={data ? data.module.description : ''} />
        {data ? null : <div className="sg-designs-more"><Spin size="large" /></div>}
        {designs.length ? <TemplateGallery module={module} title={__( 'Page designs', 'shopglut' )} cards={designs} onChanged={load} /> : null}
        {others.length ? <TemplateGallery module={module} title={__( 'Templates', 'shopglut' )} cards={others} onChanged={load} templatesOnly={templatesOnly} /> : null}
      </div>
    </div>
  );
}
