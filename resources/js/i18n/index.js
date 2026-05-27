import vi from './vi';
import en from './en';

const dictionaries = { vi, en };

function getByPath(object, path) {
  return path.split('.').reduce((current, key) => current?.[key], object);
}

function interpolate(text, params = {}) {
  return Object.entries(params).reduce(
    (result, [key, value]) => result.replaceAll(`:${key}`, value),
    text
  );
}

export function createTranslator(locale = 'vi') {
  const dictionary = dictionaries[locale] || dictionaries.vi;

  return function t(key, params = {}) {
    const value = getByPath(dictionary, key) || key;
    return typeof value === 'string' ? interpolate(value, params) : value;
  };
}
