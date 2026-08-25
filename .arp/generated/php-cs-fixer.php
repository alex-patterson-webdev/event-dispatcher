<?php

declare(strict_types=1);

/**
 * ARP generated formatter projection.
 * Standards release: 0.7.1
 * Compatibility profile: php84-modern (^8.4)
 * PHP CS Fixer constraint: ^3.95
 * Risky rules are deliberately disabled.
 */

$root = dirname(__DIR__, 2);

$finder = PhpCsFixer\Finder::create()
    ->in([
        $root . '/' . 'src',
        $root . '/' . 'test/unit',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'class_attributes_separation' => [
            'elements' => [
                'property' => 'one',
            ],
        ],
        'global_namespace_import' => [
            'import_classes' => false,
            'import_constants' => false,
            'import_functions' => null,
        ],
        'new_expression_parentheses' => [
            'use_parentheses' => false,
        ],
        'no_unused_imports' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => [
            'after_heredoc' => true,
            'elements' => [
                'arguments',
                'array_destructuring',
                'arrays',
                'match',
                'parameters',
            ],
        ],
    ])
    ->setFinder($finder);
