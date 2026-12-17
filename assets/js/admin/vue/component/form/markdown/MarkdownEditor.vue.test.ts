import { DOMWrapper, VueWrapper, mount } from '@vue/test-utils';
import { describe, expect, test } from 'vitest';
import { nextTick } from 'vue';
import MarkdownEditor from './MarkdownEditor.vue';
import { md } from './markdownit';

describe('The "MarkdownEditor" component', () => {
  const mockedMarkdown = `**This is bold text**

        _This is italic text_

        [This is a link](https://www.example.com)

        * List item 1 of unordered list
        * List item 2 of unordered list

        1. List item 1 of ordered list
        2. List item 2 of ordered list\r`;

  const createComponent = (value = mockedMarkdown) => {
    return mount(MarkdownEditor, {
      props: {
        id: 'mocked-id',
        name: 'mocked-name',
        value,
      },
      shallow: true,
      global: {
        renderStubDefaultSlot: true,
      },
    });
  };

  const getDialogComponent = (wrapper: VueWrapper) =>
    wrapper.findComponent({ name: 'Dialog' });
  const toggleHelp = (wrapper: VueWrapper) => toggleToolbarButtonAt(wrapper, 6);

  const getTextareaElement = (wrapper: VueWrapper) => wrapper.find('textarea');
  const getTextareaValue = (wrapper: VueWrapper) =>
    getTextareaElement(wrapper).element.value;
  const getPreviewElement = (wrapper: VueWrapper) => wrapper.find('.preview');
  const getPreviewHtml = (wrapper: VueWrapper) =>
    getPreviewElement(wrapper).element.innerHTML;

  const getToolbarButtonAt = (wrapper: VueWrapper, index: number) =>
    wrapper
      .findAll('.toolbar-button')
      .at(index) as DOMWrapper<HTMLButtonElement>;
  const toggleBold = (wrapper: VueWrapper) => toggleToolbarButtonAt(wrapper, 0);
  const toggleItalic = (wrapper: VueWrapper) =>
    toggleToolbarButtonAt(wrapper, 1);
  const toggleLink = (wrapper: VueWrapper) => toggleToolbarButtonAt(wrapper, 2);
  const toggleBulletList = (wrapper: VueWrapper) =>
    toggleToolbarButtonAt(wrapper, 3);
  const toggleNumberedList = (wrapper: VueWrapper) =>
    toggleToolbarButtonAt(wrapper, 4);
  const togglePreview = (wrapper: VueWrapper) =>
    toggleToolbarButtonAt(wrapper, 5);
  const getPreviewToggleButton = (wrapper: VueWrapper) =>
    getToolbarButtonAt(wrapper, 5);
  const toggleToolbarButtonAt = async (wrapper: VueWrapper, index: number) => {
    getToolbarButtonAt(wrapper, index).trigger('click');
    await nextTick();
  };

  const selectRange = (wrapper: VueWrapper, start: number, end?: number) => {
    getTextareaElement(wrapper).element.setSelectionRange(start, end ?? start);
  };

  const selectText = (wrapper: VueWrapper, text: string) => {
    const start = getTextareaValue(wrapper).indexOf(text);
    const end = start + text.length;
    selectRange(wrapper, start, end);
  };

  const getSelectedText = (wrapper: VueWrapper) => {
    const textarea = getTextareaElement(wrapper).element;
    return textarea.value.substring(
      textarea.selectionStart,
      textarea.selectionEnd,
    );
  };

  const updateValue = (wrapper: VueWrapper, value: string) =>
    getTextareaElement(wrapper).setValue(value);

  describe('the textarea element', () => {
    test('should have the correct id and name', () => {
      const textarea = getTextareaElement(createComponent());
      expect(textarea.attributes()).toMatchObject({
        id: 'mocked-id',
        name: 'mocked-name',
      });
    });

    test('should have the provided value with carriage returns replaced by an empty string', () => {
      const textarea = getTextareaElement(createComponent());
      expect(textarea.element.value).toBe(mockedMarkdown.replaceAll(/\r/g, ''));
    });
  });

  describe('the preview', () => {
    test('should be hidden by default', () => {
      const component = createComponent();
      expect(getPreviewElement(component).exists()).toBe(false);
      expect(
        getPreviewToggleButton(component).attributes('aria-expanded'),
      ).toBe('false');
    });

    test('should become visible when the preview toggle button is clicked and hide again when clicked once more', async () => {
      const component = createComponent();

      await togglePreview(component);
      expect(getPreviewElement(component).exists()).toBe(true);
      expect(
        getPreviewToggleButton(component).attributes('aria-expanded'),
      ).toBe('true');

      await togglePreview(component);
      expect(getPreviewElement(component).exists()).toBe(false);
      expect(
        getPreviewToggleButton(component).attributes('aria-expanded'),
      ).toBe('false');
    });

    test('should have an id that matches the aria-controls attribute of the toggle button', async () => {
      const component = createComponent();

      await togglePreview(component);
      expect(getPreviewElement(component).attributes('id')).toBe(
        'mocked-id-preview',
      );
      expect(
        getPreviewToggleButton(component).attributes('aria-controls'),
      ).toBe('mocked-id-preview');
    });

    test('should contain the html rendered from the markdown', async () => {
      const component = createComponent();
      await togglePreview(component);
      expect(getPreviewHtml(component)).toBe(md.render(mockedMarkdown));

      const updatedMarkdown = '**This is updated bold text**';
      await updateValue(component, updatedMarkdown);
      expect(getPreviewHtml(component)).toBe(md.render(updatedMarkdown));
    });
  });

  describe('toggling the bold style', () => {
    test('should make unbold text bold and bold text unbold', async () => {
      const component = createComponent('This is **bold** text');

      await toggleBold(component);
      expect(getTextareaValue(component)).toBe('This is **bold** **text**');

      await toggleBold(component);
      expect(getTextareaValue(component)).toBe('This is **bold** text');

      selectText(component, 'bold');
      await toggleBold(component);
      expect(getTextareaValue(component)).toBe('This is bold text');
      expect(getSelectedText(component)).toBe('bold');

      selectText(component, 'bold');
      await toggleBold(component);
      expect(getTextareaValue(component)).toBe('This is **bold** text');
      expect(getSelectedText(component)).toBe('bold');

      selectText(component, '**bold**');
      await toggleBold(component);
      expect(getTextareaValue(component)).toBe('This is bold text');
      expect(getSelectedText(component)).toBe('bold');
    });
  });

  describe('toggling the italic style', () => {
    test('should make unitalic text italic and italic text unitalic', async () => {
      const component = createComponent('This is _italic_ text');

      await toggleItalic(component);
      expect(getTextareaValue(component)).toBe('This is _italic_ _text_');

      await toggleItalic(component);
      expect(getTextareaValue(component)).toBe('This is _italic_ text');

      selectText(component, 'italic');
      await toggleItalic(component);
      expect(getTextareaValue(component)).toBe('This is italic text');
      expect(getSelectedText(component)).toBe('italic');

      selectText(component, 'italic');
      await toggleItalic(component);
      expect(getTextareaValue(component)).toBe('This is _italic_ text');
      expect(getSelectedText(component)).toBe('italic');

      selectText(component, '_italic_');
      await toggleItalic(component);
      expect(getTextareaValue(component)).toBe('This is italic text');
      expect(getSelectedText(component)).toBe('italic');
    });
  });

  describe('toggling a numbered list', () => {
    test('should remove or add a numbered list', async () => {
      const markdown =
        '1. List item 1 of a numbered list\n2. List item 2 of a numbered list';
      const component = createComponent(markdown);

      selectRange(component, 0, markdown.length);
      await toggleNumberedList(component);
      expect(getTextareaValue(component)).toBe(
        'List item 1 of a numbered list\nList item 2 of a numbered list',
      );

      selectRange(component, 0, markdown.length);
      await toggleNumberedList(component);
      expect(getTextareaValue(component)).toBe(markdown);

      selectRange(component, getTextareaValue(component).length);
      await toggleNumberedList(component);
      expect(getTextareaValue(component)).toBe(
        '1. List item 1 of a numbered list\nList item 2 of a numbered list',
      );

      selectText(component, 'List item 2 of a numbered list');
      await toggleNumberedList(component);
      expect(getTextareaValue(component)).toBe(
        '1. List item 1 of a numbered list\n\n1. List item 2 of a numbered list',
      );
    });
  });

  describe('toggling a bullet list', () => {
    test('should remove or add a bullet list', async () => {
      const markdown =
        '- List item 1 of a bullet list\n- List item 2 of a bullet list';
      const component = createComponent(markdown);

      selectRange(component, 0, markdown.length);
      await toggleBulletList(component);
      expect(getTextareaValue(component)).toBe(
        'List item 1 of a bullet list\nList item 2 of a bullet list',
      );

      selectRange(component, 0, markdown.length);
      await toggleBulletList(component);
      expect(getTextareaValue(component)).toBe(markdown);

      selectRange(component, getTextareaValue(component).length);
      await toggleBulletList(component);
      expect(getTextareaValue(component)).toBe(
        '- List item 1 of a bullet list\nList item 2 of a bullet list',
      );

      selectText(component, 'List item 2 of a bullet list');
      await toggleBulletList(component);
      expect(getTextareaValue(component)).toBe(
        '- List item 1 of a bullet list\n\n- List item 2 of a bullet list',
      );
    });

    test('should separate a new bullet list from the line above it by an empty line when the cursor is on a line without a list', async () => {
      const firstLineComponent = createComponent('Some text');
      selectRange(firstLineComponent, 'Some text'.length);
      await toggleBulletList(firstLineComponent);
      expect(getTextareaValue(firstLineComponent)).toBe('- Some text');

      const emptyLineBeforeMarkdown = 'Some text\n\nAnother line';
      const emptyLineBeforeComponent = createComponent(emptyLineBeforeMarkdown);
      selectRange(emptyLineBeforeComponent, emptyLineBeforeMarkdown.length);
      await toggleBulletList(emptyLineBeforeComponent);
      expect(getTextareaValue(emptyLineBeforeComponent)).toBe(
        'Some text\n\n- Another line',
      );

      const textBeforeMarkdown = 'Some text\nAnother line';
      const textBeforeComponent = createComponent(textBeforeMarkdown);
      selectRange(textBeforeComponent, textBeforeMarkdown.length);
      await toggleBulletList(textBeforeComponent);
      expect(getTextareaValue(textBeforeComponent)).toBe(
        'Some text\n\n- Another line',
      );
    });
  });

  test('should support adding a link', async () => {
    const component = createComponent('This is a link');

    await toggleLink(component);
    expect(getTextareaValue(component)).toBe('This is a [link](url)');

    updateValue(component, 'This is a link');

    selectText(component, 'a link');
    await toggleLink(component);
    expect(getTextareaValue(component)).toBe('This is [a link](url)');

    updateValue(component, 'This is a link');

    selectText(component, 's a lin');
    await toggleLink(component);
    expect(getTextareaValue(component)).toBe('This i[s a lin](url)k');
    expect(getSelectedText(component)).toBe('url');
  });

  describe('the help dialog', () => {
    test('should be invisible by default', async () => {
      expect(getDialogComponent(createComponent()).props('modelValue')).toBe(
        false,
      );
    });

    test('should be visible when the help button is clicked', async () => {
      const component = createComponent();
      await toggleHelp(component);
      expect(getDialogComponent(component).props('modelValue')).toBe(true);
    });

    test('should close when the close button is clicked', async () => {
      const component = createComponent();
      await toggleHelp(component);
      await getDialogComponent(component).find('button').trigger('click');
      expect(getDialogComponent(component).props('modelValue')).toBe(false);
    });
  });
});
