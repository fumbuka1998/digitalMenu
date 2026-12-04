import Swal from 'sweetalert2';

const TamuTapSwal = Swal.mixin({
    confirmButtonColor: '#E65100',
    cancelButtonColor: '#6B7280',
    background: '#FFFDF9',
    color: '#1F2937',
    customClass: {
        popup: 'tamutap-swal-popup',
        title: 'tamutap-swal-title',
        confirmButton: 'tamutap-swal-confirm',
        cancelButton: 'tamutap-swal-cancel',
    },
    buttonsStyling: true,
});

const TamuTapToast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    background: '#FFFDF9',
    color: '#1F2937',
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

export function ttNotify(type = 'info', message = '', title = null) {
    const icon = type === 'error' ? 'error'
        : type === 'success' ? 'success'
        : type === 'warning' ? 'warning'
        : 'info';

    return TamuTapToast.fire({
        icon,
        title: title || message,
        text: title ? message : undefined,
    });
}

export function ttAlert(options = {}) {
    return TamuTapSwal.fire({
        icon: options.type || options.icon || 'info',
        title: options.title || '',
        text: options.message || options.text || '',
        confirmButtonText: options.confirmText || 'OK',
        showCancelButton: !!options.showCancel,
        cancelButtonText: options.cancelText || 'Cancel',
        ...options,
    });
}

export function ttConfirm(options = {}) {
    return TamuTapSwal.fire({
        icon: options.type || options.icon || 'warning',
        title: options.title || 'Are you sure?',
        text: options.message || options.text || '',
        confirmButtonText: options.confirmText || 'Yes, continue',
        cancelButtonText: options.cancelText || 'Cancel',
        showCancelButton: true,
        reverseButtons: true,
        ...options,
    });
}

export function initFlashNotifications() {
    const el = document.getElementById('app-flash-messages');
    if (!el) return;
    let flashes = [];
    try {
        flashes = JSON.parse(el.textContent || '[]');
    } catch (e) {
        return;
    }

    flashes.filter(Boolean).forEach((flash, index) => {
        setTimeout(() => ttNotify(flash.type || 'info', flash.message || ''), index * 250);
    });
}

window.ttNotify = ttNotify;
window.ttAlert = ttAlert;
window.ttConfirm = ttConfirm;
