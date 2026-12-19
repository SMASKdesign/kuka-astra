import { useEffect, useState } from 'react';
import type { PricesFixture } from '../types';

type PrintOrientation = 'portrait' | 'landscape';

const PRINT_STYLE_ID = 'prices-print-page-size';

function configurePrint(orientation: PrintOrientation, printDateLabel: string) {
    document.body.dataset.pricesPrintOrientation = orientation;

    let style = document.getElementById(PRINT_STYLE_ID) as HTMLStyleElement | null;
    if (style === null) {
        style = document.createElement('style');
        style.id = PRINT_STYLE_ID;
        style.media = 'print';
        document.head.appendChild(style);
    }
    const margin = orientation === 'portrait' ? '7mm' : '4mm 5mm';
    style.textContent = `@page { size: A4 ${orientation}; margin: ${margin}; } @page prices-print { size: A4 ${orientation}; margin: ${margin}; }`;

    const printDate = document.querySelector<HTMLElement>('[data-prices-print-date]');
    if (printDate !== null) {
        const locale = document.documentElement.lang || undefined;
        const formattedDate = new Intl.DateTimeFormat(locale, {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
        }).format(new Date());
        printDate.textContent = `${printDateLabel}：${formattedDate}`;
    }
}

function printPrices(orientation: PrintOrientation, printDateLabel: string) {
    configurePrint(orientation, printDateLabel);

    requestAnimationFrame(() => {
        window.print();
    });
}

export default function PriceActions({ prices }: { prices: PricesFixture }) {
    const [orientation, setOrientation] = useState<PrintOrientation>('portrait');

    useEffect(() => {
        const updatePrintSettings = () => configurePrint(orientation, prices.copy.actions.print_date);
        updatePrintSettings();
        window.addEventListener('beforeprint', updatePrintSettings);
        return () => window.removeEventListener('beforeprint', updatePrintSettings);
    }, [orientation, prices.copy.actions.print_date]);

    return (
        <div className="prices-actions-island">
            <div className="prices-document-actions">
                <label className="prices-print-orientation">
                    <span>{prices.copy.actions.orientation_label}</span>
                    <select
                        value={orientation}
                        onChange={(event) => setOrientation(event.target.value as PrintOrientation)}
                    >
                        <option value="portrait">{prices.copy.actions.portrait}</option>
                        <option value="landscape">{prices.copy.actions.landscape}</option>
                    </select>
                </label>
                <button type="button" className="prices-document-button" onClick={() => printPrices(orientation, prices.copy.actions.print_date)}><span aria-hidden="true">▣</span>{prices.copy.actions.print}</button>
            </div>
        </div>
    );
}
