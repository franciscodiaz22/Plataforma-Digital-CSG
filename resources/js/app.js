import '@fontsource/archivo/400.css';
import '@fontsource/archivo/500.css';
import '@fontsource/archivo/600.css';
import '@fontsource/archivo/700.css';
import '@fontsource/archivo/800.css';

import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { Html5Qrcode } from 'html5-qrcode';

/**
 * Lector de QR con la cámara del teléfono (P04, HU-04).
 * Al leer un código llama a $wire.leido(texto) del componente Livewire LectorQr.
 * La cámara solo funciona en HTTPS o en localhost.
 */
Alpine.data('lectorQr', () => ({
    lector: null,
    activo: false,
    error: null,

    async iniciar() {
        this.error = null;
        try {
            this.lector = this.lector ?? new Html5Qrcode(this.$refs.camara.id);
            this.activo = true;
            await this.lector.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (texto) => {
                    this.detener();
                    this.$wire.leido(texto);
                },
                () => {},
            );
        } catch (e) {
            this.activo = false;
            this.error = 'No se pudo abrir la cámara. Revisa el permiso del navegador (requiere HTTPS) o escribe el código.';
        }
    },

    async detener() {
        if (this.lector && this.activo) {
            try { await this.lector.stop(); } catch (e) { /* ya estaba detenido */ }
        }
        this.activo = false;
    },

    destroy() {
        this.detener();
    },
}));

/** Avisos (toasts) que mandan los componentes con $this->dispatch('aviso', ...). */
Alpine.data('avisos', (iniciales = []) => ({
    lista: [],
    init() {
        iniciales.forEach((a) => this.agregar(a));
    },
    agregar({ tipo = 'exito', mensaje = '' }) {
        const id = Date.now() + Math.random();
        this.lista.push({ id, tipo, mensaje });
        setTimeout(() => this.quitar(id), tipo === 'error' ? 8000 : 4500);
    },
    quitar(id) {
        this.lista = this.lista.filter((a) => a.id !== id);
    },
}));

Livewire.start();
