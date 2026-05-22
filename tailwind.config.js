/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './resources/**/*.vue',
    './app/Modules/**/Resources/**/*.blade.php',
  ],
  theme: {
    extend: {
      // Дизайн-токены, снятые с референса SHOP.CO (Figma-кит).
      // Палитра адаптирована под сантехнический интернет-магазин:
      // нейтральная база + один сине-стальной акцент.
      colors: {
        ink: {
          DEFAULT: '#000000',
          soft: '#1F1F1F',
          muted: '#6B7280', // text/secondary
        },
        canvas: {
          DEFAULT: '#FFFFFF',
          soft: '#F2F0F1',  // фон секций (как в SHOP.CO)
          muted: '#F0F0F0', // фон карточек
        },
        accent: {
          DEFAULT: '#0A6CFF', // фирменный сине-стальной
          dark: '#0857CC',
          light: '#E8F1FF',
        },
        success: '#16A34A',
        danger:  '#DC2626',
        warning: '#F59E0B',
        sale:    '#FF3333',
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        display: ['"Integral CF"', 'Inter', 'ui-sans-serif', 'sans-serif'],
      },
      fontSize: {
        // Шкала из Figma-кита
        'display-xl': ['64px', { lineHeight: '64px', letterSpacing: '-0.01em', fontWeight: '700' }],
        'display-lg': ['48px', { lineHeight: '48px', letterSpacing: '-0.01em', fontWeight: '700' }],
        'h2':         ['40px', { lineHeight: '44px', fontWeight: '700' }],
        'h3':         ['32px', { lineHeight: '36px', fontWeight: '700' }],
        'h4':         ['24px', { lineHeight: '28px', fontWeight: '700' }],
        'body-lg':    ['18px', { lineHeight: '24px' }],
        'body':       ['16px', { lineHeight: '22px' }],
        'body-sm':    ['14px', { lineHeight: '20px' }],
        'caption':    ['12px', { lineHeight: '16px' }],
      },
      borderRadius: {
        'pill': '62px', // как у кнопок и инпутов в ките
      },
      maxWidth: {
        'container': '1240px',
      },
      boxShadow: {
        'card': '0 1px 2px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.04)',
      },
      spacing: {
        // page gutters: 16 (mobile), 100 (desktop)
        'gutter': '100px',
        'gutter-mobile': '16px',
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
    require('@tailwindcss/typography'),
  ],
};
