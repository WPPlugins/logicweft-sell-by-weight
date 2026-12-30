/** REST shapes of `lwwp/v1` (docs/rest.md). */

export interface Summary {
  id: number;
  number: string;
  date: string;
  time: string;
  status: string;
  statusLabel: string;
  customer: string;
  payment: string;
  lines: number;
  items: string[];
  weighed: boolean;
  weighedAt: string;
  result: string;
}

export interface Line {
  id: number;
  name: string;
  title: string;
  quantity: number;
  mode: 'piece' | 'step';
  unit: string;
  unitPrice: string;
  unitPriceText: string;
  low: string;
  high: string;
  rangeText: string;
  ordered: string;
  orderedText: string;
  charged: string;
  actual: string | null;
  actualText: string;
  /** Price at the weighed weight, '' before weighing. */
  weighedPrice: string;
}

export interface Outcome {
  result: 'recalculated' | 'exact' | 'refunded' | 'refund_by_hand' | 'balance' | 'waived';
  difference: string;
  lighter: boolean;
  refundByHand: string;
  balanceNumber: string;
  balanceStatus: string;
  total: string;
}

export interface Panel {
  id: string;
  title: string;
  data: unknown;
}

export interface Detail extends Summary {
  currency: string;
  decimals: number;
  total: string;
  taken: boolean;
  held: boolean;
  /** The held payment is taken in full before the order is corrected (Square). */
  takeFirst: boolean;
  /** Weighed, but the card payment is still to be taken. */
  stillOwed: boolean;
  weighLines: Line[];
  otherLines: { id: number; name: string; quantity: number }[];
  note: string;
  outcome: Outcome | null;
  canWaive: boolean;
  panels: Panel[];
}

export interface WeighList {
  today: string;
  orders: Summary[];
}

export interface WeighedList {
  date: string;
  orders: Summary[];
}
