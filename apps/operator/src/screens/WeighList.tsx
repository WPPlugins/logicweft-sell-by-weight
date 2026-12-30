import { Button } from '@logicweft/wc-ops-core-ui/components';
import { api, ns } from '../api';
import { t } from '../config';
import { useApp } from '../context';
import { OrderRow } from '../OrderRow';
import type { Summary, WeighList as WeighListData } from '../types';
import { dayLabel, Head, LoadState } from '../ui';
import { useLoad } from '../useLoad';

/** Orders still to weigh, by order date, oldest first (spec "Weigh list"). */
export function WeighList() {
  const { config } = useApp();
  const { data, error, loading, reload } = useLoad(() => api<WeighListData>(config, ns('ops/weigh-list')), 'weigh-list', config.pollMs);

  const days = new Map<string, Summary[]>();
  for (const order of data?.orders ?? []) days.set(order.date, [...(days.get(order.date) ?? []), order]);

  return (
    <section className="lwwp-op-screen">
      <Head
        title={t(config, 'weighListTitle')}
        sub={data ? t(config, 'toWeighCount', data.orders.length) : undefined}
        action={
          <Button variant="secondary" size="sm" onClick={reload} disabled={loading}>
            {t(config, 'refresh')}
          </Button>
        }
      />
      {!data && <LoadState loading={loading} error={error} reload={reload} />}
      {data && data.orders.length === 0 && (
        <div className="lwwp-op-empty">
          <h2>{t(config, 'nothingToWeigh')}</h2>
          <p className="lwwp-muted">{t(config, 'nothingToWeighText')}</p>
        </div>
      )}
      {[...days.entries()].map(([date, orders]) => (
        <div key={date} className="lwwp-op-stack">
          <h2 className="lwwp-op-day">{dayLabel(date, data?.today ?? config.today, config.locale, t(config, 'today'))}</h2>
          <ul className="lwwp-op-list">
            {orders.map((order) => (
              <OrderRow key={order.id} order={order} />
            ))}
          </ul>
        </div>
      ))}
    </section>
  );
}

export default WeighList;
