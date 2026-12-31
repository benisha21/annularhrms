<?php

/**
 * OrangeHRM is a comprehensive Human Resource Management (HRM) System that captures
 * all the essential functionalities required for any enterprise.
 * Copyright (C) 2006 OrangeHRM Inc., http://www.orangehrm.com
 *
 * OrangeHRM is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either
 * version 3 of the License, or (at your option) any later version.
 *
 * OrangeHRM is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with OrangeHRM.
 * If not, see <https://www.gnu.org/licenses/>.
 */

namespace OrangeHRM\Documents\Service;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use ZipArchive;

/**
 * Turns a .docx file into a simple, script free HTML page, since browsers cannot display Word files.
 * Text, headings, lists, tables and basic formatting are kept; images and page layout are not.
 */
class DocxPreviewService
{
    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const MAX_XML_SIZE = 20971520;

    /**
     * @return string|null null when the content is not a readable .docx file
     */
    public function getHtml(string $docxContent, string $title): ?string
    {
        $xml = $this->readDocumentXml($docxContent);
        if ($xml === null) {
            return null;
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        // A Word document never has a DOCTYPE
        if (!$loaded || $dom->doctype !== null) {
            return null;
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::WORD_NS);
        $body = $xpath->query('/w:document/w:body')->item(0);
        if (!$body instanceof DOMElement) {
            return null;
        }

        return $this->wrapPage($this->renderBlocks($body, $xpath), $title);
    }

    private function readDocumentXml(string $docxContent): ?string
    {
        if (!class_exists(ZipArchive::class)) {
            return null;
        }
        $path = tempnam(sys_get_temp_dir(), 'docx');
        if ($path === false) {
            return null;
        }
        try {
            file_put_contents($path, $docxContent);
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                return null;
            }
            $stat = $zip->statName('word/document.xml');
            $xml = $stat !== false && $stat['size'] <= self::MAX_XML_SIZE
                ? $zip->getFromName('word/document.xml', self::MAX_XML_SIZE)
                : false;
            $zip->close();
            return is_string($xml) && $xml !== '' ? $xml : null;
        } finally {
            unlink($path);
        }
    }

    private function renderBlocks(DOMElement $parent, DOMXPath $xpath): string
    {
        $html = '';
        $inList = false;
        foreach ($xpath->query('w:p | w:tbl | w:sdt/w:sdtContent/w:p | w:sdt/w:sdtContent/w:tbl', $parent) as $block) {
            $isListItem = $block->localName === 'p' && $xpath->query('w:pPr/w:numPr', $block)->length > 0;
            if ($isListItem !== $inList) {
                $html .= $isListItem ? '<ul>' : '</ul>';
                $inList = $isListItem;
            }
            if ($block->localName === 'tbl') {
                $html .= $this->renderTable($block, $xpath);
                continue;
            }
            $tag = $isListItem ? 'li' : $this->getParagraphTag($block, $xpath);
            $content = $this->renderRuns($block, $xpath);
            $html .= "<$tag>" . ($content === '' ? '&nbsp;' : $content) . "</$tag>";
        }
        return $html . ($inList ? '</ul>' : '');
    }

    private function renderTable(DOMElement $table, DOMXPath $xpath): string
    {
        $html = '<table>';
        foreach ($xpath->query('w:tr', $table) as $row) {
            $html .= '<tr>';
            foreach ($xpath->query('w:tc', $row) as $cell) {
                $span = (int)$xpath->evaluate('string(w:tcPr/w:gridSpan/@w:val)', $cell);
                $html .= ($span > 1 ? "<td colspan=\"$span\">" : '<td>') . $this->renderBlocks($cell, $xpath) . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</table>';
    }

    private function getParagraphTag(DOMElement $paragraph, DOMXPath $xpath): string
    {
        $style = $xpath->evaluate('string(w:pPr/w:pStyle/@w:val)', $paragraph);
        if ($style === 'Title') {
            return 'h1';
        }
        return preg_match('/^Heading([1-6])$/i', $style, $match) ? 'h' . $match[1] : 'p';
    }

    private function renderRuns(DOMElement $paragraph, DOMXPath $xpath): string
    {
        $html = '';
        foreach ($xpath->query('.//w:r[not(ancestor::w:del)]', $paragraph) as $run) {
            $text = '';
            foreach ($run->childNodes as $node) {
                $text .= $this->renderText($node);
            }
            if ($text === '') {
                continue;
            }
            foreach (['b' => 'strong', 'i' => 'em', 'u' => 'u'] as $property => $tag) {
                $isOn = $xpath->query(
                    "w:rPr/w:{$property}[not(@w:val) or not(@w:val='0' or @w:val='false' or @w:val='none')]",
                    $run
                )->length > 0;
                if ($isOn) {
                    $text = "<$tag>$text</$tag>";
                }
            }
            $html .= $text;
        }
        return $html;
    }

    private function renderText(DOMNode $node): string
    {
        switch ($node->localName) {
            case 't':
                return $this->escape($node->textContent);
            case 'tab':
                return '&emsp;';
            case 'br':
            case 'cr':
                return '<br>';
            default:
                return '';
        }
    }

    private function wrapPage(string $content, string $title): string
    {
        $title = $this->escape($title);
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$title</title>
<style>
body { margin: 0; background: #f1f5f9; color: #1e293b; font: 16px/1.6 Calibri, Arial, sans-serif; }
main { max-width: 800px; margin: 24px auto; padding: 40px 48px; background: #fff; box-shadow: 0 1px 4px rgba(15, 23, 42, .15); overflow-wrap: break-word; }
.note { margin: 0 0 24px; padding: 8px 12px; background: #e0f2fe; font-size: 13px; }
table { width: 100%; border-collapse: collapse; margin: 12px 0; }
td { border: 1px solid #cbd5e1; padding: 6px 10px; vertical-align: top; }
td p { margin: 0; }
@media (max-width: 640px) { main { margin: 0; padding: 20px; } }
</style>
</head>
<body>
<main>
<p class="note">Preview of the text in this Word file. Images and page layout are not shown.</p>
$content
</main>
</body>
</html>
HTML;
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
