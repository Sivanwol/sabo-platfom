import { useState } from 'react';

import type { SharedImpersonationTranslations, SharedImpersonationUser } from '@/types/shared';

interface ImpersonationDockProps {
    copy: SharedImpersonationTranslations;
    impersonator: SharedImpersonationUser | null;
    leaveUrl: string | null;
    target: SharedImpersonationUser | null;
}

export default function ImpersonationDock({
    copy,
    impersonator,
    leaveUrl,
    target,
}: ImpersonationDockProps) {
    const [isOpen, setIsOpen] = useState(true);

    if (!leaveUrl || !target) {
        return null;
    }

    return (
        <aside className={`sabo-impersonation-dock ${isOpen ? 'sabo-impersonation-dock--open' : ''}`}>
            <button
                type="button"
                className="sabo-impersonation-dock__toggle"
                onClick={() => setIsOpen((current) => !current)}
                aria-expanded={isOpen}
                aria-label={isOpen ? copy.toggle_close : copy.toggle_open}
            >
                <span>{isOpen ? '×' : '≡'}</span>
            </button>

            <div className="sabo-impersonation-dock__panel">
                <p className="sabo-impersonation-dock__eyebrow">{copy.active_as}</p>
                <h2 className="sabo-impersonation-dock__title">{target.name ?? target.email}</h2>
                {impersonator ? (
                    <p className="sabo-impersonation-dock__meta">
                        {copy.managed_by} {impersonator.name ?? impersonator.email}
                    </p>
                ) : null}

                <a href={leaveUrl} className="sabo-impersonation-dock__leave">
                    {copy.leave}
                </a>
            </div>
        </aside>
    );
}
