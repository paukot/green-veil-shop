import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { effectScope } from 'vue';
import { useTimedFlag } from '@/composables/useTimedFlag';

describe('useTimedFlag', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('turns itself off after the delay, restarting the countdown when triggered again', () => {
        const scope = effectScope();
        const flag = scope.run(() => useTimedFlag(1000))!;

        flag.trigger();
        vi.advanceTimersByTime(800);
        flag.trigger();
        vi.advanceTimersByTime(800);
        expect(flag.isOn.value).toBe(true);

        vi.advanceTimersByTime(200);
        expect(flag.isOn.value).toBe(false);
        scope.stop();
    });

    it('leaves no timeout pending once its owner is gone', () => {
        const scope = effectScope();
        const flag = scope.run(() => useTimedFlag(1000))!;

        flag.trigger();
        scope.stop();

        expect(vi.getTimerCount()).toBe(0);
    });
});
