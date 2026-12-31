import React, { useEffect, useState } from 'react';
import { Button, Empty, Input, Segmented, Select, Tag } from 'antd';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faEye, faImage, faLock, faMagnifyingGlass } from '@fortawesome/free-solid-svg-icons';
import { __, sprintf } from '@wordpress/i18n';
import OriginalPreview from './OriginalPreview';
import PageThumb from './PageThumb';

/** Cards shown before "Load more": a builder can list hundreds of theme pages. */
const STEP = 24;

/**
 * Template cards with a theme filter, search, "Load more" and a Preview button under each picture,
 * which shows the template in full: its page when it has one, else `onPreview(card)`. `actions(card)` gives the buttons under a card.
 */
export default function DesignGrid({ cards, actions, resetKey, renderThumb = null, onPreview = null, wide = false }) {
  const [theme, setTheme] = useState('');
  const [group, setGroup] = useState('');
  const [query, setQuery] = useState('');
  const [count, setCount] = useState(STEP);
  const [viewing, setViewing] = useState(null);
  useEffect(() => setCount(STEP), [resetKey, theme, group, query]);

  const perTheme = {};
  cards.forEach((c) => { if (c.theme) perTheme[c.theme] = (perTheme[c.theme] || 0) + 1; });
  const themes = Object.keys(perTheme).sort();
  // A theme that is not among these cards is not filtered on.
  const picked = perTheme[theme] ? theme : '';
  // Kinds of templates, such as headers and footers.
  const groups = [...new Set(cards.map((c) => c.group).filter(Boolean))];
  const kind = groups.includes(group) ? group : '';
  const words = query.trim().toLowerCase();
  const shown = cards.filter((c) => (!picked || c.theme === picked) && (!kind || c.group === kind) && (!words || c.title.toLowerCase().includes(words)));
  // The templates in use come first.
  shown.sort((a, b) => Number(!!b.in_use) - Number(!!a.in_use));

  return (
    <>
      {themes.length > 1 ? (
        <div className="sg-designs-filters">
          <Select value={picked} onChange={setTheme} showSearch optionFilterProp="label" popupMatchSelectWidth={false} aria-label={__( 'Woo Theme', 'shopglut' )} style={{ minWidth: 240 }}
            options={[{ value: '', label: sprintf( __( 'All themes (%d)', 'shopglut' ), themes.length ) }, ...themes.map((t) => ({ value: t, label: `${t} (${perTheme[t]})` }))]} />
          <Input allowClear value={query} onChange={(e) => setQuery(e.target.value)} placeholder={__( 'Search designs', 'shopglut' )} prefix={<FontAwesomeIcon icon={faMagnifyingGlass} />} style={{ width: 260 }} />
          <span className="sg-muted">{sprintf( __( '%d designs', 'shopglut' ), shown.length )}</span>
        </div>
      ) : null}
      {groups.length > 1 ? (
        <div className="sg-designs-filters">
          <Segmented value={kind} onChange={setGroup} options={[{ value: '', label: sprintf( __( 'All (%d)', 'shopglut' ), cards.length ) }, ...groups.map((g) => ({ value: g, label: `${g} (${cards.filter((c) => c.group === g).length})` }))]} />
        </div>
      ) : null}
      {shown.length ? null : <Empty description={__( 'Nothing matches.', 'shopglut' )} />}
      <ul className={'sg-design-grid' + (wide ? ' is-wide' : '')}>
        {shown.slice(0, count).map((d) => (
          <li key={d.id} className={'sg-design-card' + (d.in_use ? ' is-used' : '')}>
            <span className="sg-design-thumb">
              {renderThumb && renderThumb(d) ? renderThumb(d) : d.image ? <img src={d.image} alt="" loading="lazy" /> : d.preview ? <PageThumb src={d.preview} title={d.title} /> : <span className="sg-template-ph"><FontAwesomeIcon icon={faImage} /></span>}
              {d.in_use ? <Tag color="green">{d.in_part ? __( 'In use on some pages', 'shopglut' ) : __( 'In use', 'shopglut' )}</Tag> : null}
              {d.pro ? <span className="sg-template-badge">{d.locked ? <FontAwesomeIcon icon={faLock} /> : null} Pro</span> : null}
            </span>
            {d.original || onPreview ? <Button type="primary" className="sg-design-view" icon={<FontAwesomeIcon icon={faEye} />} aria-label={sprintf( __( 'Preview “%s”', 'shopglut' ), d.title )} onClick={() => (onPreview && !d.preview ? onPreview(d) : setViewing(d))}>{__( 'Preview', 'shopglut' )}</Button> : null}
            <strong>{d.own_name || d.title}</strong>
            <small className="sg-muted">{d.own_name ? sprintf( __( 'Template: %s', 'shopglut' ), d.title ) : d.description}</small>
            <span className="sg-design-actions">{actions(d)}</span>
          </li>
        ))}
      </ul>
      {count < shown.length ? (
        <div className="sg-designs-more"><Button size="large" onClick={() => setCount(count + STEP)}>{sprintf( __( 'Load more (%d left)', 'shopglut' ), shown.length - count )}</Button></div>
      ) : null}
      <OriginalPreview item={viewing} heading={__( 'Preview: %s', 'shopglut' )} onClose={() => setViewing(null)} />
    </>
  );
}
