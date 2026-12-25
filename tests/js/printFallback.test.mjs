import test from 'node:test';
import assert from 'node:assert/strict';
import { printPdfBlob } from '../../resources/js/printFallback.js';

function createMockEnv() {
  const nodes = new Map();
  const revoked = [];
  let createdCount = 0;

  const makeElement = (tag) => {
    const listeners = new Map();
    const winListeners = new Map();
    let printCalls = 0;
    let focusCalls = 0;

    const el = {
      tag,
      id: '',
      src: '',
      style: {},
      attributes: {},
      removed: false,
      contentWindow: {
        addEventListener(type, fn) {
          winListeners.set(type, fn);
        },
        focus() {
          focusCalls += 1;
        },
        print() {
          printCalls += 1;
        },
        dispatch(type) {
          const fn = winListeners.get(type);
          if (fn) fn();
        },
        get printCalls() {
          return printCalls;
        },
        get focusCalls() {
          return focusCalls;
        },
      },
      setAttribute(k, v) {
        this.attributes[k] = v;
      },
      addEventListener(type, fn) {
        listeners.set(type, fn);
      },
      dispatch(type) {
        const fn = listeners.get(type);
        if (fn) fn();
      },
      remove() {
        this.removed = true;
        if (this.id) nodes.delete(this.id);
      },
    };
    return el;
  };

  const doc = {
    body: {
      appendChild(el) {
        if (el.id) nodes.set(el.id, el);
      },
    },
    getElementById(id) {
      return nodes.get(id) ?? null;
    },
    createElement(tag) {
      return makeElement(tag);
    },
  };

  const urlApi = {
    createObjectURL() {
      createdCount += 1;
      return `blob:mock-${createdCount}`;
    },
    revokeObjectURL(url) {
      revoked.push(url);
    },
  };

  return { doc, urlApi, nodes, revoked };
}

test('removes previous iframe, prints on load, and revokes blob URL on afterprint', () => {
  const { doc, urlApi, revoked } = createMockEnv();
  const fakeBlob = new Blob(['%PDF-1.4'], { type: 'application/pdf' });

  const first = printPdfBlob(fakeBlob, { doc, urlApi, cleanupDelayMs: 5000 });
  assert.equal(first.iframe.removed, false);

  const second = printPdfBlob(fakeBlob, { doc, urlApi, cleanupDelayMs: 5000 });
  assert.equal(first.iframe.removed, true, 'Previous print iframe must be removed');
  assert.equal(second.iframe.removed, false);

  second.iframe.dispatch('load');
  assert.equal(second.iframe.contentWindow.focusCalls, 1);
  assert.equal(second.iframe.contentWindow.printCalls, 1);

  second.iframe.contentWindow.dispatch('afterprint');
  assert.deepEqual(revoked, ['blob:mock-2']);
  assert.equal(second.iframe.removed, true);

  // Idempotent cleanup check
  second.cleanup();
  assert.deepEqual(revoked, ['blob:mock-2']);
});
