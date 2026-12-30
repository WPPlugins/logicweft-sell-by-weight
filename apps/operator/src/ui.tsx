import { Alert, Button } from '@logicweft/wc-ops-core-ui/components';
import type { ReactNode } from 'react';
import { t } from './config';
import { useApp } from './context';

/** A screen's heading row, with an optional action on the right. */
export function Head({ title, sub, action }: { title: string; sub?: string; action?: ReactNode }) {
  return (
    <div className="lwwp-op-head lwwp-op-head--row">
      <div>
        <h1 className="lwwp-op-title">{title}</h1>
        {sub && <p className="lwwp-muted">{sub}</p>}
      </div>
      {action}
    </div>
  );
}

/** Loading, or the load error with a retry button. */
export function LoadState({ loading, error, reload }: { loading: boolean; error: Error | null; reload: () => void }) {
  const { config } = useApp();
  if (error) {
    return (
      <Alert
        tone="danger"
        title={t(config, 'loadError')}
        description={error.message}
        actions={
          <Button variant="secondary" size="sm" onClick={reload}>
            {t(config, 'retry')}
          </Button>
        }
      />
    );
  }
  return loading ? <p className="lwwp-op-loading lwwp-muted">{t(config, 'loading')}</p> : null;
}

/** "Today" or the date in the user's locale. */
export function dayLabel(date: string, today: string, locale: string, todayWord: string): string {
  if (date === today) return todayWord;
  const [y, m, d] = date.split('-').map(Number);
  if (!y || !m || !d) return date;
  try {
    return new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(y, m - 1, d));
  } catch {
    return date;
  }
}
