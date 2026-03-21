import type { AppFooterTranslations } from '@/types/shared';

interface AppSignatureFooterProps {
    copy: AppFooterTranslations;
    href: string;
}

export default function AppSignatureFooter({ copy, href }: AppSignatureFooterProps) {
    const currentYear = new Date().getFullYear();

    return (
        <footer className="sabo-signature-footer">
            <span>{copy.created_by_prefix}</span>
            <a href={href} target="_blank" rel="noreferrer">
                {copy.created_by_label}
            </a>
            <span className="sabo-signature-footer__divider" aria-hidden="true">
                ·
            </span>
            <span className="sabo-signature-footer__credit">{copy.credit_by_label}</span>
            <span className="sabo-signature-footer__divider" aria-hidden="true">
                ·
            </span>
            <time dateTime={String(currentYear)}>{currentYear}</time>
        </footer>
    );
}
