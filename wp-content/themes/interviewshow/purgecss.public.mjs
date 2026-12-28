// From this theme directory, rebuild after changing templates or Bootstrap:
// pnpm dlx purgecss@7.0.2 --config purgecss.public.mjs --output assets/css/bootstrap-public.min.css
export const css = ['assets/libs/basic/bootstrap/bootstrap.min.css'];
export const content = [
    '*.php', 'templates/**/*.php', 'pages/**/*.php', 'ad/**/*.php',
    'inc/*.php', 'inc/fun/**/*.php', 'assets/js/*.js',
    '../../mu-plugins/interviewshow.php', '../../mu-plugins/interviewshow/*.{php,js}',
];
// Runtime states, generated column widths and components emitted by the editor.
export const safelist = {
    standard: [
        /^(col|row|container|offset|d|flex|align|justify|order|gap|g|gx|gy)(-|$)/,
        /^(btn|table|form|navbar|page-link|page-item)(-|$)/,
        /^(modal|dropdown|tooltip|bs-tooltip|collapse|collapsing|spinner|progress|visually-hidden)(-|$)/,
        /^(active|show|fade|disabled|focus|hide|hidden|is-valid|is-invalid|was-validated)$/,
    ],
};
