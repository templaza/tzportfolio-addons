<?php

namespace Joomla\CMS\Language {
    class Text
    {
        public static function _($key)
        {
            return $key;
        }
    }
}

namespace Joomla\CMS\Uri {
    class Uri
    {
        public static function root()
        {
            return '/';
        }
    }
}

namespace Joomla\Filesystem {
    class File
    {
        public static function stripExt($file)
        {
            return pathinfo($file, PATHINFO_FILENAME);
        }

        public static function getExt($file)
        {
            return pathinfo($file, PATHINFO_EXTENSION);
        }
    }
}

namespace TemPlaza\Component\TZ_Portfolio\Site\Helper {
    class ArticleHelper
    {
        public static function convertImageLegacy($path)
        {
            return $path;
        }
    }
}

namespace {
    define('_JEXEC', 1);

    class TestParams
    {
        private $values;

        public function __construct($values)
        {
            $this->values = $values;
        }

        public function get($name, $default = null)
        {
            return $this->values[$name] ?? $default;
        }
    }

    class TestGallery
    {
        public $params;
        public $gallery;
        public $item;

        public function __construct($params, $count)
        {
            $this->params = new TestParams($params);
            $this->item = (object) ['id' => 42];
            $images = [];
            for ($i = 0; $i < $count; $i++) {
                $images[] = 'image' . $i . '.jpg';
            }
            $this->gallery = (object) [
                'gallery_content' => (object) ['gallery_image' => $images],
                'caption' => array_fill(0, $count, ''),
            ];
        }

        public function render()
        {
            ob_start();
            include __DIR__ . '/../tmpl/article/default.php';
            return ob_get_clean();
        }
    }

    function check($condition, $message)
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    function parse($html)
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>' . $html . '</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return new \DOMXPath($dom);
    }

    function byClass($name)
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' " . $name . " ')";
    }

    check((new TestGallery(['mt_gallery_show' => 0], 3))->render() === '', 'Hidden gallery must render nothing');
    check((new TestGallery([], 0))->render() === '', 'Empty gallery must render nothing');

    $html = (new TestGallery(['mt_gallery_type' => 'carousel', 'mt_gallery_carousel_height' => '600px'], 6))->render();
    $dom = parse($html);
    $slider = $dom->query('//*[@uk-slider]')->item(0);
    check($slider && str_contains($slider->getAttribute('uk-slider'), 'autoplay: true'), 'Default autoplay missing');
    check(str_contains($slider->getAttribute('uk-slider'), 'autoplay-interval: 3000'), 'Autoplay interval changed');
    check($dom->query('//*[' . byClass('uk-slider-items') . ']/*[' . byClass('gallery-listing') . ']')->length === 6, 'Carousel slide structure changed');
    check($dom->query('//*[@uk-slider-item="previous"]')->length === 1, 'Previous control missing');
    check($dom->query('//*[@uk-slider-item="next"]')->length === 1, 'Next control missing');
    check($dom->query('//*[' . byClass('uk-slider-nav') . ']')->length === 1, 'Dot navigation missing');
    check($dom->query('//*[' . byClass('gallery-image') . ' and @style="height: 600px;"]')->length === 6, 'Legacy pixel height is invalid');
    check(!str_contains($html, 'slick'), 'Slick remains in the carousel');

    $options = [
        'mt_gallery_type' => 'carousel',
        'mt_gallery_carousel_columns' => 4,
        'mt_gallery_carousel_gutter' => 4,
        'mt_gallery_carousel_autoplay' => 0,
        'mt_gallery_carousel_navigation' => 0,
        'mt_gallery_carousel_dot_navigation' => 0,
        'mt_gallery_carousel_center_mode' => 1,
        'mt_gallery_carousel_center_padding' => 'calc(10px + 18%)',
    ];
    $dom = parse((new TestGallery($options, 6))->render());
    $slider = $dom->query('//*[@uk-slider]')->item(0);
    $list = $dom->query('//*[' . byClass('uk-slider-items') . ']')->item(0);
    check(str_contains($slider->getAttribute('uk-slider'), 'autoplay: false'), 'Autoplay setting ignored');
    check(str_contains($slider->getAttribute('uk-slider'), 'center: true'), 'Center mode ignored');
    check(str_contains($list->getAttribute('style'), '--tz-gallery-columns: 4'), 'Columns ignored');
    check(str_contains($list->getAttribute('style'), '--tz-gallery-gutter: var(--bs-gutter-x, 1.5rem)'), 'Gutter ignored');
    check(str_contains($list->getAttribute('style'), '--tz-gallery-center-padding: calc(10px + 18%)'), 'Center padding ignored');
    check($dom->query('//*[@uk-slider-item]')->length === 0, 'Disabled arrows rendered');
    check($dom->query('//*[' . byClass('uk-slider-nav') . ']')->length === 0, 'Disabled dots rendered');

    $options['mt_gallery_carousel_center_padding'] = '18%; color:red; {}';
    $dom = parse((new TestGallery($options, 6))->render());
    $style = $dom->query('//*[' . byClass('uk-slider-items') . ']')->item(0)->getAttribute('style');
    check(str_contains($style, '18%\\3b  color:red\\3b  \\7b \\7d '), 'Center padding can inject CSS declarations');

    $dom = parse((new TestGallery($options, 2))->render());
    $slider = $dom->query('//*[@uk-slider]')->item(0);
    check(str_contains($slider->getAttribute('uk-slider'), 'draggable: false'), 'Short gallery must stay static');
    check($dom->query('//*[' . byClass('uk-slider-items') . ' and ' . byClass('uk-flex-center') . ']')->length === 1, 'Short gallery is not centered');

    $html = (new TestGallery(['mt_gallery_type' => 'masonry'], 3))->render();
    $dom = parse($html);
    check($dom->query('//*[@uk-grid="masonry: pack"]')->length === 1, 'Masonry grid missing');
    check($dom->query('//a[' . byClass('gallery-title') . ']')->length === 3, 'Masonry lightbox links changed');
    check(!str_contains($html, '@m""'), 'Masonry class has an extra quote');

    echo "Gallery template tests passed\n";
}
