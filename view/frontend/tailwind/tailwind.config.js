/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 *
 * For Hyvä themes built with Tailwind 3 (Hyvä's own default theme up to version 1.3): their build merges this file into
 * the theme's configuration, with the paths read from this folder. A theme built with Tailwind 4 reads module.css.
 *
 * Both files name the same templates and the same classes; a test compares them.
 */
module.exports = {
    content: ['../templates/**/*.phtml'],
    safelist: [
        'bg-green-50',
        'border-green-200',
        'text-green-700',
        'bg-green-600',
        'bg-gray-50',
        'border-gray-200',
        'text-gray-800',
        'bg-blue-600',
        'bg-red-50',
        'border-red-200',
        'text-red-700',
        'motion-reduce:transition-none',
        'bg-black/50',
        'inset-0',
        'z-50'
    ]
};
