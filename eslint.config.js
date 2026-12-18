import js from '@eslint/js';
import { defineConfig } from 'eslint/config';
import ts from '@typescript-eslint/eslint-plugin';
import tsParser from '@typescript-eslint/parser';
import vue from 'eslint-plugin-vue';
import prettier from 'eslint-config-prettier/flat';

export default defineConfig({
    files: ['**/*.{js,mjs,ts,jsx,tsx,vue}'],
    extends: [
        js.configs.recommended,
        ts.configs['flat/recommended'],
        vue.configs['flat/recommended'],
        prettier,
    ],
    languageOptions: {
        parserOptions: { parser: tsParser, ecmaFeatures: { jsx: true } },
    },
    rules: {
        'vue/first-attribute-linebreak': 'off',
        'vue/require-default-prop': 'off',
        'vue/custom-event-name-casing': ['error', 'kebab-case'],
        'vue/no-v-text': 'warn',
        'vue/padding-line-between-blocks': 'warn',
        'vue/require-direct-export': 'warn',
        'vue/multi-word-component-names': 'off',
        '@typescript-eslint/ban-ts-comment': 'off',
        '@typescript-eslint/no-unused-vars': 'warn',
        '@typescript-eslint/no-empty-function': 'warn',
        '@typescript-eslint/no-explicit-any': 'off',
        'no-undef': 'off',
        'no-debugger': process.env.NODE_ENV === 'production' ? 'error' : 'off',
    },
});
