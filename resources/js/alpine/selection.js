/**
 * @param {number} index
 * @param {number} length
 * @param {string} key
 * @returns {number|null}
 */
export function nextSelectionIndex(index, length, key) {
    if (length <= 0 || index < 0) {
        return null;
    }

    switch (key) {
        case 'ArrowRight':
        case 'ArrowDown':
            return (index + 1) % length;
        case 'ArrowLeft':
        case 'ArrowUp':
            return (index - 1 + length) % length;
        case 'Home':
            return 0;
        case 'End':
            return length - 1;
        default:
            return null;
    }
}
