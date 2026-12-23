import './echo';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import confetti from 'canvas-confetti';
import QRCode from 'qrcode';
import * as XLSX from 'xlsx';
import jsPDF from 'jspdf';
import autoTable from 'jspdf-autotable';

window.Alpine = Alpine;
window.Chart = Chart;
window.confetti = confetti;
window.QRCode = QRCode;
window.XLSX = XLSX;
window.jsPDF = jsPDF;
window.autoTable = autoTable;

window.formatRupiah = (value) => {
    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
};

window.apiFetch = async (url, options = {}) => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isFormData = options.body instanceof FormData;
    const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
        ...(options.headers || {}),
    };

    const response = await fetch(url, {
        ...options,
        headers,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const msg = data.message || data.error || 'Terjadi kesalahan sistem';
        throw new Error(msg);
    }
    return data;
};

window.toast = {
    show(message, type = 'info') {
        window.dispatchEvent(new CustomEvent('app-toast', { detail: { message, type } }));
    },
    success(message) { this.show(message, 'success'); },
    error(message) { this.show(message, 'error'); },
    info(message) { this.show(message, 'info'); },
};

Alpine.start();
