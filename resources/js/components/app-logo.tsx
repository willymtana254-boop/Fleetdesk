import { Truck } from 'lucide-react';

export default function AppLogo() {
    return (
        <>
            <div
                className="flex aspect-square size-8 items-center justify-center rounded-lg text-slate-900 shadow-sm"
                style={{ background: 'linear-gradient(135deg, #fbbf24, #f59e0b)' }}
            >
                <Truck className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-bold">FleetDesk</span>
                <span className="truncate text-[11px] leading-none text-muted-foreground">Logistics</span>
            </div>
        </>
    );
}
