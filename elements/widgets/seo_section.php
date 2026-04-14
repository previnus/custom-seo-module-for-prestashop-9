<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class CustomSeoSectionCreativeElementsWidget extends \CreativeElements\Widget_Base
{
    public function get_name()
    {
        return 'customseosection';
    }

    public function get_title()
    {
        return 'Custom SEO Section';
    }

    public function get_icon()
    {
        return 'eicon-editor-paragraph';
    }

    public function get_categories()
    {
        return ['general'];
    }

    protected function _register_controls()
    {
    }

    protected function render()
    {
        $module = Module::getInstanceByName('customseosection');

        if (!$module || !method_exists($module, 'renderWidget')) {
            return;
        }

        echo $module->renderWidget('actionCreativeElementsInit', []);
    }
}
