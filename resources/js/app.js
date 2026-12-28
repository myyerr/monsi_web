import './bootstrap';
import { initMonsiMotion } from './motion';
import { initMonsiSound } from './sound';

function bootMonsi() {
    initMonsiMotion();
    initMonsiSound();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootMonsi, { once: true });
} else {
    bootMonsi();
}
