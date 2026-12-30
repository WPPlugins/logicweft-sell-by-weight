import { Field, useClasses } from '@logicweft/wc-ops-core-ui/components';
import { useState } from 'react';
import { api, ns } from '../api';
import { t } from '../config';
import { useApp } from '../context';
import { OrderRow } from '../OrderRow';
import type { WeighedList } from '../types';
import { dayLabel, Head, LoadState } from '../ui';
import { useLoad } from '../useLoad';

/** Orders weighed on a day, to check them or print their slips again. */
export function Weighed() {
  const { config } = useApp();
  const cx = useClasses();
  const [date, setDate] = useState(config.today);
  const { data, error, loading, reload } = useLoad(
    () => api<WeighedList>(config, ns(`ops/weighed?date=${encodeURIComponent(date)}`)),
    `weighed-${date}`,
  );

  return (
    <section className="lwwp-op-screen">
      <Head title={t(config, 'weighedListTitle')} sub={dayLabel(date, config.today, config.locale, t(config, 'today'))} />
      <div className="lwwp-op-toolbar">
        <Field label={t(config, 'date')}>
          <input className={cx('input')} type="date" value={date} max={config.today} onChange={(e) => e.target.value && setDate(e.target.value)} />
        </Field>
      </div>
      {!data && <LoadState loading={loading} error={error} reload={reload} />}
      {data && data.orders.length === 0 && (
        <div className="lwwp-op-empty">
          <p className="lwwp-muted">{t(config, 'nothingWeighed')}</p>
        </div>
      )}
      {data && data.orders.length > 0 && (
        <ul className="lwwp-op-list">
          {data.orders.map((order) => (
            <OrderRow key={order.id} order={order} />
          ))}
        </ul>
      )}
    </section>
  );
}

export default Weighed;
