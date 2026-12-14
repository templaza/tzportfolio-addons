<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Captcha\Captcha;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var \TemPlaza\Component\TZ_Portfolio\AddOn\Content\Form_builder\Site\View\Article\HtmlView $this */

$form   = $this -> form_builder;

if(!$form || !$this -> fields){
    return;
}

$esc        = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$classes    = static function($value){
    $result = array();
    foreach(preg_split('/\s+/', trim((string) $value)) as $class){
        if(preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $class)){
            $result[]   = $class;
        }
    }
    return implode(' ', $result);
};
$columns    = static function($item){
    $result = array();
    foreach(array('column_lg' => array('col-lg-', 2), 'column_md' => array('col-md-', 2),
                'column_sm' => array('col-sm-', 1), 'column' => array('col-', 1)) as $key => $rule){
        $count      = isset($item -> $key) ? (int) $item -> $key : 0;
        $count      = in_array($count, array(1, 2, 3, 4, 6, 12), true) ? $count : $rule[1];
        $result[]   = $rule[0] . (12 / $count);
    }
    return implode(' ', $result);
};

$id         = $this -> formId;
$title      = trim((string) ($form -> title ?? ''));
$heading    = in_array($form -> title_element ?? '', array('h1', 'h2', 'h3', 'h4', 'h5', 'h6'), true) ? $form -> title_element : 'h3';
$custom     = $classes($form -> custom_class ?? '');
$gutter     = $classes($form -> gutter ?? '');
$submit     = $classes($form -> submit_class ?? '');
$name       = trim((string) ($form -> recipient_name ?? ''));
$about      = trim((string) ($form -> recipient_description ?? ''));
$image      = trim((string) ($form -> recipient_image ?? ''));

if($image !== ''){
    $image  = HTMLHelper::_('cleanImageURL', $image) -> url;
    if(!preg_match('#^(https?:)?//#i', $image)){
        $image  = Uri::root() . ltrim($image, '/');
    }
}
?>
<div id="<?php echo $esc($id); ?>" class="tz-portfolio-form-builder<?php echo $custom ? ' ' . $custom : ''; ?>">
    <?php if($title !== ''){ ?>
    <<?php echo $heading; ?> class="tz-form_builder-title mb-3"><?php echo $esc($title); ?></<?php echo $heading; ?>>
    <?php } ?>

    <?php if($name !== '' || $about !== '' || $image !== '' || !empty($form -> recipient_contact_options)){ ?>
    <div class="vendor-container">
        <?php if($name !== '' || $about !== '' || $image !== ''){ ?>
        <div class="row gx-4 align-items-center mb-4">
            <?php if($image !== ''){ ?>
            <div class="vendor-avatar col-auto"><img class="rounded-pill" src="<?php echo $esc($image); ?>" alt="<?php echo $esc($name); ?>" loading="lazy" /></div>
            <?php } ?>
            <div class="vendor-info col">
                <?php if($name !== ''){ ?>
                <h3 class="vendor-name mb-1"><?php echo $esc($name); ?></h3>
                <?php } ?>
                <?php if($about !== ''){ ?>
                <div class="vendor-description"><?php echo nl2br($esc($about)); ?></div>
                <?php } ?>
            </div>
        </div>
        <?php } ?>
        <?php if(!empty($form -> recipient_contact_options) && (is_object($form -> recipient_contact_options) || is_array($form -> recipient_contact_options))){
            foreach($form -> recipient_contact_options as $contact){
                if(!is_object($contact) || trim((string) ($contact -> contact_text ?? '')) === ''){
                    continue;
                }
                $icon   = $classes($contact -> contact_icon ?? ''); ?>
        <div class="recipient_contact_option">
            <div class="row gx-3 align-items-center">
                <?php if($icon){ ?>
                <div class="recipient-icon col-auto"><i class="<?php echo $icon; ?>" aria-hidden="true"></i></div>
                <?php } ?>
                <div class="recipient-text col"><?php echo $esc($contact -> contact_text); ?></div>
            </div>
        </div>
        <?php }
        } ?>
    </div>
    <?php } ?>

    <form class="tzportfolio-form-builder mt-4" method="post" action="<?php echo $esc(Uri::getInstance() -> toString()); ?>">
        <div class="row<?php echo $gutter ? ' ' . $gutter : ''; ?>">
        <?php foreach($this -> fields as $fieldName => $field){
            $fieldId    = $id . '-' . $fieldName;
            $inputName  = 'tzportfolio-form-builder-[' . $fieldName . ']';
            $label      = trim((string) ($field -> field_label ?? ''));
            $required   = $field -> required ? ' required' : '';
            $holder     = trim((string) ($field -> field_placeholder ?? ''));
            $holder     = $holder !== '' ? ' placeholder="' . $esc($holder) . '"' : '';
            $grouped    = in_array($field -> type, array('checkbox', 'radio'), true);
            $range      = '';
            foreach(array('field_min' => 'min', 'field_max' => 'max', 'field_step' => 'step') as $key => $attribute){
                if(isset($field -> $key) && is_numeric($field -> $key)){
                    $range  .= ' ' . $attribute . '="' . $esc($field -> $key) . '"';
                }
            }
            ?>
            <div class="<?php echo $columns($field); ?> mb-3">
                <?php if($label !== ''){ ?>
                <<?php echo $grouped ? 'div' : 'label for="' . $esc($fieldId) . '"'; ?> class="form-label"><?php echo $esc($label);
                    echo $field -> required ? ' <span class="text-danger" aria-hidden="true">*</span>' : ''; ?></<?php echo $grouped ? 'div' : 'label'; ?>>
                <?php }
                switch($field -> type){
                    case 'textarea': ?>
                <textarea id="<?php echo $esc($fieldId); ?>" class="form-control" name="<?php echo $esc($inputName); ?>" rows="5"<?php echo $holder . $required; ?>></textarea>
                        <?php break;
                    case 'select': ?>
                <select id="<?php echo $esc($fieldId); ?>" class="form-select" name="<?php echo $esc($inputName); ?>"<?php echo $required; ?>>
                    <?php foreach($field -> options as $option){ ?>
                    <option value="<?php echo $esc($option -> value); ?>"<?php echo $option -> selected ? ' selected' : ''; ?>><?php echo $esc($option -> text); ?></option>
                    <?php } ?>
                </select>
                        <?php break;
                    case 'checkbox':
                    case 'radio':
                        foreach($field -> options as $key => $option){ ?>
                <div class="form-check">
                    <input class="form-check-input" type="<?php echo $field -> type; ?>" value="<?php echo $esc($option -> value); ?>" name="<?php
                        echo $esc($inputName . ($field -> type == 'checkbox' ? '[]' : '')); ?>" id="<?php echo $esc($fieldId . '-' . $key); ?>"<?php
                        echo $option -> selected ? ' checked' : ''; echo $field -> type == 'radio' ? $required : ''; ?>>
                    <label class="form-check-label" for="<?php echo $esc($fieldId . '-' . $key); ?>"><?php echo $esc($option -> text); ?></label>
                </div>
                        <?php }
                        break;
                    case 'range': ?>
                <input id="<?php echo $esc($fieldId); ?>" class="form-range" type="range" name="<?php echo $esc($inputName); ?>"<?php echo $range . $required; ?> />
                        <?php break;
                    default:
                        $types  = array('text' => 'text', 'email' => 'email', 'phone' => 'tel', 'date' => 'date', 'number' => 'number'); ?>
                <input id="<?php echo $esc($fieldId); ?>" class="form-control" type="<?php echo $types[$field -> type] ?? 'text'; ?>" name="<?php
                    echo $esc($inputName); ?>"<?php echo ($field -> type == 'number' ? $range : '') . ($field -> type == 'date' ? '' : $holder) . $required; ?> />
                <?php } ?>
            </div>
        <?php } ?>
        </div>

        <?php if($this -> captcha === ''){
            $sum    = $this -> captchaNumbers[0] . ' + ' . $this -> captchaNumbers[1] . ' = ?'; ?>
        <div class="mb-3">
            <label class="form-label tzportfolio-formbuilder-recaptcha" for="<?php echo $esc($id); ?>-captcha"><?php echo $esc($sum); ?></label>
            <div class="tzportfolio-formbuilder-recaptcha-result">
                <input id="<?php echo $esc($id); ?>-captcha" type="text" inputmode="numeric" autocomplete="off" name="tzportfolio-form-captcha" class="form-control" required>
            </div>
        </div>
        <?php }elseif($this -> captcha){ ?>
        <div class="mb-3">
            <?php try {
                echo Captcha::getInstance($this -> captcha, array('namespace' => 'tzportfolio_form_builder'))
                    -> display('tzportfolio_form_builder_captcha', $id . '-captcha', 'required');
            } catch (\Throwable $e) {
                echo '<p class="alert alert-danger">' . Text::_('TZPORTFOLIO_RECAPTCHA_NOT_INSTALLED') . '</p>';
            } ?>
        </div>
        <?php } ?>

        <input type="hidden" name="tzportfolio_form_builder_article" value="<?php echo (int) $this -> item -> id; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
        <button type="submit" class="tzportfolio-form-builer-submit mt-3 <?php echo $submit ?: 'btn btn-primary'; ?>"><?php echo Text::_('JSUBMIT'); ?></button>
        <div class="tzportfolio-formbuilder-status mt-3" role="status" aria-live="polite"></div>
    </form>
</div>
