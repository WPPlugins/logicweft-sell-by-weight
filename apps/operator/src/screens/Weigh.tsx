import { Alert, Badge, Button, Field, useClasses } from '@logicweft/wc-ops-core-ui/components';
import { useMemo, useState } from 'react';
import { api, ApiError, ns } from '../api';
import { t } from '../config';
import { useApp, useRegistryVersion } from '../context';
import type { Detail, Line, Outcome, WeighList } from '../types';
import { Head, LoadState } from '../ui';
import { useLoad } from '../useLoad';
import { formatPrice, inRange, minor, parseWeight, priceOf } from '../weight';
import type { ScreenProps } from '../App';

interface Saved {
  outcome: Outcome;
  order: Detail;
}

/**
 * One order: type each weighed line's weight, see the price for it, save. A weight outside the line's range asks for
 * a second look (confirm). Once weighed, the screen shows how the difference was settled and the saved weights.
 */
export function Weigh({ param }: ScreenProps) {
  const { config } = useApp();
  const id = Number(param);
  const { data, error, loading, reload } = useLoad(() => api<Detail>(config, ns(`ops/orders/${id}`)), `order-${id}`);
  const [saved, setSaved] = useState<Detail | null>(null);
  const order = saved ?? data;

  return (
    <section className="lwwp-op-screen">
      <BackLink />
      {!order && <LoadState loading={loading} error={error} reload={reload} />}
      {order && (
        <>
          <Head title={t(config, 'orderTitle', order.number)} sub={`${order.customer} · ${order.date} ${order.time}`} action={<Badge tone="outline">{order.payment}</Badge>} />
          {order.outcome ? <Result order={order} /> : <WeighForm order={order} onSaved={(s) => setSaved(s.order)} onCurrent={setSaved} />}
          {order.note && (
            <div className="lwwp-op-card">
              <h2 className="lwwp-op-card__title">{t(config, 'customerNote')}</h2>
              <p className="lwwp-op-typed">{order.note}</p>
            </div>
          )}
          {order.otherLines.length > 0 && (
            <div className="lwwp-op-card">
              <h2 className="lwwp-op-card__title">{t(config, 'alsoInOrder')}</h2>
              <ul className="lwwp-op-plain">
                {order.otherLines.map((line) => (
                  <li key={line.id}>
                    {line.quantity} × {line.name}
                  </li>
                ))}
              </ul>
            </div>
          )}
          <Panels order={order} />
        </>
      )}
    </section>
  );
}

function BackLink() {
  const { config, go } = useApp();
  return (
    <div>
      <Button variant="ghost" size="sm" onClick={() => (window.history.length > 1 ? window.history.back() : go('/weigh-list'))}>
        {t(config, 'back')}
      </Button>
    </div>
  );
}

function WeighForm({ order, onSaved, onCurrent }: { order: Detail; onSaved: (saved: Saved) => void; onCurrent: (order: Detail) => void }) {
  const { config, online } = useApp();
  const cx = useClasses();
  const [weights, setWeights] = useState<Record<number, string>>({});
  const [waive, setWaive] = useState(false);
  const [saving, setSaving] = useState(false);
  const [outside, setOutside] = useState<number[]>([]);
  const [problem, setProblem] = useState<{ title: string; text: string } | null>(null);

  const parsed = useMemo(() => Object.fromEntries(order.weighLines.map((line) => [line.id, parseWeight(weights[line.id] ?? '')])), [order, weights]);
  const complete = order.weighLines.every((line) => parsed[line.id] !== null);
  const note = order.held ? 'heldNote' : order.takeFirst ? 'takeFirstNote' : order.taken ? 'paidNote' : 'unpaidNote';

  async function save(confirm: boolean) {
    setSaving(true);
    setProblem(null);
    try {
      const body = {
        weights: order.weighLines.map((line) => ({ item_id: line.id, weight: (weights[line.id] ?? '').trim() })),
        confirm,
        waive,
      };
      const result = await api<Saved>(config, ns(`ops/orders/${order.id}/weigh`), { method: 'POST', body });
      setOutside([]);
      onSaved(result);
    } catch (e) {
      if (e instanceof ApiError && e.code === 'lwwp_out_of_range') {
        setOutside(Array.isArray(e.data.item_ids) ? (e.data.item_ids as number[]) : []);
      } else if (e instanceof ApiError && e.code === 'lwwp_already_weighed' && e.data.current) {
        setProblem({ title: t(config, 'alreadyWeighed'), text: t(config, 'alreadyWeighedText') });
        onCurrent(e.data.current as Detail);
      } else {
        setProblem({ title: t(config, 'saveFailed'), text: e instanceof Error ? e.message : String(e) });
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <form
      className="lwwp-op-stack"
      onSubmit={(event) => {
        event.preventDefault();
        if (complete && !saving) void save(false);
      }}
    >
      <p className="lwwp-op-note">{t(config, note)}</p>
      <h2>{t(config, 'weighThese')}</h2>
      <ul className="lwwp-op-list">
        {order.weighLines.map((line, index) => (
          <LineInput
            key={line.id}
            line={line}
            order={order}
            value={weights[line.id] ?? ''}
            thousandths={parsed[line.id] ?? null}
            flagged={outside.includes(line.id)}
            autoFocus={index === 0}
            onChange={(value) => {
              setWeights((w) => ({ ...w, [line.id]: value }));
              setOutside((o) => o.filter((x) => x !== line.id));
            }}
          />
        ))}
      </ul>
      {order.taken && order.canWaive && (
        <label className="lwwp-op-check">
          <input type="checkbox" checked={waive} onChange={(e) => setWaive(e.target.checked)} />
          <span>
            <strong>{t(config, 'waive')}</strong>
            <span className="lwwp-muted lwwp-small">{t(config, 'waiveHint')}</span>
          </span>
        </label>
      )}
      {problem && <Alert tone="danger" title={problem.title} description={problem.text} />}
      {!online && <Alert tone="warn" title={t(config, 'offline')} description={t(config, 'offlineBanner')} />}
      {outside.length > 0 ? (
        <Alert
          tone="warn"
          title={t(config, 'outOfRangeTitle')}
          description={t(config, 'outOfRangeText')}
          actions={
            <Button variant="primary" size="staff" disabled={saving || !online} onClick={() => void save(true)}>
              {t(config, 'confirmReadings')}
            </Button>
          }
        />
      ) : (
        <Button type="submit" variant="primary" size="staff" block disabled={!complete || saving || !online}>
          {saving ? t(config, 'saving') : t(config, 'saveWeights')}
        </Button>
      )}
      <span className="lwwp-sr-only" aria-live="polite">
        {saving ? t(config, 'saving') : ''}
      </span>
    </form>
  );
}

function LineInput({
  line,
  order,
  value,
  thousandths,
  flagged,
  autoFocus,
  onChange,
}: {
  line: Line;
  order: Detail;
  value: string;
  thousandths: number | null;
  flagged: boolean;
  autoFocus: boolean;
  onChange: (value: string) => void;
}) {
  const { config } = useApp();
  const cx = useClasses();
  const outside = thousandths !== null && !inRange(thousandths, line.low, line.high);
  const price = thousandths === null ? '' : formatPrice(priceOf(minor(line.unitPrice, order.decimals), thousandths), order.currency, order.decimals, config.locale);
  const hint = [t(config, 'rangeIs', line.rangeText), t(config, 'chargedIs', line.charged), line.unitPriceText].join(' · ');
  return (
    <li className="lwwp-op-line" data-flagged={flagged || outside ? 'true' : undefined}>
      <strong className="lwwp-op-line__name">{line.title}</strong>
      <Field
        label={t(config, 'weightIn', line.unit)}
        hint={value !== '' && thousandths === null ? t(config, 'typeAWeight') : hint}
        error={outside ? t(config, 'outsideRange', line.rangeText) : undefined}
      >
        <input
          className={`${cx('input')} lwwp-op-weight`}
          type="text"
          inputMode="decimal"
          autoComplete="off"
          autoFocus={autoFocus}
          value={value}
          onChange={(e) => onChange(e.target.value)}
        />
      </Field>
      {price && <span className="lwwp-op-price">{t(config, 'priceForWeight', price)}</span>}
    </li>
  );
}

function Result({ order }: { order: Detail }) {
  const { config, go } = useApp();
  const outcome = order.outcome as Outcome;
  const [finding, setFinding] = useState(false);
  const text = {
    recalculated: t(config, 'resultRecalculated', outcome.total),
    exact: t(config, 'resultExact'),
    refunded: t(config, 'resultRefunded', outcome.difference),
    refund_by_hand: t(config, 'resultRefundByHand', outcome.refundByHand || outcome.difference),
    balance: t(config, 'resultBalance', outcome.balanceNumber, outcome.difference),
    waived: t(config, 'resultWaived', outcome.difference),
  }[outcome.result];
  const tone = outcome.result === 'refund_by_hand' ? 'warn' : 'info';

  async function next() {
    setFinding(true);
    try {
      const list = await api<WeighList>(config, ns('ops/weigh-list'));
      const nextOrder = list.orders.find((o) => o.id !== order.id);
      go(nextOrder ? `/order/${nextOrder.id}` : '/weigh-list');
    } catch {
      go('/weigh-list');
    } finally {
      setFinding(false);
    }
  }

  return (
    <div className="lwwp-op-stack">
      {order.stillOwed && <Alert tone="warn" title={t(config, 'stillOwed')} description={t(config, 'stillOwedText')} />}
      <Alert tone={tone} title={t(config, 'weighedTitle')} description={text} />
      <ul className="lwwp-op-list">
        {order.weighLines.map((line) => (
          <li key={line.id} className="lwwp-op-line">
            <strong className="lwwp-op-line__name">{line.title}</strong>
            <span>
              {line.actualText} · {line.unitPriceText} · {line.weighedPrice}
            </span>
          </li>
        ))}
      </ul>
      <div className="lwwp-op-actions">
        <Button variant="primary" size="staff" onClick={() => void next()} disabled={finding}>
          {t(config, 'nextOrder')}
        </Button>
      </div>
    </div>
  );
}

/** The panels from `lwwp_weigh_panels`, each drawn by the component registered under its id. */
function Panels({ order }: { order: Detail }) {
  const { config, registry } = useApp();
  useRegistryVersion(registry);
  const components = new Map(registry.weighPanels().map((p) => [p.id, p.component]));
  const word = (key: string, ...args: (string | number)[]) => t(config, key as Parameters<typeof t>[1], ...args);
  return (
    <>
      {order.panels.map((panel) => {
        const Component = components.get(panel.id);
        if (!Component) return null;
        return (
          <div key={panel.id} className="lwwp-op-card" data-panel={panel.id}>
            <h2 className="lwwp-op-card__title">{panel.title}</h2>
            <Component order={order} panel={panel} word={word} />
          </div>
        );
      })}
    </>
  );
}

export default Weigh;
