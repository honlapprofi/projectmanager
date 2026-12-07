<?php

declare(strict_types=1);

namespace App\Modules\Snippets\Enums;

/**
 * A kódrészletek választható nyelvei. Az érték a szintaxiskiemelő
 * (highlight.js) nyelvneve is, a „text” kiemelés nélküli szöveg.
 */
enum SnippetLanguage: string
{
    case Text = 'text';
    case Apache = 'apache';
    case Bash = 'bash';
    case C = 'c';
    case Cpp = 'cpp';
    case CSharp = 'csharp';
    case Css = 'css';
    case Dart = 'dart';
    case Diff = 'diff';
    case Dockerfile = 'dockerfile';
    case Go = 'go';
    case GraphQl = 'graphql';
    case Html = 'html';
    case Ini = 'ini';
    case Java = 'java';
    case JavaScript = 'javascript';
    case Json = 'json';
    case Kotlin = 'kotlin';
    case Less = 'less';
    case Lua = 'lua';
    case Makefile = 'makefile';
    case Markdown = 'markdown';
    case Nginx = 'nginx';
    case ObjectiveC = 'objectivec';
    case Perl = 'perl';
    case Php = 'php';
    case PowerShell = 'powershell';
    case Python = 'python';
    case R = 'r';
    case Ruby = 'ruby';
    case Rust = 'rust';
    case Scss = 'scss';
    case Sql = 'sql';
    case Swift = 'swift';
    case Twig = 'twig';
    case TypeScript = 'typescript';
    case Vue = 'vue';
    case Xml = 'xml';
    case Yaml = 'yaml';

    public function label(): string
    {
        return match ($this) {
            self::Text => __('snippets.plain_text'),
            self::Apache => 'Apache / .htaccess',
            self::Bash => 'Bash / Shell',
            self::C => 'C',
            self::Cpp => 'C++',
            self::CSharp => 'C#',
            self::Css => 'CSS',
            self::Dart => 'Dart',
            self::Diff => 'Diff',
            self::Dockerfile => 'Dockerfile',
            self::Go => 'Go',
            self::GraphQl => 'GraphQL',
            self::Html => 'HTML',
            self::Ini => 'INI / .env',
            self::Java => 'Java',
            self::JavaScript => 'JavaScript',
            self::Json => 'JSON',
            self::Kotlin => 'Kotlin',
            self::Less => 'Less',
            self::Lua => 'Lua',
            self::Makefile => 'Makefile',
            self::Markdown => 'Markdown',
            self::Nginx => 'Nginx',
            self::ObjectiveC => 'Objective-C',
            self::Perl => 'Perl',
            self::Php => 'PHP',
            self::PowerShell => 'PowerShell',
            self::Python => 'Python',
            self::R => 'R',
            self::Ruby => 'Ruby',
            self::Rust => 'Rust',
            self::Scss => 'SCSS',
            self::Sql => 'SQL',
            self::Swift => 'Swift',
            self::Twig => 'Twig',
            self::TypeScript => 'TypeScript',
            self::Vue => 'Vue',
            self::Xml => 'XML',
            self::Yaml => 'YAML',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        $options = array_map(
            static fn (self $language): array => ['value' => $language->value, 'label' => $language->label()],
            self::cases(),
        );

        // A sima szöveg elöl, a többi ábécérendben.
        $text = array_shift($options);
        usort($options, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        return [$text, ...$options];
    }
}
