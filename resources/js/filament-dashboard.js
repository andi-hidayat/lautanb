function containsPdfPreview(node) {
    if (!(node instanceof Element || node instanceof DocumentFragment)) {
        return false;
    }

    return node.matches?.('purchase-request-pdf-preview')
        || Boolean(node.querySelector('purchase-request-pdf-preview'));
}

function loadPdfPreview() {
    import('./pdf-preview.js').catch((error) => {
        console.error('Unable to load the PDF preview viewer.', error);

        document.querySelectorAll('purchase-request-pdf-preview').forEach((preview) => {
            const loadingMessage = preview.querySelector('[data-pdf-loading]');
            const errorMessage = preview.querySelector('[data-pdf-error]');

            loadingMessage?.setAttribute('hidden', '');

            if (errorMessage) {
                errorMessage.removeAttribute('hidden');
                errorMessage.textContent = 'Pratinjau PDF gagal dimuat. Silakan buka PDF di tab baru.';
            }
        });
    });
}

if (document.querySelector('purchase-request-pdf-preview')) {
    loadPdfPreview();
} else {
    const observer = new MutationObserver((records) => {
        if (records.some((record) => [...record.addedNodes].some(containsPdfPreview))) {
            observer.disconnect();
            loadPdfPreview();
        }
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
    });
}

const createFormDraftPaths = new Set([
    '/dashboard/purchase-requests/create',
    '/dashboard/purchase-plans/create',
]);
const createFormDraftComponentNames = new Set([
    'App\\Filament\\Resources\\PurchaseRequests\\Pages\\CreatePurchaseRequest',
    'App\\Filament\\Resources\\PurchasePlans\\Pages\\CreatePurchasePlan',
]);
let createFormDraftTimer;

function scheduleCreateFormDraftSave(event) {
    if (!createFormDraftPaths.has(window.location.pathname.replace(/\/+$/, ''))) {
        return;
    }

    if (event.type === 'click' && event.target.closest('button[type="submit"]')) {
        return;
    }

    const root = [...document.querySelectorAll('[wire\\:id]')]
        .find((element) => createFormDraftComponentNames.has(element.getAttribute('wire:name')));
    const componentId = root?.getAttribute('wire:id');

    if (!componentId || !window.Livewire) {
        return;
    }

    clearTimeout(createFormDraftTimer);
    createFormDraftTimer = window.setTimeout(() => {
        const component = window.Livewire.find(componentId);
        component?.call('saveCreateFormDraft');
    }, 400);
}

document.addEventListener('input', scheduleCreateFormDraftSave);
document.addEventListener('change', scheduleCreateFormDraftSave);
document.addEventListener('click', (event) => {
    if (event.target.closest('[wire\\:click]')) {
        scheduleCreateFormDraftSave(event);
    }
});
document.addEventListener('pointerup', (event) => {
    if (event.target instanceof HTMLCanvasElement) {
        scheduleCreateFormDraftSave(event);
    }
});
