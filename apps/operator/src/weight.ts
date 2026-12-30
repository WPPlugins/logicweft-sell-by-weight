/**
 * Weights typed at the counter, in whole thousandths of the line's unit, as the server's Domain\Weight reads them: a
 * number with up to three decimals, a comma or a point as the decimal mark. No floats are compared.
 */

/** "1.62" or "1,62" → 1620; null when it is not a weight. */
export function parseWeight(text: string): number | null {
  const value = text.trim().replace(',', '.');
  const match = /^(\d{1,6})(?:\.(\d{1,3}))?$/.exec(value);
  if (!match) return null;
  const whole = Number(match[1]);
  const fraction = Number(((match[2] ?? '') + '000').slice(0, 3));
  const thousandths = whole * 1000 + fraction;
  return thousandths > 0 ? thousandths : null;
}

/** Whole minor units of a decimal price string: "9.50" with 2 decimals → 950. */
export function minor(amount: string, decimals: number): number {
  const [whole = '0', fraction = ''] = amount.split('.');
  const digits = (fraction + '0'.repeat(decimals)).slice(0, decimals);
  return Number(whole) * 10 ** decimals + (decimals > 0 ? Number(digits) : 0);
}

/** Price of a weight at a unit price, rounded half up like Domain\Weight::price(). */
export function priceOf(unitPriceMinor: number, thousandths: number): number {
  return Math.floor((unitPriceMinor * thousandths + 500) / 1000);
}

/** Whether a weight lies within a line's range (both decimal strings from the server). */
export function inRange(thousandths: number, low: string, high: string): boolean {
  const lo = parseWeight(low) ?? 0;
  const hi = parseWeight(high) ?? Number.MAX_SAFE_INTEGER;
  return thousandths >= lo && thousandths <= hi;
}

/** A price in the order's currency, formatted for the user's locale. */
export function formatPrice(minorUnits: number, currency: string, decimals: number, locale: string): string {
  try {
    return new Intl.NumberFormat(locale, { style: 'currency', currency, minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(
      minorUnits / 10 ** decimals,
    );
  } catch {
    return (minorUnits / 10 ** decimals).toFixed(decimals);
  }
}
