import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { fetchAndUpdateResults } from './fetch-and-update-results';

describe('The functionality regarding fetching and updating search results', () => {
  const getMockedParams = () => new URLSearchParams('q=test&mock=true');

  beforeEach(() => {
    document.body.innerHTML = `
      <div id="js-search-filters" data-url="https://example.com"></div>
      <div id="js-search-results"></div>
      <button>Mocked button</button>
    `;

    window.fetch = vi.fn().mockImplementation(() =>
      Promise.resolve({
        text: () =>
          Promise.resolve(
            JSON.stringify({
              facets: JSON.stringify('<div>New filters from response</div>'),
              results: JSON.stringify('<div>New results from response</div>'),
            }),
          ),
      } as Response),
    );
  });

  afterEach(() => {
    document.body.innerHTML = '';
  });

  const getButtonElement = () => document.querySelector('button');
  const getSearchFiltersElement = () =>
    document.getElementById('js-search-filters');
  const getSearchResultsElement = () =>
    document.getElementById('js-search-results');

  it('should make a fetch request to the filters element data url with the search provided params', async () => {
    const mockedParams = getMockedParams();
    await fetchAndUpdateResults(mockedParams);

    expect(window.fetch).toHaveBeenCalledWith(
      `https://example.com?${mockedParams}`,
    );
  });

  it('should do nothing if the filters or search results element is not found', async () => {
    document.body.innerHTML = '';
    await fetchAndUpdateResults(new URLSearchParams());

    expect(window.fetch).not.toHaveBeenCalled();
  });

  it('should update the filters and results elements with the fetched data', async () => {
    const mockedParams = getMockedParams();
    await fetchAndUpdateResults(mockedParams);

    expect(getSearchFiltersElement()?.innerHTML).toBe(
      '<div>New filters from response</div>',
    );
    expect(getSearchResultsElement()?.innerHTML).toBe(
      '<div>New results from response</div>',
    );
  });

  it('should return the previous active element', async () => {
    getButtonElement()?.focus();

    const mockedParams = getMockedParams();
    let previousActiveElement = await fetchAndUpdateResults(mockedParams);

    expect(previousActiveElement).toBe(getButtonElement());

    Object.defineProperty(document, 'activeElement', {
      value: null,
      writable: true,
    });

    previousActiveElement = await fetchAndUpdateResults(mockedParams);

    expect(previousActiveElement).toBeNull();
  });

  describe('when updating the results fails', () => {
    const reload = vi.fn();

    beforeEach(() => {
      vi.stubGlobal('location', { ...window.location, reload });
    });

    afterEach(() => {
      vi.unstubAllGlobals();
      reload.mockReset();
    });

    it('should reload the page if the fetch request fails', async () => {
      window.fetch = vi.fn().mockRejectedValue(new Error('Network error'));

      await expect(
        fetchAndUpdateResults(getMockedParams()),
      ).resolves.toBeUndefined();
      expect(reload).toHaveBeenCalledOnce();
    });

    it('should reload the page and keep the current content if the response is not valid JSON', async () => {
      getSearchResultsElement()!.innerHTML = '<div>Current results</div>';
      window.fetch = vi.fn().mockResolvedValue({
        text: () => Promise.resolve('<html>Internal Server Error</html>'),
      } as Response);

      await fetchAndUpdateResults(getMockedParams());

      expect(reload).toHaveBeenCalledOnce();
      expect(getSearchResultsElement()?.innerHTML).toBe(
        '<div>Current results</div>',
      );
    });

    it('should not reload the page if updating the results succeeds', async () => {
      await fetchAndUpdateResults(getMockedParams());

      expect(reload).not.toHaveBeenCalled();
    });
  });
});
