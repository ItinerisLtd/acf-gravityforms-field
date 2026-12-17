/**
 * Register a client-side model for the 'forms' field type.
 *
 * Without one, ACF falls back to its generic field model, which reads the first named input.
 * In multiple mode that is the hidden input, so the field value is read as empty.
 * The select model reads the select element instead.
 */
(function () {
  'use strict';

  if (
    typeof acf === 'undefined' ||
    typeof acf.registerFieldType !== 'function' ||
    typeof acf.models !== 'object' ||
    acf.models === null ||
    typeof acf.models.SelectField !== 'function'
  ) {
    return;
  }

  acf.registerFieldType(acf.models.SelectField.extend({ type: 'forms' }));
})();
