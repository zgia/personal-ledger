export default {
    extends: ['stylelint-config-standard', 'stylelint-config-recommended-vue'],
    defaultSeverity: 'warning',
    overrides: [{ files: ['**/*.less'], customSyntax: 'postcss-less' }],
    rules: {
        'import-notation': 'string',
        'at-rule-no-unknown': [
            true,
            {
                ignoreAtRules: [
                    'plugin',
                    'custom-variant',
                    'source',
                    'theme',
                    'apply',
                    'reference',
                    'utility',
                    'variant',
                ],
            },
        ],
        'rule-empty-line-before': [
            'always',
            { except: ['after-single-line-comment', 'first-nested'] },
        ],
    },
};
