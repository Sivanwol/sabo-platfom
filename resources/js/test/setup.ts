import '@testing-library/jest-dom/vitest';

class ResizeObserverMock {
    public observe(): void {}

    public unobserve(): void {}

    public disconnect(): void {}
}

Object.defineProperty(window, 'ResizeObserver', {
    value: ResizeObserverMock,
    writable: true,
});
