import React, { useState } from 'react';

interface BeforeAfterSliderProps {
    beforeUrl: string;
    afterUrl: string;
    beforeLabel?: string;
    afterLabel?: string;
    title?: string;
    ariaLabel?: string;
}

export const BeforeAfterSlider: React.FC<BeforeAfterSliderProps> = ({
    beforeUrl,
    afterUrl,
    beforeLabel = 'Before',
    afterLabel = 'After',
    title,
    ariaLabel = 'Before and after comparison slider',
}) => {
    const [position, setPosition] = useState(50);

    return (
        <div className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            {title && (
                <div className="px-4 py-2.5 border-b border-slate-100 text-sm font-semibold text-slate-800">
                    {title}
                </div>
            )}
            <div className="relative w-full aspect-[16/10] bg-slate-900 select-none overflow-hidden" dir="ltr">
                <img
                    src={afterUrl}
                    alt={afterLabel}
                    className="absolute inset-0 w-full h-full object-cover pointer-events-none"
                />
                <div
                    className="absolute inset-0 overflow-hidden pointer-events-none"
                    style={{ clipPath: `inset(0 ${100 - position}% 0 0)` }}
                >
                    <img
                        src={beforeUrl}
                        alt={beforeLabel}
                        className="absolute inset-0 w-full h-full object-cover"
                    />
                </div>

                {/* Divider line + handle */}
                <div
                    className="absolute inset-y-0 w-0.5 bg-white shadow-md pointer-events-none"
                    style={{ left: `${position}%` }}
                >
                    <div className="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-9 h-9 rounded-full bg-white text-slate-800 shadow-lg flex items-center justify-center text-xs font-bold border border-slate-200">
                        ⇄
                    </div>
                </div>

                <span className="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-slate-900/70 text-white text-[11px] font-semibold backdrop-blur-sm">
                    {beforeLabel}
                </span>
                <span className="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-primary-600/85 text-white text-[11px] font-semibold backdrop-blur-sm">
                    {afterLabel}
                </span>

                <input
                    type="range"
                    min={0}
                    max={100}
                    value={position}
                    onChange={(e) => setPosition(Number(e.target.value))}
                    aria-label={ariaLabel}
                    className="absolute inset-0 w-full h-full opacity-0 cursor-ew-resize"
                />
            </div>
        </div>
    );
};
