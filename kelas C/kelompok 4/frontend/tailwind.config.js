/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {
      colors: {
        ink: {
          DEFAULT: '#161616',
          muted: '#666662',
          subtle: '#8C8C87',
        },
        surface: {
          DEFAULT: '#FFFFFF',
          warm: '#F4F2EC',
          card: '#FAF9F6',
          border: '#E5E4DE',
        },
        coral: {
          DEFAULT: '#EA5B3C',
          hover: '#D64A2B',
          soft: '#FDF0EC',
        },
        mustard: {
          DEFAULT: '#F6D567',
          soft: '#FEF8E2',
        },
        skyaccent: {
          DEFAULT: '#9ACBF4',
          soft: '#EDF6FE',
        },
      },
      fontFamily: {
        serif: ['"Fraunces"', '"Playfair Display"', 'Georgia', 'serif'],
        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
      },
      boxShadow: {
        editorial: '0 8px 30px rgba(22, 22, 22, 0.06)',
        'editorial-hover': '0 16px 40px rgba(22, 22, 22, 0.11)',
      },
      keyframes: {
        floatSlow: {
          '0%, 100%': { transform: 'translateY(0px)' },
          '50%': { transform: 'translateY(-10px)' },
        },
        floatMedium: {
          '0%, 100%': { transform: 'translateY(0px)' },
          '50%': { transform: 'translateY(-14px)' },
        },
        fadeSlideUp: {
          '0%': { opacity: '0', transform: 'translateY(18px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
      },
      animation: {
        'float-slow': 'floatSlow 6s ease-in-out infinite',
        'float-medium': 'floatMedium 4.8s ease-in-out infinite',
        'fade-slide-up': 'fadeSlideUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards',
      },
    },
  },
  plugins: [],
};
