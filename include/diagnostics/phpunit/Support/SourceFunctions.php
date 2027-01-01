<?php

declare(strict_types=1);

final class SourceFunctions
{
    public static function load(string $path, array $names, string $namespace = ''): void
    {
        if ($namespace !== '' && !preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $namespace)) {
            throw new InvalidArgumentException('Invalid fixture namespace.');
        }

        $source = file_get_contents($path);
        if ($source === false) {
            throw new RuntimeException('Cannot read test source: ' . $path);
        }

        $tokens = PhpToken::tokenize($source, TOKEN_PARSE);
        $definitions = [];
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if (!$tokens[$i]->is(T_FUNCTION)) {
                continue;
            }

            $j = $i + 1;
            while ($j < $count && ($tokens[$j]->isIgnorable() || $tokens[$j]->text === '&')) {
                $j++;
            }
            if ($j >= $count || !$tokens[$j]->is(T_STRING) || !in_array($tokens[$j]->text, $names, true)) {
                continue;
            }

            $name = $tokens[$j]->text;
            $depth = 0;
            for ($k = $j + 1; $k < $count; $k++) {
                $token = $tokens[$k];
                if ($token->is([ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                    $depth++;
                } elseif ($token->id === ord('}') && --$depth === 0) {
                    if (isset($definitions[$name])) {
                        throw new RuntimeException('Duplicate test function: ' . $name);
                    }
                    $start = $tokens[$i]->pos;
                    $definitions[$name] = substr($source, $start, $token->pos + 1 - $start);
                    $i = $k;
                    break;
                }
            }
        }

        if (array_diff($names, array_keys($definitions)) !== []) {
            throw new RuntimeException('Missing test functions in: ' . $path);
        }

        $code = "<?php\n" . ($namespace === '' ? '' : "namespace $namespace;\n") . implode("\n\n", $definitions);
        $file = tempnam(sys_get_temp_dir(), 'esit-phpunit-');
        if ($file === false) {
            throw new RuntimeException('Cannot create function fixture.');
        }

        try {
            if (file_put_contents($file, $code) !== strlen($code)) {
                throw new RuntimeException('Cannot write function fixture.');
            }
            require $file;
        } finally {
            unlink($file);
        }
    }
}
