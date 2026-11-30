export type TripStatus = 'created' | 'loaded' | 'in_transit' | 'delivered' | 'closed' | 'cancelled';
export type TxType = 'client_payment' | 'driver_disbursement' | 'fuel' | 'expense';
export type TxStatus = 'matched' | 'unmatched' | 'pending' | 'failed';

export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
}

export interface Person {
    id: number;
    name: string;
    phone: string | null;
}

export interface TripRow {
    id: number;
    trip_code: string;
    status: TripStatus;
    origin: string;
    destination: string;
    cargo_kg: number;
    agreed_fee: number;
    paid_cents: number | null;
    driver: Person;
    truck: { id: number; plate: string };
    client: { id: number; name: string };
}

export interface TripDetail extends Omit<TripRow, 'client' | 'truck'> {
    notes: string | null;
    delivered_at: string | null;
    truck: { id: number; plate: string; capacity_kg: number | null };
    client: { id: number; name: string; phone: string; email: string | null };
}

export interface TripEvent {
    id: number;
    status: TripStatus;
    source: string;
    occurred_at: string;
    notes: string | null;
    user: { id: number; name: string } | null;
}

export interface Transaction {
    id: number;
    type: TxType;
    status: TxStatus;
    amount: number;
    mpesa_receipt: string | null;
    msisdn: string | null;
    account_ref: string | null;
    payer_name: string | null;
    note: string | null;
    created_at: string;
    trip?: { id: number; trip_code: string } | null;
}

export interface Summary {
    agreed_fee: number;
    paid: number;
    outstanding: number;
    expenses: number;
    profit: number;
    projected_profit: number;
}

export interface Option {
    value: string;
    label: string;
}

export interface DeliveryDoc {
    id: number;
    kind: string;
    source: string;
    url: string;
    created_at: string;
}

export interface ChatMessage {
    id: number;
    channel: 'whatsapp' | 'sms';
    direction: 'in' | 'out';
    phone: string;
    body: string;
    status: string;
    created_at: string;
}
