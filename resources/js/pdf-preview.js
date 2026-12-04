import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import workerSrc from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import {
    EventBus,
    LinkTarget,
    PDFLinkService,
    PDFViewer,
} from 'pdfjs-dist/web/pdf_viewer.mjs';
import 'pdfjs-dist/web/pdf_viewer.css';

GlobalWorkerOptions.workerSrc = workerSrc;

class PurchaseRequestPdfPreview extends HTMLElement {
    #eventBus = null;
    #linkService = null;
    #loadingTask = null;
    #pdfViewer = null;
    #resizeObserver = null;
    #container = null;
    #pagesInitialized = false;
    #isLandscape = false;

    connectedCallback() {
        const pdfUrl = this.dataset.pdfUrl;
        const container = this.querySelector('[data-pdf-container]');
        const viewer = this.querySelector('[data-pdf-viewer]');

        if (!pdfUrl || !(container instanceof HTMLDivElement) || !(viewer instanceof HTMLDivElement)) {
            this.#showError(new Error('PDF preview markup is incomplete.'));

            return;
        }

        this.#container = container;
        this.addEventListener('click', this.#handleClick);
        this.#resizeObserver = new ResizeObserver(() => this.#setInitialScale());
        this.#resizeObserver.observe(container);

        this.#loadDocument(pdfUrl, container, viewer);
    }

    disconnectedCallback() {
        this.removeEventListener('click', this.#handleClick);
        this.#resizeObserver?.disconnect();
        this.#pdfViewer?.setDocument(null);

        if (this.#loadingTask) {
            void this.#loadingTask.destroy().catch((error) => {
                console.error('Unable to close the purchase request PDF.', error);
            });
        }
    }

    #handleClick = (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-action="rotate"]')) {
            return;
        }

        if (!this.#pdfViewer) {
            return;
        }

        this.#isLandscape = !this.#isLandscape;
        this.#pdfViewer.pagesRotation = this.#isLandscape ? 90 : 0;
        this.#pdfViewer.currentScaleValue = 'page-width';

        const button = this.querySelector('[data-action="rotate"]');
        button?.setAttribute('aria-pressed', this.#isLandscape.toString());
        this.querySelector('[data-portrait-label]')?.toggleAttribute('hidden', this.#isLandscape);
        this.querySelector('[data-landscape-label]')?.toggleAttribute('hidden', !this.#isLandscape);
    };

    async #loadDocument(pdfUrl, container, viewer) {
        try {
            this.#loadingTask = getDocument({
                url: pdfUrl,
                disableRange: true,
            });

            const pdfDocument = await this.#loadingTask.promise;

            if (!this.isConnected) {
                return;
            }

            this.#eventBus = new EventBus();
            this.#linkService = new PDFLinkService({
                eventBus: this.#eventBus,
                externalLinkTarget: LinkTarget.BLANK,
                externalLinkRel: 'noopener noreferrer',
            });
            this.#pdfViewer = new PDFViewer({
                container,
                viewer,
                eventBus: this.#eventBus,
                linkService: this.#linkService,
            });

            this.#linkService.setViewer(this.#pdfViewer);
            this.#eventBus.on('pagesinit', () => {
                this.#pagesInitialized = true;
                this.#setInitialScale();
            });
            this.#linkService.setDocument(pdfDocument);
            this.#pdfViewer.setDocument(pdfDocument);
        } catch (error) {
            if (this.isConnected) {
                this.#showError(error);
            }
        }
    }

    #setInitialScale() {
        if (!this.#pagesInitialized || !this.#container?.clientWidth || !this.#pdfViewer) {
            return;
        }

        this.#pdfViewer.currentScaleValue = 'page-width';
        this.#resizeObserver?.disconnect();
        this.querySelector('[data-pdf-loading]')?.setAttribute('hidden', '');
    }

    #showError(error) {
        console.error('Unable to load the purchase request PDF.', error);

        const loadingMessage = this.querySelector('[data-pdf-loading]');
        const errorMessage = this.querySelector('[data-pdf-error]');

        loadingMessage?.setAttribute('hidden', '');

        if (errorMessage) {
            errorMessage.removeAttribute('hidden');
            errorMessage.textContent = 'Pratinjau PDF gagal dimuat. Silakan buka PDF di tab baru.';
        }
    }
}

if (!customElements.get('purchase-request-pdf-preview')) {
    customElements.define('purchase-request-pdf-preview', PurchaseRequestPdfPreview);
}
