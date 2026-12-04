const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

export function prefersReducedMotion() {
    return reducedMotionQuery.matches;
}

export function onReducedMotionChange(callback) {
    reducedMotionQuery.addEventListener('change', callback);
}
