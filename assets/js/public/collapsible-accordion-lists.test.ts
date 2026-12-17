import { afterEach, beforeEach, describe, expect, test } from 'vitest';
import { collapsibleAccordionLists } from './collapsible-accordion-lists';

describe('The functionality regarding collapsible accordion lists', () => {
  let cleanup: () => void;
  let initialize: () => void;

  beforeEach(() => {
    document.body.innerHTML = `
      <div class="js-accordion-lists-area">
        <button class="js-toggle-collapse-accordion-lists" id="toggle-button" type="button">Toggle all</button>
        <details class="js-woo-accordion" id="first">
          <summary>First</summary>
          <details class="js-woo-accordion" id="nested">
            <summary>Nested</summary>
            <details class="js-woo-accordion" id="deeply-nested"><summary>Deeply nested</summary></details>
          </details>
        </details>
        <details class="js-woo-accordion" id="second"><summary>Second</summary></details>
      </div>
      <div class="js-accordion-lists-area">
        <details class="js-woo-accordion" id="other-area"><summary>Other area</summary></details>
      </div>
    `;

    ({ cleanup, initialize } = collapsibleAccordionLists());
    initialize();
  });

  afterEach(() => {
    cleanup();
  });

  const getAccordion = (id: string) =>
    document.getElementById(id) as HTMLDetailsElement;

  const getOpenStates = () =>
    ['first', 'nested', 'deeply-nested', 'second'].map(
      (id) => getAccordion(id).open,
    );

  const allOpen = [true, true, true, true];
  const allClosed = [false, false, false, false];

  const clickButton = () => {
    document.getElementById('toggle-button')?.click();
  };

  describe('when all top level accordions are closed', () => {
    test('should open all accordions, including the nested ones', () => {
      clickButton();
      expect(getOpenStates()).toEqual(allOpen);
    });

    test('should open all accordions when a nested accordion is already open', () => {
      getAccordion('nested').open = true;

      clickButton();
      expect(getOpenStates()).toEqual(allOpen);
    });
  });

  describe('when at least one top level accordion is open', () => {
    test('should close all accordions, including the nested ones', () => {
      getAccordion('second').open = true;
      getAccordion('nested').open = true;

      clickButton();
      expect(getOpenStates()).toEqual(allClosed);
    });
  });

  test('should alternate between opening and closing on subsequent clicks', () => {
    clickButton();
    expect(getOpenStates()).toEqual(allOpen);

    clickButton();
    expect(getOpenStates()).toEqual(allClosed);
  });

  test('should leave the accordions in other areas untouched', () => {
    clickButton();
    expect(getAccordion('other-area').open).toBe(false);
  });

  test('should not respond to clicks after cleaning up', () => {
    cleanup();

    clickButton();
    expect(getOpenStates()).toEqual(allClosed);
  });
});
