import { endOfDay, isAfter } from 'date-fns';
import { InputErrorId, type InputValueType, type Validator } from './interface';

export const required = (): Validator => (value: InputValueType) => {
  const error = { id: InputErrorId.Required };
  if (value === 0) {
    return undefined;
  }

  if (!value) {
    return error;
  }

  if (typeof value === 'string' && value.trim() === '') {
    return error;
  }

  if (Array.isArray(value) && value.length === 0) {
    return error;
  }

  if (typeof value === 'object' && Object.keys(value).length === 0) {
    return error;
  }

  return undefined;
};

const MAX_EMAIL_ADDRESS_LENGTH = 254;
const MAX_LOCAL_PART_LENGTH = 64;
const localPartRegExp =
  /^[a-zA-Z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[a-zA-Z0-9!#$%&'*+/=?^_`{|}~-]+)*$/;
const domainLabelRegExp = /^[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?$/;

const isValidEmailAddress = (emailAddress: string) => {
  if (emailAddress.length > MAX_EMAIL_ADDRESS_LENGTH) {
    return false;
  }

  const emailAddressParts = emailAddress.split('@');
  if (emailAddressParts.length !== 2) {
    return false;
  }

  const [localPart, domain] = emailAddressParts;
  if (
    localPart.length > MAX_LOCAL_PART_LENGTH ||
    !localPartRegExp.test(localPart)
  ) {
    return false;
  }

  return domain
    .split('.')
    .every((domainLabel) => domainLabelRegExp.test(domainLabel));
};

export const email = (): Validator => (value: InputValueType) => {
  const error = { id: InputErrorId.Email };
  if (typeof value !== 'string' || !isValidEmailAddress(value)) {
    return error;
  }

  return undefined;
};

export const forbidden =
  (forbiddenValues: string[]): Validator =>
  (value: InputValueType) => {
    if (!value) {
      return undefined;
    }

    if (
      forbiddenValues.some(
        (forbiddenValue) =>
          forbiddenValue.toLowerCase() === (value as string).toLowerCase(),
      )
    ) {
      return { id: InputErrorId.Forbidden };
    }

    return undefined;
  };

export const minLength =
  (min: number): Validator =>
  (value: InputValueType) => {
    if (typeof value !== 'string') {
      return undefined;
    }

    if (value.length >= min) {
      return undefined;
    }

    return {
      actualLength: value.length,
      id: InputErrorId.MinLength,
      minLength: min,
      tooLittleLength: min - value.length,
    };
  };

export const dateMaxUntilToday = (): Validator => {
  const today = endOfDay(new Date());
  return (value: InputValueType) => {
    if (typeof value !== 'string') {
      return undefined;
    }

    if (isAfter(new Date(value), today)) {
      return { id: InputErrorId.DateMaxUntilToday };
    }

    return undefined;
  };
};
