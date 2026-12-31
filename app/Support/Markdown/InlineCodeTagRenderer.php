<?php

declare(strict_types=1);

namespace App\Support\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Keeps the `<code>` tags that html-to-markdown writes instead of backticks when some Markdown
 * parsers would misread the code. Any other HTML is left to the default renderer, which escapes it.
 */
class InlineCodeTagRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        if ($node instanceof HtmlInline && in_array($node->getLiteral(), ['<code>', '</code>'], true)) {
            return $node->getLiteral();
        }

        return null;
    }
}
