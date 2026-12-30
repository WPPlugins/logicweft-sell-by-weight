import { t } from '../config';
import { useApp } from '../context';
import { Head } from '../ui';

/** Who is signed in, the wp-admin shortcuts for those who may use them, sign out and the trade-scale notice. */
export function More() {
  const { config } = useApp();
  return (
    <section className="lwwp-op-screen">
      <Head title={t(config, 'moreTitle')} sub={t(config, 'signedInAs', config.user.name, config.user.role)} />
      <div className="lwwp-op-actions">
        {config.ordersUrl && (
          <a className="lwwp-btn lwwp-btn--secondary" href={config.ordersUrl}>
            <span>{t(config, 'ordersInAdmin')}</span>
          </a>
        )}
        {config.settingsUrl && (
          <a className="lwwp-btn lwwp-btn--secondary" href={config.settingsUrl}>
            <span>{t(config, 'settingsInAdmin')}</span>
          </a>
        )}
        <a className="lwwp-btn lwwp-btn--ghost" href={config.logoutUrl}>
          <span>{t(config, 'signOut')}</span>
        </a>
      </div>
      <p className="lwwp-op-notice lwwp-small">{t(config, 'tradeScale')}</p>
    </section>
  );
}

export default More;
