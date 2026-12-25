/**
 * Client-side browser print fallback using a hidden same-origin iframe
 * and a Blob object URL, with deterministic iframe and memory cleanup.
 */

const DEFAULT_IFRAME_ID = 'aalij-print-fallback-frame';

/**
 * @param {Blob} blob PDF Blob to print via the browser dialog.
 * @param {object} [options]
 * @param {Document} [options.doc] Optional Document override for testing.
 * @param {typeof URL} [options.urlApi] Optional URL API override for testing.
 * @param {string} [options.iframeId] Optional DOM id for the hidden iframe.
 * @param {number} [options.cleanupDelayMs] Fallback cleanup delay in ms (default 60000).
 * @returns {{ iframe: HTMLIFrameElement, objectUrl: string, cleanup: () => void }}
 */
export function printPdfBlob(blob, options = {}) {
  const doc = options.doc ?? globalThis.document;
  const urlApi = options.urlApi ?? globalThis.URL;
  const iframeId = options.iframeId ?? DEFAULT_IFRAME_ID;
  const cleanupDelayMs = options.cleanupDelayMs ?? 60_000;

  if (!doc || !urlApi) {
    throw new Error('Browser DOM and URL API are required for printPdfBlob.');
  }

  // Remove any stale iframe from an earlier print attempt before creating a new one.
  const existing = doc.getElementById(iframeId);
  if (existing) {
    existing.remove();
  }

  const objectUrl = urlApi.createObjectURL(blob);
  const iframe = doc.createElement('iframe');
  iframe.id = iframeId;
  iframe.setAttribute('aria-hidden', 'true');
  iframe.style.position = 'fixed';
  iframe.style.right = '0';
  iframe.style.bottom = '0';
  iframe.style.width = '0';
  iframe.style.height = '0';
  iframe.style.border = '0';
  iframe.src = objectUrl;

  let cleaned = false;
  let timerId = null;

  const cleanup = () => {
    if (cleaned) {
      return;
    }
    cleaned = true;
    if (timerId !== null) {
      clearTimeout(timerId);
      timerId = null;
    }
    urlApi.revokeObjectURL(objectUrl);
    if (typeof iframe.remove === 'function') {
      iframe.remove();
    }
  };

  iframe.addEventListener('load', () => {
    const win = iframe.contentWindow;
    if (win) {
      win.addEventListener?.('afterprint', cleanup, { once: true });
      win.focus?.();
      win.print?.();
    }
  }, { once: true });

  doc.body.appendChild(iframe);
  timerId = setTimeout(cleanup, cleanupDelayMs);
  timerId.unref?.();

  return { iframe, objectUrl, cleanup };
}
