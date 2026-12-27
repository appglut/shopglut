import React, { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Collapse, Drawer, Empty, Input, Segmented, Select, Skeleton, Space, Tag, notification } from 'antd';
import { __, sprintf } from '@wordpress/i18n';
import * as api from '../services/api';
import './modules-panel.css';

/** A copy of `all` with one value of one area changed; an empty value removes it (inherit). */
const withValue = (all, module, area, key, value) => {
  const next = { ...all[module][area] };
  if (value) next[key] = value; else delete next[key];
  return { ...all, [module]: { ...all[module], [area]: next } };
};

const fromWhere = (field) => (field.inherit_from === 'theme'
  ? sprintf( __( 'Theme: %s', 'shopglut' ), field.inherit_label )
  : sprintf( __( 'Default: %s', 'shopglut' ), field.inherit_label ));

function Field({ field, value, onChange, id }) {
  if (field.type === 'select') {
    return <Select id={id} allowClear value={value || undefined} placeholder={fromWhere(field)} options={field.options} onChange={(v) => onChange(v || '')} popupMatchSelectWidth={false} style={{ width: '100%' }} />;
  }
  const input = <Input id={id} allowClear value={value || ''} maxLength={120} placeholder={fromWhere(field)} onChange={(e) => onChange(e.target.value.trim() === '' ? '' : e.target.value)} />;
  if (field.type !== 'color') return input;
  const swatch = [value, field.inherit].find((c) => /^#[0-9a-f]{6}$/i.test(c || '')) || '#ffffff';
  return (
    <span className="sg-mp-color">
      <input type="color" value={swatch} onChange={(e) => onChange(e.target.value)} aria-label={field.label} />
      {input}
    </span>
  );
}

function Area({ module, area, values, onChange }) {
  const stateField = area.fields.find((f) => f.type === 'state');
  const others = area.fields.filter((f) => f.type !== 'state');
  const changed = others.filter((f) => values[f.key]).length;
  return (
    <section className="sg-mp-area">
      <div className="sg-mp-area-head">
        <div>
          <h4>{area.title}</h4>
          <p>{area.desc}</p>
        </div>
        {stateField && (
          <Segmented
            aria-label={area.title}
            value={values.state || 'default'}
            onChange={(v) => onChange('state', v === 'default' ? '' : v)}
            options={[
              { value: 'default', label: fromWhere(stateField) },
              { value: 'on', label: __( 'On', 'shopglut' ) },
              { value: 'off', label: __( 'Off', 'shopglut' ) },
            ]}
          />
        )}
      </div>
      {others.length > 0 && values.state !== 'off' && (
        <Collapse ghost size="small" items={[{
          key: 'more',
          label: <span>{__( 'Position and style', 'shopglut' )}{changed ? <Tag color="magenta" style={{ marginLeft: 8 }}>{sprintf( __( '%d changed', 'shopglut' ), changed )}</Tag> : null}</span>,
          children: (
            <div className="sg-mp-fields">
              {others.map((f) => {
                const id = ['sg-mp', module, area.id, f.key].join('-');
                return (
                  <div key={f.key}>
                    <label htmlFor={id}>{f.label}</label>
                    <Field id={id} field={f} value={values[f.key]} onChange={(v) => onChange(f.key, v)} />
                  </div>
                );
              })}
            </div>
          ),
        }]} />
      )}
      {area.templates.length > 0 && (
        <p className="sg-mp-note">
          {__( 'These page templates have their own settings, which win over this:', 'shopglut' )}{' '}
          {area.templates.map((t, i) => <React.Fragment key={t.url}>{i ? ', ' : ''}<a href={t.url}>{t.name}</a></React.Fragment>)}
        </p>
      )}
    </section>
  );
}

/**
 * Apply or switch off modules for the whole store ("store theme") or for one page template.
 *
 * request: null (closed) or { title, target: 'theme' | 'layout', id, pageType, design: { id, name } }.
 */
export default function ModulesPanel({ request, onClose, onSaved }) {
  const [where, setWhere] = useState(0); // 0 = whole store, otherwise a layout ID.
  const [data, setData] = useState(null);
  const [draft, setDraft] = useState({});
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [dirty, setDirty] = useState(false);
  const [note, noteHolder] = notification.useNotification({ top: 60 });

  useEffect(() => { setWhere(request && request.target === 'layout' ? Number(request.id) : 0); }, [request]);

  const params = useCallback(() => ({
    target: where ? 'layout' : 'theme',
    id: where || undefined,
    page_type: request && request.pageType ? request.pageType : undefined,
  }), [where, request]);

  useEffect(() => {
    if (!request) return undefined;
    if (request.target === 'layout' && !where) return undefined;
    let live = true;
    setData(null);
    setError('');
    setDirty(false);
    api.getPresentation(params()).then((d) => {
      if (!live) return;
      const values = {};
      d.modules.forEach((m) => {
        values[m.id] = {};
        m.areas.forEach((a) => { values[m.id][a.id] = { ...a.values }; });
      });
      setDraft(values);
      setData(d);
    }).catch((e) => live && setError(e.message));
    return () => { live = false; };
  }, [request, where, params]);

  const change = (module, area, key, value) => {
    setDirty(true);
    setDraft((all) => withValue(all, module, area, key, value));
  };

  /** Set every area of a module at once: '' also clears position and style. */
  const setAll = (module, state) => {
    setDirty(true);
    setDraft((all) => {
      const areas = {};
      Object.keys(all[module.id]).forEach((a) => {
        const stateful = module.areas.find((x) => x.id === a).fields.some((f) => f.type === 'state');
        if (!state) areas[a] = {};
        else areas[a] = stateful ? { ...all[module.id][a], state } : all[module.id][a];
      });
      return { ...all, [module.id]: areas };
    });
  };

  const apply = async () => {
    setBusy(true);
    const target = params();
    const design = !where && request.design ? request.design : undefined;
    try {
      const { undo } = await api.savePresentation({ target: target.target, id: target.id, changes: draft, design });
      const key = 'sg-mp-undo';
      note.success({
        key,
        duration: 15,
        message: where ? __( 'Saved for this design.', 'shopglut' ) : __( 'Applied to your store.', 'shopglut' ),
        description: where ? __( 'It shows on the pages this design is used on.', 'shopglut' ) : __( 'Reload a store page to see it. Page caches may need clearing.', 'shopglut' ),
        btn: (
          <Button size="small" onClick={async () => {
            note.destroy(key);
            try {
              await api.savePresentation({ target: target.target, id: target.id, changes: undo.changes, design: undo.design });
              note.info({ message: __( 'Undone.', 'shopglut' ) });
              if (onSaved) onSaved();
            } catch (e) {
              note.error({ message: e.message });
            }
          }}>{__( 'Undo', 'shopglut' )}</Button>
        ),
      });
      if (onSaved) onSaved();
      onClose();
    } catch (e) {
      note.error({ message: e.message });
    } finally {
      setBusy(false);
    }
  };

  const showWhere = data && request && request.pageType && data.layouts.length > 0;

  return (
    <>
      {noteHolder}
      <Drawer
        open={!!request}
        onClose={onClose}
        width={Math.min(640, window.innerWidth)}
        zIndex={100100}
        title={request ? request.title : ''}
        rootClassName="sg-mp"
        footer={(
          <div className="sg-mp-foot">
            <Button onClick={onClose}>{__( 'Cancel', 'shopglut' )}</Button>
            <Button type="primary" onClick={apply} loading={busy} disabled={!data || !data.modules.length || !dirty}>{__( 'Apply', 'shopglut' )}</Button>
          </div>
        )}
      >
        {request && request.pageType !== undefined && request.fromLibrary ? (
          <Alert type="info" showIcon className="sg-mp-alert" message={__( 'This sets how modules work on your own store. The previewed design is not installed.', 'shopglut' )} />
        ) : null}
        {showWhere ? (
          <div className="sg-mp-where">
            <label htmlFor="sg-mp-where">{__( 'Apply to', 'shopglut' )}</label>
            <Select id="sg-mp-where" value={where} onChange={setWhere} style={{ width: '100%' }} options={[
              { value: 0, label: __( 'All pages of my store', 'shopglut' ) },
              ...data.layouts.map((l) => ({ value: l.id, label: `${l.module}: ${l.name}${l.status === 'active' ? '' : ' (' + __( 'draft', 'shopglut' ) + ')'}` })),
            ]} />
          </div>
        ) : null}
        {data && !data.enabled ? <Alert type="warning" showIcon className="sg-mp-alert" message={__( 'Theme and template settings are switched off by code on this site (shopglut_presentation_enabled).', 'shopglut' )} /> : null}
        {error && <Alert type="error" showIcon message={error} />}
        {!data && !error && <Skeleton active paragraph={{ rows: 8 }} />}
        {data && !data.modules.length && <Empty description={request && request.pageType ? __( 'No module has options for this kind of page yet.', 'shopglut' ) : __( 'No module has options for this page template yet.', 'shopglut' )} />}
        {data && data.modules.map((m) => (
          <div key={m.id} className="sg-mp-module">
            <div className="sg-mp-module-head">
              <h3>{m.title}</h3>
              <Space size={4} wrap>
                <Button size="small" onClick={() => setAll(m, 'on')}>{__( 'All on', 'shopglut' )}</Button>
                <Button size="small" onClick={() => setAll(m, 'off')}>{__( 'All off', 'shopglut' )}</Button>
                <Button size="small" onClick={() => setAll(m, '')}>{__( 'Reset to default', 'shopglut' )}</Button>
              </Space>
            </div>
            {!m.enabled && (
              <Alert type="warning" showIcon className="sg-mp-alert" message={sprintf( __( '%s is off for your whole store, so nothing here shows yet.', 'shopglut' ), m.title )} action={<Button size="small" href={data.modules_url}>{__( 'Open Modules', 'shopglut' )}</Button>} />
            )}
            {m.areas.map((a) => <Area key={a.id} module={m.id} area={a} values={(draft[m.id] || {})[a.id] || {}} onChange={(key, value) => change(m.id, a.id, key, value)} />)}
          </div>
        ))}
      </Drawer>
    </>
  );
}
