export const collapsibleAccordionLists = () => {
  let abortController: AbortController;

  const initialize = () => {
    abortController = new AbortController();

    document
      .querySelectorAll<HTMLDivElement>('.js-accordion-lists-area')
      .forEach(addBehavior);
  };

  const addBehavior = (accordionListsAreaElement: HTMLDivElement) => {
    const toggleCollapseButtonElement =
      accordionListsAreaElement.querySelector<HTMLButtonElement>(
        '.js-toggle-collapse-accordion-lists',
      );

    if (!toggleCollapseButtonElement) {
      return;
    }

    toggleCollapseButtonElement.addEventListener(
      'click',
      () => toggleAccordions(accordionListsAreaElement),
      { signal: abortController.signal },
    );
  };

  const toggleAccordions = (accordionListsAreaElement: HTMLDivElement) => {
    const accordionElements = Array.from(
      accordionListsAreaElement.querySelectorAll<HTMLDetailsElement>(
        '.js-woo-accordion',
      ),
    );
    const shouldOpen = accordionElements
      .filter(isTopLevelAccordion)
      .every((accordionElement) => !accordionElement.open);

    accordionElements.forEach((accordionElement) => {
      accordionElement.open = shouldOpen;
    });
  };

  const isTopLevelAccordion = (accordionElement: HTMLDetailsElement) =>
    !accordionElement.parentElement?.closest('.js-woo-accordion');

  const cleanup = () => {
    if (abortController) {
      abortController.abort();
    }
  };

  return {
    cleanup,
    initialize,
  };
};
