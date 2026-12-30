import { Badge } from '@logicweft/wc-ops-core-ui/components';
import { t } from './config';
import { useApp } from './context';
import type { Summary } from './types';

/** One order in a list: a 56px target that opens the weigh screen. */
export function OrderRow({ order }: { order: Summary }) {
  const { config, go } = useApp();
  return (
    <li>
      <button type="button" className="lwwp-op-order" onClick={() => go(`/order/${order.id}`)}>
        <span className="lwwp-op-order__top">
          <strong>{t(config, 'orderTitle', order.number)}</strong>
          <span className="lwwp-muted">{order.weighed ? t(config, 'weighedAt', order.weighedAt) : order.time}</span>
        </span>
        <span>{order.customer}</span>
        <span className="lwwp-op-order__items">{order.items.join(' · ')}</span>
        <span className="lwwp-op-row__badges">
          <Badge tone={order.weighed ? 'success-soft' : 'warn'}>{order.statusLabel}</Badge>
          <Badge tone="outline">{order.payment}</Badge>
        </span>
      </button>
    </li>
  );
}
