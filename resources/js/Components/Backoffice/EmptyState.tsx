import type { ReactNode } from 'react';
import type { IconType } from 'react-icons';
import { FiInbox } from 'react-icons/fi';

interface EmptyStateProps {
    action?: ReactNode;
    description?: string;
    icon?: IconType;
    title: string;
}

export default function EmptyState({
    title,
    description,
    action = null,
    icon: Icon = FiInbox,
}: EmptyStateProps) {
    return (
        <div className="sabo-bo-empty-state">
            <span className="sabo-bo-empty-state__icon">
                <Icon />
            </span>

            <div className="sabo-bo-empty-state__content">
                <h3>{title}</h3>
                {description ? <p>{description}</p> : null}
            </div>

            {action ? <div className="sabo-bo-empty-state__action">{action}</div> : null}
        </div>
    );
}
