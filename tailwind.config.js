module.exports = {
    darkMode: 'class',
    content: [
        './resources/views/**/*.{php,blade.php}',
    ],
    theme: {
        extend: {
            fontFamily: {
                'display': ['Playfair Display', 'serif'],
                'body': ['DM Sans', 'sans-serif'],
            },
            colors: {
                primary: { 50: '#fdf4e7', 100: '#fbe8c7', 200: '#f6cd8c', 300: '#f1ab47', 400: '#ed9020', 500: '#e07710', 600: '#c45c0a', 700: '#a3420c', 800: '#853612', 900: '#6e2e12' },
                ink: { 50: '#f5f3ef', 100: '#e8e4dc', 200: '#d4cdc0', 300: '#b8ae9d', 400: '#998a77', 500: '#7d6e5d', 600: '#645749', 700: '#4e4239', 800: '#332c26', 900: '#1a1510' },
            }
        }
    },
    safelist: ['border-ink-50'],
    plugins: [],
}