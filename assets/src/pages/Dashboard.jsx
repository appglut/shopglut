import React, { useEffect, useState } from 'react';
import { Button, Skeleton, Tag, message } from 'antd';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight, faCubes, faLayerGroup, faCircleCheck, faBoxOpen, faStar, faGear, faToolbox, faStore, faSwatchbook } from '@fortawesome/free-solid-svg-icons';
import { __, _n, sprintf } from '@wordpress/i18n';
import Header from '../components/Header';
import { _admin, _pg } from '../components/adminData';
import { moduleIcon } from '../components/icons';
import * as api from '../services/api';
import { applyFilters } from '../extend';

function Stat({ icon, label, value, hint }) {
  return (
    <div className="sg-stat">
      <span className="sg-stat-icon"><FontAwesomeIcon icon={icon} /></span>
      <div>
        <div className="sg-stat-value">{value}</div>
        <div className="sg-stat-label">{label}</div>
        {hint ? <div className="sg-stat-hint">{hint}</div> : null}
      </div>
    </div>
  );
}

const WOO_PAGES = [
  ['product', __( 'Single Product', 'shopglut' )],
  ['shop', __( 'Shop / Archive', 'shopglut' )],
  ['cart', __( 'Cart', 'shopglut' )],
  ['checkout', __( 'Checkout', 'shopglut' )],
  ['my-account', __( 'My Account', 'shopglut' )],
  ['order-complete', __( 'Order Complete', 'shopglut' )],
  ['order-tracking', __( 'Order Tracking', 'shopglut' )],
];

// The builder module of each page type: its screen lists that page's designs.
const BUILDERS = { product: 'product-page', shop: 'shop-archive', cart: 'cart-page', checkout: 'checkout-page', 'my-account': 'account-page', 'order-complete': 'order-complete', 'order-tracking': 'order-tracking' };

const withArgs = (url, args) => url + (url.includes('?') ? '&' : '?') + new URLSearchParams(args).toString();

/** What the Woo Themes screen offers. Numbers appear once the library has been loaded there. */
function WooStore({ library, counts, loading }) {
  const themes = library && library.stores;
  // The page numbers are what the page builders list, not every version inside the themes.
  const total = Object.values(counts || {}).reduce((sum, n) => sum + n, 0);
  return (
    <>
      <h2 className="sg-section-title">{__( 'Woo Themes', 'shopglut' )}</h2>
      <div className="sg-card">
        <div className="sg-card-head">
          <span className="sg-module-icon"><FontAwesomeIcon icon={faStore} /></span>
          <div className="sg-card-title">{__( 'Store designs', 'shopglut' )}</div>
          {themes ? <Tag color="green">{sprintf( __( '%d free', 'shopglut' ), themes.free )}</Tag> : null}
          {themes ? <Tag color="gold">{sprintf( __( '%d Pro', 'shopglut' ), themes.pro )}</Tag> : null}
        </div>
        {themes ? <div className="sg-stat-value">{themes.total}</div> : null}
        <p className="sg-card-text">
          {__( 'Complete store designs for your WooCommerce pages.', 'shopglut' )}
          {total ? ' ' + sprintf( __( 'The page builders list %d page designs.', 'shopglut' ), total ) : ''}
        </p>
        <div className="sg-woo-types">
          {WOO_PAGES.map(([type, label]) => (
            <a key={type} href={(_admin.modules[BUILDERS[type]] || {}).url || withArgs(_pg.templates, { type })}>
              {label}{counts && counts[type] ? <span>{counts[type]}</span> : null}
            </a>
          ))}
        </div>
        <div className="sg-card-actions"><Button type="primary" href={_pg.templates}>{__( 'Browse Woo Themes', 'shopglut' )}</Button></div>
      </div>
      <p className="sg-muted sg-woo-note">
        {__( 'Preview designs on desktop, tablet and phone, and activate a theme to use its colour and fonts. Page designs are not imported into your store yet. Previews load from appglut.com.', 'shopglut' )}
        {!loading && !library ? ' ' + __( 'Open Woo Themes to see how many designs are available.', 'shopglut' ) : ''}
      </p>
    </>
  );
}

export default function Dashboard() {
  const [data, setData] = useState(null);

  useEffect(() => {
    api.getDashboard().then(setData).catch((e) => message.error(e.message));
  }, []);

  const stats = data ? data.stats : null;
  const builders = data ? data.modules.filter((m) => m.layouts) : [];
  const others = data ? data.modules.filter((m) => !m.layouts) : [];

  const cards = applyFilters('shopglut.dashboard.cards', [], { data });

  return (
    <div className="sg-page">
      <Header />
      <div className="sg-body">
        <section className="sg-hero">
          <div>
            <h1 className="sg-hero-title">{__( 'Build your WooCommerce store', 'shopglut' )}</h1>
            <p className="sg-hero-text">{__( 'Product pages, shop and archive pages, cart, checkout, My Account and thank you page — one plugin, one place.', 'shopglut' )}</p>
            <div className="sg-hero-actions">
              <Button type="primary" size="large" href={_pg.modules}>{__( 'Manage modules', 'shopglut' )}</Button>
              {_pg.templates ? <Button size="large" ghost href={_pg.templates} icon={<FontAwesomeIcon icon={faSwatchbook} />}>{__( 'Visit Woo Themes', 'shopglut' )}</Button> : null}
              {_pg.pro ? <Button size="large" ghost href={_pg.pro} icon={<FontAwesomeIcon icon={faStar} />}>{__( 'See Pro features', 'shopglut' )}</Button> : null}
            </div>
          </div>
          <div className="sg-hero-version">
            <Tag color="purple">v{_admin.version}</Tag>
            {_admin.pro_enabled ? <Tag color="gold">{__( 'Pro active', 'shopglut' )}</Tag> : null}
          </div>
        </section>

        <div className="sg-stats">
          {stats ? (
            <>
              <Stat icon={faCubes} label={__( 'Modules on', 'shopglut' )} value={`${stats.modules_enabled} / ${stats.modules_total}`} />
              <Stat icon={faLayerGroup} label={__( 'Layouts', 'shopglut' )} value={stats.layouts} />
              <Stat icon={faCircleCheck} label={__( 'Active layouts', 'shopglut' )} value={stats.layouts_active} />
              <Stat icon={faBoxOpen} label={__( 'Published products', 'shopglut' )} value={stats.products} hint={data.wc.version ? sprintf( __( 'WooCommerce %s', 'shopglut' ), data.wc.version ) : ''} />
            </>
          ) : [0, 1, 2, 3].map((i) => <div key={i} className="sg-stat"><Skeleton active paragraph={false} /></div>)}
        </div>

        {cards.length ? <div className="sg-grid sg-grid-cards">{cards}</div> : null}

        {_pg.templates ? <WooStore library={data ? data.library : null} counts={data ? data.designs : null} loading={!data} /> : null}

        <h2 className="sg-section-title">{__( 'Builders', 'shopglut' )}</h2>
        <div className="sg-grid">
          {!data ? [0, 1, 2].map((i) => <div key={i} className="sg-card"><Skeleton active /></div>) : builders.map((m) => (
            <a key={m.id} href={m.blocked ? undefined : m.enabled ? (_admin.modules[m.id] || {}).url : _pg.modules} aria-disabled={m.blocked || undefined} className={'sg-card sg-card-link' + (m.enabled ? '' : ' is-off') + (m.blocked ? ' is-blocked' : '')}>
              <div className="sg-card-head">
                <span className="sg-module-icon"><FontAwesomeIcon icon={moduleIcon(m.icon)} /></span>
                <div className="sg-card-title">{m.title}</div>
                {m.blocked ? <Tag>{__( 'Disabled', 'shopglut' )}</Tag> : !m.enabled ? <Tag>{__( 'Off', 'shopglut' )}</Tag> : null}
              </div>
              <p className="sg-card-text">{m.description}</p>
              <div className="sg-card-foot">
                <span>{sprintf( _n( '%1$d layout · %2$d active', '%1$d layouts · %2$d active', m.layout_count, 'shopglut' ), m.layout_count, m.active_count )}</span>
                <FontAwesomeIcon icon={faArrowRight} />
              </div>
            </a>
          ))}
        </div>

        <h2 className="sg-section-title">{__( 'Store features', 'shopglut' )}</h2>
        <div className="sg-grid">
          {data ? others.map((m) => (
            <a key={m.id} href={m.blocked ? undefined : m.enabled && m.has_settings ? (_admin.modules[m.id] || {}).url : _pg.modules} aria-disabled={m.blocked || undefined} className={'sg-card sg-card-link' + (m.enabled ? '' : ' is-off') + (m.blocked ? ' is-blocked' : '')}>
              <div className="sg-card-head">
                <span className="sg-module-icon"><FontAwesomeIcon icon={moduleIcon(m.icon)} /></span>
                <div className="sg-card-title">{m.title}</div>
                {m.blocked ? <Tag>{__( 'Disabled', 'shopglut' )}</Tag> : m.pro && !m.available ? <Tag color="gold">Pro</Tag> : !m.enabled ? <Tag>{__( 'Off', 'shopglut' )}</Tag> : null}
              </div>
              <p className="sg-card-text">{m.description}</p>
              <div className="sg-card-foot"><span>{m.blocked ? __( 'Disabled on this site', 'shopglut' ) : m.enabled ? __( 'Configure', 'shopglut' ) : __( 'Turn on in Modules', 'shopglut' )}</span>{m.blocked ? null : <FontAwesomeIcon icon={faArrowRight} />}</div>
            </a>
          )) : null}
        </div>

        <div className="sg-grid sg-quick">
          <a className="sg-card sg-card-link sg-card-row" href={_pg.settings}><span className="sg-module-icon"><FontAwesomeIcon icon={faGear} /></span><div><div className="sg-card-title">{__( 'Global Settings', 'shopglut' )}</div><p className="sg-card-text">{__( 'Accent color, asset loading and custom CSS.', 'shopglut' )}</p></div></a>
          <a className="sg-card sg-card-link sg-card-row" href={_pg.tools}><span className="sg-module-icon"><FontAwesomeIcon icon={faToolbox} /></span><div><div className="sg-card-title">{__( 'Tools', 'shopglut' )}</div><p className="sg-card-text">{__( 'Export, import, system status and reset.', 'shopglut' )}</p></div></a>
        </div>
      </div>
    </div>
  );
}
