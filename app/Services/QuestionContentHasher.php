<?php

namespace App\Services;

class QuestionContentHasher
{
    /**
     * Extract and normalize the content, then generate its SHA-256 hash.
     *
     * Accepts a Tiptap JSON string, decoded array, or plain text.
     */
    public function hash(string|array|null $content): string
    {
        $segments = $this->extractSegments($content);

        $normalized = [];

        foreach ($segments as $segment) {
            $value = $segment['value'];

            if ($segment['type'] === 'math') {
                // Preserve case in formulas: CO and Co can mean different things.
                $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

                if ($value !== '') {
                    $normalized[] = 'MATH:' . $value;
                }

                continue;
            }

            // Ordinary question text is case-insensitive for duplicate checking.
            $value = mb_strtolower($value, 'UTF-8');
            $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

            if ($value !== '') {
                $normalized[] = $value;
            }
        }

        $plainText = implode(' ', $normalized);

        return hash('sha256', $plainText);
    }

    /**
     * Return the extracted content without generating a hash.
     */
    public function plainText(string|array|null $content): string
    {
        $segments = $this->extractSegments($content);
        $parts = [];

        foreach ($segments as $segment) {
            $value = trim($segment['value']);

            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return preg_replace(
            '/\s+/u',
            ' ',
            implode(' ', $parts)
        ) ?? implode(' ', $parts);
    }

    /**
     * Convert a Tiptap document into ordered text and math segments.
     *
     * Formatting nodes and image nodes are ignored.
     */
    private function extractSegments(string|array|null $content): array
    {
        if ($content === null) {
            return [];
        }

        if (is_string($content)) {
            $decoded = json_decode($content, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $content = $decoded;
            } else {
                // Support plain text if the stored value is not JSON.
                return [
                    ['type' => 'text', 'value' => $content],
                ];
            }
        }

        $segments = [];
        $this->walk($content, $segments);

        return $segments;
    }

    /**
     * Recursively walk Tiptap nodes.
     */
    private function walk(array $node, array &$segments): void
    {
        $type = $node['type'] ?? null;

        // Text nodes contain the actual user-written text.
        if ($type === 'text') {
            $text = $node['text'] ?? '';

            if (is_string($text) && $text !== '') {
                $this->appendText($segments, $text);
            }

            return;
        }

        // Tiptap Mathematics nodes commonly store their LaTeX in attrs.latex.
        if (in_array($type, ['inlineMath', 'blockMath'], true)) {
            $latex = $node['attrs']['latex'] ?? null;

            if (is_string($latex) && $latex !== '') {
                $segments[] = [
                    'type' => 'math',
                    'value' => $latex,
                ];
            }

            return;
        }

        // Images and their URLs are intentionally ignored.
        if ($type === 'image') {
            return;
        }

        $children = $node['content'] ?? [];

        if (!is_array($children)) {
            return;
        }

        $isBlock = in_array($type, [
            'doc',
            'paragraph',
            'heading',
            'blockquote',
            'listItem',
            'table',
            'tableRow',
            'tableCell',
            'tableHeader',
            'codeBlock',
        ], true);

        if ($isBlock) {
            $this->appendBoundary($segments);
        }

        foreach ($children as $child) {
            if (is_array($child)) {
                $this->walk($child, $segments);
            }
        }

        if ($isBlock) {
            $this->appendBoundary($segments);
        }
    }

    private function appendText(array &$segments, string $text): void
    {
        $lastIndex = count($segments) - 1;

        // Merge adjacent text nodes so bold/italic splits don't alter the text.
        if (
            $lastIndex >= 0 &&
            $segments[$lastIndex]['type'] === 'text'
        ) {
            $segments[$lastIndex]['value'] .= $text;
            return;
        }

        $segments[] = [
            'type' => 'text',
            'value' => $text,
        ];
    }

    private function appendBoundary(array &$segments): void
    {
        $lastIndex = count($segments) - 1;

        if (
            $lastIndex < 0 ||
            $segments[$lastIndex]['type'] !== 'text' ||
            !str_ends_with($segments[$lastIndex]['value'], ' ')
        ) {
            $segments[] = [
                'type' => 'text',
                'value' => ' ',
            ];
        }
    }
}