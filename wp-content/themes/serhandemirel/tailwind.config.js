/** Scans the theme's templates and scripts for Tailwind classes. Run `npm run build` after changing classes. */
const colors = require('tailwindcss/colors');

module.exports = {
  content: ['./*.php', './inc/**/*.php', './template-parts/**/*.php', './assets/js/**/*.js'],
  theme: {
    extend: {
      colors: {
        // Tailwind's gray-500 (#6b7280) reaches only 4.2:1 on the #050505
        // background; this one reaches 5.4:1 (WCAG AA asks for 4.5:1).
        gray: { ...colors.gray, 500: '#7c8492' },
      },
    },
  },
};
