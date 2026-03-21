import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import AppSignatureFooter from '@/Components/AppSignatureFooter';

describe('AppSignatureFooter', () => {
    it('renders the signature copy and link', () => {
        const currentYear = new Date().getFullYear();

        render(
            <AppSignatureFooter
                copy={{
                    credit_by_label: 'Credit by Sabo',
                    created_by_label: 'DevCo Solution',
                    created_by_prefix: 'נוצר על ידי',
                }}
                href="https://www.devco-solution.online/"
            />,
        );

        expect(screen.getByText('נוצר על ידי')).toBeInTheDocument();

        const link = screen.getByRole('link', { name: 'DevCo Solution' });

        expect(link).toBeVisible();
        expect(link).toHaveAttribute('href', 'https://www.devco-solution.online/');
        expect(screen.getByText('Credit by Sabo')).toBeInTheDocument();
        expect(screen.getByText(String(currentYear))).toBeInTheDocument();
    });
});
