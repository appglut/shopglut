import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Button, Empty, Input, Modal, Result, Segmented, Select, Skeleton, message } from 'antd';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowLeft, faCheck, faLock, faArrowUpRightFromSquare, faChevronLeft, faChevronRight, faEye, faLayerGroup, faMagnifyingGlass, faPuzzlePiece, faRotate, faStar, faXmark } from '@fortawesome/free-solid-svg-icons';
import { __, _n, sprintf } from '@wordpress/i18n';
import Header from '../components/Header';
import ModulesPanel from '../components/ModulesPanel';
import SetupChoices from '../components/SetupChoices';
import { _admin } from '../components/adminData';
import * as api from '../services/api';
import './templates.css';

const STEP = 24;
const QUERY = new URLSearchParams(window.location.search);
const SETUP = _admin.page === 'shopglut-setup';
const SANDBOX = 'allow-scripts allow-same-origin';
const WIDTHS = { desktop: '100%', tablet: '820px', mobile: '390px' };

const TierBadge = ({ tier }) => (
  <span className={'sg-tpl-tier is-' + tier}>{tier === 'pro' ? __( 'Pro', 'shopglut' ) : __( 'Free', 'shopglut' )}</span>
);

/** A page drawn small. The frame is only created once the card is close to the screen. */
function Thumb({ src, title }) {
  const box = useRef(null);
  const [seen, setSeen] = useState(false);
  const [scale, setScale] = useState(0.22);

  useEffect(() => {
    const el = box.current;
    const near = new IntersectionObserver(([entry]) => entry.isIntersecting && setSeen(true), { rootMargin: '300px' });
    const size = new ResizeObserver(() => setScale(el.clientWidth / 1280));
    near.observe(el);
    size.observe(el);
    return () => { near.disconnect(); size.disconnect(); };
  }, []);

  return (
    <span className="sg-tpl-frame" ref={box}>
      {seen && <iframe src={src} title={title} sandbox={SANDBOX} scrolling="no" tabIndex={-1} loading="lazy" style={{ transform: `scale(${scale})` }} />}
    </span>
  );
}

function Card({ title, note, tier, media, onOpen, openLabel, onPreview, lockedUrl, badge, footer, selected }) {
  const locked = !!lockedUrl;
  const cover = locked ? undefined : onOpen || onPreview;
  return (
    <article className={'sg-tpl-card' + (selected ? ' is-selected' : '') + (locked ? ' is-locked' : '')}>
      <div className="sg-tpl-media">
        {media}
        <TierBadge tier={tier} />
        {badge ? <span className="sg-tpl-badge"><FontAwesomeIcon icon={faCheck} /> {badge}</span> : null}
        {cover ? <button type="button" className="sg-tpl-cover" onClick={cover} aria-label={title} /> : null}
        {locked ? <a className="sg-tpl-cover" href={lockedUrl} target="_blank" rel="noopener" aria-label={sprintf( __( 'Preview “%s” on appglut.com', 'shopglut' ), title )} /> : null}
        <div className="sg-tpl-hover">
          {locked ? (
            <Button type="primary" href={lockedUrl} target="_blank" rel="noopener" icon={<FontAwesomeIcon icon={faArrowUpRightFromSquare} />}>{__( 'Preview Pro theme', 'shopglut' )}</Button>
          ) : (
            <>
              {onOpen && <Button type="primary" icon={<FontAwesomeIcon icon={faLayerGroup} />} onClick={onOpen}>{openLabel}</Button>}
              <Button type={onOpen ? 'default' : 'primary'} icon={<FontAwesomeIcon icon={faEye} />} onClick={onPreview}>{__( 'Full preview', 'shopglut' )}</Button>
            </>
          )}
        </div>
      </div>
      <div className="sg-tpl-info">
        <h3>{title}</h3>
        <p>{note}</p>
        {footer}
      </div>
    </article>
  );
}

/** A grid that grows with a "Load more" button; it starts again whenever the filters change. */
function Grid({ items, render, resetKey }) {
  const [count, setCount] = useState(STEP);
  useEffect(() => setCount(STEP), [resetKey]);

  if (!items.length) return <Empty description={__( 'Nothing matches these filters.', 'shopglut' )} />;
  return (
    <>
      <div className="sg-tpl-grid">{items.slice(0, count).map(render)}</div>
      {count < items.length && (
        <div className="sg-tpl-more">
          <Button size="large" onClick={() => setCount(count + STEP)}>{sprintf( __( 'Load more (%d left)', 'shopglut' ), items.length - count )}</Button>
        </div>
      )}
    </>
  );
}

/** Full screen preview of one page, with arrows to move through the list it came from. */
function Preview({ list, start, onClose, onModules }) {
  const [index, setIndex] = useState(start);
  const [device, setDevice] = useState('desktop');
  const item = list[index];
  const move = useCallback((step) => setIndex((i) => (i + step + list.length) % list.length), [list.length]);

  useEffect(() => {
    const keys = (e) => {
      if (document.querySelector('.sg-mp .ant-drawer-content-wrapper:not(.ant-drawer-content-wrapper-hidden)')) return;
      if (e.key === 'Escape') onClose();
      if (e.target.closest && e.target.closest('.ant-select, .ant-segmented, input')) return;
      if (e.key === 'ArrowRight') move(1);
      if (e.key === 'ArrowLeft') move(-1);
    };
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', keys);
    return () => { document.body.style.overflow = overflow; window.removeEventListener('keydown', keys); };
  }, [move, onClose]);

  return (
    <div className="sg-tpl-preview" role="dialog" aria-modal="true" aria-label={item.title}>
      <div className="sg-tpl-bar">
        <div className="sg-tpl-bar-title">
          <Button type="text" aria-label={__( 'Close preview', 'shopglut' )} icon={<FontAwesomeIcon icon={faXmark} />} onClick={onClose} autoFocus />
          <strong>{item.group}</strong>
          <TierBadge tier={item.tier} />
        </div>
        <div className="sg-tpl-bar-nav">
          <Button aria-label={__( 'Previous page', 'shopglut' )} icon={<FontAwesomeIcon icon={faChevronLeft} />} onClick={() => move(-1)} disabled={list.length < 2} />
          <Select value={index} onChange={setIndex} showSearch optionFilterProp="label" popupMatchSelectWidth={false} className="sg-tpl-pick" options={list.map((p, i) => ({ value: i, label: p.title }))} />
          <Button aria-label={__( 'Next page', 'shopglut' )} icon={<FontAwesomeIcon icon={faChevronRight} />} onClick={() => move(1)} disabled={list.length < 2} />
        </div>
        <div className="sg-tpl-bar-actions">
          <Segmented value={device} onChange={setDevice} options={[
            { value: 'desktop', label: __( 'Desktop', 'shopglut' ) },
            { value: 'tablet', label: __( 'Tablet', 'shopglut' ) },
            { value: 'mobile', label: __( 'Mobile', 'shopglut' ) },
          ]} />
          <Button icon={<FontAwesomeIcon icon={faPuzzlePiece} />} onClick={() => onModules(item)}>{__( 'Apply modules', 'shopglut' )}</Button>
          <Button href={item.base + item.pv} target="_blank" rel="noopener" icon={<FontAwesomeIcon icon={faArrowUpRightFromSquare} />}>{__( 'New tab', 'shopglut' )}</Button>
          {item.tier === 'pro' && !_admin.pro_enabled && (
            <Button type="primary" href={_admin.pro_url} target="_blank" rel="noopener" icon={<FontAwesomeIcon icon={faStar} />}>{__( 'Get Pro', 'shopglut' )}</Button>
          )}
        </div>
      </div>
      <div className="sg-tpl-stage">
        <iframe key={item.pv + device} src={item.base + item.pv} title={item.title} sandbox={SANDBOX} style={{ width: WIDTHS[device] }} />
      </div>
    </div>
  );
}

function TierFilter({ value, onChange, items }) {
  const n = (tier) => items.filter((i) => i.tier === tier).length;
  return (
    <Segmented value={value} onChange={onChange} options={[
      { value: 'all', label: sprintf( __( 'All (%d)', 'shopglut' ), items.length ) },
      { value: 'free', label: sprintf( __( 'Free (%d)', 'shopglut' ), n('free') ) },
      { value: 'pro', label: sprintf( __( 'Pro (%d)', 'shopglut' ), n('pro') ) },
    ]} />
  );
}

const matches = (item, query, fields) => !query || fields.map((f) => item[f]).join(' ').toLowerCase().includes(query.trim().toLowerCase());

/** Address of a theme page: versions live in the ShopGlut library, the theme's own pages with the store websites. */
const pageBase = (data, page) => (page.lib ? data.base : data.stores_base);

/** Entries of the full screen preview for pages of one theme. */
const previewList = (data, store, pages) => pages.map((p) => ({ title: p.title, group: store.title, tier: store.tier, pv: p.pv, base: pageBase(data, p), design: { id: store.id, name: store.title } }));

/** Where the version of each Woo page is picked: when a theme is activated, and later to change it. */
function VersionChooser({ data, store, tabs, start, isActive, onClose, onSave }) {
  const [draft, setDraft] = useState(start);
  const [saving, setSaving] = useState(false);
  const unchanged = tabs.every((t) => draft[t.id] === start[t.id]);

  const save = async () => {
    setSaving(true);
    const saved = await onSave(draft);
    setSaving(false);
    if (saved) onClose();
  };

  return (
    <Modal open width={980} onCancel={onClose} onOk={save} confirmLoading={saving}
      title={isActive ? sprintf( __( 'Page versions of “%s”', 'shopglut' ), store.title ) : sprintf( __( 'Activate “%s”', 'shopglut' ), store.title )}
      okText={isActive ? __( 'Save changes', 'shopglut' ) : __( 'Activate theme', 'shopglut' )}
      okButtonProps={{ disabled: isActive && unchanged }}>
      <p>{isActive
        ? __( 'Pick another version for any page and save. You can change them again at any time.', 'shopglut' )
        : __( 'Pick a version for each page. You can change them at any time after activating.', 'shopglut' )}</p>
      <div className="sg-tpl-chooser">
        {tabs.map((t) => {
          const n = Math.max(0, t.pages.findIndex((p) => p.pv === draft[t.id]));
          const page = t.pages[n];
          const href = pageBase(data, page) + page.pv;
          return (
            <div key={t.id} className="sg-tpl-choice">
              <div className="sg-tpl-media"><Thumb key={page.pv} src={href} title={page.title} /></div>
              <div className="sg-tpl-choice-head">
                <b>{t.label}</b>
                <a href={href} target="_blank" rel="noopener">{__( 'Preview', 'shopglut' )} <FontAwesomeIcon icon={faArrowUpRightFromSquare} /></a>
              </div>
              <Select value={page.pv} aria-label={sprintf( __( '%s version', 'shopglut' ), t.label )} popupMatchSelectWidth={false}
                onChange={(pv) => setDraft({ ...draft, [t.id]: pv })}
                options={t.pages.map((p, i) => ({ value: p.pv, label: sprintf( __( 'Version %1$d: %2$s', 'shopglut' ), i + 1, p.title ) + (p.lib ? '' : ' ' + __( '(theme preview)', 'shopglut' )) }))} />
            </div>
          );
        })}
      </div>
      {!isActive && <p><b>{sprintf( __( 'Your WordPress theme changes to “ShopGlut · %s”.', 'shopglut' ), store.title )}</b> {__( 'Visitors see the new header, footer and home page at once. Menus, widgets and your home page set in the current theme are not carried over. Deactivate gives you the earlier theme back.', 'shopglut' )}</p>}
      <p className="sg-muted">{isActive
        ? __( 'A changed page becomes the active design of its ShopGlut builder, where you can set it and its modules.', 'shopglut' )
        : __( 'The six Woo pages become the active designs of the ShopGlut builders and show your own products. Pages marked as a theme preview use the closest design of this theme.', 'shopglut' )}</p>
      {data.active && !isActive ? <p>{sprintf( __( 'It replaces the active theme, “%s”.', 'shopglut' ), data.active.name )}</p> : null}
    </Modal>
  );
}

/** One Woo Theme: each Woo page with all its versions, then the other pages of the theme. */
function ThemeDetail({ data, store, initialType, onBack, onPreview, onModules, onActive }) {
  const tabs = [...data.types, { id: 'other', label: __( 'Home and other pages', 'shopglut' ) }]
    .map((t) => ({ ...t, pages: store.pages.filter((p) => p.kind === t.id) }))
    .filter((t) => t.pages.length);
  const [type, setType] = useState(tabs.some((t) => t.id === initialType) ? initialType : tabs[0].id);
  const current = tabs.find((t) => t.id === type) || tabs[0];
  const list = previewList(data, store, current.pages);
  const versions = store.pages.filter((p) => p.kind !== 'other').length;

  const active = data.active && data.active.id === store.id ? data.active : null;
  const wooTabs = tabs.filter((t) => t.id !== 'other');
  /** The version of a page that is saved with the active theme, or its first one. */
  const savedPv = (t) => {
    const pv = active && active.pages[t.id] ? active.pages[t.id].pv : '';
    return t.pages.some((p) => p.pv === pv) ? pv : (t.pages.find((p) => p.lib) || t.pages[0]).pv;
  };
  const [chosen, setChosen] = useState(() => Object.fromEntries(wooTabs.map((t) => [t.id, savedPv(t)])));
  const [busy, setBusy] = useState(false);
  const [choosing, setChoosing] = useState(false);

  /** Run a theme request. Returns whether it worked. */
  const run = async (call, done) => {
    setBusy(true);
    try {
      const result = await call();
      onActive(result.active);
      message.success(done);
      return true;
    } catch (e) {
      message.error(e.message);
      return false;
    } finally {
      setBusy(false);
    }
  };

  /** Activate with these versions, or save them when the theme is already active. */
  const saveVersions = async (next, done) => {
    const saved = await run(() => api.activateTheme(store.id, next), done || (active ? __( 'Page versions saved.', 'shopglut' ) : __( 'Theme activated. It is now your WordPress theme.', 'shopglut' )));
    if (saved) setChosen(next);
    return saved;
  };

  /** "Use this version" on a card: saved at once on the active theme, otherwise kept for activation. */
  const pick = (tab, page, number) => {
    const next = { ...chosen, [tab.id]: page.pv };
    if (!active) {
      setChosen(next);
      return;
    }
    saveVersions(next, sprintf( __( '%1$s changed to version %2$d.', 'shopglut' ), tab.label, number ));
  };

  return (
    <>
      {choosing ? <VersionChooser data={data} store={store} tabs={wooTabs} start={chosen} isActive={!!active} onClose={() => setChoosing(false)} onSave={saveVersions} /> : null}
      <div className="sg-tpl-detail">
        <Button icon={<FontAwesomeIcon icon={faArrowLeft} />} onClick={onBack}>{__( 'All Woo Themes', 'shopglut' )}</Button>
        <div>
          <h2>{store.title} <TierBadge tier={store.tier} /></h2>
          <p>{store.group}{store.desc ? ' · ' + store.desc : ''}</p>
        </div>
        <div className="sg-tpl-detail-actions">
          <Button icon={<FontAwesomeIcon icon={faPuzzlePiece} />} onClick={onModules}>{__( 'Apply modules', 'shopglut' )}</Button>
          {active ? <Button loading={busy} onClick={() => run(api.deactivateTheme, __( 'Theme deactivated. Your earlier theme and page layouts are back.', 'shopglut' ))}>{__( 'Deactivate', 'shopglut' )}</Button> : null}
          {active ? (
            <>
              <span className="sg-tpl-active"><FontAwesomeIcon icon={faCheck} /> {__( 'Active theme', 'shopglut' )}</span>
              <Button type="primary" icon={<FontAwesomeIcon icon={faLayerGroup} />} onClick={() => setChoosing(true)} disabled={busy}>{__( 'Change page versions', 'shopglut' )}</Button>
            </>
          ) : (
            <Button type="primary" icon={<FontAwesomeIcon icon={faCheck} />} onClick={() => setChoosing(true)} disabled={!wooTabs.length}>{__( 'Activate theme', 'shopglut' )}</Button>
          )}
        </div>
      </div>
      <div className="sg-tpl-types">
        {tabs.map((t) => (
          <button key={t.id} type="button" className={t.id === current.id ? 'active' : ''} onClick={() => setType(t.id)}>
            {t.label}<span>{t.pages.length}</span>
          </button>
        ))}
      </div>
      {versions > 0 && current.id !== 'other' ? (
        <p className="sg-subtitle sg-tpl-note">{sprintf( _n( '%d version of this page in this theme.', '%d versions of this page in this theme.', current.pages.length, 'shopglut' ), current.pages.length )} {active ? __( 'Click “Use this version” to change the one your theme uses; it is saved at once.', 'shopglut' ) : __( 'Choose one here, or when you activate the theme.', 'shopglut' )}</p>
      ) : null}
      <Grid items={current.pages} resetKey={store.id + current.id} render={(p, i) => (
        <Card key={p.pv} title={p.title} note={current.id === 'other' ? store.title : sprintf( __( '%1$s · version %2$d', 'shopglut' ), current.label, i + 1 )} tier={store.tier}
          media={<Thumb src={pageBase(data, p) + p.pv} title={p.title} />} onPreview={() => onPreview(list, i)}
          selected={chosen[current.id] === p.pv}
          footer={current.id === 'other' ? null : (
            <Button block className="sg-tpl-use" disabled={busy} type={chosen[current.id] === p.pv ? 'primary' : 'default'} aria-pressed={chosen[current.id] === p.pv}
              icon={chosen[current.id] === p.pv ? <FontAwesomeIcon icon={faCheck} /> : null} onClick={() => chosen[current.id] !== p.pv && pick(current, p, i + 1)}>
              {chosen[current.id] === p.pv ? (active ? __( 'In use', 'shopglut' ) : __( 'Selected', 'shopglut' )) : __( 'Use this version', 'shopglut' )}
            </Button>
          )} />
      )} />
    </>
  );
}

export default function Templates() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [group, setGroup] = useState('all');
  const [tier, setTier] = useState('all');
  const [query, setQuery] = useState('');
  const [store, setStore] = useState(null);
  const [preview, setPreview] = useState(null);
  const [modulesFor, setModulesFor] = useState(null);
  const [inUse, setInUse] = useState(null);

  /** The design whose module settings the store uses (empty until some are applied). */
  const loadInUse = useCallback(() => {
    api.getPresentation({ target: 'theme' }).then((d) => setInUse(d.design)).catch(() => setInUse(null));
  }, []);
  useEffect(() => loadInUse(), [loadInUse]);

  /** Module settings of the whole store, chosen while looking at a Woo Theme. */
  const themeModules = (design) => setModulesFor({ title: sprintf( __( 'Modules with “%s”', 'shopglut' ), design.name ), target: 'theme', design, fromLibrary: true, pageType: '' });
  /** Every preview is a page of a theme, so its modules are the theme's. */
  const pageModules = (item) => themeModules(item.design);
  const storeModules = () => setModulesFor({ title: __( 'Modules on all store pages', 'shopglut' ), target: 'theme' });

  const load = useCallback((refresh) => {
    setData(null);
    setError('');
    api.getTemplates(refresh).then(setData).catch((e) => setError(e.message));
  }, []);
  useEffect(() => load(false), [load]);

  const closePreview = useCallback(() => setPreview(null), []);
  const openStore = (s) => { setStore(s); window.scrollTo(0, 0); };
  const themeList = useRef(null);
  const browse = () => { setStore(null); setTimeout(() => themeList.current && themeList.current.scrollIntoView({ behavior: 'smooth' }), 0); };

  const groups = useMemo(() => {
    if (!data) return [];
    const count = {};
    data.stores.forEach((s) => { count[s.group] = (count[s.group] || 0) + 1; });
    return Object.keys(count).sort().map((g) => ({ value: g, label: `${g} (${count[g]})` }));
  }, [data]);

  const storeItems = data ? data.stores.filter((s) => group === 'all' || s.group === group) : [];
  const stores = storeItems.filter((s) => (tier === 'all' || s.tier === tier) && matches(s, query, ['title', 'group', 'desc']));

  const storePreview = (s) => setPreview({ list: previewList(data, s, s.pages), index: 0 });
  const setActive = (active) => setData((d) => ({ ...d, active }));
  const activeStore = data && data.active ? data.stores.find((s) => s.id === data.active.id) : null;

  return (
    <div className="sg-page">
      <Header actions={<><Button ghost icon={<FontAwesomeIcon icon={faPuzzlePiece} />} onClick={storeModules}>{__( 'Store modules', 'shopglut' )}</Button><Button ghost icon={<FontAwesomeIcon icon={faRotate} />} onClick={() => load(true)} disabled={!data && !error}>{__( 'Refresh', 'shopglut' )}</Button></>} />
      <div className="sg-body">
        <div className="sg-page-head">
          <div>
            <h1 className="sg-title">{SETUP ? __( 'Set up your store', 'shopglut' ) : __( 'Woo Themes', 'shopglut' )}</h1>
            <p className="sg-subtitle">{SETUP
              ? __( 'Choose how your store pages look. You can change this at any time under ShopGlut → Store Setup.', 'shopglut' )
              : __( 'Complete Woo Themes, free and Pro, with several versions of every Woo page. Previews load from appglut.com.', 'shopglut' )}</p>
          </div>
        </div>

        {SETUP && !store ? <SetupChoices activeId={data && data.active ? data.active.id : ''} onBrowse={browse} onChanged={() => load(false)} /> : null}
        {SETUP ? <div ref={themeList}>{!store ? <><h2>{__( 'ShopGlut Woo Themes', 'shopglut' )}</h2><p className="sg-subtitle sg-tpl-note">{__( 'Previews load from appglut.com.', 'shopglut' )}</p></> : null}</div> : null}

        {data && data.active ? (
          <div className="sg-tpl-inuse">
            <span>
              {sprintf( __( 'Active theme: %s.', 'shopglut' ), data.active.name )}
              {data.active.allowed ? '' : ' ' + __( 'It needs ShopGlut Pro, so its colour and fonts are not applied now.', 'shopglut' )}
            </span>
            {activeStore && !activeStore.locked ? <Button size="small" onClick={() => openStore(activeStore)}>{__( 'Open theme', 'shopglut' )}</Button> : null}
          </div>
        ) : null}

        {inUse && inUse.name ? (
          <div className="sg-tpl-inuse">
            <span>{sprintf( __( 'Your store uses the module settings you chose with “%s”.', 'shopglut' ), inUse.name )}</span>
            <Button size="small" onClick={storeModules}>{__( 'Edit or reset', 'shopglut' )}</Button>
          </div>
        ) : null}

        {error && <Result status="warning" title={error} extra={<Button type="primary" onClick={() => load(true)}>{__( 'Try again', 'shopglut' )}</Button>} />}
        {!data && !error && <Skeleton active paragraph={{ rows: 8 }} />}

        {data && store && <ThemeDetail key={store.id} data={data} store={store} initialType={QUERY.get('type')} onModules={() => themeModules({ id: store.id, name: store.title })} onBack={() => setStore(null)} onPreview={(list, index) => setPreview({ list, index })} onActive={setActive} />}

        {data && !store && (
          <>
            <div className="sg-tpl-filters">
              <TierFilter value={tier} onChange={setTier} items={storeItems} />
              <Select value={group} onChange={setGroup} popupMatchSelectWidth={false} className="sg-tpl-group" options={[{ value: 'all', label: __( 'All categories', 'shopglut' ) }, ...groups]} />
              <Input allowClear value={query} onChange={(e) => setQuery(e.target.value)} placeholder={__( 'Search themes', 'shopglut' )} prefix={<FontAwesomeIcon icon={faMagnifyingGlass} />} className="sg-tpl-search" />
            </div>

            <Grid items={stores} resetKey={[group, tier, query].join('|')} render={(s) => (
              <Card key={s.id} title={s.title} note={s.designs
                ? `${s.group} · ${sprintf( _n( '%d Woo page design', '%d Woo page designs', s.designs, 'shopglut' ), s.designs )}`
                : `${s.group} · ${sprintf( _n( '%d page', '%d pages', s.page_count, 'shopglut' ), s.page_count )}`} tier={s.tier}
                lockedUrl={s.locked ? data.pro_preview_url + '#theme-' + s.id : ''} badge={data.active && data.active.id === s.id ? __( 'Active', 'shopglut' ) : ''}
                media={s.thumb || s.image ? <img src={s.thumb || data.stores_base + s.image} alt="" loading="lazy" /> : <Thumb src={data.stores_base + s.pv} title={s.title} />}
                footer={s.locked ? <p className="sg-tpl-lock"><FontAwesomeIcon icon={faLock} /> {__( 'Preview on appglut.com. Activation needs ShopGlut Pro.', 'shopglut' )}</p> : null}
                openLabel={__( 'View pages', 'shopglut' )} onOpen={() => openStore(s)} onPreview={() => storePreview(s)} />
            )} />
          </>
        )}
      </div>
      {preview && <Preview list={preview.list} start={preview.index} onClose={closePreview} onModules={pageModules} />}
      <ModulesPanel request={modulesFor} onClose={() => setModulesFor(null)} onSaved={loadInUse} />
    </div>
  );
}
