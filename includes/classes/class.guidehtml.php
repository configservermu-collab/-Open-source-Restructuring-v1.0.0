<?php

/**
 * Filtra el HTML enriquecido de las guías antes de mostrarlo públicamente.
 */
class GuideHtml {

	private const ALLOWED_TAGS = array(
		'a', 'blockquote', 'br', 'caption', 'code', 'dd', 'div', 'dl', 'dt',
		'em', 'h2', 'h3', 'h4', 'hr', 'i', 'img', 'li', 'ol', 'p', 'pre',
		'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot',
		'th', 'thead', 'tr', 'u', 'ul'
	);

	public static function sanitize($html) {
		if(!is_string($html) || $html === '') return '';
		if(!class_exists('DOMDocument') || strlen($html) > 262144) {
			return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		}

		$document = new DOMDocument('1.0', 'UTF-8');
		$previous = libxml_use_internal_errors(true);
		try {
			$loaded = $document->loadHTML(
				'<?xml encoding="UTF-8"><div id="guide-html-root">' . $html . '</div>',
				LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED
			);
		} catch(Throwable $exception) {
			$loaded = false;
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors($previous);
		}
		if(!$loaded) return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

		$root = $document->getElementById('guide-html-root');
		if(!$root) return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$output = '';
		foreach($root->childNodes as $child) $output .= self::renderNode($child);
		return $output;
	}

	private static function renderNode(DOMNode $node) {
		if($node->nodeType === XML_TEXT_NODE) {
			return htmlspecialchars($node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		}
		if($node->nodeType !== XML_ELEMENT_NODE) return '';

		$tag = strtolower($node->nodeName);
		if(in_array($tag, array('script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'template'), true)) return '';
		$children = '';
		foreach($node->childNodes as $child) $children .= self::renderNode($child);
		if(!in_array($tag, self::ALLOWED_TAGS, true)) return $children;

		$attributes = '';
		if($node->hasAttributes()) {
			foreach($node->attributes as $attribute) {
				$name = strtolower($attribute->name);
				$value = trim($attribute->value);
				if(strpos($name, 'on') === 0 || $name === 'style' || $name === 'srcset') continue;
				if($tag === 'a' && $name === 'href' && self::isSafeUrl($value, false)) {
					$attributes .= ' href="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
				} elseif($tag === 'a' && $name === 'target' && in_array($value, array('_blank', '_self'), true)) {
					$attributes .= ' target="' . $value . '"';
				} elseif($tag === 'a' && $name === 'title') {
					$attributes .= ' title="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
				} elseif($tag === 'img' && $name === 'src' && self::isSafeUrl($value, true)) {
					$attributes .= ' src="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
				} elseif($tag === 'img' && in_array($name, array('alt', 'title'), true)) {
					$attributes .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
				} elseif(in_array($tag, array('td', 'th'), true) && in_array($name, array('colspan', 'rowspan'), true) && ctype_digit($value) && (int)$value > 0 && (int)$value <= 100) {
					$attributes .= ' ' . $name . '="' . (int)$value . '"';
				} elseif($tag === 'th' && $name === 'scope' && in_array($value, array('row', 'col', 'rowgroup', 'colgroup'), true)) {
					$attributes .= ' scope="' . $value . '"';
				}
			}
		}

		if($tag === 'a' && preg_match('/\starget="_blank"/', $attributes) && strpos($attributes, ' rel=') === false) {
			$attributes .= ' rel="noopener noreferrer"';
		}
		if($tag === 'br' || $tag === 'hr' || $tag === 'img') return '<' . $tag . $attributes . '>';
		return '<' . $tag . $attributes . '>' . $children . '</' . $tag . '>';
	}

	private static function isSafeUrl($url, $image) {
		if($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) return false;
		if(preg_match('#^https?://#i', $url)) return true;
		if(!$image && preg_match('#^mailto:[^\s@]+@[^\s@]+$#i', $url)) return true;
		return strpos($url, '//') !== 0 && strpos($url, '\\') !== 0 && strpos($url, ':') === false && strpos($url, '#') !== 0;
	}
}
