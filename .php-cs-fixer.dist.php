<?php

declare(strict_types=1);

/**
 * PHP-CS-Fixer-Konfiguration (PSR-12) fuer das Plugin.
 * Wird im CI-Job "cs-check" als Dry-Run gegen src/ ausgefuehrt.
 */
$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__ . '/src');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
    ])
    ->setFinder($finder);
