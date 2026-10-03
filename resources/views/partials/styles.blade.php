<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">

<!-- Tailwind CSS Vite Bundle -->
@vite(['resources/css/app.css', 'resources/js/app.js'])

<!-- Tailwind CSS Play CDN (instant rendering & development fallback) -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    ink: '#000000',
                    'ink-muted': '#5b5b5b',
                    'ink-subtle': '#808080',
                    'ink-faint': '#666666',
                    'surface-1': '#3c3c3c',
                    canvas: '#ffffff',
                    hairline: '#000000',
                    'mint-teal': '#3cd9b3',
                    'gradient-cream': '#ffedbe',
                    'gradient-rose': '#ffbcc3',
                    'gradient-mint': '#cdffea',
                    'gradient-sky': '#b9eeff',
                    'gradient-lavender': '#e7d4ff',
                    'gradient-lime': '#f1ffc9',
                },
                fontFamily: {
                    sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    serif: ['"Playfair Display"', 'Georgia', 'serif'],
                    mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace'],
                },
                borderRadius: {
                    none: '0px',
                    md: '16px',
                    pill: '9999px',
                },
                boxShadow: {
                    'brutal-sm': '2px 2px 0px #000000',
                    'brutal': '4px 4px 0px #000000',
                    'brutal-lg': '6px 6px 0px #000000',
                    'brutal-xl': '8px 8px 0px #000000',
                }
            }
        }
    }
</script>

<style>
    /* Foundational variables & resets for SEFRAME */
    :root {
        --ink: #000000;
        --ink-muted: #5b5b5b;
        --ink-subtle: #808080;
        --ink-faint: #666666;
        --surface-1: #3c3c3c;
        --canvas: #ffffff;
        --hairline: #000000;
        --mint-teal: #3cd9b3;

        --gradient-cream: #ffedbe;
        --gradient-rose: #ffbcc3;
        --gradient-mint: #cdffea;
        --gradient-sky: #b9eeff;
        --gradient-lavender: #e7d4ff;
        --gradient-lime: #f1ffc9;

        --font-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        --font-secondary: 'Playfair Display', Georgia, serif;
    }

    html {
        scroll-behavior: smooth;
    }

    body {
        font-family: var(--font-primary);
        background-color: #ffffff;
        color: #000000;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* Core button utilities matching DESIGN.md */
    .btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: #000000;
        color: #ffffff;
        font-family: var(--font-primary);
        font-size: 14px;
        font-weight: 500;
        border-radius: 9999px;
        padding: 9px 20px;
        height: 40px;
        border: 1px solid #000000;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .btn-primary:hover {
        background-color: #222222;
        color: #ffffff;
        transform: translateY(-1px);
    }

    .btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: transparent;
        color: #000000;
        font-family: var(--font-primary);
        font-size: 14px;
        font-weight: 500;
        border-radius: 9999px;
        padding: 9px 20px;
        height: 40px;
        border: 1px solid #000000;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .btn-secondary:hover {
        background-color: #000000;
        color: #ffffff;
        transform: translateY(-1px);
    }

    .badge-mint {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 500;
        background-color: #f0fdf9;
        color: #0f766e;
        border: 1px solid rgba(60, 217, 179, 0.45);
    }
    .badge-mint::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background-color: #3cd9b3;
    }

    /* Top navigation styles */
    .top-nav {
        position: sticky;
        top: 0;
        z-index: 50;
        height: 48px;
        background-color: #ffffff;
        border-bottom: 1px solid #000000;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
    }

    /* Modal Animation */
    @keyframes modalFadeIn {
        from { opacity: 0; transform: scale(0.97); }
        to { opacity: 1; transform: scale(1); }
    }
    .animate-modal-in {
        animation: modalFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>