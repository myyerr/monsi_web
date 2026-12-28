import './bootstrap';
import { initMonsiMotion } from './motion';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMonsiMotion, { once: true });
} else {
    initMonsiMotion();
}
