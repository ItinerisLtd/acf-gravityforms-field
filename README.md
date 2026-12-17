# ACF Gravity Forms Field

[![Packagist Version](https://img.shields.io/packagist/v/itinerisltd/acf-gravityforms-field.svg?label=release&style=flat-square)](https://packagist.org/packages/itinerisltd/acf-gravityforms-field)
[![PHP from Packagist](https://img.shields.io/packagist/php-v/itinerisltd/acf-gravityforms-field.svg?style=flat-square)](https://packagist.org/packages/itinerisltd/acf-gravityforms-field)
[![GitHub License](https://img.shields.io/github/license/itinerisltd/acf-gravityforms-field.svg?style=flat-square)](https://github.com/ItinerisLtd/acf-gravityforms-field/blob/main/LICENSE)
[![Hire Itineris](https://img.shields.io/badge/Hire-Itineris-ff69b4.svg?style=flat-square)](https://www.itineris.co.uk/contact/)

An [Advanced Custom Fields](https://www.advancedcustomfields.com/) field type that lets editors select a [Gravity Forms](https://www.gravityforms.com/) form.

<!-- START doctoc generated TOC please keep comment here to allow auto update -->
<!-- DON'T EDIT THIS SECTION, INSTEAD RE-RUN doctoc TO UPDATE -->

- [Minimum Requirements](#minimum-requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Migrating from ACF: Gravity Forms Add-on](#migrating-from-acf-gravity-forms-add-on)
- [Development](#development)
- [Credits](#credits)
- [Feedback](#feedback)

<!-- END doctoc generated TOC please keep comment here to allow auto update -->

## Minimum Requirements

- PHP 8.4
- WordPress 7.2
- Advanced Custom Fields 6.8 or later (free or Pro), which honours the field type opting out of block bindings and the `[acf]` shortcode
- Gravity Forms 2.7.5 or later
- A Composer-managed project, such as [Bedrock](https://roots.io/bedrock/), which loads the Composer autoloader before plugins run. Plain WordPress sites without Composer are not supported.

## Installation

```sh
composer require itinerisltd/acf-gravityforms-field
```

The package has type `wordpress-plugin`, so [composer/installers](https://github.com/composer/installers) places it in your plugins directory.
Activate it like any other plugin.

## Usage

Add a field of type **Gravity Form** (under **Relational**) to a field group.

| Setting | Options |
| --- | --- |
| Return Value | `Form Object` returns the Gravity Forms form array, `Form ID` returns the integer ID |
| Allow Null? | Allow the field to be left empty |
| Select multiple values? | Return a list of forms instead of one |

```php
$form = get_field('registration_form');
$formId = $form['id'] ?? null;
```

An empty field returns `false`.
With `Form Object`, a form that no longer exists also returns `false`.
With `Form ID`, the saved ID is returned as it is, without checking that the form still exists.

The field is for wp-admin use only.
It is excluded from the ACF REST API and from block bindings, so neither the form ID nor the form array is exposed publicly.

## Migrating from ACF: Gravity Forms Add-on

The field type name is `forms`, the same as the abandoned [acf-gravityforms-add-on](https://wordpress.org/plugins/acf-gravityforms-add-on/) plugin, and the stored value is the form ID.
Existing field groups and saved values keep working.
Deactivate and remove the old plugin, then activate this one.

The `acf-gravityforms-add-on/field_html` filter is not supported.

## Development

```sh
composer install
composer run-script style:check
composer run-script test
```

## Credits

Derived from [ACF: Gravity Forms Add-on](https://github.com/sayhellogmbh/acf-gravityforms-add-on) by Say Hello GmbH, licensed GPL v2 or later.

## Feedback

**Please provide feedback!** We want to make this library useful in as many projects as possible.
Please submit an [issue](https://github.com/ItinerisLtd/acf-gravityforms-field/issues/new) and point out what you do and don't like.
**No issue is too small.**
