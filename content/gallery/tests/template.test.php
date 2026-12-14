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
        public $galleryId = 'tz-portfolio-gallery-42-1';
        public $lightboxButtons = ['zoom', 'close'];

        public function __construct($params, $count, $caption = '', $title = '', $element = 'h3', $class = '')
        {
            $this->params = new TestParams($params);
            $this->item = (object) ['id' => 42];
            $images = [];
            for ($i = 0; $i < $count; $i++) {
                $images[] = 'image' . $i . '.jpg';
            }
            $this->gallery = (object) [
                'title' => $title,
                'title_element' => $element,
                'custom_class' => $class,
                'gallery_content' => (object) [
                    'gallery_image' => $images,
                    'gallery_image_title' => array_fill(0, $count, $caption),
                ],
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

    // Carousel: a scroll-snap track with plain buttons, nothing from UIkit
    $html = (new TestGallery(['mt_gallery_type' => 'carousel', 'mt_gallery_carousel_height' => '600px'], 6))->render();
    $dom = parse($html);
    $carousel = $dom->query('//*[@data-tz-gallery-carousel]')->item(0);
    check($carousel && $carousel->getAttribute('data-autoplay') === 'true', 'Default autoplay missing');
    check($carousel->getAttribute('data-interval') === '3000', 'Autoplay interval changed');
    check($dom->query('//*[' . byClass('tz-gallery-track') . ']/*[' . byClass('gallery-listing') . ']')->length === 6, 'Carousel slide structure changed');
    check($dom->query('//button[@data-tz-gallery-prev and @aria-label="JPREVIOUS"]')->length === 1, 'Previous control missing');
    check($dom->query('//button[@data-tz-gallery-next and @aria-label="JNEXT"]')->length === 1, 'Next control missing');
    check($dom->query('//*[@data-tz-gallery-dots]')->length === 1, 'Dot navigation missing');
    check($dom->query('//*[' . byClass('gallery-image') . ' and @style="height: 600px;"]')->length === 6, 'Legacy pixel height is invalid');
    check($dom->query('//a[' . byClass('gallery-title') . ']')->length === 0, 'Carousel slides must not open the lightbox');
    check(!preg_match('/\buk-|slick/', $html), 'UIkit or Slick remains in the carousel');

    $options = [
        'mt_gallery_type' => 'carousel',
        'mt_gallery_carousel_columns' => 4,
        'mt_gallery_carousel_gutter' => 4,
        'mt_gallery_carousel_autoplay' => 0,
        'mt_gallery_carousel_navigation' => 0,
        'mt_gallery_carousel_dot_navigation' => 0,
        'mt_gallery_carousel_center_mode' => 1,
        'mt_gallery_carousel_center_padding' => '12.5%',
    ];
    $dom = parse((new TestGallery($options, 6))->render());
    $carousel = $dom->query('//*[@data-tz-gallery-carousel]')->item(0);
    $track = $dom->query('//*[' . byClass('tz-gallery-track') . ']')->item(0);
    check($carousel->getAttribute('data-autoplay') === 'false', 'Autoplay setting ignored');
    check(str_contains($track->getAttribute('class'), 'tz-gallery-center'), 'Center mode ignored');
    check(str_contains($track->getAttribute('style'), '--tz-gallery-columns: 4;'), 'Columns ignored');
    check(str_contains($track->getAttribute('style'), '--tz-gallery-gutter: 1.5rem;'), 'Gutter ignored');
    check(str_contains($track->getAttribute('style'), '--tz-gallery-center-padding: 12.5%;'), 'Center padding ignored');
    check($dom->query('//button[' . byClass('tz-gallery-nav') . ']')->length === 0, 'Disabled arrows rendered');
    check($dom->query('//*[@data-tz-gallery-dots]')->length === 0, 'Disabled dots rendered');

    foreach (['18%; color:red; {}', 'calc(10px + 18%)', 'url(x)', '"><script>'] as $bad) {
        $options['mt_gallery_carousel_center_padding'] = $bad;
        $style = parse((new TestGallery($options, 6))->render())->query('//*[' . byClass('tz-gallery-track') . ']')->item(0)->getAttribute('style');
        check(str_contains($style, '--tz-gallery-center-padding: 18%;') && !str_contains($style, 'red') && !str_contains($style, 'script'),
            'Center padding can inject CSS declarations');
    }

    $options['mt_gallery_carousel_gutter'] = '9; x';
    $style = parse((new TestGallery($options, 6))->render())->query('//*[' . byClass('tz-gallery-track') . ']')->item(0)->getAttribute('style');
    check(str_contains($style, '--tz-gallery-gutter: 0px;'), 'Unknown gutter must fall back to none');

    $dom = parse((new TestGallery(['mt_gallery_type' => 'carousel'], 2))->render());
    check($dom->query('//*[@data-tz-gallery-carousel]')->item(0)->getAttribute('data-autoplay') === 'false', 'Short gallery must stay static');
    check($dom->query('//button[' . byClass('tz-gallery-nav') . ']')->length === 0, 'Short gallery has arrows');

    // Masonry, grid and horizontal masonry: lightbox links, no UIkit attributes
    foreach (['masonry', 'grid', 'horizontal_masonry'] as $type) {
        $html = (new TestGallery(['mt_gallery_type' => $type], 3))->render();
        $dom = parse($html);
        check($dom->query('//*[' . byClass($type . '-container') . ' and @data-tz-gallery-lightbox]')->length === 1, $type . ' container missing');
        check($dom->query('//a[' . byClass('gallery-title') . ']')->length === 3, $type . ' lightbox links changed');
        check(!preg_match('/\buk-/', $html), 'UIkit remains in ' . $type);
    }
    $box = $dom->query('//*[@data-tz-gallery-lightbox]')->item(0);
    check(json_decode($box->getAttribute('data-buttons')) === ['zoom', 'close'], 'Lightbox buttons are not passed to the script');
    check($dom->query('//a[@href="/images/tz_portfolio_plus/gallery/42/image0.jpg"]')->length === 1, 'Full image link changed');

    $dom = parse((new TestGallery(['mt_gallery_type' => 'bogus', 'mt_gallery_size' => 'm'], 2))->render());
    check($dom->query('//*[' . byClass('masonry-container') . ']')->length === 1, 'Unknown type must fall back to masonry');
    check($dom->query('//img[@src="/images/tz_portfolio_plus/gallery/42/resize/image0_m.jpg"]')->length === 1, 'Resized image path changed');

    $dom = parse((new TestGallery(['mt_gallery_size' => '../../x'], 2))->render());
    check($dom->query('//img[@src="/images/tz_portfolio_plus/gallery/42/image0.jpg"]')->length === 1, 'Image size can leave the gallery folder');

    // Everything an editor types is printed as text
    $evil = '"><img src=x onerror=alert(1)>';
    $gallery = new TestGallery(['mt_grid_image_title_position' => 'under_image'], 2, $evil, $evil, 'script', 'ok-class "><b> bad;class');
    $gallery->gallery->gallery_content->gallery_image[1] = '../../../configuration.php';
    $html = $gallery->render();
    $dom = parse($html);
    check($dom->query('//img[@onerror]')->length === 0 && $dom->query('//script')->length === 0 && $dom->query('//b')->length === 0, 'Editor text is printed as HTML');
    check($dom->query('//h3[' . byClass('tz-gallery-title') . ']')->item(0)->textContent === $evil, 'Title text changed');
    check($dom->query('//h5[' . byClass('image-caption') . ']')->item(0)->textContent === $evil, 'Caption text changed');
    check($dom->query('//a[' . byClass('gallery-title') . ']')->item(0)->getAttribute('data-caption') === $evil, 'Lightbox caption changed');
    check($dom->query('//*[@id="tz-portfolio-gallery-42-1"]')->item(0)->getAttribute('class') === 'tz-portfolio-gallery ok-class', 'Custom class is not filtered');
    check(!str_contains($html, '..') && !str_contains($html, 'configuration.php'), 'Only image files of the gallery folder are printed');
    $gallery->gallery->gallery_content->gallery_image[1] = '../../x/photo.PNG';
    check(str_contains($gallery->render(), '"/images/tz_portfolio_plus/gallery/42/photo.PNG"'), 'Image name can leave the gallery folder');

    echo "Gallery template tests passed\n";
}
