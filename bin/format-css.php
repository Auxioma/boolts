<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 *
 * Ce code source est la propriété exclusive de Auxioma Web Agency et Pastelit Co.
 * Toute reproduction, modification, distribution ou utilisation sans autorisation préalable est interdite.
 */

require dirname(__DIR__).'/vendor/autoload.php';

use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser;

$directory = dirname(__DIR__).'/assets/styles';

if (!is_dir($directory)) {
    fwrite(\STDERR, sprintf(
        'Directory not found: %s%s',
        $directory,
        \PHP_EOL
    ));

    exit(1);
}

$format = OutputFormat::create()
    ->indentWithSpaces(4)
    ->setSpaceBetweenRules("\n\n");

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(
        $directory,
        FilesystemIterator::SKIP_DOTS
    )
);

foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }

    if ('css' !== mb_strtolower($file->getExtension())) {
        continue;
    }

    $path = $file->getPathname();

    $content = file_get_contents($path);

    if (false === $content) {
        fwrite(\STDERR, sprintf(
            'Unable to read: %s%s',
            $path,
            \PHP_EOL
        ));

        continue;
    }

    try {
        $parser = new Parser($content);
        $document = $parser->parse();

        $formattedCss = $document->render($format);

        file_put_contents(
            $path,
            mb_rtrim($formattedCss).\PHP_EOL
        );

        echo sprintf(
            'Formatted: %s%s',
            $path,
            \PHP_EOL
        );
    } catch (Throwable $exception) {
        fwrite(\STDERR, sprintf(
            'Error in %s: %s%s',
            $path,
            $exception->getMessage(),
            \PHP_EOL
        ));
    }
}
