import { createTestFile } from '@js/test';
import { afterEach, beforeEach, describe, expect, test, vi } from 'vitest';
import { filterDataTransferFiles } from './file-system';

class TestDataTransfer {
  readonly files: File[] = [];

  readonly items = {
    add: (file: File) => {
      this.files.push(file);
    },
  };
}

const createFileEntry = (file: File) =>
  ({
    file: (resolve: (file: File) => void) => resolve(file),
    isDirectory: false,
    isFile: true,
  }) as unknown as FileSystemFileEntry;

const createDirectoryEntry = (entries: FileSystemEntry[]) =>
  ({
    createReader: () => ({
      readEntries: (resolve: (entries: FileSystemEntry[]) => void) =>
        resolve(entries),
    }),
    isDirectory: true,
    isFile: false,
  }) as unknown as FileSystemDirectoryEntry;

const createItem = (entry: FileSystemEntry | null, file: File | null = null) =>
  ({
    getAsFile: () => file,
    webkitGetAsEntry: () => entry,
  }) as unknown as DataTransferItem;

const createFileItem = (file: File) => createItem(createFileEntry(file), file);

const createDataTransfer = (items: DataTransferItem[]) =>
  ({ items }) as unknown as DataTransfer;

const getFileNames = (dataTransfer: DataTransfer) =>
  (dataTransfer as unknown as TestDataTransfer).files.map((file) => file.name);

describe('The function which filters the files of a data transfer', () => {
  beforeEach(() => {
    vi.stubGlobal('DataTransfer', TestDataTransfer);
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  test('should return the dropped files sorted by name', async () => {
    const dataTransfer = createDataTransfer([
      createFileItem(createTestFile({ name: 'b.txt' })),
      createFileItem(createTestFile({ name: 'a.txt' })),
    ]);

    expect(getFileNames(await filterDataTransferFiles(dataTransfer))).toEqual([
      'a.txt',
      'b.txt',
    ]);
  });

  test('should ignore items which are neither a file nor a directory', async () => {
    const dataTransfer = createDataTransfer([
      createItem(null),
      createFileItem(createTestFile({ name: 'a.txt' })),
    ]);

    expect(getFileNames(await filterDataTransferFiles(dataTransfer))).toEqual([
      'a.txt',
    ]);
  });

  test('should include the files of nested directories, ignoring hidden and duplicate files', async () => {
    const duplicateFile = createTestFile({ name: 'c.txt' });
    const dataTransfer = createDataTransfer([
      createItem(
        createDirectoryEntry([
          createFileEntry(createTestFile({ name: 'b.txt' })),
          createFileEntry(createTestFile({ name: '.hidden' })),
          createFileEntry(duplicateFile),
          createDirectoryEntry([createFileEntry(duplicateFile)]),
        ]),
      ),
    ]);

    expect(getFileNames(await filterDataTransferFiles(dataTransfer))).toEqual([
      'b.txt',
      'c.txt',
    ]);
  });

  test('should skip nested directories when not recursive', async () => {
    const dataTransfer = createDataTransfer([
      createItem(
        createDirectoryEntry([
          createFileEntry(createTestFile({ name: 'a.txt' })),
          createDirectoryEntry([
            createFileEntry(createTestFile({ name: 'b.txt' })),
          ]),
        ]),
      ),
    ]);

    expect(
      getFileNames(await filterDataTransferFiles(dataTransfer, false)),
    ).toEqual(['a.txt']);
  });

  test('should prefer the standard "getAsEntry" function when the browser supports it', async () => {
    const file = createTestFile({ name: 'a.txt' });
    const item = {
      getAsEntry: () => createFileEntry(file),
      getAsFile: () => file,
      webkitGetAsEntry: () => null,
    } as unknown as DataTransferItem;

    expect(
      getFileNames(await filterDataTransferFiles(createDataTransfer([item]))),
    ).toEqual(['a.txt']);
  });
});
