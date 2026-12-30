/**
 * The plugin's own weigh screen panels (ADR-004). Enqueued on `lwwp_operator_enqueue` as its own module, it registers
 * through `window.LwwpOps.registerWeighPanel`, the same registry any other bundle uses, for the panels the server
 * adds on `lwwp_weigh_panels`.
 */
import type { OpsGlobal, WeighPanelProps } from './registry';

interface EstimateData {
  lines: { title: string; rows: { key: string; value: string }[] }[];
}

/** "What the customer was told": each line's unit price, weight range, estimate and how the final price is worked out. */
export function EstimatePanel({ panel }: WeighPanelProps) {
  const data = panel.data as EstimateData | null;
  return (
    <div className="lwwp-op-stack">
      {(data?.lines ?? []).map((line, i) => (
        <div key={i}>
          <strong>{line.title}</strong>
          <dl className="lwwp-op-facts">
            {line.rows.map((row) => (
              <div key={row.key} className="lwwp-op-fact">
                <dt>{row.key}</dt>
                <dd>{row.value}</dd>
              </div>
            ))}
          </dl>
        </div>
      ))}
    </div>
  );
}

interface SlipData {
  weighed: boolean;
  orderUrl: string;
  linesUrl: string;
}

/** Print links for the weigh slip: one for the order, one slip per line for the packs. */
export function SlipPanel({ panel, word }: WeighPanelProps) {
  const data = panel.data as SlipData | null;
  if (!data?.weighed) return <p className="lwwp-muted">{word('slipAfterWeighing')}</p>;
  return (
    <div className="lwwp-op-actions">
      <a className="lwwp-btn lwwp-btn--secondary lwwp-btn--staff" href={data.orderUrl} target="_blank" rel="noopener">
        <span>{word('printSlip')}</span>
      </a>
      <a className="lwwp-btn lwwp-btn--secondary lwwp-btn--staff" href={data.linesUrl} target="_blank" rel="noopener">
        <span>{word('printLineSlips')}</span>
      </a>
    </div>
  );
}

const ops = (window as unknown as { LwwpOps?: OpsGlobal }).LwwpOps;
ops?.registerWeighPanel({ id: 'slip', component: SlipPanel });
ops?.registerWeighPanel({ id: 'estimate', component: EstimatePanel });
